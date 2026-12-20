<!DOCTYPE html>
<html lang="en" class="h-full bg-gray-100">

<head>
  <meta charset="UTF-8" />
  <script src="https://cdn.tailwindcss.com"></script>
  <title>Rekognisi Dosen</title>
  <link rel="icon" type="image/svg+xml" href="{{ asset('favicon.svg') }}?v=2">
  <link rel="shortcut icon" type="image/svg+xml" href="{{ asset('favicon.svg') }}?v=2">
  <style>
    html,
    body {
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
  <nav id="navbar"
    class="fixed top-0 left-0 w-full z-50 h-[80px] bg-[#F8FAFC] shadow transition-all duration-500 ease-in-out">
    <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
      <div class="flex h-16 items-center justify-between">
        <div id="logo-text"
          class="scroll-text flex-shrink-0 text-[#1E293B] text-2xl font-semibold transition-colors duration-500">
          Rekognisi Dosen FTI
        </div>

        <!-- Desktop menu -->
        <div class="hidden sm:flex sm:items-center sm:space-x-4 ml-auto">
          <a href="/#hero"
            class="scroll-text nav-link rounded-lg px-3 py-2 text-sm font-medium text-[#1E293B] hover:bg-[#48A6A7] hover:text-white transition-colors duration-500">Beranda</a>
          <a href="/#tentang"
            class="scroll-text nav-link rounded-lg px-3 py-2 text-sm font-medium text-[#1E293B] hover:bg-[#48A6A7] hover:text-white transition-colors duration-500">Tentang</a>
          <a href="/#visi-misi"
            class="scroll-text nav-link rounded-lg px-3 py-2 text-sm font-medium text-[#1E293B] hover:bg-[#48A6A7] hover:text-white transition-colors duration-500">Visi-Misi</a>
          <a href="/#fitur"
            class="scroll-text nav-link rounded-lg px-3 py-2 text-sm font-medium text-[#1E293B] hover:bg-[#48A6A7] hover:text-white transition-colors duration-500">Fitur</a>
          <a href="/#statistik"
            class="scroll-text nav-link rounded-lg px-3 py-2 text-sm font-medium text-[#1E293B] hover:bg-[#48A6A7] hover:text-white transition-colors duration-500">Statistik</a>

          <a href="/login"
            class="scroll-text nav-link rounded-lg px-6 py-2 text-sm font-medium border-2 border-white text-white bg-[#48A6A7] hover:bg-white hover:border-2 hover:border-[#48A6A7] hover:text-[#48A6A7] transition-colors duration-500 text-semibold">Login</a>

        </div>

        <!-- Hamburger -->
        <div class="sm:hidden">
          <button onclick="toggleMobileMenu()" id="hamburger" class="p-2 rounded-lg transition-colors duration-500">
            <svg id="hamburger-icon" class="w-6 h-6 text-[#1E293B] transition-colors duration-500" fill="none"
              stroke="currentColor" stroke-width="1.5" viewBox="0 0 24 24">
              <path stroke-linecap="round" stroke-linejoin="round" d="M4 6h16M4 12h16M4 18h16" />
            </svg>
          </button>
        </div>
      </div>
    </div>

    <!-- Mobile Menu -->
    <div id="mobile-menu"
      class="sm:hidden hidden fixed top-[80px] left-0 w-full bg-[#F8FAFC] shadow-lg z-[60] px-4 pt-4 pb-6 space-y-1 rounded-b-lg transition-all duration-500 ease-in-out">
      <a href="/#hero" onclick="toggleMobileMenu()"
        class="scroll-text block rounded-lg px-3 py-2 text-base font-medium text-[#1E293B] hover:bg-[#48A6A7] hover:text-white transition-colors duration-500">Beranda</a>
      <a href="/#tentang" onclick="toggleMobileMenu()"
        class="scroll-text block rounded-lg px-3 py-2 text-base font-medium text-[#1E293B] hover:bg-[#48A6A7] hover:text-white transition-colors duration-500">Tentang</a>
      <a href="/#visi-misi" onclick="toggleMobileMenu()"
        class="scroll-text block rounded-lg px-3 py-2 text-base font-medium text-[#1E293B] hover:bg-[#48A6A7] hover:text-white transition-colors duration-500">Visi-Misi</a>
      <a href="/#fitur" onclick="toggleMobileMenu()"
        class="scroll-text block rounded-lg px-3 py-2 text-base font-medium text-[#1E293B] hover:bg-[#48A6A7] hover:text-white transition-colors duration-500">Fitur</a>
      <a href="/#statistik" onclick="toggleMobileMenu()"
        class="scroll-text block rounded-lg px-3 py-2 text-base font-medium text-[#1E293B] hover:bg-[#48A6A7] hover:text-white transition-colors duration-500">Statistik</a>
      <a href="/login"
        class="scroll-text block rounded-lg px-3 py-2 text-base font-medium text-[#1E293B] hover:bg-[#48A6A7] hover:text-white transition-colors duration-500">Login</a>
    </div>
  </nav>

  <script>
    function toggleMobileMenu() {
      document.getElementById("mobile-menu").classList.toggle("hidden");
    }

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