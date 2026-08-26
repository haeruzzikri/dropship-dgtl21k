@extends('layouts.app')

@section('title', 'Daftar')

@section('content')
<div class="mx-auto max-w-md px-4 sm:px-6 py-12">
    <div class="rounded-2xl border border-slate-200 bg-white p-8 shadow-sm">
        <h1 class="text-2xl font-extrabold tracking-tight text-slate-900">Buat Akun Baru</h1>
        <p class="mt-1 text-sm text-slate-500">Daftar untuk mulai berbelanja.</p>

        <form method="POST" action="{{ route('register') }}" class="mt-8 space-y-5">
            @csrf

            <div>
                <label for="name" class="block text-sm font-medium text-slate-600">Nama Lengkap</label>
                <input id="name" type="text" name="name" value="{{ old('name') }}" required autofocus
                    class="mt-1 block w-full rounded-xl border border-slate-300 bg-slate-50 px-3 py-2 text-sm text-slate-900 placeholder-slate-500 shadow-sm transition focus:border-[#06538b] focus:bg-white focus:ring-2 focus:ring-[#06538b]/10">
                @error('name') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
            </div>

            <div>
                <label for="email" class="block text-sm font-medium text-slate-600">Email</label>
                <input id="email" type="email" name="email" value="{{ old('email') }}" required
                    class="mt-1 block w-full rounded-xl border border-slate-300 bg-slate-50 px-3 py-2 text-sm text-slate-900 placeholder-slate-500 shadow-sm transition focus:border-[#06538b] focus:bg-white focus:ring-2 focus:ring-[#06538b]/10">
                @error('email') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
            </div>

            <div>
                <label for="password" class="block text-sm font-medium text-slate-600">Password</label>
                <input id="password" type="password" name="password" required minlength="8"
                    class="mt-1 block w-full rounded-xl border border-slate-300 bg-slate-50 px-3 py-2 text-sm text-slate-900 placeholder-slate-500 shadow-sm transition focus:border-[#06538b] focus:bg-white focus:ring-2 focus:ring-[#06538b]/10">
                @error('password') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
            </div>

            <div>
                <label for="password_confirmation" class="block text-sm font-medium text-slate-600">Konfirmasi Password</label>
                <input id="password_confirmation" type="password" name="password_confirmation" required
                    class="mt-1 block w-full rounded-xl border border-slate-300 bg-slate-50 px-3 py-2 text-sm text-slate-900 placeholder-slate-500 shadow-sm transition focus:border-[#06538b] focus:bg-white focus:ring-2 focus:ring-[#06538b]/10">
            </div>

            <div class="block mt-4 mb-4">
                <label for="terms" class="inline-flex items-center">
                    <input id="terms" type="checkbox" class="rounded border-gray-300 text-[#06538b] shadow-sm focus:ring-[#06538b]" name="terms" required>
                    <span class="ms-2 text-sm text-gray-600">
                        Saya setuju dengan <a href="{{ route('terms') }}" target="_blank" class="underline text-[#06538b] hover:text-[#1a738c]">Syarat, Ketentuan, &amp; Kebijakan Privasi</a> yang berlaku.
                    </span>
                </label>
                @error('terms')
                    <p class="mt-2 text-sm text-red-600">{{ $message }}</p>
                @enderror
            </div>

            <button type="submit"
                class="w-full rounded-lg bg-[#06538b] px-4 py-2.5 text-sm font-medium text-white shadow-sm transition-all duration-200 hover:bg-[#1a738c] focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-[#06538b]">
                Daftar
            </button>
        </form>

        <p class="mt-6 text-center text-sm text-slate-500">
            Sudah punya akun?
            <a href="{{ route('login') }}" class="font-semibold text-[#06538b] hover:text-[#1a738c]">Login</a>
        </p>
    </div>
</div>
@endsection