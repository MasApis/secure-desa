
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="color-scheme" content="light">
    <title>Masuk — Secure Desa</title>

    @vite(['resources/css/app.css', 'resources/js/app.js'])

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">

    <style>
        :root {
            font-family: 'Inter', sans-serif;
            color: #172b25;
            background: #f5f7f5;
        }

        * { box-sizing: border-box; }

        body {
            margin: 0;
            min-height: 100vh;
            background:
                radial-gradient(ellipse at 12% 10%, rgba(219, 234, 223, .6), transparent 38%),
                #f5f7f5;
        }

        .topbar {
            height: 76px;
            display: flex;
            align-items: center;
            justify-content: space-between;
            padding: 0 clamp(22px, 6vw, 88px);
            border-bottom: 1px solid #e7ebe7;
            background: rgba(255,255,255,.88);
        }

        .brand {
            display: flex;
            align-items: center;
            gap: 12px;
            text-decoration: none;
            color: inherit;
        }

        .brand-icon {
            width: 43px;
            height: 43px;
            display: grid;
            place-items: center;
            border-radius: 13px;
            background: #174b37;
            color: white;
        }

        .brand-name {
            font-size: 17px;
            font-weight: 800;
            letter-spacing: -.5px;
        }

        .brand-subtitle {
            margin-top: 3px;
            color: #718078;
            font-size: 11px;
        }

        .top-label {
            color: #66766d;
            font-size: 12px;
            font-weight: 600;
        }

        .page {
            width: min(1100px, calc(100% - 44px));
            min-height: calc(100vh - 76px);
            margin: auto;
            display: grid;
            grid-template-columns: 1.05fr .95fr;
            align-items: center;
            gap: clamp(36px, 7vw, 94px);
            padding: 56px 0;
        }

        .intro {
            padding: 12px 0;
        }

        .eyebrow {
            display: inline-flex;
            align-items: center;
            gap: 9px;
            color: #276449;
            font-size: 11px;
            font-weight: 800;
            letter-spacing: 1.7px;
            text-transform: uppercase;
        }

        .eyebrow::before {
            content: "";
            width: 23px;
            height: 2px;
            background: #4d8b68;
        }

        .intro h1 {
            max-width: 500px;
            margin: 24px 0 18px;
            font-size: clamp(36px, 4.4vw, 55px);
            font-weight: 800;
            letter-spacing: -2.6px;
            line-height: 1.12;
        }

        .intro h1 span { color: #27704d; }

        .intro-copy {
            max-width: 430px;
            margin: 0;
            color: #6c7971;
            font-size: 14px;
            line-height: 1.9;
        }

        .features {
            display: grid;
            gap: 17px;
            margin-top: 35px;
        }

        .feature {
            display: flex;
            align-items: center;
            gap: 13px;
            color: #3c5045;
            font-size: 13px;
            font-weight: 600;
        }

        .feature-icon {
            width: 36px;
            height: 36px;
            display: grid;
            place-items: center;
            flex-shrink: 0;
            border: 1px solid #dce8de;
            border-radius: 11px;
            background: #fff;
            color: #28704c;
        }

        .login-card {
            width: 100%;
            padding: clamp(26px, 3.5vw, 42px);
            border: 1px solid #e7ebe7;
            border-radius: 22px;
            background: #fff;
            box-shadow: 0 20px 65px rgba(24, 51, 35, .07);
        }

        .card-mark {
            width: 46px;
            height: 46px;
            display: grid;
            place-items: center;
            border-radius: 14px;
            background: #edf5ee;
            color: #1d6343;
        }

        .login-card h2 {
            margin: 23px 0 8px;
            font-size: 25px;
            font-weight: 800;
            letter-spacing: -.8px;
        }

        .card-description {
            margin: 0 0 28px;
            color: #78847c;
            font-size: 13px;
            line-height: 1.8;
        }

        .field { margin-top: 20px; }

        .field label {
            display: block;
            margin-bottom: 9px;
            color: #2a3c31;
            font-size: 12px;
            font-weight: 700;
        }

        .field input {
            width: 100%;
            height: 49px;
            padding: 0 15px;
            border: 1px solid #dce4dd;
            border-radius: 10px;
            outline: none;
            background: #fff;
            color: #172b25;
            font: inherit;
            font-size: 13px;
            transition: border-color .18s, box-shadow .18s;
        }

        .field input::placeholder { color: #a0aaa3; }

        .field input:hover { border-color: #aabdaf; }

        .field input:focus {
            border-color: #347653;
            box-shadow: 0 0 0 4px rgba(52, 118, 83, .12);
        }

        .field-error {
            margin-top: 7px;
            color: #b42318;
            font-size: 12px;
        }

        .submit {
            width: 100%;
            min-height: 49px;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 10px;
            margin-top: 27px;
            border: 0;
            border-radius: 10px;
            background: #1c6243;
            color: white;
            font: inherit;
            font-size: 13px;
            font-weight: 700;
            cursor: pointer;
            transition: background .18s, transform .18s;
        }

        .submit:hover { background: #174e36; }
        .submit:active { transform: translateY(1px); }

        .submit:focus-visible {
            outline: 3px solid #83b798;
            outline-offset: 3px;
        }

        .notice {
            display: flex;
            align-items: flex-start;
            gap: 11px;
            margin-top: 24px;
            padding: 14px;
            border: 1px solid #e8eee8;
            border-radius: 11px;
            background: #f8faf8;
            color: #6d7a71;
            font-size: 11px;
            line-height: 1.8;
        }

        .notice svg {
            flex-shrink: 0;
            margin-top: 1px;
            color: #347653;
        }

        .alert {
            display: flex;
            gap: 11px;
            margin-top: 20px;
            padding: 14px;
            border: 1px solid;
            border-radius: 11px;
            font-size: 12px;
            line-height: 1.7;
        }

        .alert-error {
            border-color: #f1c8c5;
            background: #fff6f5;
            color: #9e2922;
        }

        .alert-success {
            border-color: #cce7d2;
            background: #f0faf2;
            color: #205d39;
        }

        .alert strong { display: block; margin-bottom: 3px; }
        .alert ul { margin: 5px 0 0; padding-left: 17px; }
        .alert p { margin: 0; }

        .footer {
            margin-top: 25px;
            color: #98a39b;
            font-size: 11px;
            text-align: center;
        }

        @media (max-width: 760px) {
            .topbar { height: 68px; padding: 0 22px; }
            .top-label { display: none; }

            .page {
                width: min(460px, calc(100% - 32px));
                min-height: auto;
                grid-template-columns: 1fr;
                gap: 26px;
                padding: 35px 0 28px;
            }

            .intro { padding: 0 2px; }
            .intro h1 {
                margin: 15px 0 10px;
                font-size: 31px;
                letter-spacing: -1.4px;
            }

            .intro-copy { font-size: 12px; line-height: 1.8; }
            .features { display: none; }
            .login-card { padding: 27px 23px; border-radius: 18px; }
            .login-card h2 { margin-top: 18px; font-size: 23px; }
            .card-description { margin-bottom: 23px; }
            .footer { margin-top: 21px; }
        }

        @media (prefers-reduced-motion: reduce) {
            *, *::before, *::after {
                scroll-behavior: auto !important;
                transition-duration: .01ms !important;
                animation-duration: .01ms !important;
            }
        }
    </style>
</head>

<body>
    <header class="topbar">
        <a class="brand" href="{{ route('login') }}" aria-label="Secure Desa - halaman masuk">
            <span class="brand-icon" aria-hidden="true">
                <svg width="25" height="25" viewBox="0 0 24 24" fill="none"
                     stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round">
                    <path d="M3 21h18M5 21V9l7-5 7 5v12M9 21v-7h6v7"/>
                    <path d="M8 10h.01M12 10h.01M16 10h.01"/>
                </svg>
            </span>
            <span>
                <span class="brand-name">Secure Desa</span>
                <span class="brand-subtitle" style="display:block">Portal Administrasi Desa</span>
            </span>
        </a>

        <span class="top-label">Portal layanan administrasi</span>
    </header>

    <main class="page">
        <section class="intro" aria-labelledby="intro-heading">
            <p class="eyebrow">Layanan digital desa</p>

            <h1 id="intro-heading">
                Administrasi desa,<br>
                <span>lebih tertata.</span>
            </h1>

            <p class="intro-copy">
                Kelola informasi warga dan layanan administrasi melalui satu
                portal yang terstruktur. Masuk menggunakan akun Anda untuk
                melanjutkan aktivitas.
            </p>

            <div class="features">
                <div class="feature">
                    <span class="feature-icon" aria-hidden="true">
                        <svg width="19" height="19" viewBox="0 0 24 24" fill="none"
                             stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                            <path d="M12 3l7 4v5c0 4.5-3 7.8-7 9-4-1.2-7-4.5-7-9V7l7-4z"/>
                            <path d="m9 12 2 2 4-4"/>
                        </svg>
                    </span>
                    Akses akun dengan kontrol keamanan
                </div>

                <div class="feature">
                    <span class="feature-icon" aria-hidden="true">
                        <svg width="19" height="19" viewBox="0 0 24 24" fill="none"
                             stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                            <rect x="4" y="4" width="16" height="16" rx="3"/>
                            <path d="M8 9h8M8 13h8M8 17h5"/>
                        </svg>
                    </span>
                    Informasi tersusun dalam satu sistem
                </div>

                <div class="feature">
                    <span class="feature-icon" aria-hidden="true">
                        <svg width="19" height="19" viewBox="0 0 24 24" fill="none"
                             stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                            <rect x="3" y="5" width="18" height="14" rx="2"/>
                            <path d="M8 21h8M12 19v2"/>
                        </svg>
                    </span>
                    Tampilan nyaman di desktop dan ponsel
                </div>
            </div>
        </section>

        <section class="login-card" aria-labelledby="login-heading">
            <div class="card-mark" aria-hidden="true">
                <svg width="24" height="24" viewBox="0 0 24 24" fill="none"
                     stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                    <rect x="5" y="10" width="14" height="11" rx="2"/>
                    <path d="M8 10V7a4 4 0 0 1 8 0v3"/>
                    <path d="M12 14v3"/>
                </svg>
            </div>

            <h2 id="login-heading">Selamat datang.</h2>
            <p class="card-description">
                Masuk ke akun Secure Desa Anda untuk melanjutkan.
            </p>

            @if ($errors->any())
                @php
                    $isRateLimited = collect($errors->all())
                        ->contains(fn ($error) => str_contains(
                            strtolower($error),
                            'terlalu banyak percobaan login'
                        ));
                @endphp

                <div class="alert alert-error" role="alert" aria-live="assertive">
                    <svg width="20" height="20" viewBox="0 0 24 24" fill="none"
                         stroke="currentColor" stroke-width="1.8" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round"
                              d="M12 9v3.5M12 16h.01M10.3 3.8l-7 12.1A1.5 1.5 0 004.6 18h14.8a1.5 1.5 0 001.3-2.1l-7-12.1a1.5 1.5 0 00-2.6 0z"/>
                    </svg>
                    <div>
                        <strong>{{ $isRateLimited ? 'Akses login dibatasi sementara' : 'Periksa kembali data Anda' }}</strong>
                        @if ($isRateLimited)
                            <p>Sistem mendeteksi terlalu banyak percobaan login yang gagal. Silakan tunggu sebelum mencoba kembali.</p>
                        @endif
                        <ul>
                            @foreach ($errors->all() as $error)
                                <li>{{ $error }}</li>
                            @endforeach
                        </ul>
                    </div>
                </div>
            @endif

            @if (session('success'))
                <div class="alert alert-success" role="status" aria-live="polite">
                    <svg width="20" height="20" viewBox="0 0 24 24" fill="none"
                         stroke="currentColor" stroke-width="2" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="m5 12 4 4L19 7"/>
                    </svg>
                    <p>{{ session('success') }}</p>
                </div>
            @endif

            <form method="POST" action="{{ route('login.process') }}">
                @csrf

                <div class="field">
                    <label for="username">Username</label>
                    <input
                        id="username"
                        name="username"
                        type="text"
                        value="{{ old('username') }}"
                        autocomplete="username"
                        autofocus
                        required
                        placeholder="Masukkan username"
                        aria-describedby="username-error"
                        @error('username') aria-invalid="true" @enderror
                    >
                    @error('username')
                        <p class="field-error" id="username-error">{{ $message }}</p>
                    @enderror
                </div>

                <div class="field">
                    <label for="password">Password</label>
                    <input
                        id="password"
                        name="password"
                        type="password"
                        autocomplete="current-password"
                        required
                        placeholder="Masukkan password"
                        aria-describedby="password-error"
                        @error('password') aria-invalid="true" @enderror
                    >
                    @error('password')
                        <p class="field-error" id="password-error">{{ $message }}</p>
                    @enderror
                </div>

                <button class="submit" type="submit">
                    Masuk ke sistem
                    <svg width="17" height="17" viewBox="0 0 24 24" fill="none"
                         stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"
                         aria-hidden="true">
                        <path d="M5 12h14M13 6l6 6-6 6"/>
                    </svg>
                </button>
            </form>

            <div class="notice">
                <svg width="18" height="18" viewBox="0 0 24 24" fill="none"
                     stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"
                     aria-hidden="true">
                    <path d="M12 3l7 4v5c0 4.5-3 7.8-7 9-4-1.2-7-4.5-7-9V7l7-4z"/>
                </svg>
                <span>
                    Jaga kerahasiaan username dan password Anda. Jika menggunakan
                    perangkat bersama, pastikan keluar dari sistem setelah selesai.
                </span>
            </div>

            <p class="footer">Secure Desa &copy; {{ date('Y') }}</p>
        </section>
    </main>
</body>
</html>
