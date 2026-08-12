@extends('layouts.app')

@section('title', 'Smart Cafe - Meja Tidak Tersedia')
@section('page_title', 'QR Meja')

@section('content')
<div class="min-h-[70vh] flex items-center justify-center px-4">
    <section class="w-full max-w-lg bg-white dark:bg-slate-900 border border-rose-200 dark:border-rose-900/50 rounded-3xl p-8 shadow-sm text-center">
        <div class="w-20 h-20 rounded-3xl bg-rose-500/10 text-rose-500 mx-auto flex items-center justify-center">
            <i data-lucide="circle-off" class="w-10 h-10"></i>
        </div>

        <span class="inline-flex mt-6 px-3 py-1 rounded-full bg-rose-500/10 text-rose-600 dark:text-rose-400 text-xs font-bold uppercase tracking-wider">
            QR Nonaktif
        </span>
        <h1 class="text-2xl font-black text-slate-900 dark:text-white mt-4">Meja {{ $tableNumber }} tidak dapat digunakan</h1>
        <p class="text-sm text-slate-500 dark:text-slate-400 mt-3 leading-relaxed">
            QR meja ini sedang dinonaktifkan. Silakan pilih meja lain atau hubungi petugas Smart Cafe.
        </p>

        <a href="{{ route('menu.index') }}" class="mt-7 h-11 px-6 bg-emerald-600 hover:bg-emerald-500 text-white rounded-xl text-sm font-bold transition inline-flex items-center justify-center gap-2">
            <i data-lucide="arrow-left" class="w-4 h-4"></i>
            Kembali ke Menu
        </a>
    </section>
</div>
@endsection
