<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="robots" content="noindex, nofollow">
    <title>@yield('title', 'Admin — DGTL21K')</title>
    <link rel="icon" type="image/png" href="{{ asset('logo.png') }}">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="bg-slate-50 font-sans text-slate-800 antialiased">
    <div class="flex h-screen overflow-hidden bg-slate-50">
        <div id="sidebar-backdrop" class="fixed inset-0 z-30 hidden bg-slate-900/50 lg:hidden"></div>

        <aside id="sidebar"
            class="fixed inset-y-0 left-0 z-40 flex w-64 shrink-0 -translate-x-full flex-col border-r border-slate-800 bg-slate-900 transition-transform duration-200 lg:static lg:translate-x-0">
            <div class="flex h-16 shrink-0 items-center gap-2 border-b border-slate-800 px-6">
                <a href="{{ route('home') }}" class="flex items-center gap-2">
                    <img src="{{ asset('logo.png') }}" alt="Logo DGTL21K" class="h-8 w-auto object-contain">
                    <span class="text-xl font-extrabold tracking-tight text-[#06538b]">DGTL21K</span>
                </a>
            </div>

            <nav class="flex-1 space-y-1 overflow-y-auto p-4">
                <a href="{{ route('admin.dashboard') }}" class="flex items-center gap-3 rounded-lg px-3 py-2 text-sm font-medium {{ request()->routeIs('admin.dashboard') ? 'bg-[#06538b] text-white font-semibold shadow-sm' : 'text-slate-400 hover:text-white hover:bg-slate-800/60 transition-colors' }}">
                    <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M4 13h6V5H4v8zm0 6h6v-4H4v4zm10 0h6v-8h-6v8zm0-14v4h6V5h-6z"/></svg>
                    Dashboard
                </a>
                <a href="{{ route('admin.orders.index') }}" class="flex items-center gap-3 rounded-lg px-3 py-2 text-sm font-medium {{ request()->routeIs('admin.orders.*') ? 'bg-[#06538b] text-white font-semibold shadow-sm' : 'text-slate-400 hover:text-white hover:bg-slate-800/60 transition-colors' }}">
                    <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M3 5h18l-2 14H5L3 5zm5 0l2 4h4l2-4M9 9v6m3-6v6m3-6v6"/></svg>
                    Pesanan Masuk
                </a>
                <a href="{{ route('admin.products.index') }}" class="flex items-center gap-3 rounded-lg px-3 py-2 text-sm font-medium {{ request()->routeIs('admin.products.*') ? 'bg-[#06538b] text-white font-semibold shadow-sm' : 'text-slate-400 hover:text-white hover:bg-slate-800/60 transition-colors' }}">
                    <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M20 7l-8-4-8 4m16 0l-8 4m8-4v10l-8 4m0-10L4 7m8 4v10M4 7v10l8 4"/></svg>
                    Katalog Produk
                </a>
                <a href="{{ route('admin.categories.index') }}" class="flex items-center gap-3 rounded-lg px-3 py-2 text-sm font-medium {{ request()->routeIs('admin.categories.*') ? 'bg-[#06538b] text-white font-semibold shadow-sm' : 'text-slate-400 hover:text-white hover:bg-slate-800/60 transition-colors' }}">
                    <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M9.568 3H5.25A2.25 2.25 0 003 5.25v4.318c0 .597.237 1.17.659 1.591l9.581 9.581c.699.699 1.78.872 2.607.33a18.095 18.095 0 005.223-5.223c.542-.827.369-1.908-.33-2.607L11.16 3.66A2.25 2.25 0 009.567 3z"/><path stroke-linecap="round" stroke-linejoin="round" d="M6 6h.008v.008H6V6z"/></svg>
                    Kategori
                </a>
                <a href="{{ route('admin.discounts.index') }}" class="flex items-center gap-3 rounded-lg px-3 py-2 text-sm font-medium {{ request()->routeIs('admin.discounts.*') ? 'bg-[#06538b] text-white font-semibold shadow-sm' : 'text-slate-400 hover:text-white hover:bg-slate-800/60 transition-colors' }}">
                    <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2m-6 0a2 2 0 002 2h2a2 2 0 002-2m-6 0V3h6v2M7 12h10M7 16h6"/></svg>
                    Diskon / Promo
                </a>
                <a href="{{ route('admin.settings.margin') }}" class="flex items-center gap-3 rounded-lg px-3 py-2 text-sm font-medium {{ request()->routeIs('admin.settings.*') ? 'bg-[#06538b] text-white font-semibold shadow-sm' : 'text-slate-400 hover:text-white hover:bg-slate-800/60 transition-colors' }}">
                    <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M12 8c-1.657 0-3 .895-3 2s1.343 2 3 2 3 .895 3 2-1.343 2-3 2m0-8c1.11 0 2.08.402 2.599 1M12 8V7m0 1v8m0 0v1m0-1c-1.11 0-2.08-.402-2.599-1M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                    Pengaturan Margin
                </a>
                <a href="{{ route('admin.admins.create') }}" class="flex items-center gap-3 rounded-lg px-3 py-2 text-sm font-medium {{ request()->routeIs('admin.admins.*') ? 'bg-[#06538b] text-white font-semibold shadow-sm' : 'text-slate-400 hover:text-white hover:bg-slate-800/60 transition-colors' }}">
                    <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M18 7.5v3m0 0v3m0-3h3m-3 0h-3m-2.25-4.125a3.375 3.375 0 11-6.75 0 3.375 3.375 0 016.75 0zM3 19.235v-.11a6.375 6.375 0 0112.75 0v.109A12.318 12.318 0 019.374 21c-2.331 0-4.512-.645-6.374-1.766z"/></svg>
                    Manajemen Admin
                </a>
                <a href="{{ route('admin.users.index') }}" class="flex items-center gap-3 rounded-lg px-3 py-2 text-sm font-medium {{ request()->routeIs('admin.users.*') ? 'bg-[#06538b] text-white font-semibold shadow-sm' : 'text-slate-400 hover:text-white hover:bg-slate-800/60 transition-colors' }}">
                    <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M15 19.128a9.38 9.38 0 002.625.372 9.337 9.337 0 004.121-.952 4.125 4.125 0 00-7.533-2.493M15 19.128v-.003c0-1.113-.285-2.16-.786-3.07M15 19.128v.106A12.318 12.318 0 018.624 21c-2.331 0-4.512-.645-6.374-1.766l-.364-.177c-1.186-.577-1.858-1.766-1.858-3.06 0-1.842.96-3.457 2.407-4.373.522-.337 1.1-.585 1.72-.74m4.945 5.235a9.38 9.38 0 01-2.625.372 9.337 9.337 0 01-4.121-.952 4.125 4.125 0 017.533-2.493m-2.912-2.743A4.5 4.5 0 1112 6.654a4.5 4.5 0 013.088 6.474z"/></svg>
                    Pengguna
                </a>
            </nav>
        </aside>

        <div class="flex min-w-0 flex-1 flex-col overflow-hidden">
            <header class="flex h-16 shrink-0 items-center justify-between gap-4 border-b border-slate-800 bg-slate-900 px-4 sm:px-6">
                <div class="flex items-center gap-3">
                    <button id="sidebar-toggle" type="button" aria-label="Buka menu navigasi" aria-controls="sidebar"
                        class="inline-flex h-10 w-10 items-center justify-center rounded-lg text-slate-400 hover:bg-slate-800/60 lg:hidden">
                        <svg class="h-6 w-6" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M4 6h16M4 12h16M4 18h16"/></svg>
                    </button>
                    <span class="text-sm font-semibold text-slate-300">Panel Admin</span>
                </div>

                <div class="flex items-center gap-2">
                    @php
                        $notifUnread = auth()->user()->unreadNotifications()->count();
                        $recentNotifications = auth()->user()->notifications()->take(5)->get();
                    @endphp
                    <div id="notif-wrapper" class="relative">
                        <button id="notif-button" type="button" aria-haspopup="true" aria-expanded="false"
                            aria-label="Notifikasi"
                            class="relative inline-flex h-10 w-10 items-center justify-center rounded-lg text-slate-400 transition hover:bg-slate-800/60 hover:text-white">
                            <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M14.857 17.082a23.848 23.848 0 005.454-1.31A8.967 8.967 0 0118 9.75v-.7V9A6 6 0 006 9v.75a8.967 8.967 0 01-2.312 6.022c1.733.64 3.56 1.085 5.455 1.31m5.714 0a24.255 24.255 0 01-5.714 0m5.714 0a3 3 0 11-5.714 0"/></svg>
                            <span id="notif-badge"
                                class="absolute -top-1 -right-1 flex h-5 min-w-5 items-center justify-center rounded-full bg-red-500 px-1 text-[10px] font-bold text-white {{ $notifUnread > 0 ? '' : 'hidden' }}">
                                {{ min($notifUnread, 99) }}
                            </span>
                        </button>

                        <div id="notif-menu"
                            class="absolute right-0 z-50 mt-2 hidden w-80 origin-top-right overflow-hidden rounded-xl border border-slate-200 bg-white shadow-lg">
                            <div class="flex items-center justify-between px-4 py-2.5">
                                <p class="text-sm font-semibold text-slate-900">Notifikasi</p>
                                <a href="{{ route('notifications.index') }}" class="text-xs font-semibold text-[#06538b] hover:text-[#1a738c]">Lihat semua</a>
                            </div>
                            <div class="max-h-72 overflow-y-auto border-t border-slate-100">
                                @forelse ($recentNotifications as $notification)
                                    <form method="POST" action="{{ route('notifications.markAsRead', $notification->id) }}">
                                        @csrf
                                        <button type="submit"
                                            class="flex w-full items-start gap-3 px-4 py-3 text-left transition hover:bg-slate-50">
                                            <span class="mt-1.5 h-2 w-2 shrink-0 rounded-full {{ is_null($notification->read_at) ? 'bg-[#1a738c]' : 'bg-transparent' }}"></span>
                                            <span class="min-w-0">
                                                <span class="block truncate text-sm {{ is_null($notification->read_at) ? 'font-semibold text-slate-900' : 'text-slate-600' }}">{{ $notification->data['message'] ?? 'Notifikasi.' }}</span>
                                                <span class="block text-xs text-slate-400">{{ $notification->created_at->diffForHumans() }}</span>
                                            </span>
                                        </button>
                                    </form>
                                @empty
                                    <p class="px-4 py-6 text-center text-sm text-slate-500">Belum ada notifikasi.</p>
                                @endforelse
                            </div>
                        </div>
                    </div>

                    <div id="user-menu-wrapper" class="relative">
                    <button id="user-menu-button" type="button" aria-haspopup="true" aria-expanded="false"
                        class="flex items-center gap-3 rounded-lg py-1.5 pl-1.5 pr-2 hover:bg-slate-800/60">
                        <span class="inline-flex h-9 w-9 items-center justify-center rounded-full bg-[#06538b] text-sm font-bold text-white">
                            {{ strtoupper(mb_substr(auth()->user()->name, 0, 1)) }}
                        </span>
                        <span class="hidden text-sm font-semibold text-slate-200 sm:block">{{ auth()->user()->name }}</span>
                        <svg class="h-4 w-4 text-slate-400" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M19.5 8.25l-7.5 7.5-7.5-7.5"/></svg>
                    </button>

                    <div id="user-menu" role="menu" aria-labelledby="user-menu-button"
                        class="absolute right-0 z-50 mt-2 hidden w-60 origin-top-right rounded-xl border border-slate-200 bg-white py-2 shadow-lg">
                        <div class="border-b border-slate-100 px-4 pb-2">
                            <p class="truncate text-sm font-semibold text-slate-900">{{ auth()->user()->name }}</p>
                            <p class="truncate text-xs text-slate-500">{{ auth()->user()->email }}</p>
                        </div>

                        <a href="{{ route('admin.profile.edit') }}" role="menuitem"
                            class="mt-2 flex items-center gap-3 px-4 py-2 text-sm font-medium text-slate-700 hover:bg-[#06538b]/10 hover:text-[#1a738c]">
                            <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M17.982 18.725A7.488 7.488 0 0012 15.75a7.488 7.488 0 00-5.982 2.975m11.963 0a9 9 0 10-11.963 0m11.963 0A8.966 8.966 0 0112 21a8.966 8.966 0 01-5.982-2.275M15 9.75a3 3 0 11-6 0 3 3 0 016 0z"/></svg>
                            Edit Profil
                        </a>
                        <a href="{{ route('admin.profile.edit') }}#password" role="menuitem"
                            class="flex items-center gap-3 px-4 py-2 text-sm font-medium text-slate-700 hover:bg-[#06538b]/10 hover:text-[#1a738c]">
                            <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M15.75 5.25a3 3 0 013 3m3 0a6 6 0 01-7.029 5.912c-.563-.097-1.159.026-1.563.43L10.5 17.25H8.25v2.25H6v2.25H2.25v-2.818c0-.597.237-1.17.659-1.591l6.499-6.499c.404-.404.527-1 .43-1.563A6 6 0 1121.75 8.25z"/></svg>
                            Ubah Password
                        </a>

                        <div class="mt-2 border-t border-slate-100 pt-2">
                            <form method="POST" action="{{ route('logout') }}">
                                @csrf
                                <button type="submit" role="menuitem"
                                    class="flex w-full items-center gap-3 px-4 py-2 text-sm font-medium text-red-600 hover:bg-red-50">
                                    <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M15.75 9V5.25A2.25 2.25 0 0013.5 3h-6a2.25 2.25 0 00-2.25 2.25v13.5A2.25 2.25 0 007.5 21h6a2.25 2.25 0 002.25-2.25V15m3 0l3-3m0 0l-3-3m3 3H9"/></svg>
                                    Logout
                                </button>
                            </form>
                        </div>
                    </div>
                    </div>
                </div>
            </header>

            <main class="flex-1 overflow-y-auto p-4 sm:p-6">
                @if (session('status'))
                    <div class="mb-6 rounded-lg border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-800">
                        {{ session('status') }}
                    </div>
                @endif
                @yield('content')
            </main>
        </div>
    </div>

    @stack('scripts')

    <script>
        const sidebar = document.getElementById('sidebar');
        const sidebarBackdrop = document.getElementById('sidebar-backdrop');
        const sidebarToggle = document.getElementById('sidebar-toggle');

        const openSidebar = () => {
            sidebar.classList.remove('-translate-x-full');
            sidebar.classList.add('translate-x-0');
            sidebarBackdrop.classList.remove('hidden');
        };

        const closeSidebar = () => {
            sidebar.classList.add('-translate-x-full');
            sidebar.classList.remove('translate-x-0');
            sidebarBackdrop.classList.add('hidden');
        };

        sidebarToggle.addEventListener('click', () => {
            sidebar.classList.contains('translate-x-0') ? closeSidebar() : openSidebar();
        });

        sidebarBackdrop.addEventListener('click', closeSidebar);

        // Dropdown menu admin di navbar kanan atas.
        const userMenuWrapper = document.getElementById('user-menu-wrapper');
        const userMenuButton = document.getElementById('user-menu-button');
        const userMenu = document.getElementById('user-menu');

        const closeUserMenu = () => {
            userMenu.classList.add('hidden');
            userMenuButton.setAttribute('aria-expanded', 'false');
        };

        userMenuButton.addEventListener('click', () => {
            const isOpen = !userMenu.classList.contains('hidden');
            userMenu.classList.toggle('hidden');
            userMenuButton.setAttribute('aria-expanded', String(!isOpen));
        });

        document.addEventListener('click', (e) => {
            if (!userMenuWrapper.contains(e.target)) {
                closeUserMenu();
            }
        });

        document.addEventListener('keydown', (e) => {
            if (e.key === 'Escape') {
                closeUserMenu();
            }
        });

        // Dropdown notifikasi admin (klik-luar & Escape).
        const notifWrapper = document.getElementById('notif-wrapper');
        if (notifWrapper) {
            const notifButton = document.getElementById('notif-button');
            const notifMenu = document.getElementById('notif-menu');

            const closeNotifMenu = () => {
                notifMenu.classList.add('hidden');
                notifButton.setAttribute('aria-expanded', 'false');
            };

            notifButton.addEventListener('click', () => {
                const isOpen = !notifMenu.classList.contains('hidden');
                notifMenu.classList.toggle('hidden');
                notifButton.setAttribute('aria-expanded', String(!isOpen));
            });

            document.addEventListener('click', (e) => {
                if (!notifWrapper.contains(e.target)) closeNotifMenu();
            });

            document.addEventListener('keydown', (e) => {
                if (e.key === 'Escape') closeNotifMenu();
            });
        }

        sidebar.querySelectorAll('a').forEach(link => {
            link.addEventListener('click', () => {
                if (window.innerWidth < 1024) {
                    closeSidebar();
                }
            });
        });
    </script>
</body>
</html>