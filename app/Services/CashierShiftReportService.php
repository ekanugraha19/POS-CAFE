<?php

namespace App\Services;

use App\Models\CashierShift;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Validation\Rule;

class CashierShiftReportService
{
    public function filters(Request $request): array
    {
        return $request->validate([
            'from' => ['nullable', 'date'], 'to' => ['nullable', 'date', 'after_or_equal:from'],
            'cashier_id' => ['nullable', 'integer', 'exists:users,id'], 'status' => ['nullable', Rule::in(['OPEN','CLOSED'])],
            'difference' => ['nullable', Rule::in(['yes','no'])], 'payment_method' => ['nullable', Rule::in(PosService::METHODS)],
        ]);
    }

    public function query(array $filters): Builder
    {
        return CashierShift::query()->with('user')->latest('opening_time')
            ->when($filters['from'] ?? null, fn ($q,$v) => $q->whereDate('opening_time','>=',$v))
            ->when($filters['to'] ?? null, fn ($q,$v) => $q->whereDate('opening_time','<=',$v))
            ->when($filters['cashier_id'] ?? null, fn ($q,$v) => $q->where('user_id',$v))
            ->when($filters['status'] ?? null, fn ($q,$v) => $q->where('status',$v))
            ->when(($filters['difference'] ?? null)==='yes', fn ($q) => $q->whereNotNull('cash_difference')->where('cash_difference','!=',0))
            ->when(($filters['difference'] ?? null)==='no', fn ($q) => $q->where('cash_difference',0))
            ->when($filters['payment_method'] ?? null, fn ($q,$v) => $q->whereHas('transactions.payments',fn($p)=>$p->where('payment_method',$v)));
    }

    public function attachMetrics(Collection $shifts): Collection
    {
        $shifts->load(['transactions.payments','transactions.voidLogs']);
        return $shifts->each(function (CashierShift $shift): void {
            $paid=$shift->transactions->where('status','PAID');
            $payments=$paid->flatMap->payments;
            $cash=(float)$payments->where('payment_method','CASH')->sum(fn($p)=>(float)$p->amount-(float)$p->change_amount);
            $nonCash=(float)$payments->where('payment_method','!=','CASH')->sum('amount');
            $cashRefund=(float)$shift->transactions->flatMap->voidLogs->where('is_cash',true)->sum('amount');
            $expected=(float)$shift->opening_cash+$cash-$cashRefund-(float)$shift->cash_expense;
            $shift->setAttribute('report_cash_sales',$cash);
            $shift->setAttribute('report_non_cash_sales',$nonCash);
            $shift->setAttribute('report_total_sales',(float)$paid->sum('grand_total'));
            $shift->setAttribute('report_expected_cash',$expected);
        });
    }

    public function detail(CashierShift $shift): array
    {
        $shift->load(['user','transactions'=>fn($q)=>$q->with(['table','items','payments','voidLogs.user'])->latest()]);
        $all=$shift->transactions; $paid=$all->where('status','PAID'); $logs=$all->flatMap->voidLogs->sortByDesc('created_at')->values();
        $paymentTotals=collect(PosService::METHODS)->mapWithKeys(fn($m)=>[$m=>(float)$paid->flatMap->payments->where('payment_method',$m)->sum(fn($p)=>(float)$p->amount-(float)$p->change_amount)]);
        $cashRefund=(float)$logs->where('is_cash',true)->sum('amount');
        $expected=(float)$shift->opening_cash+(float)$paymentTotals['CASH']-$cashRefund-(float)$shift->cash_expense;
        return compact('shift','paymentTotals','logs','expected')+['summary'=>[
            'transactions'=>$all->count(),'paid'=>$paid->count(),'void'=>$all->where('status','VOID')->count(),
            'refund'=>$all->where('status','REFUNDED')->count(),'gross'=>(float)$paid->flatMap->items->sum(fn($item)=>(float)$item->price*(int)$item->qty),
            'discount'=>(float)$paid->sum('discount')+(float)$paid->flatMap->items->sum('discount'),
            'tax'=>(float)$paid->sum('tax'),'service'=>(float)$paid->sum('service_charge'),
            'net'=>(float)$paid->flatMap->items->sum(fn($item)=>(float)$item->price*(int)$item->qty)-(float)$paid->sum('discount')-(float)$paid->flatMap->items->sum('discount'),
            'grand'=>(float)$paid->sum('grand_total'),'cash_refund'=>$cashRefund,
        ]];
    }
}
