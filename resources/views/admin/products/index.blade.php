@extends('admin.layouts.app')

@section('title', 'Kelola Produk')

@section('content')
<div class="flex items-center justify-between">
    <div>
        <h1 class="text-2xl font-extrabold tracking-tight text-slate-900">Produk</h1>
        <p class="mt-1 text-sm text-slate-600">Kelola katalog produk.</p>
    </div>
    <a href="{{ route('admin.products.create') }}"
        class="inline-flex items-center gap-2 rounded-lg bg-[#06538b] px-4 py-2 text-sm font-semibold text-white shadow-sm hover:bg-[#1a738c]">
        <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M12 4.5v15m7.5-7.5h-15"/></svg>
        Tambah Produk
    </a>
</div>

<div class="mt-6 flex flex-wrap items-center gap-3 rounded-2xl border border-slate-200 bg-white p-4 shadow-sm">
    <form method="GET" action="{{ url()->current() }}" class="flex flex-wrap items-center gap-3">
        <input type="text" name="search" value="{{ request('search') }}" placeholder="Cari nama produk..."
            class="w-56 rounded-xl border border-slate-300 bg-slate-50 px-3 py-2 text-sm text-slate-900 placeholder-slate-400 transition focus:border-[#06538b] focus:bg-white focus:ring-2 focus:ring-[#06538b]/10">
        <select name="category_id"
            class="rounded-xl border border-slate-300 bg-white px-3 py-2 text-sm text-slate-900 transition focus:border-[#06538b] focus:bg-white focus:ring-2 focus:ring-[#06538b]/10">
            <option value="">Semua Kategori</option>
            @foreach ($categories as $category)
                <option value="{{ $category->id }}" @selected(request('category_id') == $category->id)>{{ $category->name }}</option>
            @endforeach
        </select>
        <select name="is_active"
            class="rounded-xl border border-slate-300 bg-white px-3 py-2 text-sm text-slate-900 transition focus:border-[#06538b] focus:bg-white focus:ring-2 focus:ring-[#06538b]/10">
            <option value="">Semua Status</option>
            <option value="1" @selected(request('is_active') === '1')>Aktif</option>
            <option value="0" @selected(request('is_active') === '0')>Nonaktif</option>
        </select>
        <button type="submit"
            class="rounded-lg bg-[#06538b] px-4 py-2 text-sm font-medium text-white shadow-sm transition-all duration-200 hover:bg-[#1a738c] focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-[#06538b]">Filter</button>
        <a href="{{ url()->current() }}"
            class="rounded-xl border border-slate-300 px-4 py-2 text-sm font-medium text-slate-600 transition hover:bg-slate-100">Reset</a>
    </form>
</div>

<div class="mt-6 overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
    <div class="overflow-x-auto">
        <table class="min-w-full divide-y divide-slate-200">
            <thead class="bg-slate-50">
                <tr>
                    <th class="px-6 py-3.5 text-left text-xs font-semibold uppercase tracking-wider text-slate-500">Produk</th>
                    <th class="px-6 py-3.5 text-left text-xs font-semibold uppercase tracking-wider text-slate-500">Harga</th>
                    <th class="px-6 py-3.5 text-left text-xs font-semibold uppercase tracking-wider text-slate-500">Stok</th>
                    <th class="px-6 py-3.5 text-left text-xs font-semibold uppercase tracking-wider text-slate-500">Berat (g)</th>
                    <th class="px-6 py-3.5 text-left text-xs font-semibold uppercase tracking-wider text-slate-500">Status</th>
                    <th class="px-6 py-3.5 text-right text-xs font-semibold uppercase tracking-wider text-slate-500">Aksi</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-200">
                @forelse ($products as $product)
                    <tr class="transition hover:bg-slate-50/50">
                        <td class="px-6 py-4">
                            <div class="flex items-center gap-3">
                                @if ($product->image_url)
                                    <img loading="lazy" width="48" height="48" src="{{ $product->image_url }}" alt="{{ $product->title }}" class="h-12 w-12 rounded-lg object-cover">
                                @else
                                    <div class="flex h-12 w-12 items-center justify-center rounded-lg bg-slate-100 text-xs text-slate-400">No img</div>
                                @endif
                                <div>
                                    <p class="text-sm font-semibold text-slate-900">{{ $product->title }}</p>
                                    <p class="text-xs text-slate-500">{{ $product->slug }} · {{ $product->reviews_count }} ulasan</p>
                                </div>
                            </div>
                        </td>
                        <td class="px-6 py-4">
                            <p class="text-sm font-semibold text-slate-900">Rp {{ number_format($product->price, 0, ',', '.') }}</p>
                            @if ($product->original_price)
                                <p class="text-xs text-slate-400 line-through">Rp {{ number_format($product->original_price, 0, ',', '.') }}</p>
                            @endif
                        </td>
                        <td class="px-6 py-4 text-sm text-slate-600">{{ $product->stock }}</td>
                        <td class="px-6 py-4 text-sm text-slate-600">{{ number_format($product->weight_grams) }}</td>
                        <td class="px-6 py-4">
                            <span class="inline-flex rounded-full px-2.5 py-0.5 text-xs font-semibold {{ $product->is_active ? 'bg-emerald-100 text-emerald-700' : 'bg-slate-100 text-slate-500' }}">
                                {{ $product->is_active ? 'Aktif' : 'Nonaktif' }}
                            </span>
                        </td>
                        <td class="px-6 py-4 text-right">
                            <div class="flex justify-end gap-2">
                                <a href="{{ route('admin.products.edit', $product) }}" class="inline-flex items-center gap-1 text-sm font-semibold text-[#06538b] hover:text-[#1a738c]">
                                    <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M16.862 4.487l1.687-1.688a1.875 1.875 0 112.652 2.652L10.582 16.07a4.5 4.5 0 01-1.897 1.13L6 18l.8-2.685a4.5 4.5 0 011.13-1.897l8.932-8.931zm0 0L19.5 7.125"/></svg>
                                    Edit
                                </a>
                                <form method="POST" action="{{ route('admin.products.destroy', $product) }}"
                                    onsubmit="return confirm('Hapus produk ini?')">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="inline-flex items-center gap-1 text-sm font-semibold text-red-600 hover:text-red-500">
                                        <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M14.74 9l-.346 9m-4.788 0L9.26 9m9.968-3.21c.342.052.682.107 1.022.166m-1.022-.165L18.16 19.673a2.25 2.25 0 01-2.244 2.077H8.084a2.25 2.25 0 01-2.244-2.077L4.772 5.79m14.456 0a48.108 48.108 0 00-3.478-.397m-12 .562c.34-.059.68-.114 1.022-.165m0 0a48.11 48.11 0 013.478-.397m7.5 0v-.916c0-1.18-.91-2.164-2.09-2.201a51.964 51.964 0 00-3.32 0c-1.18.037-2.09 1.022-2.09 2.201v.916m7.5 0a48.667 48.667 0 00-7.5 0"/></svg>
                                        Hapus
                                    </button>
                                </form>
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="6" class="px-6 py-12 text-center text-sm text-slate-500">Belum ada produk.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
    <div class="border-t border-slate-200 px-6 py-4">
        {{ $products->links() }}
    </div>
</div>
@endsection