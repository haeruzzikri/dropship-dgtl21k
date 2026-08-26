@extends('admin.layouts.app')

@section('title', 'Pesanan Masuk')

@php
    $statusBadgeClasses = [
        'paid' => 'bg-green-100 text-green-800',
        'completed' => 'bg-green-100 text-green-800',
        'pending' => 'bg-amber-100 text-amber-800',
        'processing' => 'bg-[#06538b]/10 text-[#06538b]',
        'shipped' => 'bg-sky-100 text-sky-800',
        'cancelled' => 'bg-rose-100 text-rose-800',
    ];
@endphp

@section('content')
<div class="flex items-center justify-between">
    <div>
        <h1 class="text-2xl font-extrabold tracking-tight text-slate-900">Pesanan Masuk</h1>
        <p class="mt-1 text-sm text-slate-600">Kelola pesanan dari pembeli.</p>
    </div>
</div>

<div class="mt-6 flex flex-wrap items-center gap-3 rounded-2xl border border-slate-200 bg-white p-4 shadow-sm">
    <form method="GET" action="{{ url()->current() }}" class="flex flex-wrap items-center gap-3">
        <input type="text" name="search" value="{{ request('search') }}" placeholder="Cari no. pesanan / nama / email..."
            class="w-64 rounded-xl border border-slate-300 bg-slate-50 px-3 py-2 text-sm text-slate-900 placeholder-slate-400 transition focus:border-[#06538b] focus:bg-white focus:ring-2 focus:ring-[#06538b]/10">
        <select name="status"
            class="rounded-xl border border-slate-300 bg-white px-3 py-2 text-sm text-slate-900 transition focus:border-[#06538b] focus:bg-white focus:ring-2 focus:ring-[#06538b]/10">
            <option value="">Semua Status</option>
            @foreach ($statuses as $status)
                <option value="{{ $status }}" @selected(request('status') === $status)>{{ ucfirst($status) }}</option>
            @endforeach
        </select>
        <button type="submit"
            class="rounded-lg bg-[#06538b] px-4 py-2 text-sm font-medium text-white shadow-sm transition-all duration-200 hover:bg-[#1a738c] focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-[#06538b]">Filter</button>
        <a href="{{ url()->current() }}"
            class="rounded-xl border border-slate-300 px-4 py-2 text-sm font-medium text-slate-600 transition hover:bg-slate-100">Reset</a>
    </form>
</div>

<div class="mt-6 overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
    <div class="overflow-x-auto">
        <table class="min-w-full divide-y divide-slate-200">
            <thead class="bg-slate-50">
                <tr>
                    <th class="px-6 py-3.5 text-left text-xs font-semibold uppercase tracking-wider text-slate-500">No. Pesanan</th>
                    <th class="px-6 py-3.5 text-left text-xs font-semibold uppercase tracking-wider text-slate-500">Pembeli</th>
                    <th class="px-6 py-3.5 text-left text-xs font-semibold uppercase tracking-wider text-slate-500">Total</th>
                    <th class="px-6 py-3.5 text-left text-xs font-semibold uppercase tracking-wider text-slate-500">Status</th>
                    <th class="px-6 py-3.5 text-left text-xs font-semibold uppercase tracking-wider text-slate-500">Tanggal</th>
                    <th class="px-6 py-3.5 text-right text-xs font-semibold uppercase tracking-wider text-slate-500">Aksi</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-200">
                @forelse ($orders as $order)
                    <tr class="transition hover:bg-slate-50/50">
                        <td class="px-6 py-4">
                            <p class="text-sm font-semibold text-slate-900">{{ $order->order_number }}</p>
                            <p class="text-xs text-slate-400">{{ $order->items_count ?? $order->items->count() }} item</p>
                        </td>
                        <td class="px-6 py-4">
                            <p class="text-sm font-medium text-slate-900">{{ $order->user->name }}</p>
                            <p class="text-xs text-slate-400">{{ $order->user->email }}</p>
                        </td>
                        <td class="px-6 py-4 text-sm font-semibold text-slate-900">Rp {{ number_format($order->grand_total, 0, ',', '.') }}</td>
                        <td class="px-6 py-4">
                            <span class="inline-flex rounded-full border border-transparent px-2.5 py-0.5 text-xs font-semibold {{ $statusBadgeClasses[$order->status] ?? 'bg-slate-100 text-slate-500' }}">
                                {{ strtoupper($order->status) }}
                            </span>
                        </td>
                        <td class="px-6 py-4 text-sm text-slate-600">{{ $order->created_at->format('d M Y') }}</td>
                        <td class="px-6 py-4 text-right">
                            <a href="{{ route('admin.orders.show', $order) }}" class="inline-flex items-center gap-1 text-sm font-semibold text-[#06538b] hover:text-[#1a738c]">
                                <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M2.036 12.322a1.012 1.012 0 010-.639C3.423 7.51 7.36 4.5 12 4.5c4.638 0 8.573 3.007 9.963 7.178.07.207.07.431 0 .639C20.577 16.49 16.64 19.5 12 19.5c-4.638 0-8.573-3.007-9.963-7.178z"/><path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/></svg>
                                Detail
                            </a>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="6" class="px-6 py-12 text-center text-sm text-slate-500">Belum ada pesanan masuk.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
    <div class="border-t border-slate-200 px-6 py-4">
        {{ $orders->links() }}
    </div>
</div>
@endsection