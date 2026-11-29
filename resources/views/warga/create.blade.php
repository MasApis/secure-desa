<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Tambah Warga — Secure Desa</title>

    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>

<body class="min-h-screen bg-[#F8F9FA] text-[#1E293B]">

    <div class="min-h-screen">

        {{-- Header --}}
        <header class="border-b border-slate-200 bg-white">
            <div class="mx-auto flex max-w-5xl items-center justify-between px-6 py-4">

                <div>
                    <p class="text-sm font-semibold text-[#1E5631]">
                        Secure Desa
                    </p>

                    <h1 class="mt-1 text-xl font-bold">
                        Tambah Data Warga
                    </h1>
                </div>

                <a
                    href="{{ route('warga.index') }}"
                    class="rounded-lg border border-slate-300 px-4 py-2 text-sm font-semibold text-slate-700 transition hover:bg-slate-50"
                >
                    Kembali
                </a>

            </div>
        </header>


        {{-- Main --}}
        <main class="mx-auto max-w-5xl px-6 py-8">

            {{-- Validation Error --}}
            @if($errors->any())
                <div class="mb-6 rounded-lg border border-red-200 bg-red-50 p-4">

                    <p class="font-semibold text-red-700">
                        Data belum dapat disimpan.
                    </p>

                    <ul class="mt-2 list-disc space-y-1 pl-5 text-sm text-red-600">
                        @foreach($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>

                </div>
            @endif


            <div class="rounded-xl border border-slate-200 bg-white p-6 shadow-sm sm:p-8">

                <div class="mb-8">

                    <h2 class="text-2xl font-bold text-slate-800">
                        Form Data Warga
                    </h2>

                    <p class="mt-2 text-sm text-slate-500">
                        Masukkan data warga dengan benar. Field yang bertanda
                        <span class="font-semibold text-red-500">*</span>
                        wajib diisi.
                    </p>

                </div>


                <form
                    method="POST"
                    action="{{ route('warga.store') }}"
                    class="space-y-8"
                >

                    @csrf


                    {{-- Identitas --}}
                    <section>

                        <div class="mb-5 border-b border-slate-200 pb-3">
                            <h3 class="font-semibold text-slate-800">
                                Identitas Warga
                            </h3>

                            <p class="mt-1 text-xs text-slate-500">
                                Informasi identitas utama penduduk.
                            </p>
                        </div>


                        <div class="grid gap-5 md:grid-cols-2">

                            {{-- NIK --}}
                            <div>
                                <label
                                    for="nik"
                                    class="mb-2 block text-sm font-medium text-slate-700"
                                >
                                    NIK <span class="text-red-500">*</span>
                                </label>

                                <input
                                    type="text"
                                    name="nik"
                                    id="nik"
                                    value="{{ old('nik') }}"
                                    maxlength="16"
                                    inputmode="numeric"
                                    autocomplete="off"
                                    required
                                    placeholder="16 digit NIK"
                                    class="w-full rounded-lg border border-slate-300 px-4 py-3 text-sm outline-none transition focus:border-[#1E5631] focus:ring-2 focus:ring-[#D8F3DC]"
                                >

                                <p class="mt-1 text-xs text-slate-500">
                                    NIK harus terdiri dari 16 digit.
                                </p>
                            </div>


                            {{-- Nama --}}
                            <div>
                                <label
                                    for="nama"
                                    class="mb-2 block text-sm font-medium text-slate-700"
                                >
                                    Nama Lengkap <span class="text-red-500">*</span>
                                </label>

                                <input
                                    type="text"
                                    name="nama"
                                    id="nama"
                                    value="{{ old('nama') }}"
                                    maxlength="150"
                                    required
                                    placeholder="Nama lengkap warga"
                                    class="w-full rounded-lg border border-slate-300 px-4 py-3 text-sm outline-none transition focus:border-[#1E5631] focus:ring-2 focus:ring-[#D8F3DC]"
                                >
                            </div>


                            {{-- Tempat Lahir --}}
                            <div>
                                <label
                                    for="tempat_lahir"
                                    class="mb-2 block text-sm font-medium text-slate-700"
                                >
                                    Tempat Lahir
                                </label>

                                <input
                                    type="text"
                                    name="tempat_lahir"
                                    id="tempat_lahir"
                                    value="{{ old('tempat_lahir') }}"
                                    maxlength="100"
                                    placeholder="Contoh: Tanjungpinang"
                                    class="w-full rounded-lg border border-slate-300 px-4 py-3 text-sm outline-none transition focus:border-[#1E5631] focus:ring-2 focus:ring-[#D8F3DC]"
                                >
                            </div>


                            {{-- Tanggal Lahir --}}
                            <div>
                                <label
                                    for="tanggal_lahir"
                                    class="mb-2 block text-sm font-medium text-slate-700"
                                >
                                    Tanggal Lahir
                                </label>

                                <input
                                    type="date"
                                    name="tanggal_lahir"
                                    id="tanggal_lahir"
                                    value="{{ old('tanggal_lahir') }}"
                                    class="w-full rounded-lg border border-slate-300 px-4 py-3 text-sm outline-none transition focus:border-[#1E5631] focus:ring-2 focus:ring-[#D8F3DC]"
                                >
                            </div>


                            {{-- Jenis Kelamin --}}
                            <div>
                                <label
                                    for="jenis_kelamin"
                                    class="mb-2 block text-sm font-medium text-slate-700"
                                >
                                    Jenis Kelamin <span class="text-red-500">*</span>
                                </label>

                                <select
                                    name="jenis_kelamin"
                                    id="jenis_kelamin"
                                    required
                                    class="w-full rounded-lg border border-slate-300 bg-white px-4 py-3 text-sm outline-none transition focus:border-[#1E5631] focus:ring-2 focus:ring-[#D8F3DC]"
                                >
                                    <option value="">Pilih jenis kelamin</option>
                                    <option value="L" @selected(old('jenis_kelamin') === 'L')>
                                        Laki-laki
                                    </option>
                                    <option value="P" @selected(old('jenis_kelamin') === 'P')>
                                        Perempuan
                                    </option>
                                </select>
                            </div>

                        </div>

                    </section>


                    {{-- Alamat --}}
                    <section>

                        <div class="mb-5 border-b border-slate-200 pb-3">
                            <h3 class="font-semibold text-slate-800">
                                Alamat
                            </h3>

                            <p class="mt-1 text-xs text-slate-500">
                                Informasi tempat tinggal warga.
                            </p>
                        </div>


                        <div class="grid gap-5 md:grid-cols-2">

                            {{-- Alamat --}}
                            <div class="md:col-span-2">

                                <label
                                    for="alamat"
                                    class="mb-2 block text-sm font-medium text-slate-700"
                                >
                                    Alamat Lengkap <span class="text-red-500">*</span>
                                </label>

                                <textarea
                                    name="alamat"
                                    id="alamat"
                                    rows="3"
                                    required
                                    placeholder="Masukkan alamat lengkap"
                                    class="w-full rounded-lg border border-slate-300 px-4 py-3 text-sm outline-none transition focus:border-[#1E5631] focus:ring-2 focus:ring-[#D8F3DC]"
                                >{{ old('alamat') }}</textarea>

                            </div>


                            {{-- RT --}}
                            <div>
                                <label
                                    for="rt"
                                    class="mb-2 block text-sm font-medium text-slate-700"
                                >
                                    RT
                                </label>

                                <input
                                    type="text"
                                    name="rt"
                                    id="rt"
                                    value="{{ old('rt') }}"
                                    maxlength="5"
                                    placeholder="Contoh: 001"
                                    class="w-full rounded-lg border border-slate-300 px-4 py-3 text-sm outline-none transition focus:border-[#1E5631] focus:ring-2 focus:ring-[#D8F3DC]"
                                >
                            </div>


                            {{-- RW --}}
                            <div>
                                <label
                                    for="rw"
                                    class="mb-2 block text-sm font-medium text-slate-700"
                                >
                                    RW
                                </label>

                                <input
                                    type="text"
                                    name="rw"
                                    id="rw"
                                    value="{{ old('rw') }}"
                                    maxlength="5"
                                    placeholder="Contoh: 002"
                                    class="w-full rounded-lg border border-slate-300 px-4 py-3 text-sm outline-none transition focus:border-[#1E5631] focus:ring-2 focus:ring-[#D8F3DC]"
                                >
                            </div>


                            {{-- Kelurahan --}}
                            <div>
                                <label
                                    for="kelurahan"
                                    class="mb-2 block text-sm font-medium text-slate-700"
                                >
                                    Kelurahan
                                </label>

                                <input
                                    type="text"
                                    name="kelurahan"
                                    id="kelurahan"
                                    value="{{ old('kelurahan') }}"
                                    maxlength="100"
                                    placeholder="Nama kelurahan"
                                    class="w-full rounded-lg border border-slate-300 px-4 py-3 text-sm outline-none transition focus:border-[#1E5631] focus:ring-2 focus:ring-[#D8F3DC]"
                                >
                            </div>


                            {{-- Kecamatan --}}
                            <div>
                                <label
                                    for="kecamatan"
                                    class="mb-2 block text-sm font-medium text-slate-700"
                                >
                                    Kecamatan
                                </label>

                                <input
                                    type="text"
                                    name="kecamatan"
                                    id="kecamatan"
                                    value="{{ old('kecamatan') }}"
                                    maxlength="100"
                                    placeholder="Nama kecamatan"
                                    class="w-full rounded-lg border border-slate-300 px-4 py-3 text-sm outline-none transition focus:border-[#1E5631] focus:ring-2 focus:ring-[#D8F3DC]"
                                >
                            </div>

                        </div>

                    </section>


                    {{-- Informasi Tambahan --}}
                    <section>

                        <div class="mb-5 border-b border-slate-200 pb-3">
                            <h3 class="font-semibold text-slate-800">
                                Informasi Tambahan
                            </h3>

                            <p class="mt-1 text-xs text-slate-500">
                                Informasi tambahan mengenai warga.
                            </p>
                        </div>


                        <div class="grid gap-5 md:grid-cols-2">

                            {{-- Agama --}}
                            <div>
                                <label
                                    for="agama"
                                    class="mb-2 block text-sm font-medium text-slate-700"
                                >
                                    Agama
                                </label>

                                <input
                                    type="text"
                                    name="agama"
                                    id="agama"
                                    value="{{ old('agama') }}"
                                    maxlength="50"
                                    placeholder="Agama"
                                    class="w-full rounded-lg border border-slate-300 px-4 py-3 text-sm outline-none transition focus:border-[#1E5631] focus:ring-2 focus:ring-[#D8F3DC]"
                                >
                            </div>


                            {{-- Status Perkawinan --}}
                            <div>
                                <label
                                    for="status_perkawinan"
                                    class="mb-2 block text-sm font-medium text-slate-700"
                                >
                                    Status Perkawinan
                                </label>

                                <select
                                    name="status_perkawinan"
                                    id="status_perkawinan"
                                    class="w-full rounded-lg border border-slate-300 bg-white px-4 py-3 text-sm outline-none transition focus:border-[#1E5631] focus:ring-2 focus:ring-[#D8F3DC]"
                                >
                                    <option value="">Pilih status</option>
                                    <option value="Belum Kawin" @selected(old('status_perkawinan') === 'Belum Kawin')>
                                        Belum Kawin
                                    </option>
                                    <option value="Kawin" @selected(old('status_perkawinan') === 'Kawin')>
                                        Kawin
                                    </option>
                                    <option value="Cerai Hidup" @selected(old('status_perkawinan') === 'Cerai Hidup')>
                                        Cerai Hidup
                                    </option>
                                    <option value="Cerai Mati" @selected(old('status_perkawinan') === 'Cerai Mati')>
                                        Cerai Mati
                                    </option>
                                </select>
                            </div>


                            {{-- Pekerjaan --}}
                            <div>
                                <label
                                    for="pekerjaan"
                                    class="mb-2 block text-sm font-medium text-slate-700"
                                >
                                    Pekerjaan
                                </label>

                                <input
                                    type="text"
                                    name="pekerjaan"
                                    id="pekerjaan"
                                    value="{{ old('pekerjaan') }}"
                                    maxlength="100"
                                    placeholder="Pekerjaan warga"
                                    class="w-full rounded-lg border border-slate-300 px-4 py-3 text-sm outline-none transition focus:border-[#1E5631] focus:ring-2 focus:ring-[#D8F3DC]"
                                >
                            </div>


                            {{-- No HP --}}
                            <div>
                                <label
                                    for="no_hp"
                                    class="mb-2 block text-sm font-medium text-slate-700"
                                >
                                    Nomor HP
                                </label>

                                <input
                                    type="text"
                                    name="no_hp"
                                    id="no_hp"
                                    value="{{ old('no_hp') }}"
                                    maxlength="20"
                                    inputmode="tel"
                                    placeholder="Contoh: 081234567890"
                                    class="w-full rounded-lg border border-slate-300 px-4 py-3 text-sm outline-none transition focus:border-[#1E5631] focus:ring-2 focus:ring-[#D8F3DC]"
                                >
                            </div>

                        </div>

                    </section>


                    {{-- Action --}}
                    <div class="flex flex-col-reverse gap-3 border-t border-slate-200 pt-6 sm:flex-row sm:justify-end">

                        <a
                            href="{{ route('warga.index') }}"
                            class="rounded-lg border border-slate-300 px-5 py-3 text-center text-sm font-semibold text-slate-700 transition hover:bg-slate-50"
                        >
                            Batal
                        </a>

                        <button
                            type="submit"
                            class="rounded-lg bg-[#1E5631] px-6 py-3 text-sm font-semibold text-white transition hover:opacity-90"
                        >
                            Simpan Data Warga
                        </button>

                    </div>

                </form>

            </div>

        </main>

    </div>

</body>
</html>