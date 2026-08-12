@extends('layouts.app')

@section('title', 'Smart Cafe - Dashboard Dapur')
@section('page_title', 'Dashboard Dapur')

@section('content')
<div class="max-w-7xl mx-auto space-y-6">

    <!-- Notice Alerts -->
    @if (session('order_status_updated'))
        <div class="p-4 bg-emerald-500/10 border border-emerald-500/20 rounded-2xl text-sm font-semibold text-emerald-600 dark:text-emerald-400 flex items-center gap-3">
            <i data-lucide="check-circle" class="w-5 h-5"></i>
            <span>{{ session('order_status_updated') }}</span>
        </div>
    @endif

    <!-- Stats Cards -->
    <section class="grid grid-cols-1 md:grid-cols-3 gap-4" aria-label="Ringkasan dapur">
        <div class="bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 p-6 rounded-3xl shadow-sm flex items-center justify-between">
            <div>
                <span class="text-[10px] font-bold text-slate-400 uppercase tracking-widest">Harus Dibuat</span>
                <strong class="block text-3xl font-black text-slate-900 dark:text-white mt-1">{{ $stats['paid'] }}</strong>
            </div>
            <div class="w-12 h-12 rounded-2xl bg-amber-500/10 text-amber-500 flex items-center justify-center">
                <i data-lucide="bell" class="w-6 h-6"></i>
            </div>
        </div>

        <div class="bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 p-6 rounded-3xl shadow-sm flex items-center justify-between">
            <div>
                <span class="text-[10px] font-bold text-slate-400 uppercase tracking-widest">Sedang Dibuat</span>
                <strong class="block text-3xl font-black text-slate-900 dark:text-white mt-1">{{ $stats['processing'] }}</strong>
            </div>
            <div class="w-12 h-12 rounded-2xl bg-indigo-500/10 text-indigo-500 flex items-center justify-center">
                <i data-lucide="flame" class="w-6 h-6 animate-pulse"></i>
            </div>
        </div>

        <div class="bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 p-6 rounded-3xl shadow-sm flex items-center justify-between">
            <div>
                <span class="text-[10px] font-bold text-slate-400 uppercase tracking-widest">Akan Datang (Pending)</span>
                <strong class="block text-3xl font-black text-slate-900 dark:text-white mt-1">{{ $stats['pending'] }}</strong>
            </div>
            <div class="w-12 h-12 rounded-2xl bg-slate-500/10 text-slate-500 flex items-center justify-center">
                <i data-lucide="clock" class="w-6 h-6"></i>
            </div>
        </div>
    </section>

    <section class="rounded-3xl border border-slate-200 bg-white shadow-sm dark:border-slate-800 dark:bg-slate-900">
        <div class="flex items-center justify-between border-b border-slate-100 px-6 py-4 dark:border-slate-800"><div><h2 class="font-bold">Antrean POS</h2><p class="text-xs text-slate-500">Order dari kasir, termasuk catatan item.</p></div><span class="rounded-full bg-emerald-500/10 px-3 py-1 text-xs font-bold text-emerald-600">{{ $posOrders->count() }} order</span></div>
        <div class="grid gap-4 p-5 lg:grid-cols-2">
            @forelse($posOrders as $transaction)
                <article class="rounded-2xl border border-slate-200 p-4 dark:border-slate-800"><div class="flex justify-between gap-3"><div><h3 class="font-black">{{ $transaction->invoice_number }}</h3><p class="text-xs text-slate-500">{{ str_replace('_',' ',$transaction->order_type) }} {{ $transaction->table?'· Meja '.$transaction->table->number:'' }} · {{ $transaction->created_at->format('H:i') }}</p></div><span class="h-fit rounded-full bg-amber-500/10 px-2 py-1 text-xs font-bold text-amber-600">{{ $transaction->kitchen_status }}</span></div><div class="mt-4 space-y-3">@foreach($transaction->items as $item)<div class="rounded-xl bg-slate-50 p-3 dark:bg-slate-800/60"><div class="flex items-start justify-between"><div><b>{{ $item->qty }}x {{ $item->product_name }}</b>@if($item->note)<p class="mt-1 text-xs font-semibold text-amber-600">{{ $item->note }}</p>@endif</div><span class="text-xs font-bold">{{ $item->kitchen_status }}</span></div><div class="mt-3 flex flex-wrap gap-2">@foreach(['PROCESS'=>'Mulai','READY'=>'Ready','SERVED'=>'Served'] as $status=>$label)<form method="POST" action="{{ route('kitchen.pos-items.update',$item) }}">@csrf @method('PATCH')<input type="hidden" name="kitchen_status" value="{{ $status }}"><button class="rounded-lg px-3 py-2 text-xs font-bold {{ $status==='PROCESS'?'bg-indigo-600 text-white':($status==='READY'?'bg-emerald-600 text-white':'bg-slate-200 text-slate-700 dark:bg-slate-700 dark:text-white') }}">{{ $label }}</button></form>@endforeach</div></div>@endforeach</div><a href="{{ route('transactions.show',$transaction) }}" class="mt-3 inline-flex text-xs font-bold text-emerald-600">Lihat transaksi</a></article>
            @empty<div class="p-8 text-center text-sm text-slate-400 lg:col-span-2">Belum ada antrean dari POS.</div>@endforelse
        </div>
    </section>

    <!-- Main Board -->
    <div class="grid grid-cols-1 lg:grid-cols-3 gap-8 items-start">
        
        <!-- Processing Queue -->
        <section class="lg:col-span-2 space-y-4">
            <div class="bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-3xl shadow-sm overflow-hidden">
                <div class="px-6 py-4 border-b border-slate-100 dark:border-slate-800 flex items-center justify-between">
                    <div>
                        <h2 class="text-base font-bold text-slate-900 dark:text-white">Pesanan Harus Dibuat</h2>
                        <p class="text-[10px] text-slate-500 mt-1">Status PAID masuk antrean produksi, PROCESSING sedang dikerjakan dapur.</p>
                    </div>
                    <span class="px-3 py-1 bg-amber-500/10 text-amber-500 rounded-full text-xs font-semibold">{{ $makeOrders->count() }} antrean</span>
                </div>

                <div class="p-6 space-y-4">
                    @forelse ($makeOrders as $order)
                        <article class="border border-slate-200 dark:border-slate-800 rounded-2xl p-4 bg-white dark:bg-slate-900 space-y-4 hover:shadow-md transition">
                            <div class="flex items-start justify-between gap-4">
                                <div>
                                    <h3 class="text-base font-black text-slate-900 dark:text-white">#{{ $order->id }} • {{ $order->customer_name }}</h3>
                                    <p class="text-xs text-slate-500 mt-1">
                                        <span class="font-bold text-slate-700 dark:text-slate-300 uppercase">{{ $order->type }}</span>
                                        @if ($order->table_number)
                                            • <span class="bg-slate-100 dark:bg-slate-800 px-1.5 py-0.5 rounded font-mono text-[10px] text-slate-700 dark:text-slate-300">Meja {{ $order->table_number }}</span>
                                        @endif
                                        • {{ $order->created_at->format('H:i') }}
                                    </p>
                                </div>
                                <span class="px-2.5 py-1 text-xs font-bold rounded-full {{ $order->status === \App\Models\Order::STATUS_PAID ? 'bg-amber-500/10 text-amber-500' : 'bg-indigo-500/10 text-indigo-500 animate-pulse' }}">
                                    {{ $order->status === \App\Models\Order::STATUS_PAID ? 'Harus Dibuat' : 'Sedang Dibuat' }}
                                </span>
                            </div>

                            <!-- Cart Items list -->
                            <div class="space-y-2 border-t border-b border-slate-100 dark:border-slate-800/60 py-3">
                                @foreach ($order->items as $item)
                                    <div class="flex items-start gap-3 text-sm">
                                        <span class="w-8 h-8 rounded-lg bg-emerald-500/10 text-emerald-600 dark:text-emerald-400 flex items-center justify-center font-extrabold text-xs shrink-0">
                                            {{ $item->quantity }}x
                                        </span>
                                        <div class="min-w-0">
                                            <strong class="font-bold text-slate-900 dark:text-white">{{ $item->menu?->name ?? 'Menu Dihapus' }}</strong>
                                            @if (data_get($item->notes, 'request'))
                                                <p class="text-xs text-amber-600 dark:text-amber-400 mt-0.5 flex items-center gap-1 font-semibold">
                                                    <i data-lucide="info" class="w-3.5 h-3.5"></i>
                                                    <span>{{ data_get($item->notes, 'request') }}</span>
                                                </p>
                                            @endif
                                        </div>
                                    </div>
                                @endforeach
                            </div>

                            <!-- Actions -->
                            <div class="flex flex-wrap items-center gap-3">
                                @if ($order->status === \App\Models\Order::STATUS_PAID)
                                    <form method="POST" action="{{ route('orders.update-status', $order) }}">
                                        @csrf
                                        @method('PATCH')
                                        <input type="hidden" name="status" value="{{ \App\Models\Order::STATUS_PROCESSING }}">
                                        <button class="px-4 py-2 bg-indigo-600 hover:bg-indigo-500 text-white rounded-xl text-xs font-bold shadow-md hover:shadow-indigo-500/20 transition duration-200 flex items-center gap-1.5" type="submit">
                                            <i data-lucide="flame" class="w-4 h-4"></i>
                                            <span>Mulai Buat</span>
                                        </button>
                                    </form>
                                @endif
                                <form method="POST" action="{{ route('orders.update-status', $order) }}">
                                    @csrf
                                    @method('PATCH')
                                    <input type="hidden" name="status" value="{{ \App\Models\Order::STATUS_COMPLETED }}">
                                    <button class="px-4 py-2 bg-emerald-600 hover:bg-emerald-500 text-white rounded-xl text-xs font-bold shadow-md hover:shadow-emerald-500/20 transition duration-200 flex items-center gap-1.5" type="submit">
                                        <i data-lucide="check" class="w-4 h-4"></i>
                                        <span>Selesai</span>
                                    </button>
                                </form>
                                <a class="px-4 py-2 bg-slate-100 hover:bg-slate-200 dark:bg-slate-800 dark:hover:bg-slate-700 text-slate-700 dark:text-slate-300 rounded-xl text-xs font-bold transition flex items-center gap-1" href="{{ route('orders.show', $order) }}">
                                    <i data-lucide="eye" class="w-4 h-4"></i>
                                    <span>Detail</span>
                                </a>
                            </div>
                        </article>
                    @empty
                        <div class="text-center py-12">
                            <i data-lucide="smile" class="w-12 h-12 text-slate-300 mx-auto mb-3"></i>
                            <p class="text-sm text-slate-500 font-semibold">Semua pesanan selesai dibuat! Bagus sekali!</p>
                        </div>
                    @endforelse
                </div>
            </div>
        </section>

        <!-- Upcoming Queue -->
        <section class="space-y-4">
            <div class="bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-3xl shadow-sm overflow-hidden">
                <div class="px-6 py-4 border-b border-slate-100 dark:border-slate-800">
                    <h2 class="text-base font-bold text-slate-900 dark:text-white">Pesanan Akan Datang</h2>
                    <p class="text-[10px] text-slate-500 mt-1">Status pending menunggu kasir menyelesaikan pembayaran pelanggan.</p>
                </div>

                <div class="divide-y divide-slate-100 dark:divide-slate-800">
                    @forelse ($upcomingOrders as $order)
                        <div class="p-4 flex items-center justify-between gap-4 hover:bg-slate-50 dark:hover:bg-slate-950/20 transition">
                            <div class="min-w-0">
                                <strong class="text-xs font-bold text-slate-900 dark:text-white truncate block">#{{ $order->id }} • {{ $order->customer_name }}</strong>
                                <span class="text-[10px] text-slate-500 mt-1 block">{{ $order->items_count }} item • {{ $order->created_at->format('H:i') }}</span>
                            </div>
                            <span class="px-2 py-0.5 text-[10px] font-bold rounded-full bg-slate-100 dark:bg-slate-800 text-slate-500 dark:text-slate-400">
                                Pending
                            </span>
                        </div>
                    @empty
                        <div class="p-8 text-center text-xs text-slate-500 dark:text-slate-400">
                            Tidak ada pesanan pending saat ini.
                        </div>
                    @endforelse
                </div>
            </div>
        </section>

    </div>

</div>
@endsection
