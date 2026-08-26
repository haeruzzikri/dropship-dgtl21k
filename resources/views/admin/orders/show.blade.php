@extends('admin.layouts.app')

@section('title', 'Detail Pesanan')

@php
    $address = $order->shipping_address_json ?? [];
    $copyText = implode("\n", array_filter([
        'Nama Penerima: '.($address['recipient_name'] ?? ''),
        'No. HP: '.($address['phone'] ?? ''),
        'Alamat: '.($address['detail_address'] ?? ''),
        'Kota/Kabupaten: '.($address['city_name'] ?? ''),
        'Provinsi: '.($address['province_name'] ?? ''),
        'Kode Pos: '.($address['postal_code'] ?? ''),
    ]));

    if (!function_exists('getGenericShippingName')) {
        function getGenericShippingName($courierString)
        {
            $upper = strtoupper($courierString ?? '');
            if (str_contains($upper, 'ECO') || str_contains($upper, 'CTC')) {
                return 'Pengiriman Hemat';
            } elseif (str_contains($upper, 'YES') || str_contains($upper, 'BEST')) {
                return 'Pengiriman Instan/Next Day';
            } elseif (str_contains($upper, 'REG')) {
                return 'Pengiriman Reguler';
            }

            return 'Pengiriman Standar';
        }
    }
@endphp

@section('content')
<div class="flex items-center justify-between">
    <div>
        <a href="{{ route('admin.orders.index') }}" class="inline-flex items-center gap-1 text-sm font-semibold text-[#06538b] hover:text-[#1a738c]">
            <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M10.5 19.5L3 12m0 0l7.5-7.5M3 12h18"/></svg>
            Kembali
        </a>
        <h1 class="mt-1 text-2xl font-extrabold tracking-tight text-slate-900">{{ $order->order_number }}</h1>
        <p class="mt-1 text-sm text-slate-600">
            {{ $order->user->name }} ({{ $order->user->email }}) · {{ $order->created_at->format('d M Y, H:i') }}
        </p>
    </div>
    <span class="inline-flex rounded-full px-3 py-1 text-sm font-semibold {{ $order->status === 'shipped' || $order->status === 'completed' ? 'bg-emerald-100 text-emerald-700' : ($order->status === 'pending' ? 'bg-amber-100 text-amber-700' : 'bg-slate-100 text-slate-500') }}">
        {{ strtoupper($order->status) }}
    </span>
</div>

@if ($errors->any())
    <div class="mt-4 rounded-lg bg-red-50 border border-red-200 px-4 py-3 text-sm text-red-700">
        <ul class="list-disc space-y-1 pl-4">
            @foreach ($errors->all() as $error)
                <li>{{ $error }}</li>
            @endforeach
        </ul>
    </div>
@endif

@if ($order->customer_note)
<div class="mb-4 mt-6 rounded-xl border border-slate-200 bg-white p-5 shadow-sm">
    <h3 class="text-sm font-extrabold tracking-tight text-slate-800 mb-2">Catatan</h3>
    <p class="whitespace-pre-wrap text-sm text-slate-600" style="word-wrap: break-word;">{{ $order->customer_note }}</p>
</div>
@endif

