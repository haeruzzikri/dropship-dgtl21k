@extends('layouts.app')

@section('title', 'Profil Saya')

@section('content')
<div class="mx-auto max-w-5xl px-4 sm:px-6 lg:px-8 py-10">
    <div class="flex items-center justify-between">
        <div>
            <h1 class="text-2xl font-extrabold tracking-tight text-slate-900">Profil Saya</h1>
            <p class="mt-1 text-sm text-slate-500">Kelola data diri dan keamanan akun Anda.</p>
        </div>
        <a href="{{ route('dashboard') }}" class="text-sm font-semibold text-[#06538b] hover:text-[#1a738c]">Kembali ke Dashboard</a>
    </div>

    <div class="mt-8 grid items-start gap-6 lg:grid-cols-2">
        <form method="POST" action="{{ route('profile.update') }}" class="rounded-2xl border border-slate-200 bg-white p-6">
            @csrf
            @method('PUT')

            <h2 class="font-semibold text-slate-900">Data Diri</h2>

            <div class="mt-5 space-y-4">
                <div>
                    <label for="name" class="block text-sm font-medium text-slate-600">Nama Lengkap</label>
                    <input id="name" type="text" name="name" value="{{ old('name', $user->name) }}" required
                        class="mt-1 block w-full rounded-xl border border-slate-300 bg-slate-50 px-3 py-2 text-sm text-slate-900 placeholder-slate-500 transition focus:border-[#06538b] focus:bg-white focus:ring-2 focus:ring-[#06538b]/10">
                    @error('name') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
                </div>
                <div>
                    <label for="email" class="block text-sm font-medium text-slate-600">Email</label>
                    <input id="email" type="email" name="email" value="{{ old('email', $user->email) }}" required
                        class="mt-1 block w-full rounded-xl border border-slate-300 bg-slate-50 px-3 py-2 text-sm text-slate-900 placeholder-slate-500 transition focus:border-[#06538b] focus:bg-white focus:ring-2 focus:ring-[#06538b]/10">
                    @error('email') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
                </div>
                <div>
                    <label for="phone" class="block text-sm font-medium text-slate-600">Nomor HP</label>
                    <input id="phone" type="tel" name="phone" value="{{ old('phone', $user->phone) }}"
                        placeholder="08xxxxxxxxxx"
                        class="mt-1 block w-full rounded-xl border border-slate-300 bg-slate-50 px-3 py-2 text-sm text-slate-900 placeholder-slate-500 transition focus:border-[#06538b] focus:bg-white focus:ring-2 focus:ring-[#06538b]/10">
                    @error('phone') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
                </div>
            </div>

            <button type="submit"
                class="mt-6 flex w-full items-center justify-center rounded-lg bg-[#06538b] px-6 py-3 text-sm font-medium text-white shadow-sm transition-all duration-200 hover:bg-[#1a738c] focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-[#06538b]">
                Simpan Data Diri
            </button>
        </form>

        <form method="POST" action="{{ route('profile.password') }}" class="h-fit rounded-2xl border border-slate-200 bg-white p-6">
            @csrf
            @method('PUT')

            <h2 class="font-semibold text-slate-900">Ganti Password</h2>

            <div class="mt-5 space-y-4">
                <div>
                    <label for="current_password" class="block text-sm font-medium text-slate-600">Password Lama</label>
                    <input id="current_password" type="password" name="current_password" required
                        class="mt-1 block w-full rounded-xl border border-slate-300 bg-slate-50 px-3 py-2 text-sm text-slate-900 placeholder-slate-500 transition focus:border-[#06538b] focus:bg-white focus:ring-2 focus:ring-[#06538b]/10">
                    @error('current_password') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
                </div>
                <div>
                    <label for="password" class="block text-sm font-medium text-slate-600">Password Baru</label>
                    <input id="password" type="password" name="password" required minlength="8"
                        class="mt-1 block w-full rounded-xl border border-slate-300 bg-slate-50 px-3 py-2 text-sm text-slate-900 placeholder-slate-500 transition focus:border-[#06538b] focus:bg-white focus:ring-2 focus:ring-[#06538b]/10">
                    @error('password') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
                </div>
                <div>
                    <label for="password_confirmation" class="block text-sm font-medium text-slate-600">Konfirmasi Password Baru</label>
                    <input id="password_confirmation" type="password" name="password_confirmation" required minlength="8"
                        class="mt-1 block w-full rounded-xl border border-slate-300 bg-slate-50 px-3 py-2 text-sm text-slate-900 placeholder-slate-500 transition focus:border-[#06538b] focus:bg-white focus:ring-2 focus:ring-[#06538b]/10">
                </div>
            </div>

            <button type="submit"
                class="mt-6 flex w-full items-center justify-center rounded-lg bg-[#06538b] px-6 py-3 text-sm font-medium text-white shadow-sm transition-all duration-200 hover:bg-[#1a738c] focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-[#06538b]">
                Perbarui Password
            </button>
        </form>

        <div class="flex flex-col gap-4 rounded-2xl border border-slate-200 bg-white p-6 sm:flex-row sm:items-center sm:justify-between lg:col-span-2">
            <div>
                <h2 class="font-semibold text-slate-900">Alamat Pengiriman</h2>
                <p class="mt-1 text-sm text-slate-500">Kelola daftar alamat tujuan Anda dengan pencarian destinasi otomatis (Komerce).</p>
            </div>
            <a href="{{ route('customer.addresses.index') }}"
                class="inline-flex shrink-0 items-center justify-center gap-2 rounded-lg border border-[#06538b]/20 bg-[#06538b]/10 px-5 py-2.5 text-sm font-semibold text-[#1a738c] transition hover:bg-[#06538b]/10 hover:text-[#06538b]">
                Kelola Alamat
                <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" class="h-4 w-4">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M13.5 4.5 21 12m0 0-7.5 7.5M21 12H3" />
                </svg>
            </a>
        </div>
    </div>
</div>
@endsection
