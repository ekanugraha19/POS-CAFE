<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" class="h-full scroll-smooth">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Smart Cafe')</title>
    @include('partials.theme-init')

    <!-- Fonts -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">

    <!-- CSS / JS compiled via Vite (Tailwind v4) -->
    @vite(['resources/css/app.css', 'resources/js/app.js'])

    <!-- SweetAlert2 -->
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>

    <!-- Custom inline overrides (optional) -->
    <style>
        /* Hide Alpine x-cloak elements until Alpine.js has initialized */
        [x-cloak] { display: none !important; }

        body {
            font-family: 'Plus Jakarta Sans', ui-sans-serif, system-ui, sans-serif;
        }
        /* Custom scrollbar for premium feel */
        ::-webkit-scrollbar {
            width: 6px;
            height: 6px;
        }
        ::-webkit-scrollbar-track {
            background: transparent;
        }
        ::-webkit-scrollbar-thumb {
            background: #cbd5e1;
            border-radius: 999px;
        }
        .dark ::-webkit-scrollbar-thumb {
            background: #475569;
        }
    </style>
    @yield('styles')
</head>
<body x-data="appLayout"
:class="{ 'md:pl-64': !sidebarCollapsed, 'md:pl-20': sidebarCollapsed }"
class="bg-slate-50 dark:bg-slate-950 text-slate-900 dark:text-slate-100 min-h-full transition-all duration-300 ease-in-out antialiased">

    <!-- Sidebar for Desktop -->
    <aside 
        :class="{ 'w-64': !sidebarCollapsed, 'w-20': sidebarCollapsed }"
        class="hidden md:flex flex-col fixed inset-y-0 left-0 z-40 bg-white dark:bg-slate-900 border-r border-slate-200 dark:border-slate-800 text-slate-600 dark:text-slate-300 transition-all duration-300 ease-in-out shadow-sm dark:shadow-none"
        aria-label="Sidebar navigasi utama"
    >
        <!-- Sidebar Brand Header -->
        <div class="h-16 flex items-center justify-between px-4 border-b border-slate-200 dark:border-slate-800 shrink-0">
            <div class="flex items-center gap-3 overflow-hidden" x-show="!sidebarCollapsed" x-transition:enter="transition ease-out duration-200" x-transition:enter-start="opacity-0 translate-x-[-10px]" x-transition:enter-end="opacity-100 translate-x-0">
                <div class="w-9 h-9 rounded-xl bg-emerald-500 flex items-center justify-center text-white shadow-lg shadow-emerald-500/20 font-bold shrink-0">
                    <i data-lucide="coffee" class="w-5 h-5"></i>
                </div>
                <div class="flex flex-col min-w-0">
                    <span class="text-xs font-semibold uppercase tracking-wider text-emerald-400 leading-none">Smart Cafe</span>
                    <span class="text-sm font-extrabold text-slate-900 dark:text-white truncate">Panel Kafe</span>
                </div>
            </div>
            <div x-cloak class="w-9 h-9 rounded-xl bg-emerald-500 flex items-center justify-center text-white shadow-lg shadow-emerald-500/20 font-bold shrink-0 mx-auto" x-show="sidebarCollapsed">
                <i data-lucide="coffee" class="w-5 h-5"></i>
            </div>
            <button 
                @click="toggleSidebar()" 
                class="text-slate-400 hover:text-slate-900 hover:bg-slate-100 dark:hover:text-white dark:hover:bg-slate-800 p-1.5 rounded-lg transition shrink-0 hidden md:block"
                title="Sembunyikan/Tampilkan Navigasi"
            >
                <i data-lucide="menu" class="w-5 h-5"></i>
            </button>
        </div>

        <!-- Sidebar Navigation Links -->
        <nav class="flex-1 overflow-y-auto py-4 px-3 space-y-1">
            @php $authUser = auth()->user(); @endphp
            @if (in_array($authUser?->role, [\App\Models\User::ROLE_ADMIN, \App\Models\User::ROLE_KASIR], true))
                <a href="{{ route('pos.index') }}" class="flex items-center gap-3 px-3 py-2.5 rounded-xl text-sm font-medium {{ request()->routeIs('pos.*') ? 'bg-emerald-500/10 text-emerald-600' : 'hover:bg-slate-100 dark:hover:bg-slate-800' }}"><i data-lucide="calculator" class="w-5 h-5"></i><span x-show="!sidebarCollapsed">Kasir / POS</span></a>
            @endif
            
            @if (in_array($authUser?->role, [\App\Models\User::ROLE_ADMIN, \App\Models\User::ROLE_DAPUR], true))
                <a 
                    href="{{ route('kitchen.index') }}" 
                    class="flex items-center gap-3 px-3 py-2.5 rounded-xl text-sm font-medium transition duration-200 {{ request()->routeIs('kitchen.index') ? 'bg-emerald-500/10 text-emerald-600 dark:text-emerald-400' : 'hover:bg-slate-100 hover:text-slate-900 dark:hover:bg-slate-800 dark:hover:text-white' }}"
                >
                    <i data-lucide="chef-hat" class="w-5 h-5 shrink-0"></i>
                    <span x-show="!sidebarCollapsed" class="truncate">Dashboard Dapur</span>
                </a>
            @endif

            <a 
                href="{{ route('menu.index') }}" 
                class="flex items-center gap-3 px-3 py-2.5 rounded-xl text-sm font-medium transition duration-200 {{ request()->routeIs('menu.index') ? 'bg-emerald-500/10 text-emerald-600 dark:text-emerald-400' : 'hover:bg-slate-100 hover:text-slate-900 dark:hover:bg-slate-800 dark:hover:text-white' }}"
            >
                <i data-lucide="grid" class="w-5 h-5 shrink-0"></i>
                <span x-show="!sidebarCollapsed" class="truncate">Menu Kafe</span>
            </a>

            <a 
                href="{{ route('orders.index') }}" 
                class="flex items-center gap-3 px-3 py-2.5 rounded-xl text-sm font-medium transition duration-200 {{ request()->routeIs('orders.index') || request()->routeIs('orders.show') ? 'bg-emerald-500/10 text-emerald-600 dark:text-emerald-400' : 'hover:bg-slate-100 hover:text-slate-900 dark:hover:bg-slate-800 dark:hover:text-white' }}"
            >
                <i data-lucide="receipt" class="w-5 h-5 shrink-0"></i>
                <span x-show="!sidebarCollapsed" class="truncate">Daftar Pesanan</span>
            </a>
            @if (in_array($authUser?->role, [\App\Models\User::ROLE_ADMIN, \App\Models\User::ROLE_KASIR, \App\Models\User::ROLE_DAPUR], true))
                <a href="{{ route('transactions.index') }}" class="flex items-center gap-3 px-3 py-2.5 rounded-xl text-sm font-medium transition {{ request()->routeIs('transactions.*') ? 'bg-emerald-500/10 text-emerald-600 dark:text-emerald-400' : 'hover:bg-slate-100 dark:hover:bg-slate-800' }}"><i data-lucide="receipt-text" class="w-5 h-5"></i><span x-show="!sidebarCollapsed">Transaksi POS</span></a>
            @endif

            @if ($authUser?->role === \App\Models\User::ROLE_ADMIN)
                <div class="pt-2">
                    <button 
                        @click="toggleAdminMenu()" 
                        class="w-full flex items-center justify-between px-3 py-2.5 rounded-xl text-sm font-medium hover:bg-slate-100 hover:text-slate-900 dark:hover:bg-slate-800 dark:hover:text-white transition duration-200"
                        :class="{ 'text-slate-900 bg-slate-100 dark:text-white dark:bg-slate-800/40': adminOpen }"
                    >
                        <div class="flex items-center gap-3">
                            <i data-lucide="shield" class="w-5 h-5 shrink-0"></i>
                            <span x-show="!sidebarCollapsed" class="truncate">Admin Area</span>
                        </div>
                        <i 
                            x-show="!sidebarCollapsed" 
                            data-lucide="chevron-down" 
                            class="w-4 h-4 transition-transform duration-200" 
                            :class="{ 'rotate-180': adminOpen }"
                        ></i>
                    </button>
                    <div 
                        x-show="adminOpen && !sidebarCollapsed" 
                        x-transition:enter="transition ease-out duration-100" 
                        x-transition:enter-start="opacity-0 scale-95" 
                        x-transition:enter-end="opacity-100 scale-100" 
                        class="mt-1 pl-4 space-y-1"
                    >
                        <a 
                            href="{{ route('admin.users.index') }}" 
                            class="flex items-center gap-3 px-3 py-2 rounded-lg text-xs font-medium transition duration-200 {{ request()->routeIs('admin.users.index') ? 'bg-emerald-500/10 text-emerald-600 dark:text-emerald-400' : 'hover:bg-slate-100 hover:text-slate-900 dark:hover:bg-slate-800 dark:hover:text-white' }}"
                        >
                            <i data-lucide="users" class="w-4 h-4"></i>
                            <span>Kelola User</span>
                        </a>
                        <a 
                            href="{{ route('admin.menus.index') }}" 
                            class="flex items-center gap-3 px-3 py-2 rounded-lg text-xs font-medium transition duration-200 {{ request()->routeIs('admin.menus.index') ? 'bg-emerald-500/10 text-emerald-600 dark:text-emerald-400' : 'hover:bg-slate-100 hover:text-slate-900 dark:hover:bg-slate-800 dark:hover:text-white' }}"
                        >
                            <i data-lucide="package" class="w-4 h-4"></i>
                            <span>Kelola Menu</span>
                        </a>
                        <a
                            href="{{ route('admin.table-qr.index') }}"
                            class="flex items-center gap-3 px-3 py-2 rounded-lg text-xs font-medium transition duration-200 {{ request()->routeIs('admin.table-qr.index') ? 'bg-emerald-500/10 text-emerald-600 dark:text-emerald-400' : 'hover:bg-slate-100 hover:text-slate-900 dark:hover:bg-slate-800 dark:hover:text-white' }}"
                        >
                            <i data-lucide="qr-code" class="w-4 h-4"></i>
                            <span>QR Meja</span>
                        </a>
                        <a 
                            href="{{ route('admin.finance.index') }}" 
                            class="flex items-center gap-3 px-3 py-2 rounded-lg text-xs font-medium transition duration-200 {{ request()->routeIs('admin.finance.index') ? 'bg-emerald-500/10 text-emerald-600 dark:text-emerald-400' : 'hover:bg-slate-100 hover:text-slate-900 dark:hover:bg-slate-800 dark:hover:text-white' }}"
                        >
                            <i data-lucide="trending-up" class="w-4 h-4"></i>
                            <span>Laporan Keuangan</span>
                        </a>
                        <a href="{{ route('admin.pos-shifts.index') }}" class="flex items-center gap-3 px-3 py-2 rounded-lg text-xs font-medium transition duration-200 {{ request()->routeIs('admin.pos-shifts.*') ? 'bg-emerald-500/10 text-emerald-600 dark:text-emerald-400' : 'hover:bg-slate-100 hover:text-slate-900 dark:hover:bg-slate-800 dark:hover:text-white' }}"><i data-lucide="clipboard-list" class="w-4 h-4"></i><span>Laporan Shift POS</span></a>
                    </div>
                </div>
            @endif
        </nav>

        <!-- Sidebar Footer / Logout -->
        <div class="p-4 border-t border-slate-200 dark:border-slate-800 shrink-0">
            @auth
                <div class="flex items-center justify-between" :class="{ 'flex-col gap-3 text-center': sidebarCollapsed }">
                    <a href="{{ route('profile.edit') }}" class="flex items-center gap-3 min-w-0 rounded-lg hover:bg-slate-100 dark:hover:bg-slate-800 transition" x-show="!sidebarCollapsed" title="Profil Saya">
                        @if ($authUser->profile_photo_path)
                            <img src="{{ asset('storage/'.$authUser->profile_photo_path) }}" alt="Foto {{ $authUser->name }}" class="w-8 h-8 rounded-lg object-cover shrink-0">
                        @else
                            <div class="w-8 h-8 rounded-lg bg-emerald-500/20 text-emerald-400 flex items-center justify-center font-bold text-sm shrink-0">
                                {{ strtoupper(substr($authUser->name, 0, 1)) }}
                            </div>
                        @endif
                        <div class="flex flex-col min-w-0 text-left">
                            <span class="text-xs font-semibold text-slate-900 dark:text-white truncate">{{ $authUser->name }}</span>
                            <span class="text-[10px] text-slate-400 truncate uppercase">{{ $authUser->role }}</span>
                        </div>
                    </a>
                    <form method="POST" action="{{ route('logout') }}" class="inline">
                        @csrf
                        <button type="submit" class="p-2 rounded-lg text-slate-400 hover:text-slate-900 hover:bg-slate-100 dark:hover:text-white dark:hover:bg-slate-800 transition" title="Keluar">
                            <i data-lucide="log-out" class="w-5 h-5"></i>
                        </button>
                    </form>
                </div>
            @else
                <a 
                    href="{{ route('login') }}" 
                    class="flex items-center justify-center gap-2 px-3 py-2 rounded-xl text-sm font-semibold bg-emerald-600 hover:bg-emerald-500 text-white transition duration-200 shadow-md shadow-emerald-600/15"
                >
                    <i data-lucide="log-in" class="w-5 h-5"></i>
                    <span x-show="!sidebarCollapsed">Masuk</span>
                </a>
            @endauth
        </div>
    </aside>

    <!-- Mobile Sidebar Backdrop -->
    <div 
        x-show="mobileSidebarOpen" 
        @click="mobileSidebarOpen = false" 
        x-transition:enter="transition-opacity ease-linear duration-300"
        x-transition:enter-start="opacity-0"
        x-transition:enter-end="opacity-100"
        x-transition:leave="transition-opacity ease-linear duration-300"
        x-transition:leave-start="opacity-100"
        x-transition:leave-end="opacity-0"
        class="fixed inset-0 z-50 bg-slate-950/40 backdrop-blur-sm md:hidden"
    ></div>

    <!-- Sidebar Drawer for Mobile -->
    <aside 
        x-show="mobileSidebarOpen"
        x-transition:enter="transition ease-in-out duration-300 transform"
        x-transition:enter-start="-translate-x-full"
        x-transition:enter-end="translate-x-0"
        x-transition:leave="transition ease-in-out duration-300 transform"
        x-transition:leave-start="translate-x-0"
        x-transition:leave-end="-translate-x-full"
        class="fixed inset-y-0 left-0 z-50 w-64 bg-white dark:bg-slate-900 text-slate-600 dark:text-slate-300 flex flex-col md:hidden shadow-xl"
        aria-label="Mobile Sidebar"
    >
        <div class="h-16 flex items-center justify-between px-4 border-b border-slate-200 dark:border-slate-800 shrink-0">
            <div class="flex items-center gap-3">
                <div class="w-9 h-9 rounded-xl bg-emerald-500 flex items-center justify-center text-white font-bold">
                    <i data-lucide="coffee" class="w-5 h-5"></i>
                </div>
                <div class="flex flex-col">
                    <span class="text-xs font-semibold uppercase tracking-wider text-emerald-400 leading-none">Smart Cafe</span>
                    <span class="text-sm font-extrabold text-slate-900 dark:text-white">Panel Kafe</span>
                </div>
            </div>
            <button @click="mobileSidebarOpen = false" class="text-slate-400 hover:text-slate-900 dark:hover:text-white p-1 rounded-lg">
                <i data-lucide="x" class="w-6 h-6"></i>
            </button>
        </div>

        <nav class="flex-1 overflow-y-auto py-4 px-3 space-y-1">
            @if (in_array($authUser?->role, [\App\Models\User::ROLE_ADMIN, \App\Models\User::ROLE_DAPUR], true))
                <a 
                    href="{{ route('kitchen.index') }}" 
                    class="flex items-center gap-3 px-3 py-2.5 rounded-xl text-sm font-medium transition duration-200 {{ request()->routeIs('kitchen.index') ? 'bg-emerald-500/10 text-emerald-600 dark:text-emerald-400' : 'hover:bg-slate-100 hover:text-slate-900 dark:hover:bg-slate-800 dark:hover:text-white' }}"
                >
                    <i data-lucide="chef-hat" class="w-5 h-5 shrink-0"></i>
                    <span>Dashboard Dapur</span>
                </a>
            @endif

            <a 
                href="{{ route('menu.index') }}" 
                class="flex items-center gap-3 px-3 py-2.5 rounded-xl text-sm font-medium transition duration-200 {{ request()->routeIs('menu.index') ? 'bg-emerald-500/10 text-emerald-600 dark:text-emerald-400' : 'hover:bg-slate-100 hover:text-slate-900 dark:hover:bg-slate-800 dark:hover:text-white' }}"
            >
                <i data-lucide="grid" class="w-5 h-5 shrink-0"></i>
                <span>Menu Kafe</span>
            </a>

            <a 
                href="{{ route('orders.index') }}" 
                class="flex items-center gap-3 px-3 py-2.5 rounded-xl text-sm font-medium transition duration-200 {{ request()->routeIs('orders.index') || request()->routeIs('orders.show') ? 'bg-emerald-500/10 text-emerald-600 dark:text-emerald-400' : 'hover:bg-slate-100 hover:text-slate-900 dark:hover:bg-slate-800 dark:hover:text-white' }}"
            >
                <i data-lucide="receipt" class="w-5 h-5 shrink-0"></i>
                <span>Daftar Pesanan</span>
            </a>

            @if ($authUser?->role === \App\Models\User::ROLE_ADMIN)
                <div class="pt-2" x-data="{ open: true }">
                    <button 
                        @click="open = !open" 
                        class="w-full flex items-center justify-between px-3 py-2.5 rounded-xl text-sm font-medium hover:bg-slate-100 hover:text-slate-900 dark:hover:bg-slate-800 dark:hover:text-white transition duration-200"
                        :class="{ 'text-slate-900 bg-slate-100 dark:text-white dark:bg-slate-800/40': open }"
                    >
                        <div class="flex items-center gap-3">
                            <i data-lucide="shield" class="w-5 h-5 shrink-0"></i>
                            <span>Admin Area</span>
                        </div>
                        <i data-lucide="chevron-down" class="w-4 h-4 transition-transform duration-200" :class="{ 'rotate-180': open }"></i>
                    </button>
                    <div x-show="open" class="mt-1 pl-4 space-y-1">
                        <a 
                            href="{{ route('admin.users.index') }}" 
                            class="flex items-center gap-3 px-3 py-2 rounded-lg text-xs font-medium transition duration-200 {{ request()->routeIs('admin.users.index') ? 'bg-emerald-500/10 text-emerald-600 dark:text-emerald-400' : 'hover:bg-slate-100 hover:text-slate-900 dark:hover:bg-slate-800 dark:hover:text-white' }}"
                        >
                            <i data-lucide="users" class="w-4 h-4"></i>
                            <span>Kelola User</span>
                        </a>
                        <a 
                            href="{{ route('admin.menus.index') }}" 
                            class="flex items-center gap-3 px-3 py-2 rounded-lg text-xs font-medium transition duration-200 {{ request()->routeIs('admin.menus.index') ? 'bg-emerald-500/10 text-emerald-600 dark:text-emerald-400' : 'hover:bg-slate-100 hover:text-slate-900 dark:hover:bg-slate-800 dark:hover:text-white' }}"
                        >
                            <i data-lucide="package" class="w-4 h-4"></i>
                            <span>Kelola Menu</span>
                        </a>
                        <a
                            href="{{ route('admin.table-qr.index') }}"
                            class="flex items-center gap-3 px-3 py-2 rounded-lg text-xs font-medium transition duration-200 {{ request()->routeIs('admin.table-qr.index') ? 'bg-emerald-500/10 text-emerald-600 dark:text-emerald-400' : 'hover:bg-slate-100 hover:text-slate-900 dark:hover:bg-slate-800 dark:hover:text-white' }}"
                        >
                            <i data-lucide="qr-code" class="w-4 h-4"></i>
                            <span>QR Meja</span>
                        </a>
                        <a 
                            href="{{ route('admin.finance.index') }}" 
                            class="flex items-center gap-3 px-3 py-2 rounded-lg text-xs font-medium transition duration-200 {{ request()->routeIs('admin.finance.index') ? 'bg-emerald-500/10 text-emerald-600 dark:text-emerald-400' : 'hover:bg-slate-100 hover:text-slate-900 dark:hover:bg-slate-800 dark:hover:text-white' }}"
                        >
                            <i data-lucide="trending-up" class="w-4 h-4"></i>
                            <span>Laporan Keuangan</span>
                        </a>
                        <a href="{{ route('admin.pos-shifts.index') }}" class="flex items-center gap-3 px-3 py-2 rounded-lg text-xs font-medium transition duration-200 {{ request()->routeIs('admin.pos-shifts.*') ? 'bg-emerald-500/10 text-emerald-600 dark:text-emerald-400' : 'hover:bg-slate-100 hover:text-slate-900 dark:hover:bg-slate-800 dark:hover:text-white' }}"><i data-lucide="clipboard-list" class="w-4 h-4"></i><span>Laporan Shift POS</span></a>
                    </div>
                </div>
            @endif
        </nav>

        <div class="p-4 border-t border-slate-200 dark:border-slate-800 shrink-0">
            @auth
                <div class="flex items-center justify-between">
                    <a href="{{ route('profile.edit') }}" class="flex items-center gap-3 min-w-0 rounded-lg hover:bg-slate-100 dark:hover:bg-slate-800 transition" title="Profil Saya">
                        @if ($authUser->profile_photo_path)
                            <img src="{{ asset('storage/'.$authUser->profile_photo_path) }}" alt="Foto {{ $authUser->name }}" class="w-8 h-8 rounded-lg object-cover shrink-0">
                        @else
                            <div class="w-8 h-8 rounded-lg bg-emerald-500/20 text-emerald-400 flex items-center justify-center font-bold text-sm shrink-0">
                                {{ strtoupper(substr($authUser->name, 0, 1)) }}
                            </div>
                        @endif
                        <div class="flex flex-col min-w-0">
                            <span class="text-xs font-semibold text-slate-900 dark:text-white truncate">{{ $authUser->name }}</span>
                            <span class="text-[10px] text-slate-400 truncate uppercase">{{ $authUser->role }}</span>
                        </div>
                    </a>
                    <form method="POST" action="{{ route('logout') }}" class="inline">
                        @csrf
                        <button type="submit" class="p-2 rounded-lg text-slate-400 hover:text-slate-900 hover:bg-slate-100 dark:hover:text-white dark:hover:bg-slate-800 transition" title="Keluar">
                            <i data-lucide="log-out" class="w-5 h-5"></i>
                        </button>
                    </form>
                </div>
            @else
                <a 
                    href="{{ route('login') }}" 
                    class="w-full flex items-center justify-center gap-2 px-3 py-2 rounded-xl text-sm font-semibold bg-emerald-600 hover:bg-emerald-500 text-white transition duration-200 shadow-md shadow-emerald-600/15"
                >
                    <i data-lucide="log-in" class="w-5 h-5"></i>
                    <span>Masuk</span>
                </a>
            @endauth
        </div>
    </aside>

    <!-- Topbar Header -->
    <header class="h-16 border-b border-slate-200 dark:border-slate-800 bg-white/80 dark:bg-slate-900/80 backdrop-blur-md sticky top-0 z-30 px-4 flex items-center justify-between">
        <div class="flex items-center gap-3">
            <button @click="mobileSidebarOpen = true" class="text-slate-500 dark:text-slate-400 hover:text-slate-800 dark:hover:text-white p-1 rounded-lg md:hidden">
                <i data-lucide="menu" class="w-6 h-6"></i>
            </button>
            <h1 class="text-lg font-bold text-slate-800 dark:text-white">@yield('page_title', 'Smart Cafe')</h1>
        </div>

        <div class="flex items-center gap-3">
            <button
                type="button"
                @click="toggleTheme()"
                class="w-9 h-9 rounded-xl border border-slate-200 dark:border-slate-700 text-slate-500 dark:text-amber-300 hover:bg-slate-100 dark:hover:bg-slate-800 transition flex items-center justify-center"
                :title="darkMode ? 'Gunakan mode terang' : 'Gunakan mode gelap'"
                aria-label="Ganti mode gelap atau terang"
            >
                <i x-show="!darkMode" data-lucide="moon" class="w-4 h-4"></i>
                <i x-cloak x-show="darkMode" data-lucide="sun" class="w-4 h-4"></i>
            </button>
            <!-- Account / User Dropdown -->
            @auth
                <div x-data="{ userMenuOpen: false }" class="relative">
                    <button 
                        @click="userMenuOpen = !userMenuOpen" 
                        class="flex items-center gap-2 hover:bg-slate-100 dark:hover:bg-slate-800 p-1.5 rounded-xl transition"
                    >
                        @if ($authUser->profile_photo_path)
                            <img src="{{ asset('storage/'.$authUser->profile_photo_path) }}" alt="Foto {{ $authUser->name }}" class="w-8 h-8 rounded-lg object-cover shadow shadow-emerald-500/20">
                        @else
                            <div class="w-8 h-8 rounded-lg bg-emerald-500 text-white flex items-center justify-center font-bold text-sm shadow shadow-emerald-500/20">
                                {{ strtoupper(substr($authUser->name, 0, 1)) }}
                            </div>
                        @endif
                        <span class="hidden sm:inline text-sm font-medium text-slate-700 dark:text-slate-300">{{ $authUser->name }}</span>
                    </button>
                    
                    <div
                        x-cloak
                        x-show="userMenuOpen" 
                        @click.away="userMenuOpen = false"
                        x-transition:enter="transition ease-out duration-100" 
                        x-transition:enter-start="opacity-0 scale-95" 
                        x-transition:enter-end="opacity-100 scale-100"
                        class="absolute right-0 mt-2 w-48 bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-xl shadow-lg z-50 py-1"
                    >
                        <div class="px-4 py-2 border-b border-slate-100 dark:border-slate-800 text-left">
                            <p class="text-xs font-semibold text-slate-700 dark:text-slate-300">{{ $authUser->name }}</p>
                            <p class="text-[10px] text-slate-500 truncate mt-0.5">{{ $authUser->email }}</p>
                        </div>
                        <a href="{{ route('profile.edit') }}" class="w-full px-4 py-2 text-sm text-slate-700 dark:text-slate-300 hover:bg-slate-50 dark:hover:bg-slate-800 transition flex items-center gap-2">
                            <i data-lucide="user-round" class="w-4 h-4"></i>
                            <span>Profil Saya</span>
                        </a>
                        <form method="POST" action="{{ route('logout') }}" class="w-full">
                            @csrf
                            <button type="submit" class="w-full text-left px-4 py-2 text-sm text-rose-600 hover:bg-rose-50 dark:hover:bg-rose-950/30 transition flex items-center gap-2">
                                <i data-lucide="log-out" class="w-4 h-4"></i>
                                <span>Keluar</span>
                            </button>
                        </form>
                    </div>
                </div>
            @else
                <a 
                    href="{{ route('login') }}" 
                    class="flex items-center gap-2 px-4 py-1.5 rounded-lg text-sm font-semibold border border-slate-200 dark:border-slate-800 hover:bg-slate-100 dark:hover:bg-slate-800 transition"
                >
                    <i data-lucide="log-in" class="w-4 h-4"></i>
                    <span>Masuk</span>
                </a>
            @endauth
        </div>
    </header>

    <!-- Main Content Area -->
    <main class="p-4 sm:p-6 lg:p-8">
        @yield('content')
    </main>

    <!-- Lucide Icons script -->
    <script src="https://unpkg.com/lucide@latest"></script>
    <script>
        document.addEventListener('DOMContentLoaded', () => {
            lucide.createIcons();
        });
        // Hook into custom page loads if needed
        window.addEventListener('content-loaded', () => {
            lucide.createIcons();
        });
    </script>
    @yield('scripts')
</body>
</html>
