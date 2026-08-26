@extends('layouts.app')

@section('title', 'Katalog Produk')

@section('content')
<div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8 py-10">
    <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
        <div>
            <h1 class="text-2xl font-extrabold tracking-tight text-slate-900">Katalog Produk</h1>
            <p class="mt-1 text-sm text-slate-500">{{ $products->total() }} produk tersedia.</p>
        </div>
        <form method="GET" action="{{ route('catalog.index') }}" class="flex flex-wrap gap-2">
            <input type="text" name="search" value="{{ request('search') }}" placeholder="Cari produk..."
                class="rounded-xl border border-slate-300 bg-slate-50 px-3 py-2 text-sm text-slate-900 placeholder-slate-500 transition focus:border-[#06538b] focus:bg-white focus:ring-2 focus:ring-[#06538b]/10">
            <select name="sort" class="rounded-xl border border-slate-300 bg-white px-3 py-2 text-sm text-slate-900 transition focus:border-[#06538b] focus:bg-white focus:ring-2 focus:ring-[#06538b]/10">
                <option value="">Terbaru</option>
                <option value="price_asc" @selected(request('sort') === 'price_asc')>Harga Terendah</option>
                <option value="price_desc" @selected(request('sort') === 'price_desc')>Harga Tertinggi</option>
            </select>
            <button type="submit" class="rounded-lg bg-[#06538b] px-4 py-2 text-sm font-medium text-white shadow-sm transition-all duration-200 hover:bg-[#1a738c] focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-[#06538b]">Cari</button>
        </form>
    </div>

    {{-- Tab filter kategori: "Semua" + seluruh kategori aktif --}}
    <div class="mt-6 -mx-4 flex gap-2 overflow-x-auto px-4 pb-1 sm:mx-0 sm:flex-wrap sm:px-0">
        @php $activeCategory = request('category'); @endphp
        <a href="{{ route('catalog.index', array_filter(['search' => request('search'), 'sort' => request('sort')])) }}"
            class="inline-flex shrink-0 items-center rounded-full px-4 py-1.5 text-sm font-semibold transition {{ ! $activeCategory ? 'bg-[#06538b] text-white' : 'bg-white border border-slate-200 text-slate-600 hover:border-slate-300' }}">
            Semua
        </a>
        @foreach ($categories as $category)
            <a href="{{ route('catalog.index', array_filter(['search' => request('search'), 'sort' => request('sort'), 'category' => $category->slug])) }}"
                class="inline-flex shrink-0 items-center rounded-full px-4 py-1.5 text-sm font-semibold transition {{ $activeCategory === $category->slug ? 'bg-[#06538b] text-white' : 'bg-white border border-slate-200 text-slate-600 hover:border-slate-300' }}">
                {{ $category->name }}
            </a>
        @endforeach
    </div>

    @if ($products->isEmpty())
        <div class="mt-16 rounded-2xl border border-dashed border-slate-300 bg-white p-12 text-center">
            <p class="text-slate-500">Belum ada produk yang tersedia.</p>
            <a href="{{ route('catalog.index') }}"
                class="mt-4 inline-flex items-center gap-2 rounded-lg bg-[#06538b] px-6 py-2.5 text-sm font-medium text-white shadow-sm transition-all duration-200 hover:bg-[#1a738c] focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-[#06538b]">
                Muat Ulang Katalog
            </a>
        </div>
    @else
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
                            @if ($product->reviews_count > 0)
                                <span>&middot; {{ $product->reviews_count }} ulasan</span>
                            @endif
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

        <div class="mt-10">
            {{ $products->links() }}
        </div>
    @endif
</div>
@endsection