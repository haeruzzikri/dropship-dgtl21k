@extends('admin.layouts.app')

@section('title', $product->exists ? 'Edit Produk' : 'Tambah Produk')

@section('content')
<div class="max-w-2xl">
    <a href="{{ route('admin.products.index') }}" class="inline-flex items-center gap-1 text-sm font-semibold text-[#06538b] hover:text-[#1a738c]">
        <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M10.5 19.5L3 12m0 0l7.5-7.5M3 12h18"/></svg>
        Kembali
    </a>
    <h1 class="mt-2 text-2xl font-extrabold tracking-tight text-slate-900">{{ $product->exists ? 'Edit Produk' : 'Tambah Produk' }}</h1>

    <form method="POST" action="{{ $product->exists ? route('admin.products.update', $product) : route('admin.products.store') }}"
        enctype="multipart/form-data" class="mt-6 space-y-5 rounded-2xl border border-slate-200 bg-white p-6 shadow-sm">
        @csrf
        @if ($product->exists)
            @method('PUT')
        @endif

        <div>
            <label for="title" class="block text-sm font-medium text-slate-700">Judul Produk</label>
            <input id="title" type="text" name="title" value="{{ old('title', $product->title) }}" required
                class="mt-1 block w-full rounded-xl border border-slate-300 px-3 py-2 text-sm transition focus:border-[#06538b] focus:ring-2 focus:ring-[#06538b]/10">
            @error('title') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
        </div>

        <div>
            <label for="slug" class="block text-sm font-medium text-slate-700">Slug <span class="text-slate-400">(opsional)</span></label>
            <input id="slug" type="text" name="slug" value="{{ old('slug', $product->slug) }}" placeholder="Dibuat otomatis dari judul"
                class="mt-1 block w-full rounded-xl border border-slate-300 px-3 py-2 text-sm transition focus:border-[#06538b] focus:ring-2 focus:ring-[#06538b]/10">
            @error('slug') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
        </div>

        <div>
            <label for="description" class="block text-sm font-medium text-slate-700">Deskripsi</label>
            <textarea id="description" name="description" rows="5" required
                class="mt-1 block w-full rounded-xl border border-slate-300 px-3 py-2 text-sm transition focus:border-[#06538b] focus:ring-2 focus:ring-[#06538b]/10">{{ old('description', $product->description) }}</textarea>
            @error('description') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
        </div>

        <div>
            <label for="type" class="block text-sm font-medium text-slate-700">Tipe Produk</label>
            <select id="type" name="type"
                class="mt-1 block w-full rounded-xl border border-slate-300 px-3 py-2 text-sm transition focus:border-[#06538b] focus:ring-2 focus:ring-[#06538b]/10">
                <option value="physical" @selected(old('type', $product->type ?? 'physical') === 'physical')>Fisik (dikirim kurir)</option>
                <option value="digital_instant" @selected(old('type', $product->type) === 'digital_instant')>Digital Instan (link download otomatis)</option>
                <option value="digital_manual" @selected(old('type', $product->type) === 'digital_manual')>Digital Manual (kredensial dikirim admin)</option>
            </select>
            @error('type') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
        </div>

        <div id="digital-file-url-wrapper" class="hidden">
            <label for="digital_file_url" class="block text-sm font-medium text-slate-700">Link Download (URL)</label>
            <input id="digital_file_url" type="url" name="digital_file_url"
                value="{{ old('digital_file_url', $product->digital_file_url) }}" placeholder="https://example.com/file.zip"
                class="mt-1 block w-full rounded-xl border border-slate-300 px-3 py-2 text-sm transition focus:border-[#06538b] focus:ring-2 focus:ring-[#06538b]/10">
            <p class="mt-1 text-xs text-slate-400">Tautan file yang dapat diunduh pembeli setelah pembayaran.</p>
            @error('digital_file_url') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
        </div>

        <div class="grid gap-5 sm:grid-cols-2">
            <div>
                <label for="category_id" class="block text-sm font-medium text-slate-700">Kategori <span class="text-slate-400">(opsional)</span></label>
                <select id="category_id" name="category_id"
                    class="mt-1 block w-full rounded-xl border border-slate-300 px-3 py-2 text-sm transition focus:border-[#06538b] focus:ring-2 focus:ring-[#06538b]/10">
                    <option value="">— Tanpa Kategori —</option>
                    @foreach ($categories as $category)
                        <option value="{{ $category->id }}" @selected(old('category_id', $product->category_id) == $category->id)>{{ $category->name }}</option>
                    @endforeach
                </select>
                @error('category_id') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
            </div>
            <div>
                <label for="price" class="block text-sm font-medium text-slate-700">Harga Jual (Rp)</label>
                <input id="price" type="number" step="0.01" min="0" name="price" value="{{ old('price', $product->price) }}" required
                    class="mt-1 block w-full rounded-xl border border-slate-300 px-3 py-2 text-sm transition focus:border-[#06538b] focus:ring-2 focus:ring-[#06538b]/10">
                @error('price') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
            </div>
            <div>
                <label for="original_price" class="block text-sm font-medium text-slate-700">Harga Asli (Rp) <span class="text-slate-400">(opsional)</span></label>
                <input id="original_price" type="number" step="0.01" min="0" name="original_price" value="{{ old('original_price', $product->original_price) }}"
                    class="mt-1 block w-full rounded-xl border border-slate-300 px-3 py-2 text-sm transition focus:border-[#06538b] focus:ring-2 focus:ring-[#06538b]/10">
                @error('original_price') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
            </div>
            <div>
                <label for="stock" class="block text-sm font-medium text-slate-700">Stok</label>
                <input id="stock" type="number" min="0" name="stock" value="{{ old('stock', $product->stock) }}" required
                    class="mt-1 block w-full rounded-xl border border-slate-300 px-3 py-2 text-sm transition focus:border-[#06538b] focus:ring-2 focus:ring-[#06538b]/10">
                @error('stock') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
            </div>
            <div>
                <label for="weight_grams" class="block text-sm font-medium text-slate-700">Berat (gram)</label>
                <input id="weight_grams" type="number" min="1" name="weight_grams" value="{{ old('weight_grams', $product->weight_grams) }}" required
                    class="mt-1 block w-full rounded-xl border border-slate-300 px-3 py-2 text-sm transition focus:border-[#06538b] focus:ring-2 focus:ring-[#06538b]/10">
                @error('weight_grams') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
            </div>
        </div>

        <div class="relative">
            <label for="origin_search" class="block text-sm font-medium text-slate-700">Origin Supplier <span class="text-slate-400">(opsional)</span></label>
            <input id="origin_search" type="text" autocomplete="off" placeholder="Contoh: Selaparang atau Bandung"
                value="{{ old('origin_label', $product->exists ? $product->origin_label : '') }}"
                class="mt-1 block w-full rounded-xl border border-slate-300 px-3 py-2 text-sm transition focus:border-[#06538b] focus:ring-2 focus:ring-[#06538b]/10">
            <ul id="origin_results"
                class="absolute z-10 mt-1 hidden max-h-60 w-full overflow-y-auto rounded-lg border border-slate-200 bg-white shadow-lg"></ul>

            <p id="origin_status" class="mt-1 hidden text-xs text-red-600"></p>
            <div id="origin_summary" class="mt-1 hidden text-xs text-emerald-600"></div>
            <p class="mt-1 text-xs text-slate-400">Kosongkan untuk memakai origin default toko.</p>

            <input type="hidden" name="origin_destination_id" value="{{ old('origin_destination_id', $product->exists ? $product->origin_destination_id : '') }}">
            <input type="hidden" name="origin_label" value="{{ old('origin_label', $product->exists ? $product->origin_label : '') }}">
            @error('origin_destination_id') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
        </div>

        <div>
            <label for="images" class="block text-sm font-medium text-slate-700">Gambar Produk <span class="text-slate-400">(maks. 4 — gambar pertama menjadi gambar utama)</span></label>

            @php
                $existingImages = $product->exists ? $product->gallery : collect();
                $slotsLeft = max(0, 4 - $existingImages->count());
            @endphp

            @if ($existingImages->isNotEmpty())
                <div class="mt-2 flex flex-wrap gap-3" id="gallery-preview">
                    @foreach ($existingImages as $item)
                        <div class="group relative">
                            <img loading="lazy" width="96" height="96" src="{{ $item->url }}" alt="Gambar {{ $loop->index + 1 }}"
                                class="h-24 w-24 rounded-xl border border-slate-200 object-cover">
                            <span class="absolute left-1 top-1 inline-flex rounded-md bg-slate-900/70 px-1.5 py-0.5 text-[10px] font-semibold text-white">
                                {{ $loop->first ? 'Utama' : '#'.$loop->index + 1 }}
                            </span>
                            {{-- Tombol di luar <form> utama: HTML melarang form bersarang. --}}
                            <button type="button" data-delete-url="{{ route('admin.products.images.destroy', [$product, $item]) }}"
                                aria-label="Hapus gambar"
                                class="absolute -right-2 -top-2 inline-flex h-6 w-6 items-center justify-center rounded-full bg-red-600 text-white shadow-sm hover:bg-red-500">
                                <svg class="h-3.5 w-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/></svg>
                            </button>
                        </div>
                    @endforeach
                </div>
            @endif

            @if ($slotsLeft > 0)
                <input id="images" type="file" name="images[]" accept="image/*" multiple
                    data-max-slots="{{ $slotsLeft }}"
                    class="mt-2 block w-full text-sm text-slate-500 file:mr-3 file:rounded-lg file:border-0 file:bg-[#06538b]/10 file:px-4 file:py-2 file:text-sm file:font-semibold file:text-[#1a738c] hover:file:bg-[#06538b]/10">
                <p class="mt-1 text-xs text-slate-400">Pilih hingga {{ $slotsLeft }} gambar sekaligus (JPEG/PNG/WebP, maks. 2MB per gambar).</p>
            @else
                <p class="mt-2 text-xs text-slate-400">Galeri penuh (4/4). Hapus salah satu gambar untuk menambah yang baru.</p>
            @endif
            @error('images') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
            @error('images.*') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
        </div>

        <label class="flex items-center gap-2 text-sm text-slate-700">
            <input type="checkbox" name="is_active" value="1"
                class="rounded border-slate-300 text-[#06538b] focus:ring-[#06538b]"
                @checked(old('is_active', $product->is_active))>
            Produk aktif (tampil di katalog)
        </label>

        <div class="flex gap-3 pt-2">
            <button type="submit"
                class="inline-flex items-center gap-2 rounded-lg bg-[#06538b] px-6 py-2.5 text-sm font-semibold text-white shadow-sm hover:bg-[#1a738c]">
                <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M15.2 3a2 2 0 011.4.6l3.8 3.8a2 2 0 01.6 1.4v10.7a2 2 0 01-2 2H5a2 2 0 01-2-2V5a2 2 0 012-2h10.2z"/><path stroke-linecap="round" stroke-linejoin="round" d="M17 21v-7a1 1 0 00-1-1H8a1 1 0 00-1 1v7M7 3v4a1 1 0 001 1h7"/></svg>
                {{ $product->exists ? 'Simpan Perubahan' : 'Simpan Produk' }}
            </button>
            <a href="{{ route('admin.products.index') }}"
                class="inline-flex items-center gap-2 rounded-xl border border-slate-300 px-6 py-2.5 text-sm font-semibold text-slate-700 hover:bg-slate-50">
                <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/></svg>
                Batal
            </a>
        </div>
    </form>

    {{-- Form eksternal untuk hapus gambar galeri (tidak boleh nested di dalam form utama). --}}
    <form method="POST" action="#" id="image-delete-form" class="hidden">
        @csrf
        @method('DELETE')
    </form>
