<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login — Lab Komputer UKRI</title>
    <style>
        * {
            box-sizing: border-box;
            margin: 0;
            padding: 0;
        }

        html, body {
            height: 100%;
            width: 100%;
            font-family: ui-sans-serif, system-ui, -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, sans-serif;
            overflow: hidden;
        }

        .login-bg {
            min-height: 100vh;
            width: 100%;
            background-image: linear-gradient(rgba(75, 85, 99, 0.56), rgba(75, 85, 99, 0.56)), url("{{ asset('image/bg-ukri.jpg') }}");
            background-size: cover;
            background-position: center;
            background-repeat: no-repeat;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 1.5rem;
        }

        .login-container {
            width: 100%;
            max-width: 24rem;
            display: flex;
            flex-direction: column;
            align-items: center;
        }

        .login-logo {
            height: 5rem;
            width: auto;
            margin-bottom: 0.75rem;
            object-fit: contain;
            filter: drop-shadow(0 2px 6px rgba(0, 0, 0, 0.45));
        }

        .login-title {
            font-size: 1.5rem;
            font-weight: 700;
            color: #ffffff;
            text-align: center;
            margin-bottom: 1.5rem;
            text-shadow: 0 1px 4px rgba(0, 0, 0, 0.8);
        }

        .login-form {
            width: 100%;
            display: flex;
            flex-direction: column;
            gap: 1rem;
        }

        .field-group {
            display: flex;
            flex-direction: column;
            gap: 0.375rem;
        }

        .field-label {
            font-size: 0.875rem;
            font-weight: 600;
            color: #ffffff;
            text-shadow: 0 1px 4px rgba(0, 0, 0, 0.8);
        }

        .field-input {
            width: 100%;
            height: 2.625rem;
            padding: 0 0.875rem;
            font-size: 0.9375rem;
            color: #111827;
            background-color: #ffffff;
            border: 1px solid #d1d5db;
            border-radius: 0.5rem;
            outline: none;
            box-shadow: 0 2px 6px rgba(0, 0, 0, 0.15);
            transition: border-color 150ms ease, box-shadow 150ms ease;
        }

        .field-input:focus {
            border-color: #dc2626;
            box-shadow: 0 0 0 3px rgba(220, 38, 38, 0.35);
        }

        .password-wrapper {
            position: relative;
            width: 100%;
            height: 2.625rem;
            display: flex;
            align-items: center;
            background-color: #ffffff;
            border: 1px solid #d1d5db;
            border-radius: 0.5rem;
            box-shadow: 0 2px 6px rgba(0, 0, 0, 0.15);
            overflow: hidden;
            transition: border-color 150ms ease, box-shadow 150ms ease;
        }

        .password-wrapper:focus-within {
            border-color: #dc2626;
            box-shadow: 0 0 0 3px rgba(220, 38, 38, 0.35);
        }

        .password-input {
            flex: 1;
            min-width: 0;
            height: 100%;
            padding: 0 0.875rem;
            font-size: 0.9375rem;
            color: #111827;
            background: transparent;
            border: none;
            outline: none;
        }

        .password-toggle-btn {
            width: 2.75rem;
            height: 100%;
            border: none;
            border-left: 1px solid #e5e7eb;
            background-color: #ffffff;
            color: #9ca3af;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            cursor: pointer;
            flex-shrink: 0;
            transition: color 150ms ease, background-color 150ms ease;
        }

        .password-toggle-btn:hover {
            color: #4b5563;
            background-color: #f9fafb;
        }

        .password-toggle-btn svg {
            width: 1.25rem;
            height: 1.25rem;
        }

        .remember-row {
            display: flex;
            align-items: center;
            gap: 0.5rem;
            margin-top: 0.125rem;
        }

        .remember-checkbox {
            appearance: none;
            -webkit-appearance: none;
            width: 1rem;
            height: 1rem;
            accent-color: #971010;
            cursor: pointer;
            border: 1.5px solid #d1d5db;
            border-radius: 0.3125rem;
            background-color: #ffffff;
            display: inline-grid;
            place-content: center;
        }

        .remember-checkbox:checked {
            background-color: #971010;
            border-color: #971010;
        }

        .remember-checkbox:checked::before {
            content: "";
            width: 0.5rem;
            height: 0.5rem;
            clip-path: polygon(14% 44%, 0 65%, 50% 100%, 100% 16%, 80% 0%, 43% 62%);
            background-color: #ffffff;
        }

        .remember-label {
            font-size: 0.875rem;
            color: #ffffff;
            cursor: pointer;
            text-shadow: 0 1px 4px rgba(0, 0, 0, 0.8);
        }

        .submit-btn {
            margin-top: 0.5rem;
            width: 100%;
            height: 2.75rem;
            border: none;
            border-radius: 0.5rem;
            background-color: #dc2626;
            color: #ffffff;
            font-size: 0.9375rem;
            font-weight: 600;
            cursor: pointer;
            box-shadow: 0 4px 10px rgba(0, 0, 0, 0.25);
            transition: background-color 150ms ease;
        }

        .submit-btn:hover {
            background-color: #971010;
        }

        .error-box {
            width: 100%;
            margin-bottom: 1rem;
            padding: 0.625rem 0.875rem;
            border-radius: 0.5rem;
            background-color: rgba(153, 27, 27, 0.9);
            color: #ffffff;
            font-size: 0.8125rem;
            border: 1px solid rgba(254, 202, 202, 0.4);
        }
    </style>
