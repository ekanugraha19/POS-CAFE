@extends('layouts.app')

@section('title', 'Smart Cafe - Menu Kafe')
@section('page_title', 'Menu Kafe')

@section('content')
<div
    x-data="orderMenu(JSON.parse($el.dataset.config))"
    data-config="{{ json_encode([
        'customerName' => old('customer_name', $authUser?->role === \App\Models\User::ROLE_PENGGUNA ? $authUser->name : ''),
        'whatsappNumber' => old('whatsapp_number', $authUser?->role === \App\Models\User::ROLE_PENGGUNA ? ($authUser->phone_number ?? '') : ''),
        'tableNumber' => old('table_number', $scannedTableNumber ?? ''),
        'orderType' => ($tableLocked ?? false) ? \App\Models\Order::TYPE_DINE_IN : old('type', \App\Models\Order::TYPE_DINE_IN),
        'tableLocked' => $tableLocked ?? false,
        'paymentMethod' => old('payment_method', ''),
    ]) }}"
    class="max-w-7xl mx-auto"
>

    <!-- Category Tabs -->
    <div class="mb-6 flex gap-2 overflow-x-auto pb-2 scrollbar-none sticky top-16 bg-slate-50/80 dark:bg-slate-950/80 backdrop-blur-md py-2 z-20">
        <a 
            href="#all"
            class="px-4 py-2 rounded-full text-xs font-semibold border transition duration-200 shrink-0 border-slate-200 dark:border-slate-800 bg-white dark:bg-slate-900 text-slate-700 dark:text-slate-300 hover:bg-slate-50"
        >
            Semua
        </a>
        @foreach ($menusByCategory as $categoryName => $menus)
            <a 
                href="#category-{{ Str::slug($categoryName) }}"
                class="px-4 py-2 rounded-full text-xs font-semibold border border-slate-200 dark:border-slate-800 bg-white dark:bg-slate-900 text-slate-700 dark:text-slate-300 hover:bg-slate-50 transition duration-200 shrink-0"
            >
                {{ $categoryName }}
            </a>
        @endforeach
    </div>

    <!-- Banner / Alert Messages -->
    @if (session('order_success'))
        <div class="mb-6 p-4 bg-emerald-500/10 border border-emerald-500/20 rounded-2xl text-sm font-semibold text-emerald-600 dark:text-emerald-400 flex items-center gap-3">
            <i data-lucide="check-circle" class="w-5 h-5"></i>
            <span>{{ session('order_success') }}</span>
        </div>
    @endif

    @if ($tableLocked ?? false)
        <div class="mb-6 p-4 bg-sky-500/10 border border-sky-500/20 rounded-2xl text-sm font-semibold text-sky-700 dark:text-sky-300 flex items-center gap-3">
            <i data-lucide="scan-line" class="w-5 h-5"></i>
            <span>QR Meja {{ $scannedTableNumber }} terdeteksi. Nomor meja sudah terisi otomatis.</span>
        </div>
    @endif

    @if ($errors->any())
        <div class="mb-6 p-4 bg-rose-500/10 border border-rose-500/20 rounded-2xl text-sm font-semibold text-rose-600 dark:text-rose-400">
            <div class="flex items-center gap-3 mb-2 text-rose-700 dark:text-rose-300">
                <i data-lucide="alert-circle" class="w-5 h-5"></i>
                <strong>Pesanan belum bisa diproses:</strong>
            </div>
            <ul class="list-disc list-inside space-y-1 text-xs text-rose-600 dark:text-rose-400 font-medium">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <div class="grid grid-cols-1 lg:grid-cols-3 gap-8 items-start">
        
        <!-- Left Side: Catalog -->
        <div class="lg:col-span-2 space-y-8">
            
            <!-- Search bar -->
            <div class="relative bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-2xl p-4 shadow-sm">
                <div class="absolute inset-y-0 left-8 flex items-center pointer-events-none text-slate-400">
                    <i data-lucide="search" class="w-5 h-5"></i>
                </div>
                <input 
                    type="text" 
                    x-model="searchQuery" 
                    placeholder="Cari menu kopi, matcha latte, rice bowl..." 
                    class="w-full h-11 pl-12 pr-4 bg-slate-50 dark:bg-slate-950 border border-slate-200 dark:border-slate-800 rounded-xl text-sm focus:outline-none focus:ring-2 focus:ring-emerald-500/20 focus:border-emerald-500 dark:text-white"
                >
            </div>

            @forelse ($menusByCategory as $categoryName => $menus)
                <div 
                    class="category-section space-y-4 scroll-mt-28" 
                    id="category-{{ Str::slug($categoryName) }}"
                    x-show="searchQuery === '' || $el.textContent.toLowerCase().includes(searchQuery.toLowerCase())"
                >
                    <div class="flex items-center justify-between border-b border-slate-200 dark:border-slate-800 pb-2">
                        <h2 class="text-lg font-bold text-slate-800 dark:text-white flex items-center gap-2">
                            <span class="w-2 h-5 bg-emerald-500 rounded-full"></span>
                            {{ $categoryName }}
                        </h2>
                        <span class="text-xs text-slate-500 font-semibold">{{ $menus->count() }} menu</span>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        @foreach ($menus as $menu)
                            <article 
                                x-show="searchQuery === '' || '{{ strtolower($menu->name . ' ' . $menu->description) }}'.includes(searchQuery.toLowerCase())"
                                class="bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-2xl p-4 flex gap-4 hover:shadow-md transition duration-200"
                            >
                                <!-- Menu Image -->
                                <div class="w-24 h-24 rounded-xl overflow-hidden bg-slate-50 dark:bg-slate-950 border border-slate-100 dark:border-slate-800 shrink-0 flex items-center justify-center text-slate-400">
                                    @if ($menu->image)
                                        <img src="{{ $menu->image_url }}" alt="{{ $menu->name }}" class="w-full h-full object-cover">
                                    @else
                                        <!-- Sleek placeholder icon depending on category -->
                                        @if (Str::contains(strtolower($categoryName), 'coffee') || Str::contains(strtolower($categoryName), 'drink'))
                                            <i data-lucide="coffee" class="w-10 h-10 text-emerald-600/30"></i>
                                        @else
                                            <i data-lucide="utensils-crosshatched" class="w-10 h-10 text-emerald-600/30"></i>
                                        @endif
                                    @endif
                                </div>

                                <!-- Menu Details -->
                                <div class="flex-1 flex flex-col justify-between min-w-0">
                                    <div>
                                        <div class="flex items-start justify-between gap-2">
                                            <h3 class="font-bold text-sm text-slate-900 dark:text-white truncate">{{ $menu->name }}</h3>
                                            @if ($menu->is_available)
                                                <span class="text-[10px] font-semibold text-emerald-600 dark:text-emerald-400 bg-emerald-50 dark:bg-emerald-950/30 px-2 py-0.5 rounded-full shrink-0">Tersedia</span>
                                            @else
                                                <span class="text-[10px] font-semibold text-rose-600 dark:text-rose-400 bg-rose-50 dark:bg-rose-950/30 px-2 py-0.5 rounded-full shrink-0">Habis</span>
                                            @endif
                                        </div>
                                        <p class="text-xs text-slate-500 dark:text-slate-400 line-clamp-2 mt-1">{{ $menu->description ?: 'Menu favorit racikan Smart Cafe.' }}</p>
                                    </div>
                                    <div class="flex items-center justify-between mt-2 pt-2 border-t border-slate-50 dark:border-slate-800/40">
                                        <span class="text-sm font-extrabold text-emerald-600 dark:text-emerald-400">Rp {{ number_format((float) $menu->price, 0, ',', '.') }}</span>
                                        <button 
                                            type="button" 
                                            @click="openAddSheet(JSON.parse($el.dataset.menu))"
                                            data-menu="{{ json_encode([
                                                'id' => $menu->id,
                                                'name' => $menu->name,
                                                'price' => (float) $menu->price,
                                                'categoryName' => $categoryName,
                                                'customRequests' => $menu->category?->customRequests?->map(fn ($r) => ['name' => $r->name, 'type' => $r->type])->values() ?? [],
                                            ]) }}"
                                            @disabled(! $menu->is_available)
                                            class="px-3 py-1.5 bg-emerald-600 hover:bg-emerald-500 disabled:bg-slate-300 dark:disabled:bg-slate-800 disabled:cursor-not-allowed text-white rounded-lg text-xs font-bold transition flex items-center gap-1 shadow-sm"
                                        >
                                            <i data-lucide="plus" class="w-3.5 h-3.5"></i>
                                            <span>Tambah</span>
                                        </button>
                                    </div>
                                </div>
                            </article>
                        @endforeach
                    </div>
                </div>
            @empty
                <div class="text-center py-12 bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-2xl">
                    <i data-lucide="package-open" class="w-12 h-12 text-slate-300 mx-auto mb-3"></i>
                    <p class="text-sm text-slate-500 font-semibold">Belum ada menu tersedia.</p>
                </div>
            @endforelse

        </div>

        <!-- Right Side: Checkout Form & Cart -->
        <div class="lg:col-span-1 sticky top-24">
            <form id="checkout-form" method="POST" action="{{ route('menu.orders.store') }}" @submit.prevent="checkout()">
                @csrf
                <input id="payment_method" type="hidden" name="payment_method" x-model="paymentMethod">

                <div class="bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-3xl p-6 shadow-sm space-y-6">
                    <h2 class="text-base font-bold text-slate-900 dark:text-white flex items-center gap-2 pb-3 border-b border-slate-100 dark:border-slate-800">
                        <i data-lucide="shopping-bag" class="w-5 h-5 text-emerald-500"></i>
                        <span>Checkout</span>
                    </h2>

                    <!-- User Fields -->
                    <div class="space-y-4">
                        <div>
                            <label for="customer_name" class="block text-xs font-bold text-slate-700 dark:text-slate-300 uppercase tracking-wider mb-2">Nama Pelanggan</label>
                            <input 
                                id="customer_name" 
                                name="customer_name" 
                                type="text"
                                x-model="customerName"
                                @readonly($authUser?->role === \App\Models\User::ROLE_PENGGUNA)
                                class="w-full h-10 px-4 border border-slate-200 dark:border-slate-800 rounded-xl bg-slate-50 dark:bg-slate-950 text-sm focus:outline-none focus:ring-2 focus:ring-emerald-500/20 focus:border-emerald-500 dark:text-white"
                            >
                        </div>

                        <div>
                            <label for="whatsapp_number" class="block text-xs font-bold text-slate-700 dark:text-slate-300 uppercase tracking-wider mb-2">Nomor WhatsApp</label>
                            <input 
                                id="whatsapp_number" 
                                name="whatsapp_number" 
                                type="text"
                                x-model="whatsappNumber"
                                @readonly($authUser?->role === \App\Models\User::ROLE_PENGGUNA && filled($authUser->phone_number))
                                class="w-full h-10 px-4 border border-slate-200 dark:border-slate-800 rounded-xl bg-slate-50 dark:bg-slate-950 text-sm focus:outline-none focus:ring-2 focus:ring-emerald-500/20 focus:border-emerald-500 dark:text-white"
                            >
                        </div>

                        <div>
                            <label for="type" class="block text-xs font-bold text-slate-700 dark:text-slate-300 uppercase tracking-wider mb-2">Tipe Pesanan</label>
                            <select 
                                id="type" 
                                name="type" 
                                x-model="orderType"
                                :disabled="tableLocked"
                                class="w-full h-10 px-3 border border-slate-200 dark:border-slate-800 rounded-xl bg-slate-50 dark:bg-slate-950 text-sm focus:outline-none focus:ring-2 focus:ring-emerald-500/20 focus:border-emerald-500 dark:text-white"
                            >
                                <option value="dine-in">Dine-in (Makan di Tempat)</option>
                                <option value="takeaway">Takeaway (Bawa Pulang)</option>
                            </select>
                            <input type="hidden" name="type" value="dine-in" :disabled="!tableLocked">
                        </div>

                        <div x-show="orderType === 'dine-in'" x-transition:enter="transition duration-100" class="scroll-mt-4">
                            <label for="table_number" class="block text-xs font-bold text-slate-700 dark:text-slate-300 uppercase tracking-wider mb-2">Nomor Meja</label>
                            <select
                                id="table_number"
                                name="table_number"
                                x-model="tableNumber"
                                :disabled="tableLocked || orderType === 'takeaway'"
                                class="w-full h-10 px-3 border border-slate-200 dark:border-slate-800 rounded-xl bg-slate-50 dark:bg-slate-950 text-sm focus:outline-none focus:ring-2 focus:ring-emerald-500/20 focus:border-emerald-500 dark:text-white disabled:cursor-not-allowed"
                            >
                                <option value="">Pilih meja</option>
                                @foreach ($availableTables as $availableTable)
                                    <option value="{{ $availableTable->number }}">Meja {{ $availableTable->number }}</option>
                                @endforeach
                            </select>
                            <input type="hidden" name="table_number" x-model="tableNumber" :disabled="!tableLocked">
                            <p x-show="tableLocked" class="text-[10px] text-sky-600 dark:text-sky-400 mt-1.5">Nomor meja dikunci dari QR yang dipindai.</p>
                        </div>
                    </div>

                    <!-- Cart Summary List -->
                    <div class="border-t border-slate-100 dark:border-slate-800 pt-4">
                        <h3 class="text-xs font-bold text-slate-400 dark:text-slate-500 uppercase tracking-wider mb-3">Pesanan Anda</h3>
                        
                        <div class="space-y-3 max-h-60 overflow-y-auto pr-1">
                            <template x-if="cart.length === 0">
                                <p class="text-xs text-slate-500 dark:text-slate-400 text-center py-4">Keranjang Anda masih kosong.</p>
                            </template>
                            <template x-for="(item, index) in cart" :key="index">
                                <div class="bg-slate-50 dark:bg-slate-950/50 border border-slate-100 dark:border-slate-800/40 rounded-xl p-3 flex justify-between items-start gap-4">
                                    <div class="min-w-0">
                                        <h4 class="font-bold text-xs text-slate-900 dark:text-white truncate" x-text="item.name"></h4>
                                        <p class="text-[10px] text-slate-500 mt-1" x-show="item.notes" x-text="item.notes"></p>
                                        <div class="flex items-center gap-2 mt-2">
                                            <button type="button" @click="updateQuantity(index, -1)" class="w-6 h-6 border border-slate-200 dark:border-slate-800 rounded-md flex items-center justify-center text-xs font-bold hover:bg-slate-100 dark:hover:bg-slate-900 transition">-</button>
                                            <span class="text-xs font-bold w-4 text-center text-slate-800 dark:text-slate-200" x-text="item.quantity"></span>
                                            <button type="button" @click="updateQuantity(index, 1)" class="w-6 h-6 border border-slate-200 dark:border-slate-800 rounded-md flex items-center justify-center text-xs font-bold hover:bg-slate-100 dark:hover:bg-slate-900 transition">+</button>
                                        </div>
                                    </div>
                                    <div class="text-right flex flex-col items-end gap-1">
                                        <span class="text-xs font-bold text-slate-900 dark:text-white" x-text="formatPrice(item.price * item.quantity)"></span>
                                        <button type="button" @click="removeFromCart(index)" class="text-slate-400 hover:text-rose-500 p-0.5 rounded transition">
                                            <i data-lucide="trash-2" class="w-4 h-4"></i>
                                        </button>
                                    </div>
                                </div>
                            </template>
                        </div>
                    </div>

                    <!-- Cart Total -->
                    <div class="border-t border-slate-100 dark:border-slate-800 pt-4 flex justify-between items-baseline">
                        <span class="text-sm font-bold text-slate-500 dark:text-slate-400">Total Pembayaran</span>
                        <strong class="text-lg font-black text-emerald-600 dark:text-emerald-400" x-text="formatPrice(totalPrice)"></strong>
                    </div>

                    <!-- Checkout Button -->
                    <button 
                        type="submit"
                        class="w-full h-11 bg-emerald-600 hover:bg-emerald-500 text-white rounded-xl text-sm font-semibold shadow-lg shadow-emerald-600/10 hover:shadow-emerald-500/20 transition duration-200 flex items-center justify-center gap-2"
                    >
                        <i data-lucide="wallet" class="w-4 h-4"></i>
                        <span>Buat Pesanan</span>
                    </button>
                </div>
            </form>
        </div>

    </div>

    <!-- Slide-Up Bottom Sheet Customizer Modal -->
    <div 
        x-cloak
        x-show="showSheet" 
        @click="showSheet = false" 
        x-transition:enter="transition-opacity ease-linear duration-200"
        x-transition:enter-start="opacity-0"
        x-transition:enter-end="opacity-100"
        x-transition:leave="transition-opacity ease-linear duration-200"
        x-transition:leave-start="opacity-100"
        x-transition:leave-end="opacity-0"
        class="fixed inset-0 z-50 bg-slate-950/40 backdrop-blur-sm flex items-end justify-center"
    >
        <!-- Modal Content Container -->
        <div 
            @click.stop
            x-show="showSheet"
            x-transition:enter="transition ease-out duration-300 transform"
            x-transition:enter-start="translate-y-full"
            x-transition:enter-end="translate-y-0"
            x-transition:leave="transition ease-in duration-200 transform"
            x-transition:leave-start="translate-y-0"
            x-transition:leave-end="translate-y-full"
            class="bg-white dark:bg-slate-900 border-t border-slate-200 dark:border-slate-800 rounded-t-3xl w-full max-w-lg p-6 shadow-2xl max-h-[85vh] overflow-y-auto"
        >
            <!-- Handle -->
            <div class="w-12 h-1 bg-slate-200 dark:bg-slate-800 rounded-full mx-auto mb-5"></div>

            <div class="flex items-center justify-between border-b border-slate-100 dark:border-slate-800 pb-4 mb-4">
                <div>
                    <h3 class="text-base font-bold text-slate-900 dark:text-white" x-text="activeMenu ? activeMenu.name : ''"></h3>
                    <p class="text-sm font-extrabold text-emerald-600 dark:text-emerald-400 mt-1" x-text="activeMenu ? formatPrice(activeMenu.price) : ''"></p>
                </div>
                <button type="button" @click="showSheet = false" class="text-slate-400 hover:text-slate-800 dark:hover:text-white p-1 rounded-lg">
                    <i data-lucide="x" class="w-5 h-5"></i>
                </button>
            </div>

            <!-- Custom Request Chips -->
            <template x-if="activeMenu && (activeMenu.categoryName.toLowerCase().includes('coffee') || activeMenu.categoryName.toLowerCase().includes('drink') || activeMenu.categoryName.toLowerCase().includes('tea') || activeMenu.categoryName.toLowerCase().includes('kopi'))">
                <div class="space-y-4 mb-4">
                    <!-- Ice Level -->
                    <div>
                        <h4 class="text-xs font-bold text-slate-700 dark:text-slate-300 uppercase tracking-wider mb-2">Pilihan Es</h4>
                        <div class="flex flex-wrap gap-2">
                            <template x-for="ice in ['Normal Ice', 'Less Ice', 'No Ice']">
                                <button 
                                    type="button"
                                    @click="selectChip('ice', ice)"
                                    :class="selectedChips['ice'] === ice ? 'bg-emerald-600 border-emerald-600 text-white' : 'border-slate-200 dark:border-slate-800 text-slate-700 dark:text-slate-300 hover:bg-slate-50 dark:hover:bg-slate-950'"
                                    class="px-3.5 py-1.5 border rounded-lg text-xs font-semibold transition"
                                    x-text="ice"
                                ></button>
                            </template>
                        </div>
                    </div>

                    <!-- Sugar Level -->
                    <div>
                        <h4 class="text-xs font-bold text-slate-700 dark:text-slate-300 uppercase tracking-wider mb-2">Pilihan Gula</h4>
                        <div class="flex flex-wrap gap-2">
                            <template x-for="sugar in ['Normal Sugar', 'Less Sugar', 'No Sugar']">
                                <button 
                                    type="button"
                                    @click="selectChip('sugar', sugar)"
                                    :class="selectedChips['sugar'] === sugar ? 'bg-emerald-600 border-emerald-600 text-white' : 'border-slate-200 dark:border-slate-800 text-slate-700 dark:text-slate-300 hover:bg-slate-50 dark:hover:bg-slate-950'"
                                    class="px-3.5 py-1.5 border rounded-lg text-xs font-semibold transition"
                                    x-text="sugar"
                                ></button>
                            </template>
                        </div>
                    </div>
                </div>
            </template>

            <!-- General Custom Request (Dynamic) -->
            <template x-if="activeMenu && activeMenu.customRequests && activeMenu.customRequests.filter(r => !['ice','sugar'].includes(r.type)).length > 0">
                <div class="mb-4">
                    <h4 class="text-xs font-bold text-slate-700 dark:text-slate-300 uppercase tracking-wider mb-2">Custom Request</h4>
                    <div class="flex flex-wrap gap-2">
                        <template x-for="req in activeMenu.customRequests.filter(r => !['ice','sugar'].includes(r.type))">
                            <button 
                                type="button"
                                @click="selectChip('general', req.name)"
                                :class="selectedChips['general'] === req.name ? 'bg-emerald-600 border-emerald-600 text-white' : 'border-slate-200 dark:border-slate-800 text-slate-700 dark:text-slate-300 hover:bg-slate-50 dark:hover:bg-slate-950'"
                                class="px-3.5 py-1.5 border rounded-lg text-xs font-semibold transition"
                                x-text="req.name"
                            ></button>
                        </template>
                    </div>
                </div>
            </template>

            <!-- Custom Notes -->
            <div class="mb-6">
                <label for="activeNotes" class="block text-xs font-bold text-slate-700 dark:text-slate-300 uppercase tracking-wider mb-2">Catatan Tambahan</label>
                <input 
                    id="activeNotes" 
                    type="text" 
                    x-model="activeNotes" 
                    placeholder="Contoh: gula pisah, pedas banget, tanpa daun bawang"
                    class="w-full h-10 px-4 border border-slate-200 dark:border-slate-800 rounded-xl bg-slate-50 dark:bg-slate-950 text-sm focus:outline-none focus:ring-2 focus:ring-emerald-500/20 focus:border-emerald-500 dark:text-white"
                >
            </div>

            <!-- Modal Stepper & Confirm Button -->
            <div class="flex items-center gap-4">
                <div class="flex items-center gap-3 border border-slate-200 dark:border-slate-800 rounded-xl px-3 py-1.5 bg-slate-50 dark:bg-slate-950 shrink-0">
                    <button type="button" @click="activeQuantity = Math.max(1, activeQuantity - 1)" class="w-8 h-8 rounded-lg flex items-center justify-center font-extrabold text-sm hover:bg-slate-200 dark:hover:bg-slate-900 transition">−</button>
                    <strong class="text-sm font-extrabold w-6 text-center text-slate-900 dark:text-white" x-text="activeQuantity"></strong>
                    <button type="button" @click="activeQuantity++" class="w-8 h-8 rounded-lg flex items-center justify-center font-extrabold text-sm hover:bg-slate-200 dark:hover:bg-slate-900 transition">+</button>
                </div>
                
                <button 
                    type="button" 
                    @click="addToCart()" 
                    class="flex-1 h-11 bg-emerald-600 hover:bg-emerald-500 text-white rounded-xl text-sm font-semibold shadow-lg shadow-emerald-600/10 hover:shadow-emerald-500/20 transition duration-200 flex items-center justify-center gap-2"
                >
                    <i data-lucide="shopping-cart" class="w-4 h-4"></i>
                    <span>Masukkan Keranjang</span>
                </button>
            </div>
        </div>
    </div>

    <!-- Select Payment Method Modal -->
    <div 
        x-cloak
        x-show="showPaymentModal" 
        @click="showPaymentModal = false" 
        x-transition:enter="transition-opacity ease-linear duration-200"
        x-transition:enter-start="opacity-0"
        x-transition:enter-end="opacity-100"
        x-transition:leave="transition-opacity ease-linear duration-200"
        x-transition:leave-start="opacity-100"
        x-transition:leave-end="opacity-0"
        class="fixed inset-0 z-50 bg-slate-950/40 backdrop-blur-sm flex items-center justify-center p-4"
    >
        <div 
            @click.stop
            x-show="showPaymentModal"
            x-transition:enter="transition ease-out duration-300 transform"
            x-transition:enter-start="opacity-0 scale-95"
            x-transition:enter-end="opacity-100 scale-100"
            x-transition:leave="transition ease-in duration-200 transform"
            x-transition:leave-start="opacity-100 scale-100"
            x-transition:leave-end="opacity-0 scale-95"
            class="bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-3xl w-full max-w-md p-6 shadow-2xl space-y-6"
        >
            <div>
                <h3 class="text-base font-bold text-slate-900 dark:text-white">Pilih Metode Pembayaran</h3>
                <p class="text-xs text-slate-500 dark:text-slate-400 mt-2">Pilih bagaimana Anda ingin menyelesaikan pembayaran pesanan Anda.</p>
            </div>

            <div class="space-y-3">
                <button 
                    type="button" 
                    @click="submitOrder('qris')"
                    class="w-full text-left p-4 border border-slate-200 dark:border-slate-800 hover:border-emerald-500 dark:hover:border-emerald-500 rounded-2xl bg-slate-50 hover:bg-emerald-500/5 dark:bg-slate-950 dark:hover:bg-emerald-950/20 transition flex items-start gap-3 group"
                >
                    <div class="w-8 h-8 rounded-lg bg-emerald-500/10 text-emerald-600 dark:text-emerald-400 flex items-center justify-center shrink-0">
                        <i data-lucide="qr-code" class="w-5 h-5"></i>
                    </div>
                    <div>
                        <strong class="text-sm font-bold text-slate-950 dark:text-white group-hover:text-emerald-600 dark:group-hover:text-emerald-400 transition">QRIS Digital (Instan)</strong>
                        <p class="text-[10px] text-slate-500 dark:text-slate-400 mt-1">Pembayaran online instan via aplikasi dompet digital. Pesanan langsung masuk dengan status Lunas.</p>
                    </div>
                </button>

                <button 
                    type="button" 
                    @click="submitOrder('cashier')"
                    class="w-full text-left p-4 border border-slate-200 dark:border-slate-800 hover:border-emerald-500 dark:hover:border-emerald-500 rounded-2xl bg-slate-50 hover:bg-emerald-500/5 dark:bg-slate-950 dark:hover:bg-emerald-950/20 transition flex items-start gap-3 group"
                >
                    <div class="w-8 h-8 rounded-lg bg-slate-500/10 text-slate-600 dark:text-slate-400 flex items-center justify-center shrink-0">
                        <i data-lucide="user" class="w-5 h-5"></i>
                    </div>
                    <div>
                        <strong class="text-sm font-bold text-slate-950 dark:text-white group-hover:text-emerald-600 dark:group-hover:text-emerald-400 transition">Datang ke Kasir (Bayar Manual)</strong>
                        <p class="text-[10px] text-slate-500 dark:text-slate-400 mt-1">Pembayaran tunai atau kartu di meja kasir. Pesanan disimpan dengan status Tertunda.</p>
                    </div>
                </button>
            </div>

            <div class="flex justify-end gap-3 pt-2">
                <button type="button" @click="showPaymentModal = false" class="px-4 py-2 text-xs font-semibold text-slate-500 hover:text-slate-800 dark:hover:text-slate-200 transition">Batal</button>
            </div>
        </div>
    </div>

    <!-- QRIS Scanner Demo Modal -->
    <div 
        x-cloak
        x-show="showQrisModal" 
        @click="showQrisModal = false" 
        x-transition:enter="transition-opacity ease-linear duration-200"
        x-transition:enter-start="opacity-0"
        x-transition:enter-end="opacity-100"
        x-transition:leave="transition-opacity ease-linear duration-200"
        x-transition:leave-start="opacity-100"
        x-transition:leave-end="opacity-0"
        class="fixed inset-0 z-50 bg-slate-950/40 backdrop-blur-sm flex items-center justify-center p-4"
    >
        <div 
            @click.stop
            x-show="showQrisModal"
            x-transition:enter="transition ease-out duration-300 transform"
            x-transition:enter-start="opacity-0 scale-95"
            x-transition:enter-end="opacity-100 scale-100"
            x-transition:leave="transition ease-in duration-200 transform"
            x-transition:leave-start="opacity-100 scale-100"
            x-transition:leave-end="opacity-0 scale-95"
            class="bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-3xl w-full max-w-md p-6 shadow-2xl space-y-6 text-center"
        >
            <div>
                <h3 class="text-base font-bold text-slate-900 dark:text-white">Simulasi Pembayaran QRIS</h3>
                <p class="text-xs text-slate-500 dark:text-slate-400 mt-2">Scan QRIS dummy di bawah ini untuk mensimulasikan pembayaran lunas secara otomatis.</p>
            </div>

            <!-- Beautiful Mock QRIS Code Graphic -->
            <div class="border border-slate-200 dark:border-slate-800 rounded-2xl p-6 bg-slate-50 dark:bg-slate-950 flex flex-col items-center justify-center gap-4">
                <div class="px-4 py-1 bg-slate-900 text-white rounded-full text-[10px] font-extrabold uppercase tracking-widest shadow-sm">QRIS DUMMY</div>
                
                <!-- SVG QR Code pattern -->
                <div class="bg-white p-3 rounded-xl shadow border border-slate-100">
                    <svg class="w-36 h-36 text-slate-900" viewBox="0 0 100 100" fill="currentColor">
                        <!-- Outer position markers -->
                        <rect x="0" y="0" width="30" height="30" />
                        <rect x="5" y="5" width="20" height="20" fill="white" />
                        <rect x="10" y="10" width="10" height="10" />

                        <rect x="70" y="0" width="30" height="30" />
                        <rect x="75" y="5" width="20" height="20" fill="white" />
                        <rect x="80" y="10" width="10" height="10" />

                        <rect x="0" y="70" width="30" height="30" />
                        <rect x="5" y="75" width="20" height="20" fill="white" />
                        <rect x="10" y="80" width="10" height="10" />

                        <!-- Random QR grid noise -->
                        <rect x="40" y="10" width="10" height="10" />
                        <rect x="50" y="20" width="10" height="10" />
                        <rect x="35" y="40" width="20" height="10" />
                        <rect x="40" y="55" width="10" height="20" />
                        <rect x="60" y="40" width="15" height="15" />
                        <rect x="80" y="50" width="10" height="10" />
                        <rect x="55" y="75" width="15" height="15" />
                        <rect x="80" y="80" width="15" height="15" />
                        <rect x="70" y="70" width="5" height="5" />
                    </svg>
                </div>

                <div class="flex flex-col items-center">
                    <span class="text-xs text-slate-500 font-medium">Total Nominal</span>
                    <strong class="text-lg font-black text-emerald-600 dark:text-emerald-400 mt-0.5" x-text="formatPrice(totalPrice)"></strong>
                </div>
            </div>

            <div class="flex justify-between items-center gap-4">
                <button type="button" @click="showQrisModal = false; showPaymentModal = true" class="px-4 py-2 text-xs font-semibold text-slate-500 hover:text-slate-800 dark:hover:text-slate-200 transition">Kembali</button>
                <button 
                    type="button" 
                    @click="verifyQris()" 
                    class="h-10 px-5 bg-emerald-600 hover:bg-emerald-500 text-white rounded-xl text-xs font-bold transition flex items-center gap-2 shadow"
                >
                    <i data-lucide="check" class="w-4 h-4"></i>
                    <span>Verifikasi Sukses</span>
                </button>
            </div>
        </div>
    </div>

</div>
@endsection

@section('scripts')
<script>
    // Dynamically regenerate icons for dynamically injected Alpine components
    document.addEventListener('alpine:init', () => {
        // Automatically fetch layout icons on render
        Alpine.nextTick(() => {
            if (window.lucide) {
                window.lucide.createIcons();
            }
        });
    });
</script>
@endsection