</div>

@push('scripts')
<script>
    // Tampilkan input Link Download hanya untuk tipe digital_instant.
    const typeSelect = document.getElementById('type');
    const digitalFileWrapper = document.getElementById('digital-file-url-wrapper');
    const digitalFileInput = document.getElementById('digital_file_url');

    const toggleDigitalUrl = () => {
        const isInstant = typeSelect.value === 'digital_instant';
        digitalFileWrapper.classList.toggle('hidden', !isInstant);
        digitalFileInput.required = isInstant;
    };

    typeSelect.addEventListener('change', toggleDigitalUrl);
    toggleDigitalUrl();

    const originSearch = document.getElementById('origin_search');
    const originResults = document.getElementById('origin_results');
    const originStatus = document.getElementById('origin_status');
    const originSummary = document.getElementById('origin_summary');

    const hiddenOriginId = document.querySelector('[name="origin_destination_id"]');
    const hiddenOriginLabel = document.querySelector('[name="origin_label"]');

    let origins = [];
    let originDebounce = null;

    // Tampilkan ringkasan bila form dibuka dengan origin tersimpan (mode edit).
    if (hiddenOriginId.value) {
        showOriginSummary();
    }

    function showOriginSummary() {
        originSummary.textContent = `${hiddenOriginLabel.value || 'Destinasi'} · ID ${hiddenOriginId.value}`;
        originSummary.classList.remove('hidden');
    }

    function setOriginSelection(row) {
        hiddenOriginId.value = row.id;
        hiddenOriginLabel.value = row.city_name || row.label;
        showOriginSummary();
    }

    function clearOriginSelection() {
        hiddenOriginId.value = '';
        hiddenOriginLabel.value = '';
        originSummary.classList.add('hidden');
    }

    function hideOriginResults() {
        originResults.innerHTML = '';
        originResults.classList.add('hidden');
    }

    function renderOriginResults(rows) {
        originResults.innerHTML = rows.map((row, index) =>
            `<li><button type="button" data-index="${index}" class="block w-full px-4 py-2 text-left text-sm text-slate-700 hover:bg-[#06538b]/10">${row.label}</button></li>`
        ).join('');
        originResults.classList.toggle('hidden', rows.length === 0);
    }

    async function fetchOrigins(keyword) {
        originStatus.textContent = 'Mencari destinasi...';
        originStatus.classList.remove('hidden');

        try {
            const res = await fetch(`/api/shipping/destinations?search=${encodeURIComponent(keyword)}`);

            if (!res.ok) throw new Error('failed');

            originStatus.classList.add('hidden');
            return (await res.json()).data ?? [];
        } catch (e) {
            originStatus.textContent = 'Gagal memuat destinasi. Coba lagi.';
            return [];
        }
    }

    originSearch.addEventListener('input', (e) => {
        clearOriginSelection();
        hideOriginResults();
        clearTimeout(originDebounce);

        const keyword = e.target.value.trim();
        if (keyword.length < 3) {
            originStatus.classList.add('hidden');
            return;
        }

        originDebounce = setTimeout(async () => {
            origins = await fetchOrigins(keyword);

            if (origins.length === 0 && !originStatus.textContent.includes('Gagal')) {
                originStatus.textContent = 'Destinasi tidak ditemukan.';
                originStatus.classList.remove('hidden');
            } else {
                renderOriginResults(origins);
            }
        }, 300);
    });

    originResults.addEventListener('click', (e) => {
        const button = e.target.closest('button[data-index]');
        if (!button) return;

        const row = origins[button.dataset.index];
        if (!row) return;

        originSearch.value = row.city_name || row.label;
        setOriginSelection(row);
        hideOriginResults();
    });

    document.addEventListener('click', (e) => {
        if (!originResults.contains(e.target) && e.target !== originSearch) hideOriginResults();
    });

    // Hapus gambar galeri via form eksternal.
    const imageDeleteForm = document.getElementById('image-delete-form');

    document.querySelectorAll('[data-delete-url]').forEach((button) => {
        button.addEventListener('click', () => {
            if (!confirm('Hapus gambar ini?')) return;

            imageDeleteForm.action = button.dataset.deleteUrl;
            imageDeleteForm.submit();
        });
    });
</script>
@endpush
@endsection