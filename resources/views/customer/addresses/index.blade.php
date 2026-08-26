@extends('layouts.app')

@section('title', 'Buku Alamat')

@section('content')
<div class="mx-auto max-w-5xl px-4 sm:px-6 lg:px-8 py-10">
    <div class="flex items-center justify-between">
        <div>
            <h1 class="text-2xl font-extrabold tracking-tight text-slate-900">Buku Alamat</h1>
            <p class="mt-1 text-sm text-slate-500">Kelola alamat pengiriman untuk checkout.</p>
        </div>
        <a href="{{ route('dashboard') }}" class="text-sm font-semibold text-[#06538b] hover:text-[#1a738c]">Kembali</a>
    </div>

    <div class="mt-8 grid gap-8 lg:grid-cols-2">
        <div>
            <h2 class="font-semibold text-slate-900">Alamat Tersimpan</h2>
            <div class="mt-4 space-y-4">
                @forelse ($addresses as $address)
                    <div class="rounded-2xl border border-slate-200 bg-white p-5">
                        <div class="flex items-start justify-between">
                            <div>
                                <div class="flex items-center gap-2">
                                    <p class="font-semibold text-slate-900">{{ $address->recipient_name }}</p>
                                    @if ($address->is_primary)
                                        <span class="inline-flex rounded-full bg-[#06538b]/10 px-2 py-0.5 text-xs font-semibold text-[#1a738c]">Utama</span>
                                    @endif
                                </div>
                                <p class="mt-1 text-sm text-slate-500">{{ $address->phone }}</p>
                                <p class="mt-2 text-sm text-slate-500">{{ $address->detail_address }}</p>
                                <p class="mt-1 text-xs text-slate-500">
                                    {{ $address->district_name }}, {{ $address->city_name }}, {{ $address->province_name }}
                                    @if ($address->postal_code) · {{ $address->postal_code }} @endif
                                </p>
                            </div>
                        </div>
                        <div class="mt-4 flex gap-4">
                            <button type="button"
                                class="edit-address text-sm font-semibold text-[#06538b] hover:text-[#1a738c]"
                                data-id="{{ $address->id }}"
                                data-recipient_name="{{ $address->recipient_name }}"
                                data-phone="{{ $address->phone }}"
                                data-destination_id="{{ $address->destination_id }}"
                                data-province_name="{{ $address->province_name }}"
                                data-city_name="{{ $address->city_name }}"
                                data-district_name="{{ $address->district_name }}"
                                data-search_label="{{ $address->district_name }}, {{ $address->city_name }}, {{ $address->province_name }}"
                                data-detail_address="{{ $address->detail_address }}"
                                data-postal_code="{{ $address->postal_code }}"
                                data-is_primary="{{ $address->is_primary ? 1 : 0 }}">
                                Edit
                            </button>
                            <form method="POST" action="{{ route('customer.addresses.destroy', $address) }}"
                                onsubmit="return confirm('Hapus alamat ini?')">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="text-sm font-semibold text-red-600 hover:text-red-700">Hapus</button>
                            </form>
                        </div>
                    </div>
                @empty
                    <div class="rounded-2xl border border-dashed border-slate-300 bg-white p-8 text-center text-sm text-slate-500">
                        Belum ada alamat tersimpan.
                    </div>
                @endforelse
            </div>
        </div>

        <div>
            <h2 class="font-semibold text-slate-900" id="form-title">Tambah Alamat</h2>
            <form method="POST" action="{{ route('customer.addresses.store') }}" id="address-form"
                class="mt-4 space-y-4 rounded-2xl border border-slate-200 bg-white p-5">
                @csrf
                <input type="hidden" name="_method" id="address-method" value="POST">

                <div>
                    <label for="recipient_name" class="block text-sm font-medium text-slate-600">Nama Penerima</label>
                    <input id="recipient_name" type="text" name="recipient_name" value="{{ old('recipient_name') }}" required
                        class="mt-1 block w-full rounded-xl border border-slate-300 bg-slate-50 px-3 py-2 text-sm text-slate-900 placeholder-slate-500 transition focus:border-[#06538b] focus:bg-white focus:ring-2 focus:ring-[#06538b]/10">
                    @error('recipient_name') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
                </div>

                <div>
                    <label for="phone" class="block text-sm font-medium text-slate-600">No. HP</label>
                    <input id="phone" type="text" name="phone" value="{{ old('phone') }}" placeholder="08xxxxxxxxxx" required
                        class="mt-1 block w-full rounded-xl border border-slate-300 bg-slate-50 px-3 py-2 text-sm text-slate-900 placeholder-slate-500 transition focus:border-[#06538b] focus:bg-white focus:ring-2 focus:ring-[#06538b]/10">
                    @error('phone') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
                </div>

                <div class="relative">
                    <label for="destination_search" class="block text-sm font-medium text-slate-600">Cari Destinasi <span class="text-slate-500">(kecamatan / kota / provinsi)</span></label>
                    <input id="destination_search" type="text" autocomplete="off" placeholder="Contoh: Selaparang atau Kebayoran"
                        class="mt-1 block w-full rounded-xl border border-slate-300 bg-slate-50 px-3 py-2 text-sm text-slate-900 placeholder-slate-500 transition focus:border-[#06538b] focus:bg-white focus:ring-2 focus:ring-[#06538b]/10">
                    <ul id="destination_results"
                        class="absolute z-10 mt-1 hidden max-h-60 w-full overflow-y-auto rounded-xl border border-slate-300 bg-white shadow-lg"></ul>

                    <p id="destination_status" class="mt-1 hidden text-xs text-red-600"></p>
                    <div id="destination_summary" class="mt-1 hidden text-xs text-emerald-600"></div>

                    <input type="hidden" name="destination_id" value="{{ old('destination_id') }}">
                    <input type="hidden" name="province_name" value="{{ old('province_name') }}">
                    <input type="hidden" name="city_name" value="{{ old('city_name') }}">
                    <input type="hidden" name="district_name" value="{{ old('district_name') }}">
                    @error('destination_id') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
                </div>

                <div>
                    <label for="detail_address" class="block text-sm font-medium text-slate-600">Detail Alamat</label>
                    <textarea id="detail_address" name="detail_address" rows="3" placeholder="Nama jalan, nomor rumah, patokan..." required
                        class="mt-1 block w-full rounded-xl border border-slate-300 bg-slate-50 px-3 py-2 text-sm text-slate-900 placeholder-slate-500 transition focus:border-[#06538b] focus:bg-white focus:ring-2 focus:ring-[#06538b]/10">{{ old('detail_address') }}</textarea>
                    @error('detail_address') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
                </div>

                <div>
                    <label for="postal_code" class="block text-sm font-medium text-slate-600">Kode Pos <span class="text-slate-500">(opsional)</span></label>
                    <input id="postal_code" type="text" name="postal_code" value="{{ old('postal_code') }}" maxlength="10"
                        class="mt-1 block w-full rounded-xl border border-slate-300 bg-slate-50 px-3 py-2 text-sm text-slate-900 placeholder-slate-500 transition focus:border-[#06538b] focus:bg-white focus:ring-2 focus:ring-[#06538b]/10">
                    @error('postal_code') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
                </div>

                <label class="flex items-center gap-2 text-sm text-slate-600">
                    <input type="checkbox" name="is_primary" value="1" id="is_primary"
                        class="rounded border-slate-300 text-[#06538b] focus:ring-[#06538b]" @checked(old('is_primary'))>
                    Jadikan alamat utama
                </label>

                <div class="flex gap-3 pt-1">
                    <button type="submit" id="form-submit"
                        class="inline-flex items-center gap-2 rounded-lg bg-[#06538b] px-6 py-2.5 text-sm font-medium text-white shadow-sm transition-all duration-200 hover:bg-[#1a738c] focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-[#06538b]">Simpan Alamat</button>
                    <button type="button" id="form-reset"
                        class="hidden inline-flex items-center gap-2 rounded-xl border border-slate-300 px-6 py-2.5 text-sm font-semibold text-slate-700 transition hover:bg-slate-100">Batal</button>
                </div>
            </form>
        </div>
    </div>
