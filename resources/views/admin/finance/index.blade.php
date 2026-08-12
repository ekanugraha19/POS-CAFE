@extends('layouts.app')

@section('title', 'Laporan Keuangan — Smart Cafe')
@section('page_title', 'Laporan Keuangan')

@section('content')
<div>
    {{-- Filter Toolbar --}}
    <div class="bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-2xl shadow-sm mb-6">
        <div class="px-6 py-4 border-b border-slate-100 dark:border-slate-800 flex items-center gap-3">
            <div class="w-8 h-8 rounded-lg bg-sky-100 dark:bg-sky-900/30 flex items-center justify-center">
                <i data-lucide="filter" class="w-4 h-4 text-sky-600 dark:text-sky-400"></i>
            </div>
            <h2 class="text-base font-bold text-slate-800 dark:text-slate-100">Filter Laporan</h2>
        </div>
        <form method="GET" action="{{ route('admin.finance.index') }}" class="p-6">
            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4 items-end">
                <div class="flex flex-col gap-1.5">
                    <label for="from" class="text-xs font-semibold text-slate-500 dark:text-slate-400 uppercase tracking-wider">Dari Tanggal</label>
                    <input id="from" type="date" name="from" value="{{ $filters['from'] }}"
                           class="w-full min-h-[42px] border border-slate-200 dark:border-slate-700 rounded-xl bg-white dark:bg-slate-800 text-slate-800 dark:text-slate-100 px-3 text-sm font-medium focus:outline-none focus:ring-2 focus:ring-sky-500 transition">
                </div>
                <div class="flex flex-col gap-1.5">
                    <label for="to" class="text-xs font-semibold text-slate-500 dark:text-slate-400 uppercase tracking-wider">Sampai Tanggal</label>
                    <input id="to" type="date" name="to" value="{{ $filters['to'] }}"
                           class="w-full min-h-[42px] border border-slate-200 dark:border-slate-700 rounded-xl bg-white dark:bg-slate-800 text-slate-800 dark:text-slate-100 px-3 text-sm font-medium focus:outline-none focus:ring-2 focus:ring-sky-500 transition">
                </div>
                <div class="flex flex-col gap-1.5">
                    <label for="payment_method" class="text-xs font-semibold text-slate-500 dark:text-slate-400 uppercase tracking-wider">Metode Bayar</label>
                    <select id="payment_method" name="payment_method"
                            class="w-full min-h-[42px] border border-slate-200 dark:border-slate-700 rounded-xl bg-white dark:bg-slate-800 text-slate-800 dark:text-slate-100 px-3 text-sm font-medium focus:outline-none focus:ring-2 focus:ring-sky-500 transition">
                        <option value="">Semua metode</option>
                        <option value="qris" @selected($filters['payment_method'] === 'qris')>QRIS</option>
                        <option value="cashier" @selected($filters['payment_method'] === 'cashier')>Kasir</option>
                        @foreach (\App\Services\PosService::METHODS as $method)
                            <option value="{{ strtolower($method) }}" @selected($filters['payment_method'] === strtolower($method))>{{ str_replace('_', ' ', $method) }} (POS)</option>
                        @endforeach
                    </select>
                </div>
                <div class="flex items-center gap-2 flex-wrap">
                    <button type="submit"
                            class="inline-flex items-center gap-2 px-5 py-2.5 rounded-xl bg-sky-600 hover:bg-sky-500 text-white text-sm font-bold shadow-md shadow-sky-600/20 transition">
                        <i data-lucide="search" class="w-4 h-4"></i> Terapkan
                    </button>
                    <a href="{{ route('admin.finance.index') }}"
                       class="inline-flex items-center gap-2 px-4 py-2.5 rounded-xl border border-slate-200 dark:border-slate-700 text-slate-600 dark:text-slate-400 hover:bg-slate-50 dark:hover:bg-slate-800 text-sm font-semibold transition">
                        <i data-lucide="rotate-ccw" class="w-4 h-4"></i> Reset
                    </a>
                    <a href="{{ route('admin.finance.export', array_filter($filters, fn ($value) => filled($value))) }}"
                       class="inline-flex items-center gap-2 px-4 py-2.5 rounded-xl bg-emerald-600 hover:bg-emerald-500 text-white text-sm font-bold shadow-md shadow-emerald-600/20 transition">
                        <i data-lucide="file-spreadsheet" class="w-4 h-4"></i> Export Excel
                    </a>
                </div>
            </div>
        </form>
    </div>

    <section class="mb-6 rounded-3xl border border-emerald-500/20 bg-emerald-500/5 p-5">
        <div class="mb-4 flex items-center justify-between"><div><h2 class="text-lg font-extrabold">Penjualan POS</h2><p class="text-xs text-slate-500">Hanya transaksi POS dengan payment PAID; void/refund tidak dihitung sebagai penjualan.</p></div><a href="{{ route('transactions.index') }}" class="text-sm font-bold text-emerald-600">Detail transaksi</a></div>
        <div class="grid grid-cols-2 gap-3 md:grid-cols-4 xl:grid-cols-7">@foreach(['Transaksi'=>$posSummary['transactions'],'Gross Sales'=>$posSummary['gross'],'Diskon'=>$posSummary['discount'],'Pajak'=>$posSummary['tax'],'Service'=>$posSummary['service'],'Net Sales'=>$posSummary['net'],'Void/Refund'=>$posSummary['void_refund']] as $label=>$value)<div class="rounded-2xl border border-slate-200 bg-white p-4 dark:border-slate-800 dark:bg-slate-900"><p class="text-xs text-slate-500">{{ $label }}</p><b class="mt-1 block">{{ $label==='Transaksi'?$value:'Rp '.number_format($value,0,',','.') }}</b></div>@endforeach</div>
        <div class="mt-4 grid grid-cols-2 gap-2 md:grid-cols-3 xl:grid-cols-6">@foreach(\App\Services\PosService::METHODS as $method)<div class="rounded-xl bg-white/80 p-3 dark:bg-slate-900"><p class="text-[10px] font-bold uppercase text-slate-400">{{ str_replace('_',' ',$method) }}</p><b class="mt-1 block text-sm">Rp {{ number_format($posPaymentBreakdown[$method]??0,0,',','.') }}</b></div>@endforeach</div>
    </section>

    {{-- Summary Cards --}}
    <div class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-4 gap-4 mb-6">
        {{-- Revenue Tercatat --}}
        <div class="bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-2xl p-5 shadow-sm">
            <div class="flex items-center gap-3 mb-3">
                <div class="w-9 h-9 rounded-xl bg-emerald-100 dark:bg-emerald-900/30 flex items-center justify-center">
                    <i data-lucide="trending-up" class="w-5 h-5 text-emerald-600 dark:text-emerald-400"></i>
                </div>
                <p class="text-xs font-semibold text-slate-500 dark:text-slate-400 uppercase tracking-wider">Revenue Tercatat</p>
            </div>
            <p class="text-2xl font-extrabold text-slate-800 dark:text-slate-100 leading-tight">Rp {{ number_format($summary['gross_revenue'], 0, ',', '.') }}</p>
            <p class="text-xs text-slate-400 mt-1.5">{{ $summary['settled_count'] }} transaksi terbayar / selesai</p>
        </div>

        {{-- Menunggu Pembayaran --}}
        <div class="bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-2xl p-5 shadow-sm">
            <div class="flex items-center gap-3 mb-3">
                <div class="w-9 h-9 rounded-xl bg-amber-100 dark:bg-amber-900/30 flex items-center justify-center">
                    <i data-lucide="clock" class="w-5 h-5 text-amber-600 dark:text-amber-400"></i>
                </div>
                <p class="text-xs font-semibold text-slate-500 dark:text-slate-400 uppercase tracking-wider">Menunggu Pembayaran</p>
            </div>
            <p class="text-2xl font-extrabold text-slate-800 dark:text-slate-100 leading-tight">Rp {{ number_format($summary['pending_revenue'], 0, ',', '.') }}</p>
            <p class="text-xs text-slate-400 mt-1.5">Nilai transaksi pending</p>
        </div>

        {{-- Rata-rata Transaksi --}}
        <div class="bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-2xl p-5 shadow-sm">
            <div class="flex items-center gap-3 mb-3">
                <div class="w-9 h-9 rounded-xl bg-violet-100 dark:bg-violet-900/30 flex items-center justify-center">
                    <i data-lucide="bar-chart-2" class="w-5 h-5 text-violet-600 dark:text-violet-400"></i>
                </div>
                <p class="text-xs font-semibold text-slate-500 dark:text-slate-400 uppercase tracking-wider">Rata-rata Transaksi</p>
            </div>
            <p class="text-2xl font-extrabold text-slate-800 dark:text-slate-100 leading-tight">Rp {{ number_format($summary['avg_ticket'], 0, ',', '.') }}</p>
            <p class="text-xs text-slate-400 mt-1.5">Average ticket per order</p>
        </div>

        {{-- Total Aktivitas --}}
        <div class="bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-2xl p-5 shadow-sm">
            <div class="flex items-center gap-3 mb-3">
                <div class="w-9 h-9 rounded-xl bg-rose-100 dark:bg-rose-900/30 flex items-center justify-center">
                    <i data-lucide="activity" class="w-5 h-5 text-rose-600 dark:text-rose-400"></i>
                </div>
                <p class="text-xs font-semibold text-slate-500 dark:text-slate-400 uppercase tracking-wider">Total Aktivitas</p>
            </div>
            <p class="text-2xl font-extrabold text-slate-800 dark:text-slate-100 leading-tight">{{ number_format($summary['transaction_count'], 0, ',', '.') }}</p>
            <p class="text-xs text-slate-400 mt-1.5">{{ $summary['cancelled_count'] }} dibatalkan</p>
        </div>
    </div>

    {{-- Charts Row --}}
    <div class="grid grid-cols-1 xl:grid-cols-3 gap-6 mb-6">

        {{-- Daily Revenue Bar Chart --}}
        <div class="xl:col-span-2 bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-2xl shadow-sm p-6">
            <h2 class="text-base font-bold text-slate-800 dark:text-slate-100 mb-1">Tren Revenue Harian</h2>
            <p class="text-xs text-slate-400 mb-5">Nilai transaksi per hari (status: paid / processing / completed)</p>

            @php
                $maxRevenue = max(1, (int) $dailyRevenue->max('revenue'));
                $chartH = 180;
            @endphp

            <div class="flex items-end gap-1.5 overflow-x-auto" style="min-height: {{ $chartH + 32 }}px">
                @foreach ($dailyRevenue as $point)
                    @php
                        $barH = max(4, (int) round(($point['revenue'] / $maxRevenue) * $chartH));
                        $isEmpty = $point['revenue'] <= 0;
                    @endphp
                    <div class="flex flex-col items-center gap-1 min-w-[28px] flex-1"
                         title="{{ $point['label'] }} • Rp {{ number_format($point['revenue'], 0, ',', '.') }} • {{ $point['transactions'] }} trx">
                        <span class="text-[10px] font-semibold text-slate-400">{{ $point['transactions'] ?: '' }}</span>
                        <div class="w-full flex items-end" style="height: {{ $chartH }}px;">
                            <div class="w-full rounded-t-lg transition-all {{ $isEmpty ? 'bg-slate-100 dark:bg-slate-800' : 'bg-emerald-500 dark:bg-emerald-600' }}"
                                 style="height: {{ $isEmpty ? 4 : $barH }}px;
                                        box-shadow: {{ $isEmpty ? 'none' : '0 4px 12px rgba(16,185,129,.25)' }}"></div>
                        </div>
                        <span class="text-[10px] font-medium text-slate-400 truncate w-full text-center">{{ $point['label'] }}</span>
                    </div>
                @endforeach
            </div>
        </div>

        {{-- Highlight Performa --}}
        <div class="bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-2xl shadow-sm p-6">
            <h2 class="text-base font-bold text-slate-800 dark:text-slate-100 mb-1">Highlight Performa</h2>
            <p class="text-xs text-slate-400 mb-5">Evaluasi cepat operasional harian</p>

            <div class="space-y-3">
                <div class="p-3.5 rounded-xl bg-slate-50 dark:bg-slate-800 border border-slate-100 dark:border-slate-700">
                    <p class="text-[10px] text-slate-400 font-semibold uppercase tracking-wider mb-1">Menu Favorit</p>
                    <p class="text-sm font-bold text-slate-800 dark:text-slate-100">{{ optional($favoriteMenus->first())->menu_name ?? 'Belum ada data' }}</p>
                </div>
                <div class="p-3.5 rounded-xl bg-slate-50 dark:bg-slate-800 border border-slate-100 dark:border-slate-700">
                    <p class="text-[10px] text-slate-400 font-semibold uppercase tracking-wider mb-1">Metode Pembayaran Dominan</p>
                    <p class="text-sm font-bold text-slate-800 dark:text-slate-100">{{ strtoupper(optional($paymentBreakdown->sortByDesc('total_revenue')->first())->payment_method ?? '-') }}</p>
                </div>
                <div class="p-3.5 rounded-xl bg-slate-50 dark:bg-slate-800 border border-slate-100 dark:border-slate-700">
                    <p class="text-[10px] text-slate-400 font-semibold uppercase tracking-wider mb-1">Status Terbanyak</p>
                    <p class="text-sm font-bold text-slate-800 dark:text-slate-100 uppercase">{{ optional($statusBreakdown->sortByDesc('total')->first())->status ?? '-' }}</p>
                </div>
            </div>
        </div>
    </div>

    {{-- Menu Favorit + Komposisi Pembayaran --}}
    <div class="grid grid-cols-1 xl:grid-cols-2 gap-6 mb-6">

        {{-- Menu Favorit List --}}
        <div class="bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-2xl shadow-sm p-6">
            <h2 class="text-base font-bold text-slate-800 dark:text-slate-100 mb-1">Menu Favorit</h2>
            <p class="text-xs text-slate-400 mb-5">Ranking berdasarkan jumlah item terjual</p>

            @php $maxQty = max(1, (int) $favoriteMenus->max('total_qty')); @endphp

            <div class="space-y-4">
                @forelse ($favoriteMenus as $i => $fMenu)
                    <div class="space-y-1.5">
                        <div class="flex items-center justify-between gap-3 text-sm">
                            <div class="flex items-center gap-2 min-w-0">
                                <span class="w-5 h-5 rounded-full bg-emerald-100 dark:bg-emerald-900/40 text-emerald-700 dark:text-emerald-400 flex items-center justify-center text-[10px] font-bold shrink-0">{{ $i + 1 }}</span>
                                <span class="font-semibold text-slate-800 dark:text-slate-100 truncate">{{ $fMenu->menu_name }}</span>
                            </div>
                            <span class="text-xs text-slate-500 shrink-0">{{ number_format($fMenu->total_qty, 0, ',', '.') }} item</span>
                        </div>
                        <div class="w-full h-2 rounded-full bg-slate-100 dark:bg-slate-800 overflow-hidden">
                            <div class="h-full rounded-full bg-gradient-to-r from-emerald-400 to-emerald-600 transition-all"
                                 style="width: {{ round(($fMenu->total_qty / $maxQty) * 100, 2) }}%"></div>
                        </div>
                        <p class="text-xs text-slate-400 text-right">Rp {{ number_format($fMenu->total_revenue, 0, ',', '.') }}</p>
                    </div>
                @empty
                    <p class="text-sm text-slate-400">Belum ada transaksi pada periode ini.</p>
                @endforelse
            </div>
        </div>

        {{-- Komposisi Pembayaran & Status --}}
        <div class="bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-2xl shadow-sm p-6">
            <h2 class="text-base font-bold text-slate-800 dark:text-slate-100 mb-1">Komposisi Pembayaran & Status</h2>
            <p class="text-xs text-slate-400 mb-5">Channel pembayaran dan progres order</p>

            {{-- Payment Breakdown --}}
            <div class="space-y-3 mb-5">
                @foreach ($paymentBreakdown as $row)
                    <div class="space-y-1.5">
                        <div class="flex items-center justify-between gap-3 text-sm">
                            <span class="font-semibold text-slate-800 dark:text-slate-100">{{ strtoupper($row->payment_method) }}</span>
                            <span class="text-xs text-slate-500">{{ $row->total_transactions }} trx • Rp {{ number_format($row->total_revenue, 0, ',', '.') }}</span>
                        </div>
                        <div class="w-full h-2 rounded-full bg-slate-100 dark:bg-slate-800 overflow-hidden">
                            <div class="h-full rounded-full bg-gradient-to-r from-sky-400 to-sky-600"
                                 style="width: {{ $summary['gross_revenue'] > 0 ? round(($row->total_revenue / $summary['gross_revenue']) * 100, 2) : 0 }}%"></div>
                        </div>
                    </div>
                @endforeach
            </div>

            {{-- Status Breakdown --}}
            <div class="border-t border-slate-100 dark:border-slate-800 pt-4">
                <p class="text-xs font-semibold text-slate-400 uppercase tracking-wider mb-3">Status Breakdown</p>
                <div class="grid grid-cols-2 gap-2.5">
                    @foreach ($statusBreakdown as $row)
                        @php
                            $statusColors = [
                                'pending'    => 'bg-amber-50 dark:bg-amber-900/20 border-amber-200 dark:border-amber-800 text-amber-700 dark:text-amber-300',
                                'paid'       => 'bg-emerald-50 dark:bg-emerald-900/20 border-emerald-200 dark:border-emerald-800 text-emerald-700 dark:text-emerald-300',
                                'processing' => 'bg-sky-50 dark:bg-sky-900/20 border-sky-200 dark:border-sky-800 text-sky-700 dark:text-sky-300',
                                'completed'  => 'bg-teal-50 dark:bg-teal-900/20 border-teal-200 dark:border-teal-800 text-teal-700 dark:text-teal-300',
                                'cancelled'  => 'bg-rose-50 dark:bg-rose-900/20 border-rose-200 dark:border-rose-800 text-rose-700 dark:text-rose-300',
                            ];
                            $color = $statusColors[$row->status] ?? 'bg-slate-50 dark:bg-slate-800 border-slate-200 dark:border-slate-700 text-slate-700 dark:text-slate-300';
                        @endphp
                        <div class="p-3 rounded-xl border {{ $color }}">
                            <p class="text-lg font-extrabold leading-tight">{{ number_format($row->total, 0, ',', '.') }}</p>
                            <p class="text-xs font-semibold uppercase tracking-wider mt-0.5 opacity-80">{{ $row->status }}</p>
                        </div>
                    @endforeach
                </div>
            </div>
        </div>
    </div>

    {{-- Recent Transactions Table --}}
    <div class="bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-2xl shadow-sm overflow-hidden">
        <div class="px-6 py-4 border-b border-slate-100 dark:border-slate-800 flex items-center gap-3">
            <div class="w-8 h-8 rounded-lg bg-slate-100 dark:bg-slate-800 flex items-center justify-center">
                <i data-lucide="receipt" class="w-4 h-4 text-slate-600 dark:text-slate-400"></i>
            </div>
            <div>
                <h2 class="text-base font-bold text-slate-800 dark:text-slate-100">Transaksi Terbaru</h2>
                <p class="text-xs text-slate-400">Audit nilai transaksi dan kondisi pesanan</p>
            </div>
        </div>

        <div class="overflow-x-auto">
            <table class="w-full min-w-[700px]">
                <thead>
                    <tr class="bg-slate-50 dark:bg-slate-800/50">
                        <th class="px-5 py-3 text-left text-xs font-semibold text-slate-500 dark:text-slate-400 uppercase tracking-wider">ID</th>
                        <th class="px-5 py-3 text-left text-xs font-semibold text-slate-500 dark:text-slate-400 uppercase tracking-wider">Waktu</th>
                        <th class="px-5 py-3 text-left text-xs font-semibold text-slate-500 dark:text-slate-400 uppercase tracking-wider">Pelanggan</th>
                        <th class="px-5 py-3 text-left text-xs font-semibold text-slate-500 dark:text-slate-400 uppercase tracking-wider">Metode</th>
                        <th class="px-5 py-3 text-left text-xs font-semibold text-slate-500 dark:text-slate-400 uppercase tracking-wider">Item</th>
                        <th class="px-5 py-3 text-left text-xs font-semibold text-slate-500 dark:text-slate-400 uppercase tracking-wider">Status</th>
                        <th class="px-5 py-3 text-right text-xs font-semibold text-slate-500 dark:text-slate-400 uppercase tracking-wider">Total</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 dark:divide-slate-800">
                    @forelse ($recentTransactions as $order)
                        <tr class="hover:bg-slate-50/60 dark:hover:bg-slate-800/30 transition">
                            <td class="px-5 py-3.5 text-sm font-mono font-semibold text-slate-500 dark:text-slate-400">#{{ $order->id }}</td>
                            <td class="px-5 py-3.5 text-sm text-slate-600 dark:text-slate-400">{{ $order->created_at->format('d M Y H:i') }}</td>
                            <td class="px-5 py-3.5 text-sm font-medium text-slate-800 dark:text-slate-100">{{ $order->customer_name }}</td>
                            <td class="px-5 py-3.5 text-sm font-semibold text-slate-600 dark:text-slate-400 uppercase">{{ $order->payment_method }}</td>
                            <td class="px-5 py-3.5 text-sm text-slate-600 dark:text-slate-400">{{ $order->items_count }} item</td>
                            <td class="px-5 py-3.5">
                                @php
                                    $pillColors = [
                                        'pending'    => 'bg-amber-100 dark:bg-amber-900/30 text-amber-700 dark:text-amber-400',
                                        'paid'       => 'bg-emerald-100 dark:bg-emerald-900/30 text-emerald-700 dark:text-emerald-400',
                                        'processing' => 'bg-sky-100 dark:bg-sky-900/30 text-sky-700 dark:text-sky-400',
                                        'completed'  => 'bg-teal-100 dark:bg-teal-900/30 text-teal-700 dark:text-teal-400',
                                        'cancelled'  => 'bg-rose-100 dark:bg-rose-900/30 text-rose-700 dark:text-rose-400',
                                    ];
                                    $pillClass = $pillColors[$order->status] ?? 'bg-slate-100 dark:bg-slate-800 text-slate-600 dark:text-slate-400';
                                @endphp
                                <span class="inline-flex px-2.5 py-1 rounded-full text-xs font-bold {{ $pillClass }}">{{ $order->status }}</span>
                            </td>
                            <td class="px-5 py-3.5 text-sm font-bold text-slate-800 dark:text-slate-100 text-right">Rp {{ number_format((float) $order->total_price, 0, ',', '.') }}</td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="px-5 py-10 text-center text-sm text-slate-400">Belum ada transaksi pada periode ini.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>
@endsection
