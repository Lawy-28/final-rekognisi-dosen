<x-header></x-header>

<style>
    input::-ms-reveal,
    input::-ms-clear {
        display: none;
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

    /* Khusus Mobile (< 768px): Opsi 2 - Banner hijau ringkas di atas form, tanpa gambar */
    @media (max-width: 767.98px) {
        .login-banner {
            order: -1;
            padding: 1.25rem 1.5rem !important;
        }
        .login-banner-title-wrap {
            padding-top: 0 !important;
        }
        .login-banner-title {
            font-size: 1.15rem !important;
            line-height: 1.4 !important;
        }
        .login-banner-img {
            display: none !important;
        }
        .login-form-panel {
            padding: 1.5rem !important;
        }
    }
</style>

<body class="bg-gray-100 min-h-screen flex items-center justify-center p-4">
    <!-- Kontainer Card Dua Kolom di Tengah Layar -->
    <div class="w-full max-w-4xl bg-white rounded-3xl shadow-xl overflow-hidden grid grid-cols-1 md:grid-cols-2">
        
        <!-- Sisi Kiri: Form Login -->
        <div class="login-form-panel p-8 sm:p-12 flex flex-col justify-center bg-white">
            <!-- Judul Form dengan Ikon Profil -->
            <div class="flex items-center space-x-3 mb-6">
                <svg xmlns="http://www.w3.org/2000/svg" class="w-10 h-10 text-gray-800 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke="currentColor" stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                        d="M16 12h4m-2 2v-4M4 18v-1a3 3 0 0 1 3-3h4a3 3 0 0 1 3 3v1a1 1 0 0 1-1 1H5a1 1 0 0 1-1-1Zm8-10a3 3 0 1 1-6 0 3 3 0 0 1 6 0Z" />
                </svg>
                <h1 class="text-xl sm:text-2xl font-bold text-gray-900 tracking-tight leading-normal">Masuk dengan akun anda</h1>
            </div>

            <!-- Form -->
            <form class="space-y-4" method="POST" onsubmit="event.preventDefault(); login();">
                @csrf
                <div>
                    <label for="email" class="block mb-1.5 text-sm font-semibold text-gray-700">Username</label>
                    <input type="text" name="email" id="email"
                        class="w-full bg-gray-100 border border-gray-300 text-gray-900 text-sm rounded-lg px-4 py-3 placeholder-gray-400 focus:outline-none focus:ring-2 focus:ring-[#48A6A7] focus:bg-white transition"
                        placeholder="masukan email atau username anda">
                    <p id="helpEmail" class="help is-hidden text-xs mt-1 text-red-500"></p>
                </div>

                <div>
                    <label for="password" class="block mb-1.5 text-sm font-semibold text-gray-700">Password</label>
                    <div class="relative flex items-center">
                        <input type="password" name="password" id="password"
                            placeholder="masukan password anda"
                            oninput="handlePasswordInput(this)"
                            onfocus="handlePasswordInput(this)"
                            class="w-full bg-gray-100 border border-gray-300 text-gray-900 text-sm rounded-lg px-4 py-3 pr-10 placeholder-gray-400 focus:outline-none focus:ring-2 focus:ring-[#48A6A7] focus:bg-white transition">
                        <button type="button" id="togglePasswordBtn" onclick="togglePasswordVisibility()"
                            class="hidden absolute inset-y-0 right-0 pr-3 flex items-center cursor-pointer text-gray-400 hover:text-gray-600 focus:outline-none"
                            aria-label="Toggle password visibility">
                            <!-- Eye Open -->
                            <svg id="eyeIconOpen" class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24" xmlns="http://www.w3.org/2000/svg">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M3 14c2.5-5 5.5-7.5 9-7.5s6.5 2.5 9 7.5"></path>
                                <circle cx="12" cy="13.5" r="2.5" fill="currentColor"></circle>
                            </svg>
                            <!-- Eye Closed / Slash -->
                            <svg id="eyeIconClosed" class="w-5 h-5 hidden" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24" xmlns="http://www.w3.org/2000/svg">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M3 14c2.5-5 5.5-7.5 9-7.5s6.5 2.5 9 7.5"></path>
                                <circle cx="12" cy="13.5" r="2.5" stroke="currentColor"></circle>
                                <line x1="4" y1="4" x2="20" y2="20" stroke="currentColor" stroke-width="1.8" stroke-linecap="round"></line>
                            </svg>
                        </button>
                    </div>
                    <p id="helpPassword" class="help is-hidden text-xs mt-1 text-red-500"></p>
                </div>

                <div class="pt-2">
                    <button type="submit" id="btnLogin"
                        class="w-full flex items-center justify-center text-white bg-[#48A6A7] hover:bg-[#3d8c8d] active:bg-[#347879] font-bold rounded-xl text-base py-3 px-4 shadow-sm transition duration-200 cursor-pointer disabled:opacity-75 disabled:cursor-not-allowed">
                        <span id="btnLoginText">Login</span>
                    </button>
                </div>
            </form>
        </div>

        <!-- Sisi Kanan: Banner & Gambar -->
        <div class="login-banner bg-[#48A6A7] text-white p-8 sm:p-10 flex flex-col justify-between items-center text-left">
            <div class="login-banner-title-wrap w-full pt-4">
                <h2 class="login-banner-title text-2xl sm:text-3xl font-bold leading-snug tracking-normal text-white">
                    Kelola Data Rekognisi Dosen Secara Mudah &amp; Efisien
                </h2>
            </div>
            <div class="login-banner-img w-full flex justify-center items-end mt-8">
                <img src="{{ asset('assets/images/hero.png') }}" alt="Hero" class="w-full h-auto object-cover max-w-xs sm:max-w-sm">
            </div>
        </div>

    </div>

    <script>
        function handlePasswordInput(input) {
            const btn = document.getElementById("togglePasswordBtn");
            if (input.value.length > 0) {
                btn.classList.remove("hidden");
            } else {
                btn.classList.add("hidden");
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

            // Ubah tombol jadi Loading... dengan animasi titik bergerak
            const $btnLogin = $("#btnLogin");
            $btnLogin.prop("disabled", true).addClass("opacity-75 cursor-not-allowed");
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
                    // Kembalikan tombol ke semula jika login gagal
                    $btnLogin.prop("disabled", false).removeClass("opacity-75 cursor-not-allowed");
                    $btnLogin.html("Login");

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

                    Swal.fire({
                        icon: "error",
                        title: "Login Gagal!",
                        text: errorMessage,
                        confirmButtonText: "Coba Lagi",
                        confirmButtonColor: "#48A6A7",
                    });
                }
            });
        }
    </script>
</body>

</html>
