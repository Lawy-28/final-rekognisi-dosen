<x-header></x-header>

<style>
    input::-ms-reveal,
    input::-ms-clear {
        display: none;
    }

    body.login-page-body {
        margin: 0;
        min-height: 100vh;
        background-color: #ffffff;
        display: flex;
        align-items: center;
        justify-content: center;
        padding: 20px;
    }

    .login-card {
        width: 100%;
        max-width: 460px;
        min-height: 580px;
        background-color: #ffffff;
        border: 1px solid #e5e7eb;
        border-radius: 14px;
        box-shadow: 0 16px 40px -14px rgba(15, 23, 42, 0.14), 0 4px 10px -2px rgba(15, 23, 42, 0.06);
        padding: 44px 40px 48px 40px;
        box-sizing: border-box;
        display: flex;
        flex-direction: column;
        justify-content: center;
    }

    .login-logo-wrap {
        display: flex;
        justify-content: center;
        margin-bottom: 34px;
    }

    .login-logo-img {
        height: 82px;
        width: auto;
        max-width: 100%;
        object-fit: contain;
        display: block;
        user-select: none;
        -webkit-user-drag: none;
    }

    .login-heading {
        text-align: center;
        font-size: 24px;
        font-weight: 700;
        color: #1e293b;
        line-height: 1.35;
        letter-spacing: -0.015em;
        margin: 0 0 10px 0;
    }

    .login-subtitle {
        text-align: center;
        font-size: 14px;
        color: #64748b;
        line-height: 1.5;
        margin: 0 0 24px 0;
    }

    .login-error-alert {
        display: none;
        width: 100%;
        box-sizing: border-box;
        background-color: #FADBD8;
        border: 1px solid #F5C2C7;
        color: #842029;
        font-size: 13.5px;
        font-weight: 500;
        line-height: 1.45;
        padding: 13px 16px;
        border-radius: 7px;
        margin: 0 0 22px 0;
        text-align: left;
    }

    @keyframes loginErrorReveal {
        0% {
            opacity: 0;
            transform: translateY(-4px);
        }
        100% {
            opacity: 1;
            transform: translateY(0);
        }
    }

    .login-error-alert.is-visible {
        display: block;
        animation: loginErrorReveal 0.22s ease-out;
    }

    .login-input.is-invalid {
        border-color: #f87171;
    }

    .login-form {
        display: flex;
        flex-direction: column;
        gap: 18px;
    }

    .login-label {
        display: block;
        margin-bottom: 7px;
        font-size: 13.5px;
        font-weight: 600;
        color: #334155;
    }

    .login-input {
        width: 100%;
        box-sizing: border-box;
        background-color: #ffffff;
        border: 1px solid #cbd5e1;
        border-radius: 7px;
        padding: 12px 14px;
        font-size: 14px;
        color: #0f172a;
        outline: none;
        transition: border-color 0.15s ease, box-shadow 0.15s ease;
    }

    .login-input::placeholder {
        color: #94a3b8;
    }

    .login-input:focus {
        border-color: #48A6A7;
        box-shadow: 0 0 0 3px rgba(72, 166, 167, 0.16);
    }

    .login-input-password {
        padding-right: 40px;
    }

    .login-password-wrap {
        position: relative;
        display: flex;
        align-items: center;
    }

    .login-toggle-password {
        position: absolute;
        top: 0;
        bottom: 0;
        right: 0;
        width: 38px;
        display: flex;
        align-items: center;
        justify-content: center;
        background: transparent;
        border: none;
        color: #64748b;
        cursor: pointer;
        padding: 0;
        transition: color 0.15s ease;
    }

    .login-toggle-password:hover {
        color: #006A71;
    }

    .login-help {
        font-size: 12px;
        color: #ef4444;
        margin: 5px 0 0 0;
    }

    .login-help:empty {
        display: none;
    }

    .login-forgot-row {
        display: flex;
        justify-content: flex-end;
        margin-top: -2px;
    }

    .login-forgot-link {
        font-size: 12.5px;
        font-weight: 600;
        color: #006A71;
        text-decoration: none;
        transition: color 0.15s ease;
    }

    .login-forgot-link:hover {
        color: #48A6A7;
        text-decoration: underline;
    }

    .login-submit-btn {
        width: 100%;
        height: 46px;
        margin-top: 8px;
        display: flex;
        align-items: center;
        justify-content: center;
        border: none;
        border-radius: 7px;
        background-color: #48A6A7;
        color: #ffffff;
        font-size: 15px;
        font-weight: 600;
        cursor: pointer;
        box-shadow: 0 1px 2px rgba(15, 23, 42, 0.08);
        transition: background-color 0.15s ease, opacity 0.15s ease;
    }

    .login-submit-btn:hover {
        background-color: #3d8c8d;
    }

    .login-submit-btn:active {
        background-color: #006A71;
    }

    .login-submit-btn:disabled {
        opacity: 0.75;
        cursor: not-allowed;
    }

    @media (max-width: 480px) {
        .login-card {
            min-height: auto;
            padding: 32px 22px 28px 22px;
            border-radius: 12px;
        }
        .login-logo-wrap {
            margin-bottom: 28px;
        }
    }

    @keyframes loadingDots {
        0% { content: ''; }
        25% { content: '.'; }
        50% { content: '..'; }
        75%, 100% { content: '...'; }
    }

    .loading-dots::after {
        content: '';
        display: inline-block;
        animation: loadingDots 1.2s infinite steps(1, end);
        width: 18px;
        text-align: left;
    }

    /* Modern Login Success SweetAlert2 Modal */
    @keyframes loginSwalEnter {
        from {
            opacity: 0;
            transform: scale(0.94) translateY(6px);
        }
        to {
            opacity: 1;
            transform: scale(1) translateY(0);
        }
    }

    @keyframes loginSwalLeave {
        from {
            opacity: 1;
            transform: scale(1);
        }
        to {
            opacity: 0;
            transform: scale(0.97);
        }
    }

    @keyframes loginIconPop {
        0% {
            opacity: 0;
            transform: scale(0.75);
        }
        70% {
            opacity: 1;
            transform: scale(1.06);
        }
        100% {
            opacity: 1;
            transform: scale(1);
        }
    }

    @keyframes loginCheckDraw {
        from {
            stroke-dashoffset: 36;
        }
        to {
            stroke-dashoffset: 0;
        }
    }

    .login-success-swal-popup {
        border-radius: 20px !important;
        padding: 28px 24px 24px 24px !important;
        background: #ffffff !important;
        box-shadow: 0 24px 48px -12px rgba(15, 23, 42, 0.24) !important;
        border: 1px solid #f1f5f9 !important;
        overflow: hidden !important;
    }

    .login-success-swal-show {
        animation: loginSwalEnter 0.24s cubic-bezier(0.16, 1, 0.3, 1) forwards !important;
    }

    .login-success-swal-hide {
        animation: loginSwalLeave 0.18s ease-in forwards !important;
    }

    .login-success-icon-wrap {
        width: 68px;
        height: 68px;
        margin: 0 auto 16px auto;
        border-radius: 9999px;
        background-color: #ECFDF5;
        box-shadow: 0 0 0 8px rgba(16, 185, 129, 0.1);
        display: flex;
        align-items: center;
        justify-content: center;
        animation: loginIconPop 0.38s cubic-bezier(0.16, 1, 0.3, 1) forwards;
    }

    .login-success-check-path {
        stroke-dasharray: 36;
        stroke-dashoffset: 0;
        animation: loginCheckDraw 0.42s ease-out 0.12s both;
    }

    .login-success-title {
        font-size: 20px;
        font-weight: 700;
        color: #0f172a;
        margin: 0 0 8px 0;
        line-height: 1.3;
        letter-spacing: -0.01em;
    }

    .login-success-message {
        font-size: 14px;
        color: #64748b;
        margin: 0;
        line-height: 1.55;
    }

    .login-success-swal-progress {
        height: 4px !important;
        background: linear-gradient(90deg, #006A71 0%, #48A6A7 100%) !important;
    }

    @media (prefers-reduced-motion: reduce) {
        .login-success-swal-show,
        .login-success-swal-hide,
        .login-success-icon-wrap,
        .login-success-check-path {
            animation: none !important;
        }
    }
</style>

<body class="login-page-body" style="background-color: #ffffff;">
    <!-- Card Login Ringkas di Tengah Layar -->
    <div class="login-card">
        <!-- Logo Universitas YARSI -->
        <div class="login-logo-wrap">
            <img src="{{ asset('assets/images/logo-yarsi.jpg') }}" alt="Universitas YARSI" class="login-logo-img">
        </div>

        <!-- Judul & Subjudul -->
        <h1 class="login-heading">
            Selamat Datang di<br>Rekognisi Dosen YARSI
        </h1>
        <p class="login-subtitle">
            Masukkan detail akun Anda untuk masuk
        </p>

        <!-- Peringatan Login Gagal Inline -->
        <div id="loginErrorAlert" class="login-error-alert" role="alert" aria-live="polite"></div>

        <!-- Form Login -->
        <form class="login-form" method="POST" onsubmit="event.preventDefault(); login();">
            @csrf
            <div>
                <label for="email" class="login-label">Username</label>
                <input type="text" name="email" id="email" autocomplete="username"
                    oninput="hideLoginError()"
                    class="login-input"
                    placeholder="Masukkan username atau email">
                <p id="helpEmail" class="help is-hidden login-help"></p>
            </div>

            <div>
                <label for="password" class="login-label">Password</label>
                <div class="login-password-wrap">
                    <input type="password" name="password" id="password" autocomplete="current-password"
                        placeholder="Masukkan password"
                        oninput="handlePasswordInput(this); hideLoginError();"
                        class="login-input login-input-password">
                    <button type="button" id="togglePasswordBtn" onclick="togglePasswordVisibility()"
                        class="login-toggle-password"
                        aria-label="Tampilkan atau sembunyikan password">
                        <!-- Eye Open -->
                        <svg id="eyeIconOpen" width="18" height="18" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24" xmlns="http://www.w3.org/2000/svg">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"></path>
                            <circle cx="12" cy="12" r="3" stroke="currentColor"></circle>
                        </svg>
                        <!-- Eye Closed / Slash -->
                        <svg id="eyeIconClosed" width="18" height="18" class="hidden" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24" xmlns="http://www.w3.org/2000/svg">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M3 3l18 18"></path>
                            <path stroke-linecap="round" stroke-linejoin="round" d="M10.584 10.587a2 2 0 002.828 2.826"></path>
                            <path stroke-linecap="round" stroke-linejoin="round" d="M9.363 5.365A9.466 9.466 0 0112 5c4.478 0 8.268 2.943 9.542 7a10.05 10.05 0 01-1.557 2.888M6.228 6.228A10.45 10.45 0 002.458 12c1.274 4.057 5.064 7 9.542 7 1.482 0 2.893-.306 4.172-.858"></path>
                        </svg>
                    </button>
                </div>
                <p id="helpPassword" class="help is-hidden login-help"></p>
            </div>

            <div class="login-forgot-row">
                <a href="https://www.yarsi.ac.id/ganti-password-akun-yarsi"
                   target="_blank"
                   rel="noopener noreferrer"
                   class="login-forgot-link">
                    Lupa password?
                </a>
            </div>

            <button type="submit" id="btnLogin" class="login-submit-btn">
                <span id="btnLoginText">Login</span>
            </button>
        </form>
    </div>

    <script>
        const LOGIN_ERROR_FLASH_KEY = "rekognisi_login_error_flash";

        function showLoginError(message) {
            const alertBox = document.getElementById("loginErrorAlert");
            if (!alertBox) return;
            alertBox.textContent = message;
            alertBox.classList.add("is-visible");
            const passwordEl = document.getElementById("password");
            if (passwordEl) {
                passwordEl.classList.add("is-invalid");
            }
        }

        function hideLoginError() {
            const alertBox = document.getElementById("loginErrorAlert");
            if (alertBox) {
                alertBox.textContent = "";
                alertBox.classList.remove("is-visible");
            }
            const passwordEl = document.getElementById("password");
            if (passwordEl) {
                passwordEl.classList.remove("is-invalid");
            }
        }

        document.addEventListener("DOMContentLoaded", function() {
            try {
                const rawFlash = sessionStorage.getItem(LOGIN_ERROR_FLASH_KEY);
                if (rawFlash) {
                    sessionStorage.removeItem(LOGIN_ERROR_FLASH_KEY);
                    const flash = JSON.parse(rawFlash);
                    if (flash && flash.email) {
                        const emailEl = document.getElementById("email");
                        if (emailEl) {
                            emailEl.value = flash.email;
                        }
                    }
                    if (flash && flash.message) {
                        showLoginError(flash.message);
                    }
                    const passwordEl = document.getElementById("password");
                    if (passwordEl) {
                        passwordEl.value = "";
                        passwordEl.focus();
                    }
                }
            } catch (e) {}
        });

        function handlePasswordInput(input) {
            if (input.value.length === 0) {
                input.type = "password";
                document.getElementById("eyeIconOpen").classList.remove("hidden");
                document.getElementById("eyeIconClosed").classList.add("hidden");
            }
        }

        function togglePasswordVisibility() {
            const passwordInput = document.getElementById("password");
            const eyeOpen = document.getElementById("eyeIconOpen");
            const eyeClosed = document.getElementById("eyeIconClosed");

            if (passwordInput.type === "password") {
                passwordInput.type = "text";
                eyeOpen.classList.add("hidden");
                eyeClosed.classList.remove("hidden");
            } else {
                passwordInput.type = "password";
                eyeOpen.classList.remove("hidden");
                eyeClosed.classList.add("hidden");
            }
        }

        window.login = function() {
            let email = $("#email").val().trim();
            let password = $("#password").val();

            if (email === "") {
                $("#helpEmail")
                    .text("Silahkan masukan username atau email!")
                    .removeClass("is-safe")
                    .addClass("is-danger");
                $("#email").focus();
                return;
            } else {
                $("#helpEmail").text("").removeClass("is-safe").addClass("is-danger");
            }

            if (password === "") {
                $("#helpPassword")
                    .text("Silahkan masukan password!")
                    .removeClass("is-safe")
                    .addClass("is-danger");
                $("#password").focus();
                return;
            } else {
                $("#helpPassword").text("").removeClass("is-safe").addClass("is-danger");
            }

            hideLoginError();

            // Ubah tombol jadi Loading... dengan animasi titik bergerak
            const $btnLogin = $("#btnLogin");
            $btnLogin.prop("disabled", true);
            $btnLogin.html(`<span>Loading<span class="loading-dots"></span></span>`);

            $.ajax({
                type: "POST",
                url: "{{ route('login.check') }}",
                data: {
                    _token: "{{ csrf_token() }}",
                    email: email,
                    password: password
                },
                success: function(response) {
                    const redirectTarget = (response && response.redirect) ? response.redirect : "{{ route('home') }}";
                    let hasRedirected = false;

                    Swal.fire({
                        html: `
                            <div style="text-align: center; padding: 4px 4px 6px 4px;">
                                <div class="login-success-icon-wrap" aria-hidden="true">
                                    <svg width="32" height="32" viewBox="0 0 24 24" fill="none" stroke="#10B981" stroke-width="2.6" stroke-linecap="round" stroke-linejoin="round">
                                        <path class="login-success-check-path" d="M5 13l4 4L19 7" />
                                    </svg>
                                </div>
                                <h2 class="login-success-title">Login Berhasil!</h2>
                                <p class="login-success-message">Selamat datang kembali. Anda berhasil masuk ke sistem.</p>
                            </div>
                        `,
                        width: "min(92vw, 400px)",
                        backdrop: "rgba(15, 23, 42, 0.48)",
                        showConfirmButton: false,
                        showCancelButton: false,
                        allowOutsideClick: false,
                        allowEscapeKey: false,
                        timer: 1000,
                        timerProgressBar: true,
                        customClass: {
                            popup: "login-success-swal-popup",
                            timerProgressBar: "login-success-swal-progress",
                        },
                        showClass: {
                            popup: "login-success-swal-show",
                        },
                        hideClass: {
                            popup: "login-success-swal-hide",
                        },
                    }).then(() => {
                        if (!hasRedirected) {
                            hasRedirected = true;
                            window.location.href = redirectTarget;
                        }
                    });
                },
                error: function(xhr) {
                    var errorResponse = {};
                    try {
                        errorResponse = JSON.parse(xhr.responseText);
                    } catch (e) {}

                    var errorMessage = 'Username atau password salah.';
                    if (errorResponse.message && !errorResponse.message.toLowerCase().includes('credentials do not match')) {
                        errorMessage = errorResponse.message;
                    } else if (errorResponse.errors && errorResponse.errors.email) {
                        errorMessage = errorResponse.errors.email[0];
                        if (errorMessage.toLowerCase().includes('credentials do not match')) {
                            errorMessage = 'Username atau password salah.';
                        }
                    }

                    try {
                        sessionStorage.setItem(LOGIN_ERROR_FLASH_KEY, JSON.stringify({
                            email: email,
                            message: errorMessage,
                        }));
                        window.location.reload();
                        return;
                    } catch (e) {
                        // Fallback jika sessionStorage tidak tersedia
                        $btnLogin.prop("disabled", false);
                        $btnLogin.html("Login");
                        showLoginError(errorMessage);
                        $("#password").val("").focus();
                    }
                }
            });
        }
    </script>
</body>

</html>
