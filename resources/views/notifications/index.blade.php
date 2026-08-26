@extends('layouts.app')

@section('title', 'Notifikasi')

@section('content')
<div class="mx-auto max-w-3xl px-4 sm:px-6 lg:px-8 py-10">
    <div class="flex items-center justify-between">
        <div>
            <h1 class="text-2xl font-extrabold tracking-tight text-slate-900">Notifikasi</h1>
            <p class="mt-1 text-sm text-slate-500">Semua pembaruan pesanan Anda tersedia di sini.</p>
        </div>
        @if (auth()->user()->unreadNotifications()->count() > 0)
            <form method="POST" action="{{ route('notifications.markAsRead', 'all') }}">
                @csrf
                <button type="submit"
                    class="text-sm font-semibold text-[#06538b] transition hover:text-[#1a738c]">
                    Tandai semua dibaca
                </button>
            </form>
        @endif
    </div>

    <div class="mt-8 space-y-3">
        @forelse ($notifications as $notification)
            <form method="POST" action="{{ route('notifications.markAsRead', $notification->id) }}" class="block">
                @csrf
                <button type="submit"
                    class="flex w-full cursor-pointer items-start gap-4 rounded-2xl border p-4 text-left transition hover:bg-slate-50 {{ is_null($notification->read_at) ? 'border-[#06538b]/20 bg-[#06538b]/10' : 'border-slate-200/80 bg-white' }}">
                    <span
                        class="mt-0.5 inline-flex h-10 w-10 shrink-0 items-center justify-center rounded-xl {{ is_null($notification->read_at) ? 'bg-[#06538b]/10 text-[#06538b]' : 'bg-slate-100 text-slate-500' }}">
                        <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M14.857 17.082a23.848 23.848 0 005.454-1.31A8.967 8.967 0 0118 9.75v-.7V9A6 6 0 006 9v.75a8.967 8.967 0 01-2.312 6.022c1.733.64 3.56 1.085 5.455 1.31m5.714 0a24.255 24.255 0 01-5.714 0m5.714 0a3 3 0 11-5.714 0"/></svg>
                    </span>

                    <span class="min-w-0 flex-1">
                        <span
                            class="block text-sm {{ is_null($notification->read_at) ? 'font-semibold text-slate-900' : 'text-slate-600' }}">
                            {{ $notification->data['message'] ?? 'Notifikasi.' }}
                        </span>
                        <span class="mt-0.5 block text-xs text-slate-400">{{ $notification->created_at->diffForHumans() }}</span>
                    </span>

                    @unless ($notification->read_at)
                        <span class="mt-2 h-2 w-2 shrink-0 rounded-full bg-[#1a738c]"></span>
                    @endunless
                </button>
            </form>
        @empty
            <div class="rounded-2xl border border-dashed border-slate-300 bg-white p-12 text-center">
                <p class="text-sm text-slate-500">Belum ada notifikasi.</p>
            </div>
        @endforelse
    </div>

    <div class="mt-6">
        {{ $notifications->links() }}
    </div>
</div>
@endsection
