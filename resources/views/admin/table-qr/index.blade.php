@extends('layouts.app')

@section('title', 'Smart Cafe - Master QR Meja')
@section('page_title', 'Master QR Meja')

@section('styles')
<style>
    @media print {
        body { background: white !important; padding: 0 !important; }
        body > aside, body > header, .no-print { display: none !important; }
        main { padding: 0 !important; }
        .qr-grid { display: grid !important; grid-template-columns: repeat(2, 1fr) !important; gap: 12mm !important; }
        .qr-card { break-inside: avoid; border: 2px solid #0f172a !important; box-shadow: none !important; color: #0f172a !important; }
        .qr-card img { width: 45mm !important; height: 45mm !important; }
    }
</style>
@endsection

@section('content')
<div
    x-data="{ createModalOpen: @js(old('form_context') === 'create_table') }"
    class="max-w-7xl mx-auto space-y-6"
>
    @if (session('table_saved'))
        <div class="no-print p-4 bg-emerald-500/10 border border-emerald-500/20 rounded-2xl text-sm font-semibold text-emerald-600 dark:text-emerald-400 flex items-center gap-3">
            <i data-lucide="check-circle" class="w-5 h-5"></i>
            <span>{{ session('table_saved') }}</span>
        </div>
    @endif

    @if ($errors->any())
        <div class="no-print p-4 bg-rose-500/10 border border-rose-500/20 rounded-2xl text-sm font-semibold text-rose-600 dark:text-rose-400">
            <ul class="list-disc list-inside space-y-1 text-xs">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <section class="no-print bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-3xl shadow-sm overflow-hidden">
        <div class="px-6 py-5 flex items-center justify-between gap-4">
            <div class="flex items-center gap-3">
                <div class="w-10 h-10 rounded-xl bg-emerald-500/10 text-emerald-500 flex items-center justify-center">
                    <i data-lucide="qr-code" class="w-5 h-5"></i>
                </div>
                <div>
                    <h2 class="text-base font-bold text-slate-900 dark:text-white">Master Meja</h2>
                    <p class="text-xs text-slate-500 mt-1">Nomor meja dan QR tersimpan permanen di sini.</p>
                </div>
            </div>
            <div class="flex items-center gap-2">
                @if ($tableCards->isNotEmpty())
                    <button type="button" onclick="window.print()" class="hidden sm:flex h-10 px-4 border border-slate-200 dark:border-slate-700 text-slate-700 dark:text-slate-300 rounded-xl text-xs font-bold items-center gap-2 hover:bg-slate-50 dark:hover:bg-slate-800 transition">
                        <i data-lucide="printer" class="w-4 h-4"></i>
                        Cetak Semua
                    </button>
                @endif
                <button type="button" @click="createModalOpen = true" class="h-10 px-4 bg-emerald-600 hover:bg-emerald-500 text-white rounded-xl text-xs font-bold shadow transition flex items-center gap-2">
                    <i data-lucide="plus" class="w-4 h-4"></i>
                    Tambah Meja
                </button>
            </div>
        </div>
    </section>

    <div class="qr-grid grid grid-cols-1 md:grid-cols-2 xl:grid-cols-3 gap-6">
        @forelse ($tableCards as $card)
            @php $table = $card['table']; @endphp
            <article class="qr-card bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-3xl p-6 shadow-sm text-center">
                <div class="flex items-center justify-between no-print">
                    <span class="px-2.5 py-1 rounded-full text-[10px] font-bold uppercase {{ $table->is_active ? 'bg-emerald-500/10 text-emerald-600 dark:text-emerald-400' : 'bg-slate-100 dark:bg-slate-800 text-slate-500' }}">
                        {{ $table->is_active ? 'Aktif' : 'Nonaktif' }}
                    </span>
                    <span class="text-[10px] text-slate-400">ID #{{ $table->id }}</span>
                </div>

                <div class="inline-flex items-center gap-2 px-3 py-1 mt-3 rounded-full bg-emerald-500/10 text-emerald-600 text-xs font-bold uppercase tracking-wider">
                    <i data-lucide="coffee" class="w-4 h-4"></i>
                    Smart Cafe
                </div>
                <h2 class="text-2xl font-black text-slate-900 dark:text-white mt-3">MEJA {{ $table->number }}</h2>
                <p class="text-xs text-slate-500 mt-1">Scan untuk melihat menu dan memesan</p>

                <div class="my-5 mx-auto w-52 h-52 rounded-2xl bg-white border border-slate-200 p-3 flex items-center justify-center">
                    <img src="{{ $card['qr_image_url'] }}" alt="QR Order Meja {{ $table->number }}" class="w-full h-full object-contain">
                </div>

                <p class="text-[11px] text-slate-500">Nomor meja terisi otomatis saat dipindai.</p>

                <div class="no-print mt-5 pt-5 border-t border-slate-100 dark:border-slate-800 space-y-3">
                    <form method="POST" action="{{ route('admin.table-qr.update', $table) }}" class="flex items-center gap-2">
                        @csrf
                        @method('PATCH')
                        <input type="hidden" name="form_context" value="update_table">
                        <input name="number" value="{{ $table->number }}" required maxlength="20" pattern="[A-Za-z0-9-]+" class="min-w-0 flex-1 h-9 px-3 border border-slate-200 dark:border-slate-700 rounded-lg bg-slate-50 dark:bg-slate-950 text-sm font-bold dark:text-white">
                        <label class="h-9 px-3 rounded-lg border border-slate-200 dark:border-slate-700 flex items-center gap-2 text-xs text-slate-600 dark:text-slate-400 cursor-pointer">
                            <input type="checkbox" name="is_active" value="1" @checked($table->is_active) class="rounded text-emerald-600">
                            Aktif
                        </label>
                        <button type="submit" class="w-9 h-9 rounded-lg bg-slate-800 hover:bg-slate-700 text-white flex items-center justify-center" title="Simpan">
                            <i data-lucide="save" class="w-4 h-4"></i>
                        </button>
                    </form>

                    <div class="flex gap-2">
                        <a href="{{ $card['qr_download_url'] }}" download="qr-meja-{{ $table->number }}.svg" target="_blank" rel="noopener" class="flex-1 h-9 rounded-lg bg-emerald-600 hover:bg-emerald-500 text-white text-xs font-bold flex items-center justify-center gap-2">
                            <i data-lucide="download" class="w-4 h-4"></i>
                            Unduh QR
                        </a>
                        <form method="POST" action="{{ route('admin.table-qr.destroy', $table) }}" onsubmit="return confirm('Hapus meja {{ $table->number }} dari master?')">
                            @csrf
                            @method('DELETE')
                            <button type="submit" class="h-9 px-3 rounded-lg bg-rose-500/10 hover:bg-rose-500/20 text-rose-500 flex items-center justify-center" title="Hapus">
                                <i data-lucide="trash-2" class="w-4 h-4"></i>
                            </button>
                        </form>
                    </div>
                </div>
            </article>
        @empty
            <div class="md:col-span-2 xl:col-span-3 py-20 text-center bg-white dark:bg-slate-900 border border-dashed border-slate-300 dark:border-slate-700 rounded-3xl">
                <i data-lucide="qr-code" class="w-12 h-12 text-slate-300 mx-auto"></i>
                <h2 class="text-base font-bold text-slate-700 dark:text-white mt-4">Belum ada master meja</h2>
                <p class="text-sm text-slate-500 mt-1">Tambahkan meja untuk menghasilkan QR permanen.</p>
            </div>
        @endforelse
    </div>

    <div x-cloak x-show="createModalOpen" @click.self="createModalOpen = false" @keydown.escape.window="createModalOpen = false" x-transition.opacity class="no-print fixed inset-0 z-50 bg-slate-950/60 backdrop-blur-sm flex items-center justify-center p-4">
        <div x-show="createModalOpen" x-transition class="bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-3xl w-full max-w-md shadow-2xl overflow-hidden">
            <div class="px-6 py-4 border-b border-slate-100 dark:border-slate-800 flex items-center justify-between">
                <div>
                    <h2 class="text-base font-bold text-slate-900 dark:text-white">Tambah Master Meja</h2>
                    <p class="text-xs text-slate-500 mt-1">QR permanen dibuat otomatis.</p>
                </div>
                <button type="button" @click="createModalOpen = false" class="p-2 text-slate-400 hover:text-white"><i data-lucide="x" class="w-5 h-5"></i></button>
            </div>
            <form method="POST" action="{{ route('admin.table-qr.store') }}" class="p-6 space-y-4">
                @csrf
                <input type="hidden" name="form_context" value="create_table">
                <div>
                    <label for="number" class="block text-xs font-bold text-slate-700 dark:text-slate-300 uppercase tracking-wider mb-2">Nomor Meja</label>
                    <input id="number" name="number" value="{{ old('form_context') === 'create_table' ? old('number') : '' }}" required maxlength="20" pattern="[A-Za-z0-9-]+" placeholder="Contoh: 01 atau VIP-1" class="w-full h-11 px-4 border border-slate-200 dark:border-slate-800 rounded-xl bg-slate-50 dark:bg-slate-950 text-sm dark:text-white focus:ring-2 focus:ring-emerald-500">
                    <p class="text-[11px] text-slate-500 mt-2">Gunakan huruf, angka, atau tanda hubung.</p>
                </div>
                <label class="flex items-center gap-2.5 text-sm text-slate-700 dark:text-slate-300 cursor-pointer">
                    <input type="checkbox" name="is_active" value="1" @checked(old('form_context') === 'create_table' ? old('is_active', true) : true) class="rounded text-emerald-600">
                    Meja aktif dan bisa digunakan untuk order
                </label>
                <div class="flex justify-end gap-2 pt-4 border-t border-slate-100 dark:border-slate-800">
                    <button type="button" @click="createModalOpen = false" class="h-10 px-4 text-xs font-semibold text-slate-500">Batal</button>
                    <button type="submit" class="h-10 px-5 bg-emerald-600 hover:bg-emerald-500 text-white rounded-xl text-xs font-bold flex items-center gap-2">
                        <i data-lucide="plus" class="w-4 h-4"></i>
                        Simpan & Generate QR
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection
