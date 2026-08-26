@extends('admin.layouts.app')

@section('title', $discount->exists ? 'Edit Promo' : 'Tambah Promo')

@section('content')
<div class="max-w-2xl">
    <a href="{{ route('admin.discounts.index') }}" class="inline-flex items-center gap-1 text-sm font-semibold text-[#06538b] hover:text-[#1a738c]">
        <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M10.5 19.5L3 12m0 0l7.5-7.5M3 12h18"/></svg>
        Kembali
    </a>
    <h1 class="mt-2 text-2xl font-extrabold tracking-tight text-slate-900">{{ $discount->exists ? 'Edit Kode Promo' : 'Tambah Kode Promo' }}</h1>

    <form method="POST" action="{{ $discount->exists ? route('admin.discounts.update', $discount) : route('admin.discounts.store') }}"
        class="mt-6 space-y-5 rounded-2xl border border-slate-200 bg-white p-6 shadow-sm">
        @csrf
        @if ($discount->exists)
            @method('PUT')
        @endif

        <div class="grid gap-5 sm:grid-cols-2">
            <div>
                <label for="code" class="block text-sm font-medium text-slate-700">Kode Promo</label>
                <input id="code" type="text" name="code" value="{{ old('code', $discount->code) }}" required
                    class="mt-1 block w-full rounded-lg border border-slate-300 px-3 py-2 text-sm uppercase focus:border-[#06538b] focus:ring-[#06538b]">
                @error('code') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
            </div>
            <div>
                <label for="type" class="block text-sm font-medium text-slate-700">Tipe Diskon</label>
                <select id="type" name="type" class="mt-1 block w-full rounded-xl border border-slate-300 px-3 py-2 text-sm transition focus:border-[#06538b] focus:ring-2 focus:ring-[#06538b]/10">
                    <option value="percentage" @selected(old('type', $discount->type) === 'percentage')>Persentase (%)</option>
                    <option value="fixed" @selected(old('type', $discount->type) === 'fixed')>Nominal (Rp)</option>
                </select>
                @error('type') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
            </div>
            <div>
                <label for="value" class="block text-sm font-medium text-slate-700">Nilai Diskon</label>
                <input id="value" type="number" step="0.01" min="0" name="value" value="{{ old('value', $discount->value) }}" required
                    class="mt-1 block w-full rounded-xl border border-slate-300 px-3 py-2 text-sm transition focus:border-[#06538b] focus:ring-2 focus:ring-[#06538b]/10">
                @error('value') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
            </div>
            <div>
                <label for="min_order_amount" class="block text-sm font-medium text-slate-700">Min. Belanja (Rp) <span class="text-slate-400">(opsional)</span></label>
                <input id="min_order_amount" type="number" step="0.01" min="0" name="min_order_amount" value="{{ old('min_order_amount', $discount->min_order_amount) }}"
                    class="mt-1 block w-full rounded-xl border border-slate-300 px-3 py-2 text-sm transition focus:border-[#06538b] focus:ring-2 focus:ring-[#06538b]/10">
                @error('min_order_amount') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
            </div>
            <div>
                <label for="usage_limit" class="block text-sm font-medium text-slate-700">Batas Pemakaian <span class="text-slate-400">(opsional)</span></label>
                <input id="usage_limit" type="number" min="1" name="usage_limit" value="{{ old('usage_limit', $discount->usage_limit) }}"
                    class="mt-1 block w-full rounded-xl border border-slate-300 px-3 py-2 text-sm transition focus:border-[#06538b] focus:ring-2 focus:ring-[#06538b]/10">
                @error('usage_limit') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
            </div>
            <div>
                <label for="valid_until" class="block text-sm font-medium text-slate-700">Berlaku s/d <span class="text-slate-400">(opsional)</span></label>
                <input id="valid_until" type="datetime-local" name="valid_until"
                    value="{{ old('valid_until', $discount->valid_until?->format('Y-m-d\TH:i')) }}"
                    class="mt-1 block w-full rounded-xl border border-slate-300 px-3 py-2 text-sm transition focus:border-[#06538b] focus:ring-2 focus:ring-[#06538b]/10">
                @error('valid_until') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
            </div>
        </div>

        <label class="flex items-center gap-2 text-sm text-slate-700">
            <input type="checkbox" name="is_active" value="1"
                class="rounded border-slate-300 text-[#06538b] focus:ring-[#06538b]"
                @checked(old('is_active', $discount->is_active))>
            Promo aktif
        </label>

        <div class="flex gap-3 pt-2">
            <button type="submit"
                class="inline-flex items-center gap-2 rounded-lg bg-[#06538b] px-6 py-2.5 text-sm font-semibold text-white shadow-sm hover:bg-[#1a738c]">
                <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M15.2 3a2 2 0 011.4.6l3.8 3.8a2 2 0 01.6 1.4v10.7a2 2 0 01-2 2H5a2 2 0 01-2-2V5a2 2 0 012-2h10.2z"/><path stroke-linecap="round" stroke-linejoin="round" d="M17 21v-7a1 1 0 00-1-1H8a1 1 0 00-1 1v7M7 3v4a1 1 0 001 1h7"/></svg>
                {{ $discount->exists ? 'Simpan Perubahan' : 'Simpan Promo' }}
            </button>
            <a href="{{ route('admin.discounts.index') }}"
                class="inline-flex items-center gap-2 rounded-xl border border-slate-300 px-6 py-2.5 text-sm font-semibold text-slate-700 hover:bg-slate-50">
                <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/></svg>
                Batal
            </a>
        </div>
    </form>
</div>
@endsection