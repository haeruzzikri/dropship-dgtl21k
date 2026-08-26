@extends('layouts.app')

@section('title', 'Pesanan Saya')

@section('content')
<div class="mx-auto max-w-5xl px-4 sm:px-6 lg:px-8 py-10">
    <div class="flex items-center justify-between">
        <div>
            <h1 class="text-2xl font-extrabold tracking-tight text-slate-900">Pesanan Saya</h1>
            <p class="mt-1 text-sm text-slate-500">Riwayat dan status pesanan Anda.</p>
        </div>
        <a href="{{ route('catalog.index') }}" class="text-sm font-semibold text-[#06538b] hover:text-[#1a738c]">Belanja Lagi</a>
    </div>

    <div class="mt-8 space-y-4">
        @forelse ($orders as $order)
            <div class="rounded-2xl border border-slate-200 bg-white p-5">
                <div class="flex flex-wrap items-center justify-between gap-3">
                    <div>
                        <a href="{{ route('customer.orders.show', $order) }}" class="font-semibold text-[#06538b] hover:text-[#1a738c]">
                            {{ $order->order_number }}
                        </a>
                        <p class="mt-0.5 text-xs text-slate-500">{{ $order->created_at->format('d M Y, H:i') }}</p>
                    </div>
                    <div class="flex items-center gap-3">
                        <span class="inline-flex rounded-full px-2.5 py-0.5 text-xs font-semibold {{ $order->status === 'pending' || $order->status === 'processing' ? 'bg-amber-100 text-amber-700' : ($order->status === 'shipped' ? 'bg-[#06538b]/10 text-[#06538b]' : ($order->status === 'completed' ? 'bg-emerald-100 text-emerald-700' : ($order->status === 'cancelled' ? 'bg-red-100 text-red-700' : 'bg-sky-100 text-sky-700'))) }}">
                            {{ strtoupper($order->status) }}
                        </span>
                        <span class="font-bold text-slate-900">Rp {{ number_format($order->grand_total, 0, ',', '.') }}</span>
                    </div>
                </div>

                <div class="mt-4 border-t border-slate-200 pt-4">
                    <div class="space-y-1">
                        @foreach ($order->items as $item)
                            <p class="text-sm text-slate-500">
                                {{ $item->product->title }} <span class="text-slate-500">x{{ $item->quantity }}</span>
                            </p>
                        @endforeach
                    </div>

                    @if ($order->status === 'shipped' && $order->tracking_number)
                        <p class="mt-3 text-sm text-slate-500">
                            <span class="font-medium text-slate-800">Nomor Resi:</span>
                            {{ $order->tracking_number }} (Ongkos Kirim Standar)
                        </p>
                    @endif

                    @if ($order->status === 'pending' && $order->snap_token)
                        <div class="mt-4 flex justify-end">
                            @if (str_starts_with($order->snap_token, 'mock-'))
                                <a href="{{ route('customer.orders.show', $order) }}"
                                    class="rounded-xl border border-[#06538b]/20 bg-[#06538b]/10 px-5 py-2 text-sm font-semibold text-[#1a738c] hover:bg-[#06538b]/10">
                                    Selesaikan Pembayaran
                                </a>
                            @else
                                <button type="button"
                                    class="pay-now-btn inline-flex items-center gap-2 rounded-lg bg-[#06538b] px-5 py-2 text-sm font-medium text-white shadow-sm transition-all duration-200 hover:bg-[#1a738c] focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-[#06538b] disabled:cursor-not-allowed disabled:opacity-50"
                                    data-snap-token="{{ $order->snap_token }}"
                                    data-order-url="{{ route('customer.orders.show', $order) }}">
                                    <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M21 12a2.25 2.25 0 00-2.25-2.25H15a3 3 0 11-6 0H5.25A2.25 2.25 0 003 12m18 0v6a2.25 2.25 0 01-2.25 2.25H5.25A2.25 2.25 0 013 18v-6m18 0V9M3 12V9m18 0a2.25 2.25 0 00-2.25-2.25H5.25A2.25 2.25 0 003 9m18 0V6a2.25 2.25 0 00-2.25-2.25H5.25A2.25 2.25 0 003 6v3"/></svg>
                                    Bayar Sekarang
                                </button>
                            @endif
                        </div>
                    @elseif ($order->status === 'paid')
                        <div class="mt-4 flex items-center justify-end gap-2 text-sm text-emerald-600">
                            <span class="inline-flex rounded-full bg-emerald-100 px-2.5 py-0.5 text-xs font-semibold text-emerald-700">
                                LUNAS
                            </span>
                            @if ($order->payment_method)
                                via {{ $order->payment_method }}
                            @endif
                        </div>
                    @endif
                </div>
            </div>
        @empty
            <div class="rounded-2xl border border-dashed border-slate-300 bg-white p-12 text-center">
                <p class="text-sm text-slate-500">Belum ada pesanan.</p>
                <a href="{{ route('catalog.index') }}"
                    class="mt-4 inline-flex items-center gap-2 rounded-lg bg-[#06538b] px-6 py-2.5 text-sm font-medium text-white shadow-sm transition-all duration-200 hover:bg-[#1a738c] focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-[#06538b]">
                    Mulai Belanja
                </a>
            </div>
        @endforelse
    </div>

    <div class="mt-8">
        {{ $orders->links() }}
    </div>
</div>

@push('scripts')
<script>
    document.querySelectorAll('.pay-now-btn').forEach(function (btn) {
        btn.addEventListener('click', function () {
            if (!window.snap) {
                alert('Snap Midtrans belum siap. Muat ulang halaman lalu coba lagi.');
                return;
            }

            btn.disabled = true;
            btn.textContent = 'Membuka pembayaran...';

            window.snap.pay(btn.dataset.snapToken, {
                onSuccess: function (result) {
                    window.location.href = btn.dataset.orderUrl;
                },
                onPending: function (result) {
                    window.location.reload();
                },
                onError: function (result) {
                    alert('Terjadi kesalahan pembayaran. Silakan coba lagi.');
                    btn.disabled = false;
                    btn.textContent = 'Bayar Sekarang';
                },
                onClose: function () {
                    alert('Popup pembayaran ditutup sebelum selesai. Pesanan tetap berstatus PENDING dan dapat dibayar kembali.');
                    btn.disabled = false;
                    btn.textContent = 'Bayar Sekarang';
                },
            });
        });
    });
</script>
@endpush
@endsection