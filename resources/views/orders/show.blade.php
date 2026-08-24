@extends('layouts.app')

@section('title', 'Pesanan '.$order->order_number)

@section('content')
<div class="mx-auto max-w-5xl px-4 sm:px-6 lg:px-8 py-10">
    <a href="{{ route('customer.orders.index') }}" class="inline-flex items-center gap-1 text-sm font-semibold text-blue-600 hover:text-blue-700">
        <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M10.5 19.5L3 12m0 0l7.5-7.5M3 12h18"/></svg>
        Kembali ke Pesanan
    </a>

    <div class="mt-4 flex flex-wrap items-center justify-between gap-3">
        <div>
            <h1 class="text-2xl font-bold text-slate-900">{{ $order->order_number }}</h1>
            <p class="mt-1 text-sm text-slate-500">Dibuat {{ $order->created_at->format('d M Y, H:i') }}</p>
        </div>
        <span class="inline-flex rounded-full px-3 py-1 text-sm font-semibold {{ $order->status === 'paid' || $order->status === 'shipped' || $order->status === 'completed' ? 'bg-emerald-100 text-emerald-700' : 'bg-slate-100 text-slate-500' }}">
            Status: {{ strtoupper($order->status) }}
        </span>
    </div>

    @if (session('status'))
        <div class="mt-4 rounded-lg bg-emerald-50 border border-emerald-200 px-4 py-3 text-sm text-emerald-700">
            {{ session('status') }}
        </div>
    @endif

    <div class="mt-6 rounded-2xl border border-slate-200/80 bg-white p-6">
        <div class="flex flex-wrap items-center justify-between gap-4">
            <div>
                <h2 class="font-semibold text-slate-900">Status Pengiriman &amp; Resi</h2>
                <p class="mt-1 text-sm text-slate-500">Pantau status pengiriman pesanan Anda.</p>
            </div>
            <span class="inline-flex rounded-full px-3 py-1 text-sm font-semibold {{ $order->status === 'pending' || $order->status === 'processing' ? 'bg-amber-100 text-amber-700' : ($order->status === 'shipped' ? 'bg-blue-100 text-blue-700' : ($order->status === 'completed' ? 'bg-emerald-100 text-emerald-700' : ($order->status === 'cancelled' ? 'bg-red-100 text-red-700' : 'bg-sky-100 text-sky-700'))) }}">
                {{ strtoupper($order->status) }}
            </span>
        </div>

        <div class="mt-4 flex flex-wrap items-center justify-between gap-3 rounded-xl border border-slate-200 bg-slate-100 p-4">
            <div>
                <p class="text-xs font-medium uppercase tracking-wide text-slate-500">Nomor Resi (Tracking)</p>
                @if ($order->tracking_number)
                    <p id="tracking-number" class="mt-1 text-lg font-bold text-slate-900">{{ $order->tracking_number }}</p>
                @else
                    <p class="mt-1 text-sm font-medium text-slate-500">Resi belum tersedia / Sedang diproses</p>
                @endif
            </div>
            @if ($order->tracking_number)
                <button type="button" id="copy-resi" data-tracking="{{ $order->tracking_number }}"
                    class="inline-flex shrink-0 items-center gap-2 rounded-xl bg-blue-600 px-4 py-2 text-sm font-semibold text-white shadow-sm transition hover:bg-blue-500">
                    <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M15.666 3.888A2.25 2.25 0 0013.5 2.25h-3c-1.03 0-1.9.693-2.166 1.638m7.332 0c.055.194.084.4.084.612v0a.75.75 0 01-.75.75H9a.75.75 0 01-.75-.75v0c0-.212.03-.418.084-.612m7.332 0c.646.049 1.288.11 1.927.184 1.1.128 1.907 1.077 1.907 2.185V19.5a2.25 2.25 0 01-2.25 2.25H6.75A2.25 2.25 0 014.5 19.5V6.257c0-1.108.806-2.057 1.907-2.185a48.208 48.208 0 011.927-.184"/></svg>
                    Copy Resi
                </button>
            @endif
        </div>
        <p id="copy-resi-feedback" class="mt-2 hidden text-sm font-medium text-emerald-600">Nomor resi berhasil disalin!</p>
    </div>

    <div class="mt-8 grid gap-8 lg:grid-cols-3">
        <div class="space-y-6 lg:col-span-2">
            @if ($order->status === 'pending' && $order->snap_token)
                <div class="rounded-2xl border border-blue-200 bg-blue-50 p-6">
                    <h2 class="font-semibold text-slate-900">Pembayaran</h2>
                    <p class="mt-1 text-sm text-slate-500">Selesaikan pembayaran melalui QRIS / E-Wallet / Virtual Account.</p>

                    @if ($isMock)
                        <div class="mt-4 rounded-lg bg-amber-50 border border-amber-200 px-4 py-3 text-xs text-amber-700">
                            Mode simulasi: Midtrans belum dikonfigurasi. Klik tombol untuk menandai pembayaran berhasil.
                        </div>
                        <form method="POST" action="{{ route('customer.orders.payment.mock', $order) }}" class="mt-4">
                            @csrf
                            <button type="submit"
                                class="inline-flex items-center gap-2 rounded-xl bg-blue-600 px-6 py-3 text-sm font-semibold text-white shadow-sm transition hover:bg-blue-500">
                                <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M21 12a2.25 2.25 0 00-2.25-2.25H15a3 3 0 11-6 0H5.25A2.25 2.25 0 003 12m18 0v6a2.25 2.25 0 01-2.25 2.25H5.25A2.25 2.25 0 013 18v-6m18 0V9M3 12V9m18 0a2.25 2.25 0 00-2.25-2.25H5.25A2.25 2.25 0 003 9m18 0V6a2.25 2.25 0 00-2.25-2.25H5.25A2.25 2.25 0 003 6v3"/></svg>
                                Simulasi Pembayaran Berhasil
                            </button>
                        </form>
                    @else
                        <button id="pay-button" type="button"
                            class="mt-4 inline-flex items-center gap-2 rounded-xl bg-blue-600 px-6 py-3 text-sm font-semibold text-white shadow-sm transition hover:bg-blue-500">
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

            <div class="rounded-2xl border border-slate-200/80 bg-white p-6">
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

            <div class="rounded-2xl border border-slate-200/80 bg-white p-6">
                <h2 class="font-semibold text-slate-900">Detail Item</h2>
                <div class="mt-4 space-y-3">
                    @foreach ($order->items as $item)
                        <div class="flex items-center justify-between text-sm">
                            <span class="text-slate-500">{{ $item->product->title }} <span class="text-slate-500">x{{ $item->quantity }}</span></span>
                            <span class="font-medium text-slate-900">Rp {{ number_format($item->subtotal, 0, ',', '.') }}</span>
                        </div>
                    @endforeach
                </div>
            </div>

            @if ($order->status === 'completed')
                <div class="rounded-2xl border border-slate-200/80 bg-white p-6">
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
                                            <span class="text-xl {{ $i <= $review->rating ? 'text-amber-500' : 'text-slate-600' }}">&#9733;</span>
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

                                        <div class="flex items-center gap-1">
                                            @for ($i = 5; $i >= 1; $i--)
                                                <label class="cursor-pointer">
                                                    <input type="radio" name="rating" value="{{ $i }}"
                                                        class="peer sr-only" required @checked($loop->last)>
                                                    <span class="text-2xl text-slate-600 transition hover:text-amber-400 peer-checked:text-amber-400">&#9733;</span>
                                                </label>
                                            @endfor
                                        </div>

                                        <textarea name="comment" rows="3" placeholder="Tulis komentar Anda (opsional)"
                                            class="mt-3 block w-full rounded-xl border border-slate-300 bg-slate-50 px-3 py-2 text-sm text-slate-900 placeholder-slate-500 transition focus:border-indigo-500 focus:bg-white focus:ring-2 focus:ring-indigo-100"></textarea>

                                        <button type="submit"
                                            class="mt-3 rounded-xl bg-blue-600 px-5 py-2 text-sm font-semibold text-white shadow-sm transition hover:bg-blue-500">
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

        <div class="h-fit rounded-2xl border border-slate-200/80 bg-white p-6">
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
@endsection