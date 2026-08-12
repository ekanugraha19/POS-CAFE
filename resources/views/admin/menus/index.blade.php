@extends('layouts.app')

@section('title', 'Kelola Menu — Smart Cafe')
@section('page_title', 'Kelola Menu')

@section('content')
<div x-data="menuManager()" x-init="init()">

    {{-- Flash / Error Alerts --}}
    @if (session('menu_saved'))
        <div id="flash-success"
             class="mb-6 flex items-center gap-3 px-4 py-3 rounded-xl bg-emerald-50 border border-emerald-200 text-emerald-800 text-sm font-medium shadow-sm">
            <i data-lucide="check-circle" class="w-4 h-4 shrink-0 text-emerald-500"></i>
            {{ session('menu_saved') }}
        </div>
    @endif

    @if ($errors->any())
        <div class="mb-6 flex items-start gap-3 px-4 py-3 rounded-xl bg-rose-50 border border-rose-200 text-rose-800 text-sm font-medium shadow-sm">
            <i data-lucide="alert-circle" class="w-4 h-4 shrink-0 text-rose-500 mt-0.5"></i>
            <ul class="space-y-0.5 list-disc pl-4">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    {{-- Section: Tambah Menu Baru --}}
    @if (false)
    <div class="bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-2xl shadow-sm mb-6">
        <div class="px-6 py-4 border-b border-slate-100 dark:border-slate-800 flex items-center gap-3">
            <div class="w-8 h-8 rounded-lg bg-emerald-100 dark:bg-emerald-900/30 flex items-center justify-center">
                <i data-lucide="plus-circle" class="w-4 h-4 text-emerald-600 dark:text-emerald-400"></i>
            </div>
            <h2 class="text-base font-bold text-slate-800 dark:text-slate-100">Tambah Menu Baru</h2>
        </div>
        <form method="POST" action="{{ route('admin.menus.store') }}" enctype="multipart/form-data" class="p-6">
            @csrf
            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4 items-end">
                {{-- Kategori --}}
                <div class="flex flex-col gap-1.5">
                    <label for="category_id" class="text-xs font-semibold text-slate-500 dark:text-slate-400 uppercase tracking-wider">Kategori</label>
                    <select id="category_id" name="category_id" class="w-full min-h-[42px] border border-slate-200 dark:border-slate-700 rounded-xl bg-white dark:bg-slate-800 text-slate-800 dark:text-slate-100 px-3 text-sm font-medium focus:outline-none focus:ring-2 focus:ring-emerald-500 transition">
                        <option value="">Pilih kategori</option>
                        @foreach ($categories as $category)
                            <option value="{{ $category->id }}" @selected((string) old('category_id') === (string) $category->id)>{{ $category->name }}</option>
                        @endforeach
                    </select>
                </div>

                {{-- Kategori Baru --}}
                <div class="flex flex-col gap-1.5">
                    <label for="category_name" class="text-xs font-semibold text-slate-500 dark:text-slate-400 uppercase tracking-wider">Kategori Baru</label>
                    <input id="category_name" name="category_name" value="{{ old('category_name') }}" placeholder="Opsional (buat baru)"
                           class="w-full min-h-[42px] border border-slate-200 dark:border-slate-700 rounded-xl bg-white dark:bg-slate-800 text-slate-800 dark:text-slate-100 px-3 text-sm font-medium focus:outline-none focus:ring-2 focus:ring-emerald-500 transition placeholder:text-slate-400">
                </div>

                {{-- Nama Menu --}}
                <div class="flex flex-col gap-1.5">
                    <label for="name" class="text-xs font-semibold text-slate-500 dark:text-slate-400 uppercase tracking-wider">Nama Menu</label>
                    <input id="name" name="name" value="{{ old('name') }}" required
                           class="w-full min-h-[42px] border border-slate-200 dark:border-slate-700 rounded-xl bg-white dark:bg-slate-800 text-slate-800 dark:text-slate-100 px-3 text-sm font-medium focus:outline-none focus:ring-2 focus:ring-emerald-500 transition">
                </div>

                {{-- Harga --}}
                <div class="flex flex-col gap-1.5">
                    <label for="price" class="text-xs font-semibold text-slate-500 dark:text-slate-400 uppercase tracking-wider">Harga</label>
                    <input id="price" name="price" type="number" min="0" step="100" value="{{ old('price') }}" required
                           class="w-full min-h-[42px] border border-slate-200 dark:border-slate-700 rounded-xl bg-white dark:bg-slate-800 text-slate-800 dark:text-slate-100 px-3 text-sm font-medium focus:outline-none focus:ring-2 focus:ring-emerald-500 transition">
                </div>

                {{-- Upload Gambar --}}
                <div class="flex flex-col gap-1.5 sm:col-span-2">
                    <label for="image" class="text-xs font-semibold text-slate-500 dark:text-slate-400 uppercase tracking-wider">Foto Menu</label>
                    <input id="image" name="image" type="file" accept="image/jpeg,image/png,image/webp"
                           @change="createImagePreview = $event.target.files[0] ? URL.createObjectURL($event.target.files[0]) : null"
                           class="block w-full text-sm text-slate-500 file:mr-3 file:px-4 file:py-2.5 file:rounded-xl file:border-0 file:bg-emerald-600 file:text-white file:text-xs file:font-bold hover:file:bg-emerald-500 cursor-pointer">
                    <p class="text-[10px] text-slate-400">JPG, PNG, atau WEBP. Maksimal 2 MB.</p>
                    <img x-cloak x-show="createImagePreview" :src="createImagePreview" alt="Pratinjau foto menu" class="mt-2 w-24 h-24 rounded-xl object-cover border border-slate-200 dark:border-slate-700">
                </div>

                {{-- Deskripsi --}}
                <div class="flex flex-col gap-1.5 sm:col-span-2">
                    <label for="description" class="text-xs font-semibold text-slate-500 dark:text-slate-400 uppercase tracking-wider">Deskripsi</label>
                    <textarea id="description" name="description" rows="2"
                              class="w-full border border-slate-200 dark:border-slate-700 rounded-xl bg-white dark:bg-slate-800 text-slate-800 dark:text-slate-100 px-3 py-2.5 text-sm font-medium focus:outline-none focus:ring-2 focus:ring-emerald-500 transition resize-none">{{ old('description') }}</textarea>
                </div>

                {{-- Tersedia + Submit --}}
                <div class="flex items-center justify-between gap-4 sm:col-span-2 lg:col-span-4 pt-1">
                    <label class="flex items-center gap-2.5 cursor-pointer select-none">
                        <input id="is_available" name="is_available" type="checkbox" value="1" @checked(old('is_available', true))
                               class="w-4 h-4 rounded border-slate-300 text-emerald-600 focus:ring-emerald-500">
                        <span class="text-sm font-medium text-slate-700 dark:text-slate-300">Tersedia</span>
                    </label>
                    <button type="submit" class="inline-flex items-center gap-2 px-5 py-2.5 rounded-xl bg-emerald-600 hover:bg-emerald-500 text-white text-sm font-bold shadow-md shadow-emerald-600/20 transition">
                        <i data-lucide="plus" class="w-4 h-4"></i>
                        Tambah Menu
                    </button>
                </div>
            </div>
        </form>
    </div>
    @endif

    {{-- Section: Custom Requests --}}
    <div class="bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-2xl shadow-sm mb-6">
        <div class="px-6 py-4 border-b border-slate-100 dark:border-slate-800 flex items-center justify-between gap-4">
            <div class="flex items-center gap-3">
                <div class="w-8 h-8 rounded-lg bg-violet-100 dark:bg-violet-900/30 flex items-center justify-center">
                    <i data-lucide="sliders" class="w-4 h-4 text-violet-600 dark:text-violet-400"></i>
                </div>
                <h2 class="text-base font-bold text-slate-800 dark:text-slate-100">Master Custom Request</h2>
            </div>
            <button type="button" @click="customRequestModalOpen = true" class="h-10 px-4 bg-violet-600 hover:bg-violet-500 text-white rounded-xl text-xs font-bold shadow transition flex items-center gap-2 shrink-0">
                <i data-lucide="plus" class="w-4 h-4"></i>
                <span>Tambah Request</span>
            </button>
        </div>
        <div class="p-6">
            @if (false)
            <form method="POST" action="{{ route('admin.custom-requests.store') }}" class="grid grid-cols-1 sm:grid-cols-3 gap-4 items-end mb-6">
                @csrf
                <div class="flex flex-col gap-1.5">
                    <label for="request_category_id" class="text-xs font-semibold text-slate-500 dark:text-slate-400 uppercase tracking-wider">Kategori</label>
                    <select id="request_category_id" name="category_id" class="w-full min-h-[42px] border border-slate-200 dark:border-slate-700 rounded-xl bg-white dark:bg-slate-800 text-slate-800 dark:text-slate-100 px-3 text-sm font-medium focus:outline-none focus:ring-2 focus:ring-violet-500 transition">
                        @foreach ($categories as $category)
                            <option value="{{ $category->id }}" @selected((string) old('category_id') === (string) $category->id)>{{ $category->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="flex flex-col gap-1.5">
                    <label for="request_name" class="text-xs font-semibold text-slate-500 dark:text-slate-400 uppercase tracking-wider">Custom Request</label>
                    <input id="request_name" name="name" value="{{ old('name') }}" placeholder="Contoh: Less sugar"
                           class="w-full min-h-[42px] border border-slate-200 dark:border-slate-700 rounded-xl bg-white dark:bg-slate-800 text-slate-800 dark:text-slate-100 px-3 text-sm font-medium focus:outline-none focus:ring-2 focus:ring-violet-500 transition placeholder:text-slate-400">
                </div>
                <div class="flex flex-col gap-1.5">
                    <label for="request_type" class="text-xs font-semibold text-slate-500 dark:text-slate-400 uppercase tracking-wider">Tipe Request</label>
                    <select id="request_type" name="type" class="w-full min-h-[42px] border border-slate-200 dark:border-slate-700 rounded-xl bg-white dark:bg-slate-800 text-slate-800 dark:text-slate-100 px-3 text-sm font-medium focus:outline-none focus:ring-2 focus:ring-violet-500 transition">
                        <option value="general" @selected(old('type') === 'general')>Food / General</option>
                        <option value="ice" @selected(old('type') === 'ice')>Custom Ice</option>
                        <option value="sugar" @selected(old('type') === 'sugar')>Custom Sugar</option>
                    </select>
                </div>
                <div class="sm:col-span-3 flex justify-end">
                    <button type="submit" class="inline-flex items-center gap-2 px-5 py-2.5 rounded-xl bg-violet-600 hover:bg-violet-500 text-white text-sm font-bold shadow-md shadow-violet-600/20 transition">
                        <i data-lucide="plus" class="w-4 h-4"></i>
                        Tambah Request
                    </button>
                </div>
            </form>
            @endif

            {{-- Request Chips --}}
            <div class="flex flex-wrap gap-2" aria-label="Daftar custom request">
                @forelse ($customRequests as $requestOption)
                    <form method="POST" action="{{ route('admin.custom-requests.destroy', $requestOption) }}"
                          onsubmit="return confirm('Hapus custom request {{ $requestOption->name }}?')">
                        @csrf
                        @method('DELETE')
                        <div class="flex items-center gap-2 px-3 py-1.5 rounded-full bg-slate-100 dark:bg-slate-800 border border-slate-200 dark:border-slate-700 text-sm font-medium text-slate-700 dark:text-slate-300">
                            <span>{{ $requestOption->name }}</span>
                            <span class="text-[10px] text-slate-400 font-semibold uppercase">
                                {{ $requestOption->category?->name }} &bull; {{ $requestOption->type === 'ice' ? 'Ice' : ($requestOption->type === 'sugar' ? 'Sugar' : 'General') }}
                            </span>
                            <button type="submit" class="w-5 h-5 flex items-center justify-center rounded-full bg-rose-100 dark:bg-rose-900/40 text-rose-600 dark:text-rose-400 hover:bg-rose-200 dark:hover:bg-rose-800 transition" title="Hapus">
                                <i data-lucide="x" class="w-3 h-3"></i>
                            </button>
                        </div>
                    </form>
                @empty
                    <p class="text-sm text-slate-400">Belum ada custom request.</p>
                @endforelse
            </div>
        </div>
    </div>

    {{-- Section: Tabel Menu --}}
    <div class="bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-2xl shadow-sm overflow-hidden">
        <div class="px-6 py-4 border-b border-slate-100 dark:border-slate-800 flex items-center justify-between gap-3">
            <div class="flex items-center gap-3">
                <div class="w-8 h-8 rounded-lg bg-sky-100 dark:bg-sky-900/30 flex items-center justify-center">
                    <i data-lucide="layout-list" class="w-4 h-4 text-sky-600 dark:text-sky-400"></i>
                </div>
                <h2 class="text-base font-bold text-slate-800 dark:text-slate-100">Daftar Menu</h2>
            </div>
            <div class="flex items-center gap-3">
                <span class="text-xs text-slate-400 font-medium">{{ $menus->total() }} item</span>
                <button type="button" @click="createImagePreview = null; createModalOpen = true" class="h-10 px-4 bg-emerald-600 hover:bg-emerald-500 text-white rounded-xl text-xs font-bold shadow transition flex items-center gap-2 shrink-0">
                    <i data-lucide="plus" class="w-4 h-4"></i>
                    <span>Tambah Menu</span>
                </button>
            </div>
        </div>

        <div class="overflow-x-auto">
            <table class="w-full min-w-[700px]">
                <thead>
                    <tr class="bg-slate-50 dark:bg-slate-800/50">
                        <th class="px-5 py-3 text-left text-xs font-semibold text-slate-500 dark:text-slate-400 uppercase tracking-wider">Menu</th>
                        <th class="px-5 py-3 text-left text-xs font-semibold text-slate-500 dark:text-slate-400 uppercase tracking-wider">Kategori</th>
                        <th class="px-5 py-3 text-left text-xs font-semibold text-slate-500 dark:text-slate-400 uppercase tracking-wider">Harga</th>
                        <th class="px-5 py-3 text-left text-xs font-semibold text-slate-500 dark:text-slate-400 uppercase tracking-wider">Status</th>
                        <th class="px-5 py-3 text-right text-xs font-semibold text-slate-500 dark:text-slate-400 uppercase tracking-wider">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 dark:divide-slate-800">
                    @foreach ($menus as $menu)
                        <tr class="hover:bg-slate-50/60 dark:hover:bg-slate-800/30 transition">
                            <td class="px-5 py-4">
                                <div class="flex items-center gap-3">
                                    @if ($menu->image)
                                        <img src="{{ $menu->image_url }}" alt="{{ $menu->name }}"
                                             class="w-10 h-10 rounded-xl object-cover bg-slate-100 shrink-0"
                                             onerror="this.style.display='none'">
                                    @else
                                        <div class="w-10 h-10 rounded-xl bg-slate-100 dark:bg-slate-800 flex items-center justify-center shrink-0">
                                            <i data-lucide="image" class="w-4 h-4 text-slate-400"></i>
                                        </div>
                                    @endif
                                    <div>
                                        <p class="text-sm font-semibold text-slate-800 dark:text-slate-100">{{ $menu->name }}</p>
                                        @if ($menu->description)
                                            <p class="text-xs text-slate-400 line-clamp-1 mt-0.5">{{ $menu->description }}</p>
                                        @endif
                                    </div>
                                </div>
                            </td>
                            <td class="px-5 py-4 text-sm text-slate-600 dark:text-slate-400">{{ $menu->category?->name ?? '-' }}</td>
                            <td class="px-5 py-4 text-sm font-bold text-slate-800 dark:text-slate-100">Rp {{ number_format((float) $menu->price, 0, ',', '.') }}</td>
                            <td class="px-5 py-4">
                                @if ($menu->is_available)
                                    <span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-full bg-emerald-100 dark:bg-emerald-900/30 text-emerald-700 dark:text-emerald-400 text-xs font-semibold">
                                        <i data-lucide="check" class="w-3 h-3"></i> Tersedia
                                    </span>
                                @else
                                    <span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-full bg-rose-100 dark:bg-rose-900/30 text-rose-700 dark:text-rose-400 text-xs font-semibold">
                                        <i data-lucide="x" class="w-3 h-3"></i> Nonaktif
                                    </span>
                                @endif
                            </td>
                            <td class="px-5 py-4">
                                <div class="flex items-center justify-end gap-2">
                                    <button type="button"
                                        @click="openEditModal(JSON.parse($el.dataset.menu))"
                                        data-menu="{{ json_encode([
                                            'action' => route('admin.menus.update', $menu),
                                            'category_id' => (string) $menu->category_id,
                                            'name' => $menu->name,
                                            'price' => (float) $menu->price,
                                            'image_url' => $menu->image_url,
                                            'has_image' => filled($menu->image),
                                            'description' => $menu->description,
                                            'is_available' => $menu->is_available,
                                        ]) }}"
                                        class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg text-xs font-bold bg-emerald-600 hover:bg-emerald-500 text-white shadow shadow-emerald-600/20 transition">
                                        <i data-lucide="pencil" class="w-3 h-3"></i> Edit
                                    </button>
                                    <form method="POST" action="{{ route('admin.menus.destroy', $menu) }}" class="inline"
                                          onsubmit="return confirm('Hapus menu {{ $menu->name }}?')">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit"
                                                class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg text-xs font-bold bg-rose-600 hover:bg-rose-500 text-white shadow shadow-rose-600/20 transition">
                                            <i data-lucide="trash-2" class="w-3 h-3"></i> Hapus
                                        </button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>

        <div class="px-6 py-4 border-t border-slate-100 dark:border-slate-800">
            {{ $menus->links() }}
        </div>
    </div>

    {{-- Modal: Tambah Custom Request --}}
    <div
        x-cloak
        x-show="customRequestModalOpen"
        @click.self="customRequestModalOpen = false"
        @keydown.escape.window="customRequestModalOpen = false"
        x-transition.opacity
        class="fixed inset-0 z-50 bg-slate-950/60 backdrop-blur-sm flex items-center justify-center p-4"
    >
        <div
            x-show="customRequestModalOpen"
            x-transition:enter="transition ease-out duration-200"
            x-transition:enter-start="opacity-0 scale-95 translate-y-3"
            x-transition:enter-end="opacity-100 scale-100 translate-y-0"
            class="bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-700 rounded-2xl shadow-2xl w-full max-w-md overflow-hidden"
        >
            <div class="px-6 py-4 border-b border-slate-100 dark:border-slate-800 flex items-center justify-between">
                <div class="flex items-center gap-3">
                    <div class="w-9 h-9 rounded-xl bg-violet-500/10 text-violet-500 flex items-center justify-center">
                        <i data-lucide="sliders" class="w-5 h-5"></i>
                    </div>
                    <div>
                        <h2 class="text-base font-bold text-slate-800 dark:text-slate-100">Tambah Custom Request</h2>
                        <p class="text-xs text-slate-500 mt-0.5">Buat pilihan tambahan untuk kategori menu.</p>
                    </div>
                </div>
                <button type="button" @click="customRequestModalOpen = false" class="p-2 rounded-lg text-slate-400 hover:text-slate-700 hover:bg-slate-100 dark:hover:bg-slate-800 dark:hover:text-white transition" aria-label="Tutup">
                    <i data-lucide="x" class="w-5 h-5"></i>
                </button>
            </div>

            <form method="POST" action="{{ route('admin.custom-requests.store') }}" class="p-6 space-y-4">
                @csrf
                <input type="hidden" name="form_context" value="custom_request">

                <div class="flex flex-col gap-1.5">
                    <label for="modal-request-category" class="text-xs font-semibold text-slate-500 dark:text-slate-400 uppercase tracking-wider">Kategori</label>
                    <select id="modal-request-category" name="category_id" required class="w-full min-h-[42px] border border-slate-200 dark:border-slate-700 rounded-xl bg-white dark:bg-slate-800 text-slate-800 dark:text-slate-100 px-3 text-sm font-medium focus:outline-none focus:ring-2 focus:ring-violet-500 transition">
                        <option value="">Pilih kategori</option>
                        @foreach ($categories as $category)
                            <option value="{{ $category->id }}" @selected(old('form_context') === 'custom_request' && (string) old('category_id') === (string) $category->id)>{{ $category->name }}</option>
                        @endforeach
                    </select>
                </div>

                <div class="flex flex-col gap-1.5">
                    <label for="modal-request-name" class="text-xs font-semibold text-slate-500 dark:text-slate-400 uppercase tracking-wider">Custom Request</label>
                    <input id="modal-request-name" name="name" value="{{ old('form_context') === 'custom_request' ? old('name') : '' }}" required placeholder="Contoh: Less sugar" class="w-full min-h-[42px] border border-slate-200 dark:border-slate-700 rounded-xl bg-white dark:bg-slate-800 text-slate-800 dark:text-slate-100 px-3 text-sm font-medium focus:outline-none focus:ring-2 focus:ring-violet-500 transition placeholder:text-slate-400">
                </div>

                <div class="flex flex-col gap-1.5">
                    <label for="modal-request-type" class="text-xs font-semibold text-slate-500 dark:text-slate-400 uppercase tracking-wider">Tipe Request</label>
                    <select id="modal-request-type" name="type" required class="w-full min-h-[42px] border border-slate-200 dark:border-slate-700 rounded-xl bg-white dark:bg-slate-800 text-slate-800 dark:text-slate-100 px-3 text-sm font-medium focus:outline-none focus:ring-2 focus:ring-violet-500 transition">
                        <option value="general" @selected(old('form_context') === 'custom_request' && old('type') === 'general')>Food / General</option>
                        <option value="ice" @selected(old('form_context') === 'custom_request' && old('type') === 'ice')>Custom Ice</option>
                        <option value="sugar" @selected(old('form_context') === 'custom_request' && old('type') === 'sugar')>Custom Sugar</option>
                    </select>
                </div>

                <div class="flex justify-end gap-2 pt-4 border-t border-slate-100 dark:border-slate-800">
                    <button type="button" @click="customRequestModalOpen = false" class="px-4 py-2 rounded-xl text-sm font-semibold border border-slate-200 dark:border-slate-700 text-slate-600 dark:text-slate-400 hover:bg-slate-50 dark:hover:bg-slate-800 transition">Batal</button>
                    <button type="submit" class="inline-flex items-center gap-2 px-5 py-2 rounded-xl bg-violet-600 hover:bg-violet-500 text-white text-sm font-bold shadow-md shadow-violet-600/20 transition">
                        <i data-lucide="plus" class="w-4 h-4"></i>
                        Tambah Request
                    </button>
                </div>
            </form>
        </div>
    </div>

    {{-- Modal: Tambah Menu --}}
    <div
        x-cloak
        x-show="createModalOpen"
        @click.self="createModalOpen = false"
        @keydown.escape.window="createModalOpen = false"
        x-transition.opacity
        class="fixed inset-0 z-50 bg-slate-950/60 backdrop-blur-sm flex items-center justify-center p-4"
    >
        <div
            x-show="createModalOpen"
            x-transition:enter="transition ease-out duration-200"
            x-transition:enter-start="opacity-0 scale-95 translate-y-3"
            x-transition:enter-end="opacity-100 scale-100 translate-y-0"
            class="bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-700 rounded-2xl shadow-2xl w-full max-w-2xl max-h-[90vh] overflow-y-auto"
        >
            <div class="sticky top-0 z-10 bg-white dark:bg-slate-900 flex items-center justify-between px-6 py-4 border-b border-slate-100 dark:border-slate-800">
                <div class="flex items-center gap-3">
                    <div class="w-9 h-9 rounded-xl bg-emerald-500/10 text-emerald-500 flex items-center justify-center">
                        <i data-lucide="plus-circle" class="w-5 h-5"></i>
                    </div>
                    <div>
                        <h2 class="text-base font-bold text-slate-800 dark:text-slate-100">Tambah Menu Baru</h2>
                        <p class="text-xs text-slate-500 mt-0.5">Masukkan informasi menu yang akan ditampilkan.</p>
                    </div>
                </div>
                <button type="button" @click="createModalOpen = false" class="p-2 rounded-lg text-slate-400 hover:text-slate-700 hover:bg-slate-100 dark:hover:bg-slate-800 dark:hover:text-white transition" aria-label="Tutup">
                    <i data-lucide="x" class="w-5 h-5"></i>
                </button>
            </div>

            <form method="POST" action="{{ route('admin.menus.store') }}" enctype="multipart/form-data" class="p-6">
                @csrf
                <input type="hidden" name="form_context" value="create_menu">

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div class="flex flex-col gap-1.5">
                        <label for="create-menu-category" class="text-xs font-semibold text-slate-500 dark:text-slate-400 uppercase tracking-wider">Kategori</label>
                        <select id="create-menu-category" name="category_id" class="w-full min-h-[42px] border border-slate-200 dark:border-slate-700 rounded-xl bg-white dark:bg-slate-800 text-slate-800 dark:text-slate-100 px-3 text-sm font-medium focus:outline-none focus:ring-2 focus:ring-emerald-500 transition">
                            <option value="">Pilih kategori</option>
                            @foreach ($categories as $category)
                                <option value="{{ $category->id }}" @selected(old('form_context') === 'create_menu' && (string) old('category_id') === (string) $category->id)>{{ $category->name }}</option>
                            @endforeach
                        </select>
                    </div>

                    <div class="flex flex-col gap-1.5">
                        <label for="create-menu-category-name" class="text-xs font-semibold text-slate-500 dark:text-slate-400 uppercase tracking-wider">Kategori Baru</label>
                        <input id="create-menu-category-name" name="category_name" value="{{ old('form_context') === 'create_menu' ? old('category_name') : '' }}" placeholder="Opsional (buat baru)" class="w-full min-h-[42px] border border-slate-200 dark:border-slate-700 rounded-xl bg-white dark:bg-slate-800 text-slate-800 dark:text-slate-100 px-3 text-sm font-medium focus:outline-none focus:ring-2 focus:ring-emerald-500 transition placeholder:text-slate-400">
                    </div>

                    <div class="flex flex-col gap-1.5">
                        <label for="create-menu-name" class="text-xs font-semibold text-slate-500 dark:text-slate-400 uppercase tracking-wider">Nama Menu</label>
                        <input id="create-menu-name" name="name" value="{{ old('form_context') === 'create_menu' ? old('name') : '' }}" required class="w-full min-h-[42px] border border-slate-200 dark:border-slate-700 rounded-xl bg-white dark:bg-slate-800 text-slate-800 dark:text-slate-100 px-3 text-sm font-medium focus:outline-none focus:ring-2 focus:ring-emerald-500 transition">
                    </div>

                    <div class="flex flex-col gap-1.5">
                        <label for="create-menu-price" class="text-xs font-semibold text-slate-500 dark:text-slate-400 uppercase tracking-wider">Harga</label>
                        <input id="create-menu-price" name="price" type="number" min="0" step="100" value="{{ old('form_context') === 'create_menu' ? old('price') : '' }}" required class="w-full min-h-[42px] border border-slate-200 dark:border-slate-700 rounded-xl bg-white dark:bg-slate-800 text-slate-800 dark:text-slate-100 px-3 text-sm font-medium focus:outline-none focus:ring-2 focus:ring-emerald-500 transition">
                    </div>

                    <div class="flex flex-col gap-1.5 sm:col-span-2">
                        <label for="create-menu-image" class="text-xs font-semibold text-slate-500 dark:text-slate-400 uppercase tracking-wider">Foto Menu</label>
                        <div class="flex flex-col sm:flex-row items-start gap-4">
                            <img x-cloak x-show="createImagePreview" :src="createImagePreview" alt="Pratinjau foto menu" class="w-24 h-24 rounded-xl object-cover border border-slate-200 dark:border-slate-700 shrink-0">
                            <div class="flex-1 w-full">
                                <input id="create-menu-image" name="image" type="file" accept="image/jpeg,image/png,image/webp" @change="createImagePreview = $event.target.files[0] ? URL.createObjectURL($event.target.files[0]) : null" class="block w-full text-sm text-slate-500 file:mr-3 file:px-4 file:py-2.5 file:rounded-xl file:border-0 file:bg-emerald-600 file:text-white file:text-xs file:font-bold hover:file:bg-emerald-500 cursor-pointer">
                                <p class="text-[10px] text-slate-400 mt-2">JPG, PNG, atau WEBP. Maksimal 2 MB.</p>
                            </div>
                        </div>
                    </div>

                    <div class="flex flex-col gap-1.5 sm:col-span-2">
                        <label for="create-menu-description" class="text-xs font-semibold text-slate-500 dark:text-slate-400 uppercase tracking-wider">Deskripsi</label>
                        <textarea id="create-menu-description" name="description" rows="3" class="w-full border border-slate-200 dark:border-slate-700 rounded-xl bg-white dark:bg-slate-800 text-slate-800 dark:text-slate-100 px-3 py-2.5 text-sm font-medium focus:outline-none focus:ring-2 focus:ring-emerald-500 transition resize-none">{{ old('form_context') === 'create_menu' ? old('description') : '' }}</textarea>
                    </div>

                    <div class="sm:col-span-2 flex items-center justify-between gap-4 pt-4 border-t border-slate-100 dark:border-slate-800">
                        <label class="flex items-center gap-2.5 cursor-pointer select-none">
                            <input name="is_available" type="checkbox" value="1" @checked(old('form_context') === 'create_menu' ? old('is_available', true) : true) class="w-4 h-4 rounded border-slate-300 text-emerald-600 focus:ring-emerald-500">
                            <span class="text-sm font-medium text-slate-700 dark:text-slate-300">Tersedia</span>
                        </label>
                        <div class="flex items-center gap-2">
                            <button type="button" @click="createModalOpen = false" class="px-4 py-2 rounded-xl text-sm font-semibold border border-slate-200 dark:border-slate-700 text-slate-600 dark:text-slate-400 hover:bg-slate-50 dark:hover:bg-slate-800 transition">Batal</button>
                            <button type="submit" class="inline-flex items-center gap-2 px-5 py-2 rounded-xl bg-emerald-600 hover:bg-emerald-500 text-white text-sm font-bold shadow-md shadow-emerald-600/20 transition">
                                <i data-lucide="plus" class="w-4 h-4"></i>
                                Tambah Menu
                            </button>
                        </div>
                    </div>
                </div>
            </form>
        </div>
    </div>

    {{-- Modal: Edit Menu --}}
    <div
        x-show="editModalOpen"
        x-transition:enter="transition ease-out duration-200"
        x-transition:enter-start="opacity-0"
        x-transition:enter-end="opacity-100"
        x-transition:leave="transition ease-in duration-150"
        x-transition:leave-start="opacity-100"
        x-transition:leave-end="opacity-0"
        @click.self="editModalOpen = false"
        class="fixed inset-0 z-50 bg-slate-950/50 backdrop-blur-sm flex items-center justify-center p-4"
        style="display: none;"
    >
        <div
            x-show="editModalOpen"
            x-transition:enter="transition ease-out duration-200"
            x-transition:enter-start="opacity-0 scale-95 translate-y-4"
            x-transition:enter-end="opacity-100 scale-100 translate-y-0"
            x-transition:leave="transition ease-in duration-150"
            x-transition:leave-start="opacity-100 scale-100 translate-y-0"
            x-transition:leave-end="opacity-0 scale-95 translate-y-4"
            class="bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-700 rounded-2xl shadow-2xl w-full max-w-2xl max-h-[90vh] overflow-y-auto"
        >
            <div class="flex items-center justify-between px-6 py-4 border-b border-slate-100 dark:border-slate-800">
                <div class="flex items-center gap-3">
                    <div class="w-8 h-8 rounded-lg bg-emerald-100 dark:bg-emerald-900/30 flex items-center justify-center">
                        <i data-lucide="pencil" class="w-4 h-4 text-emerald-600 dark:text-emerald-400"></i>
                    </div>
                    <h2 class="text-base font-bold text-slate-800 dark:text-slate-100">Edit Menu</h2>
                </div>
                <button @click="editModalOpen = false" class="p-1.5 rounded-lg text-slate-400 hover:text-slate-600 dark:hover:text-slate-200 hover:bg-slate-100 dark:hover:bg-slate-800 transition">
                    <i data-lucide="x" class="w-5 h-5"></i>
                </button>
            </div>

            <form method="POST" :action="editForm.action" enctype="multipart/form-data" class="p-6">
                @csrf
                @method('PATCH')
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div class="flex flex-col gap-1.5">
                        <label for="edit-category-id" class="text-xs font-semibold text-slate-500 dark:text-slate-400 uppercase tracking-wider">Kategori</label>
                        <select id="edit-category-id" name="category_id" x-model="editForm.category_id" class="w-full min-h-[42px] border border-slate-200 dark:border-slate-700 rounded-xl bg-white dark:bg-slate-800 text-slate-800 dark:text-slate-100 px-3 text-sm font-medium focus:outline-none focus:ring-2 focus:ring-emerald-500 transition">
                            @foreach ($categories as $category)
                                <option value="{{ $category->id }}">{{ $category->name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="flex flex-col gap-1.5">
                        <label for="edit-category-name" class="text-xs font-semibold text-slate-500 dark:text-slate-400 uppercase tracking-wider">Kategori Baru</label>
                        <input id="edit-category-name" name="category_name" placeholder="Opsional"
                               class="w-full min-h-[42px] border border-slate-200 dark:border-slate-700 rounded-xl bg-white dark:bg-slate-800 text-slate-800 dark:text-slate-100 px-3 text-sm font-medium focus:outline-none focus:ring-2 focus:ring-emerald-500 transition placeholder:text-slate-400">
                    </div>
                    <div class="flex flex-col gap-1.5">
                        <label for="edit-name" class="text-xs font-semibold text-slate-500 dark:text-slate-400 uppercase tracking-wider">Nama Menu</label>
                        <input id="edit-name" name="name" x-model="editForm.name" required
                               class="w-full min-h-[42px] border border-slate-200 dark:border-slate-700 rounded-xl bg-white dark:bg-slate-800 text-slate-800 dark:text-slate-100 px-3 text-sm font-medium focus:outline-none focus:ring-2 focus:ring-emerald-500 transition">
                    </div>
                    <div class="flex flex-col gap-1.5">
                        <label for="edit-price" class="text-xs font-semibold text-slate-500 dark:text-slate-400 uppercase tracking-wider">Harga</label>
                        <input id="edit-price" name="price" type="number" min="0" step="100" x-model="editForm.price" required
                               class="w-full min-h-[42px] border border-slate-200 dark:border-slate-700 rounded-xl bg-white dark:bg-slate-800 text-slate-800 dark:text-slate-100 px-3 text-sm font-medium focus:outline-none focus:ring-2 focus:ring-emerald-500 transition">
                    </div>
                    <div class="flex flex-col gap-1.5 sm:col-span-2">
                        <label for="edit-image" class="text-xs font-semibold text-slate-500 dark:text-slate-400 uppercase tracking-wider">Foto Menu</label>
                        <div class="flex items-start gap-4">
                            <img x-cloak x-show="editImagePreview || (editForm.image_url && !editRemoveImage)" :src="editImagePreview || editForm.image_url" alt="Foto menu" class="w-20 h-20 rounded-xl object-cover border border-slate-200 dark:border-slate-700 shrink-0">
                            <div class="flex-1 space-y-2">
                                <input id="edit-image" name="image" type="file" accept="image/jpeg,image/png,image/webp"
                                       @change="editImagePreview = $event.target.files[0] ? URL.createObjectURL($event.target.files[0]) : null; editRemoveImage = false"
                                       class="block w-full text-sm text-slate-500 file:mr-3 file:px-4 file:py-2.5 file:rounded-xl file:border-0 file:bg-emerald-600 file:text-white file:text-xs file:font-bold hover:file:bg-emerald-500 cursor-pointer">
                                <p class="text-[10px] text-slate-400">Kosongkan jika foto tidak ingin diganti. Maksimal 2 MB.</p>
                                <label x-show="editForm.has_image" class="inline-flex items-center gap-2 text-xs font-semibold text-rose-500 cursor-pointer">
                                    <input type="checkbox" name="remove_image" value="1" x-model="editRemoveImage" class="rounded border-slate-300 text-rose-500 focus:ring-rose-500">
                                    <span>Hapus foto saat ini</span>
                                </label>
                            </div>
                        </div>
                    </div>
                    <div class="flex flex-col gap-1.5 sm:col-span-2">
                        <label for="edit-description" class="text-xs font-semibold text-slate-500 dark:text-slate-400 uppercase tracking-wider">Deskripsi</label>
                        <textarea id="edit-description" name="description" rows="3" x-model="editForm.description"
                                  class="w-full border border-slate-200 dark:border-slate-700 rounded-xl bg-white dark:bg-slate-800 text-slate-800 dark:text-slate-100 px-3 py-2.5 text-sm font-medium focus:outline-none focus:ring-2 focus:ring-emerald-500 transition resize-none"></textarea>
                    </div>

                    <div class="sm:col-span-2 flex items-center justify-between gap-4 pt-1">
                        <label class="flex items-center gap-2.5 cursor-pointer select-none">
                            <input id="edit-available" name="is_available" type="checkbox" value="1" x-model="editForm.is_available"
                                   class="w-4 h-4 rounded border-slate-300 text-emerald-600 focus:ring-emerald-500">
                            <span class="text-sm font-medium text-slate-700 dark:text-slate-300">Tersedia</span>
                        </label>
                        <div class="flex items-center gap-2">
                            <button type="button" @click="editModalOpen = false"
                                    class="px-4 py-2 rounded-xl text-sm font-semibold border border-slate-200 dark:border-slate-700 text-slate-600 dark:text-slate-400 hover:bg-slate-50 dark:hover:bg-slate-800 transition">
                                Batal
                            </button>
                            <button type="submit"
                                    class="inline-flex items-center gap-2 px-5 py-2 rounded-xl bg-emerald-600 hover:bg-emerald-500 text-white text-sm font-bold shadow-md shadow-emerald-600/20 transition">
                                <i data-lucide="save" class="w-4 h-4"></i> Simpan
                            </button>
                        </div>
                    </div>
                </div>
            </form>
        </div>
    </div>

</div>
@endsection

@section('scripts')
<script>
    function menuManager() {
        return {
            createModalOpen: @js(old('form_context') === 'create_menu'),
            customRequestModalOpen: @js(old('form_context') === 'custom_request'),
            editModalOpen: false,
            createImagePreview: null,
            editImagePreview: null,
            editRemoveImage: false,
            editForm: {
                action: '',
                category_id: '',
                name: '',
                price: '',
                image_url: null,
                has_image: false,
                description: '',
                is_available: false,
            },
            init() {
                // Reinitialize Lucide icons after Alpine renders
                this.$nextTick(() => {
                    if (window.lucide) lucide.createIcons();
                });
            },
            openEditModal(data) {
                this.editForm = { ...data };
                this.editImagePreview = null;
                this.editRemoveImage = false;
                this.editModalOpen = true;
                this.$nextTick(() => {
                    if (window.lucide) lucide.createIcons();
                });
            },
        };
    }
</script>
@endsection
