@extends('admin.layouts.app')

@section('title', 'Pengguna')

@section('content')
<div class="flex items-center justify-between">
    <div>
        <h1 class="text-2xl font-extrabold tracking-tight text-slate-900">Pengguna</h1>
        <p class="mt-1 text-sm text-slate-600">Daftar seluruh customer dan admin terdaftar.</p>
    </div>
</div>

<div class="mt-6 flex flex-wrap items-center gap-3 rounded-2xl border border-slate-200 bg-white p-4 shadow-sm">
    <form method="GET" action="{{ url()->current() }}" class="flex flex-wrap items-center gap-3">
        <input type="text" name="search" value="{{ request('search') }}" placeholder="Cari nama / email..."
            class="w-64 rounded-xl border border-slate-300 bg-slate-50 px-3 py-2 text-sm text-slate-900 placeholder-slate-400 transition focus:border-[#06538b] focus:bg-white focus:ring-2 focus:ring-[#06538b]/10">
        <select name="role"
            class="rounded-xl border border-slate-300 bg-white px-3 py-2 text-sm text-slate-900 transition focus:border-[#06538b] focus:bg-white focus:ring-2 focus:ring-[#06538b]/10">
            <option value="">Semua Role</option>
            @foreach ($roles as $role)
                <option value="{{ $role }}" @selected(request('role') === $role)>{{ ucfirst($role) }}</option>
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
                    <th class="px-6 py-3.5 text-left text-xs font-semibold uppercase tracking-wider text-slate-500">Nama</th>
                    <th class="px-6 py-3.5 text-left text-xs font-semibold uppercase tracking-wider text-slate-500">Email</th>
                    <th class="px-6 py-3.5 text-left text-xs font-semibold uppercase tracking-wider text-slate-500">Role</th>
                    <th class="px-6 py-3.5 text-left text-xs font-semibold uppercase tracking-wider text-slate-500">Pesanan</th>
                    <th class="px-6 py-3.5 text-left text-xs font-semibold uppercase tracking-wider text-slate-500">Terdaftar</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-200">
                @forelse ($users as $user)
                    <tr class="transition hover:bg-slate-50/50">
                        <td class="px-6 py-4">
                            <div class="flex items-center gap-3">
                                <span class="inline-flex h-9 w-9 shrink-0 items-center justify-center rounded-full {{ $user->isAdmin() ? 'bg-[#06538b]' : 'bg-[#06538b]/10' }} text-sm font-bold {{ $user->isAdmin() ? 'text-white' : 'text-[#1a738c]' }} uppercase">
                                    {{ strtoupper(mb_substr($user->name, 0, 1)) }}
                                </span>
                                <p class="text-sm font-medium text-slate-900">{{ $user->name }}</p>
                            </div>
                        </td>
                        <td class="px-6 py-4 text-sm text-slate-600">{{ $user->email }}</td>
                        <td class="px-6 py-4">
                            <span class="inline-flex rounded-full px-2.5 py-0.5 text-xs font-semibold {{ $user->isAdmin() ? 'bg-[#06538b]/10 text-[#06538b]' : 'bg-slate-100 text-slate-600' }}">
                                {{ ucfirst($user->role) }}
                            </span>
                        </td>
                        <td class="px-6 py-4 text-sm text-slate-600">{{ $user->orders_count }} pesanan</td>
                        <td class="px-6 py-4 text-sm text-slate-600">{{ $user->created_at->format('d M Y') }}</td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="5" class="px-6 py-12 text-center text-sm text-slate-500">Tidak ada pengguna yang cocok dengan filter.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <div class="border-t border-slate-200 px-6 py-3">
        {{ $users->links() }}
    </div>
</div>
@endsection
