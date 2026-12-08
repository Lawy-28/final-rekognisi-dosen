<!-- Footer -->
<footer id="landingFooter" style="background: linear-gradient(to right, #48A6A7, #5F9AB8);" class="text-white pt-10 pb-6 px-12 relative">
    <div class="max-w-7xl mx-auto">
      <!-- Kolom Kiri -->
      <div>
        <h3 class="text-lg font-semibold mb-2">Universitas Yarsi</h3>
        <p class="text-sm leading-relaxed text-white/95">
          Menara YARSI<br>
          Jl. Let. Jend. Suprapto<br>
          Kav. 13, Cempaka Putih, Jakarta Pusat<br>
          DKI Jakarta, 10510<br>
          Indonesia
        </p>
      </div>
    </div>

    <hr class="my-6 border-t border-white/30" />

    <!-- Bawah Footer -->
    <div class="text-center text-sm font-semibold">
      © 2026 e-Learning Universitas YARSI | All Right Reserved
    </div>
  </footer>

<!-- Floating Scroll-to-Top Vertical Pill Button (tampil saat user mencapai bagian bawah halaman) -->
<style>
  .lp-scroll-top-wrap {
    position: fixed;
    right: 22px;
    top: 50%;
    transform: translateY(-50%) translateX(18px);
    z-index: 45;
    opacity: 0;
    pointer-events: none;
    transition: opacity 0.28s ease, transform 0.28s ease;
  }
  .lp-scroll-top-wrap.is-visible {
    opacity: 1;
    pointer-events: auto;
    transform: translateY(-50%) translateX(0);
  }
  .lp-scroll-top-btn {
    width: 38px;
    height: 54px;
    border-radius: 9999px;
    border: 1.5px solid rgba(255, 255, 255, 0.8);
    background: linear-gradient(180deg, #48A6A7 0%, #006A71 100%);
    color: #ffffff;
    display: inline-flex;
    align-items: center;
    justify-content: center;
    cursor: pointer;
    box-shadow: 0 10px 24px -4px rgba(0, 106, 113, 0.42);
    transition: transform 0.2s ease, box-shadow 0.2s ease, filter 0.2s ease;
  }
  .lp-scroll-top-btn:hover {
    transform: translateY(-3px);
    box-shadow: 0 14px 28px -4px rgba(0, 106, 113, 0.58);
    filter: brightness(1.07);
  }
  .lp-scroll-top-btn svg {
    width: 18px;
    height: 18px;
    transition: transform 0.2s ease;
  }
  .lp-scroll-top-btn:hover svg {
    transform: translateY(-2px);
  }
  .lp-scroll-top-tooltip {
    position: absolute;
    right: calc(100% + 12px);
    top: 50%;
    transform: translateY(-50%) translateX(8px);
    padding: 7px 14px;
    border-radius: 9999px;
    background: linear-gradient(135deg, #0F4C52 0%, #164E4A 100%);
    border: 1px solid rgba(255, 255, 255, 0.22);
    color: #ffffff;
    font-size: 12px;
    font-weight: 600;
    letter-spacing: 0.015em;
    white-space: nowrap;
    box-shadow: 0 10px 24px -4px rgba(15, 23, 42, 0.28);
    opacity: 0;
    visibility: hidden;
    pointer-events: none;
    transition: opacity 0.22s ease, transform 0.22s ease, visibility 0.22s ease;
  }
  .lp-scroll-top-tooltip::after {
    content: "";
    position: absolute;
    left: 100%;
    top: 50%;
    transform: translateY(-50%);
    border-width: 5px;
    border-style: solid;
    border-color: transparent transparent transparent #164E4A;
  }
  .lp-scroll-top-btn:hover + .lp-scroll-top-tooltip,
  .lp-scroll-top-btn:focus-visible + .lp-scroll-top-tooltip {
    opacity: 1;
    visibility: visible;
    transform: translateY(-50%) translateX(0);
  }
  @media (max-width: 640px) {
    .lp-scroll-top-wrap {
      right: 12px;
    }
    .lp-scroll-top-btn {
      width: 34px;
      height: 48px;
    }
  }
</style>

<div id="lpScrollTopWrap" class="lp-scroll-top-wrap" aria-hidden="true">
  <button type="button"
          id="lpScrollTopBtn"
          class="lp-scroll-top-btn"
          aria-label="Kembali ke atas">
    <svg fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24" aria-hidden="true">
      <path stroke-linecap="round" stroke-linejoin="round" d="M5 15l7-7 7 7" />
    </svg>
  </button>
  <span class="lp-scroll-top-tooltip">Kembali ke atas</span>
</div>

<script>
  (function () {
    const wrap = document.getElementById('lpScrollTopWrap');
    const btn = document.getElementById('lpScrollTopBtn');
    if (!wrap || !btn) return;

    function toggleScrollTopButton() {
      const scrollY = window.scrollY || document.documentElement.scrollTop || 0;
      const viewportH = window.innerHeight || document.documentElement.clientHeight;
      const docH = Math.max(document.body.scrollHeight, document.documentElement.scrollHeight);
      const isScrollable = docH > viewportH + 120;
      const nearBottom = (scrollY + viewportH) >= (docH - 180);

      if (isScrollable && nearBottom) {
        wrap.classList.add('is-visible');
        wrap.setAttribute('aria-hidden', 'false');
      } else {
        wrap.classList.remove('is-visible');
        wrap.setAttribute('aria-hidden', 'true');
      }
    }

    btn.addEventListener('click', function () {
      window.scrollTo({ top: 0, behavior: 'smooth' });
    });

    window.addEventListener('scroll', toggleScrollTopButton, { passive: true });
    window.addEventListener('resize', toggleScrollTopButton, { passive: true });
    toggleScrollTopButton();
  })();
</script>
  