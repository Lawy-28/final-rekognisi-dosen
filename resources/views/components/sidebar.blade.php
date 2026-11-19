<style>
    .w-56 { width: 14rem !important; }
    @media (min-width: 640px) {
        .sm\:ml-56 { margin-left: 14rem !important; }
    }
    @media (max-width: 639.98px) {
        #separator-sidebar:not(.w-56) {
            width: 0 !important;
        }
    }
</style>

<!-- Tombol hamburger hanya untuk mobile -->
<button aria-controls="separator-sidebar"
    type="button"
    class="inline-flex items-center p-2 mt-2 ms-3 text-sm text-gray-700 rounded-lg sm:hidden focus:outline-none focus:ring-2 focus:ring-gray-200"
    @click="sidebarOpen = !sidebarOpen; if (window.innerWidth >= 640) localStorage.setItem('sidebarOpen', sidebarOpen)">
    <span class="sr-only">Open sidebar</span>
    <svg class="w-8 h-8" aria-hidden="true" fill="currentColor" viewBox="0 0 20 20" xmlns="http://www.w3.org/2000/svg">
        <path clip-rule="evenodd" fill-rule="evenodd"
            d="M2 4.75A.75.75 0 012.75 4h14.5a.75.75 0 010 1.5H2.75A.75.75 0 012 4.75zm0 10.5a.75.75 0 01.75-.75h7.5a.75.75 0 010 1.5h-7.5a.75.75 0 01-.75-.75zM2 10a.75.75 0 01.75-.75h14.5a.75.75 0 010 1.5H2.75A.75.75 0 012 10z">
        </path>
    </svg>
</button>

