@extends('layouts.app')

@section('title', 'Pesanan '.$order->order_number)

@section('content')
<div class="mx-auto max-w-5xl px-4 sm:px-6 lg:px-8 py-10">
    <a href="{{ route('customer.orders.index') }}" class="inline-flex items-center gap-1 text-sm font-semibold text-[#06538b] hover:text-[#1a738c]">
        <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M10.5 19.5L3 12m0 0l7.5-7.5M3 12h18"/></svg>
        Kembali ke Pesanan
    </a>

    <div class="mt-4 flex flex-wrap items-center justify-between gap-3">
        <div>
            <h1 class="text-2xl font-extrabold tracking-tight text-slate-900">{{ $order->order_number }}</h1>
            <p class="mt-1 text-sm text-slate-500">Dibuat {{ $order->created_at->format('d M Y, H:i') }}</p>
        </div>
        <span class="inline-flex rounded-full px-3 py-1 text-sm font-semibold {{ $order->status === 'paid' || $order->status === 'shipped' || $order->status === 'completed' ? 'bg-emerald-100 text-emerald-700' : 'bg-slate-100 text-slate-500' }}">
            Status: {{ strtoupper($order->status) }}
        </span>
    </div>

    @unless ($order->isDigitalOnly())
    <div class="mt-6 rounded-2xl border border-slate-200 bg-white p-6">
        <div class="flex flex-wrap items-center justify-between gap-4">
            <div>
                <h2 class="font-semibold text-slate-900">Status Pengiriman &amp; Resi</h2>
                <p class="mt-1 text-sm text-slate-500">Pantau status pengiriman pesanan Anda.</p>
            </div>
            <span class="inline-flex rounded-full px-3 py-1 text-sm font-semibold {{ $order->status === 'pending' || $order->status === 'processing' ? 'bg-amber-100 text-amber-700' : ($order->status === 'shipped' ? 'bg-[#06538b]/10 text-[#06538b]' : ($order->status === 'completed' ? 'bg-emerald-100 text-emerald-700' : ($order->status === 'cancelled' ? 'bg-red-100 text-red-700' : 'bg-sky-100 text-sky-700'))) }}">
                {{ strtoupper($order->status) }}
            </span>
        </div>

        <div class="mt-4 flex flex-wrap items-center justify-between gap-3 rounded-xl border border-slate-200 bg-slate-100 p-4">
            @php
                $shippedItems = $order->items->filter(fn ($item) => $item->product !== null && ! $item->product->isDigital());
            @endphp
            <div>
                <p class="text-xs font-medium uppercase tracking-wide text-slate-500">Nomor Resi (Tracking)</p>
                @if ($order->tracking_number)
                    <p id="tracking-number" class="mt-1 text-lg font-bold text-slate-900">{{ $order->tracking_number }}</p>
                @else
                    <p class="mt-1 text-sm font-medium text-slate-500">Resi belum tersedia / Sedang diproses</p>
                @endif
            </div>

            @if ($shippedItems->isNotEmpty())
                <div class="w-full text-sm text-slate-600">
                    <span class="font-semibold text-slate-700">Produk yang dikirim:</span>
                    <ul class="mt-1 list-inside list-disc font-medium text-slate-800">
                        @foreach ($shippedItems as $item)
                            <li>{{ $item->product->title }} ({{ $item->quantity }}x)</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            @if ($order->tracking_number)
                <button type="button" id="copy-resi" data-tracking="{{ $order->tracking_number }}"
                    class="inline-flex shrink-0 items-center gap-2 rounded-lg bg-[#06538b] px-4 py-2 text-sm font-medium text-white shadow-sm transition-all duration-200 hover:bg-[#1a738c] focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-[#06538b]">
                    <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M15.666 3.888A2.25 2.25 0 0013.5 2.25h-3c-1.03 0-1.9.693-2.166 1.638m7.332 0c.055.194.084.4.084.612v0a.75.75 0 01-.75.75H9a.75.75 0 01-.75-.75v0c0-.212.03-.418.084-.612m7.332 0c.646.049 1.288.11 1.927.184 1.1.128 1.907 1.077 1.907 2.185V19.5a2.25 2.25 0 01-2.25 2.25H6.75A2.25 2.25 0 014.5 19.5V6.257c0-1.108.806-2.057 1.907-2.185a48.208 48.208 0 011.927-.184"/></svg>
                    Copy Resi
                </button>
            @endif
        </div>
        <p id="copy-resi-feedback" class="mt-2 hidden text-sm font-medium text-emerald-600">Nomor resi berhasil disalin!</p>
    </div>
    @endunless

    @if($order->customer_note)
    <div class="mt-4 rounded-xl border border-slate-200 bg-white p-5 shadow-sm">
        <h3 class="text-sm font-extrabold tracking-tight text-slate-800 mb-2">Catatan</h3>
        <p class="whitespace-pre-wrap text-sm text-slate-600" style="word-wrap: break-word;">{{ $order->customer_note }}</p>
    </div>
    @endif

    @if ($order->hasInstantDigitalItems() || $order->hasManualDigitalItems())
    <div class="mt-6 rounded-2xl border border-[#06538b]/20 bg-white p-6">
        <h2 class="font-semibold text-slate-900">Akses Produk Digital</h2>

        @if ($order->hasInstantDigitalItems())
            <div class="mt-4 space-y-3">
                @foreach ($order->items as $item)
                    @if ($item->product?->type === 'digital_instant')
                        <div class="flex flex-wrap items-center justify-between gap-3 rounded-xl border border-slate-200 bg-slate-50 p-4">
                            <div class="min-w-0">
                                <p class="text-sm font-semibold text-slate-900">{{ $item->product->title }}</p>
                                <p class="mt-0.5 text-xs text-slate-500">Produk digital instan</p>
                            </div>
                            @if ($order->hasBeenPaid() && $item->product->digital_file_url)
                                <a href="{{ $item->product->digital_file_url }}" target="_blank" rel="noopener noreferrer"
                                    class="inline-flex shrink-0 items-center gap-2 rounded-lg bg-[#06538b] px-5 py-2.5 text-sm font-medium text-white shadow-sm transition-all duration-200 hover:bg-[#1a738c] focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-[#06538b]">
                                    <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4"/></svg>
                                    Download Sekarang
                                </a>
                            @elseif (! $order->hasBeenPaid())
                                <span class="inline-flex shrink-0 rounded-full bg-amber-100 px-3 py-1 text-xs font-semibold text-amber-700">Menunggu pembayaran</span>
                            @endif
                        </div>
                    @endif
                @endforeach
            </div>
        @endif

        @if ($order->hasManualDigitalItems())
            @if ($order->hasBeenProcessed())
                @foreach($order->items->filter(fn($i) => $i->product && $i->product->type === 'digital_manual') as $item)
                <div class="mt-4 rounded-xl border border-emerald-200 bg-emerald-50 p-4">
                    <p class="flex items-center gap-2 text-sm font-semibold text-emerald-800">
                        <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M15.75 5.25a3 3 0 013 3m3 0a6 6 0 01-7.029 5.912c-.563-.097-1.159.026-1.563.43L10.5 17.25H8.25v2.25H6v2.25H2.25v-2.818c0-.597.237-1.17.659-1.591l6.499-6.499c.404-.404.527-1 .43-1.563A6 6 0 1121.75 8.25z"/></svg>
                        Kredensial: {{ $item->product->title }}
                    </p>
                    <pre class="mt-2 whitespace-pre-wrap font-sans text-sm text-slate-700" style="word-wrap: break-word;">{{ $item->digital_notes ?: 'Admin belum mengirim data kredensial. Silakan cek kembali nanti.' }}</pre>
                </div>
                @endforeach
            @else
                <div class="mt-4 rounded-xl border border-amber-200 bg-amber-50 px-4 py-3 text-sm text-amber-700">
                    Pesanan Anda berisi produk digital manual. Data akun/kredensial akan tampil di halaman ini setelah admin memproses pesanan.
                </div>
            @endif
        @endif
    </div>
    @endif

    <div class="mt-8 grid gap-8 lg:grid-cols-3">
        <div class="space-y-6 lg:col-span-2">
            @if ($order->status === 'pending' && $order->snap_token)
                <div class="rounded-2xl border border-[#06538b]/20 bg-[#06538b]/10 p-6">
                    <h2 class="font-semibold text-slate-900">Pembayaran</h2>
                    <p class="mt-1 text-sm text-slate-500">Selesaikan pembayaran melalui QRIS / E-Wallet / Virtual Account.</p>

                    @if ($isMock)
                        <div class="mt-4 rounded-lg bg-amber-50 border border-amber-200 px-4 py-3 text-xs text-amber-700">
                            Mode simulasi: Midtrans belum dikonfigurasi. Klik tombol untuk menandai pembayaran berhasil.
                        </div>
                        <form method="POST" action="{{ route('customer.orders.payment.mock', $order) }}" class="mt-4">
                            @csrf
                            <button type="submit"
                                class="inline-flex items-center gap-2 rounded-lg bg-[#06538b] px-6 py-3 text-sm font-medium text-white shadow-sm transition-all duration-200 hover:bg-[#1a738c] focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-[#06538b]">
                                <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M21 12a2.25 2.25 0 00-2.25-2.25H15a3 3 0 11-6 0H5.25A2.25 2.25 0 003 12m18 0v6a2.25 2.25 0 01-2.25 2.25H5.25A2.25 2.25 0 013 18v-6m18 0V9M3 12V9m18 0a2.25 2.25 0 00-2.25-2.25H5.25A2.25 2.25 0 003 9m18 0V6a2.25 2.25 0 00-2.25-2.25H5.25A2.25 2.25 0 003 6v3"/></svg>
                                Simulasi Pembayaran Berhasil
                            </button>
                        </form>
                    @else
                        <button id="pay-button" type="button"
                            class="mt-4 inline-flex items-center gap-2 rounded-lg bg-[#06538b] px-6 py-3 text-sm font-medium text-white shadow-sm transition-all duration-200 hover:bg-[#1a738c] focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-[#06538b]">
                            <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M21 12a2.25 2.25 0 00-2.25-2.25H15a3 3 0 11-6 0H5.25A2.25 2.25 0 003 12m18 0v6a2.25 2.25 0 01-2.25 2.25H5.25A2.25 2.25 0 013 18v-6m18 0V9M3 12V9m18 0a2.25 2.25 0 00-2.25-2.25H5.25A2.25 2.25 0 003 9m18 0V6a2.25 2.25 0 00-2.25-2.25H5.25A2.25 2.25 0 003 6v3"/></svg>
                            Bayar Sekarang
                        </button>
                        <p id="pay-status" class="mt-3 text-sm text-slate-500"></p>
                    @endif
                </div>
            @elseif ($order->status === 'paid')
                <div class="rounded-2xl border border-emerald-200 bg-emerald-50 p-6">
                    <h2 class="font-semibold text-slate-900">Pembayaran</h2>
                    <div class="mt-3 flex flex-wrap items-center gap-3">
                        <span class="inline-flex rounded-full bg-emerald-100 px-3 py-1 text-xs font-semibold text-emerald-700">
                            LUNAS
                        </span>
                        @if ($order->payment_method)
                            <p class="text-sm text-slate-500">Lunas via <span class="font-semibold text-slate-900">{{ $order->payment_method }}</span></p>
                        @else
                            <p class="text-sm text-slate-500">Pembayaran untuk pesanan ini sudah diterima.</p>
                        @endif
                    </div>
                </div>
            @endif

            @unless ($order->isDigitalOnly())
            <div class="rounded-2xl border border-slate-200 bg-white p-6">
                <h2 class="font-semibold text-slate-900">Alamat Pengiriman</h2>
                @php $address = $order->shipping_address_json ?? []; @endphp
                <div class="mt-3 text-sm text-slate-500">
                    <p class="font-semibold text-slate-900">{{ $address['recipient_name'] ?? '-' }}</p>
                    <p class="mt-1">{{ $address['phone'] ?? '-' }}</p>
                    <p class="mt-1">{{ $address['detail_address'] ?? '-' }}</p>
                    <p class="mt-1">
                        {{ $address['city_name'] ?? '' }}, {{ $address['province_name'] ?? '' }}
                        @if (! empty($address['postal_code'])) · {{ $address['postal_code'] }} @endif
                    </p>
                    @if ($order->shipping_courier)
                        <p class="mt-2 text-xs text-slate-500">Pengiriman: Ongkos Kirim Standar</p>
                    @endif
                </div>
            </div>
            @endunless

            <div class="rounded-2xl border border-slate-200 bg-white p-6">
                <h2 class="font-semibold text-slate-900">Detail Item</h2>
                <div class="mt-4 space-y-3">
                    @foreach ($order->items as $item)
                        @php
                            $typeLabel = match ($item->product?->type) {
                                'digital_instant' => 'Digital Instan',
                                'digital_manual' => 'Digital Manual',
                                default => 'Fisik',
                            };
                            $typeClasses = match ($item->product?->type) {
                                'digital_instant' => 'bg-[#06538b]/10 text-[#06538b]',
                                'digital_manual' => 'bg-violet-100 text-violet-700',
                                default => 'bg-slate-100 text-slate-600',
                            };
                        @endphp
                        <div class="flex items-center justify-between gap-3 text-sm">
                            <span class="flex min-w-0 flex-wrap items-center gap-x-2 gap-y-1 text-slate-500">
                                <span class="truncate">{{ $item->product->title }} x{{ $item->quantity }}</span>
                                <span class="inline-flex shrink-0 rounded-full px-2 py-0.5 text-[10px] font-semibold {{ $typeClasses }}">{{ $typeLabel }}</span>
                            </span>
                            <span class="shrink-0 font-medium text-slate-900">Rp {{ number_format($item->subtotal, 0, ',', '.') }}</span>
                        </div>
                    @endforeach
                </div>

                @if ($order->isDigitalOnly())
                    <p class="mt-4 rounded-xl bg-emerald-50 px-4 py-3 text-xs text-emerald-700">
                        Pesanan digital penuh — tidak ada pengiriman fisik. Akses produk tersedia di bagian atas halaman ini.
                    </p>
                @elseif ($order->hasInstantDigitalItems() || $order->hasManualDigitalItems())
                    <p class="mt-4 rounded-lg bg-[#06538b]/10 px-4 py-3 text-xs text-[#1a738c]">
                        Pesanan campuran: item <span class="font-semibold">Fisik</span> dikirim ke alamat Anda,
                        sedangkan item <span class="font-semibold">Digital</span> diakses dari panel "Akses Produk Digital" di atas.
                    </p>
                @endif
            </div>

            @if ($order->status === 'completed')
                <div class="rounded-2xl border border-slate-200 bg-white p-6">
                    <h2 class="font-semibold text-slate-900">Beri Ulasan</h2>
                    <p class="mt-1 text-sm text-slate-500">Bagikan pengalaman Anda untuk membantu pembeli lain.</p>

                    <div class="mt-4 space-y-4">
                        @foreach ($order->items as $item)
                            @php $review = $order->reviews->firstWhere('product_id', $item->product_id); @endphp
                            <div class="rounded-xl border border-slate-200 p-4">
                                <p class="text-sm font-semibold text-slate-900">{{ $item->product->title }}</p>

                                @if ($review)
                                    <div class="mt-3 flex items-center gap-1">
                                        @for ($i = 1; $i <= 5; $i++)
                                            <span class="text-xl {{ $i <= $review->rating ? 'text-yellow-400' : 'text-slate-300' }}">&#9733;</span>
                                        @endfor
                                        <span class="ml-2 text-xs text-slate-500">Ulasan sudah terkirim</span>
                                    </div>
                                    @if ($review->comment)
                                        <p class="mt-2 text-sm text-slate-500">{{ $review->comment }}</p>
                                    @endif
                                @else
                                    <form method="POST" action="{{ route('customer.reviews.store') }}" class="mt-3">
                                        @csrf
                                        <input type="hidden" name="order_id" value="{{ $order->id }}">
                                        <input type="hidden" name="product_id" value="{{ $item->product_id }}">

                                        <div class="star-rating flex items-center gap-1" aria-label="Pilih rating bintang">
                                            <input type="hidden" name="rating" value="5">
                                            @for ($i = 1; $i <= 5; $i++)
                                                <button type="button" data-value="{{ $i }}" aria-label="Beri nilai {{ $i }} dari 5 bintang"
                                                    class="star-btn cursor-pointer transition-transform duration-150 hover:scale-110">
                                                    <svg class="star-solid h-7 w-7 text-yellow-400 transition-colors duration-150" fill="currentColor" viewBox="0 0 20 20"><path d="M9.049 2.927c.3-.921 1.603-.921 1.902 0l1.286 3.958a1 1 0 00.95.69h4.162c.969 0 1.371 1.24.588 1.81l-3.368 2.447a1 1 0 00-.363 1.118l1.286 3.958c.3.922-.755 1.688-1.539 1.118l-3.367-2.447a1 1 0 00-1.176 0L6.045 19.87c-.783.57-1.838-.196-1.538-1.118l1.285-3.958a1 1 0 00-.363-1.118L1.06 9.385c-.783-.57-.38-1.81.589-1.81h4.16a1 1 0 00.952-.69l1.286-3.958z"/></svg>
                                                    <svg class="star-outline hidden h-7 w-7 text-slate-300 transition-colors duration-150" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.5"><path stroke-linecap="round" stroke-linejoin="round" d="M11.48 3.499a.562.562 0 011.04 0l2.125 5.111a.563.563 0 00.475.345h5.518a.563.563 0 01.321.988l-4.204 3.602a.563.563 0 00-.182.557l1.285 5.385a.562.562 0 01-.84.61l-4.725-2.885a.563.563 0 00-.586 0L6.982 20.54a.562.562 0 01-.84-.61l1.285-5.386a.562.562 0 00-.182-.557l-4.204-3.602a.563.563 0 01.321-.988h5.518a.562.562 0 00.476-.345L11.48 3.5z"/></svg>
                                                </button>
                                            @endfor
                                        </div>

                                        <textarea name="comment" rows="3" placeholder="Tulis komentar Anda (opsional)"
                                            class="mt-3 block w-full rounded-xl border border-slate-300 bg-slate-50 px-3 py-2 text-sm text-slate-900 placeholder-slate-500 transition focus:border-[#06538b] focus:bg-white focus:ring-2 focus:ring-[#06538b]/10"></textarea>

                                        <button type="submit"
                                            class="mt-3 rounded-lg bg-[#06538b] px-5 py-2 text-sm font-medium text-white shadow-sm transition-all duration-200 hover:bg-[#1a738c] focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-[#06538b]">
                                            Kirim Ulasan
                                        </button>
                                    </form>
                                @endif
                            </div>
                        @endforeach
                    </div>
                </div>
            @endif
        </div>

        <div class="h-fit rounded-2xl border border-slate-200 bg-white p-6">
            <h2 class="font-semibold text-slate-900">Ringkasan Biaya</h2>
            <dl class="mt-4 space-y-2 text-sm">
                <div class="flex justify-between">
                    <dt class="text-slate-500">Subtotal Produk</dt>
                    <dd class="font-medium text-slate-900">Rp {{ number_format($order->total_product_amount, 0, ',', '.') }}</dd>
                </div>
                <div class="flex justify-between">
                    <dt class="text-slate-500">Ongkos Kirim</dt>
                    <dd class="font-medium text-slate-900">Rp {{ number_format($order->shipping_fee, 0, ',', '.') }}</dd>
                </div>
                @if ((float) $order->discount_amount > 0)
                    <div class="flex justify-between">
                        <dt class="text-slate-500">Diskon ({{ $order->discount_code }})</dt>
                        <dd class="font-medium text-emerald-600">-Rp {{ number_format($order->discount_amount, 0, ',', '.') }}</dd>
                    </div>
                @endif
                <div class="flex justify-between border-t border-slate-200 pt-3">
                    <dt class="font-semibold text-slate-900">Total</dt>
                    <dd class="font-bold text-slate-900">Rp {{ number_format($order->grand_total, 0, ',', '.') }}</dd>
                </div>
            </dl>
        </div>
    </div>