</head>
<body>
    <div class="login-bg">
        <div class="login-container">
            @if (file_exists(public_path('image/ukri_logo.png')))
                <img src="{{ asset('image/ukri_logo.png') }}" alt="Logo UKRI" class="login-logo">
            @endif

            <h1 class="login-title">Lab Komputer UKRI</h1>

            @if ($errors->any())
                <div class="error-box">
                    {{ $errors->first() }}
                </div>
            @endif

            <form method="POST" action="{{ route('login.submit') }}" class="login-form">
                @csrf

                <div class="field-group">
                    <label for="identifier" class="field-label">NIM / NIDN / Email</label>
                    <input
                        id="identifier"
                        type="text"
                        name="identifier"
                        value="{{ old('identifier') }}"
                        required
                        autofocus
                        autocomplete="username"
                        placeholder="Masukkan NIM, NIDN, atau Email"
                        class="field-input"
                    >
                </div>

                <div class="field-group">
                    <label for="password" class="field-label">Password</label>
                    <div class="password-wrapper">
                        <input
                            id="password"
                            type="password"
                            name="password"
                            required
                            autocomplete="current-password"
                            placeholder="Masukkan password"
                            class="password-input"
                        >
                        <button
                            type="button"
                            id="togglePassword"
                            class="password-toggle-btn"
                            aria-label="Tampilkan atau sembunyikan password"
                            title="Tampilkan / Sembunyikan Password"
                        >
                            {{-- Ikon mata terbuka --}}
                            <svg id="iconEyeOpen" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="currentColor">
                                <path d="M12 15a3 3 0 1 0 0-6 3 3 0 0 0 0 6Z" />
                                <path fill-rule="evenodd" d="M1.323 11.447C2.811 6.976 7.028 3.75 12.001 3.75c4.97 0 9.185 3.223 10.675 7.69.12.362.12.752 0 1.113-1.487 4.471-5.705 7.697-10.677 7.697-4.97 0-9.186-3.223-10.675-7.69a1.762 1.762 0 0 1 0-1.113ZM17.25 12a5.25 5.25 0 1 1-10.5 0 5.25 5.25 0 0 1 10.5 0Z" clip-rule="evenodd" />
                            </svg>
                            {{-- Ikon mata tertutup (saat password terlihat) --}}
                            <svg id="iconEyeClosed" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="currentColor" style="display: none;">
                                <path d="M3.53 2.47a.75.75 0 0 0-1.06 1.06l18 18a.75.75 0 1 0 1.06-1.06l-18-18ZM22.676 12.553a11.249 11.249 0 0 1-2.631 4.31l-3.099-3.099a5.25 5.25 0 0 0-6.71-6.71L7.759 4.577a11.217 11.217 0 0 1 4.242-.827c4.97 0 9.185 3.223 10.675 7.69.12.362.12.752 0 1.113Z" />
                                <path d="M15.75 12c0 .18-.013.357-.037.53l-4.244-4.243A3.75 3.75 0 0 1 15.75 12ZM12.53 15.713l-4.243-4.244a3.75 3.75 0 0 0 4.244 4.243Z" />
                                <path d="M6.75 12c0-.619.107-1.213.304-1.764l-3.1-3.1a11.25 11.25 0 0 0-2.63 4.31c-.12.362-.12.752 0 1.114 1.489 4.467 5.704 7.69 10.675 7.69 1.5 0 2.933-.294 4.242-.827l-2.477-2.477A5.25 5.25 0 0 1 6.75 12Z" />
                            </svg>
                        </button>
                    </div>
                </div>

                <div class="remember-row">
                    <input
                        id="remember"
                        type="checkbox"
                        name="remember"
                        value="1"
                        @checked(old('remember'))
                        class="remember-checkbox"
                    >
                    <label for="remember" class="remember-label">Remember me</label>
                </div>

                <button type="submit" class="submit-btn">
                    Masuk
                </button>
            </form>
        </div>
    </div>

    <script>
        document.addEventListener("DOMContentLoaded", () => {
            const toggleBtn = document.getElementById("togglePassword");
            const passwordInput = document.getElementById("password");
            const eyeOpen = document.getElementById("iconEyeOpen");
            const eyeClosed = document.getElementById("iconEyeClosed");

            if (toggleBtn && passwordInput && eyeOpen && eyeClosed) {
                toggleBtn.addEventListener("click", () => {
                    const isPassword = passwordInput.getAttribute("type") === "password";
                    passwordInput.setAttribute("type", isPassword ? "text" : "password");
                    eyeOpen.style.display = isPassword ? "none" : "block";
                    eyeClosed.style.display = isPassword ? "block" : "none";
                });
            }
        });
    </script>
</body>
</html>