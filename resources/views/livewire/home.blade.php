<section class="mx-auto max-w-3xl rounded-xl border border-slate-300 bg-white p-6 shadow-sm sm:p-10" aria-labelledby="judul-beranda">
    <p class="text-sm font-semibold uppercase tracking-wide text-teal-800">Sistem pendaftaran dan antrean</p>
    @guest
        <h1 id="judul-beranda" class="mt-2 text-3xl font-bold text-slate-950">Klinik Pratama</h1>
        <p class="mt-4 text-slate-700">Masuk menggunakan akun yang diberikan oleh administrator klinik.</p>
        <a href="{{ route('login') }}" class="mt-6 inline-flex min-h-11 items-center rounded-md bg-teal-800 px-5 font-semibold text-white hover:bg-teal-900 focus:outline-none focus:ring-2 focus:ring-teal-700 focus:ring-offset-2">Masuk</a>
    @else
        <h1 id="judul-beranda" class="mt-2 text-3xl font-bold text-slate-950">Selamat datang, {{ auth()->user()->name }}</h1>
        <p class="mt-4 text-slate-700">Pilih menu sesuai peran Anda untuk melanjutkan pekerjaan.</p>
    @endguest
</section>
