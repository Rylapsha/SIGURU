<!DOCTYPE html>
<html lang="id" class="auth-page">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="stylesheet" href="https://fonts.googleapis.com/css?family=Poppins:300,400,500,600,700">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">

    <title>Login - Direktori Guru SMP Negeri 2 Purwakarta</title>

    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: Arial, Helvetica, sans-serif;
            min-height: 100vh;
            background: #eef6ff;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 30px;
            color: #1e293b;
        }

        .login-container {
            width: 100%;
            max-width: 1180px;
            min-height: 680px;
            display: grid;
            grid-template-columns: 1.05fr 0.95fr;
            background: #ffffff;
            border-radius: 24px;
            overflow: hidden;
            box-shadow: 0 20px 50px rgba(30, 64, 175, 0.15);
        }

        /* =========================
           PANEL KIRI
        ========================= */

        .school-panel {
            position: relative;
            min-height: 680px;
            background-image: linear-gradient(135deg,
                rgba(13, 18, 58, 0.88),
                rgba(40, 44, 124, 0.76)),
            url('{{ asset(' images/sekolah.jpg') }}');
            background-size: cover;
            background-position: center;
            color: #ffffff;
            padding: 50px;
            display: flex;
            flex-direction: column;
            justify-content: space-between;
        }

        .school-content {
            position: relative;
            z-index: 2;
        }

        .school-logo-area {
            display: flex;
            align-items: center;
            gap: 16px;
            margin-bottom: 45px;
        }

        .school-logo {
            width: 72px;
            height: 72px;
            object-fit: contain;
            background: #ffffff;
            border-radius: 16px;
            padding: 6px;
        }

        .school-name {
            font-size: 17px;
            font-weight: 700;
            line-height: 1.4;
        }

        .school-location {
            font-size: 13px;
            opacity: 0.85;
            margin-top: 4px;
        }

        .welcome-title {
            font-size: 40px;
            line-height: 1.2;
            font-weight: 700;
            margin-bottom: 20px;
            max-width: 520px;
        }

        .welcome-description {
            font-size: 16px;
            line-height: 1.8;
            max-width: 500px;
            color: rgba(255, 255, 255, 0.92);
        }

        .slogan {
            display: flex;
            align-items: center;
            width: 100%;
            max-width: 500px;
            height: 46px;
            margin-top: 28px;
            padding: 0 14px;
            border: 1px solid rgba(255, 255, 255, 0.35);
            border-radius: 12px;
            font-size: 14px;
            background: rgba(255, 255, 255, 0.10);
            gap: 12px;
        }

        .slogan strong {
            flex: 0 0 auto;
            font-size: 16px;
            font-weight: 700;
            white-space: nowrap;
        }

        .slogan>span:first-of-type {
            flex: 0 0 auto;
            color: rgba(255, 255, 255, 0.75);
        }

        .slogan-marquee {
            flex: 1;
            min-width: 0;
            overflow: hidden;
            white-space: nowrap;
        }

        .slogan-track {
            display: flex;
            width: max-content;
            animation: slogan-scroll 24s linear infinite;
        }

        .slogan-track>span {
            flex: 0 0 auto;
            padding-right: 28px;
        }

        @keyframes slogan-scroll {
            to {
                transform: translateX(-50%);
            }
        }

        .school-address {
            position: relative;
            z-index: 2;
            font-size: 13px;
            line-height: 1.7;
            color: rgba(255, 255, 255, 0.85);
            max-width: 450px;
        }

        /* =========================
           PANEL KANAN
        ========================= */

        .form-panel {
            padding: 60px 65px;
            display: flex;
            align-items: center;
            justify-content: center;
            background: #ffffff;
        }

        .form-wrapper {
            width: 100%;
            max-width: 410px;
        }

        .form-logo {
            width: 64px;
            height: 64px;
            object-fit: contain;
            margin-bottom: 24px;
        }

        .form-title {
            font-size: 30px;
            font-weight: 700;
            color: #0f3b73;
            margin-bottom: 10px;
        }

        .form-description {
            font-size: 14px;
            line-height: 1.7;
            color: #64748b;
            margin-bottom: 32px;
        }

        .form-group {
            margin-bottom: 20px;
        }

        .form-label {
            display: block;
            font-size: 14px;
            font-weight: 600;
            color: #334155;
            margin-bottom: 8px;
        }

        .input-wrapper {
            position: relative;
        }

        .form-input {
            width: 100%;
            height: 52px;
            padding: 0 16px;
            border: 1px solid #cbd5e1;
            border-radius: 12px;
            background: #f8fafc;
            color: #1e293b;
            font-size: 14px;
            outline: none;
            transition: 0.2s ease;
        }

        .form-input:focus {
            border-color: #2563eb;
            background: #ffffff;
            box-shadow: 0 0 0 4px rgba(37, 99, 235, 0.10);
        }

        .password-input {
            padding-right: 52px;
        }

        input[type="password"]::-ms-reveal,
        input[type="password"]::-ms-clear {
            display: none;
        }

        .toggle-password {
            position: absolute;
            right: 14px;
            top: 50%;
            transform: translateY(-50%);
            border: none;
            background: transparent;
            cursor: pointer;
            color: #64748b;
            font-size: 13px;
            padding: 5px;
        }

        .toggle-password:hover {
            color: #2563eb;
        }

        .form-options {
            display: flex;
            justify-content: space-between;
            align-items: center;
            gap: 10px;
            margin: 5px 0 25px;
            font-size: 13px;
        }

        .remember {
            display: flex;
            align-items: center;
            gap: 8px;
            color: #475569;
            cursor: pointer;
        }

        .remember input {
            width: 16px;
            height: 16px;
            accent-color: #2563eb;
            cursor: pointer;
        }

        .forgot-password {
            color: #2563eb;
            text-decoration: none;
            font-weight: 600;
        }

        .forgot-password:hover {
            text-decoration: underline;
        }

        .login-button {
            width: 100%;
            height: 52px;
            border: none;
            border-radius: 12px;
            background: #2563eb;
            color: #ffffff;
            font-size: 15px;
            font-weight: 700;
            cursor: pointer;
            transition: 0.2s ease;
            box-shadow: 0 8px 20px rgba(37, 99, 235, 0.20);
        }

        .login-button:hover {
            background: #1d4ed8;
            transform: translateY(-1px);
            box-shadow: 0 10px 24px rgba(37, 99, 235, 0.25);
        }

        .divider {
            display: flex;
            align-items: center;
            gap: 14px;
            margin: 27px 0;
            color: #94a3b8;
            font-size: 13px;
        }

        .divider::before,
        .divider::after {
            content: "";
            flex: 1;
            height: 1px;
            background: #e2e8f0;
        }

        .register-button {
            width: 100%;
            height: 50px;
            border: 1px solid #bfdbfe;
            border-radius: 12px;
            background: #eff6ff;
            color: #2563eb;
            font-size: 14px;
            font-weight: 700;
            cursor: pointer;
            transition: 0.2s ease;
        }

        .register-button:hover {
            background: #dbeafe;
        }

        .register-button:disabled {
            cursor: not-allowed;
            opacity: 0.65;
        }

        .registered-note {
            text-align: center;
            font-size: 12px;
            line-height: 1.6;
            color: #94a3b8;
            margin-top: 20px;
        }

        .footer-text {
            text-align: center;
            margin-top: 25px;
            font-size: 11px;
            color: #cbd5e1;
        }

        /* =========================
           RESPONSIVE
        ========================= */

        @media (max-width: 900px) {
            body {
                padding: 20px;
            }

            .login-container {
                grid-template-columns: 1fr;
                max-width: 620px;
            }

            .school-panel {
                min-height: 450px;
                padding: 40px;
            }

            .welcome-title {
                font-size: 34px;
            }

            .form-panel {
                padding: 50px 40px;
            }
        }

        @media (max-width: 600px) {
            body {
                padding: 0;
                background: #ffffff;
            }

            .login-container {
                min-height: 100vh;
                border-radius: 0;
                box-shadow: none;
            }

            .school-panel {
                min-height: 400px;
                padding: 30px 25px;
            }

            .school-logo-area {
                margin-bottom: 30px;
            }

            .school-logo {
                width: 58px;
                height: 58px;
            }

            .school-name {
                font-size: 14px;
            }

            .welcome-title {
                font-size: 28px;
            }

            .welcome-description {
                font-size: 14px;
                line-height: 1.7;
            }

            .slogan {
                font-size: 12px;
            }

            .slogan strong {
                font-size: 14px;
            }

            .school-address {
                font-size: 11px;
            }

            .form-panel {
                padding: 40px 25px;
            }

            .form-title {
                font-size: 25px;
            }

            .form-options {
                align-items: flex-start;
                flex-direction: column;
            }

            .forgot-password {
                margin-left: 24px;
            }
        }
    </style>
    @include('layouts.partials.design-system-styles')
