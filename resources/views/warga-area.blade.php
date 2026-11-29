
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard Warga — Secure Desa</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>

<body class="min-h-screen bg-slate-50 text-slate-800">
    <header class="border-b border-slate-200 bg-white">
        <div class="mx-auto flex max-w-6xl items-center justify-between px-6 py-5">
            <div>
                <p class="text-sm font-semibold text-green-800">Secure Desa</p>
                <h1 class="text-xl font-bold">Portal Warga</h1>
            </div>

            <form method="POST" action="{{ route('logout') }}">
                @csrf
                <button type="submit"
                    class="rounded-lg bg-slate-800 px-4 py-2 font-semibold text-white hover:bg-slate-700">
                    Keluar
                </button>
            </form>
        </div>
    </header>

    <main class="mx-auto max-w-6xl px-6 py-10">
        <section class="rounded-2xl bg-white p-8 shadow-sm ring-1 ring-slate-200">
            <p class="text-sm font-medium text-green-800">Dashboard Warga</p>

            <h2 class="mt-2 text-3xl font-bold">
                Selamat datang, {{ auth()->user()->name }}!
            </h2>

            <p class="mt-3 max-w-2xl leading-7 text-slate-600">
                Selamat datang di Portal Warga Secure Desa.
                Halaman ini menjadi pusat informasi bagi akun warga
                yang telah berhasil masuk ke sistem.
            </p>

            <div class="mt-6 rounded-xl border border-green-200 bg-green-50 p-4">
                <p class="font-semibold text-green-900">Status akun</p>
                <p class="mt-1 text-sm text-green-800">
                    Anda masuk sebagai pengguna Warga.
                </p>
            </div>
        </section>

        <section class="mt-8">
            <h2 class="text-xl font-bold">Layanan Warga</h2>
            <p class="mt-2 text-sm leading-6 text-slate-600">
                Pilih layanan yang tersedia. Fitur profil dan dokumen pribadi
                akan diaktifkan setelah hubungan akun dengan data warga
                dipastikan.
            </p>

            <div class="mt-5 grid gap-5 sm:grid-cols-2 lg:grid-cols-3">
                <article class="rounded-xl border border-slate-200 bg-white p-6">
                    <div class="text-2xl">👤</div>
                    <h3 class="mt-3 font-bold">Profil Saya</h3>
                    <p class="mt-2 text-sm leading-6 text-slate-600">
                        Fitur melihat data pribadi akan tersedia setelah
                        data akun terhubung dengan data warga.
                    </p>
                    <span class="mt-4 inline-block rounded-full bg-amber-100 px-3 py-1 text-xs font-semibold text-amber-800">
                        Belum diaktifkan
                    </span>
                </article>

                <article class="rounded-xl border border-slate-200 bg-white p-6">
                    <div class="text-2xl">📄</div>
                    <h3 class="mt-3 font-bold">Dokumen Saya</h3>
                    <p class="mt-2 text-sm leading-6 text-slate-600">
                        Informasi dokumen akan ditampilkan setelah
                        kepemilikan dan hak aksesnya dikonfigurasi.
                    </p>
                    <span class="mt-4 inline-block rounded-full bg-amber-100 px-3 py-1 text-xs font-semibold text-amber-800">
                        Belum diaktifkan
                    </span>
                </article>

                <article class="rounded-xl border border-slate-200 bg-white p-6">
                    <div class="text-2xl">🛡️</div>
                    <h3 class="mt-3 font-bold">Keamanan Akun</h3>
                    <p class="mt-2 text-sm leading-6 text-slate-600">
                        Gunakan akun sendiri, jangan membagikan kata sandi,
                        dan selalu keluar setelah selesai.
                    </p>
                    <span class="mt-4 inline-block rounded-full bg-green-100 px-3 py-1 text-xs font-semibold text-green-800">
                        Informasi tersedia
                    </span>
                </article>
            </div>
        </section>
    </main>
</body>
</html>
