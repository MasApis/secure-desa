<!DOCTYPE html>
<html lang="id">

<head>

    <meta charset="UTF-8">

    <meta
        name="viewport"
        content="width=device-width, initial-scale=1.0"
    >

    <meta
        name="csrf-token"
        content="{{ csrf_token() }}"
    >

    <title>
        @yield('title', 'Secure Desa')
    </title>

    @vite([
        'resources/css/app.css',
        'resources/js/app.js'
    ])

</head>


<body class="min-h-screen bg-slate-50 text-slate-900">

    <!-- =========================================================
         NAVBAR
    ========================================================== -->

    <nav class="border-b border-slate-200 bg-white">

        <div class="mx-auto max-w-7xl px-6">

            <div class="flex h-16 items-center justify-between">

                <!-- Logo / Brand -->

                <a
                    href="{{ route('dashboard') }}"
                    class="flex items-center gap-3"
                >

                    <div
                        class="flex h-10 w-10 items-center justify-center
                               rounded-xl bg-blue-600 text-white shadow-sm"
                    >

                        <svg
                            xmlns="http://www.w3.org/2000/svg"
                            fill="none"
                            viewBox="0 0 24 24"
                            stroke-width="1.8"
                            stroke="currentColor"
                            class="h-6 w-6"
                        >
                            <path
                                stroke-linecap="round"
                                stroke-linejoin="round"
                                d="M12 3l8 4v5c0 4.5-3.1 7.9-8 9-4.9-1.1-8-4.5-8-9V7l8-4Z"
                            />

                            <path
                                stroke-linecap="round"
                                stroke-linejoin="round"
                                d="M9 12l2 2 4-4"
                            />

                        </svg>

                    </div>


                    <div>

                        <div class="text-base font-bold text-slate-900">
                            Secure Desa
                        </div>

                        <div class="text-xs text-slate-500">
                            Sistem Informasi Desa
                        </div>

                    </div>

                </a>


                <!-- User Information -->

                @auth

                    <div class="flex items-center gap-4">

                        <!-- User -->

                        <div class="hidden text-right sm:block">

                            <p class="text-sm font-semibold text-slate-900">
                                {{ auth()->user()->name }}
                            </p>

                            <p class="text-xs text-slate-500">

                                @if (auth()->user()->role === 'administrator')
                                    Administrator

                                @elseif (auth()->user()->role === 'operator')
                                    Operator

                                @else
                                    Warga
                                @endif

                            </p>

                        </div>


                        <!-- Avatar -->

                        <div
                            class="flex h-10 w-10 items-center justify-center
                                   rounded-full bg-blue-100 text-sm font-bold
                                   text-blue-700"
                        >
                            {{ strtoupper(substr(auth()->user()->name, 0, 1)) }}
                        </div>


                        <!-- Logout -->

                        <form
                            method="POST"
                            action="{{ route('logout') }}"
                        >

                            @csrf

                            <button
                                type="submit"
                                class="rounded-lg border border-slate-300
                                       bg-white px-3 py-2 text-sm font-medium
                                       text-slate-700 transition
                                       hover:bg-slate-50
                                       focus:outline-none
                                       focus:ring-2 focus:ring-blue-500
                                       focus:ring-offset-2"
                            >
                                Logout
                            </button>

                        </form>

                    </div>

                @endauth

            </div>

        </div>

    </nav>


    <!-- =========================================================
         NAVIGATION MENU
    ========================================================== -->

    @auth

        <div class="border-b border-slate-200 bg-white">

            <div class="mx-auto max-w-7xl px-6">

                <div class="flex gap-1 overflow-x-auto py-2">

                    <!-- Dashboard -->

                    <a
                        href="{{ route('dashboard') }}"
                        class="
                            whitespace-nowrap rounded-lg px-4 py-2
                            text-sm font-medium transition
                            {{ request()->routeIs('dashboard')
                                ? 'bg-blue-50 text-blue-700'
                                : 'text-slate-600 hover:bg-slate-50 hover:text-slate-900'
                            }}
                        "
                    >
                        Dashboard
                    </a>


                    <!-- Data Warga -->

                    @if (
                        auth()->user()->isAdministrator() ||
                        auth()->user()->isOperator()
                    )

                        <a
                            href="{{ route('warga.index') }}"
                            class="
                                whitespace-nowrap rounded-lg px-4 py-2
                                text-sm font-medium transition
                                {{ request()->routeIs('warga.*')
                                    ? 'bg-blue-50 text-blue-700'
                                    : 'text-slate-600 hover:bg-slate-50 hover:text-slate-900'
                                }}
                            "
                        >
                            Data Warga
                        </a>

                    @endif


                    <!-- Audit Log -->

                    @if (auth()->user()->isAdministrator())

                        <a
                            href="{{ route('audit_logs.index') }}"
                            class="
                                whitespace-nowrap rounded-lg px-4 py-2
                                text-sm font-medium transition
                                {{ request()->routeIs('audit_logs.*')
                                    ? 'bg-blue-50 text-blue-700'
                                    : 'text-slate-600 hover:bg-slate-50 hover:text-slate-900'
                                }}
                            "
                        >
                            Audit Log
                        </a>

                    @endif


                    <!-- Admin Area -->

                    @if (auth()->user()->isAdministrator())

                        <a
                            href="{{ route('admin.area') }}"
                            class="
                                whitespace-nowrap rounded-lg px-4 py-2
                                text-sm font-medium transition
                                {{ request()->routeIs('admin.area')
                                    ? 'bg-blue-50 text-blue-700'
                                    : 'text-slate-600 hover:bg-slate-50 hover:text-slate-900'
                                }}
                            "
                        >
                            Administrator
                        </a>

                    @endif


                    <!-- Operator Area -->

                    @if (
                        auth()->user()->isAdministrator() ||
                        auth()->user()->isOperator()
                    )

                        <a
                            href="{{ route('operator.area') }}"
                            class="
                                whitespace-nowrap rounded-lg px-4 py-2
                                text-sm font-medium transition
                                {{ request()->routeIs('operator.area')
                                    ? 'bg-blue-50 text-blue-700'
                                    : 'text-slate-600 hover:bg-slate-50 hover:text-slate-900'
                                }}
                            "
                        >
                            Operator
                        </a>

                    @endif


                    <!-- Warga Area -->

                    <a
                        href="{{ route('warga.area') }}"
                        class="
                            whitespace-nowrap rounded-lg px-4 py-2
                            text-sm font-medium transition
                            {{ request()->routeIs('warga.area')
                                ? 'bg-blue-50 text-blue-700'
                                : 'text-slate-600 hover:bg-slate-50 hover:text-slate-900'
                            }}
                        "
                    >
                        Warga
                    </a>

                </div>

            </div>

        </div>

    @endauth


    <!-- =========================================================
         FLASH MESSAGE
    ========================================================== -->

    <div class="mx-auto max-w-7xl px-6 pt-5">

        @if (session('success'))

            <div
                class="mb-4 rounded-xl border border-green-200
                       bg-green-50 px-4 py-3 text-sm text-green-800"
            >

                <div class="flex items-start gap-3">

                    <span class="font-bold">
                        ✓
                    </span>

                    <span>
                        {{ session('success') }}
                    </span>

                </div>

            </div>

        @endif


        @if (session('error'))

            <div
                class="mb-4 rounded-xl border border-red-200
                       bg-red-50 px-4 py-3 text-sm text-red-800"
            >

                <div class="flex items-start gap-3">

                    <span class="font-bold">
                        !
                    </span>

                    <span>
                        {{ session('error') }}
                    </span>

                </div>

            </div>

        @endif

    </div>


    <!-- =========================================================
         MAIN CONTENT
    ========================================================== -->

    <main>

        @yield('content')

    </main>


    <!-- =========================================================
         FOOTER
    ========================================================== -->

    <footer class="mt-12 border-t border-slate-200 bg-white">

        <div
            class="mx-auto flex max-w-7xl flex-col gap-2 px-6 py-6
                   text-center text-sm text-slate-500
                   sm:flex-row sm:items-center sm:justify-between
                   sm:text-left"
        >

            <div>
                © {{ date('Y') }} Secure Desa
            </div>

            <div>
                Sistem Informasi Desa Berbasis Keamanan
            </div>

        </div>

    </footer>

</body>

</html>