@extends('admin.layouts.app')

@section('title', 'Kategori Produk')

@section('content')
<div class="flex items-center justify-between">
    <div>
        <h1 class="text-2xl font-extrabold tracking-tight text-slate-900">Kategori Produk</h1>
        <p class="mt-1 text-sm text-slate-600">Kelola kategori yang tampil sebagai tab filter di katalog.</p>
    </div>
</div>

<div class="mt-6 grid gap-6 lg:grid-cols-3">
    <form method="POST" action="{{ route('admin.categories.store') }}"
        class="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm">
        @csrf
        <h2 class="font-semibold text-slate-900">Tambah Kategori</h2>
        <label for="name" class="mt-4 block text-sm font-medium text-slate-700">Nama Kategori</label>
        <input id="name" type="text" name="name" value="{{ old('name') }}" required maxlength="100"
            placeholder="Contoh: Elektronik"
            class="mt-1 block w-full rounded-xl border border-slate-300 px-3 py-2 text-sm transition focus:border-[#06538b] focus:ring-2 focus:ring-[#06538b]/10">
        @error('name') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
        <button type="submit"
            class="mt-4 inline-flex items-center gap-2 rounded-lg bg-[#06538b] px-5 py-2 text-sm font-semibold text-white shadow-sm hover:bg-[#1a738c]">
            <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M12 4.5v15m7.5-7.5h-15"/></svg>
            Simpan Kategori
        </button>
    </form>

    <div class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm lg:col-span-2">
        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-slate-200">
            <thead class="bg-slate-50">
                <tr>
                    <th class="px-6 py-3.5 text-left text-xs font-semibold uppercase tracking-wider text-slate-500">Nama</th>
                    <th class="px-6 py-3.5 text-left text-xs font-semibold uppercase tracking-wider text-slate-500">Slug</th>
                    <th class="px-6 py-3.5 text-left text-xs font-semibold uppercase tracking-wider text-slate-500">Produk</th>
                    <th class="px-6 py-3.5 text-right text-xs font-semibold uppercase tracking-wider text-slate-500">Aksi</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-200">
                @forelse ($categories as $category)
                    <tr class="transition hover:bg-slate-50/50">
                        <td class="px-6 py-4 text-sm font-semibold text-slate-900">{{ $category->name }}</td>
                        <td class="px-6 py-4 text-sm text-slate-500">{{ $category->slug }}</td>
                        <td class="px-6 py-4 text-sm text-slate-600">{{ $category->products_count }}</td>
                        <td class="px-6 py-4 text-right">
                            <div class="flex justify-end gap-2">
                                <a href="{{ route('admin.categories.edit', $category) }}" class="inline-flex items-center gap-1 text-sm font-semibold text-[#06538b] hover:text-[#1a738c]">
                                    <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M16.862 4.487l1.687-1.688a1.875 1.875 0 112.652 2.652L10.582 16.07a4.5 4.5 0 01-1.897 1.13L6 18l.8-2.685a4.5 4.5 0 011.13-1.897l8.932-8.931zm0 0L19.5 7.125"/></svg>
                                    Edit
                                </a>
                                <form method="POST" action="{{ route('admin.categories.destroy', $category) }}"
                                    onsubmit="return confirm('Hapus kategori ini? Produk terkait menjadi tanpa kategori.')">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="inline-flex items-center gap-1 text-sm font-semibold text-red-600 hover:text-red-500">
                                        <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M14.74 9l-.346 9m-4.788 0L9.26 9m9.968-3.21c.342.052.682.107 1.022.166m-1.022-.165L18.16 19.673a2.25 2.25 0 01-2.244 2.077H8.084a2.25 2.25 0 01-2.244-2.077L4.772 5.79m14.456 0a48.108 48.108 0 00-3.478-.397m-12 .562c.34-.059.68-.114 1.022-.165m0 0a48.11 48.11 0 013.478-.397m7.5 0v-.916c0-1.18-.91-2.164-2.09-2.201a51.964 51.964 0 00-3.32 0c-1.18.037-2.09 1.022-2.09 2.201v.916m7.5 0a48.667 48.667 0 00-7.5 0"/></svg>
                                        Hapus
                                    </button>
                                </form>
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="4" class="px-6 py-12 text-center text-sm text-slate-500">Belum ada kategori.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
        </div>
    </div>
</div>
@endsection
