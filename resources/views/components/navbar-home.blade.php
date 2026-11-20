<!DOCTYPE html>
<html lang="en" class="h-full bg-gray-100">
  <head>
    <meta charset="UTF-8" />
    <script src="https://cdn.tailwindcss.com"></script>
    <title>Navbar Landing Page</title>
    <style>
      html, body {
        overflow-x: clip;
      }
      .scrolled-navbar {
        background: linear-gradient(to right, #48A6A7, #5F9AB8);
      }
      .scrolled-menu {
        background: linear-gradient(to right, #48A6A7, #5F9AB8);
      }
    </style>
  </head>
  <body class="h-full pt-[80px]">
    <nav id="navbar" class="fixed top-0 left-0 w-full z-50 h-[80px] bg-[#F8FAFC] shadow transition-all duration-500 ease-in-out">
      <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
        <div class="flex h-16 items-center justify-between">
          <div id="logo-text" class="scroll-text flex-shrink-0 text-[#1E293B] text-2xl font-semibold transition-colors duration-500">
            Rekognisi Dosen FTI
          </div>

          <!-- Desktop menu -->
          <div class="hidden sm:flex sm:items-center sm:space-x-4 ml-auto">
            <a href="/#hero" class="scroll-text nav-link rounded-lg px-3 py-2 text-sm font-medium text-[#1E293B] hover:bg-[#48A6A7] hover:text-white transition-colors duration-500">Beranda</a>
            <a href="/#tentang" class="scroll-text nav-link rounded-lg px-3 py-2 text-sm font-medium text-[#1E293B] hover:bg-[#48A6A7] hover:text-white transition-colors duration-500">Tentang</a>
            <a href="/#visi-misi" class="scroll-text nav-link rounded-lg px-3 py-2 text-sm font-medium text-[#1E293B] hover:bg-[#48A6A7] hover:text-white transition-colors duration-500">Visi-Misi</a>
            <a href="/#fitur" class="scroll-text nav-link rounded-lg px-3 py-2 text-sm font-medium text-[#1E293B] hover:bg-[#48A6A7] hover:text-white transition-colors duration-500">Fitur</a>
            <a href="/#statistik" class="scroll-text nav-link rounded-lg px-3 py-2 text-sm font-medium text-[#1E293B] hover:bg-[#48A6A7] hover:text-white transition-colors duration-500">Statistik</a>

            <div class="relative">
              <button onclick="toggleDropdown()" class="scroll-text flex items-center px-3 py-2 text-sm font-medium text-[#1E293B] hover:bg-[#48A6A7] hover:text-white rounded-lg focus:outline-none transition-colors duration-500">
                Rekognisi
                <svg id="arrow-icon" class="ml-1 h-4 w-4 transition-transform duration-300" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2">
                  <path stroke-linecap="round" stroke-linejoin="round" d="M9 5l7 7-7 7" />
                </svg>
              </button>
              <div id="dropdown-menu" class="hidden absolute right-0 p-4 w-72 origin-top-right space-y-1 rounded-lg bg-[#F8FAFC] shadow-lg ring-1 ring-[#48A6A7] z-20 max-h-[80vh] overflow-y-auto transition-all duration-300 ease-in-out">
                <a href="/daftar-rekognisi" class="block px-4 py-2 text-sm text-[#1E293B] hover:bg-[#48A6A7] hover:text-white rounded-lg">Daftar Rekognisi Dosen</a>
                <a href="/publikasi" class="block px-4 py-2 text-sm text-[#1E293B] hover:bg-[#48A6A7] hover:text-white rounded-lg">Publikasi Dosen</a>
                <a href="/hki" class="block px-4 py-2 text-sm text-[#1E293B] hover:bg-[#48A6A7] hover:text-white rounded-lg">Hak Kekayaan Intelektual Dosen</a>
                <a href="/pengabdian" class="block px-4 py-2 text-sm text-[#1E293B] hover:bg-[#48A6A7] hover:text-white rounded-lg">Pengabdian Dosen</a>
                <a href="/penelitian" class="block px-4 py-2 text-sm text-[#1E293B] hover:bg-[#48A6A7] hover:text-white rounded-lg">Penelitian Dosen</a>
                <a href="/daftar-penghargaan" class="block px-4 py-2 text-sm text-[#1E293B] hover:bg-[#48A6A7] hover:text-white rounded-lg">Penghargaan Dosen</a>
                <a href="/daftar-sertifikasi" class="block px-4 py-2 text-sm text-[#1E293B] hover:bg-[#48A6A7] hover:text-white rounded-lg">Sertifikasi Dosen</a>
                <a href="/daftar-visiting-lecture" class="block px-4 py-2 text-sm text-[#1E293B] hover:bg-[#48A6A7] hover:text-white rounded-lg">Visiting Lecture Dosen</a>
                <a href="/daftar-anggota-profesi" class="block px-4 py-2 text-sm text-[#1E293B] hover:bg-[#48A6A7] hover:text-white rounded-lg">Anggota Profesi Dosen</a>
                <a href="/daftar-rekognisi-lainnya" class="block px-4 py-2 text-sm text-[#1E293B] hover:bg-[#48A6A7] hover:text-white rounded-lg">Rekognisi Lainnya Dosen</a>
              </div>
            </div>

            <a href="/login" class="scroll-text nav-link rounded-lg px-6 py-2 text-sm font-medium border-2 border-white text-white bg-[#48A6A7] hover:bg-white hover:border-2 hover:border-[#48A6A7] hover:text-[#48A6A7] transition-colors duration-500 text-semibold">Login</a>

          </div>

          <!-- Hamburger -->
          <div class="sm:hidden">
            <button onclick="toggleMobileMenu()" id="hamburger" class="p-2 rounded-lg transition-colors duration-500">
              <svg id="hamburger-icon" class="w-6 h-6 text-[#1E293B] transition-colors duration-500" fill="none" stroke="currentColor" stroke-width="1.5" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" d="M4 6h16M4 12h16M4 18h16" />
              </svg>
            </button>
          </div>
        </div>
      </div>

      <!-- Mobile Menu -->
      <div id="mobile-menu" class="sm:hidden hidden fixed top-[80px] left-0 w-full bg-[#F8FAFC] shadow-lg z-[60] px-4 pt-4 pb-6 space-y-1 rounded-b-lg transition-all duration-500 ease-in-out">
        <a href="/#hero" onclick="toggleMobileMenu()" class="scroll-text block rounded-lg px-3 py-2 text-base font-medium text-[#1E293B] hover:bg-[#48A6A7] hover:text-white transition-colors duration-500">Beranda</a>
        <a href="/#tentang" onclick="toggleMobileMenu()" class="scroll-text block rounded-lg px-3 py-2 text-base font-medium text-[#1E293B] hover:bg-[#48A6A7] hover:text-white transition-colors duration-500">Tentang</a>
        <a href="/#visi-misi" onclick="toggleMobileMenu()" class="scroll-text block rounded-lg px-3 py-2 text-base font-medium text-[#1E293B] hover:bg-[#48A6A7] hover:text-white transition-colors duration-500">Visi-Misi</a>
        <a href="/#fitur" onclick="toggleMobileMenu()" class="scroll-text block rounded-lg px-3 py-2 text-base font-medium text-[#1E293B] hover:bg-[#48A6A7] hover:text-white transition-colors duration-500">Fitur</a>
        <a href="/#statistik" onclick="toggleMobileMenu()" class="scroll-text block rounded-lg px-3 py-2 text-base font-medium text-[#1E293B] hover:bg-[#48A6A7] hover:text-white transition-colors duration-500">Statistik</a>
        <a href="/login" class="scroll-text block rounded-lg px-3 py-2 text-base font-medium text-[#1E293B] hover:bg-[#48A6A7] hover:text-white transition-colors duration-500">Login</a>

        <div class="relative">
          <button onclick="toggleMobileDropdown()" class="scroll-text w-full flex items-center justify-between px-3 py-2 text-base font-medium text-[#1E293B] hover:bg-[#48A6A7] hover:text-white rounded-lg transition-colors duration-500">
            Rekognisi
            <svg id="mobile-arrow-icon" class="ml-2 h-4 w-4 transition-transform duration-300" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2">
              <path stroke-linecap="round" stroke-linejoin="round" d="M9 5l7 7-7 7" />
            </svg>
          </button>
          <div id="mobile-dropdown" class="hidden mt-2 space-y-1 ml-4 max-h-64 overflow-y-auto">
            <a href="/daftar-rekognisi" class="scroll-text block px-4 py-2 text-sm text-[#1E293B] hover:bg-[#48A6A7] hover:text-white transition-colors duration-500">Daftar Rekognisi</a>
            <a href="/publikasi" class="scroll-text block px-4 py-2 text-sm text-[#1E293B] hover:bg-[#48A6A7] hover:text-white transition-colors duration-500">Publikasi</a>
            <a href="/hki" class="scroll-text block px-4 py-2 text-sm text-[#1E293B] hover:bg-[#48A6A7] hover:text-white transition-colors duration-500">HKI</a>
            <a href="/pengabdian" class="scroll-text block px-4 py-2 text-sm text-[#1E293B] hover:bg-[#48A6A7] hover:text-white transition-colors duration-500">Pengabdian</a>
            <a href="/penelitian" class="scroll-text block px-4 py-2 text-sm text-[#1E293B] hover:bg-[#48A6A7] hover:text-white transition-colors duration-500">Penelitian</a>
            <a href="/daftar-penghargaan" class="scroll-text block px-4 py-2 text-sm text-[#1E293B] hover:bg-[#48A6A7] hover:text-white transition-colors duration-500">Penghargaan</a>
            <a href="/daftar-sertifikasi" class="scroll-text block px-4 py-2 text-sm text-[#1E293B] hover:bg-[#48A6A7] hover:text-white transition-colors duration-500">Sertifikasi</a>
            <a href="/daftar-visiting-lecture" class="scroll-text block px-4 py-2 text-sm text-[#1E293B] hover:bg-[#48A6A7] hover:text-white transition-colors duration-500">Visiting Lecture</a>
            <a href="/daftar-anggota-profesi" class="scroll-text block px-4 py-2 text-sm text-[#1E293B] hover:bg-[#48A6A7] hover:text-white transition-colors duration-500">Anggota Profesi</a>
            <a href="/daftar-rekognisi-lainnya" class="scroll-text block px-4 py-2 text-sm text-[#1E293B] hover:bg-[#48A6A7] hover:text-white transition-colors duration-500">Rekognisi Lainnya</a>
          </div>
        </div>
      </div>
    </nav>

    <script>
      function toggleDropdown() {
        document.getElementById("dropdown-menu").classList.toggle("hidden");
        document.getElementById("arrow-icon").classList.toggle("rotate-90");
      }

      function toggleMobileMenu() {
        document.getElementById("mobile-menu").classList.toggle("hidden");
      }

      function toggleMobileDropdown() {
        const dropdown = document.getElementById("mobile-dropdown");
        const icon = document.getElementById("mobile-arrow-icon");
        dropdown.classList.toggle("hidden");
        icon.classList.toggle("rotate-90");
      }

      document.addEventListener("click", (e) => {
        const btn = document.querySelector("button[onclick='toggleDropdown()']");
        const menu = document.getElementById("dropdown-menu");
        const icon = document.getElementById("arrow-icon");
        if (btn && menu && icon && !btn.contains(e.target) && !menu.contains(e.target)) {
          if (!menu.classList.contains("hidden")) {
            menu.classList.add("hidden");
            icon.classList.remove("rotate-90");
          }
        }
      });

      window.addEventListener("scroll", () => {
        const navbar = document.getElementById("navbar");
        const mobileMenu = document.getElementById("mobile-menu");
        const scrollText = document.querySelectorAll(".scroll-text");
        const hamburgerIcon = document.getElementById("hamburger-icon");

        if (window.scrollY > 10) {
          navbar.classList.add("scrolled-navbar");
          navbar.classList.remove("bg-[#F8FAFC]");
          mobileMenu.classList.add("scrolled-menu");
          mobileMenu.classList.remove("bg-[#F8FAFC]");
          scrollText.forEach(el => {
            el.classList.remove("text-[#1E293B]");
            el.classList.add("text-white");
          });
          hamburgerIcon.classList.add("text-white");
          hamburgerIcon.classList.remove("text-[#1E293B]");
        } else {
          navbar.classList.remove("scrolled-navbar");
          navbar.classList.add("bg-[#F8FAFC]");
          mobileMenu.classList.remove("scrolled-menu");
          mobileMenu.classList.add("bg-[#F8FAFC]");
          scrollText.forEach(el => {
            el.classList.remove("text-white");
            el.classList.add("text-[#1E293B]");
          });
          hamburgerIcon.classList.remove("text-white");
          hamburgerIcon.classList.add("text-[#1E293B]");
        }
      });
    </script>
  </body>
</html>
