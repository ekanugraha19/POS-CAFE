<?php

namespace App\Http\Controllers;

use App\Models\Order;
use App\Models\PosTransaction;
use App\Models\User;
use App\Services\PosService;
use App\Services\XlsxWriter;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class FinanceReportController extends Controller
{
    public function index(Request $request): View
    {
        $filters = $this->filters($request);
        $from = $filters['from'];
        $to = $filters['to'];
        $paymentMethod = $filters['payment_method'];
        $paidStatuses = [Order::STATUS_PAID, Order::STATUS_PROCESSING, Order::STATUS_COMPLETED];

        $filteredOrders = Order::query()
            ->when($from, fn ($query) => $query->whereDate('created_at', '>=', $from))
            ->when($to, fn ($query) => $query->whereDate('created_at', '<=', $to))
            ->when($paymentMethod, fn ($query) => $query->where('payment_method', $paymentMethod));

        $settledOrders = (clone $filteredOrders)->whereIn('status', $paidStatuses);
        $pendingOrders = (clone $filteredOrders)->where('status', Order::STATUS_PENDING);

        $summary = [
            'gross_revenue' => (float) (clone $settledOrders)->sum('total_price'),
            'pending_revenue' => (float) (clone $pendingOrders)->sum('total_price'),
            'transaction_count' => (int) (clone $filteredOrders)->count(),
            'settled_count' => (int) (clone $settledOrders)->count(),
            'avg_ticket' => (float) ((clone $settledOrders)->avg('total_price') ?? 0),
            'cancelled_count' => (int) (clone $filteredOrders)->where('status', Order::STATUS_CANCELLED)->count(),
        ];

        $dailyRevenueRows = (clone $settledOrders)
            ->selectRaw('DATE(created_at) as date')
            ->selectRaw('SUM(total_price) as revenue')
            ->selectRaw('COUNT(*) as transactions')
            ->groupBy('date')
            ->orderBy('date')
            ->get()
            ->keyBy('date');

        $dailyRevenue = collect();
        $cursor = Carbon::parse($from);
        $end = Carbon::parse($to);

        while ($cursor->lte($end)) {
            $dateKey = $cursor->toDateString();
            $row = $dailyRevenueRows->get($dateKey);

            $dailyRevenue->push([
                'date' => $dateKey,
                'label' => $cursor->format('d M'),
                'revenue' => (float) ($row->revenue ?? 0),
                'transactions' => (int) ($row->transactions ?? 0),
            ]);

            $cursor->addDay();
        }

        $favoriteMenus = DB::table('order_items')
            ->join('orders', 'orders.id', '=', 'order_items.order_id')
            ->leftJoin('menus', 'menus.id', '=', 'order_items.menu_id')
            ->when($from, fn ($query) => $query->whereDate('orders.created_at', '>=', $from))
            ->when($to, fn ($query) => $query->whereDate('orders.created_at', '<=', $to))
            ->when($paymentMethod, fn ($query) => $query->where('orders.payment_method', $paymentMethod))
            ->whereIn('orders.status', $paidStatuses)
            ->selectRaw("COALESCE(menus.name, 'Menu dihapus') as menu_name")
            ->selectRaw('SUM(order_items.quantity) as total_qty')
            ->selectRaw('SUM(order_items.quantity * order_items.price) as total_revenue')
            ->groupBy('menu_name')
            ->orderByDesc('total_qty')
            ->limit(7)
            ->get();

        $paymentBreakdown = (clone $settledOrders)
            ->select('payment_method')
            ->selectRaw('COUNT(*) as total_transactions')
            ->selectRaw('SUM(total_price) as total_revenue')
            ->groupBy('payment_method')
            ->orderByDesc('total_revenue')
            ->get();

        $statusBreakdown = (clone $filteredOrders)
            ->select('status')
            ->selectRaw('COUNT(*) as total')
            ->groupBy('status')
            ->orderByDesc('total')
            ->get();

        $posQuery = PosTransaction::query()->where('payment_status','PAID')->where('status','PAID')
            ->whereDate('created_at','>=',$from)->whereDate('created_at','<=',$to)
            ->when($filters['cashier_id'],fn($q,$v)=>$q->where('user_id',$v))
            ->when($filters['shift_id'],fn($q,$v)=>$q->where('cashier_shift_id',$v))
            ->when($filters['pos_status'],fn($q,$v)=>$q->where('status',$v))
            ->when($paymentMethod,fn($q,$v)=>$q->whereHas('payments',fn($p)=>$p->where('payment_method',strtoupper($v))));
        $posIds=(clone $posQuery)->pluck('id');
        $posSummary=['transactions'=>(clone $posQuery)->count(),'gross'=>(float)(clone $posQuery)->sum('subtotal'),'discount'=>(float)(clone $posQuery)->sum('discount'),'tax'=>(float)(clone $posQuery)->sum('tax'),'service'=>(float)(clone $posQuery)->sum('service_charge'),'net'=>(float)(clone $posQuery)->sum('grand_total'),'void_refund'=>(float)DB::table('pos_void_logs')->whereIn('pos_transaction_id',PosTransaction::whereDate('created_at','>=',$from)->whereDate('created_at','<=',$to)->pluck('id'))->sum('amount')];
        $posPaymentBreakdown=DB::table('pos_transaction_payments')->whereIn('pos_transaction_id',$posIds)->select('payment_method')->selectRaw('SUM(amount) total')->groupBy('payment_method')->pluck('total','payment_method');

        $recentTransactions = (clone $filteredOrders)
            ->withCount('items')
            ->latest('created_at')
            ->limit(10)
            ->get();

        return view('admin.finance.index', [
            'summary' => $summary,
            'dailyRevenue' => $dailyRevenue,
            'favoriteMenus' => $favoriteMenus,
            'paymentBreakdown' => $paymentBreakdown,
            'statusBreakdown' => $statusBreakdown,
            'recentTransactions' => $recentTransactions,
            'filters' => [
                'from' => $from,
                'to' => $to,
                'payment_method' => $paymentMethod,
            ],
            'paidStatuses' => $paidStatuses,
            'posSummary'=>$posSummary,'posPaymentBreakdown'=>$posPaymentBreakdown,
            'posCashiers'=>User::whereIn('role',['admin','kasir'])->orderBy('name')->get(['id','name']),
        ]);
    }

    public function export(Request $request, XlsxWriter $xlsx): BinaryFileResponse
    {
        $filters = $this->filters($request);
        $paidStatuses = [Order::STATUS_PAID, Order::STATUS_PROCESSING, Order::STATUS_COMPLETED];
        $orders = Order::query()
            ->with(['items.menu:id,name'])
            ->withCount('items')
            ->whereDate('created_at', '>=', $filters['from'])
            ->whereDate('created_at', '<=', $filters['to'])
            ->when($filters['payment_method'], fn ($query) => $query->where('payment_method', $filters['payment_method']))
            ->orderBy('created_at')
            ->get();

        $settled = $orders->whereIn('status', $paidStatuses);
        $pending = $orders->where('status', Order::STATUS_PENDING);
        $paymentLabel = $filters['payment_method'] ? strtoupper($filters['payment_method']) : 'Semua Metode';

        $summaryRows = [
            ['LAPORAN KEUANGAN SMART CAFE', ''],
            ['Periode', $filters['from'].' s/d '.$filters['to']],
            ['Metode Pembayaran', $paymentLabel],
            ['', ''],
            ['RINGKASAN', 'NILAI'],
            ['Revenue Tercatat', 'Rp '.number_format((float) $settled->sum('total_price'), 0, ',', '.')],
            ['Menunggu Pembayaran', 'Rp '.number_format((float) $pending->sum('total_price'), 0, ',', '.')],
            ['Total Transaksi', $orders->count()],
            ['Transaksi Terbayar / Selesai', $settled->count()],
            ['Rata-rata Transaksi', 'Rp '.number_format((float) ($settled->avg('total_price') ?? 0), 0, ',', '.')],
            ['Transaksi Dibatalkan', $orders->where('status', Order::STATUS_CANCELLED)->count()],
            ['Diekspor Pada', now()->format('d/m/Y H:i:s')],
        ];

        $transactionRows = [[
            'ID', 'Tanggal', 'Pelanggan', 'WhatsApp', 'Tipe', 'Meja', 'Metode', 'Status', 'Jumlah Item', 'Total',
        ]];
        $detailRows = [[
            'ID Order', 'Tanggal', 'Menu', 'Jumlah', 'Harga', 'Subtotal', 'Catatan',
        ]];

        foreach ($orders as $order) {
            $transactionRows[] = [
                $order->id,
                $order->created_at->format('d/m/Y H:i:s'),
                $order->customer_name,
                $order->whatsapp_number,
                $order->type,
                $order->table_number ?: '-',
                strtoupper($order->payment_method),
                strtoupper($order->status),
                $order->items_count,
                (float) $order->total_price,
            ];

            foreach ($order->items as $item) {
                $detailRows[] = [
                    $order->id,
                    $order->created_at->format('d/m/Y H:i:s'),
                    $item->menu?->name ?? 'Menu dihapus',
                    (int) $item->quantity,
                    (float) $item->price,
                    (float) $item->price * (int) $item->quantity,
                    collect($item->notes ?? [])->flatten()->filter()->implode(', '),
                ];
            }
        }

        $path = $xlsx->create([
            [
                'name' => 'Ringkasan', 'rows' => $summaryRows, 'header_rows' => [1, 5],
                'widths' => [1 => 32, 2 => 28],
            ],
            [
                'name' => 'Transaksi', 'rows' => $transactionRows, 'header_rows' => [1],
                'currency_columns' => [10],
                'widths' => [1 => 10, 2 => 20, 3 => 24, 4 => 18, 5 => 14, 6 => 10, 7 => 14, 8 => 16, 9 => 14, 10 => 18],
            ],
            [
                'name' => 'Detail Item', 'rows' => $detailRows, 'header_rows' => [1],
                'currency_columns' => [5, 6],
                'widths' => [1 => 12, 2 => 20, 3 => 28, 4 => 12, 5 => 16, 6 => 16, 7 => 35],
            ],
        ]);

        $filename = "laporan-keuangan-{$filters['from']}-{$filters['to']}.xlsx";

        return response()->download($path, $filename, [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
        ])->deleteFileAfterSend(true);
    }

    /** @return array<string,mixed> */
    private function filters(Request $request): array
    {
        $validated = $request->validate([
            'from' => ['nullable', 'date'],
            'to' => ['nullable', 'date', 'after_or_equal:from'],
            'payment_method' => ['nullable', Rule::in(array_unique([Order::PAYMENT_QRIS,Order::PAYMENT_CASHIER,...array_map('strtolower',PosService::METHODS)]))],
            'cashier_id'=>['nullable','exists:users,id'],'shift_id'=>['nullable','exists:cashier_shifts,id'],'pos_status'=>['nullable',Rule::in(['PAID','OPEN','VOID','REFUNDED'])],
        ]);

        return [
            'from' => $validated['from'] ?? now()->startOfMonth()->toDateString(),
            'to' => $validated['to'] ?? now()->toDateString(),
            'payment_method' => $validated['payment_method'] ?? null,
            'cashier_id'=>$validated['cashier_id']??null,'shift_id'=>$validated['shift_id']??null,'pos_status'=>$validated['pos_status']??null,
        ];
    }
}
