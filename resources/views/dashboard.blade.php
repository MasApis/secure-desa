
@extends('layouts.app')

@section('title', 'Dashboard - Secure Desa')

@section('content')
@php
    $user = Auth::user();

    $isAdministrator = $user->isAdministrator();
    $isOperator = $user->isOperator();
    $isWarga = $user->isWarga();
@endphp

<div class="mx-auto max-w-7xl px-4 py-8 sm:px-6 lg:px-8">

    {{-- Header --}}
    <section class="mb-8">
        <div class="flex flex-col gap-5 sm:flex-row sm:items-center sm:justify-between">
            <div>
                <p class="text-sm font-semibold uppercase tracking-wider text-blue-700">
                    Sistem Informasi Desa
                </p>

                <h1 class="mt-2 text-2xl font-bold tracking-tight text-slate-900 sm:text-3xl">
                    Selamat datang, {{ $user->name }}
                </h1>

                <p class="mt-2 max-w-2xl text-sm leading-6 text-slate-600">
                    Kelola informasi dan aktivitas desa melalui satu
                    sistem yang terintegrasi.
                </p>
            </div>

            <div class="flex w-fit items-center gap-3 rounded-xl border border-slate-200 bg-white px-4 py-3">
                <div class="flex h-10 w-10 items-center justify-center rounded-lg bg-blue-50 text-blue-700">
                    <svg xmlns="http://www.w3.org/2000/svg"
                         fill="none" viewBox="0 0 24 24"
                         stroke-width="1.7" stroke="currentColor"
                         class="h-5 w-5">
                        <path stroke-linecap="round"
                              stroke-linejoin="round"
                              d="M15 19.128a9.38 9.38 0 0 0 3.75.775
                                 9.38 9.38 0 0 0 3.75-.775M16.5 7.5
                                 a3 3 0 1 1-6 0 3 3 0 0 1 6 0Z
                                 M3.75 19.128a9.38 9.38 0 0 1 3.75-.775
                                 9.38 9.38 0 0 1 3.75.775"/>
                    </svg>
                </div>

                <div>
                    <p class="text-xs text-slate-500">Akses akun</p>
                    <p class="mt-0.5 text-sm font-semibold text-slate-900">
                        {{ ucfirst($user->role) }}
                    </p>
                </div>
            </div>
        </div>

        @if(isset($accessArea))
            <div class="mt-5 rounded-lg border border-blue-100 bg-blue-50 px-4 py-3 text-sm text-blue-900">
                Kamu sedang mengakses area
                <span class="font-semibold">{{ $accessArea }}</span>.
            </div>
        @endif
    </section>

    {{-- Statistics --}}
    @if($isAdministrator || $isOperator)
        <section aria-labelledby="statistics-heading" class="mb-10">
            <div class="mb-4">
                <h2 id="statistics-heading" class="text-lg font-semibold text-slate-900">
                    Ringkasan data
                </h2>
                <p class="mt-1 text-sm text-slate-500">
                    Ikhtisar data yang tercatat dalam sistem.
                </p>
            </div>

            <div class="grid gap-4 sm:grid-cols-2">

                {{-- Total warga --}}
                <div class="rounded-xl border border-slate-200 bg-white p-5 shadow-sm">
                    <div class="flex items-start justify-between">
                        <div>
                            <p class="text-sm font-medium text-slate-500">
                                Total Data Warga
                            </p>

                            <p class="mt-3 text-3xl font-bold tracking-tight text-slate-900">
                                {{ number_format($totalWarga ?? 0, 0, ',', '.') }}
                            </p>
                        </div>

                        <div class="flex h-11 w-11 items-center justify-center rounded-lg bg-blue-50 text-blue-700">
                            <svg xmlns="http://www.w3.org/2000/svg"
                                 fill="none" viewBox="0 0 24 24"
                                 stroke-width="1.7" stroke="currentColor"
                                 class="h-6 w-6">
                                <path stroke-linecap="round"
                                      stroke-linejoin="round"
                                      d="M15 19.128a9.38 9.38 0 0 0 3.75.775
                                         9.38 9.38 0 0 0 3.75-.775M16.5 7.5
                                         a3 3 0 1 1-6 0 3 3 0 0 1 6 0Z
                                         M3.75 19.128a9.38 9.38 0 0 1 3.75-.775
                                         9.38 9.38 0 0 1 3.75.775"/>
                            </svg>
                        </div>
                    </div>

                    <div class="mt-5 border-t border-slate-100 pt-3">
                        <a href="{{ route('warga.index') }}"
                           class="inline-flex items-center gap-1 text-sm font-medium text-blue-700 hover:text-blue-900">
                            Lihat data warga
                            <span aria-hidden="true">&rarr;</span>
                        </a>
                    </div>
                </div>

                {{-- Total dokumen --}}
                <div class="rounded-xl border border-slate-200 bg-white p-5 shadow-sm">
                    <div class="flex items-start justify-between">
                        <div>
                            <p class="text-sm font-medium text-slate-500">
                                Dokumen Tersimpan
                            </p>

                            <p class="mt-3 text-3xl font-bold tracking-tight text-slate-900">
                                {{ number_format($totalUploads ?? 0, 0, ',', '.') }}
                            </p>
                        </div>

                        <div class="flex h-11 w-11 items-center justify-center rounded-lg bg-slate-100 text-slate-700">
                            <svg xmlns="http://www.w3.org/2000/svg"
                                 fill="none" viewBox="0 0 24 24"
                                 stroke-width="1.7" stroke="currentColor"
                                 class="h-6 w-6">
                                <path stroke-linecap="round"
                                      stroke-linejoin="round"
                                      d="M19.5 14.25v-8.625A2.625 2.625 0 0 0
                                         16.875 3h-9.75A2.625 2.625 0 0 0
                                         4.5 5.625v12.75A2.625 2.625 0 0 0
                                         7.125 21h5.625M9 7.5h6M9 11.25h6
                                         M15.75 18l1.5 1.5 3-3"/>
                            </svg>
                        </div>
                    </div>

                    <div class="mt-5 border-t border-slate-100 pt-3">
                        <p class="text-sm text-slate-500">
                            Jumlah dokumen yang tercatat
                        </p>
                    </div>
                </div>

            </div>
        </section>
    @endif

    {{-- Quick access --}}
    <section aria-labelledby="access-heading" class="mb-10">
        <div class="mb-4">
            <h2 id="access-heading" class="text-lg font-semibold text-slate-900">
                Akses cepat
            </h2>

            <p class="mt-1 text-sm text-slate-500">
                Pilih layanan sesuai dengan kewenangan akun.
            </p>
        </div>

        <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-3">

            {{-- Data warga --}}
            @if($isAdministrator || $isOperator)
                <a href="{{ route('warga.index') }}"
                   class="group rounded-xl border border-slate-200 bg-white p-5 shadow-sm transition hover:border-blue-300 hover:shadow-md focus:outline-none focus:ring-2 focus:ring-blue-500 focus:ring-offset-2">
                    <div class="flex h-10 w-10 items-center justify-center rounded-lg bg-blue-50 text-blue-700">
                        <svg xmlns="http://www.w3.org/2000/svg"
                             fill="none" viewBox="0 0 24 24"
                             stroke-width="1.7" stroke="currentColor"
                             class="h-5 w-5">
                            <path stroke-linecap="round"
                                  stroke-linejoin="round"
                                  d="M15 19.128a9.38 9.38 0 0 0 3.75.775
                                     9.38 9.38 0 0 0 3.75-.775M16.5 7.5
                                     a3 3 0 1 1-6 0 3 3 0 0 1 6 0Z
                                     M3.75 19.128a9.38 9.38 0 0 1 3.75-.775
                                     9.38 9.38 0 0 1 3.75.775"/>
                        </svg>
                    </div>

                    <h3 class="mt-4 text-base font-semibold text-slate-900">
                        Data Warga
                    </h3>

                    <p class="mt-2 text-sm leading-6 text-slate-600">
                        Lihat, tambah, dan perbarui data warga sesuai hak akses.
                    </p>

                    <span class="mt-4 inline-flex items-center gap-2 text-sm font-semibold text-blue-700 group-hover:text-blue-900">
                        Buka menu <span aria-hidden="true">&rarr;</span>
                    </span>
                </a>
            @endif

            {{-- Audit log --}}
            @if($isAdministrator)
                <a href="{{ route('audit_logs.index') }}"
                   class="group rounded-xl border border-slate-200 bg-white p-5 shadow-sm transition hover:border-blue-300 hover:shadow-md focus:outline-none focus:ring-2 focus:ring-blue-500 focus:ring-offset-2">
                    <div class="flex h-10 w-10 items-center justify-center rounded-lg bg-slate-100 text-slate-700">
                        <svg xmlns="http://www.w3.org/2000/svg"
                             fill="none" viewBox="0 0 24 24"
                             stroke-width="1.7" stroke="currentColor"
                             class="h-5 w-5">
                            <path stroke-linecap="round"
                                  stroke-linejoin="round"
                                  d="M12 6v6l4 2m5-2a9 9 0 1 1-18 0
                                     9 9 0 0 1 18 0Z"/>
                        </svg>
                    </div>

                    <h3 class="mt-4 text-base font-semibold text-slate-900">
                        Audit Log
                    </h3>

                    <p class="mt-2 text-sm leading-6 text-slate-600">
                        Tinjau riwayat aktivitas pengguna dan sistem.
                    </p>

                    <span class="mt-4 inline-flex items-center gap-2 text-sm font-semibold text-blue-700 group-hover:text-blue-900">
                        Lihat aktivitas <span aria-hidden="true">&rarr;</span>
                    </span>
                </a>

                {{-- Admin area --}}
                <a href="{{ route('admin.area') }}"
                   class="group rounded-xl border border-slate-200 bg-white p-5 shadow-sm transition hover:border-blue-300 hover:shadow-md focus:outline-none focus:ring-2 focus:ring-blue-500 focus:ring-offset-2">
                    <div class="flex h-10 w-10 items-center justify-center rounded-lg bg-slate-100 text-slate-700">
                        <svg xmlns="http://www.w3.org/2000/svg"
                             fill="none" viewBox="0 0 24 24"
                             stroke-width="1.7" stroke="currentColor"
                             class="h-5 w-5">
                            <path stroke-linecap="round"
                                  stroke-linejoin="round"
                                  d="M12 3l8 4v5c0 4.5-3.1 7.9-8 9
                                     -4.9-1.1-8-4.5-8-9V7l8-4Z"/>
                            <path stroke-linecap="round"
                                  stroke-linejoin="round"
                                  d="m9 12 2 2 4-4"/>
                        </svg>
                    </div>

                    <h3 class="mt-4 text-base font-semibold text-slate-900">
                        Area Administrator
                    </h3>

                    <p class="mt-2 text-sm leading-6 text-slate-600">
                        Akses halaman administrasi dan pengelolaan sistem.
                    </p>

                    <span class="mt-4 inline-flex items-center gap-2 text-sm font-semibold text-blue-700 group-hover:text-blue-900">
                        Buka area <span aria-hidden="true">&rarr;</span>
                    </span>
                </a>
            @endif

            {{-- Operator area --}}
            @if($isAdministrator || $isOperator)
                <a href="{{ route('operator.area') }}"
                   class="group rounded-xl border border-slate-200 bg-white p-5 shadow-sm transition hover:border-blue-300 hover:shadow-md focus:outline-none focus:ring-2 focus:ring-blue-500 focus:ring-offset-2">
                    <div class="flex h-10 w-10 items-center justify-center rounded-lg bg-slate-100 text-slate-700">
                        <svg xmlns="http://www.w3.org/2000/svg"
                             fill="none" viewBox="0 0 24 24"
                             stroke-width="1.7" stroke="currentColor"
                             class="h-5 w-5">
                            <path stroke-linecap="round"
                                  stroke-linejoin="round"
                                  d="M4.5 6.75h15m-15 5.25h15m-15 5.25h15"/>
                        </svg>
                    </div>

                    <h3 class="mt-4 text-base font-semibold text-slate-900">
                        Area Operator
                    </h3>

                    <p class="mt-2 text-sm leading-6 text-slate-600">
                        Akses layanan operasional sesuai kewenangan.
                    </p>

                    <span class="mt-4 inline-flex items-center gap-2 text-sm font-semibold text-blue-700 group-hover:text-blue-900">
                        Buka area <span aria-hidden="true">&rarr;</span>
                    </span>
                </a>
            @endif

            {{-- Warga area --}}
            @if($isWarga)
                <a href="{{ route('warga.area') }}"
                   class="group rounded-xl border border-slate-200 bg-white p-5 shadow-sm transition hover:border-blue-300 hover:shadow-md focus:outline-none focus:ring-2 focus:ring-blue-500 focus:ring-offset-2">
                    <div class="flex h-10 w-10 items-center justify-center rounded-lg bg-blue-50 text-blue-700">
                        <svg xmlns="http://www.w3.org/2000/svg"
                             fill="none" viewBox="0 0 24 24"
                             stroke-width="1.7" stroke="currentColor"
                             class="h-5 w-5">
                            <path stroke-linecap="round"
                                  stroke-linejoin="round"
                                  d="M3 10.5 12 3l9 7.5M5.25 9v11.25
                                     h13.5V9M9 20.25v-6h6v6"/>
                        </svg>
                    </div>

                    <h3 class="mt-4 text-base font-semibold text-slate-900">
                        Dashboard Warga
                    </h3>

                    <p class="mt-2 text-sm leading-6 text-slate-600">
                        Buka halaman layanan yang tersedia untuk akun warga.
                    </p>

                    <span class="mt-4 inline-flex items-center gap-2 text-sm font-semibold text-blue-700 group-hover:text-blue-900">
                        Buka dashboard <span aria-hidden="true">&rarr;</span>
                    </span>
                </a>
            @endif

        </div>
    </section>

    {{-- Recent activity: administrator only --}}
    @if($isAdministrator)
        <section aria-labelledby="activity-heading">
            <div class="mb-4 flex flex-col gap-2 sm:flex-row sm:items-end sm:justify-between">
                <div>
                    <h2 id="activity-heading" class="text-lg font-semibold text-slate-900">
                        Aktivitas terbaru
                    </h2>

                    <p class="mt-1 text-sm text-slate-500">
                        Enam catatan aktivitas terakhir yang tercatat.
                    </p>
                </div>

                <a href="{{ route('audit_logs.index') }}"
                   class="inline-flex w-fit items-center gap-2 text-sm font-semibold text-blue-700 hover:text-blue-900">
                    Lihat semua <span aria-hidden="true">&rarr;</span>
                </a>
            </div>

            <div class="overflow-hidden rounded-xl border border-slate-200 bg-white shadow-sm">
                @if(isset($recentActivities) && $recentActivities->isNotEmpty())
                    <div class="overflow-x-auto">
                        <table class="min-w-full divide-y divide-slate-200 text-sm">
                            <thead class="bg-slate-50">
                                <tr>
                                    <th scope="col" class="px-5 py-3 text-left font-semibold text-slate-600">
                                        Aktivitas
                                    </th>
                                    <th scope="col" class="px-5 py-3 text-left font-semibold text-slate-600">
                                        Pengguna
                                    </th>
                                    <th scope="col" class="px-5 py-3 text-left font-semibold text-slate-600">
                                        Waktu
                                    </th>
                                </tr>
                            </thead>

                            <tbody class="divide-y divide-slate-100">
                                @foreach($recentActivities as $activity)
                                    <tr class="transition hover:bg-slate-50">
                                        <td class="whitespace-nowrap px-5 py-4 font-medium text-slate-800">
                                            {{ ucwords(str_replace('_', ' ', $activity->action)) }}
                                        </td>

                                        <td class="whitespace-nowrap px-5 py-4 text-slate-600">
                                            {{ $activity->user?->name ?? 'Pengguna tidak tersedia' }}
                                        </td>

                                        <td class="whitespace-nowrap px-5 py-4 text-slate-600">
                                            {{ $activity->created_at?->format('d/m/Y H:i:s') ?? '—' }}
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @else
                    <div class="px-5 py-10 text-center">
                        <p class="text-sm font-medium text-slate-700">
                            Belum ada aktivitas untuk ditampilkan.
                        </p>
                        <p class="mt-1 text-sm text-slate-500">
                            Aktivitas sistem akan muncul di bagian ini jika tersedia.
                        </p>
                    </div>
                @endif
            </div>
        </section>
    @endif

</div>
@endsection
