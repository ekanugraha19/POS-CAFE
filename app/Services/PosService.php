<?php

namespace App\Services;

use App\Models\CashierShift;
use App\Models\Menu;
use App\Models\PosTransaction;
use App\Models\PosVoidLog;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class PosService
{
    public const METHODS = ['CASH', 'QRIS', 'DEBIT_CARD', 'CREDIT_CARD', 'E_WALLET', 'BANK_TRANSFER'];

    public function activeShift(int $userId): ?CashierShift
    {
        return CashierShift::query()->where('user_id', $userId)->where('status', 'OPEN')->latest('opening_time')->first();
    }

    public function openShift(int $userId, float $cash, ?string $note): CashierShift
    {
        return DB::transaction(function () use ($userId, $cash, $note): CashierShift {
            if (CashierShift::query()->where('user_id', $userId)->where('status', 'OPEN')->lockForUpdate()->exists()) {
                throw ValidationException::withMessages(['opening_cash' => 'Kasir sudah memiliki shift aktif.']);
            }
            return CashierShift::create(['user_id'=>$userId,'opening_cash'=>$cash,'opening_time'=>now(),'status'=>'OPEN','opening_note'=>$note]);
        });
    }

    public function save(CashierShift $shift, array $data, bool $pay): PosTransaction
    {
        return DB::transaction(function () use ($shift, $data, $pay): PosTransaction {
            $shift = CashierShift::query()->lockForUpdate()->findOrFail($shift->id);
            if ($shift->status !== 'OPEN') throw ValidationException::withMessages(['shift' => 'Shift kasir sudah ditutup.']);

            $menus = Menu::query()->whereIn('id', collect($data['items'])->pluck('menu_id'))->lockForUpdate()->get()->keyBy('id');
            $items = []; $subtotal = 0;
            foreach ($data['items'] as $row) {
                $menu = $menus->get($row['menu_id']);
                if (! $menu || ! $menu->is_available) throw ValidationException::withMessages(['items' => 'Salah satu menu tidak tersedia.']);
                $lineDiscount = min((float) ($row['discount'] ?? 0), (float) $menu->price * $row['qty']);
                $lineSubtotal = (float) $menu->price * $row['qty'] - $lineDiscount;
                $subtotal += $lineSubtotal;
                $items[] = ['menu_id'=>$menu->id,'product_name'=>$menu->name,'qty'=>$row['qty'],'price'=>$menu->price,'discount'=>$lineDiscount,'subtotal'=>$lineSubtotal,'note'=>$row['note'] ?? null];
            }
            $discount = min((float) ($data['discount'] ?? 0), $subtotal);
            $base = $subtotal - $discount;
            $tax = round($base * ((float) ($data['tax_percent'] ?? 0) / 100), 2);
            $service = round($base * ((float) ($data['service_percent'] ?? 0) / 100), 2);
            $grand = $base + $tax + $service;
            $payments = $data['payments'] ?? [];
            $paid = collect($payments)->sum(fn ($p) => (float) $p['amount']);
            $nonCash = collect($payments)->where('payment_method', '!=', 'CASH')->sum(fn ($p) => (float) $p['amount']);
            if ($pay && $paid < $grand) throw ValidationException::withMessages(['payments' => 'Total pembayaran kurang dari grand total.']);
            if ($pay && $nonCash > $grand) throw ValidationException::withMessages(['payments' => 'Kelebihan pembayaran hanya diperbolehkan pada pembayaran cash.']);
            $change = $pay ? max(0, $paid - $grand) : 0;

            $transaction = PosTransaction::create([
                'invoice_number'=>$this->invoice(),'cashier_shift_id'=>$shift->id,'user_id'=>$shift->user_id,
                'cafe_table_id'=>$data['order_type'] === 'DINE_IN' ? ($data['cafe_table_id'] ?? null) : null,
                'order_type'=>$data['order_type'],'subtotal'=>$subtotal,'discount'=>$discount,'tax'=>$tax,
                'service_charge'=>$service,'grand_total'=>$grand,'paid_total'=>$pay ? $paid : 0,
                'change_amount'=>$change,'status'=>$pay ? 'PAID' : 'OPEN','payment_status'=>$pay ? 'PAID' : 'UNPAID','kitchen_status'=>'NEW','paid_at'=>$pay ? now() : null,
            ]);
            $transaction->items()->createMany(array_map(fn($item)=>$item+['kitchen_status'=>'NEW'],$items));
            if ($pay) {
                foreach ($payments as $p) $transaction->payments()->create($p + ['change_amount'=>$p['payment_method'] === 'CASH' ? $change : 0]);
            }
            if ($transaction->table) $transaction->table()->update(['status'=>$pay ? 'AVAILABLE' : 'OCCUPIED']);
            return $transaction->load('items', 'payments', 'cashier', 'table');
        });
    }

    public function close(CashierShift $shift, float $actual, ?string $note, float $expense = 0): CashierShift
    {
        return DB::transaction(function () use ($shift, $actual, $note, $expense): CashierShift {
            $shift = CashierShift::query()->lockForUpdate()->findOrFail($shift->id);
            if ($shift->transactions()->where('order_type','DINE_IN')->where('status','OPEN')->exists()) {
                throw ValidationException::withMessages(['shift' => 'Masih ada transaksi dine-in yang belum dibayar.']);
            }
            $cashSales = $shift->transactions()->where('status','PAID')->join('pos_transaction_payments','pos_transactions.id','=','pos_transaction_payments.pos_transaction_id')->where('payment_method','CASH')->sum(DB::raw('pos_transaction_payments.amount - pos_transaction_payments.change_amount'));
            $cashRefund = DB::table('pos_void_logs')->join('pos_transactions','pos_void_logs.pos_transaction_id','=','pos_transactions.id')->where('pos_transactions.cashier_shift_id',$shift->id)->where('is_cash',true)->sum('pos_void_logs.amount');
            $expected = (float) $shift->opening_cash + (float) $cashSales - (float) $cashRefund - $expense;
            $shift->update(['closing_time'=>now(),'expected_cash'=>$expected,'actual_cash'=>$actual,'cash_difference'=>$actual-$expected,'cash_expense'=>$expense,'closing_note'=>$note,'status'=>'CLOSED']);
            return $shift->fresh();
        });
    }

    public function void(PosTransaction $transaction, int $userId, string $reason): void
    {
        DB::transaction(function () use ($transaction, $userId, $reason): void {
            $transaction = PosTransaction::with('items', 'payments')->lockForUpdate()->findOrFail($transaction->id);
            if (! in_array($transaction->status, ['OPEN', 'PAID'], true)) throw ValidationException::withMessages(['reason' => 'Transaksi ini tidak dapat di-void lagi.']);
            $wasPaid = $transaction->status === 'PAID';
            $cashAmount = $transaction->payments->where('payment_method', 'CASH')->sum(fn ($p) => (float)$p->amount - (float)$p->change_amount);
            PosVoidLog::create(['pos_transaction_id'=>$transaction->id,'user_id'=>$userId,'action'=>$wasPaid?'REFUND':'VOID','amount'=>$wasPaid?$transaction->grand_total:0,'is_cash'=>$cashAmount>0,'reason'=>$reason]);
            $transaction->items()->update(['kitchen_status'=>'CANCELLED']);
            $transaction->update(['status'=>$wasPaid?'REFUNDED':'VOID','payment_status'=>'VOID','kitchen_status'=>'CANCELLED','void_reason'=>$reason]);
            if ($transaction->cafe_table_id) $transaction->table()->update(['status'=>'AVAILABLE']);
        });
    }

    private function invoice(): string
    {
        do { $number = 'POS-'.now()->format('Ymd-His').'-'.str_pad((string) random_int(0, 999), 3, '0', STR_PAD_LEFT); }
        while (PosTransaction::query()->where('invoice_number', $number)->exists());
        return $number;
    }
}
