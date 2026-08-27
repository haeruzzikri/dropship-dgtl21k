<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="description" content="@yield('meta_description', 'DGTL21K — Toko online kebutuhan digital & fisik: checkout cepat, pembayaran aman via Midtrans, dan pengiriman ke seluruh Indonesia.')">
    <title>@yield('title', config('app.name', 'DGTL21K'))</title>
    <link rel="icon" type="image/png" href="{{ asset('logo.png') }}">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-screen bg-slate-50 font-sans text-slate-800 antialiased flex flex-col">
    <header class="sticky top-0 z-50 w-full bg-[#042a4d] border-b border-white/10">
        <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8 flex items-center justify-between h-16">
            <a href="{{ route('home') }}" class="flex items-center gap-2">
                <img src="{{ asset('logo.png') }}" alt="Logo DGTL21K" class="h-10 w-auto object-contain">
            </a>
            <nav class="hidden md:flex items-center gap-5">
                <a href="{{ route('catalog.index') }}" class="inline-flex items-center gap-1.5 text-sm font-medium text-slate-300 hover:text-white transition-colors">
                    <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M13.5 21v-7.5a.75.75 0 01.75-.75h3a.75.75 0 01.75.75V21m-4.5 0H2.36m11.14 0H18m0 0h3.64m-1.39 0V9.349M3.75 21V9.349m0 0V3.75c0-.621.504-1.125 1.125-1.125h2.25c.621 0 1.125.504 1.125 1.125v5.099M3.75 9.349h16.5"/></svg>
                    Katalog
                </a>
                <a href="{{ route('cart.index') }}" class="relative inline-flex items-center gap-1.5 text-sm font-medium text-slate-300 hover:text-white transition-colors">
                    <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M2.25 3h1.386c.51 0 .955.343 1.087.835l.383 1.437M7.5 14.25a3 3 0 00-3 3h15.75m-12.75-3h11.218c1.121-2.3 2.1-4.684 2.924-7.138a60.114 60.114 0 00-16.536-1.84M7.5 14.25L5.106 5.272M6 20.25a.75.75 0 11-1.5 0 .75.75 0 011.5 0zm12.75 0a.75.75 0 11-1.5 0 .75.75 0 011.5 0z"/></svg>
                    Keranjang
                    @php $cartCount = app(\App\Services\CartService::class)->count(); @endphp
                    <span id="cart-badge"
                        class="absolute -top-2 -right-3 flex h-5 w-5 items-center justify-center rounded-full bg-[#06538b] text-[10px] font-bold text-white {{ $cartCount > 0 ? '' : 'hidden' }}">
                        {{ $cartCount }}
                    </span>
                </a>

                @auth
                    @php
                        $notifUnread = auth()->user()->unreadNotifications()->count();
                        $recentNotifications = auth()->user()->notifications()->take(5)->get();
                    @endphp
                    <div id="notif-wrapper" class="relative">
                        <button id="notif-button" type="button" aria-haspopup="true" aria-expanded="false"
                            aria-label="Notifikasi"
                            class="relative inline-flex items-center gap-1.5 text-sm font-medium text-slate-300 hover:text-white transition-colors">
                            <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M14.857 17.082a23.848 23.848 0 005.454-1.31A8.967 8.967 0 0118 9.75v-.7V9A6 6 0 006 9v.75a8.967 8.967 0 01-2.312 6.022c1.733.64 3.56 1.085 5.455 1.31m5.714 0a24.255 24.255 0 01-5.714 0m5.714 0a3 3 0 11-5.714 0"/></svg>
                            <span id="notif-badge"
                                class="absolute -top-2 -right-3 flex h-5 w-5 items-center justify-center rounded-full bg-red-500 text-[10px] font-bold text-white {{ $notifUnread > 0 ? '' : 'hidden' }}">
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

                    @if (auth()->user()->isAdmin())
                        <a href="{{ route('admin.dashboard') }}" class="text-sm font-medium text-slate-300 hover:text-white transition-colors">Admin</a>
                    @endif

                    <div id="user-menu-wrapper" class="relative">
                        <button id="user-menu-button" type="button" aria-haspopup="true" aria-expanded="false"
                            class="flex items-center gap-2 rounded-full py-1 pl-1 pr-2 transition hover:bg-[#073663]">
                            <span class="inline-flex h-8 w-8 items-center justify-center rounded-full bg-[#06538b]/10 text-sm font-semibold text-[#1a738c] uppercase">
                                {{ strtoupper(mb_substr(auth()->user()->name, 0, 1)) }}
                            </span>
                            <span class="hidden text-sm font-semibold text-slate-200 sm:block">{{ auth()->user()->name }}</span>
                            <svg class="h-4 w-4 text-slate-400" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M19.5 8.25l-7.5 7.5-7.5-7.5"/></svg>
                        </button>

                        <div id="user-menu" role="menu" aria-labelledby="user-menu-button"
                            class="absolute right-0 z-50 mt-2 hidden w-56 origin-top-right rounded-xl border border-slate-200 bg-white py-2 shadow-lg">
                            <div class="border-b border-slate-100 px-4 pb-2">
                                <p class="truncate text-sm font-semibold text-slate-900">{{ auth()->user()->name }}</p>
                                <p class="truncate text-xs text-slate-500">{{ auth()->user()->email }}</p>
                            </div>

                            <a href="{{ route('customer.orders.index') }}" role="menuitem"
                                class="mt-2 flex items-center gap-3 px-4 py-2 text-sm font-medium text-slate-700 transition hover:bg-[#06538b]/10 hover:text-[#1a738c]">
                                <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M15.75 10.5V6a3.75 3.75 0 10-7.5 0v4.5m11.356-1.993l1.263 12c.07.665-.45 1.243-1.119 1.243H4.25a1.125 1.125 0 01-1.12-1.243l1.264-12A1.125 1.125 0 015.513 7.5h12.974c.576 0 1.059.435 1.119 1.007z"/></svg>
                                Pesanan Saya
                            </a>
                            <a href="{{ route('profile.index') }}" role="menuitem"
                                class="flex items-center gap-3 px-4 py-2 text-sm font-medium text-slate-700 transition hover:bg-[#06538b]/10 hover:text-[#1a738c]">
                                <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M17.982 18.725A7.488 7.488 0 0012 15.75a7.488 7.488 0 00-5.982 2.975m11.963 0a9 9 0 10-11.963 0m11.963 0A8.966 8.966 0 0112 21a8.966 8.966 0 01-5.982-2.275M15 9.75a3 3 0 11-6 0 3 3 0 016 0z"/></svg>
                                Edit Profil
                            </a>

                            <div class="mt-2 border-t border-slate-100 pt-2">
                                <form method="POST" action="{{ route('logout') }}">
                                    @csrf
                                    <button type="submit" role="menuitem"
                                        class="flex w-full items-center gap-3 px-4 py-2 text-sm font-medium text-red-600 transition hover:bg-red-50">
                                        <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M15.75 9V5.25A2.25 2.25 0 0013.5 3h-6a2.25 2.25 0 00-2.25 2.25v13.5A2.25 2.25 0 007.5 21h6a2.25 2.25 0 002.25-2.25V15m3 0l3-3m0 0l-3-3m3 3H9"/></svg>
                                        Logout
                                    </button>
                                </form>
                            </div>
                        </div>
                    </div>
                @else
                    <a href="{{ route('login') }}" class="inline-flex items-center rounded-lg bg-[#06538b] px-4 py-2 text-sm font-medium text-white shadow-sm transition-all duration-200 hover:bg-[#1a738c] focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-[#06538b]">Login</a>
                    <a href="{{ route('register') }}" class="inline-flex items-center rounded-lg bg-[#06538b] px-4 py-2 text-sm font-medium text-white shadow-sm transition-all duration-200 hover:bg-[#1a738c] focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-[#06538b]">Daftar</a>
                @endauth
            </nav>
            <button id="mobile-menu-btn" type="button" aria-label="Menu" aria-expanded="false"
                class="md:hidden inline-flex items-center justify-center rounded-lg border border-white/10 p-2 text-slate-200 transition hover:bg-[#073663] hover:text-white">
                <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor" class="h-6 w-6">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M3.75 6.75h16.5M3.75 12h16.5m-16.5 5.25h16.5" />
                </svg>
            </button>
        </div>

        <nav id="mobile-menu" class="hidden md:hidden border-t border-white/10 bg-[#042a4d] px-4 py-3 space-y-1">
            <a href="{{ route('catalog.index') }}" class="flex items-center gap-3 rounded-xl px-3 py-2 text-sm font-medium text-slate-300 transition-colors hover:bg-[#073663] hover:text-white">
                <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M13.5 21v-7.5a.75.75 0 01.75-.75h3a.75.75 0 01.75.75V21m-4.5 0H2.36m11.14 0H18m0 0h3.64m-1.39 0V9.349M3.75 21V9.349m0 0V3.75c0-.621.504-1.125 1.125-1.125h2.25c.621 0 1.125.504 1.125 1.125v5.099M3.75 9.349h16.5"/></svg>
                Katalog
            </a>
            <a href="{{ route('cart.index') }}" class="relative flex items-center gap-3 rounded-xl px-3 py-2 text-sm font-medium text-slate-300 transition-colors hover:bg-[#073663] hover:text-white">
                <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M2.25 3h1.386c.51 0 .955.343 1.087.835l.383 1.437M7.5 14.25a3 3 0 00-3 3h15.75m-12.75-3h11.218c1.121-2.3 2.1-4.684 2.924-7.138a60.114 60.114 0 00-16.536-1.84M7.5 14.25L5.106 5.272M6 20.25a.75.75 0 11-1.5 0 .75.75 0 011.5 0zm12.75 0a.75.75 0 11-1.5 0 .75.75 0 011.5 0z"/></svg>
                Keranjang
                <span id="cart-badge-mobile"
                    class="absolute -top-2 -right-3 flex h-5 w-5 items-center justify-center rounded-full bg-[#06538b] text-[10px] font-bold text-white {{ $cartCount > 0 ? '' : 'hidden' }}">
                    {{ $cartCount }}
                </span>
            </a>
            @auth
                <a href="{{ route('dashboard') }}" class="flex items-center gap-3 rounded-xl px-3 py-2 text-sm font-medium text-slate-300 transition-colors hover:bg-[#073663] hover:text-white">
                    <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M3.75 6A2.25 2.25 0 016 3.75h2.25A2.25 2.25 0 0110.5 6v2.25a2.25 2.25 0 01-2.25 2.25H6a2.25 2.25 0 01-2.25-2.25V6zM3.75 15.75A2.25 2.25 0 016 13.5h2.25a2.25 2.25 0 012.25 2.25V18a2.25 2.25 0 01-2.25 2.25H6A2.25 2.25 0 013.75 18v-2.25zM13.5 6a2.25 2.25 0 012.25-2.25H18A2.25 2.25 0 0120.25 6v2.25A2.25 2.25 0 0118 10.5h-2.25a2.25 2.25 0 01-2.25-2.25V6zM13.5 15.75a2.25 2.25 0 012.25-2.25H18a2.25 2.25 0 012.25 2.25V18A2.25 2.25 0 0118 20.25h-2.25A2.25 2.25 0 0113.5 18v-2.25z"/></svg>
                    Dashboard
                </a>
                <a href="{{ route('notifications.index') }}" class="flex items-center gap-3 rounded-xl px-3 py-2 text-sm font-medium text-slate-300 transition-colors hover:bg-[#073663] hover:text-white">
                    <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M14.857 17.082a23.848 23.848 0 005.454-1.31A8.967 8.967 0 0118 9.75v-.7V9A6 6 0 006 9v.75a8.967 8.967 0 01-2.312 6.022c1.733.64 3.56 1.085 5.455 1.31m5.714 0a24.255 24.255 0 01-5.714 0m5.714 0a3 3 0 11-5.714 0"/></svg>
                    Notifikasi
                    @if (auth()->user()->unreadNotifications()->count() > 0)
                        <span class="ml-auto flex h-5 min-w-5 items-center justify-center rounded-full bg-red-500 px-1.5 text-[10px] font-bold text-white">{{ auth()->user()->unreadNotifications()->count() }}</span>
                    @endif
                </a>
                <a href="{{ route('customer.orders.index') }}" class="flex items-center gap-3 rounded-xl px-3 py-2 text-sm font-medium text-slate-300 transition-colors hover:bg-[#073663] hover:text-white">
                    <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M15.75 10.5V6a3.75 3.75 0 10-7.5 0v4.5m11.356-1.993l1.263 12c.07.665-.45 1.243-1.119 1.243H4.25a1.125 1.125 0 01-1.12-1.243l1.264-12A1.125 1.125 0 015.513 7.5h12.974c.576 0 1.059.435 1.119 1.007z"/></svg>
                    Pesanan Saya
                </a>
                <a href="{{ route('profile.index') }}" class="flex items-center gap-3 rounded-xl px-3 py-2 text-sm font-medium text-slate-300 transition-colors hover:bg-[#073663] hover:text-white">
                    <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M17.982 18.725A7.488 7.488 0 0012 15.75a7.488 7.488 0 00-5.982 2.975m11.963 0a9 9 0 10-11.963 0m11.963 0A8.966 8.966 0 0112 21a8.966 8.966 0 01-5.982-2.275M15 9.75a3 3 0 11-6 0 3 3 0 016 0z"/></svg>
                    Profil Saya
                </a>
                @if (auth()->user()->isAdmin())
                    <a href="{{ route('admin.dashboard') }}" class="flex items-center gap-3 rounded-xl px-3 py-2 text-sm font-medium text-slate-300 transition-colors hover:bg-[#073663] hover:text-white">
                        <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M9 12.75L11.25 15 15 9.75m-3-7.036A11.959 11.959 0 013.598 6 11.99 11.99 0 003 9.749c0 5.592 3.823 10.29 9 11.622 5.177-1.332 9-6.03 9-11.622 0-1.31-.21-2.571-.598-3.751h-.152c-3.196 0-6.1-1.248-8.25-3.285z"/></svg>
                        Admin
                    </a>
                @endif
                <form method="POST" action="{{ route('logout') }}">
                    @csrf
                    <button type="submit" class="flex w-full items-center gap-3 rounded-xl px-3 py-2 text-left text-sm font-medium text-red-600 transition hover:bg-red-50">
                        <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M15.75 9V5.25A2.25 2.25 0 0013.5 3h-6a2.25 2.25 0 00-2.25 2.25v13.5A2.25 2.25 0 007.5 21h6a2.25 2.25 0 002.25-2.25V15m3 0l3-3m0 0l-3-3m3 3H9"/></svg>
                        Logout
                    </button>
                </form>
            @else
                <a href="{{ route('login') }}" class="flex items-center gap-3 rounded-xl px-3 py-2 text-sm font-medium text-slate-300 transition-colors hover:bg-[#073663] hover:text-white">
                    <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M15.75 9V5.25A2.25 2.25 0 0013.5 3h-6a2.25 2.25 0 00-2.25 2.25v13.5A2.25 2.25 0 007.5 21h6a2.25 2.25 0 002.25-2.25V15M21 12H9m12 0l-3-3m3 3l-3 3"/></svg>
                    Login
                </a>
                <a href="{{ route('register') }}" class="block rounded-lg bg-[#06538b] px-3 py-2 text-center text-sm font-medium text-white shadow-sm transition-all duration-200 hover:bg-[#1a738c]">Daftar</a>
            @endauth
        </nav>
    </header>

    <main class="flex-1">
        @if (session('status'))
            <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8 pt-6">
                <div class="rounded-2xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-700 shadow-sm">
                    {{ session('status') }}
                </div>
            </div>
        @endif
        @if (session('error'))
            <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8 pt-6">
                <div class="rounded-2xl border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-700 shadow-sm">
                    {{ session('error') }}
                </div>
            </div>
        @endif
        @yield('content')
    </main>

    <footer class="bg-white border-t border-slate-200 text-slate-600 text-sm">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-12 grid grid-cols-1 md:grid-cols-4 divide-y md:divide-y-0 md:divide-x divide-slate-200">
            <div class="px-0 md:px-6 first:pl-0 last:pr-0 py-6 md:py-0">
                <h3 class="font-bold text-slate-900 mb-4 tracking-tight">DGTL21K</h3>
                <ul class="space-y-3">
                    <li><a href="{{ route('catalog.index') }}" class="text-slate-600 hover:text-slate-900 transition-colors">Katalog Produk</a></li>
                    <li><a href="{{ route('home') }}" class="text-slate-600 hover:text-slate-900 transition-colors">Promo Berkala</a></li>
                    <li><a href="{{ route('home') }}" class="text-slate-600 hover:text-slate-900 transition-colors">Cara Belanja</a></li>
                    <li><a href="{{ route('customer.orders.index') }}" class="text-slate-600 hover:text-slate-900 transition-colors">Cek Status Pesanan</a></li>
                </ul>
            </div>

            <div class="px-0 md:px-6 first:pl-0 last:pr-0 py-6 md:py-0">
                <h3 class="font-bold text-slate-900 mb-4 tracking-tight">Informasi</h3>
                <ul class="space-y-3">
                    <li><a href="{{ route('home') }}" class="text-slate-600 hover:text-slate-900 transition-colors">Tentang Kami</a></li>
                    <li><a href="{{ route('home') }}" class="text-slate-600 hover:text-slate-900 transition-colors">Syarat &amp; Ketentuan</a></li>
                    <li><a href="{{ route('home') }}" class="text-slate-600 hover:text-slate-900 transition-colors">Kebijakan Privasi</a></li>
                    <li><a href="{{ route('home') }}" class="text-slate-600 hover:text-slate-900 transition-colors">FAQ</a></li>
                </ul>
            </div>

            <div class="px-0 md:px-6 first:pl-0 last:pr-0 py-6 md:py-0">
                <h3 class="font-bold text-slate-900 mb-4 tracking-tight">Metode Pembayaran</h3>
                <p class="text-xs text-slate-500 mb-3">Support All Payments:</p>
                <ul class="space-y-3">
                    <li class="text-slate-600">Transfer Bank (BCA, Mandiri, BRI, BNI)</li>
                    <li class="text-slate-600">E-Wallet (GoPay, OVO, DANA)</li>
                    <li class="text-slate-600">QRIS Instant</li>
                    <li class="text-slate-600">Kartu Kredit</li>
                </ul>
            </div>

            <div class="px-0 md:px-6 first:pl-0 last:pr-0 py-6 md:py-0">
                <h3 class="font-bold text-slate-900 mb-4 tracking-tight">Layanan Pelanggan</h3>
                <ul class="space-y-3">
                    <li><a href="{{ route('home') }}" class="text-slate-600 hover:text-slate-900 transition-colors">WhatsApp Support</a></li>
                    <li><a href="{{ route('home') }}" class="text-slate-600 hover:text-slate-900 transition-colors">Email Assistance</a></li>
                    <li class="text-slate-600">Jam Operasional (09.00 - 21.00 WIB)</li>
                </ul>
            </div>
        </div>

        <div class="border-t border-slate-200 mt-12 pt-6 flex flex-col sm:flex-row justify-between items-center text-xs text-slate-500 gap-4">
            <p>&copy; 2026 DGTL21K Inc. All rights reserved.</p>
            <div class="flex items-center gap-2">
                <a href="{{ route('home') }}" class="text-slate-500 hover:text-slate-900 transition-colors">Syarat &amp; Ketentuan</a>
                <span>&bull;</span>
                <a href="{{ route('home') }}" class="text-slate-500 hover:text-slate-900 transition-colors">Kebijakan Privasi</a>
            </div>
        </div>
    </footer>

    <script>
        const mobileMenuBtn = document.getElementById('mobile-menu-btn');
        const mobileMenu = document.getElementById('mobile-menu');
        mobileMenuBtn.addEventListener('click', () => {
            const hidden = mobileMenu.classList.toggle('hidden');
            mobileMenuBtn.setAttribute('aria-expanded', hidden ? 'false' : 'true');
        });

        // Dropdown profil di navbar kanan atas (klik-luar & Escape).
        const userMenuWrapper = document.getElementById('user-menu-wrapper');
        if (userMenuWrapper) {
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
                if (!userMenuWrapper.contains(e.target)) closeUserMenu();
            });

            document.addEventListener('keydown', (e) => {
                if (e.key === 'Escape') closeUserMenu();
            });
        }

        // Dropdown notifikasi di navbar (klik-luar & Escape).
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

        // ====== AJAX "Tambah ke Keranjang" dari kartu produk (homepage & katalog) ======
        const addToCartForms = document.querySelectorAll('.add-to-cart-form');

        if (addToCartForms.length > 0) {
            const csrfToken = document.querySelector('meta[name="csrf-token"]').content;

            // Toast kecil di pojok kanan bawah; auto-hide setelah 2,5 detik.
            const showToast = (message, isError = false) => {
                const toast = document.createElement('div');
                toast.className = `fixed bottom-6 right-6 z-50 rounded-xl border px-4 py-3 text-sm font-medium shadow-lg transition-opacity duration-300 opacity-0 ${
                    isError
                        ? 'border-red-200 bg-red-50 text-red-700'
                        : 'border-emerald-200 bg-emerald-50 text-emerald-700'
                }`;
                toast.textContent = message;
                document.body.appendChild(toast);
                requestAnimationFrame(() => toast.classList.remove('opacity-0'));
                setTimeout(() => {
                    toast.classList.add('opacity-0');
                    setTimeout(() => toast.remove(), 300);
                }, 2500);
            };

            const updateCartBadge = (count) => {
                ['cart-badge', 'cart-badge-mobile'].forEach((id) => {
                    const badge = document.getElementById(id);
                    if (!badge) return;
                    badge.textContent = count;
                    badge.classList.toggle('hidden', count <= 0);
                });
            };

            const resetButton = (button, originalHtml) => {
                button.disabled = false;
                button.innerHTML = originalHtml;
            };

            addToCartForms.forEach((form) => {
                form.addEventListener('submit', async (e) => {
                    e.preventDefault();

                    const button = form.querySelector('button[type="submit"]');
                    const originalHtml = button.innerHTML;
                    button.disabled = true;
                    button.textContent = 'Memproses...';

                    try {
                        const res = await fetch(form.action, {
                            method: 'POST',
                            headers: {
                                'X-Requested-With': 'XMLHttpRequest',
                                'X-CSRF-TOKEN': csrfToken,
                                'Accept': 'application/json',
                            },
                            body: new FormData(form),
                        });

                        const json = await res.json().catch(() => ({}));

                        if (!res.ok) {
                            const message = json.message
                                ?? (json.errors ? Object.values(json.errors).flat()[0] : null)
                                ?? 'Gagal menambahkan produk ke keranjang.';
                            showToast(message, true);
                            resetButton(button, originalHtml);
                            return;
                        }

                        updateCartBadge(json.cart_count ?? 0);
                        showToast(json.message ?? 'Produk ditambahkan ke keranjang.');
                        button.innerHTML = '&#10003; Berhasil';
                        setTimeout(() => resetButton(button, originalHtml), 2000);
                    } catch (err) {
                        showToast('Gagal terhubung ke server. Periksa koneksi Anda.', true);
                        resetButton(button, originalHtml);
                    }
                });
            });
        }
    </script>

    @if (config('midtrans.client_key'))
        @php $midtrans = app(\App\Services\MidtransService::class); @endphp
        <script type="text/javascript" defer
            src="{{ $midtrans->snapJsUrl() }}"
            data-client-key="{{ $midtrans->clientKey() }}"></script>
    @endif

    @stack('scripts')
</body>
</html>