</head>

<body class="auth-page">

    <div class="login-container">

        <!-- =========================
             PANEL KIRI
        ========================== -->
        <section class="school-panel">

            <div class="school-content">

                <div class="school-logo-area">

                    <img
                        src="{{ asset('asset/img/logo.png') }}"
                        alt="Logo SMP Negeri 2 Purwakarta"
                        class="school-logo">

                    <div>
                        <div class="school-name">
                            Siguru - Sistem Informasi Direktori Guru
                        </div>

                        <div class="school-location">
                            SMP NEGERI 2 PURWAKARTA
                        </div>
                    </div>

                </div>

                <h1 class="welcome-title">
                    Selamat Datang di Sistem Informasi Direktori Guru (Siguru)
                </h1>

                <div class="slogan">
                    <strong>CEKAS</strong>
                    <span aria-hidden="true">|</span>
                    <span class="slogan-marquee">
                        <span class="slogan-track">
                            <span>Cerdas • Edukatif • Kreatif • Amanah • Sigap</span>
                            <span aria-hidden="true">Cerdas • Edukatif • Kreatif • Amanah • Sigap</span>
                        </span>
                    </span>
                </div>

            </div>

            <div class="school-address">
                SMP Negeri 2 Purwakarta<br>
                Purwakarta, Jawa Barat, Indonesia
            </div>

        </section>


        <!-- =========================
             PANEL KANAN
        ========================== -->
        <section class="form-panel">

            <div class="form-wrapper">


                <h2 class="form-title">
                    Masuk ke Akun Anda
                </h2>

                <p class="form-description">
                    Silakan masuk menggunakan akun yang telah
                    terdaftar untuk mengakses Direktori Guru.
                </p>

                @if ($errors->any())
                <div style="
        background: #fef2f2;
        color: #b91c1c;
        border: 1px solid #3b0000;
        border-radius: 10px;
        padding: 12px 14px;
        margin-bottom: 20px;
        font-size: 13px;">
                    {{ $errors->first() }}
                </div>
                @endif

                @if (session('activation_success'))
                <div style="
        background: #f0fdf4;
        color: #166534;
        border: 1px solid #bbf7d0;
        border-radius: 10px;
        padding: 12px 14px;
        margin-bottom: 20px;
        font-size: 13px;">
                    {{ session('activation_success') }}
                </div>
                @endif

                <!--
                    Tahap ini hanya tampilan frontend.
                    Backend login belum dibuat.
                -->
                <form method="POST" action="{{ route('login.process') }}">

                    @csrf

                    @if (session('success'))
                    <div role="status" style="background:#f0fdf4;border:1px solid #bbf7d0;color:#166534;border-radius:10px;padding:12px 14px;margin-bottom:20px;font-size:13px;">
                        {{ session('success') }}
                    </div>
                    @endif

                    <div class="form-group">

                        <label for="username" class="form-label">
                            Username
                        </label>

                        <input
                            type="text"
                            id="nip"
                            name="nip"
                            class="form-input"
                            placeholder="Masukkan username"
                            value="{{ old('nip') }}"
                            autocomplete="username"
                            required>

                    </div>


                    <div class="form-group">

                        <label for="password" class="form-label">
                            Password
                        </label>

                        <div class="input-wrapper">

                            <input
                                type="password"
                                id="password"
                                name="password"
                                class="form-input password-input"
                                placeholder="Masukkan password"
                                autocomplete="current-password"
                                required>

                            <button
                                type="button"
                                class="toggle-password"
                                onclick="togglePassword()"
                                aria-label="Tampilkan password">
                                <i id="eyeIcon" class="bi bi-eye-slash-fill"></i>
                            </button>

                        </div>

                    </div>


                    <div class="form-options">

                        <label class="remember">

                            <input
                                type="checkbox"
                                name="remember"
                                id="remember">

                            <span>Ingat Saya</span>

                        </label>

                    </div>


                    <button
                        type="submit"
                        class="login-button">
                        Masuk
                    </button>

                </form>

                <p style="text-align: center; margin-top: 18px; font-size: 13px; color: #64748b;">
                    Belum memiliki akun?
                    <a href="{{ route('guru.activation.create') }}" class="forgot-password">Aktivasi Akun</a>
                </p>

                <p class="footer-text">
                    © {{ date('Y') }} SMP Negeri 2 Purwakarta
                </p>

            </div>

        </section>

    </div>

    <script>
        function togglePassword() {
            const password = document.getElementById("password");
            const icon = document.getElementById("eyeIcon");

            if (password.type === "password") {
                password.type = "text";
                icon.classList.remove("bi-eye-slash-fill");
                icon.classList.add("bi-eye-fill");
            } else {
                password.type = "password";
                icon.classList.remove("bi-eye-fill");
                icon.classList.add("bi-eye-slash-fill");
            }
        }

        const loginForm = document.querySelector('form');
        const nipInput = document.getElementById('nip');
        const rememberCheckbox = document.getElementById('remember');

        // Saat halaman login dibuka
        const savedNip = localStorage.getItem('remembered_nip');

        if (savedNip) {
            nipInput.value = savedNip;
            rememberCheckbox.checked = true;
        }

        // Saat form login dikirim
        loginForm.addEventListener('submit', function() {
            if (rememberCheckbox.checked) {
                localStorage.setItem('remembered_nip', nipInput.value);
            } else {
                localStorage.removeItem('remembered_nip');
            }
        });
    </script>

</body>

</html>