</div>

@push('scripts')
<script>
    const searchInput = document.getElementById('destination_search');
    const resultsBox = document.getElementById('destination_results');
    const statusEl = document.getElementById('destination_status');
    const summaryEl = document.getElementById('destination_summary');

    const hiddenDestinationId = document.querySelector('[name="destination_id"]');
    const hiddenProvinceName = document.querySelector('[name="province_name"]');
    const hiddenCityName = document.querySelector('[name="city_name"]');
    const hiddenDistrictName = document.querySelector('[name="district_name"]');

    let destinations = [];
    let debounceTimer = null;

    function setSelection(row) {
        hiddenDestinationId.value = row.id;
        hiddenProvinceName.value = row.province_name;
        hiddenCityName.value = row.city_name;
        hiddenDistrictName.value = row.district_name;
        summaryEl.textContent = row.label;
        summaryEl.classList.remove('hidden');
    }

    function clearSelection() {
        hiddenDestinationId.value = '';
        hiddenProvinceName.value = '';
        hiddenCityName.value = '';
        hiddenDistrictName.value = '';
        summaryEl.classList.add('hidden');
    }

    function hideResults() {
        resultsBox.innerHTML = '';
        resultsBox.classList.add('hidden');
    }

    function renderResults(rows) {
        resultsBox.innerHTML = rows.map((row, index) =>
            `<li><button type="button" data-index="${index}" class="block w-full px-4 py-2 text-left text-sm text-slate-800 hover:bg-slate-100">${row.label}</button></li>`
        ).join('');
        resultsBox.classList.toggle('hidden', rows.length === 0);
    }

    async function fetchDestinations(keyword) {
        statusEl.textContent = 'Mencari destinasi...';
        statusEl.classList.remove('hidden');

        try {
            const res = await fetch(`/api/shipping/destinations?search=${encodeURIComponent(keyword)}`);

            if (!res.ok) throw new Error('failed');

            statusEl.classList.add('hidden');
            return (await res.json()).data ?? [];
        } catch (e) {
            statusEl.textContent = 'Gagal memuat destinasi. Coba lagi.';
            return [];
        }
    }

    searchInput.addEventListener('input', (e) => {
        clearSelection();
        hideResults();
        clearTimeout(debounceTimer);

        const keyword = e.target.value.trim();
        if (keyword.length < 3) {
            statusEl.classList.add('hidden');
            return;
        }

        debounceTimer = setTimeout(async () => {
            destinations = await fetchDestinations(keyword);

            if (destinations.length === 0 && !statusEl.textContent.includes('Gagal')) {
                statusEl.textContent = 'Destinasi tidak ditemukan.';
                statusEl.classList.remove('hidden');
            } else {
                renderResults(destinations);
            }
        }, 300);
    });

    resultsBox.addEventListener('click', (e) => {
        const button = e.target.closest('button[data-index]');
        if (!button) return;

        const row = destinations[button.dataset.index];
        if (!row) return;

        searchInput.value = row.label;
        setSelection(row);
        hideResults();
    });

    document.addEventListener('click', (e) => {
        if (!resultsBox.contains(e.target) && e.target !== searchInput) hideResults();
    });

    const form = document.getElementById('address-form');
    const methodInput = document.getElementById('address-method');
    const title = document.getElementById('form-title');
    const submit = document.getElementById('form-submit');
    const reset = document.getElementById('form-reset');

    function setFormEditing(state) {
        title.textContent = state ? 'Edit Alamat' : 'Tambah Alamat';
        submit.textContent = state ? 'Simpan Perubahan' : 'Simpan Alamat';
        reset.classList.toggle('hidden', !state);
    }

    function fillForm(data) {
        methodInput.value = 'PUT';
        form.action = `/customer/addresses/${data.id}`;
        document.getElementById('recipient_name').value = data.recipient_name;
        document.getElementById('phone').value = data.phone;
        document.getElementById('detail_address').value = data.detail_address;
        document.getElementById('postal_code').value = data.postal_code;
        document.getElementById('is_primary').checked = data.is_primary == 1;
        searchInput.value = data.search_label;
        setSelection({
            id: data.destination_id,
            province_name: data.province_name,
            city_name: data.city_name,
            district_name: data.district_name,
            label: data.search_label,
        });
        setFormEditing(true);
        window.scrollTo({ top: 0, behavior: 'smooth' });
    }

    function resetForm() {
        methodInput.value = 'POST';
        form.action = '{{ route("customer.addresses.store") }}';
        form.reset();
        clearSelection();
        hideResults();
        statusEl.classList.add('hidden');
        setFormEditing(false);
    }

    document.querySelectorAll('.edit-address').forEach(btn => {
        btn.addEventListener('click', () => fillForm(btn.dataset));
    });
    reset.addEventListener('click', resetForm);
</script>
@endpush
@endsection