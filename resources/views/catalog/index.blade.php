@extends('layouts.app')

@section('title', 'Katalog Produk')

@section('content')
<div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8 py-10">
    <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
        <div>
            <h1 class="text-2xl font-bold text-slate-900">Katalog Produk</h1>
            <p class="mt-1 text-sm text-slate-500">{{ $products->total() }} produk tersedia.</p>
        </div>
        <form method="GET" action="{{ route('catalog.index') }}" class="flex gap-2">
            <input type="text" name="q" value="{{ request('q') }}" placeholder="Cari produk..."
                class="rounded-xl border border-slate-300 bg-slate-50 px-3 py-2 text-sm text-slate-900 placeholder-slate-500 transition focus:border-indigo-500 focus:bg-white focus:ring-2 focus:ring-indigo-100">
            <select name="sort" class="rounded-xl border border-slate-300 bg-white px-3 py-2 text-sm text-slate-900 transition focus:border-indigo-500 focus:bg-white focus:ring-2 focus:ring-indigo-100">
                <option value="">Terbaru</option>
                <option value="price_asc" @selected(request('sort') === 'price_asc')>Harga Terendah</option>
                <option value="price_desc" @selected(request('sort') === 'price_desc')>Harga Tertinggi</option>
            </select>
            <button type="submit" class="rounded-xl bg-blue-600 px-4 py-2 text-sm font-semibold text-white shadow-sm transition hover:bg-blue-500">Cari</button>
        </form>
    </div>

    {{-- Tab filter kategori: "Semua" + seluruh kategori aktif --}}
    <div class="mt-6 -mx-4 flex gap-2 overflow-x-auto px-4 pb-1 sm:mx-0 sm:flex-wrap sm:px-0">
        @php $activeCategory = request('category'); @endphp
        <a href="{{ route('catalog.index', array_filter(['q' => request('q'), 'sort' => request('sort')])) }}"
            class="inline-flex shrink-0 items-center rounded-full px-4 py-1.5 text-sm font-semibold transition {{ ! $activeCategory ? 'bg-blue-600 text-white shadow-sm' : 'border border-slate-300 bg-white text-slate-600 hover:border-blue-400 hover:text-blue-600' }}">
            Semua
        </a>
        @foreach ($categories as $category)
            <a href="{{ route('catalog.index', array_filter(['q' => request('q'), 'sort' => request('sort'), 'category' => $category->slug])) }}"
                class="inline-flex shrink-0 items-center rounded-full px-4 py-1.5 text-sm font-semibold transition {{ $activeCategory === $category->slug ? 'bg-blue-600 text-white shadow-sm' : 'border border-slate-300 bg-white text-slate-600 hover:border-blue-400 hover:text-blue-600' }}">
                {{ $category->name }}
            </a>
        @endforeach
    </div>

    @if ($products->isEmpty())
        <div class="mt-16 rounded-2xl border border-dashed border-slate-300 bg-white p-12 text-center">
            <p class="text-slate-500">Belum ada produk yang tersedia.</p>
            <a href="{{ route('catalog.index') }}"
                class="mt-4 inline-flex items-center gap-2 rounded-xl bg-blue-600 px-6 py-2.5 text-sm font-semibold text-white shadow-sm transition hover:bg-blue-500">
                Muat Ulang Katalog
            </a>
        </div>
    @else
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
                            @if ($product->reviews_count > 0)
                                <span>&middot; {{ $product->reviews_count }} ulasan</span>
                            @endif
                        </div>
                    </div>
                </a>
            @endforeach
        </div>

        <div class="mt-10">
            {{ $products->links() }}
        </div>
    @endif
</div>
@endsection