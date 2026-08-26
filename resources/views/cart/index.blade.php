@extends('layouts.app')

@section('title', 'Keranjang Belanja')

@section('content')
<div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8 py-10">
    <div class="flex items-center justify-between">
        <div>
            <h1 class="text-2xl font-extrabold tracking-tight text-slate-900">Keranjang Belanja</h1>
            <p class="mt-1 text-sm text-slate-500">Periksa kembali pesanan Anda sebelum checkout.</p>
        </div>
        <div class="flex items-center gap-4">
            @if ($items->count() > 0)
                <form method="POST" action="{{ route('cart.clear') }}"
                    onsubmit="return confirm('Apakah Anda yakin ingin menghapus semua produk dari keranjang?')">
                    @csrf
                    @method('DELETE')
                    <button type="submit"
                        class="inline-flex items-center gap-1.5 text-sm font-semibold text-red-500 transition hover:text-red-700">
                        <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor"
                            stroke-width="2">
                            <path stroke-linecap="round" stroke-linejoin="round"
                                d="M14.74 9l-.346 9m-4.788 0L9.26 9m9.968-3.21c.342.052.682.107 1.022.166m-1.022-.165L18.16 19.673a2.25 2.25 0 01-2.244 2.077H8.084a2.25 2.25 0 01-2.244-2.077L4.772 5.79m14.456 0a48.108 48.108 0 00-3.478-.397m-12 .562c.34-.059.68-.114 1.022-.165m0 0a48.11 48.11 0 013.478-.397m7.5 0v-.916c0-1.18-.91-2.164-2.09-2.201a51.964 51.964 0 00-3.32 0c-1.18.037-2.09 1.022-2.09 2.201v.916m7.5 0a48.667 48.667 0 00-7.5 0" />
                        </svg>
                        Kosongkan Keranjang
                    </button>
                </form>
            @endif
            <a href="{{ route('catalog.index') }}" class="text-sm font-semibold text-[#06538b] hover:text-[#1a738c]">Lanjut Belanja</a>
        </div>
    </div>

    @if ($items->isEmpty())
        <div class="mt-8 rounded-2xl border border-dashed border-slate-300 bg-white p-12 text-center">
            <p class="text-sm text-slate-500">Keranjang Anda masih kosong.</p>
            <a href="{{ route('catalog.index') }}"
                class="mt-4 inline-flex items-center gap-2 rounded-lg bg-[#06538b] px-6 py-2.5 text-sm font-medium text-white shadow-sm transition-all duration-200 hover:bg-[#1a738c] focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-[#06538b]">
                Lihat Katalog
            </a>
        </div>
    @else
        <div class="mt-8 grid gap-8 lg:grid-cols-3">
            <div class="space-y-4 lg:col-span-2">
                @foreach ($items as $item)
                    <div class="flex items-center gap-4 rounded-2xl border border-slate-200 bg-white p-4">
                        <div class="h-20 w-20 shrink-0 overflow-hidden rounded-xl border border-slate-200 bg-slate-100">
                            @if ($item->product->image_url)
                                <img loading="lazy" width="96" height="96" src="{{ $item->product->image_url }}" alt="{{ $item->product->title }}" class="h-full w-full object-cover">
                            @else
                                <div class="flex h-full w-full items-center justify-center text-xs text-slate-500">No img</div>
                            @endif
                        </div>

                        <div class="min-w-0 flex-1">
                            <p class="font-semibold text-slate-900">{{ $item->product->title }}</p>
                            <p class="mt-0.5 text-sm text-slate-500">Rp {{ number_format($item->product->price, 0, ',', '.') }}</p>

                            <form method="POST" action="{{ route('cart.update') }}" class="mt-3 flex items-center gap-2">
                                @csrf
                                <input type="hidden" name="product_id" value="{{ $item->product_id }}">
                                <input type="number" name="quantity" value="{{ $item->quantity }}" min="0" max="99"
                                    class="w-20 rounded-xl border border-slate-300 bg-white px-3 py-1.5 text-center text-sm font-semibold text-slate-900 transition focus:ring-2 focus:ring-[#06538b]/10 focus:border-[#06538b] focus:outline-none">
                                <button type="submit" class="inline-flex items-center gap-1 rounded-xl border border-slate-300 px-3 py-1.5 text-sm font-medium text-slate-600 transition hover:bg-slate-100">
                                    Update
                                </button>
                                @error('quantity')
                                    <span class="text-xs text-red-600">{{ $message }}</span>
                                @enderror
                            </form>
                        </div>

                        <div class="text-right">
                            <p class="font-bold text-slate-900">Rp {{ number_format($item->subtotal(), 0, ',', '.') }}</p>
                            <form method="POST" action="{{ route('cart.destroy', $item->product) }}" class="mt-2"
                                onsubmit="return confirm('Hapus produk ini dari keranjang?')">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="inline-flex items-center gap-1 text-sm font-semibold text-red-600 hover:text-red-700"><svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M14.74 9l-.346 9m-4.788 0L9.26 9m9.968-3.21c.342.052.682.107 1.022.166m-1.022-.165L18.16 19.673a2.25 2.25 0 01-2.244 2.077H8.084a2.25 2.25 0 01-2.244-2.077L4.772 5.79m14.456 0a48.108 48.108 0 00-3.478-.397m-12 .562c.34-.059.68-.114 1.022-.165m0 0a48.11 48.11 0 013.478-.397m7.5 0v-.916c0-1.18-.91-2.164-2.09-2.201a51.964 51.964 0 00-3.32 0c-1.18.037-2.09 1.022-2.09 2.201v.916m7.5 0a48.667 48.667 0 00-7.5 0"/></svg>Hapus</button>
                            </form>
                        </div>
                    </div>
                @endforeach
            </div>

            <div class="h-fit rounded-2xl border border-slate-200 bg-white p-6">
                <h2 class="font-semibold text-slate-900">Ringkasan Belanja</h2>
                <dl class="mt-4 space-y-2 text-sm">
                    <div class="flex justify-between">
                        <dt class="text-slate-500">Jumlah Produk</dt>
                        <dd class="font-medium text-slate-900">{{ $items->count() }} item</dd>
                    </div>
                    <div class="flex justify-between">
                        <dt class="text-slate-500">Total Berat</dt>
                        <dd class="font-medium text-slate-900">{{ number_format($totalWeight) }} g</dd>
                    </div>
                    <div class="flex justify-between border-t border-slate-200 pt-3">
                        <dt class="text-slate-500">Subtotal</dt>
                        <dd class="font-bold text-slate-900">Rp {{ number_format($totalAmount, 0, ',', '.') }}</dd>
                    </div>
                </dl>

                @auth
                    <a href="{{ route('checkout.index') }}"
                        class="mt-6 flex w-full items-center justify-center gap-2 rounded-lg bg-[#06538b] px-6 py-3 text-sm font-medium text-white shadow-sm transition-all duration-200 hover:bg-[#1a738c] focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-[#06538b]">
                        <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M13.5 4.5L21 12m0 0l-7.5 7.5M21 12H3"/></svg>
                        Lanjut ke Checkout
                    </a>
                @else
                    <p class="mt-4 text-sm text-slate-500">Silakan login untuk melanjutkan ke checkout.</p>
                    <a href="{{ route('login') }}"
                        class="mt-4 flex w-full items-center justify-center rounded-lg bg-[#06538b] px-6 py-3 text-sm font-medium text-white shadow-sm transition-all duration-200 hover:bg-[#1a738c] focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-[#06538b]">
                        Login
                    </a>
                @endauth
            </div>
        </div>
    @endif
</div>
@endsection