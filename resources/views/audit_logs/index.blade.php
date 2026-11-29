@extends('layouts.app')
@section('title', 'Audit Log - Secure Desa')
@section('content')

<div class="min-h-screen bg-slate-50">

    <!-- Header -->
    <div class="border-b border-slate-200 bg-white">
        <div class="mx-auto max-w-7xl px-6 py-6">

            <div class="flex flex-col gap-4 md:flex-row md:items-center md:justify-between">

                <div>
                    <h1 class="text-2xl font-bold tracking-tight text-slate-900">
                        Audit Log
                    </h1>

                    <p class="mt-1 text-sm text-slate-500">
                        Monitoring aktivitas dan kejadian keamanan sistem Secure Desa.
                    </p>
                </div>

                <div class="flex items-center gap-2">

                    <a
                        href="{{ route('dashboard') }}"
                        class="inline-flex items-center rounded-lg border border-slate-300
                               bg-white px-4 py-2 text-sm font-medium text-slate-700
                               transition hover:bg-slate-50"
                    >
                        ← Dashboard
                    </a>

                </div>

            </div>

        </div>
    </div>


    <!-- Main -->
    <main class="mx-auto max-w-7xl px-6 py-6">

        <!-- Informasi -->
        <div class="mb-6 rounded-xl border border-blue-100 bg-blue-50 p-4">

            <div class="flex gap-3">

                <div class="mt-0.5 flex h-8 w-8 shrink-0 items-center justify-center
                            rounded-full bg-blue-100 text-blue-700">
                    i
                </div>

                <div>
                    <h2 class="text-sm font-semibold text-blue-900">
                        Monitoring Aktivitas
                    </h2>

                    <p class="mt-1 text-sm leading-6 text-blue-800">
                        Halaman ini digunakan administrator untuk memantau aktivitas
                        pengguna, percobaan login, akses tidak sah, aktivitas data warga,
                        upload file, dan kejadian keamanan lainnya.
                    </p>
                </div>

            </div>

        </div>


        <!-- Filter -->
        <div class="mb-6 rounded-xl border border-slate-200 bg-white shadow-sm">

            <div class="border-b border-slate-200 px-6 py-4">

                <h2 class="text-base font-semibold text-slate-900">
                    Filter Audit Log
                </h2>

                <p class="mt-1 text-sm text-slate-500">
                    Gunakan filter untuk menemukan aktivitas tertentu.
                </p>

            </div>


            <form
                method="GET"
                action="{{ route('audit_logs.index') }}"
                class="p-6"
            >

                <div class="grid grid-cols-1 gap-4 md:grid-cols-4">

                    <!-- Search -->
                    <div class="md:col-span-2">

                        <label
                            for="search"
                            class="mb-2 block text-sm font-medium text-slate-700"
                        >
                            Pencarian
                        </label>

                        <input
                            type="text"
                            name="search"
                            id="search"
                            value="{{ request('search') }}"
                            placeholder="Cari username, aktivitas, module, IP..."
                            class="w-full rounded-lg border border-slate-300 bg-white
                                   px-3 py-2.5 text-sm text-slate-900
                                   outline-none transition
                                   placeholder:text-slate-400
                                   focus:border-blue-500 focus:ring-2 focus:ring-blue-100"
                        >

                    </div>


                    <!-- Module -->
                    <div>

                        <label
                            for="module"
                            class="mb-2 block text-sm font-medium text-slate-700"
                        >
                            Module
                        </label>

                        <select
                            name="module"
                            id="module"
                            class="w-full rounded-lg border border-slate-300 bg-white
                                   px-3 py-2.5 text-sm text-slate-900
                                   outline-none transition
                                   focus:border-blue-500 focus:ring-2 focus:ring-blue-100"
                        >

                            <option value="">
                                Semua Module
                            </option>

                            @foreach ($modules as $module)

                                <option
                                    value="{{ $module }}"
                                    @selected(request('module') === $module)
                                >
                                    {{ $module }}
                                </option>

                            @endforeach

                        </select>

                    </div>


                    <!-- Action -->
                    <div>

                        <label
                            for="action"
                            class="mb-2 block text-sm font-medium text-slate-700"
                        >
                            Action
                        </label>

                        <select
                            name="action"
                            id="action"
                            class="w-full rounded-lg border border-slate-300 bg-white
                                   px-3 py-2.5 text-sm text-slate-900
                                   outline-none transition
                                   focus:border-blue-500 focus:ring-2 focus:ring-blue-100"
                        >

                            <option value="">
                                Semua Action
                            </option>

                            @foreach ($actions as $action)

                                <option
                                    value="{{ $action }}"
                                    @selected(request('action') === $action)
                                >
                                    {{ $action }}
                                </option>

                            @endforeach

                        </select>

                    </div>

                </div>


                <!-- Button -->
                <div class="mt-5 flex flex-wrap gap-2">

                    <button
                        type="submit"
                        class="inline-flex items-center rounded-lg bg-blue-600
                               px-5 py-2.5 text-sm font-semibold text-white
                               transition hover:bg-blue-700
                               focus:outline-none focus:ring-2
                               focus:ring-blue-500 focus:ring-offset-2"
                    >
                        Terapkan Filter
                    </button>

                    <a
                        href="{{ route('audit_logs.index') }}"
                        class="inline-flex items-center rounded-lg border border-slate-300
                               bg-white px-5 py-2.5 text-sm font-semibold text-slate-700
                               transition hover:bg-slate-50"
                    >
                        Reset
                    </a>

                </div>

            </form>

        </div>


        <!-- Table -->
        <div class="overflow-hidden rounded-xl border border-slate-200 bg-white shadow-sm">

            <!-- Table Header -->
            <div class="flex flex-col gap-2 border-b border-slate-200 px-6 py-4
                        sm:flex-row sm:items-center sm:justify-between">

                <div>

                    <h2 class="text-base font-semibold text-slate-900">
                        Riwayat Aktivitas
                    </h2>

                    <p class="mt-1 text-sm text-slate-500">
                        Menampilkan
                        <span class="font-medium text-slate-700">
                            {{ $logs->firstItem() ?? 0 }}
                        </span>
                        -
                        <span class="font-medium text-slate-700">
                            {{ $logs->lastItem() ?? 0 }}
                        </span>
                        dari
                        <span class="font-medium text-slate-700">
                            {{ $logs->total() }}
                        </span>
                        log.
                    </p>

                </div>

                <div class="rounded-lg bg-slate-100 px-3 py-2 text-xs font-medium text-slate-600">
                    Total Log: {{ $logs->total() }}
                </div>

            </div>


            @if ($logs->count() > 0)

                <!-- Responsive Table -->
                <div class="overflow-x-auto">

                    <table class="min-w-full divide-y divide-slate-200">

                        <thead class="bg-slate-50">

                            <tr>

                                <th
                                    class="whitespace-nowrap px-6 py-3 text-left
                                           text-xs font-semibold uppercase tracking-wider
                                           text-slate-500"
                                >
                                    Waktu
                                </th>

                                <th
                                    class="whitespace-nowrap px-6 py-3 text-left
                                           text-xs font-semibold uppercase tracking-wider
                                           text-slate-500"
                                >
                                    Pengguna
                                </th>

                                <th
                                    class="whitespace-nowrap px-6 py-3 text-left
                                           text-xs font-semibold uppercase tracking-wider
                                           text-slate-500"
                                >
                                    Module
                                </th>

                                <th
                                    class="whitespace-nowrap px-6 py-3 text-left
                                           text-xs font-semibold uppercase tracking-wider
                                           text-slate-500"
                                >
                                    Action
                                </th>

                                <th
                                    class="whitespace-nowrap px-6 py-3 text-left
                                           text-xs font-semibold uppercase tracking-wider
                                           text-slate-500"
                                >
                                    Deskripsi
                                </th>

                                <th
                                    class="whitespace-nowrap px-6 py-3 text-left
                                           text-xs font-semibold uppercase tracking-wider
                                           text-slate-500"
                                >
                                    IP Address
                                </th>

                            </tr>

                        </thead>


                        <tbody class="divide-y divide-slate-200 bg-white">

                            @foreach ($logs as $log)

                                <tr class="transition hover:bg-slate-50">

                                    <!-- Waktu -->
                                    <td class="whitespace-nowrap px-6 py-4 align-top">

                                        <div class="text-sm font-medium text-slate-900">
                                            {{ $log->created_at?->format('d/m/Y H:i:s') }}
                                        </div>

                                        <div class="mt-1 text-xs text-slate-400">
                                            {{ $log->created_at?->diffForHumans() }}
                                        </div>

                                    </td>


                                    <!-- User -->
                                    <td class="px-6 py-4 align-top">

                                        @if ($log->user)

                                            <div class="text-sm font-medium text-slate-900">
                                                {{ $log->user->name }}
                                            </div>

                                            <div class="mt-1 text-xs text-slate-500">
                                                {{ '@' . $log->user->username }}
                                            </div>

                                            <div class="mt-1">

                                                @if ($log->user->role === 'administrator')

                                                    <span
                                                        class="inline-flex rounded-full bg-purple-100
                                                               px-2 py-1 text-[11px] font-semibold
                                                               text-purple-700"
                                                    >
                                                        Administrator
                                                    </span>

                                                @elseif ($log->user->role === 'operator')

                                                    <span
                                                        class="inline-flex rounded-full bg-blue-100
                                                               px-2 py-1 text-[11px] font-semibold
                                                               text-blue-700"
                                                    >
                                                        Operator
                                                    </span>

                                                @else

                                                    <span
                                                        class="inline-flex rounded-full bg-slate-100
                                                               px-2 py-1 text-[11px] font-semibold
                                                               text-slate-700"
                                                    >
                                                        Warga
                                                    </span>

                                                @endif

                                            </div>

                                        @else

                                            <div class="text-sm font-medium text-slate-500">
                                                Sistem / Tidak diketahui
                                            </div>

                                            <div class="mt-1 text-xs text-slate-400">
                                                user_id: -
                                            </div>

                                        @endif

                                    </td>


                                    <!-- Module -->
                                    <td class="whitespace-nowrap px-6 py-4 align-top">

                                        <span
                                            class="inline-flex rounded-md bg-slate-100
                                                   px-2.5 py-1 text-xs font-semibold
                                                   text-slate-700"
                                        >
                                            {{ $log->module }}
                                        </span>

                                    </td>


                                    <!-- Action -->
                                    <td class="whitespace-nowrap px-6 py-4 align-top">

                                        @php
                                            $actionClass = match (true) {
                                                str_contains($log->action, 'SUCCESS')
                                                    => 'bg-green-100 text-green-700',

                                                str_contains($log->action, 'FAILED')
                                                    => 'bg-red-100 text-red-700',

                                                str_contains($log->action, 'BLOCKED')
                                                    => 'bg-orange-100 text-orange-700',

                                                str_contains($log->action, 'UNAUTHORIZED')
                                                    => 'bg-red-100 text-red-700',

                                                str_contains($log->action, 'UPLOAD')
                                                    => 'bg-blue-100 text-blue-700',

                                                str_contains($log->action, 'DELETE')
                                                    => 'bg-red-100 text-red-700',

                                                str_contains($log->action, 'CREATE')
                                                    => 'bg-green-100 text-green-700',

                                                str_contains($log->action, 'UPDATE')
                                                    => 'bg-yellow-100 text-yellow-700',

                                                str_contains($log->action, 'LOGOUT')
                                                    => 'bg-slate-100 text-slate-700',

                                                default
                                                    => 'bg-slate-100 text-slate-700',
                                            };
                                        @endphp

                                        <span
                                            class="inline-flex rounded-full
                                                   px-2.5 py-1 text-xs font-semibold
                                                   {{ $actionClass }}"
                                        >
                                            {{ $log->action }}
                                        </span>

                                    </td>


                                    <!-- Description -->
                                    <td class="min-w-[280px] max-w-[450px] px-6 py-4 align-top">

                                        <p class="text-sm leading-6 text-slate-700">
                                            {{ $log->description ?? '-' }}
                                        </p>

                                        @if ($log->user_agent)

                                            <details class="mt-2">

                                                <summary
                                                    class="cursor-pointer text-xs font-medium
                                                           text-slate-400 hover:text-slate-600"
                                                >
                                                    Lihat User Agent
                                                </summary>

                                                <p
                                                    class="mt-2 break-all rounded-lg
                                                           bg-slate-50 p-2 text-xs
                                                           leading-5 text-slate-500"
                                                >
                                                    {{ $log->user_agent }}
                                                </p>

                                            </details>

                                        @endif

                                    </td>


                                    <!-- IP -->
                                    <td class="whitespace-nowrap px-6 py-4 align-top">

                                        <code
                                            class="rounded-md bg-slate-100 px-2 py-1
                                                   text-xs font-medium text-slate-700"
                                        >
                                            {{ $log->ip_address ?? '-' }}
                                        </code>

                                    </td>

                                </tr>

                            @endforeach

                        </tbody>

                    </table>

                </div>


                <!-- Pagination -->
                <div class="border-t border-slate-200 px-6 py-4">

                    {{ $logs->links() }}

                </div>

            @else

                <!-- Empty State -->
                <div class="px-6 py-16 text-center">

                    <div
                        class="mx-auto flex h-14 w-14 items-center justify-center
                               rounded-full bg-slate-100"
                    >
                        <svg
                            xmlns="http://www.w3.org/2000/svg"
                            fill="none"
                            viewBox="0 0 24 24"
                            stroke-width="1.5"
                            stroke="currentColor"
                            class="h-7 w-7 text-slate-400"
                        >
                            <path
                                stroke-linecap="round"
                                stroke-linejoin="round"
                                d="M12 6v6l4 2m6-2a10 10 0 1 1-20 0 10 10 0 0 1 20 0Z"
                            />
                        </svg>
                    </div>

                    <h3 class="mt-4 text-base font-semibold text-slate-900">
                        Tidak ada audit log
                    </h3>

                    <p class="mx-auto mt-1 max-w-md text-sm text-slate-500">
                        Belum ada aktivitas yang sesuai dengan filter atau
                        pencarian yang digunakan.
                    </p>

                    <a
                        href="{{ route('audit_logs.index') }}"
                        class="mt-5 inline-flex items-center rounded-lg
                               border border-slate-300 bg-white px-4 py-2
                               text-sm font-medium text-slate-700
                               transition hover:bg-slate-50"
                    >
                        Reset Filter
                    </a>

                </div>

            @endif

        </div>

    </main>

</div>

@endsection