@extends('admin.layouts.app')

@section('title', 'Pengaturan Margin')

@section('content')
<div class="max-w-xl">
    <div>
        <h1 class="text-2xl font-extrabold tracking-tight text-slate-900">Pengaturan Margin</h1>
        <p class="mt-1 text-sm text-slate-600">Margin admin yang ditambahkan ke harga dasar ongkos kirim (Ongkos Kirim Standar).</p>
    </div>

    <form method="POST" action="{{ route('admin.settings.margin.update') }}"
        class="mt-6 space-y-5 rounded-2xl border border-slate-200 bg-white p-6 shadow-sm">
        @csrf

        <div>
            <label for="shipping_markup_value" class="block text-sm font-medium text-slate-700">Margin Ongkos Kirim (Rp)</label>
            <input id="shipping_markup_value" type="number" min="0" name="shipping_markup_value"
                value="{{ old('shipping_markup_value', $markupValue) }}" required
                class="mt-1 block w-full rounded-xl border border-slate-300 px-3 py-2 text-sm transition focus:border-[#06538b] focus:ring-2 focus:ring-[#06538b]/10">
            @error('shipping_markup_value')
                <p class="mt-1 text-xs text-red-600">{{ $message }}</p>
            @enderror
            <p class="mt-2 text-xs text-slate-400">
                Nilai ini akan ditambahkan pada setiap pesanan sebagai margin admin di atas tarif dasar ekspedisi.
            </p>
        </div>

        <div class="flex gap-3 pt-2">
            <button type="submit"
                class="inline-flex items-center gap-2 rounded-lg bg-[#06538b] px-6 py-2.5 text-sm font-semibold text-white hover:bg-[#1a738c]">
                <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M15.2 3a2 2 0 011.4.6l3.8 3.8a2 2 0 01.6 1.4v10.7a2 2 0 01-2 2H5a2 2 0 01-2-2V5a2 2 0 012-2h10.2z"/><path stroke-linecap="round" stroke-linejoin="round" d="M17 21v-7a1 1 0 00-1-1H8a1 1 0 00-1 1v7M7 3v4a1 1 0 001 1h7"/></svg>
                Simpan Pengaturan
            </button>
        </div>
    </form>
</div>
@endsection