@extends('layouts.app')

@section('title', 'Dashboard')

@section('content')
<div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8 py-10">
    <div class="flex items-center justify-between">
        <div>
            <h1 class="text-2xl font-extrabold tracking-tight text-slate-900">Halo, {{ auth()->user()->name }}</h1>
            <p class="mt-1 text-sm text-slate-500">{{ auth()->user()->email }}</p>
        </div>
        <span class="inline-flex items-center rounded-full bg-emerald-100 px-3 py-1 text-xs font-semibold text-emerald-700">
            {{ auth()->user()->hasVerifiedOtp() ? 'Email Terverifikasi' : 'Belum Terverifikasi' }}
        </span>
    </div>

    <div class="mt-8 grid gap-6 sm:grid-cols-2">
        <div class="rounded-2xl border border-slate-200 bg-white p-6">
            <p class="text-sm font-medium text-slate-500">Total Pesanan</p>
            <p class="mt-2 text-3xl font-bold text-slate-900">{{ $ordersCount }}</p>
        </div>
        <div class="rounded-2xl border border-slate-200 bg-white p-6">
            <p class="text-sm font-medium text-slate-500">Alamat Tersimpan</p>
            <p class="mt-2 text-3xl font-bold text-slate-900">{{ $addressesCount }}</p>
        </div>
    </div>

    <div class="mt-8 rounded-2xl border border-slate-200 bg-white">
        <div class="px-6 pt-6">
            <h2 class="font-semibold text-slate-900">Riwayat Pesanan</h2>
            <p class="mt-1 text-sm text-slate-500">Pesanan terbaru Anda dan status pengirimannya.</p>
        </div>

        @if ($orders->isNotEmpty())
            <div class="mt-4 overflow-x-auto">
                <table class="w-full text-left text-sm">
                    <thead>
                        <tr class="border-y border-slate-200 bg-slate-100 text-xs uppercase tracking-wide text-slate-500">
                            <th class="px-6 py-3 font-medium">Nomor Pesanan</th>
                            <th class="px-6 py-3 font-medium">Tanggal</th>
                            <th class="px-6 py-3 font-medium">Total Belanja</th>
                            <th class="px-6 py-3 font-medium">Status</th>
                            <th class="px-6 py-3 font-medium">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-200">
                        @foreach ($orders as $order)
                            <tr>
                                <td class="px-6 py-4 font-semibold text-slate-900">{{ $order->order_number }}</td>
                                <td class="px-6 py-4 text-slate-500">{{ $order->created_at->format('d M Y, H:i') }}</td>
                                <td class="px-6 py-4 font-semibold text-slate-900">Rp {{ number_format($order->grand_total, 0, ',', '.') }}</td>
                                <td class="px-6 py-4">
                                    <span class="inline-flex rounded-full px-2.5 py-0.5 text-xs font-semibold {{ $order->status === 'pending' || $order->status === 'processing' ? 'bg-amber-100 text-amber-700' : ($order->status === 'shipped' ? 'bg-[#06538b]/10 text-[#06538b]' : ($order->status === 'completed' ? 'bg-emerald-100 text-emerald-700' : ($order->status === 'cancelled' ? 'bg-red-100 text-red-700' : 'bg-sky-100 text-sky-700'))) }}">
                                        {{ strtoupper($order->status) }}
                                    </span>
                                </td>
                                <td class="px-6 py-4">
                                    <a href="{{ route('customer.orders.show', $order) }}"
                                        class="inline-flex items-center gap-1 rounded-lg bg-[#06538b] px-3 py-1.5 text-xs font-semibold text-white shadow-sm transition-colors duration-200 hover:bg-[#1a738c]">
                                        Lihat Detail
                                    </a>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @else
            <div class="mt-4 rounded-b-2xl border-t border-slate-200 px-6 py-12 text-center">
                <p class="text-sm font-medium text-slate-800">Anda belum memiliki pesanan.</p>
                <p class="mt-1 text-sm text-slate-500">Mulai belanja sekarang!</p>
                <a href="{{ route('catalog.index') }}"
                    class="mt-4 inline-flex items-center gap-2 rounded-lg bg-[#06538b] px-4 py-2 text-sm font-medium text-white shadow-sm transition-all duration-200 hover:bg-[#1a738c] focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-[#06538b]">
                    Belanja Sekarang
                </a>
            </div>
        @endif

        @if ($orders->hasPages())
            <div class="px-6 py-4 border-t border-slate-200">
                {{ $orders->links() }}
            </div>
        @endif
    </div>

    <div class="mt-8 rounded-2xl border border-slate-200 bg-white p-6">
        <h2 class="font-semibold text-slate-900">Status Verifikasi Email</h2>
        <p class="mt-2 text-sm text-slate-500">
            Verifikasi email wajib dilakukan sebelum Anda dapat melakukan checkout.
            @if (! auth()->user()->hasVerifiedOtp())
                <a href="{{ route('verify-otp.show') }}" class="font-semibold text-[#06538b] hover:text-[#1a738c]">Verifikasi sekarang</a>.
            @endif
        </p>
    </div>
</div>
@endsection