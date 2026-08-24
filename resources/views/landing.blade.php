@extends('layouts.app')

@section('title', 'DGTL21K — Belanja Kebutuhan Digital & Fisik')

@section('content')
<div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8 py-16">
    <div class="max-w-3xl">
        <h1 class="text-4xl sm:text-5xl font-extrabold tracking-tight text-slate-900">
            Belanja Kebutuhan Digital &amp; Fisik,
            <span class="text-blue-600">Tanpa Ribet</span>
        </h1>
        <p class="mt-4 text-lg text-slate-500">
            Katalog produk pilihan dengan sistem checkout cepat, pembayaran aman, dan pengiriman seluruh Indonesia.
        </p>
        <div class="mt-8 flex flex-wrap gap-3">
            <a href="{{ route('catalog.index') }}" class="inline-flex items-center gap-2 rounded-xl bg-blue-600 px-6 py-3 text-sm font-semibold text-white shadow-sm transition hover:bg-blue-500">
                <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M13.5 21v-7.5a.75.75 0 01.75-.75h3a.75.75 0 01.75.75V21m-4.5 0H2.36m11.14 0H18m0 0h3.64m-1.39 0V9.349M3.75 21V9.349m0 0V3.75c0-.621.504-1.125 1.125-1.125h2.25c.621 0 1.125.504 1.125 1.125v5.099M3.75 9.349h16.5"/></svg>
                Lihat Katalog
            </a>
            @auth
                <a href="{{ route('dashboard') }}" class="inline-flex items-center gap-2 rounded-xl border border-slate-300 px-6 py-3 text-sm font-semibold text-slate-700 shadow-sm transition hover:bg-slate-100">
                    <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M3.75 6A2.25 2.25 0 016 3.75h2.25A2.25 2.25 0 0110.5 6v2.25a2.25 2.25 0 01-2.25 2.25H6a2.25 2.25 0 01-2.25-2.25V6zM3.75 15.75A2.25 2.25 0 016 13.5h2.25a2.25 2.25 0 012.25 2.25V18a2.25 2.25 0 01-2.25 2.25H6A2.25 2.25 0 013.75 18v-2.25zM13.5 6a2.25 2.25 0 012.25-2.25H18A2.25 2.25 0 0120.25 6v2.25A2.25 2.25 0 0118 10.5h-2.25a2.25 2.25 0 01-2.25-2.25V6zM13.5 15.75a2.25 2.25 0 012.25-2.25H18a2.25 2.25 0 012.25 2.25V18A2.25 2.25 0 0118 20.25h-2.25A2.25 2.25 0 0113.5 18v-2.25z"/></svg>
                    Ke Dashboard
                </a>
            @else
                <a href="{{ route('register') }}" class="inline-flex items-center gap-2 rounded-xl border border-slate-300 px-6 py-3 text-sm font-semibold text-slate-700 shadow-sm transition hover:bg-slate-100">
                    <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M18 7.5v3m0 0v3m0-3h3m-3 0h-3m-2.25-4.125a3.375 3.375 0 11-6.75 0 3.375 3.375 0 016.75 0zM3 19.235v-.11a6.375 6.375 0 0112.75 0v.109A12.318 12.318 0 019.374 21c-2.331 0-4.512-.645-6.374-1.766z"/></svg>
                    Daftar Sekarang
                </a>
            @endauth
        </div>
    </div>

    <div class="mt-16 grid gap-6 sm:grid-cols-3">
        @foreach (['Katalog Produk', 'Promo & Diskon', 'Ongkir Terjangkau'] as $feature)
            <div class="rounded-2xl border border-slate-200/80 bg-white p-6">
                <div class="mb-3 h-2 w-10 rounded-full bg-blue-600"></div>
                <h3 class="font-semibold text-slate-900">{{ $feature }}</h3>
                <p class="mt-2 text-sm text-slate-500">
                    Fitur lengkap untuk pengalaman belanja cerdas yang mudah dan aman.
                </p>
            </div>
        @endforeach
    </div>

    @if ($products->isNotEmpty())
        <div class="mt-16 md:mt-24">
            <h2 class="text-2xl font-bold text-slate-900">Produk Terbaru</h2>
            <p class="mt-1 text-sm text-slate-500">Pilihan produk terbaik untuk belanja cerdas Anda.</p>

            <div class="mt-8 grid gap-6 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-4">
                @foreach ($products as $product)
                    <a href="{{ route('catalog.show', $product) }}" class="group overflow-hidden rounded-2xl border border-slate-200/80 bg-white transition duration-200 hover:-translate-y-0.5 hover:border-slate-300 hover:shadow-lg hover:shadow-slate-900/5">
                        <div class="relative aspect-square overflow-hidden bg-slate-100">
                            @if ($product->image_url)
                                <img loading="lazy" src="{{ $product->image_url }}" alt="{{ $product->title }}" class="h-full w-full object-cover transition duration-300 group-hover:scale-105">
                            @else
                                <div class="flex h-full w-full items-center justify-center text-sm text-slate-500">Tanpa gambar</div>
                            @endif
                            @if ($product->hasDiscount())
                                <span class="absolute left-3 top-3 inline-flex items-center rounded-full bg-red-500 px-2 py-0.5 text-[10px] font-bold uppercase tracking-wide text-white">
                                    -{{ (int) round((1 - $product->price / $product->original_price) * 100) }}%
                                </span>
                            @endif
                        </div>
                        <div class="p-4">
                            <h3 class="truncate text-sm font-semibold text-slate-900">{{ $product->title }}</h3>
                            <div class="mt-1.5 flex flex-wrap items-baseline gap-x-2 gap-y-0.5">
                                <span class="text-lg font-bold text-slate-900">Rp {{ number_format($product->price, 0, ',', '.') }}</span>
                                @if ($product->hasDiscount())
                                    <span class="text-xs text-slate-500 line-through">Rp {{ number_format($product->original_price, 0, ',', '.') }}</span>
                                @endif
                            </div>
                            <div class="mt-2 flex items-center gap-2 text-xs text-slate-500">
                                <span>Stok: {{ $product->stock }}</span>
                            </div>
                        </div>
                    </a>
                @endforeach
            </div>

            <div class="mt-10 text-center">
                <a href="{{ route('catalog.index') }}" class="inline-flex items-center gap-2 rounded-xl border border-slate-300 bg-white px-6 py-3 text-sm font-semibold text-slate-700 shadow-sm transition hover:bg-slate-100">
                    Lihat Semua Produk
                    <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M13.5 4.5L21 12m0 0l-7.5 7.5M21 12H3"/></svg>
                </a>
            </div>
        </div>
    @endif
</div>
@endsection