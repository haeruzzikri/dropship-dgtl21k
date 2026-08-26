@extends('admin.layouts.app')

@section('title', 'Profil Saya')

@section('content')
<div class="max-w-2xl">
    <h1 class="text-2xl font-extrabold tracking-tight text-slate-900">Profil Saya</h1>
    <p class="mt-1 text-sm text-slate-600">Perbarui data profil dan password akun Anda.</p>

    <form method="POST" action="{{ route('admin.profile.update') }}"
        class="mt-6 space-y-5 rounded-2xl border border-slate-200 bg-white p-6 shadow-sm">
        @csrf
        @method('PUT')

        <div>
            <label for="name" class="block text-sm font-medium text-slate-700">Nama</label>
            <input id="name" type="text" name="name" value="{{ old('name', $user->name) }}" required
                class="mt-1 block w-full rounded-xl border border-slate-300 px-3 py-2 text-sm transition focus:border-[#06538b] focus:ring-2 focus:ring-[#06538b]/10">
            @error('name') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
        </div>

        <div>
            <label for="email" class="block text-sm font-medium text-slate-700">Email</label>
            <input id="email" type="email" name="email" value="{{ old('email', $user->email) }}" required
                class="mt-1 block w-full rounded-xl border border-slate-300 px-3 py-2 text-sm transition focus:border-[#06538b] focus:ring-2 focus:ring-[#06538b]/10">
            @error('email') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
        </div>

        <div class="flex gap-3 pt-2">
            <button type="submit"
                class="inline-flex items-center gap-2 rounded-lg bg-[#06538b] px-6 py-2.5 text-sm font-semibold text-white shadow-sm hover:bg-[#1a738c]">
                <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M15.2 3a2 2 0 011.4.6l3.8 3.8a2 2 0 01.6 1.4v10.7a2 2 0 01-2 2H5a2 2 0 01-2-2V5a2 2 0 012-2h10.2z"/><path stroke-linecap="round" stroke-linejoin="round" d="M17 21v-7a1 1 0 00-1-1H8a1 1 0 00-1 1v7M7 3v4a1 1 0 001 1h7"/></svg>
                Simpan Perubahan
            </button>
        </div>
    </form>

    <form id="password" method="POST" action="{{ route('admin.profile.password') }}"
        class="mt-8 space-y-5 scroll-mt-24 rounded-2xl border border-slate-200 bg-white p-6 shadow-sm">
        @csrf
        @method('PUT')

        <div>
            <h2 class="font-semibold text-slate-900">Ubah Password</h2>
            <p class="mt-1 text-xs text-slate-500">Masukkan password lama Anda sebagai konfirmasi keamanan.</p>
        </div>

        <div>
            <label for="current_password" class="block text-sm font-medium text-slate-700">Password Lama</label>
            <input id="current_password" type="password" name="current_password" required
                class="mt-1 block w-full rounded-xl border border-slate-300 px-3 py-2 text-sm transition focus:border-[#06538b] focus:ring-2 focus:ring-[#06538b]/10">
            @error('current_password') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
        </div>

        <div>
            <label for="password_new" class="block text-sm font-medium text-slate-700">Password Baru</label>
            <input id="password_new" type="password" name="password" required minlength="8"
                placeholder="Minimal 8 karakter"
                class="mt-1 block w-full rounded-xl border border-slate-300 px-3 py-2 text-sm transition focus:border-[#06538b] focus:ring-2 focus:ring-[#06538b]/10">
            @error('password') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
        </div>

        <div>
            <label for="password_confirmation" class="block text-sm font-medium text-slate-700">Konfirmasi Password Baru</label>
            <input id="password_confirmation" type="password" name="password_confirmation" required minlength="8"
                class="mt-1 block w-full rounded-xl border border-slate-300 px-3 py-2 text-sm transition focus:border-[#06538b] focus:ring-2 focus:ring-[#06538b]/10">
        </div>

        <div class="pt-2">
            <button type="submit"
                class="inline-flex items-center gap-2 rounded-lg bg-[#06538b] px-6 py-2.5 text-sm font-semibold text-white shadow-sm hover:bg-[#1a738c]">
                <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M15.75 5.25a3 3 0 013 3m3 0a6 6 0 01-7.029 5.912c-.563-.097-1.159.026-1.563.43L10.5 17.25H8.25v2.25H6v2.25H2.25v-2.818c0-.597.237-1.17.659-1.591l6.499-6.499c.404-.404.527-1 .43-1.563A6 6 0 1121.75 8.25z"/></svg>
                Ubah Password
            </button>
        </div>
    </form>
</div>
@endsection
