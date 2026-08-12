@extends('layouts.app')

@section('title', 'Smart Cafe - Kelola User')
@section('page_title', 'Kelola User')

@section('content')
<div x-data="{
    createModalOpen: @js(old('form_context') === 'create'),
    editModalOpen: false,
    editUser: { action: '', name: '', email: '', phone_number: '', role: '', isSelf: false },
    openEditModal(user) {
        this.editUser = { ...user };
        this.editModalOpen = true;
    }
}" class="max-w-7xl mx-auto space-y-6">

    @if (session('user_saved'))
        <div class="p-4 bg-emerald-500/10 border border-emerald-500/20 rounded-2xl text-sm font-semibold text-emerald-600 dark:text-emerald-400 flex items-center gap-3">
            <i data-lucide="check-circle" class="w-5 h-5"></i>
            <span>{{ session('user_saved') }}</span>
        </div>
    @endif

    @if ($errors->any())
        <div class="p-4 bg-rose-500/10 border border-rose-500/20 rounded-2xl text-sm font-semibold text-rose-600 dark:text-rose-400">
            <ul class="list-disc list-inside space-y-1 text-xs font-medium">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <!-- Create and List Layout Grid -->
    <div>
        
        <!-- Left Column: Add User Form -->
        @if (false)
        <section class="hidden">
            <h2 class="text-base font-bold text-slate-900 dark:text-white pb-3 border-b border-slate-100 dark:border-slate-800 flex items-center gap-2">
                <i data-lucide="user-plus" class="w-5 h-5 text-emerald-500"></i>
                <span>Tambah User Baru</span>
            </h2>

            <form method="POST" action="{{ route('admin.users.store') }}" class="space-y-4">
                @csrf
                
                <div>
                    <label for="name" class="block text-xs font-bold text-slate-700 dark:text-slate-300 uppercase tracking-wider mb-2">Nama</label>
                    <input id="name" name="name" type="text" value="{{ old('name') }}" required autocomplete="name" class="w-full h-10 px-4 border border-slate-200 dark:border-slate-800 rounded-xl bg-slate-50 dark:bg-slate-950 text-sm focus:outline-none focus:ring-2 focus:ring-emerald-500/20 focus:border-emerald-500 dark:text-white">
                </div>

                <div>
                    <label for="email" class="block text-xs font-bold text-slate-700 dark:text-slate-300 uppercase tracking-wider mb-2">Email</label>
                    <input id="email" name="email" type="email" value="{{ old('email') }}" required autocomplete="email" class="w-full h-10 px-4 border border-slate-200 dark:border-slate-800 rounded-xl bg-slate-50 dark:bg-slate-950 text-sm focus:outline-none focus:ring-2 focus:ring-emerald-500/20 focus:border-emerald-500 dark:text-white">
                </div>

                <div>
                    <label for="phone_number" class="block text-xs font-bold text-slate-700 dark:text-slate-300 uppercase tracking-wider mb-2">Nomor Telepon</label>
                    <input id="phone_number" name="phone_number" type="text" value="{{ old('phone_number') }}" required autocomplete="tel" class="w-full h-10 px-4 border border-slate-200 dark:border-slate-800 rounded-xl bg-slate-50 dark:bg-slate-950 text-sm focus:outline-none focus:ring-2 focus:ring-emerald-500/20 focus:border-emerald-500 dark:text-white">
                </div>

                <div>
                    <label for="password" class="block text-xs font-bold text-slate-700 dark:text-slate-300 uppercase tracking-wider mb-2">Password</label>
                    <input id="password" name="password" type="password" required autocomplete="new-password" placeholder="••••••••" class="w-full h-10 px-4 border border-slate-200 dark:border-slate-800 rounded-xl bg-slate-50 dark:bg-slate-950 text-sm focus:outline-none focus:ring-2 focus:ring-emerald-500/20 focus:border-emerald-500 dark:text-white">
                </div>

                <div>
                    <label for="role" class="block text-xs font-bold text-slate-700 dark:text-slate-300 uppercase tracking-wider mb-2">Role</label>
                    <select id="role" name="role" class="w-full h-10 px-3 border border-slate-200 dark:border-slate-800 rounded-xl bg-slate-50 dark:bg-slate-950 text-sm focus:outline-none focus:ring-2 focus:ring-emerald-500/20 focus:border-emerald-500 dark:text-white">
                        @foreach ($roles as $role)
                            <option value="{{ $role }}" @selected(old('role', \App\Models\User::ROLE_PENGGUNA) === $role)>
                                {{ \App\Models\User::roleLabel($role) }}
                            </option>
                        @endforeach
                    </select>
                </div>

                <button class="w-full h-11 bg-emerald-600 hover:bg-emerald-500 text-white rounded-xl text-sm font-semibold shadow transition duration-200 flex items-center justify-center gap-2">
                    <i data-lucide="plus" class="w-4 h-4"></i>
                    <span>Tambah User</span>
                </button>
            </form>
        </section>
        @endif

        <!-- Right Column: Users List Table -->
        <section class="bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-3xl shadow-sm overflow-hidden">
            <div class="px-6 py-4 border-b border-slate-100 dark:border-slate-800 flex items-center justify-between gap-4">
                <div>
                    <h2 class="text-base font-bold text-slate-900 dark:text-white">Daftar User</h2>
                    <p class="text-xs text-slate-500 dark:text-slate-400 mt-1">Kelola akun pengguna Smart Cafe.</p>
                </div>
                <button type="button" @click="createModalOpen = true" class="h-10 px-4 bg-emerald-600 hover:bg-emerald-500 text-white rounded-xl text-xs font-bold shadow transition flex items-center gap-2 shrink-0">
                    <i data-lucide="user-plus" class="w-4 h-4"></i>
                    <span>Tambah User</span>
                </button>
            </div>
            
            <div class="overflow-x-auto">
                <table class="w-full text-left border-collapse">
                    <thead>
                        <tr class="border-b border-slate-100 dark:border-slate-800 bg-slate-50/50 dark:bg-slate-950/20 text-xs font-bold text-slate-400 dark:text-slate-500 uppercase tracking-wider">
                            <th class="py-4 px-6">Nama</th>
                            <th class="py-4 px-6">Email</th>
                            <th class="py-4 px-6">Telepon</th>
                            <th class="py-4 px-6">Role</th>
                            <th class="py-4 px-6 text-center">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 dark:divide-slate-800 text-sm">
                        @foreach ($users as $user)
                            <tr class="hover:bg-slate-50/60 dark:hover:bg-slate-950/20 transition">
                                <td class="py-4 px-6">
                                    <div class="font-bold text-slate-900 dark:text-white flex items-center gap-1.5">
                                        <span>{{ $user->name }}</span>
                                        @if (auth()->id() === $user->id)
                                            <span class="text-[9px] font-bold text-emerald-600 dark:text-emerald-400 bg-emerald-50 dark:bg-emerald-950/30 px-1.5 py-0.5 rounded">Akun Anda</span>
                                        @endif
                                    </div>
                                </td>
                                <td class="py-4 px-6 font-medium">{{ $user->email }}</td>
                                <td class="py-4 px-6 font-medium text-slate-500">{{ $user->phone_number ?: '-' }}</td>
                                <td class="py-4 px-6">
                                    <span class="px-2 py-0.5 text-xs font-semibold rounded-full bg-slate-100 dark:bg-slate-800 text-slate-700 dark:text-slate-300">
                                        {{ \App\Models\User::roleLabel($user->role) }}
                                    </span>
                                </td>
                                <td class="py-4 px-6 text-center">
                                    <div class="inline-flex items-center gap-2">
                                        <button 
                                            type="button" 
                                            @click="openEditModal(JSON.parse($el.dataset.user))"
                                            data-user="{{ json_encode([
                                                'action' => route('admin.users.update', $user),
                                                'name' => $user->name,
                                                'email' => $user->email,
                                                'phone_number' => $user->phone_number,
                                                'role' => $user->role,
                                                'isSelf' => auth()->id() === $user->id,
                                            ]) }}"
                                            class="inline-flex items-center gap-1 px-3 py-1.5 bg-slate-100 hover:bg-slate-200 dark:bg-slate-800 dark:hover:bg-slate-700 text-slate-700 dark:text-slate-300 rounded-lg text-xs font-bold transition duration-200"
                                        >
                                            <i data-lucide="edit-3" class="w-3.5 h-3.5"></i>
                                            <span>Edit</span>
                                        </button>
                                        @if (auth()->id() !== $user->id)
                                            <form method="POST" action="{{ route('admin.users.destroy', $user) }}" class="inline" onsubmit="return confirm('Hapus user {{ $user->name }}?')">
                                                @csrf
                                                @method('DELETE')
                                                <button class="inline-flex items-center gap-1 px-3 py-1.5 bg-rose-50 hover:bg-rose-100 dark:bg-rose-950/30 dark:hover:bg-rose-900/40 text-rose-600 dark:text-rose-400 rounded-lg text-xs font-bold transition duration-200" type="submit">
                                                    <i data-lucide="trash-2" class="w-3.5 h-3.5"></i>
                                                    <span>Hapus</span>
                                                </button>
                                            </form>
                                        @endif
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            @if ($users->hasPages())
                <div class="px-6 py-4 border-t border-slate-100 dark:border-slate-800">
                    {{ $users->links() }}
                </div>
            @endif
        </section>

    </div>

    <!-- Create User Modal -->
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
            class="bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-3xl w-full max-w-md shadow-2xl overflow-hidden"
        >
            <div class="px-6 py-4 border-b border-slate-100 dark:border-slate-800 flex items-center justify-between">
                <div class="flex items-center gap-3">
                    <div class="w-9 h-9 rounded-xl bg-emerald-500/10 text-emerald-500 flex items-center justify-center">
                        <i data-lucide="user-plus" class="w-5 h-5"></i>
                    </div>
                    <div>
                        <h2 class="text-base font-bold text-slate-900 dark:text-white">Tambah User Baru</h2>
                        <p class="text-xs text-slate-500 mt-0.5">Lengkapi data akun di bawah ini.</p>
                    </div>
                </div>
                <button type="button" @click="createModalOpen = false" class="p-2 rounded-lg text-slate-400 hover:text-slate-700 hover:bg-slate-100 dark:hover:bg-slate-800 dark:hover:text-white transition" aria-label="Tutup">
                    <i data-lucide="x" class="w-5 h-5"></i>
                </button>
            </div>

            <form method="POST" action="{{ route('admin.users.store') }}" class="p-6 space-y-4">
                @csrf
                <input type="hidden" name="form_context" value="create">

                <div>
                    <label for="create_name" class="block text-xs font-bold text-slate-700 dark:text-slate-300 uppercase tracking-wider mb-2">Nama</label>
                    <input id="create_name" name="name" type="text" value="{{ old('form_context') === 'create' ? old('name') : '' }}" required autocomplete="name" class="w-full h-10 px-4 border border-slate-200 dark:border-slate-800 rounded-xl bg-slate-50 dark:bg-slate-950 text-sm focus:outline-none focus:ring-2 focus:ring-emerald-500/20 focus:border-emerald-500 dark:text-white">
                </div>

                <div>
                    <label for="create_email" class="block text-xs font-bold text-slate-700 dark:text-slate-300 uppercase tracking-wider mb-2">Email</label>
                    <input id="create_email" name="email" type="email" value="{{ old('form_context') === 'create' ? old('email') : '' }}" required autocomplete="email" class="w-full h-10 px-4 border border-slate-200 dark:border-slate-800 rounded-xl bg-slate-50 dark:bg-slate-950 text-sm focus:outline-none focus:ring-2 focus:ring-emerald-500/20 focus:border-emerald-500 dark:text-white">
                </div>

                <div>
                    <label for="create_phone_number" class="block text-xs font-bold text-slate-700 dark:text-slate-300 uppercase tracking-wider mb-2">Nomor Telepon</label>
                    <input id="create_phone_number" name="phone_number" type="text" value="{{ old('form_context') === 'create' ? old('phone_number') : '' }}" autocomplete="tel" placeholder="Contoh: 081234567890" class="w-full h-10 px-4 border border-slate-200 dark:border-slate-800 rounded-xl bg-slate-50 dark:bg-slate-950 text-sm focus:outline-none focus:ring-2 focus:ring-emerald-500/20 focus:border-emerald-500 dark:text-white">
                </div>

                <div>
                    <label for="create_password" class="block text-xs font-bold text-slate-700 dark:text-slate-300 uppercase tracking-wider mb-2">Password</label>
                    <input id="create_password" name="password" type="password" required minlength="8" autocomplete="new-password" placeholder="Minimal 8 karakter" class="w-full h-10 px-4 border border-slate-200 dark:border-slate-800 rounded-xl bg-slate-50 dark:bg-slate-950 text-sm focus:outline-none focus:ring-2 focus:ring-emerald-500/20 focus:border-emerald-500 dark:text-white">
                </div>

                <div>
                    <label for="create_role" class="block text-xs font-bold text-slate-700 dark:text-slate-300 uppercase tracking-wider mb-2">Role</label>
                    <select id="create_role" name="role" class="w-full h-10 px-3 border border-slate-200 dark:border-slate-800 rounded-xl bg-slate-50 dark:bg-slate-950 text-sm focus:outline-none focus:ring-2 focus:ring-emerald-500/20 focus:border-emerald-500 dark:text-white">
                        @foreach ($roles as $role)
                            <option value="{{ $role }}" @selected(old('form_context') === 'create' ? old('role', \App\Models\User::ROLE_PENGGUNA) === $role : $role === \App\Models\User::ROLE_PENGGUNA)>
                                {{ \App\Models\User::roleLabel($role) }}
                            </option>
                        @endforeach
                    </select>
                </div>

                <div class="flex justify-end gap-3 pt-4 border-t border-slate-100 dark:border-slate-800">
                    <button type="button" @click="createModalOpen = false" class="h-10 px-4 text-xs font-semibold text-slate-500 hover:text-slate-800 dark:hover:text-slate-200 transition">Batal</button>
                    <button type="submit" class="h-10 px-5 bg-emerald-600 hover:bg-emerald-500 text-white rounded-xl text-xs font-bold shadow transition flex items-center gap-2">
                        <i data-lucide="plus" class="w-4 h-4"></i>
                        <span>Tambah User</span>
                    </button>
                </div>
            </form>
        </div>
    </div>

    <!-- Edit User Modal -->
    <div 
        x-cloak
        x-show="editModalOpen" 
        @click="editModalOpen = false" 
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
            x-show="editModalOpen"
            x-transition:enter="transition ease-out duration-300 transform"
            x-transition:enter-start="opacity-0 scale-95"
            x-transition:enter-end="opacity-100 scale-100"
            x-transition:leave="transition ease-in duration-200 transform"
            x-transition:leave-start="opacity-100 scale-100"
            x-transition:leave-end="opacity-0 scale-95"
            class="bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-3xl w-full max-w-md p-6 shadow-2xl space-y-6"
        >
            <div>
                <h3 class="text-base font-bold text-slate-900 dark:text-white">Edit User</h3>
                <p class="text-xs text-slate-500 dark:text-slate-400 mt-2">Ubah informasi akun di bawah ini.</p>
            </div>

            <form :action="editUser.action" method="POST" class="space-y-4">
                @csrf
                @method('PATCH')

                <div>
                    <label for="edit_name" class="block text-xs font-bold text-slate-700 dark:text-slate-300 uppercase tracking-wider mb-2">Nama</label>
                    <input id="edit_name" name="name" type="text" x-model="editUser.name" required class="w-full h-10 px-4 border border-slate-200 dark:border-slate-800 rounded-xl bg-slate-50 dark:bg-slate-950 text-sm focus:outline-none focus:ring-2 focus:ring-emerald-500/20 focus:border-emerald-500 dark:text-white">
                </div>

                <div>
                    <label for="edit_email" class="block text-xs font-bold text-slate-700 dark:text-slate-300 uppercase tracking-wider mb-2">Email</label>
                    <input id="edit_email" name="email" type="email" x-model="editUser.email" required class="w-full h-10 px-4 border border-slate-200 dark:border-slate-800 rounded-xl bg-slate-50 dark:bg-slate-950 text-sm focus:outline-none focus:ring-2 focus:ring-emerald-500/20 focus:border-emerald-500 dark:text-white">
                </div>

                <div>
                    <label for="edit_phone_number" class="block text-xs font-bold text-slate-700 dark:text-slate-300 uppercase tracking-wider mb-2">Nomor Telepon</label>
                    <input id="edit_phone_number" name="phone_number" type="text" x-model="editUser.phone_number" required class="w-full h-10 px-4 border border-slate-200 dark:border-slate-800 rounded-xl bg-slate-50 dark:bg-slate-950 text-sm focus:outline-none focus:ring-2 focus:ring-emerald-500/20 focus:border-emerald-500 dark:text-white">
                </div>

                <div>
                    <label for="edit_password" class="block text-xs font-bold text-slate-700 dark:text-slate-300 uppercase tracking-wider mb-2">Password Baru</label>
                    <input id="edit_password" name="password" type="password" placeholder="Kosongkan jika tidak diubah" class="w-full h-10 px-4 border border-slate-200 dark:border-slate-800 rounded-xl bg-slate-50 dark:bg-slate-950 text-sm focus:outline-none focus:ring-2 focus:ring-emerald-500/20 focus:border-emerald-500 dark:text-white">
                </div>

                <div>
                    <label for="edit_role" class="block text-xs font-bold text-slate-700 dark:text-slate-300 uppercase tracking-wider mb-2">Role</label>
                    <select id="edit_role" name="role" x-model="editUser.role" :disabled="editUser.isSelf" class="w-full h-10 px-3 border border-slate-200 dark:border-slate-800 rounded-xl bg-slate-50 dark:bg-slate-950 text-sm focus:outline-none focus:ring-2 focus:ring-emerald-500/20 focus:border-emerald-500 dark:text-white disabled:bg-slate-100 dark:disabled:bg-slate-800 disabled:cursor-not-allowed">
                        @foreach ($roles as $role)
                            <option value="{{ $role }}">{{ \App\Models\User::roleLabel($role) }}</option>
                        @endforeach
                    </select>
                    <!-- If role is disabled (self), we submit it via hidden field -->
                    <template x-if="editUser.isSelf">
                        <input type="hidden" name="role" :value="editUser.role">
                    </template>
                </div>

                <div class="flex justify-end gap-3 pt-4 border-t border-slate-100 dark:border-slate-800">
                    <button type="button" @click="editModalOpen = false" class="h-10 px-4 text-xs font-semibold text-slate-500 hover:text-slate-800 dark:hover:text-slate-200 transition">Batal</button>
                    <button type="submit" class="h-10 px-5 bg-emerald-600 hover:bg-emerald-500 text-white rounded-xl text-xs font-bold shadow transition duration-200 flex items-center gap-1.5">
                        <i data-lucide="save" class="w-4 h-4"></i>
                        <span>Simpan</span>
                    </button>
                </div>
            </form>
        </div>
    </div>

</div>
@endsection

@section('scripts')
<script>
    document.addEventListener('alpine:init', () => {
        Alpine.nextTick(() => {
            if (window.lucide) {
                window.lucide.createIcons();
            }
        });
    });
</script>
@endsection
