@extends('layouts.app')

@section('title', 'Syarat, Ketentuan, & Kebijakan Privasi')

@section('content')
<div class="mx-auto max-w-3xl px-4 sm:px-6 py-12">
    <div class="rounded-2xl border border-slate-200 bg-white shadow-sm">
        <div class="border-b border-slate-100 px-6 py-8 sm:px-10">
            <h1 class="text-3xl font-extrabold tracking-tight text-slate-900">Syarat, Ketentuan, &amp; Kebijakan Privasi</h1>
            <p class="mt-2 text-sm text-slate-500">DGTL21K &mdash; Terakhir diperbarui: {{ now()->translatedFormat('d F Y') }}</p>
        </div>

        <div class="space-y-10 px-6 py-8 sm:px-10">
            <section>
                <h2 class="text-xl font-extrabold tracking-tight text-slate-900">1. Pendahuluan</h2>
                <p class="mt-3 text-sm leading-relaxed text-slate-600">
                    Selamat datang di <span class="font-semibold text-slate-800">DGTL21K</span>. Dokumen ini merupakan perjanjian
                    yang mengatur penggunaan situs serta seluruh layanan yang kami sediakan, termasuk penjualan produk digital
                    dan produk fisik. Dengan mengakses, mendaftar, dan/atau melakukan transaksi di DGTL21K, Anda dianggap telah
                    membaca, memahami, dan menyetujui untuk terikat pada seluruh Syarat, Ketentuan, dan Kebijakan Privasi yang
                    berlaku. Apabila Anda tidak menyetujui ketentuan ini, kami sarankan untuk tidak menggunakan layanan kami.
                </p>
            </section>

            <section>
                <h2 class="text-xl font-extrabold tracking-tight text-slate-900">2. Pembelian Produk Digital</h2>
                <p class="mt-3 text-sm leading-relaxed text-slate-600">
                    Seluruh produk digital yang dijual di DGTL21K &mdash; baik yang dikirim secara instan maupun kredensial
                    manual seperti akun Netflix atau Canva &mdash; bersifat final dan tidak dapat dibatalkan setelah pesanan
                    diproses.
                </p>
                <ul class="mt-3 space-y-2 text-sm leading-relaxed text-slate-600">
                    <li class="flex gap-2">
                        <span class="mt-1.5 h-1.5 w-1.5 shrink-0 rounded-full bg-[#1a738c]"></span>
                        <span><strong class="text-slate-800">Tidak ada refund (pengembalian dana)</strong> setelah produk atau kredensial dikirimkan kepada pembeli.</span>
                    </li>
                    <li class="flex gap-2">
                        <span class="mt-1.5 h-1.5 w-1.5 shrink-0 rounded-full bg-[#1a738c]"></span>
                        <span>Pengembalian dana hanya dapat dilakukan apabila terbukti ada kesalahan dari pihak kami, atau akun/produk digital ternyata tidak berfungsi di luar masa garansi yang telah ditentukan.</span>
                    </li>
                    <li class="flex gap-2">
                        <span class="mt-1.5 h-1.5 w-1.5 shrink-0 rounded-full bg-[#1a738c]"></span>
                        <span>Masa garansi setiap produk dicantumkan pada halaman detail produk masing-masing. Klaim garansi diajukan melalui kontak resmi kami beserta bukti pesanan.</span>
                    </li>
                </ul>
            </section>

            <section>
                <h2 class="text-xl font-extrabold tracking-tight text-slate-900">3. Pembelian Produk Fisik</h2>
                <p class="mt-3 text-sm leading-relaxed text-slate-600">
                    Untuk produk fisik, segala bentuk klaim kerusakan akibat proses pengiriman hanya dapat kami proses apabila
                    pembeli melampirkan <strong class="text-slate-800">bukti video unboxing tanpa jeda (tanpa cut)</strong> sejak
                    paket mulai dibuka hingga isi paket terlihat seluruhnya.
                </p>
                <ul class="mt-3 space-y-2 text-sm leading-relaxed text-slate-600">
                    <li class="flex gap-2">
                        <span class="mt-1.5 h-1.5 w-1.5 shrink-0 rounded-full bg-[#1a738c]"></span>
                        <span>Video unboxing harus menunjukkan kondisi kemasan luar yang utuh/sebelum dibuka serta label pengiriman yang terlihat jelas.</span>
                    </li>
                    <li class="flex gap-2">
                        <span class="mt-1.5 h-1.5 w-1.5 shrink-0 rounded-full bg-[#1a738c]"></span>
                        <span>Klaim tanpa bukti video unboxing yang sah tidak dapat kami akomodasi, karena proses pengiriman sepenuhnya berada di luar kendali kami.</span>
                    </li>
                    <li class="flex gap-2">
                        <span class="mt-1.5 h-1.5 w-1.5 shrink-0 rounded-full bg-[#1a738c]"></span>
                        <span>Apabila klaim disetujui, kami akan mengirimkan unit pengganti atau memberikan kompensasi sesuai kesepakatan.</span>
                    </li>
                </ul>
            </section>

            <section>
                <h2 class="text-xl font-extrabold tracking-tight text-slate-900">4. Kebijakan Privasi</h2>
                <p class="mt-3 text-sm leading-relaxed text-slate-600">
                    Kami menghargai privasi setiap pengguna. Dalam rangka pemrosesan pesanan, DGTL21K mengumpulkan data
                    berupa <strong class="text-slate-800">nama, alamat email, dan alamat pengiriman</strong>.
                </p>
                <ul class="mt-3 space-y-2 text-sm leading-relaxed text-slate-600">
                    <li class="flex gap-2">
                        <span class="mt-1.5 h-1.5 w-1.5 shrink-0 rounded-full bg-[#1a738c]"></span>
                        <span>Data tersebut digunakan semata-mata untuk keperluan pemrosesan pesanan, verifikasi akun, serta komunikasi terkait transaksi Anda.</span>
                    </li>
                    <li class="flex gap-2">
                        <span class="mt-1.5 h-1.5 w-1.5 shrink-0 rounded-full bg-[#1a738c]"></span>
                        <span>Kami <strong class="text-slate-800">tidak akan menjual, menyewakan, ataupun membagikan</strong> data pribadi Anda kepada pihak ketiga untuk kepentingan apa pun.</span>
                    </li>
                    <li class="flex gap-2">
                        <span class="mt-1.5 h-1.5 w-1.5 shrink-0 rounded-full bg-[#1a738c]"></span>
                        <span>Data hanya diungkapkan apabila diwajibkan oleh hukum yang berlaku di Republik Indonesia.</span>
                    </li>
                </ul>
            </section>

            <section>
                <h2 class="text-xl font-extrabold tracking-tight text-slate-900">5. Perubahan Ketentuan</h2>
                <p class="mt-3 text-sm leading-relaxed text-slate-600">
                    DGTL21K berhak memperbarui dokumen ini sewaktu-waktu mengikuti perkembangan layanan dan regulasi yang
                    berlaku. Perubahan akan dipublikasikan pada halaman ini dan berlaku sejak dipublikasikan. Kami sarankan
                    Anda meninjau halaman ini secara berkala.
                </p>
            </section>

            <div class="border-t border-slate-100 pt-6">
                <a href="{{ url()->previous() ?: route('home') }}"
                    class="inline-flex items-center gap-2 rounded-xl border border-slate-300 bg-white px-5 py-2.5 text-sm font-semibold text-slate-700 shadow-sm transition hover:bg-slate-50 hover:text-slate-900">
                    <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M10.5 19.5L3 12m0 0l7.5-7.5M3 12h18"/></svg>
                    Kembali
                </a>
            </div>
        </div>
    </div>
</div>
@endsection
