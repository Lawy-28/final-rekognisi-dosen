<x-header></x-header>

<body class="bg-gray-100">
    <div class="min-h-screen flex items-center justify-center px-6 py-8 bg-gray-100">
        <div class="w-full bg-white rounded-3xl shadow-lg sm:max-w-md xl:p-0">
            <div class="p-6 space-y-4 md:space-y-6 sm:p-8">
                <a href="/" class="flex items-center mb-8 text-lg font-semibold text-gray-900 mt-4">
                    <!-- Heroicons login SVG -->
                    <svg xmlns="http://www.w3.org/2000/svg" class="w-8 h-8 mr-2" fill="none" viewBox="0 0 24 24"
                        stroke="currentColor">
                        <path stroke="currentColor" stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                            d="M16 12h4m-2 2v-4M4 18v-1a3 3 0 0 1 3-3h4a3 3 0 0 1 3 3v1a1 1 0 0 1-1 1H5a1 1 0 0 1-1-1Zm8-10a3 3 0 1 1-6 0 3 3 0 0 1 6 0Z" />
                    </svg>
                    Masuk dengan akun Anda
                </a>

                <form class="space-y-4 md:space-y-6" method="POST">
                    <div>
                        <label for="email" class="block mb-2 text-sm font-medium text-gray-900">
                            Email</label>
                        <input type="email" name="email" id="email"
                            class="bg-gray-100 border border-gray-400 text-gray-900 sm:text-sm rounded-lg focus:ring-teal-600 focus:border-teal-600 block w-full p-2.5"
                            placeholder="masukan email anda">
                        <p id="helpEmail" class="help is-hidden text-xs mt-2 text-red-400"></p>
                    </div>
                    <div>
                        <label for="password" class="block mb-2 text-sm font-medium text-gray-900">Password</label>
                        <div class="relative">
                            <input type="password" name="password" id="password" placeholder="Masukan password anda"
                                oninput="handlePasswordInput(this)"
                                onfocus="handlePasswordInput(this)"
                                class="bg-gray-100 border border-gray-400 text-gray-900 sm:text-sm rounded-lg focus:ring-[#48A6A7] focus:border-[#48A6A7] block w-full p-2.5 pr-10">
                            <button type="button" id="togglePasswordBtn" onclick="togglePasswordVisibility()"
                                class="hidden absolute inset-y-0 right-0 flex items-center pr-3 text-gray-700 hover:text-black focus:outline-none"
                                aria-label="Toggle password visibility">
                                <!-- Eye Open (persis sesuai referensi gambar: lengkungan atas dengan pupil di dasar) -->
                                <svg id="eyeIconOpen" class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24" xmlns="http://www.w3.org/2000/svg">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M3 14c2.5-5 5.5-7.5 9-7.5s6.5 2.5 9 7.5"></path>
                                    <circle cx="12" cy="13.5" r="2.5" fill="currentColor"></circle>
                                </svg>
                                <!-- Eye Closed / Slash saat password terlihat -->
                                <svg id="eyeIconClosed" class="w-5 h-5 hidden" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24" xmlns="http://www.w3.org/2000/svg">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M3 14c2.5-5 5.5-7.5 9-7.5s6.5 2.5 9 7.5"></path>
                                    <circle cx="12" cy="13.5" r="2.5" stroke="currentColor"></circle>
                                    <line x1="4" y1="4" x2="20" y2="20" stroke="currentColor" stroke-width="1.8" stroke-linecap="round"></line>
                                </svg>
                            </button>
                        </div>
                        <p id="helpPassword" class="help is-hidden text-xs mt-2 text-red-400"></p>
                    </div>
                    {{-- <div class="flex items-center justify-between">
                        <div class="flex items-start">
                            <div class="flex items-center h-5">
                                <input id="remember" aria-describedby="remember" type="checkbox"
                                    class="w-4 h-4 border border-gray-400 rounded bg-gray-100 focus:ring-3 focus:ring-[#48A6A7]">
                            </div>
                            <div class="ml-3 text-sm">
                                <label for="remember" class="text-gray-500">Ingat saya</label>
                            </div>
                        </div>
                        <a href="#" class="text-sm font-medium text-[#48A6A7] hover:underline">Lupa password?</a>
                    </div> --}}

                    <button type="button" onclick="login()"
                        class="text-white bg-[#48A6A7] hover:bg-[#006A71] py-2.5 px-4 rounded-2xl font-medium text-md w-full mt-4 mb-4">
                        Masuk
                    </button>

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
                            let email = $("#email").val();
                            let password = $("#password").val();
                    
                            if (email === "") {
                                $("#helpEmail")
                                    .text("Silahkan masukan email!")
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
                    
                            $.ajax({
                                type: "POST",
                                url: "{{ route('login.check') }}",
                                data: {
                                    _token: "{{ csrf_token() }}",
                                    email: email,
                                    password: password,
                                    remember: $('#remember').is(':checked')
                                },
                                success: function(response) {
                                    Swal.fire({
                                        icon: "success",
                                        title: "Berhasil",
                                        text: "Selamat anda berhasil login!",
                                        confirmButtonText: "Oke",
                                    }).then(() => {
                                        window.location.href = "/home";
                    
                                    });
                                },
                                error: function(xhr) {
                                    var errorResponse = JSON.parse(xhr.responseText);
                                    var errorMessage = errorResponse.message || 'Terjadi kesalahan. Silakan coba lagi.';
                                    Swal.fire({
                                        icon: "error",
                                        title: "Login Gagal!",
                                        text: "Pastikan email dan password telah sesuai!",
                                        confirmButtonText: "Oke",
                                    });
                                }
                            });
                        }
                    </script>

                </form>
            </div>
        </div>
    </div>

</body>

</html>
