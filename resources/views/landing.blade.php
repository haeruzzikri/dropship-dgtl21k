@extends('layouts.app')

@section('title', 'DGTL21K — Belanja Kebutuhan Digital & Fisik')

@section('content')
<div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8 pt-12 pb-16">
    {{-- ===== HERO ===== --}}
    <section class="relative isolate pb-4 pt-6">
        {{-- Ambient glow halus --}}
        <div class="pointer-events-none absolute -top-24 right-0 -z-10 h-72 w-72 rounded-full bg-blue-100/50 blur-3xl"></div>
        <div class="pointer-events-none absolute bottom-0 left-1/4 -z-10 h-64 w-64 rounded-full bg-slate-200/50 blur-3xl"></div>

        <div class="grid items-center gap-12 lg:grid-cols-[1.1fr_0.9fr]">
            <div>
                <span class="inline-flex items-center gap-2 rounded-full border border-slate-200 bg-white px-3.5 py-1.5 text-xs font-semibold tracking-wide text-slate-600 shadow-sm">
                    <svg class="h-3.5 w-3.5 text-[#06538b]" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M13 10V3L4 14h7v7l9-11h-7z"/></svg>
                    Checkout Kilat &bull; Pembayaran Aman
                </span>

                <h1 class="mt-5 text-4xl font-extrabold leading-[1.1] tracking-tight text-slate-900 sm:text-5xl">
                    Belanja Kebutuhan Digital &amp; Fisik,
                    <span class="bg-linear-to-r from-[#06538b] to-[#1a738c] bg-clip-text text-transparent">Tanpa Ribet</span>
                </h1>

                <p class="mt-5 max-w-xl text-base leading-relaxed text-slate-600 sm:text-lg">
                    Katalog produk pilihan dengan sistem checkout cepat, pembayaran dijamin aman,
                    dan pengiriman ke seluruh Indonesia.
                </p>

                <div class="mt-8 flex flex-wrap gap-3">
                    <a href="{{ route('catalog.index') }}" class="inline-flex items-center gap-2 rounded-lg bg-[#06538b] px-6 py-3 text-sm font-medium text-white shadow-sm transition-all duration-200 hover:bg-[#1a738c] focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-[#06538b]">
                        <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M13.5 21v-7.5a.75.75 0 01.75-.75h3a.75.75 0 01.75.75V21m-4.5 0H2.36m11.14 0H18m0 0h3.64m-1.39 0V9.349M3.75 21V9.349m0 0V3.75c0-.621.504-1.125 1.125-1.125h2.25c.621 0 1.125.504 1.125 1.125v5.099M3.75 9.349h16.5"/></svg>
                        Lihat Katalog
                    </a>
                    @auth
                        <a href="{{ route('dashboard') }}" class="inline-flex items-center gap-2 rounded-lg border border-slate-200 bg-white px-6 py-3 text-sm font-medium text-slate-700 shadow-sm transition-colors duration-200 hover:border-slate-300 hover:text-slate-900">
                            <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M3.75 6A2.25 2.25 0 016 3.75h2.25A2.25 2.25 0 0110.5 6v2.25a2.25 2.25 0 01-2.25 2.25H6a2.25 2.25 0 01-2.25-2.25V6zM3.75 15.75A2.25 2.25 0 016 13.5h2.25a2.25 2.25 0 012.25 2.25V18a2.25 2.25 0 01-2.25 2.25H6A2.25 2.25 0 013.75 18v-2.25zM13.5 6a2.25 2.25 0 012.25-2.25H18A2.25 2.25 0 0120.25 6v2.25A2.25 2.25 0 0118 10.5h-2.25a2.25 2.25 0 01-2.25-2.25V6zM13.5 15.75a2.25 2.25 0 012.25-2.25H18a2.25 2.25 0 012.25 2.25V18A2.25 2.25 0 0118 20.25h-2.25A2.25 2.25 0 0113.5 18v-2.25z"/></svg>
                            Ke Dashboard
                        </a>
                    @else
                        <a href="{{ route('register') }}" class="inline-flex items-center gap-2 rounded-lg border border-slate-200 bg-white px-6 py-3 text-sm font-medium text-slate-700 shadow-sm transition-colors duration-200 hover:border-slate-300 hover:text-slate-900">
                            <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M18 7.5v3m0 0v3m0-3h3m-3 0h-3m-2.25-4.125a3.375 3.375 0 11-6.75 0 3.375 3.375 0 016.75 0zM3 19.235v-.11a6.375 6.375 0 0112.75 0v.109A12.318 12.318 0 019.374 21c-2.331 0-4.512-.645-6.374-1.766z"/></svg>
                            Daftar Sekarang
                        </a>
                    @endauth
                </div>
            </div>

            {{-- Tile fitur --}}
            <div class="grid grid-cols-1 gap-3 self-center sm:grid-cols-2">
                @foreach ([
                    ['Produk Digital Instan', 'Kode & kredensial terkirim cepat setelah pembayaran.', 'M13 10V3L4 14h7v7l9-11h-7z'],
                    ['Transaksi Terjamin', 'Diproses secara otomatis oleh sistem.', 'M9 12.75L11.25 15 15 9.75m-3-7.036A11.959 11.959 0 013.598 6 11.99 11.99 0 003 9.749c0 5.592 3.823 10.29 9 11.622 5.177-1.332 9-6.03 9-11.622 0-1.31-.21-2.571-.598-3.751h-.152c-3.196 0-6.1-1.248-8.25-3.285z'],
                    ['Kirim Se-Indonesia', 'Cek ongkir otomatis untuk seluruh wilayah Indonesia.', 'M8.25 18.75a1.5 1.5 0 01-3 0m3 0a1.5 1.5 0 00-3 0m3 0h6m-9 0H3.375a1.125 1.125 0 01-1.125-1.125V14.25m17.25 4.5a1.5 1.5 0 01-3 0m3 0a1.5 1.5 0 00-3 0m3 0h1.125c.621 0 1.129-.504 1.09-1.124a17.902 17.902 0 00-3.213-9.193 2.056 2.056 0 00-1.58-.86H14.25M16.5 18.75h-2.25m0-11.177v-.958c0-.568-.422-1.048-.987-1.106a48.554 48.554 0 00-10.026 0 1.106 1.106 0 00-.987 1.106v7.635m12-6.677v6.677m0 4.5v-4.5m0 0h-12'],
                    ['Promo Berkala', 'Diskon menarik untuk produk pilihan setiap periode.', 'M9.568 3H5.25A2.25 2.25 0 003 5.25v4.318c0 .597.237 1.17.659 1.591l9.581 9.581c.699.699 1.78.872 2.607.33a18.095 18.095 0 005.223-5.223c.542-.827.369-1.908-.33-2.607L11.16 3.66A2.25 2.25 0 009.567 3zm.36 4.5h.008v.008h-.008V7.5z'],
                ] as [$featureTitle, $featureDesc, $iconPath])
                    <div class="flex items-start gap-3 rounded-2xl border border-slate-200 bg-white p-4 shadow-sm transition-colors duration-200 hover:border-slate-300">
                        <span class="inline-flex h-10 w-10 shrink-0 items-center justify-center rounded-lg bg-[#06538b]/10 text-[#06538b]">
                            <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="{{ $iconPath }}"/></svg>
                        </span>
                        <span class="min-w-0">
                            <span class="block text-sm font-bold text-slate-900">{{ $featureTitle }}</span>
                            <span class="mt-0.5 block text-xs leading-relaxed text-slate-500">{{ $featureDesc }}</span>
                        </span>
                    </div>
                @endforeach
            </div>
        </div>
    </section>

    @if ($products->isNotEmpty())
        <div class="mt-16 md:mt-24">
            <h2 class="text-2xl font-extrabold tracking-tight text-slate-900">Produk Terbaru</h2>
            <p class="mt-1 text-sm text-slate-500">Pilihan produk terbaik untuk belanja cerdas Anda.</p>

            <div class="mt-8 grid gap-6 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-4">
                @foreach ($products as $product)
                    <div class="group flex h-full flex-col overflow-hidden rounded-2xl border border-slate-200 bg-white transition-colors duration-200 hover:border-slate-300">
                        <a href="{{ route('catalog.show', $product) }}" class="block">
                            <div class="relative aspect-square overflow-hidden bg-slate-100">
                                @if ($product->image_url)
                                    <img loading="lazy" width="400" height="400" src="{{ $product->image_url }}" alt="{{ $product->title }}" class="h-full w-full object-cover transition duration-300 group-hover:scale-105">
                                @else
                                    <div class="flex h-full w-full items-center justify-center text-sm text-slate-600">Tanpa gambar</div>
                                @endif
                                @if ($product->hasDiscount())
                                    <span class="absolute left-3 top-3 inline-flex items-center rounded-full bg-red-600 px-2 py-0.5 text-[10px] font-bold uppercase tracking-wide text-white">
                                        -{{ (int) round((1 - $product->price / $product->original_price) * 100) }}%
                                    </span>
                                @endif
                            </div>
                        </a>
                        <div class="flex flex-1 flex-col p-4">
                            <a href="{{ route('catalog.show', $product) }}">
                                <h3 class="truncate text-sm font-semibold text-slate-900 transition group-hover:text-[#06538b]">{{ $product->title }}</h3>
                            </a>
                            <div class="mt-1.5 flex flex-wrap items-baseline gap-x-2 gap-y-0.5">
                                <span class="text-lg font-bold text-slate-900">Rp {{ number_format($product->price, 0, ',', '.') }}</span>
                                @if ($product->hasDiscount())
                                    <span class="text-xs text-slate-500 line-through">Rp {{ number_format($product->original_price, 0, ',', '.') }}</span>
                                @endif
                            </div>
                            <p class="mt-1 line-clamp-2 text-xs text-slate-500">{{ Str::limit($product->description, 80) }}</p>
                            <div class="mt-2 flex items-center gap-2 text-xs text-slate-500">
                                <span>Stok: {{ $product->stock }}</span>
                            </div>

                            <form method="POST" action="{{ route('cart.store') }}" class="add-to-cart-form mt-auto pt-3">
                                @csrf
                                <input type="hidden" name="product_id" value="{{ $product->id }}">
                                <input type="hidden" name="quantity" value="1">
                                @if ($product->stock > 0)
                                    <button type="submit"
                                        class="flex w-full items-center justify-center gap-2 rounded-lg bg-[#06538b] px-4 py-2 text-sm font-medium text-white shadow-sm transition-all duration-200 hover:bg-[#1a738c] focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-[#06538b]">
                                        <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M2.25 3h1.386c.51 0 .955.343 1.087.835l.383 1.437M7.5 14.25a3 3 0 00-3 3h15.75m-12.75-3h11.218c1.121-2.3 2.1-4.684 2.924-7.138a60.114 60.114 0 00-16.536-1.84M7.5 14.25L5.106 5.272M6 20.25a.75.75 0 11-1.5 0 .75.75 0 01.75-.75h.008a.75.75 0 01.75.75v.008zm10.5 0a.75.75 0 01-.75.75h-.008a.75.75 0 01-.75-.75v-.008c0-.414.336-.75.75-.75h.008a.75.75 0 01.75.75v.008z"/></svg>
                                        Tambah ke Keranjang
                                    </button>
                                @else
                                    <button type="button" disabled
                                        class="w-full cursor-not-allowed rounded-xl bg-slate-300 px-4 py-2 text-sm font-semibold text-slate-500">
                                        Stok Habis
                                    </button>
                                @endif
                            </form>
                        </div>
                    </div>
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