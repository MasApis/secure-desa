<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">

    <meta
        name="viewport"
        content="width=device-width, initial-scale=1.0"
    >

    <title>
        Detail Warga - Secure Desa
    </title>

    @vite([
        'resources/css/app.css',
        'resources/js/app.js'
    ])
</head>

<body class="min-h-screen bg-slate-100 text-slate-800">

    {{-- =========================================================
         HEADER
    ========================================================== --}}
    <header class="border-b border-slate-200 bg-white">
        <div class="mx-auto max-w-6xl px-4 py-5 sm:px-6 lg:px-8">

            <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">

                <div>
                    <p class="text-sm font-medium text-blue-600">
                        Secure Desa
                    </p>

                    <h1 class="mt-1 text-2xl font-bold text-slate-900">
                        Detail Data Warga
                    </h1>

                    <p class="mt-1 text-sm text-slate-500">
                        Informasi lengkap dan dokumen warga
                    </p>
                </div>

                <div class="flex items-center gap-3">

                    <a
                        href="{{ route('warga.index') }}"
                        class="inline-flex items-center rounded-lg border border-slate-300 bg-white px-4 py-2.5 text-sm font-semibold text-slate-700 transition hover:bg-slate-50"
                    >
                        ← Kembali
                    </a>

                    <a
                        href="{{ route('warga.edit', $warga) }}"
                        class="inline-flex items-center rounded-lg bg-blue-600 px-4 py-2.5 text-sm font-semibold text-white transition hover:bg-blue-700"
                    >
                        Edit Data
                    </a>

                </div>

            </div>

        </div>
    </header>


    {{-- =========================================================
         CONTENT
    ========================================================== --}}
    <main class="mx-auto max-w-6xl px-4 py-8 sm:px-6 lg:px-8">

        {{-- SUCCESS MESSAGE --}}
        @if(session('success'))
            <div class="mb-6 rounded-xl border border-emerald-200 bg-emerald-50 px-5 py-4 text-sm text-emerald-800">
                <div class="flex items-start gap-3">

                    <span class="font-bold">
                        ✓
                    </span>

                    <p>
                        {{ session('success') }}
                    </p>

                </div>
            </div>
        @endif


        {{-- ERROR MESSAGE --}}
        @if($errors->any())
            <div class="mb-6 rounded-xl border border-red-200 bg-red-50 px-5 py-4 text-sm text-red-800">

                <p class="font-semibold">
                    Terjadi kesalahan:
                </p>

                <ul class="mt-2 list-disc space-y-1 pl-5">

                    @foreach($errors->all() as $error)
                        <li>
                            {{ $error }}
                        </li>
                    @endforeach

                </ul>

            </div>
        @endif


        {{-- =====================================================
             DATA IDENTITAS
        ====================================================== --}}
        <section class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">

            <div class="border-b border-slate-200 px-6 py-5 sm:px-8">

                <div class="flex flex-col gap-2 sm:flex-row sm:items-center sm:justify-between">

                    <div>
                        <h2 class="text-lg font-bold text-slate-900">
                            Identitas Warga
                        </h2>

                        <p class="text-sm text-slate-500">
                            Informasi identitas dasar warga.
                        </p>
                    </div>

                    <span class="inline-flex w-fit rounded-full bg-blue-50 px-3 py-1 text-xs font-semibold text-blue-700">
                        NIK: {{ $warga->nik }}
                    </span>

                </div>

            </div>


            <div class="grid gap-6 px-6 py-6 sm:grid-cols-2 sm:px-8 lg:grid-cols-3">

                <div>
                    <p class="text-xs font-medium uppercase tracking-wide text-slate-400">
                        NIK
                    </p>

                    <p class="mt-1 font-semibold text-slate-900">
                        {{ $warga->nik }}
                    </p>
                </div>


                <div>
                    <p class="text-xs font-medium uppercase tracking-wide text-slate-400">
                        Nama Lengkap
                    </p>

                    <p class="mt-1 font-semibold text-slate-900">
                        {{ $warga->nama }}
                    </p>
                </div>


                <div>
                    <p class="text-xs font-medium uppercase tracking-wide text-slate-400">
                        Jenis Kelamin
                    </p>

                    <p class="mt-1 font-semibold text-slate-900">
                        {{ $warga->jenis_kelamin === 'L' ? 'Laki-laki' : 'Perempuan' }}
                    </p>
                </div>


                <div>
                    <p class="text-xs font-medium uppercase tracking-wide text-slate-400">
                        Tempat Lahir
                    </p>

                    <p class="mt-1 font-semibold text-slate-900">
                        {{ $warga->tempat_lahir ?: '-' }}
                    </p>
                </div>


                <div>
                    <p class="text-xs font-medium uppercase tracking-wide text-slate-400">
                        Tanggal Lahir
                    </p>

                    <p class="mt-1 font-semibold text-slate-900">
                        {{ $warga->tanggal_lahir ? \Carbon\Carbon::parse($warga->tanggal_lahir)->format('d F Y') : '-' }}
                    </p>
                </div>


                <div>
                    <p class="text-xs font-medium uppercase tracking-wide text-slate-400">
                        Agama
                    </p>

                    <p class="mt-1 font-semibold text-slate-900">
                        {{ $warga->agama ?: '-' }}
                    </p>
                </div>

            </div>

        </section>


        {{-- =====================================================
             ALAMAT
        ====================================================== --}}
        <section class="mt-6 overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">

            <div class="border-b border-slate-200 px-6 py-5 sm:px-8">

                <h2 class="text-lg font-bold text-slate-900">
                    Informasi Alamat
                </h2>

                <p class="text-sm text-slate-500">
                    Informasi domisili warga.
                </p>

            </div>


            <div class="grid gap-6 px-6 py-6 sm:grid-cols-2 lg:grid-cols-3">

                <div class="sm:col-span-2 lg:col-span-3">

                    <p class="text-xs font-medium uppercase tracking-wide text-slate-400">
                        Alamat
                    </p>

                    <p class="mt-1 font-semibold text-slate-900">
                        {{ $warga->alamat }}
                    </p>

                </div>


                <div>
                    <p class="text-xs font-medium uppercase tracking-wide text-slate-400">
                        RT
                    </p>

                    <p class="mt-1 font-semibold text-slate-900">
                        {{ $warga->rt ?: '-' }}
                    </p>
                </div>


                <div>
                    <p class="text-xs font-medium uppercase tracking-wide text-slate-400">
                        RW
                    </p>

                    <p class="mt-1 font-semibold text-slate-900">
                        {{ $warga->rw ?: '-' }}
                    </p>
                </div>


                <div>
                    <p class="text-xs font-medium uppercase tracking-wide text-slate-400">
                        Kelurahan
                    </p>

                    <p class="mt-1 font-semibold text-slate-900">
                        {{ $warga->kelurahan ?: '-' }}
                    </p>
                </div>


                <div>
                    <p class="text-xs font-medium uppercase tracking-wide text-slate-400">
                        Kecamatan
                    </p>

                    <p class="mt-1 font-semibold text-slate-900">
                        {{ $warga->kecamatan ?: '-' }}
                    </p>
                </div>

            </div>

        </section>


        {{-- =====================================================
             INFORMASI TAMBAHAN
        ====================================================== --}}
        <section class="mt-6 overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">

            <div class="border-b border-slate-200 px-6 py-5 sm:px-8">

                <h2 class="text-lg font-bold text-slate-900">
                    Informasi Tambahan
                </h2>

                <p class="text-sm text-slate-500">
                    Informasi tambahan mengenai warga.
                </p>

            </div>


            <div class="grid gap-6 px-6 py-6 sm:grid-cols-2 lg:grid-cols-3">

                <div>
                    <p class="text-xs font-medium uppercase tracking-wide text-slate-400">
                        Status Perkawinan
                    </p>

                    <p class="mt-1 font-semibold text-slate-900">
                        {{ $warga->status_perkawinan ?: '-' }}
                    </p>
                </div>


                <div>
                    <p class="text-xs font-medium uppercase tracking-wide text-slate-400">
                        Pekerjaan
                    </p>

                    <p class="mt-1 font-semibold text-slate-900">
                        {{ $warga->pekerjaan ?: '-' }}
                    </p>
                </div>


                <div>
                    <p class="text-xs font-medium uppercase tracking-wide text-slate-400">
                        Nomor HP
                    </p>

                    <p class="mt-1 font-semibold text-slate-900">
                        {{ $warga->no_hp ?: '-' }}
                    </p>
                </div>

            </div>

        </section>


        {{-- =====================================================
             DOKUMEN WARGA
        ====================================================== --}}
        @if(Auth::user()->isAdministrator() || Auth::user()->isOperator())

            <section class="mt-6 overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">

                {{-- HEADER --}}
                <div class="border-b border-slate-200 px-6 py-5 sm:px-8">

                    <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">

                        <div>

                            <h2 class="text-lg font-bold text-slate-900">
                                Dokumen Warga
                            </h2>

                            <p class="text-sm text-slate-500">
                                Upload dan kelola dokumen milik warga.
                            </p>

                        </div>

                        <div class="rounded-full bg-slate-100 px-3 py-1 text-xs font-semibold text-slate-600">

                            {{ $warga->uploads->count() }}
                            {{ $warga->uploads->count() === 1 ? 'Dokumen' : 'Dokumen' }}

                        </div>

                    </div>

                </div>


                {{-- UPLOAD FORM --}}
                <div class="border-b border-slate-200 bg-slate-50 px-6 py-6 sm:px-8">

                    <form
                        action="{{ route('warga.upload', $warga) }}"
                        method="POST"
                        enctype="multipart/form-data"
                    >

                        @csrf

                        <div class="flex flex-col gap-4 lg:flex-row lg:items-end">

                            <div class="flex-1">

                                <label
                                    for="file"
                                    class="mb-2 block text-sm font-semibold text-slate-700"
                                >
                                    Pilih Dokumen
                                </label>

                                <input
                                    id="file"
                                    name="file"
                                    type="file"
                                    accept=".pdf,.jpg,.jpeg,.png"
                                    required
                                    class="block w-full rounded-lg border border-slate-300 bg-white text-sm text-slate-700 file:mr-4 file:border-0 file:bg-blue-600 file:px-4 file:py-2.5 file:text-sm file:font-semibold file:text-white hover:file:bg-blue-700"
                                >

                                <p class="mt-2 text-xs text-slate-500">
                                    Format: PDF, JPG, JPEG, PNG. Maksimal 2 MB.
                                </p>

                            </div>


                            <button
                                type="submit"
                                class="inline-flex items-center justify-center rounded-lg bg-blue-600 px-5 py-2.5 text-sm font-semibold text-white transition hover:bg-blue-700"
                            >
                                Upload Dokumen
                            </button>

                        </div>

                    </form>

                </div>


                {{-- DAFTAR DOKUMEN --}}
                <div class="px-6 py-6 sm:px-8">

                    @if($warga->uploads->count() > 0)

                        <div class="space-y-4">

                            @foreach($warga->uploads as $upload)

                                <div class="rounded-xl border border-slate-200 bg-white p-4">

                                    <div class="flex flex-col gap-4 lg:flex-row lg:items-center lg:justify-between">

                                        <div class="flex min-w-0 items-start gap-4">

                                            {{-- ICON FILE --}}
                                            <div class="flex h-11 w-11 shrink-0 items-center justify-center rounded-lg bg-blue-50 text-blue-600">

                                                @php
                                                    $extension = strtolower(
                                                        pathinfo(
                                                            $upload->original_name,
                                                            PATHINFO_EXTENSION
                                                        )
                                                    );
                                                @endphp

                                                @if($extension === 'pdf')

                                                    <span class="text-xs font-bold">
                                                        PDF
                                                    </span>

                                                @else

                                                    <span class="text-xs font-bold">
                                                        IMG
                                                    </span>

                                                @endif

                                            </div>


                                            {{-- FILE INFO --}}
                                            <div class="min-w-0">

                                                <p class="truncate font-semibold text-slate-900">
                                                    {{ $upload->original_name }}
                                                </p>

                                                <div class="mt-1 flex flex-wrap gap-x-3 gap-y-1 text-xs text-slate-500">

                                                    <span>
                                                        {{ number_format($upload->file_size / 1024, 1) }} KB
                                                    </span>

                                                    <span>
                                                        {{ strtoupper($extension) }}
                                                    </span>

                                                    <span>
                                                       {{ $upload->created_at?->copy()->addHours(7)->format('d/m/Y H:i') }}
                                                    </span>

                                                </div>


                                                <p class="mt-1 text-xs text-slate-500">

                                                    Diunggah oleh:

                                                    <span class="font-medium text-slate-700">
                                                        {{ $upload->uploader?->name ?? 'Pengguna tidak ditemukan' }}
                                                    </span>

                                                </p>

                                            </div>

                                        </div>


                                        {{-- ACTION --}}
                                        <div class="flex shrink-0 flex-wrap items-center gap-2">

                                            <a
                                                href="{{ route('warga.upload.download', $upload) }}"
                                                class="inline-flex items-center justify-center rounded-lg border border-blue-200 bg-blue-50 px-4 py-2 text-sm font-semibold text-blue-700 transition hover:bg-blue-100"
                                            >
                                                Download
                                            </a>


                                            {{-- HANYA ADMIN --}}
                                            @if(Auth::user()->isAdministrator())

                                                <form
                                                    action="{{ route('warga.upload.destroy', $upload) }}"
                                                    method="POST"
                                                    onsubmit="return confirm('Apakah Anda yakin ingin menghapus dokumen ini?');"
                                                >

                                                    @csrf

                                                    @method('DELETE')

                                                    <button
                                                        type="submit"
                                                        class="inline-flex items-center justify-center rounded-lg border border-red-200 bg-red-50 px-4 py-2 text-sm font-semibold text-red-700 transition hover:bg-red-100"
                                                    >
                                                        Hapus
                                                    </button>

                                                </form>

                                            @endif

                                        </div>

                                    </div>

                                </div>

                            @endforeach

                        </div>

                    @else

                        {{-- EMPTY STATE --}}
                        <div class="rounded-xl border border-dashed border-slate-300 bg-slate-50 px-6 py-10 text-center">

                            <div class="mx-auto flex h-12 w-12 items-center justify-center rounded-full bg-slate-200 text-slate-500">

                                <span class="text-lg">
                                    📄
                                </span>

                            </div>

                            <h3 class="mt-4 text-sm font-semibold text-slate-900">
                                Belum ada dokumen
                            </h3>

                            <p class="mt-1 text-sm text-slate-500">
                                Belum ada dokumen yang diunggah untuk warga ini.
                            </p>

                        </div>

                    @endif

                </div>

            </section>

        @endif


        {{-- =====================================================
             FOOTER ACTION
        ====================================================== --}}
        <div class="mt-6 flex flex-col gap-3 sm:flex-row sm:justify-end">

            <a
                href="{{ route('warga.index') }}"
                class="inline-flex items-center justify-center rounded-lg border border-slate-300 bg-white px-5 py-2.5 text-sm font-semibold text-slate-700 transition hover:bg-slate-50"
            >
                Kembali ke Data Warga
            </a>

            <a
                href="{{ route('warga.edit', $warga) }}"
                class="inline-flex items-center justify-center rounded-lg bg-blue-600 px-5 py-2.5 text-sm font-semibold text-white transition hover:bg-blue-700"
            >
                Edit Data Warga
            </a>

        </div>

    </main>

</body>

</html>