<div class="mt-6 grid gap-8 lg:grid-cols-2">
    <div class="space-y-6">
        @unless ($order->isDigitalOnly())
        <div class="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm">
            <div class="flex items-start justify-between">
                <div>
                    <h2 class="font-semibold text-slate-900">Alamat Pembeli</h2>
                    <div class="mt-3 text-sm text-slate-600">
                        <p class="font-semibold text-slate-900">{{ $address['recipient_name'] ?? '-' }}</p>
                        <p class="mt-1">{{ $address['phone'] ?? '-' }}</p>
                        <p class="mt-1">{{ $address['detail_address'] ?? '-' }}</p>
                        <p class="mt-1">
                            {{ $address['city_name'] ?? '' }}, {{ $address['province_name'] ?? '' }}
                            @if (! empty($address['postal_code'])) · {{ $address['postal_code'] }} @endif
                        </p>
                    </div>
                </div>
                <button type="button" id="copy-address" data-copy="{{ $copyText }}"
                    class="inline-flex shrink-0 items-center gap-2 rounded-lg bg-[#06538b] px-4 py-2 text-sm font-semibold text-white shadow-sm hover:bg-[#1a738c]">
                    <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M15.666 3.888A2.25 2.25 0 0013.5 2.25h-3c-1.03 0-1.9.693-2.166 1.638m7.332 0c.055.194.084.4.084.612v0a.75.75 0 01-.75.75H9a.75.75 0 01-.75-.75v0c0-.212.03-.418.084-.612m7.332 0c.646.049 1.288.11 1.927.184 1.1.128 1.907 1.077 1.907 2.185V19.5a2.25 2.25 0 01-2.25 2.25H6.75A2.25 2.25 0 014.5 19.5V6.257c0-1.108.806-2.057 1.907-2.185a48.208 48.208 0 011.927-.184"/></svg>
                    Copy Alamat Shopee
                </button>
            </div>
            <p id="copy-feedback" class="mt-3 hidden text-sm font-medium text-emerald-600">Alamat berhasil disalin!</p>
        </div>
        @endunless

        @if (! empty($order->shipping_packages_json))
            <div class="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm">
                <h2 class="font-semibold text-slate-900">Rincian Ongkir per Paket (Multi-Origin)</h2>
                <p class="mt-1 text-sm text-slate-600">Setiap paket dikirim dari origin supplier masing-masing.</p>
                <div class="mt-4 space-y-3">
                    @foreach ($order->shipping_packages_json as $package)
                        <div class="rounded-xl border border-slate-200 p-3 text-sm">
                            <div class="flex items-start justify-between gap-3">
                                <div>
                                    <p class="font-semibold text-slate-900">{{ $package['origin_label'] ?? 'Origin' }} · {{ $package['origin'] }}</p>
                                    <p class="mt-0.5 text-slate-600">
                                        {{ getGenericShippingName($package['service'] ?? '') }}
                                        @if (! empty($package['etd'])) · ETD {{ $package['etd']}}, @endif
                                        · {{ number_format($package['weight']) }} g
                                    </p>
                                    <ul class="mt-1 list-disc space-y-0.5 pl-4 text-xs text-slate-500">
                                        @foreach ($package['items'] ?? [] as $item)
                                            <li>{{ $item['title'] }} x{{ $item['quantity'] }}</li>
                                        @endforeach
                                    </ul>
                                </div>
                                <div class="shrink-0 text-right">
                                    <p class="font-semibold text-slate-900">Rp {{ number_format($package['final_cost'], 0, ',', '.') }}</p>
                                    @if ((int) ($package['markup'] ?? 0) > 0)
                                        <p class="text-xs text-slate-500">dasar Rp {{ number_format($package['original_cost'], 0, ',', '.') }} + margin Rp {{ number_format($package['markup'], 0, ',', '.') }}</p>
                                    @endif
                                </div>
                            </div>
                        </div>
                    @endforeach
                </div>
                <div class="mt-3 flex justify-between border-t border-slate-200 pt-3 text-sm">
                    <span class="font-semibold text-slate-900">Total Ongkir</span>
                    <span class="font-semibold text-slate-900">Rp {{ number_format($order->shipping_fee, 0, ',', '.') }}</span>
                </div>
            </div>
        @endif

        @unless ($order->isDigitalOnly())
        <div class="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm">
            <h2 class="font-semibold text-slate-900">Nomor Resi (Shopee)</h2>
            <p class="mt-1 text-sm text-slate-600">Isi nomor resi setelah memesan barang secara manual di Shopee.</p>

            <form method="POST" action="{{ route('admin.orders.ship', $order) }}" class="mt-4 flex gap-3">
                @csrf
                <input type="text" name="tracking_number" value="{{ $order->tracking_number }}" required maxlength="100"
                    placeholder="Contoh: SPSQIDXXXXXXXX"
                    class="block w-full rounded-xl border border-slate-300 px-3 py-2 text-sm transition focus:border-[#06538b] focus:ring-2 focus:ring-[#06538b]/10">
                <button type="submit" class="inline-flex shrink-0 items-center gap-2 rounded-lg bg-[#06538b] px-5 py-2 text-sm font-semibold text-white shadow-sm hover:bg-[#1a738c]">
                    <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M6 12L3.269 3.126A59.768 59.768 0 0121.485 12 59.77 59.77 0 013.27 20.876L5.999 12zm0 0h7.5"/></svg>
                    Kirim Resi
                </button>
            </form>

            @if ($order->tracking_number)
                <p class="mt-3 text-sm text-slate-600">
                    Resi saat ini: <span class="font-semibold text-slate-900">{{ $order->tracking_number }}</span>
                    ({{ getGenericShippingName($order->shipping_courier) }})
                </p>
            @endif
        </div>
        @endunless

        @if ($order->hasManualDigitalItems())
        <div class="rounded-2xl border border-[#06538b]/20 bg-white p-6 shadow-sm">
            <h2 class="font-semibold text-slate-900">Catatan Kredensial (Produk Digital Manual)</h2>
            <p class="mt-1 text-sm text-slate-600">Data akun/langganan yang diteruskan ke pembeli, mis. email &amp; password akun Netflix. Isi per produk. Pembeli melihatnya setelah pesanan diproses.</p>

            <form method="POST" action="{{ route('admin.orders.digital-notes', $order) }}" class="mt-4">
                @csrf
                @foreach($order->items->filter(fn($i) => $i->product && $i->product->type === 'digital_manual') as $item)
                    <div class="mb-4 rounded-lg border border-slate-200 p-4">
                        <label class="block text-sm font-semibold text-slate-800 mb-1" for="item-notes-{{ $item->id }}">
                            Kredensial / Catatan untuk: {{ $item->product->title }}
                        </label>
                        <textarea
                            id="item-notes-{{ $item->id }}"
                            name="items[{{ $item->id }}][digital_notes]"
                            rows="3"
                            class="block w-full rounded-md border border-slate-300 px-3 py-2 text-sm transition focus:border-[#06538b] focus:ring-2 focus:ring-[#06538b]/10"
                            placeholder="Masukkan email, password, atau instruksi khusus untuk produk ini..."
                        >{{ old('items.'.$item->id.'.digital_notes', $item->digital_notes) }}</textarea>
                        @error('items.'.$item->id.'.digital_notes') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
                    </div>
                @endforeach
                <button type="submit" class="inline-flex items-center gap-2 rounded-lg bg-[#06538b] px-5 py-2 text-sm font-semibold text-white shadow-sm hover:bg-[#1a738c]">
                    <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M4.5 12.75l6 6 9-13.5"/></svg>
                    Simpan Catatan
                </button>
            </form>
        </div>
        @endif

        <div class="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm">
            <h2 class="font-semibold text-slate-900">Ubah Status</h2>
            <div class="mt-4 flex flex-wrap gap-2">
                <form method="POST" action="{{ route('admin.orders.update-status', $order) }}">
                    @csrf
                    <input type="hidden" name="status" value="processing">
                    <button type="submit" class="inline-flex items-center gap-2 rounded-xl border border-slate-300 px-4 py-2 text-sm font-medium text-slate-700 hover:bg-slate-50">
                        <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M16.023 9.348h4.992v-.001M2.985 19.644v-4.992m0 0h4.992m-4.993 0l3.181 3.183a8.25 8.25 0 0013.803-3.7M4.031 9.865a8.25 8.25 0 0113.803-3.7l3.181 3.182m0-4.991v4.99"/></svg>
                        Processing
                    </button>
                </form>
                <form method="POST" action="{{ route('admin.orders.update-status', $order) }}">
                    @csrf
                    <input type="hidden" name="status" value="completed">
                    <button type="submit" class="inline-flex items-center gap-2 rounded-xl bg-emerald-600 px-4 py-2 text-sm font-semibold text-white shadow-sm hover:bg-emerald-500">
                        <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M4.5 12.75l6 6 9-13.5"/></svg>
                        Tandai Selesai
                    </button>
                </form>
                <form method="POST" action="{{ route('admin.orders.update-status', $order) }}"
                    onsubmit="return confirm('Batalkan pesanan ini?')">
                    @csrf
                    <input type="hidden" name="status" value="cancelled">
                    <button type="submit" class="inline-flex items-center gap-2 rounded-xl bg-red-600 px-4 py-2 text-sm font-semibold text-white shadow-sm hover:bg-red-500">
                        <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/></svg>
                        Batalkan
                    </button>
                </form>
            </div>
        </div>
    </div>

    <div class="space-y-6">
        <div class="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm">
            <h2 class="font-semibold text-slate-900">Item Pesanan</h2>
            <div class="mt-4 space-y-3">
                @foreach ($order->items as $item)
                    <div class="flex items-center justify-between text-sm">
                        <span class="text-slate-600">{{ $item->product->title }} <span class="text-slate-400">x{{ $item->quantity }}</span></span>
                        <span class="font-medium text-slate-900">Rp {{ number_format($item->subtotal, 0, ',', '.') }}</span>
                    </div>
                @endforeach
            </div>

            <dl class="mt-4 space-y-2 border-t border-slate-200 pt-4 text-sm">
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

@push('scripts')
@unless ($order->isDigitalOnly())
<script>
    const copyButton = document.getElementById('copy-address');
    const copyFeedback = document.getElementById('copy-feedback');

    copyButton.addEventListener('click', async function () {
        const text = copyButton.dataset.copy;
        try {
            await navigator.clipboard.writeText(text);
            copyFeedback.classList.remove('hidden');
            setTimeout(() => copyFeedback.classList.add('hidden'), 2000);
        } catch (e) {
            alert('Gagal menyalin alamat. Salin secara manual.');
        }
    });
</script>
@endunless
@endpush
@endsection