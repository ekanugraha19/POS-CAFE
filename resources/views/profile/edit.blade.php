@extends('layouts.app')

@section('title', 'Smart Cafe - Profil Saya')
@section('page_title', 'Profil Saya')

@section('content')
<div class="max-w-4xl mx-auto space-y-6">
    @if (session('profile_saved'))
        <div class="p-4 bg-emerald-500/10 border border-emerald-500/20 rounded-2xl text-sm font-semibold text-emerald-600 dark:text-emerald-400 flex items-center gap-3">
            <i data-lucide="check-circle" class="w-5 h-5"></i>
            <span>{{ session('profile_saved') }}</span>
        </div>
    @endif

    @if ($errors->any())
        <div class="p-4 bg-rose-500/10 border border-rose-500/20 rounded-2xl text-rose-600 dark:text-rose-400">
            <p class="text-sm font-bold mb-2">Profil belum dapat disimpan:</p>
            <ul class="list-disc list-inside space-y-1 text-xs font-medium">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <form
        method="POST"
        action="{{ route('profile.update') }}"
        enctype="multipart/form-data"
        x-data="{ preview: null, removePhoto: false }"
        class="grid grid-cols-1 lg:grid-cols-3 gap-6 items-start"
    >
        @csrf
        @method('PATCH')

        <section class="bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-3xl p-6 shadow-sm text-center">
            <h2 class="text-sm font-bold text-slate-900 dark:text-white mb-5">Foto Profil</h2>

            <div class="relative w-32 h-32 mx-auto mb-5">
                <template x-if="preview">
                    <img :src="preview" alt="Pratinjau foto profil" class="w-32 h-32 rounded-3xl object-cover border-4 border-emerald-500/20 shadow-lg">
                </template>

                <div x-show="!preview" class="w-32 h-32 rounded-3xl overflow-hidden bg-emerald-500 text-white border-4 border-emerald-500/20 shadow-lg flex items-center justify-center">
                    @if ($user->profile_photo_path)
                        <img x-show="!removePhoto" src="{{ asset('storage/'.$user->profile_photo_path) }}" alt="Foto {{ $user->name }}" class="w-full h-full object-cover">
                        <span x-show="removePhoto" class="text-4xl font-extrabold">{{ strtoupper(substr($user->name, 0, 1)) }}</span>
                    @else
                        <span class="text-4xl font-extrabold">{{ strtoupper(substr($user->name, 0, 1)) }}</span>
                    @endif
                </div>
            </div>

            <label for="profile_photo" class="w-full h-10 px-4 bg-emerald-600 hover:bg-emerald-500 text-white rounded-xl text-xs font-bold transition flex items-center justify-center gap-2 cursor-pointer">
                <i data-lucide="upload" class="w-4 h-4"></i>
                <span>Pilih Foto</span>
            </label>
            <input
                id="profile_photo"
                name="profile_photo"
                type="file"
                accept="image/jpeg,image/png,image/webp"
                class="sr-only"
                @change="preview = $event.target.files[0] ? URL.createObjectURL($event.target.files[0]) : null; removePhoto = false"
            >

            @if ($user->profile_photo_path)
                <label class="mt-3 inline-flex items-center gap-2 text-xs font-semibold text-rose-500 cursor-pointer">
                    <input type="checkbox" name="remove_photo" value="1" x-model="removePhoto" @change="if (removePhoto) preview = null" class="rounded border-slate-300 text-rose-500 focus:ring-rose-500">
                    <span>Hapus foto saat ini</span>
                </label>
            @endif

            <p class="text-[11px] text-slate-500 dark:text-slate-400 mt-4 leading-relaxed">JPG, PNG, atau WEBP. Maksimal 2 MB.</p>
        </section>

        <section class="lg:col-span-2 bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-3xl p-6 shadow-sm space-y-6">
            <div class="pb-4 border-b border-slate-100 dark:border-slate-800">
                <h2 class="text-base font-bold text-slate-900 dark:text-white">Informasi Akun</h2>
                <p class="text-xs text-slate-500 dark:text-slate-400 mt-1">Perbarui data pribadi dan keamanan akun Anda.</p>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div class="sm:col-span-2">
                    <label for="name" class="block text-xs font-bold text-slate-700 dark:text-slate-300 uppercase tracking-wider mb-2">Nama Lengkap</label>
                    <input id="name" name="name" type="text" value="{{ old('name', $user->name) }}" required autocomplete="name" class="w-full h-11 px-4 border border-slate-200 dark:border-slate-800 rounded-xl bg-slate-50 dark:bg-slate-950 text-sm focus:outline-none focus:ring-2 focus:ring-emerald-500/20 focus:border-emerald-500 dark:text-white">
                </div>

                <div>
                    <label for="email" class="block text-xs font-bold text-slate-700 dark:text-slate-300 uppercase tracking-wider mb-2">Email</label>
                    <input id="email" name="email" type="email" value="{{ old('email', $user->email) }}" required autocomplete="email" class="w-full h-11 px-4 border border-slate-200 dark:border-slate-800 rounded-xl bg-slate-50 dark:bg-slate-950 text-sm focus:outline-none focus:ring-2 focus:ring-emerald-500/20 focus:border-emerald-500 dark:text-white">
                </div>

                <div>
                    <label for="phone_number" class="block text-xs font-bold text-slate-700 dark:text-slate-300 uppercase tracking-wider mb-2">Nomor Telepon</label>
                    <input id="phone_number" name="phone_number" type="text" value="{{ old('phone_number', $user->phone_number) }}" autocomplete="tel" placeholder="Contoh: 081234567890" class="w-full h-11 px-4 border border-slate-200 dark:border-slate-800 rounded-xl bg-slate-50 dark:bg-slate-950 text-sm focus:outline-none focus:ring-2 focus:ring-emerald-500/20 focus:border-emerald-500 dark:text-white">
                </div>
            </div>

            <div class="pt-5 border-t border-slate-100 dark:border-slate-800">
                <h3 class="text-sm font-bold text-slate-900 dark:text-white mb-1">Ganti Password</h3>
                <p class="text-xs text-slate-500 dark:text-slate-400 mb-4">Kosongkan jika password tidak ingin diubah.</p>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div>
                        <label for="password" class="block text-xs font-bold text-slate-700 dark:text-slate-300 uppercase tracking-wider mb-2">Password Baru</label>
                        <input id="password" name="password" type="password" autocomplete="new-password" class="w-full h-11 px-4 border border-slate-200 dark:border-slate-800 rounded-xl bg-slate-50 dark:bg-slate-950 text-sm focus:outline-none focus:ring-2 focus:ring-emerald-500/20 focus:border-emerald-500 dark:text-white">
                    </div>

                    <div>
                        <label for="password_confirmation" class="block text-xs font-bold text-slate-700 dark:text-slate-300 uppercase tracking-wider mb-2">Konfirmasi Password</label>
                        <input id="password_confirmation" name="password_confirmation" type="password" autocomplete="new-password" class="w-full h-11 px-4 border border-slate-200 dark:border-slate-800 rounded-xl bg-slate-50 dark:bg-slate-950 text-sm focus:outline-none focus:ring-2 focus:ring-emerald-500/20 focus:border-emerald-500 dark:text-white">
                    </div>
                </div>
            </div>

            <div class="flex justify-end pt-5 border-t border-slate-100 dark:border-slate-800">
                <button type="submit" class="h-11 px-6 bg-emerald-600 hover:bg-emerald-500 text-white rounded-xl text-sm font-bold shadow transition flex items-center gap-2">
                    <i data-lucide="save" class="w-4 h-4"></i>
                    <span>Simpan Perubahan</span>
                </button>
            </div>
        </section>
    </form>
</div>
@endsection
