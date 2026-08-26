@extends('admin.layouts.app')

@section('title', 'Edit Kategori')

@section('content')
<div class="max-w-xl">
    <a href="{{ route('admin.categories.index') }}" class="inline-flex items-center gap-1 text-sm font-semibold text-[#06538b] hover:text-[#1a738c]">
        <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M10.5 19.5L3 12m0 0l7.5-7.5M3 12h18"/></svg>
        Kembali
    </a>
    <h1 class="mt-2 text-2xl font-extrabold tracking-tight text-slate-900">Edit Kategori</h1>

    <form method="POST" action="{{ route('admin.categories.update', $category) }}"
        class="mt-6 space-y-5 rounded-2xl border border-slate-200 bg-white p-6 shadow-sm">
        @csrf
        @method('PUT')

        <div>
            <label for="name" class="block text-sm font-medium text-slate-700">Nama Kategori</label>
            <input id="name" type="text" name="name" value="{{ old('name', $category->name) }}" required maxlength="100"
                class="mt-1 block w-full rounded-xl border border-slate-300 px-3 py-2 text-sm transition focus:border-[#06538b] focus:ring-2 focus:ring-[#06538b]/10">
            @error('name') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
            <p class="mt-1 text-xs text-slate-400">Slug saat ini: {{ $category->slug }} (diperbarui otomatis dari nama).</p>
        </div>

        <div class="flex gap-3 pt-2">
            <button type="submit"
                class="inline-flex items-center gap-2 rounded-lg bg-[#06538b] px-6 py-2.5 text-sm font-semibold text-white shadow-sm hover:bg-[#1a738c]">
                <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M15.2 3a2 2 0 011.4.6l3.8 3.8a2 2 0 01.6 1.4v10.7a2 2 0 01-2 2H5a2 2 0 01-2-2V5a2 2 0 012-2h10.2z"/><path stroke-linecap="round" stroke-linejoin="round" d="M17 21v-7a1 1 0 00-1-1H8a1 1 0 00-1 1v7M7 3v4a1 1 0 001 1h7"/></svg>
                Simpan Perubahan
            </button>
            <a href="{{ route('admin.categories.index') }}"
                class="inline-flex items-center gap-2 rounded-xl border border-slate-300 px-6 py-2.5 text-sm font-semibold text-slate-700 hover:bg-slate-50">
                <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/></svg>
                Batal
            </a>
        </div>
    </form>
</div>
@endsection
