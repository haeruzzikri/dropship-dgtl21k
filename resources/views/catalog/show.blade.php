@extends('layouts.app')

@section('title', $product->title)

@section('content')
<div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8 py-10">
    <a href="{{ route('catalog.index') }}" class="text-sm font-semibold text-[#06538b] hover:text-[#1a738c]">&larr; Kembali ke katalog</a>

    <div class="mt-6 grid gap-8 lg:grid-cols-2">
        {{-- Galeri gambar produk (maks. 4): gambar utama besar + thumbnail --}}
        <div>
            <div class="relative aspect-square overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
                @if (! empty($galleryUrls))
                    <img id="gallery-main" width="800" height="800" src="{{ $galleryUrls[0] }}" alt="{{ $product->title }}"
                        class="h-full w-full object-cover transition-opacity duration-300">
                    @if (count($galleryUrls) > 1)
                        <span id="gallery-counter" class="absolute bottom-3 right-3 inline-flex items-center rounded-full bg-slate-900/60 px-2.5 py-1 text-xs font-semibold text-white">
                            1 / {{ count($galleryUrls) }}
                        </span>
                    @endif
                @else
                    <div class="flex h-full w-full items-center justify-center text-slate-400">Tanpa gambar</div>
                @endif
            </div>

            @if (count($galleryUrls) > 1)
                <div class="mt-4 grid grid-cols-4 gap-3" role="tablist" aria-label="Galeri gambar produk">
                    @foreach ($galleryUrls as $index => $url)
                        <button type="button" data-index="{{ $index }}" role="tab" aria-label="Lihat gambar {{ $index + 1 }}"
                            class="gallery-thumb overflow-hidden rounded-xl border-2 transition duration-200 {{ $index === 0 ? 'border-[#06538b] opacity-100' : 'border-transparent opacity-70 hover:opacity-100' }}">
                            <img loading="lazy" src="{{ $url }}" alt="Thumbnail {{ $index + 1 }}" class="aspect-square h-full w-full object-cover">
                        </button>
                    @endforeach
                </div>
            @endif
        </div>

        <div>
            <h1 class="text-3xl font-extrabold tracking-tight text-slate-900">{{ $product->title }}</h1>

            <div class="mt-3 flex items-center gap-3">
                @if ($averageRating > 0)
                    <span class="inline-flex items-center gap-1 text-sm font-semibold text-amber-500">
                        &#9733; {{ number_format($averageRating, 1) }}
                    </span>
                    <span class="text-sm text-slate-500">({{ $product->reviews->count() }} ulasan)</span>
                @else
                    <span class="text-sm text-slate-500">Belum ada ulasan</span>
                @endif
            </div>

            <div class="mt-4 flex items-baseline gap-3">
                <span class="text-3xl font-extrabold text-slate-900">Rp {{ number_format($product->price, 0, ',', '.') }}</span>
                @if ($product->hasDiscount())
                    <span class="text-lg text-slate-500 line-through">Rp {{ number_format($product->original_price, 0, ',', '.') }}</span>
                @endif
            </div>

            <div class="mt-4 flex flex-wrap gap-4 text-sm text-slate-600">
                <span class="inline-flex items-center rounded-lg bg-slate-100 px-3 py-1 font-medium">Stok: {{ $product->stock }}</span>
                <span class="inline-flex items-center rounded-lg bg-slate-100 px-3 py-1 font-medium">Berat: {{ number_format($product->weight_grams) }} g</span>
            </div>

            <div class="mt-6 rounded-2xl border border-slate-200 bg-white p-5">
                <h2 class="font-semibold text-slate-900">Deskripsi</h2>
                <p class="mt-2 whitespace-pre-line text-sm leading-relaxed text-slate-500">{{ $product->description }}</p>
            </div>

            <form method="POST" action="{{ route('cart.store') }}" class="mt-6 flex items-center gap-3">
                @csrf
                <input type="hidden" name="product_id" value="{{ $product->id }}">
                <input type="number" name="quantity" value="1" min="1" max="{{ max($product->stock, 1) }}"
                    class="w-24 rounded-xl border border-slate-300 bg-white px-3 py-2 text-center text-sm font-semibold text-slate-900 transition focus:ring-2 focus:ring-[#06538b]/10 focus:border-[#06538b] focus:outline-none">
                <button type="submit" @disabled($product->stock <= 0)
                    class="inline-flex items-center gap-2 rounded-lg bg-[#06538b] px-8 py-3 text-sm font-medium text-white shadow-sm transition-all duration-200 hover:bg-[#1a738c] focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-[#06538b] disabled:cursor-not-allowed disabled:opacity-50">
                    <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M2.25 3h1.386c.51 0 .955.343 1.087.835l.383 1.437M7.5 14.25a3 3 0 00-3 3h15.75m-12.75-3h11.218c1.121-2.3 2.1-4.684 2.924-7.138a60.114 60.114 0 00-16.536-1.84M7.5 14.25L5.106 5.272M6 20.25a.75.75 0 11-1.5 0 .75.75 0 011.5 0zm12.75 0a.75.75 0 11-1.5 0 .75.75 0 011.5 0z"/></svg>
                    {{ $product->stock > 0 ? 'Tambah ke Keranjang' : 'Stok Habis' }}
                </button>
            </form>
            @error('quantity')
                <p class="mt-2 text-sm text-red-600">{{ $message }}</p>
            @enderror
        </div>
    </div>

    <div class="mt-12">
        <h2 class="text-xl font-extrabold tracking-tight text-slate-900">Ulasan Pembeli</h2>
        <div class="mt-4 space-y-4">
            @forelse ($product->reviews as $review)
                <div class="rounded-2xl border border-slate-200 bg-white p-5">
                    <div class="flex items-center justify-between">
                        <div>
                            <p class="text-sm font-semibold text-slate-900">{{ $review->user->name }}</p>
                            <span class="text-lg tracking-widest">
                                @for ($i = 1; $i <= 5; $i++)
                                    <span class="{{ $i <= $review->rating ? 'text-yellow-400' : 'text-slate-300' }}">{!! $i <= $review->rating ? '&#9733;' : '&#9734;' !!}</span>
                                @endfor
                            </span>
                        </div>
                        <span class="text-xs text-slate-500">{{ $review->created_at->diffForHumans() }}</span>
                    </div>
                    @if ($review->comment)
                        <p class="mt-3 text-sm text-slate-500">{{ $review->comment }}</p>
                    @endif
                </div>
            @empty
                <p class="text-sm text-slate-500">Belum ada ulasan untuk produk ini.</p>
            @endforelse
        </div>
    </div>
