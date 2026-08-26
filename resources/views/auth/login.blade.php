@extends('layouts.app')

@section('title', 'Login')

@section('content')
<div class="mx-auto max-w-md px-4 sm:px-6 py-12">
    <div class="rounded-2xl border border-slate-200 bg-white p-8 shadow-sm">
        <h1 class="text-2xl font-extrabold tracking-tight text-slate-900">Login</h1>
        <p class="mt-1 text-sm text-slate-500">Masuk untuk berbelanja di DGTL21K.</p>

        <form method="POST" action="{{ route('login') }}" class="mt-8 space-y-5">
            @csrf

            <div>
                <label for="email" class="block text-sm font-medium text-slate-600">Email</label>
                <input id="email" type="email" name="email" value="{{ old('email') }}" required autofocus
                    class="mt-1 block w-full rounded-xl border border-slate-300 bg-slate-50 px-3 py-2 text-sm text-slate-900 placeholder-slate-500 shadow-sm transition focus:border-[#06538b] focus:bg-white focus:ring-2 focus:ring-[#06538b]/10">
                @error('email') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
            </div>

            <div>
                <label for="password" class="block text-sm font-medium text-slate-600">Password</label>
                <input id="password" type="password" name="password" required
                    class="mt-1 block w-full rounded-xl border border-slate-300 bg-slate-50 px-3 py-2 text-sm text-slate-900 placeholder-slate-500 shadow-sm transition focus:border-[#06538b] focus:bg-white focus:ring-2 focus:ring-[#06538b]/10">
                @error('password') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
            </div>

            <label class="flex items-center gap-2 text-sm text-slate-600">
                <input type="checkbox" name="remember" value="1"
                    class="rounded border-slate-300 text-[#06538b] focus:ring-[#06538b]">
                Ingat saya
            </label>

            <button type="submit"
                class="w-full rounded-lg bg-[#06538b] px-4 py-2.5 text-sm font-medium text-white shadow-sm transition-all duration-200 hover:bg-[#1a738c] focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-[#06538b]">
                Login
            </button>
        </form>

        <p class="mt-6 text-center text-sm text-slate-500">
            Belum punya akun?
            <a href="{{ route('register') }}" class="font-semibold text-[#06538b] hover:text-[#1a738c]">Daftar</a>
        </p>
    </div>
</div>
@endsection