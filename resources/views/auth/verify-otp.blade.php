@extends('layouts.app')

@section('title', 'Verifikasi OTP')

@section('content')
<div class="mx-auto max-w-md px-4 sm:px-6 py-12">
    <div class="rounded-2xl border border-slate-200/80 bg-white p-8 shadow-sm">
        <h1 class="text-2xl font-bold text-slate-900">Verifikasi Email</h1>
        <p class="mt-1 text-sm text-slate-500">
            Kami mengirim kode 6 digit ke <strong class="text-slate-800">{{ auth()->user()->email }}</strong>. Kode berlaku 5 menit.
        </p>

        @if (session('status'))
            <div class="mt-4 rounded-lg bg-emerald-50 border border-emerald-200 px-4 py-3 text-sm text-emerald-700">
                {{ session('status') }}
            </div>
        @endif

        <form method="POST" action="{{ route('verify-otp.verify') }}" class="mt-8 space-y-6" id="otp-form">
            @csrf

            <div>
                <label class="block text-sm font-medium text-slate-600">Kode OTP</label>
                <div class="mt-2 flex justify-between gap-2" id="otp-boxes">
                    @for ($i = 0; $i < 6; $i++)
                        <input type="text" inputmode="numeric" maxlength="1" data-index="{{ $i }}"
                            class="otp-input h-14 w-full rounded-xl border border-slate-300 bg-slate-50 text-center text-xl font-bold text-slate-900 transition focus:border-indigo-500 focus:bg-white focus:ring-2 focus:ring-indigo-100"
                            autocomplete="one-time-code">
                    @endfor
                </div>
                <input type="hidden" name="otp" id="otp-value">
                @error('otp') <p class="mt-2 text-xs text-red-600">{{ $message }}</p> @enderror
            </div>

            <button type="submit"
                class="w-full rounded-xl bg-blue-600 px-4 py-2.5 text-sm font-semibold text-white shadow-sm transition hover:bg-blue-500 focus:outline-none focus:ring-2 focus:ring-blue-500 focus:ring-offset-2 focus:ring-offset-white">
                Verifikasi
            </button>
        </form>

        <div class="mt-6 border-t border-slate-200 pt-6 text-center">
            <p class="text-sm text-slate-500">Belum menerima kode?</p>
            <div class="mt-3">
                <span id="resend-timer" class="text-sm font-medium text-slate-500"
                    data-resend-in="{{ $resendIn }}"></span>
                <form method="POST" action="{{ route('otp.resend') }}" class="inline">
                    @csrf
                    <button type="submit" id="resend-btn" disabled
                        class="inline-flex items-center rounded-lg bg-slate-100 px-4 py-2 text-sm font-semibold text-slate-500">
                        Kirim Ulang OTP
                    </button>
                </form>
            </div>
        </div>
    </div>
</div>

@push('scripts')
<script>
    const boxes = document.querySelectorAll('.otp-input');
    const hidden = document.getElementById('otp-value');

    boxes.forEach((box, index) => {
        box.addEventListener('input', () => {
            box.value = box.value.replace(/\D/g, '').slice(0, 1);
            if (box.value && index < boxes.length - 1) boxes[index + 1].focus();
            hidden.value = Array.from(boxes).map(b => b.value).join('');
        });
        box.addEventListener('keydown', (e) => {
            if (e.key === 'Backspace' && !box.value && index > 0) boxes[index - 1].focus();
        });
        box.addEventListener('paste', (e) => {
            e.preventDefault();
            const digits = (e.clipboardData.getData('text') || '').replace(/\D/g, '').slice(0, 6).split('');
            digits.forEach((d, i) => { if (boxes[i]) boxes[i].value = d; });
            hidden.value = Array.from(boxes).map(b => b.value).join('');
            if (boxes[digits.length - 1]) boxes[digits.length - 1].focus();
        });
    });

    const btn = document.getElementById('resend-btn');
    const timer = document.getElementById('resend-timer');
    let secondsLeft = parseInt(timer.dataset.resendIn || '0', 10);
    const tick = () => {
        if (secondsLeft > 0) {
            timer.textContent = `Kirim ulang dalam ${secondsLeft}s`;
            btn.disabled = true;
            btn.classList.add('text-slate-500');
            btn.classList.remove('text-blue-600');
            secondsLeft--;
        } else {
            timer.textContent = '';
            btn.disabled = false;
            btn.classList.remove('text-slate-500');
            btn.classList.add('text-blue-600');
        }
    };
    tick();
    setInterval(tick, 1000);
</script>
@endpush
@endsection