</div>

@push('scripts')
@if (count($galleryUrls) > 1)
<script>
    // Galeri produk: klik thumbnail / swipe untuk berganti gambar utama.
    const galleryMain = document.getElementById('gallery-main');
    const galleryCounter = document.getElementById('gallery-counter');
    const galleryThumbs = document.querySelectorAll('.gallery-thumb');
    const galleryUrls = @json($galleryUrls);
    let currentIndex = 0;

    const showImage = (index) => {
        if (index < 0 || index >= galleryUrls.length || index === currentIndex) return;

        currentIndex = index;
        galleryMain.style.opacity = '0';

        setTimeout(() => {
            galleryMain.src = galleryUrls[currentIndex];
            galleryMain.style.opacity = '1';
        }, 150);

        galleryCounter.textContent = `${currentIndex + 1} / ${galleryUrls.length}`;

        galleryThumbs.forEach((thumb, i) => {
            thumb.classList.toggle('border-[#06538b]', i === currentIndex);
            thumb.classList.toggle('opacity-100', i === currentIndex);
            thumb.classList.toggle('border-transparent', i !== currentIndex);
            thumb.classList.toggle('opacity-70', i !== currentIndex);
        });
    };

    galleryThumbs.forEach((thumb) => {
        thumb.addEventListener('click', () => showImage(Number(thumb.dataset.index)));
    });

    // Dukungan swipe sederhana di area gambar utama (mobile).
    let touchStartX = null;
    galleryMain.addEventListener('touchstart', (e) => {
        touchStartX = e.changedTouches[0].clientX;
    }, { passive: true });
    galleryMain.addEventListener('touchend', (e) => {
        if (touchStartX === null) return;
        const deltaX = e.changedTouches[0].clientX - touchStartX;
        if (Math.abs(deltaX) > 40) {
            showImage(deltaX < 0 ? currentIndex + 1 : currentIndex - 1);
        }
        touchStartX = null;
    }, { passive: true });
</script>
@endif
@endpush
@endsection