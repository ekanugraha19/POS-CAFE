@extends('layouts.app')

@section('title', 'Smart Cafe - Detail Pesanan #' . $order->id)
@section('page_title', 'Detail Pesanan #' . $order->id)

@section('content')
<div class="max-w-7xl mx-auto space-y-6">

    @if (session('order_status_updated'))
        <div class="p-4 bg-emerald-500/10 border border-emerald-500/20 rounded-2xl text-sm font-semibold text-emerald-600 dark:text-emerald-400 flex items-center gap-3">
            <i data-lucide="check-circle" class="w-5 h-5"></i>
            <span>{{ session('order_status_updated') }}</span>
        </div>
    @endif

    <!-- Top Action Row -->
    <div class="flex flex-wrap items-center justify-between gap-4 bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-3xl p-4 shadow-sm">
        <div class="flex items-center gap-2">
            <a class="h-10 px-4 border border-slate-200 dark:border-slate-800 hover:bg-slate-50 dark:hover:bg-slate-950 text-slate-700 dark:text-slate-300 rounded-xl text-xs font-bold transition flex items-center gap-1.5" href="{{ route('orders.index') }}">
                <i data-lucide="arrow-left" class="w-4 h-4"></i>
                <span>Daftar Pesanan</span>
            </a>
            @if (auth()->user()?->role !== \App\Models\User::ROLE_DAPUR)
                <a class="h-10 px-4 border border-slate-200 dark:border-slate-800 hover:bg-slate-50 dark:hover:bg-slate-950 text-slate-700 dark:text-slate-300 rounded-xl text-xs font-bold transition flex items-center gap-1.5" href="{{ route('menu.index') }}">
                    <i data-lucide="grid" class="w-4 h-4"></i>
                    <span>Kembali Belanja</span>
                </a>
            @endif
        </div>
        
        <a class="h-10 px-5 bg-emerald-600 hover:bg-emerald-500 text-white rounded-xl text-xs font-bold shadow-md hover:shadow-emerald-500/20 transition flex items-center gap-1.5" href="{{ route('orders.receipt', $order) }}" target="_blank" rel="noopener">
            <i data-lucide="printer" class="w-4 h-4"></i>
            <span>Cetak Struk</span>
        </a>
    </div>

    <!-- Details Grid -->
    <div class="grid grid-cols-1 lg:grid-cols-3 gap-8 items-start">
        
        <!-- Primary detail card: Items list -->
        <div class="lg:col-span-2 space-y-6">
            <section class="bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-3xl shadow-sm overflow-hidden">
                <div class="px-6 py-4 border-b border-slate-100 dark:border-slate-800">
                    <h2 class="text-base font-bold text-slate-900 dark:text-white">Item Pesanan</h2>
                </div>
                
                <div class="overflow-x-auto">
                    <table class="w-full text-left border-collapse">
                        <thead>
                            <tr class="border-b border-slate-100 dark:border-slate-800 bg-slate-50/50 dark:bg-slate-950/20 text-xs font-bold text-slate-400 dark:text-slate-500 uppercase tracking-wider">
                                <th class="py-4 px-6">Menu</th>
                                <th class="py-4 px-6">Catatan Khusus</th>
                                <th class="py-4 px-6 text-right">Qty</th>
                                <th class="py-4 px-6 text-right">Harga</th>
                                <th class="py-4 px-6 text-right">Subtotal</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100 dark:divide-slate-800 text-sm">
                            @foreach ($order->items as $item)
                                <tr>
                                    <td class="py-4 px-6 font-bold text-slate-900 dark:text-white">
                                        {{ $item->menu?->name ?? 'Menu Dihapus' }}
                                    </td>
                                    <td class="py-4 px-6 text-slate-500 text-xs font-medium">
                                        {{ data_get($item->notes, 'request', '-') }}
                                    </td>
                                    <td class="py-4 px-6 text-right font-semibold">{{ $item->quantity }}</td>
                                    <td class="py-4 px-6 text-right text-slate-600 dark:text-slate-400">Rp {{ number_format((float) $item->price, 0, ',', '.') }}</td>
                                    <td class="py-4 px-6 text-right font-extrabold text-slate-900 dark:text-white">Rp {{ number_format((float) $item->price * $item->quantity, 0, ',', '.') }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>

                <div class="px-6 py-4 border-t border-slate-100 dark:border-slate-800 bg-slate-50/30 dark:bg-slate-950/10 flex justify-between items-center">
                    <span class="text-sm font-bold text-slate-500">Total Harga</span>
                    <strong class="text-lg font-black text-emerald-600 dark:text-emerald-400">Rp {{ number_format((float) $order->total_price, 0, ',', '.') }}</strong>
                </div>
            </section>
        </div>

        <!-- Secondary card: Customer & Status Info -->
        <div class="space-y-6">
            <section class="bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-3xl p-6 shadow-sm space-y-6">
                <h2 class="text-base font-bold text-slate-900 dark:text-white pb-3 border-b border-slate-100 dark:border-slate-800">Ringkasan Pesanan</h2>

                <div class="space-y-4 text-sm">
                    <div>
                        <span class="text-[10px] font-bold text-slate-400 dark:text-slate-500 uppercase tracking-wider block">Pelanggan</span>
                        <strong class="text-slate-800 dark:text-slate-200 font-semibold block mt-1">{{ $order->customer_name }}</strong>
                    </div>

                    <div>
                        <span class="text-[10px] font-bold text-slate-400 dark:text-slate-500 uppercase tracking-wider block">Nomor WhatsApp</span>
                        <a href="https://wa.me/{{ preg_replace('/[^0-9]/', '', $order->whatsapp_number) }}" target="_blank" class="text-emerald-600 dark:text-emerald-400 hover:underline font-semibold block mt-1 flex items-center gap-1">
                            <i data-lucide="message-circle" class="w-4 h-4 shrink-0"></i>
                            <span>{{ $order->whatsapp_number }}</span>
                        </a>
                    </div>

                    <div>
                        <span class="text-[10px] font-bold text-slate-400 dark:text-slate-500 uppercase tracking-wider block">Tipe & Lokasi</span>
                        <span class="text-slate-800 dark:text-slate-200 font-semibold block mt-1 uppercase text-xs">
                            {{ $order->type }} 
                            @if ($order->table_number)
                                (Meja {{ $order->table_number }})
                            @endif
                        </span>
                    </div>

                    <div>
                        <span class="text-[10px] font-bold text-slate-400 dark:text-slate-500 uppercase tracking-wider block">Waktu Pemesanan</span>
                        <strong class="text-slate-800 dark:text-slate-200 font-semibold block mt-1">{{ $order->created_at->format('d M Y H:i') }}</strong>
                        <span class="text-xs text-slate-500 block mt-0.5">{{ $order->created_at->diffForHumans() }}</span>
                    </div>

                    <div>
                        <span class="text-[10px] font-bold text-slate-400 dark:text-slate-500 uppercase tracking-wider block">Status Saat Ini</span>
                        <span class="inline-flex mt-1 px-3 py-1 text-xs font-bold rounded-full uppercase tracking-wider
                            @if ($order->status === \App\Models\Order::STATUS_PAID) bg-emerald-500/10 text-emerald-500 
                            @elseif ($order->status === \App\Models\Order::STATUS_PROCESSING) bg-indigo-500/10 text-indigo-500 
                            @elseif ($order->status === \App\Models\Order::STATUS_COMPLETED) bg-slate-500/10 text-slate-500 
                            @elseif ($order->status === \App\Models\Order::STATUS_PENDING) bg-amber-500/10 text-amber-500 
                            @else bg-rose-500/10 text-rose-500 @endif"
                        >
                            {{ $order->status }}
                        </span>
                    </div>
                </div>
            </section>

            <!-- Status Modifier Form (Admin/Dapur) -->
            @if (in_array(auth()->user()?->role, [\App\Models\User::ROLE_ADMIN, \App\Models\User::ROLE_DAPUR], true))
                <section class="bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-3xl p-6 shadow-sm space-y-4">
                    <h2 class="text-base font-bold text-slate-900 dark:text-white pb-3 border-b border-slate-100 dark:border-slate-800">Kelola Status Pesanan</h2>
                    
                    <form method="POST" action="{{ route('orders.update-status', $order) }}" class="space-y-4">
                        @csrf
                        @method('PATCH')
                        
                        <div>
                            <label for="status" class="block text-xs font-bold text-slate-700 dark:text-slate-300 uppercase tracking-wider mb-2">Pilih Status Baru</label>
                            <select id="status" name="status" class="w-full h-10 px-3 border border-slate-200 dark:border-slate-800 rounded-xl bg-slate-50 dark:bg-slate-950 text-sm focus:outline-none focus:ring-2 focus:ring-emerald-500/20 focus:border-emerald-500 dark:text-white">
                                @foreach ($statuses as $status)
                                    <option value="{{ $status }}" @selected($order->status === $status)>{{ ucfirst($status) }}</option>
                                @endforeach
                            </select>
                        </div>

                        <button class="w-full h-11 bg-emerald-600 hover:bg-emerald-500 text-white rounded-xl text-sm font-semibold shadow transition duration-200 flex items-center justify-center gap-2">
                            <i data-lucide="save" class="w-4 h-4"></i>
                            <span>Simpan Perubahan</span>
                        </button>
                    </form>
                </section>
            @endif
        </div>

    </div>

</div>
@endsection