<!-- Sidebar -->
<aside id="separator-sidebar"
    x-init="if (window.innerWidth < 640) { sidebarOpen = false; }"
    :class="sidebarOpen ? 'w-56' : 'w-0 md:w-16'"
    class="fixed top-0 left-0 z-40 h-screen transition-all duration-300 bg-gray-100 sm:translate-x-0 overflow-hidden"
    aria-label="Sidebar">

    <!-- Tombol toggle sidebar -->
    <div
        class="flex items-center justify-between px-3 py-4 border-b border-gray-400 border-opacity-100">
        <a href="#" class="flex items-center">
            <!-- Tulisan ini hanya tampil saat sidebar terbuka -->
            <span class="self-center text-lg font-bold whitespace-nowrap text-[#006A71] px-1" x-show="sidebarOpen"
                x-transition>Rekognisi Dosen</span>
        </a>
        <div class="flex justify-end py-2">
            <button @click="sidebarOpen = !sidebarOpen; if (window.innerWidth >= 640) localStorage.setItem('sidebarOpen', sidebarOpen)" class="p-2 rounded-lg hover:bg-white hover:shadow-xl">
                <svg class="w-6 h-6 text-gray-900 hover:text-[#006A71]" fill="none" stroke="currentColor"
                    stroke-width="2" viewBox="0 0 24 24">
                    <path stroke="currentColor" stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                        d="m6 10 1.99994 1.9999-1.99994 2M11 5v14m-7 0h16c.5523 0 1-.4477 1-1V6c0-.55228-.4477-1-1-1H4c-.55228 0-1 .44772-1 1v12c0 .5523.44772 1 1 1Z" />
                </svg>
            </button>
        </div>
    </div>


    <!-- Menu sidebar -->
    <div class="h-full px-2 py-4 overflow-y-auto">
        <ul class="space-y-5 font-medium pb-4" @click="if (window.innerWidth < 640 && $event.target.closest('.sidebar-link')) { sidebarOpen = false; }">
            <li>
                <a href="/home"
                    class="sidebar-link relative group flex items-center p-2 text-gray-900 rounded-lg font-semibold text-sm hover:bg-white hover:shadow-xl group">
                    <div
                        class="shrink-0 flex items-center justify-center w-8 h-8 bg-white rounded-lg shadow-lg group-hover:bg-[#006A71]">
                        <svg class="w-4 h-4 text-[#006A71] transition duration-75 group-hover:text-white"
                            xmlns="http://www.w3.org/2000/svg" fill="currentColor" viewBox="0 0 22 21">
                            <path
                                d="M16.975 11H10V4.025a1 1 0 0 0-1.066-.998 8.5 8.5 0 1 0 9.039 9.039.999.999 0 0 0-1-1.066h.002Z" />
                            <path
                                d="M12.5 0c-.157 0-.311.01-.565.027A1 1 0 0 0 11 1.02V10h8.975a1 1 0 0 0 1-.935c.013-.188.028-.374.028-.565A8.51 8.51 0 0 0 12.5 0Z" />
                        </svg>
                    </div>
                    <span class="ms-3" x-show="sidebarOpen" x-transition>Dashboard</span>
                </a>
            </li>

            <li>
                <a href="/kelola-dosen"
                    class="sidebar-link flex items-center p-2 text-gray-900 rounded-lg font-semibold text-sm hover:bg-white hover:shadow-xl group">
                    <div
                        class="shrink-0 flex items-center justify-center w-8 h-8 bg-white rounded-lg shadow-lg group-hover:bg-[#006A71]">
                        <svg class="w-4 h-4 text-[#006A71] transition duration-75 group-hover:text-white"
                            xmlns="http://www.w3.org/2000/svg" fill="currentColor" viewBox="0 0 22 21">
                            <path fill-rule="evenodd"
                                d="M12 6a3.5 3.5 0 1 0 0 7 3.5 3.5 0 0 0 0-7Zm-1.5 8a4 4 0 0 0-4 4 2 2 0 0 0 2 2h7a2 2 0 0 0 2-2 4 4 0 0 0-4-4h-3Zm6.82-3.096a5.51 5.51 0 0 0-2.797-6.293 3.5 3.5 0 1 1 2.796 6.292ZM19.5 18h.5a2 2 0 0 0 2-2 4 4 0 0 0-4-4h-1.1a5.503 5.503 0 0 1-.471.762A5.998 5.998 0 0 1 19.5 18ZM4 7.5a3.5 3.5 0 0 1 5.477-2.889 5.5 5.5 0 0 0-2.796 6.293A3.501 3.501 0 0 1 4 7.5ZM7.1 12H6a4 4 0 0 0-4 4 2 2 0 0 0 2 2h.5a5.998 5.998 0 0 1 3.071-5.238A5.505 5.505 0 0 1 7.1 12Z"
                                clip-rule="evenodd" />
                        </svg>
                    </div>
                    <span class="ms-3" x-show="sidebarOpen" x-transition>Dosen</span>
                </a>
            </li>

            @if (Auth::user()->role !== 'penanggung_jawab')
            <li>
                <a href="{{ route('rekognisi.dosen.hub') }}"
                    class="sidebar-link flex items-center p-2 text-gray-900 rounded-lg font-semibold text-sm hover:bg-white hover:shadow-xl group {{ request()->routeIs('rekognisi.dosen.*') || request()->is('rekognisi-dosen*') || request()->is('penghargaan*') || request()->is('detail-penghargaan*') || request()->is('sertifikasi*') || request()->is('detail-sertifikasi*') || request()->is('anggota-profesi*') || request()->is('detail-anggota-profesi*') || request()->is('visiting-lecture*') || request()->is('detail-visiting-lecture*') ? 'bg-[#48A6A7] text-white shadow-xl' : '' }}">
                    <div
                        class="shrink-0 flex items-center justify-center w-8 h-8 bg-white rounded-lg shadow-lg group-hover:bg-[#006A71]">
                        <svg class="w-4 h-4 text-[#006A71] transition duration-75 group-hover:text-white"
                            xmlns="http://www.w3.org/2000/svg" fill="currentColor" viewBox="0 0 22 21">
                            <path
                                d="M6 16v-3h.375a.626.626 0 0 1 .625.626v1.749a.626.626 0 0 1-.626.625H6Zm6-2.5a.5.5 0 1 1 1 0v2a.5.5 0 0 1-1 0v-2Z" />
                            <path fill-rule="evenodd"
                                d="M11 7V2h7a2 2 0 0 1 2 2v5h1a1 1 0 0 1 1 1v9a1 1 0 0 1-1 1h-1a2 2 0 0 1-2 2H6a2 2 0 0 1-2-2H3a1 1 0 0 1-1-1v-9a1 1 0 0 1 1-1h6a2 2 0 0 0 2-2Zm7.683 6.006 1.335-.024-.037-2-1.327.024a2.647 2.647 0 0 0-2.636 2.647v1.706a2.647 2.647 0 0 0 2.647 2.647H20v-2h-1.335a.647.647 0 0 1-.647-.647v-1.706a.647.647 0 0 1 .647-.647h.018ZM5 11a1 1 0 0 0-1 1v5a1 1 0 0 0 1 1h1.376A2.626 2.626 0 0 0 9 15.375v-1.75A2.626 2.626 0 0 0 6.375 11H5Zm7.5 0a2.5 2.5 0 0 0-2.5 2.5v2a2.5 2.5 0 0 0 5 0v-2a2.5 2.5 0 0 0-2.5-2.5Z"
                                clip-rule="evenodd" />
                            <path d="M9 7V2.221a2 2 0 0 0-.5.365L4.586 6.5a2 2 0 0 0-.365.5H9Z" />
                        </svg>
                    </div>
                    <span class="ms-3" x-show="sidebarOpen" x-transition>Rekognisi Dosen</span>
                </a>
            </li>

            <li>
                <a href="{{ route('rekognisi-lainnya.index') }}"
                    class="sidebar-link flex items-center p-2 text-gray-900 rounded-lg font-semibold text-sm hover:bg-white hover:shadow-xl group {{ request()->routeIs('rekognisi-lainnya*') || request()->is('rekognisi-lainnya*') ? 'bg-[#48A6A7] text-white shadow-xl' : '' }}">
                    <div
                        class="shrink-0 flex items-center justify-center w-8 h-8 bg-white rounded-lg shadow-lg group-hover:bg-[#006A71]">
                        <svg class="w-4 h-4 text-[#006A71] transition duration-75 group-hover:text-white"
                            xmlns="http://www.w3.org/2000/svg" fill="currentColor" viewBox="0 0 24 24">
                            <path fill-rule="evenodd"
                                d="M9 2.221V7H4.221a2 2 0 0 1 .365-.5L8.5 2.586A2 2 0 0 1 9 2.22ZM11 2v5a2 2 0 0 1-2 2H4v11a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V4a2 2 0 0 0-2-2h-7ZM8 16a1 1 0 0 1 1-1h6a1 1 0 1 1 0 2H9a1 1 0 0 1-1-1Zm1-5a1 1 0 1 0 0 2h6a1 1 0 1 0 0-2H9Z"
                                clip-rule="evenodd" />
                        </svg>
                    </div>
                    <span class="ms-3" x-show="sidebarOpen" x-transition>Rekognisi Lainnya</span>
                </a>
            </li>

            <li>
                <a href="/sumber-daya"
                    class="sidebar-link flex items-center p-2 text-gray-900 rounded-lg font-semibold text-sm hover:bg-white hover:shadow-xl group">
                    <div
                        class="shrink-0 flex items-center justify-center w-8 h-8 bg-white rounded-lg shadow-lg group-hover:bg-[#006A71]">
                        <svg class="w-4 h-4 text-[#006A71] transition duration-75 group-hover:text-white"
                            xmlns="http://www.w3.org/2000/svg" fill="currentColor" viewBox="0 0 22 21">
                            <path fill-rule="evenodd"
                                d="M7 9v6a4 4 0 0 0 4 4h4a2 2 0 0 1-2 2H6a2 2 0 0 1-2-2V9a2 2 0 0 1 2-2h1v2Z"
                                clip-rule="evenodd" />
                            <path fill-rule="evenodd"
                                d="M13 3.054V7H9.2a2 2 0 0 1 .281-.432l2.46-2.87A2 2 0 0 1 13 3.054ZM15 3v4a2 2 0 0 1-2 2H9v6a2 2 0 0 0 2 2h7a2 2 0 0 0 2-2V5a2 2 0 0 0-2-2h-3Z"
                                clip-rule="evenodd" />
                        </svg>
                    </div>
                    <span class="ms-3" x-show="sidebarOpen" x-transition>Sumber Daya</span>
                </a>
            </li>
            @endif

            @if (Auth::user()->role == 'admin')
                <li>
                    <a href="/visi-misi"
                        class="sidebar-link flex items-center p-2 text-gray-900 rounded-lg font-semibold text-sm hover:bg-white hover:shadow-xl group">
                        <div
                            class="shrink-0 flex items-center justify-center w-8 h-8 bg-white rounded-lg shadow-lg group-hover:bg-[#006A71]">
                            <svg class="w-4 h-4 text-[#006A71] transition duration-75 group-hover:text-white"
                                xmlns="http://www.w3.org/2000/svg" fill="currentColor" viewBox="0 0 22 21">
                                <path stroke="currentColor" stroke-linecap="round" stroke-width="2"
                                    d="M3 21h18M4 18h16M6 10v8m4-8v8m4-8v8m4-8v8M4 9.5v-.955a1 1 0 0 1 .458-.84l7-4.52a1 1 0 0 1 1.084 0l7 4.52a1 1 0 0 1 .458.84V9.5a.5.5 0 0 1-.5.5h-15a.5.5 0 0 1-.5-.5Z" />
                            </svg>
                        </div>
                        <span class="ms-3" x-show="sidebarOpen" x-transition>Visi Misi</span>
                    </a>
                </li>
            @endif
        </ul>
    </div>