</div>

@unless ($isMock)
    @if ($order->status === 'pending' && $order->snap_token)
        @push('scripts')
            <script>
                document.getElementById('pay-button').addEventListener('click', function () {
                    window.snap.pay('{{ $order->snap_token }}', {
                        onSuccess: function (result) {
                            window.location.href = '{{ route("customer.orders.show", $order) }}';
                        },
                        onPending: function (result) {
                            document.getElementById('pay-status').textContent = 'Menunggu pembayaran...';
                        },
                        onError: function (result) {
                            document.getElementById('pay-status').textContent = 'Pembayaran gagal. Silakan coba lagi.';
                        },
                        onClose: function () {
                            document.getElementById('pay-status').textContent = 'Popup ditutup. Pembayaran belum selesai.';
                        }
                    });
                });
            </script>
        @endpush
    @endif
@endunless

@if ($order->tracking_number)
    @push('scripts')
        <script>
            const copyResiBtn = document.getElementById('copy-resi');
            const copyResiFeedback = document.getElementById('copy-resi-feedback');

            copyResiBtn.addEventListener('click', async function () {
                try {
                    await navigator.clipboard.writeText(copyResiBtn.dataset.tracking);
                    copyResiFeedback.classList.remove('hidden');
                    setTimeout(() => copyResiFeedback.classList.add('hidden'), 2000);
                } catch (e) {
                    alert('Gagal menyalin resi. Silakan salin secara manual.');
                }
            });
        </script>
    @endpush
@endif

@push('scripts')
    <script>
        // Widget rating bintang kumulatif: hover/klik bintang ke-N menyalakan bintang 1..N.
        document.querySelectorAll('.star-rating').forEach((widget) => {
            const hidden = widget.querySelector('input[name="rating"]');
            const buttons = Array.from(widget.querySelectorAll('.star-btn'));

            const paint = (value) => {
                buttons.forEach((btn) => {
                    const active = Number(btn.dataset.value) <= Number(value);
                    btn.querySelector('.star-solid').classList.toggle('hidden', !active);
                    btn.querySelector('.star-outline').classList.toggle('hidden', active);
                });
            };

            buttons.forEach((btn) => {
                btn.addEventListener('mouseenter', () => paint(btn.dataset.value));
                btn.addEventListener('focus', () => paint(btn.dataset.value));
                btn.addEventListener('click', () => {
                    hidden.value = btn.dataset.value;
                    paint(hidden.value);
                });
            });

            widget.addEventListener('mouseleave', () => paint(hidden.value));

            paint(hidden.value);
        });
    </script>
@endpush
@endsection