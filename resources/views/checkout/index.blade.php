@extends('layouts.app')

@section('title', 'Checkout')

@section('content')
<div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8 py-10">
    <div class="flex items-center justify-between">
        <div>
            <h1 class="text-2xl font-extrabold tracking-tight text-slate-900">Checkout</h1>
            <p class="mt-1 text-sm text-slate-500">Pilih alamat dan kode promo (jika ada).</p>
        </div>
        <a href="{{ route('cart.index') }}" class="text-sm font-semibold text-[#06538b] hover:text-[#1a738c]">Kembali ke Keranjang</a>
    </div>

    <form id="checkout-form" method="POST" action="{{ route('checkout.store') }}" class="mt-8 grid gap-8 lg:grid-cols-3">
        @csrf

        <div class="space-y-6 lg:col-span-2">
            @if ($errors->any())
                <div class="rounded-lg bg-red-50 border border-red-200 px-4 py-3 text-sm text-red-700">
                    <ul class="list-disc space-y-1 pl-4">
                        @foreach ($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            @if ($isPureDigital)
                <div class="rounded-2xl border border-emerald-200 bg-emerald-50 p-6">
                    <h2 class="font-semibold text-slate-900">Produk Digital — Tanpa Pengiriman</h2>
                    <p class="mt-2 text-sm text-slate-600">
                        Keranjang Anda hanya berisi produk digital, sehingga bebas biaya kirim.
                        Link download / kredensial dapat diakses dari halaman detail pesanan setelah pembayaran.
                    </p>
                </div>
            @else
            <div class="rounded-2xl border border-slate-200 bg-white p-6">
                <h2 class="font-semibold text-slate-900">1. Alamat Pengiriman</h2>
                @if ($addresses->isEmpty())
                    <div class="mt-4 rounded-lg bg-amber-50 border border-amber-200 px-4 py-3 text-sm text-amber-700">
                        Anda belum memiliki alamat.
                        <a href="{{ route('customer.addresses.index') }}" class="font-semibold underline">Tambah alamat</a>.
                    </div>
                @else
                    <div class="mt-4 space-y-3">
                        @foreach ($addresses as $address)
                            <label class="flex cursor-pointer items-start gap-3 rounded-xl border border-slate-200 p-4 has-[:checked]:border-[#06538b] has-[:checked]:bg-[#06538b]/10">
                                <input type="radio" name="address_id" value="{{ $address->id }}" required
                                    class="mt-1 text-[#06538b] focus:ring-[#06538b]"
                                    data-destination-id="{{ $address->destination_id }}"
                                    @checked($loop->first || old('address_id') == $address->id)>
                                <span class="text-sm">
                                    <span class="font-semibold text-slate-900">{{ $address->recipient_name }}</span>
                                    @if ($address->is_primary)
                                        <span class="ml-1 inline-flex rounded-full bg-[#06538b]/10 px-2 py-0.5 text-xs font-semibold text-[#1a738c]">Utama</span>
                                    @endif
                                    <span class="mt-1 block text-slate-500">{{ $address->phone }}</span>
                                    <span class="mt-1 block text-slate-500">{{ $address->detail_address }}</span>
                                    <span class="mt-1 block text-slate-500">
                                        {{ $address->district_name }}, {{ $address->city_name }},
                                        {{ $address->province_name }}
                                        @if ($address->postal_code) · {{ $address->postal_code }} @endif
                                    </span>
                                </span>
                            </label>
                        @endforeach
                    </div>
                @endif
            </div>

            <div class="rounded-2xl border border-slate-200 bg-white p-6">
                <h2 class="font-semibold text-slate-900">2. Ongkos Kirim</h2>
                <p class="mt-1 text-sm text-slate-500">Ongkos kirim dihitung otomatis berdasarkan alamat tujuan Anda.</p>

                @php
                    $physicalItems = $items->filter(fn ($item) => ! $item->product->isDigital());
                    $digitalItems = $items->filter(fn ($item) => $item->product->isDigital());
                @endphp
                @if ($physicalItems->isNotEmpty() && $digitalItems->isNotEmpty())
                    {{-- Keranjang campuran: jelaskan bahwa produk digital tidak ikut dihitung ongkir. --}}
                    <div class="mt-3 rounded-lg bg-[#06538b]/10 px-4 py-3 text-xs text-[#1a738c]">
                        Pesanan Anda berisi <span class="font-semibold">{{ $digitalItems->count() }} produk digital</span>
                        ({{ $digitalItems->pluck('product.title')->implode(', ') }}) yang bebas ongkir —
                        kredensial/link download dikirim ke halaman detail pesanan.
                    </div>
                @endif
                @if ($physicalItems->isNotEmpty())
                    <div class="mt-3 rounded-lg bg-[#06538b]/10 p-4 text-sm text-[#06538b]">
                        <p class="font-semibold">Ongkos kirim berlaku untuk produk fisik berikut:</p>
                        <ul class="ml-4 mt-1 list-disc space-y-0.5">
                            @foreach ($physicalItems as $item)
                                <li>{{ $item->product->title }} ({{ $item->quantity }}x)</li>
                            @endforeach
                        </ul>
                    </div>
                @endif

                <p id="standard-status" class="mt-1 hidden text-xs text-slate-500"></p>

                @php
                    // Tampilkan nama layanan generik tanpa brand ekspedisi.
                    $genericShipping = function (?array $option): string {
                        if (! $option) {
                            return '—';
                        }

                        $services = strtoupper(collect($option['packages'] ?? [])->pluck('service')->implode(' '));
                        $name = match (true) {
                            str_contains($services, 'YES') || str_contains($services, 'BEST') => 'Instan/Next Day',
                            str_contains($services, 'REG') => 'Reguler',
                            str_contains($services, 'ECO') || str_contains($services, 'CTC') => 'Hemat',
                            default => '',
                        };

                        $etd = collect($option['packages'] ?? [])->pluck('etd')
                            ->filter()
                            ->map(fn ($value) => trim(str_ireplace('hari', '', (string) $value)))
                            ->unique()
                            ->implode(', ');

                        $label = trim($name.($etd !== '' ? " ({$etd} Hari)" : ''));

                        return $label !== '' ? $label : 'Tersedia';
                    };
                @endphp
                <div id="shipping-options" class="mt-4 space-y-3">
                    @foreach (['hemat' => 'Pengiriman Hemat', 'reguler' => 'Pengiriman Reguler'] as $level => $title)
                        <label class="flex cursor-pointer items-start gap-3 rounded-xl border border-slate-200 p-4 transition has-[:checked]:border-[#06538b] has-[:checked]:bg-[#06538b]/10">
                            <input id="shipping-radio-{{ $level }}" type="radio" name="shipping_level" value="{{ $level }}"
                                class="mt-1 text-[#06538b] focus:ring-[#06538b]"
                                @checked(old('shipping_level', 'hemat') === $level)
                                @disabled(! $shippingOptions)>
                            <span class="flex w-full items-center justify-between gap-3">
                                <span>
                                    <span class="block text-sm font-semibold text-slate-900">{{ $title }}</span>
                                    <span id="shipping-label-{{ $level }}" class="mt-0.5 block text-xs text-slate-500">
                                        {{ $genericShipping($shippingOptions[$level] ?? null) }}
                                    </span>
                                </span>
                                <span id="shipping-fee-{{ $level }}" class="shrink-0 text-sm font-bold text-slate-900">
                                    {{ isset($shippingOptions[$level]['fee']) ? 'Rp '.number_format($shippingOptions[$level]['fee'], 0, ',', '.') : '—' }}
                                </span>
                            </span>
                        </label>
                    @endforeach
                </div>
            </div>
            @endif

            <div class="rounded-2xl border border-slate-200 bg-white p-6">
                <h2 class="font-semibold text-slate-900">3. Kode Promo <span class="text-xs font-normal text-slate-500">(opsional)</span></h2>
                <div class="mt-4 flex gap-3">
                    <label for="discount_code" class="sr-only">Kode Promo</label>
                    <input type="text" id="discount_code" name="discount_code" value="{{ old('discount_code') }}" placeholder="Masukkan kode promo"
                        class="block w-full rounded-xl border border-slate-300 bg-slate-50 px-3 py-2 text-sm text-slate-900 placeholder-slate-500 transition focus:border-[#06538b] focus:bg-white focus:ring-2 focus:ring-[#06538b]/10">
                </div>
            </div>
        </div>

        <div class="h-fit rounded-2xl border border-slate-200 bg-white p-6">
            <h2 class="text-base font-extrabold tracking-tight text-slate-900">Ringkasan Pesanan</h2>
            <div class="mt-4 space-y-3">
                @foreach ($items as $item)
                    <div class="flex items-center justify-between gap-3 text-sm">
                        <span class="min-w-0 truncate text-slate-500">{{ $item->product->title }} <span class="text-slate-500">x{{ $item->quantity }}</span></span>
                        <span class="shrink-0 font-medium text-slate-900">Rp {{ number_format($item->subtotal(), 0, ',', '.') }}</span>
                    </div>
                @endforeach
            </div>

            <dl class="mt-5 space-y-2.5 border-t border-slate-200 pt-4 text-sm">
                <div class="flex justify-between">
                    <dt class="text-slate-500">Subtotal Produk</dt>
                    <dd class="font-semibold text-slate-900">Rp {{ number_format($totalProductAmount, 0, ',', '.') }}</dd>
                </div>
                @if (! $isPureDigital)
                <div class="flex justify-between">
                    <dt class="text-slate-500">Total Berat</dt>
                    <dd class="font-medium text-slate-600">{{ number_format($totalWeight) }} g</dd>
                </div>
                @endif
                <div class="flex justify-between border-t border-slate-200/80 pt-2.5">
                    <dt id="summary-shipping-label" class="text-slate-500">Ongkos Kirim</dt>
                    <dd id="summary-shipping" class="font-medium {{ $isPureDigital ? 'text-emerald-600' : 'text-slate-900' }}">{{ $isPureDigital ? 'Gratis' : '—' }}</dd>
                </div>
                <div class="flex justify-between">
                    <dt class="text-slate-500">Diskon Promo</dt>
                    <dd id="summary-discount" class="font-medium text-emerald-600">—</dd>
                </div>
            </dl>

            <div class="mt-4 flex justify-between rounded-xl border border-emerald-200/70 bg-emerald-50 px-4 py-3">
                <dt class="self-center text-sm font-bold text-slate-900">Total Pembayaran</dt>
                <dd id="summary-total" class="text-lg font-extrabold text-slate-900">Rp {{ number_format($totalProductAmount, 0, ',', '.') }}</dd>
            </div>

            <!-- EKSTREM FIX: Catatan Pesanan dipindahkan tepat di atas tombol submit agar pasti DI DALAM <form> utama -->
            <div class="mt-6">
                <label for="customer_note" class="block text-sm font-semibold text-slate-900 mb-2">Catatan Pesanan (Opsional)</label>
                <textarea id="customer_note" name="customer_note" rows="3" class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm text-slate-900 placeholder-slate-400 focus:border-[#06538b] focus:ring-2 focus:ring-[#06538b]/10"
                    placeholder="Contoh: Nomor HP untuk isi pulsa atau catatan khusus lainnya">{{ old('customer_note') }}</textarea>
                <p class="text-xs text-slate-500 mt-1">Gunakan untuk menaruh nomor HP (misal: isi pulsa/masa aktif) atau catatan khusus lainnya. Data Anda kami jamin keamanannya.</p>
            </div>

            <button type="submit" id="checkout-submit" @disabled(! $isPureDigital && $addresses->isEmpty())
                class="mt-6 flex w-full items-center justify-center gap-2 rounded-lg bg-[#06538b] px-6 py-3 text-sm font-medium text-white shadow-sm transition-all duration-200 hover:bg-[#1a738c] focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-[#06538b] disabled:cursor-not-allowed disabled:opacity-50">
                <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M16.5 10.5V6.75a4.5 4.5 0 10-9 0v3.75M6.75 21.75h10.5a2.25 2.25 0 002.25-2.25v-6.75a2.25 2.25 0 00-2.25-2.25H6.75a2.25 2.25 0 00-2.25 2.25v6.75a2.25 2.25 0 002.25 2.25z"/></svg>
                Buat Pesanan
            </button>
        </div>
    </form>
</div>

@push('scripts')
<script>
    const formatRp = (n) => 'Rp ' + Number(n).toLocaleString('id-ID');
    const summaryShipping = document.getElementById('summary-shipping');
    const summaryShippingLabel = document.getElementById('summary-shipping-label');
    @if (! $isPureDigital)
    const standardStatus = document.getElementById('standard-status');

    // Data awal dari server; diperbarui saat pembeli mengganti alamat.
    let shippingData = @json($shippingOptions);

    const LEVEL_TITLES = { hemat: 'Pengiriman Hemat', reguler: 'Pengiriman Reguler' };

    // Nama generik tanpa brand ekspedisi (sinkron dengan mapping di server).
    const genericShippingLabel = (option) => {
        if (!option) return '—';

        const packages = option.packages || [];
        const services = packages.map((p) => String(p.service || '').toUpperCase()).join(' ');
        let name = '';
        if (services.includes('YES') || services.includes('BEST')) name = 'Instan/Next Day';
        else if (services.includes('REG')) name = 'Reguler';
        else if (services.includes('ECO') || services.includes('CTC')) name = 'Hemat';

        const etd = [...new Set(
            packages
                .map((p) => String(p.etd || '').replace(/hari/gi, '').trim())
                .filter(Boolean)
        )].join(', ');

        const label = `${name}${etd ? ` (${etd} Hari)` : ''}`.trim();
        return label || 'Tersedia';
    };

    const currentAddressId = () => {
        const checked = document.querySelector('input[name="address_id"]:checked');
        return checked ? checked.value : null;
    };

    const selectedLevel = () => {
        const checked = document.querySelector('input[name="shipping_level"]:checked');
        return checked ? checked.value : 'hemat';
    };

    const updateTotal = (shipping) => {
        const subtotal = {{ $totalProductAmount }};
        document.getElementById('summary-total').textContent = formatRp(subtotal + shipping);
    };

    const renderShippingOptions = () => {
        ['hemat', 'reguler'].forEach((level) => {
            const option = shippingData ? shippingData[level] : null;
            document.getElementById(`shipping-radio-${level}`).disabled = !option;
            document.getElementById(`shipping-label-${level}`).textContent = genericShippingLabel(option);
            document.getElementById(`shipping-fee-${level}`).textContent = option ? formatRp(option.fee) : '—';
        });
    };

    // Grand Total di Ringkasan mengikuti level layanan yang dipilih.
    const applySelectedShipping = () => {
        const option = shippingData ? shippingData[selectedLevel()] : null;

        if (!option) {
            summaryShippingLabel.textContent = 'Ongkos Kirim';
            summaryShipping.textContent = '—';
            updateTotal(0);
            return;
        }

        summaryShippingLabel.textContent = LEVEL_TITLES[selectedLevel()];
        summaryShipping.textContent = formatRp(option.fee);
        updateTotal(option.fee);
    };

    async function loadStandardShipping() {
        const addressId = currentAddressId();

        if (!addressId) {
            shippingData = null;
            renderShippingOptions();
            standardStatus.classList.add('hidden');
            applySelectedShipping();
            return;
        }

        standardStatus.classList.remove('hidden');
        standardStatus.textContent = 'Menghitung ongkos kirim...';

        try {
            const res = await fetch('/api/shipping/checkout-cost', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'Accept': 'application/json',
                    'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content,
                },
                body: JSON.stringify({ address_id: Number(addressId) }),
            });
            const json = await res.json();

            if (!json.data || !json.data.options) {
                throw new Error('empty');
            }

            shippingData = json.data.options;

            // Multi-origin: total ongkir = penjumlahan semua paket per origin supplier.
            const packageCount = (shippingData.hemat.packages || []).length;
            standardStatus.textContent = packageCount > 1
                ? `Multi-origin: ${packageCount} paket dari origin berbeda (termasuk margin admin).`
                : 'Sudah termasuk margin admin.';

            renderShippingOptions();
            applySelectedShipping();
        } catch (e) {
            shippingData = null;
            renderShippingOptions();
            standardStatus.textContent = 'Gagal menghitung ongkos kirim. Silakan coba lagi.';
            applySelectedShipping();
        }
    }

    document.querySelectorAll('input[name="address_id"]').forEach(input => {
        input.addEventListener('change', loadStandardShipping);
    });

    document.querySelectorAll('input[name="shipping_level"]').forEach(input => {
        input.addEventListener('change', applySelectedShipping);
    });

    @if ($shippingOptions)
        // Ongkir sudah dihitung server-side untuk alamat default.
        standardStatus.classList.remove('hidden');
        standardStatus.textContent = 'Sudah termasuk margin admin.';
        applySelectedShipping();
    @else
        loadStandardShipping();
    @endif
    @endif

    // ====== Submit checkout via AJAX, lalu buka popup Midtrans Snap ======
    const checkoutForm = document.getElementById('checkout-form');
    const checkoutSubmit = document.getElementById('checkout-submit');

    const setSubmitting = (busy) => {
        checkoutSubmit.disabled = busy;
        checkoutSubmit.textContent = busy ? 'Memproses...' : 'Buat Pesanan';
    };

    const goToOrders = () => {
        window.location.href = '{{ route('customer.orders.index') }}';
    };

    const payWithSnap = (json) => {
        window.snap.pay(json.snap_token, {
            onSuccess: function (result) {
                window.location.href = json.redirect_url;
            },
            onPending: function (result) {
                // Pesanan berstatus pending: bisa dilanjutkan dari Riwayat Pesanan.
                goToOrders();
            },
            onError: function (result) {
                alert('Terjadi kesalahan pembayaran. Pesanan tetap tersimpan dengan status PENDING dan dapat dibayar ulang dari menu Pesanan Saya.');
                goToOrders();
            },
            onClose: function () {
                alert('Popup pembayaran ditutup sebelum selesai. Pesanan tetap tersimpan dengan status PENDING dan dapat dibayar dari menu Pesanan Saya.');
                goToOrders();
            },
        });
    };

    const finishCheckout = (json) => {
        if (!json.mock && json.snap_token && window.snap) {
            payWithSnap(json);
            return;
        }

        // Mode simulasi (Midtrans belum dikonfigurasi): langsung ke halaman pesanan.
        window.location.href = json.redirect_url;
    };

    checkoutForm.addEventListener('submit', async function (event) {
        event.preventDefault();

        setSubmitting(true);

        try {
            // ====== EKSTREM FIX: INJEKSI PAKSA customer_note KE PAYLOAD ======
            // Tangkap nilai textarea secara eksplisit via DOM (bukan mengandalkan FormData bawaan).
            const noteById = document.getElementById('customer_note');
            const noteByForm = checkoutForm.querySelector('textarea[name="customer_note"]');
            let noteValue = '';
            if (noteById && typeof noteById.value === 'string') {
                noteValue = noteById.value;
            } else if (noteByForm && typeof noteByForm.value === 'string') {
                noteValue = noteByForm.value;
            }

            const formData = new FormData(this);
            // SET tanpa syarat: selalu timpa/isi customer_note dalam payload.
            formData.set('customer_note', noteValue);
            // ==================================================================

            const res = await fetch('/checkout', {
                method: 'POST',
                headers: {
                    'Accept': 'application/json',
                    'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content,
                },
                body: formData,
            });

            const isJson = (res.headers.get('content-type') || '').includes('application/json');

            if (!isJson) {
                // Server membalas redirect HTML (mis. keranjang kosong): ikuti tujuannya.
                window.location.href = res.url || '/';
                return;
            }

            const json = await res.json();

            if (!res.ok) {
                const firstError = json.errors
                    ? Object.values(json.errors).flat()[0]
                    : (json.message ?? 'Checkout gagal. Silakan coba lagi.');
                alert(firstError);
                setSubmitting(false);
                return;
            }

            finishCheckout(json);
        } catch (e) {
            alert('Gagal terhubung ke server. Periksa koneksi internet Anda lalu coba lagi.');
            setSubmitting(false);
        }
    });
</script>
@endpush
@endsection