@extends('layouts.app')

@section('title', 'Smart Cafe - Daftar Pesanan')
@section('page_title', 'Daftar Pesanan')

@section('content')
<div class="max-w-7xl mx-auto space-y-6">

    @if (session('order_status_updated'))
        <div class="p-4 bg-emerald-500/10 border border-emerald-500/20 rounded-2xl text-sm font-semibold text-emerald-600 dark:text-emerald-400 flex items-center gap-3">
            <i data-lucide="check-circle" class="w-5 h-5"></i>
            <span>{{ session('order_status_updated') }}</span>
        </div>
    @endif

    <!-- Filter Bar -->
    <form class="bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-3xl p-6 shadow-sm flex flex-wrap items-end gap-4" method="GET" action="{{ route('orders.index') }}" aria-label="Filter daftar pesanan">
        <div class="flex-1 min-w-[200px]">
            <label for="status" class="block text-xs font-bold text-slate-700 dark:text-slate-300 uppercase tracking-wider mb-2">Status</label>
            <select id="status" name="status" class="w-full h-10 px-3 border border-slate-200 dark:border-slate-800 rounded-xl bg-slate-50 dark:bg-slate-950 text-sm focus:outline-none focus:ring-2 focus:ring-emerald-500/20 focus:border-emerald-500 dark:text-white">
                <option value="">Semua Status</option>
                @foreach ($statuses as $status)
                    <option value="{{ $status }}" @selected($selectedStatus === $status)>{{ ucfirst($status) }}</option>
                @endforeach
            </select>
        </div>

        <div class="flex-1 min-w-[200px]">
            <label for="date" class="block text-xs font-bold text-slate-700 dark:text-slate-300 uppercase tracking-wider mb-2">Tanggal</label>
            <input id="date" name="date" type="date" value="{{ $selectedDate }}" class="w-full h-10 px-4 border border-slate-200 dark:border-slate-800 rounded-xl bg-slate-50 dark:bg-slate-950 text-sm focus:outline-none focus:ring-2 focus:ring-emerald-500/20 focus:border-emerald-500 dark:text-white">
        </div>

        <div class="flex items-center gap-2 w-full sm:w-auto">
            <button class="flex-1 sm:flex-initial h-10 px-6 bg-emerald-600 hover:bg-emerald-500 text-white rounded-xl text-xs font-bold shadow transition duration-200 flex items-center justify-center gap-1.5" type="submit">
                <i data-lucide="filter" class="w-4 h-4"></i>
                <span>Filter</span>
            </button>
            <a class="flex-1 sm:flex-initial h-10 px-6 bg-slate-100 hover:bg-slate-200 dark:bg-slate-800 dark:hover:bg-slate-700 text-slate-700 dark:text-slate-300 rounded-xl text-xs font-bold transition duration-200 flex items-center justify-center gap-1.5" href="{{ route('orders.index') }}">
                <i data-lucide="rotate-ccw" class="w-4 h-4"></i>
                <span>Reset</span>
            </a>
        </div>
    </form>

    <!-- Orders Table Card -->
    <div class="bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-3xl shadow-sm overflow-hidden">
        @if ($orders->isEmpty())
            <div class="text-center py-16 px-6">
                <i data-lucide="receipt" class="w-12 h-12 text-slate-300 dark:text-slate-700 mx-auto mb-3"></i>
                <p class="text-sm text-slate-500 font-semibold">Belum ada pesanan yang sesuai filter.</p>
            </div>
        @else
            <div class="overflow-x-auto">
                <table class="w-full text-left border-collapse">
                    <thead>
                        <tr class="border-b border-slate-100 dark:border-slate-800 bg-slate-50/50 dark:bg-slate-950/20 text-xs font-bold text-slate-400 dark:text-slate-500 uppercase tracking-wider">
                            <th class="py-4 px-6">ID</th>
                            <th class="py-4 px-6">Pelanggan</th>
                            <th class="py-4 px-6">Tipe</th>
                            <th class="py-4 px-6">Item</th>
                            <th class="py-4 px-6">Total</th>
                            <th class="py-4 px-6">Status</th>
                            <th class="py-4 px-6">Waktu</th>
                            <th class="py-4 px-6 text-center">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 dark:divide-slate-800 text-sm">
                        @foreach ($orders as $order)
                            <tr class="hover:bg-slate-50/60 dark:hover:bg-slate-950/20 transition">
                                <td class="py-4 px-6 font-bold text-slate-900 dark:text-white">#{{ $order->id }}</td>
                                <td class="py-4 px-6">
                                    <div class="font-bold text-slate-900 dark:text-white">{{ $order->customer_name }}</div>
                                    <div class="text-xs text-slate-500 mt-0.5">{{ $order->whatsapp_number }}</div>
                                </td>
                                <td class="py-4 px-6">
                                    <span class="font-semibold text-slate-700 dark:text-slate-300 uppercase text-xs">{{ $order->type }}</span>
                                    @if ($order->table_number)
                                        <div class="text-xs text-slate-500 mt-0.5">Meja {{ $order->table_number }}</div>
                                    @endif
                                </td>
                                <td class="py-4 px-6 font-medium">{{ $order->items_count }} item</td>
                                <td class="py-4 px-6 font-extrabold text-emerald-600 dark:text-emerald-400">Rp {{ number_format((float) $order->total_price, 0, ',', '.') }}</td>
                                <td class="py-4 px-6">
                                    <span class="px-2.5 py-1 text-xs font-bold rounded-full uppercase tracking-wider
                                        @if ($order->status === \App\Models\Order::STATUS_PAID) bg-emerald-500/10 text-emerald-500 
                                        @elseif ($order->status === \App\Models\Order::STATUS_PROCESSING) bg-indigo-500/10 text-indigo-500 
                                        @elseif ($order->status === \App\Models\Order::STATUS_COMPLETED) bg-slate-500/10 text-slate-500 
                                        @elseif ($order->status === \App\Models\Order::STATUS_PENDING) bg-amber-500/10 text-amber-500 
                                        @else bg-rose-500/10 text-rose-500 @endif"
                                    >
                                        {{ $order->status }}
                                    </span>
                                </td>
                                <td class="py-4 px-6">
                                    <div class="font-medium text-slate-800 dark:text-slate-200">{{ $order->created_at->format('d M Y H:i') }}</div>
                                    <div class="text-xs text-slate-500 mt-0.5">{{ $order->created_at->diffForHumans() }}</div>
                                </td>
                                <td class="py-4 px-6 text-center">
                                    <a class="inline-flex items-center gap-1 px-3 py-1.5 bg-slate-100 hover:bg-slate-200 dark:bg-slate-800 dark:hover:bg-slate-700 text-slate-700 dark:text-slate-300 rounded-lg text-xs font-bold transition duration-200" href="{{ route('orders.show', $order) }}">
                                        <i data-lucide="eye" class="w-3.5 h-3.5"></i>
                                        <span>Detail</span>
                                    </a>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            @if ($orders->hasPages())
                <div class="px-6 py-4 border-t border-slate-100 dark:border-slate-800">
                    {{ $orders->links() }}
                </div>
            @endif
        @endif
    </div>

</div>
@endsection
