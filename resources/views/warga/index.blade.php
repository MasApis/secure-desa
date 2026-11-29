<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Data Warga — Secure Desa</title>

    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>

<body class="min-h-screen bg-[#F8F9FA] text-[#1E293B]">

    <div class="min-h-screen">

        {{-- Header --}}
        <header class="border-b border-slate-200 bg-white">
            <div class="mx-auto flex max-w-7xl items-center justify-between px-6 py-4">

                <div>
                    <p class="text-sm font-semibold text-[#1E5631]">
                        Secure Desa
                    </p>

                    <h1 class="mt-1 text-xl font-bold">
                        Data Warga
                    </h1>
                </div>

                <div class="flex items-center gap-4">

                    <div class="hidden text-right sm:block">
                        <p class="text-sm font-semibold">
                            {{ Auth::user()->name }}
                        </p>

                        <p class="text-xs capitalize text-slate-500">
                            {{ Auth::user()->role }}
                        </p>
                    </div>

                    <form method="POST" action="{{ route('logout') }}">
                        @csrf

                        <button
                            type="submit"
                            class="rounded-lg bg-slate-800 px-4 py-2 text-sm font-semibold text-white transition hover:opacity-90"
                        >
                            Keluar
                        </button>
                    </form>

                </div>

            </div>
        </header>


        {{-- Main Content --}}
        <main class="mx-auto max-w-7xl px-6 py-8">

            {{-- Breadcrumb --}}
            <div class="mb-6">
                <a
                    href="{{ route('dashboard') }}"
                    class="text-sm font-medium text-[#1E5631] hover:underline"
                >
                    Dashboard
                </a>

                <span class="mx-2 text-slate-400">
                    /
                </span>

                <span class="text-sm text-slate-500">
                    Data Warga
                </span>
            </div>


            {{-- Flash Message --}}
            @if(session('success'))
                <div class="mb-6 rounded-lg border border-green-200 bg-green-50 px-4 py-3 text-sm text-green-700">
                    {{ session('success') }}
                </div>
            @endif


            {{-- Header Section --}}
            <div class="mb-6 flex flex-col justify-between gap-4 sm:flex-row sm:items-center">

                <div>
                    <h2 class="text-2xl font-bold text-slate-800">
                        Daftar Warga
                    </h2>

                    <p class="mt-1 text-sm text-slate-500">
                        Kelola data kependudukan secara terstruktur dan terkontrol.
                    </p>
                </div>

                @if(Auth::user()->isAdministrator() || Auth::user()->isOperator())
                    <a
                        href="{{ route('warga.create') }}"
                        class="inline-flex items-center justify-center rounded-lg bg-[#1E5631] px-5 py-3 text-sm font-semibold text-white transition hover:opacity-90"
                    >
                        + Tambah Warga
                    </a>
                @endif

            </div>


            {{-- Search --}}
            <div class="mb-6 rounded-xl border border-slate-200 bg-white p-5 shadow-sm">

                <form
                    method="GET"
                    action="{{ route('warga.index') }}"
                    class="flex flex-col gap-3 sm:flex-row"
                >

                    <div class="flex-1">

                        <label
                            for="search"
                            class="mb-2 block text-sm font-medium text-slate-700"
                        >
                            Cari Data Warga
                        </label>

                        <input
                            type="text"
                            name="search"
                            id="search"
                            value="{{ request('search') }}"
                            placeholder="Cari NIK, nama, kelurahan, atau kecamatan..."
                            class="w-full rounded-lg border border-slate-300 px-4 py-3 text-sm outline-none transition focus:border-[#1E5631] focus:ring-2 focus:ring-[#D8F3DC]"
                        >

                    </div>

                    <div class="flex items-end gap-2">

                        <button
                            type="submit"
                            class="rounded-lg bg-[#1E5631] px-5 py-3 text-sm font-semibold text-white transition hover:opacity-90"
                        >
                            Cari
                        </button>

                        @if(request('search'))
                            <a
                                href="{{ route('warga.index') }}"
                                class="rounded-lg border border-slate-300 px-5 py-3 text-sm font-semibold text-slate-700 transition hover:bg-slate-50"
                            >
                                Reset
                            </a>
                        @endif

                    </div>

                </form>

            </div>


            {{-- Table --}}
            <div class="overflow-hidden rounded-xl border border-slate-200 bg-white shadow-sm">

                <div class="overflow-x-auto">

                    <table class="w-full min-w-[1000px] text-left text-sm">

                        <thead class="bg-slate-50">

                            <tr class="border-b border-slate-200">

                                <th class="px-5 py-4 font-semibold text-slate-700">
                                    No.
                                </th>

                                <th class="px-5 py-4 font-semibold text-slate-700">
                                    NIK
                                </th>

                                <th class="px-5 py-4 font-semibold text-slate-700">
                                    Nama
                                </th>

                                <th class="px-5 py-4 font-semibold text-slate-700">
                                    Jenis Kelamin
                                </th>

                                <th class="px-5 py-4 font-semibold text-slate-700">
                                    Alamat
                                </th>

                                <th class="px-5 py-4 font-semibold text-slate-700">
                                    Kecamatan
                                </th>

                                <th class="px-5 py-4 text-center font-semibold text-slate-700">
                                    Aksi
                                </th>

                            </tr>

                        </thead>

                        <tbody class="divide-y divide-slate-100">

                            @forelse($wargas as $index => $warga)

                                <tr class="transition hover:bg-slate-50">

                                    <td class="px-5 py-4 text-slate-500">
                                        {{ $wargas->firstItem() + $index }}
                                    </td>

                                    <td class="px-5 py-4 font-mono text-xs text-slate-700">
                                        {{ $warga->nik }}
                                    </td>

                                    <td class="px-5 py-4">

                                        <p class="font-semibold text-slate-800">
                                            {{ $warga->nama }}
                                        </p>

                                        @if($warga->no_hp)
                                            <p class="mt-1 text-xs text-slate-500">
                                                {{ $warga->no_hp }}
                                            </p>
                                        @endif

                                    </td>

                                    <td class="px-5 py-4 text-slate-600">
                                        {{ $warga->jenis_kelamin === 'L' ? 'Laki-laki' : 'Perempuan' }}
                                    </td>

                                    <td class="max-w-xs px-5 py-4 text-slate-600">
                                        <div class="line-clamp-2">
                                            {{ $warga->alamat }}
                                        </div>
                                    </td>

                                    <td class="px-5 py-4 text-slate-600">
                                        {{ $warga->kecamatan ?? '-' }}
                                    </td>

                                    <td class="px-5 py-4">

                                        <div class="flex items-center justify-center gap-2">

                                            {{-- Detail --}}
                                            <a
                                                href="{{ route('warga.show', $warga) }}"
                                                class="rounded-lg border border-slate-300 px-3 py-2 text-xs font-semibold text-slate-700 transition hover:bg-slate-50"
                                            >
                                                Detail
                                            </a>

                                            {{-- Edit --}}
                                            @if(Auth::user()->isAdministrator() || Auth::user()->isOperator())
                                                <a
                                                    href="{{ route('warga.edit', $warga) }}"
                                                    class="rounded-lg border border-[#1E5631] px-3 py-2 text-xs font-semibold text-[#1E5631] transition hover:bg-[#D8F3DC]"
                                                >
                                                    Edit
                                                </a>
                                            @endif

                                            {{-- Hapus --}}
                                            @if(Auth::user()->isAdministrator())
                                                <form
                                                    method="POST"
                                                    action="{{ route('warga.destroy', $warga) }}"
                                                    onsubmit="return confirm('Apakah Anda yakin ingin menghapus data warga ini?');"
                                                >
                                                    @csrf
                                                    @method('DELETE')

                                                    <button
                                                        type="submit"
                                                        class="rounded-lg border border-red-200 px-3 py-2 text-xs font-semibold text-red-600 transition hover:bg-red-50"
                                                    >
                                                        Hapus
                                                    </button>
                                                </form>
                                            @endif

                                        </div>

                                    </td>

                                </tr>

                            @empty

                                <tr>

                                    <td
                                        colspan="7"
                                        class="px-5 py-12 text-center"
                                    >

                                        <p class="font-semibold text-slate-700">
                                            Belum ada data warga
                                        </p>

                                        <p class="mt-1 text-sm text-slate-500">
                                            Silakan tambahkan data warga terlebih dahulu.
                                        </p>

                                    </td>

                                </tr>

                            @endforelse

                        </tbody>

                    </table>

                </div>


                {{-- Pagination --}}
                @if($wargas->hasPages())

                    <div class="border-t border-slate-200 px-5 py-4">

                        {{ $wargas->links() }}

                    </div>

                @endif

            </div>

        </main>

    </div>

</body>
</html>