</aside>

<script>
    $(document).ready(function() {
        $(".sidebar-link").on("click", function() {
            $(".sidebar-link").removeClass("bg-[#48A6A7] text-white shadow-xl hover:text-gray-900");
            $(this).addClass("bg-[#48A6A7] text-white shadow-xl hover:text-gray-900");
        });

        let currentUrl = window.location.pathname;
        $(".sidebar-link").each(function() {
            let linkHref = $(this).attr("href");
            if (!linkHref) return;
            // Exact match, OR prefix match for sub-pages (avoid matching '/' or '/home' against everything)
            let isExact = linkHref === currentUrl;
            let isPrefix = linkHref !== '/' && linkHref !== '/home' && currentUrl.startsWith(linkHref + '/');
            if (isExact || isPrefix) {
                $(this).addClass("bg-[#48A6A7] text-white shadow-xl hover:text-gray-900");
            }
        });

        // Monitor Sesi Aktif (Single Session Limit):
        // Otomatis disconnect jika akun login di browser atau perangkat lain.
        let sessionDisconnected = false;
        let sessionCheckTimer = setInterval(function() {
            if (window._isLoggingOut || sessionDisconnected) return;

            $.ajax({
                url: "{{ route('session.status') }}",
                type: "GET",
                cache: false,
                error: function(xhr) {
                    if (window._isLoggingOut || sessionDisconnected) return;
                    if (xhr.status === 401) {
                        sessionDisconnected = true;
                        clearInterval(sessionCheckTimer);
                        let msg = (xhr.responseJSON && xhr.responseJSON.message)
                            ? xhr.responseJSON.message
                            : "Sesi Anda telah berakhir karena akun ini login di perangkat atau browser lain.";

                        Swal.fire({
                            icon: "warning",
                            title: "Sesi Berakhir",
                            text: msg,
                            confirmButtonText: "Login Kembali",
                            confirmButtonColor: "#48A6A7",
                            allowOutsideClick: false,
                            allowEscapeKey: false,
                        }).then(function() {
                            window.location.href = "{{ route('login') }}";
                        });
                    }
                }
            });
        }, 4000);
    });
</script>
