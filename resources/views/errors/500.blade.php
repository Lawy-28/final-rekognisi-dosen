<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>500 - Kesalahan Server | Rekognisi Dosen YARSI</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <style>
        body { font-family: 'Inter', sans-serif; }
    </style>
</head>
<body class="bg-slate-50 text-slate-800 min-h-screen flex flex-col justify-between">
    <!-- Navbar Ringkas -->
    <header class="w-full bg-white border-b border-slate-200 py-4 px-6 flex items-center justify-between shadow-sm">
        <div class="flex items-center space-x-3">
            <div class="w-10 h-10 rounded-xl bg-emerald-600 text-white flex items-center justify-center font-bold text-lg shadow-md">
                Y
            </div>
            <div>
                <h1 class="text-base font-bold text-slate-800 leading-tight">Sistem Rekognisi Dosen</h1>
                <p class="text-xs text-slate-500">Universitas YARSI</p>
            </div>
        </div>
        <a href="/" class="text-sm font-medium text-emerald-600 hover:text-emerald-700 transition">
            &larr; Kembali ke Beranda
        </a>
    </header>

    <!-- Main Content -->
    <main class="flex-grow flex items-center justify-center px-4 py-12">
        <div class="max-w-lg w-full bg-white rounded-2xl shadow-xl border border-slate-100 p-8 text-center">
            <!-- Icon Error -->
            <div class="w-20 h-20 mx-auto rounded-full bg-rose-50 border border-rose-100 flex items-center justify-center mb-6 text-rose-500">
                <svg class="w-10 h-10" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/>
                </svg>
            </div>

            <!-- Error Code & Title -->
            <span class="inline-block px-3 py-1 bg-rose-100 text-rose-700 text-xs font-semibold rounded-full uppercase tracking-wider mb-3">
                Error 500 &bull; Internal Server Error
            </span>
            <h2 class="text-2xl font-bold text-slate-900 mb-2">Terjadi Kesalahan pada Server</h2>
            <p class="text-slate-600 text-sm mb-6 leading-relaxed">
                {{ $message ?? 'Terjadi kesalahan internal pada sistem. Silakan coba beberapa saat lagi.' }} Detail teknis telah diamankan dan dicatat ke log server untuk diperiksa oleh administrator.
            </p>

            <!-- Incident ID Box -->
            <div class="bg-slate-50 border border-slate-200 rounded-xl p-4 mb-6 text-left">
                <div class="flex items-center justify-between mb-1">
                    <span class="text-xs font-semibold uppercase tracking-wider text-slate-500">ID Kejadian (Incident ID)</span>
                    <button type="button" onclick="copyIncidentId()" class="text-xs text-emerald-600 hover:text-emerald-700 font-medium flex items-center space-x-1" id="btnCopy">
                        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 16H6a2 2 0 01-2-2V6a2 2 0 012-2h8a2 2 0 012 2v2m-6 12h8a2 2 0 002-2v-8a2 2 0 00-2-2h-8a2 2 0 00-2 2v8a2 2 0 002 2z"/>
                        </svg>
                        <span id="copyText">Salin ID</span>
                    </button>
                </div>
                <div class="font-mono text-base font-bold text-slate-800 tracking-wide select-all" id="incidentIdVal">
                    {{ $incidentId ?? 'INC-' . date('Ymd') . '-UNKNOWN' }}
                </div>
                <p class="text-xs text-slate-400 mt-2">
                    Sertakan ID di atas saat melapor ke tim teknis/helpdesk agar kendala dapat dilacak secara akurat.
                </p>
            </div>

            <!-- Action Buttons -->
            <div class="flex flex-col sm:flex-row gap-3 justify-center">
                <button type="button" onclick="window.location.reload()" class="px-5 py-2.5 rounded-xl border border-slate-300 text-slate-700 font-medium text-sm hover:bg-slate-50 transition shadow-sm">
                    Muat Ulang Halaman
                </button>
                <a href="/" class="px-5 py-2.5 rounded-xl bg-emerald-600 text-white font-medium text-sm hover:bg-emerald-700 transition shadow-md">
                    Kembali ke Beranda
                </a>
            </div>
        </div>
    </main>

    <!-- Footer -->
    <footer class="w-full text-center py-4 text-xs text-slate-400 border-t border-slate-200 bg-white">
        &copy; {{ date('Y') }} Universitas YARSI. Semua Hak Dilindungi Undang-Undang.
    </footer>

    <script>
        function copyIncidentId() {
            const text = document.getElementById('incidentIdVal').innerText.trim();
            navigator.clipboard.writeText(text).then(() => {
                const copyText = document.getElementById('copyText');
                copyText.innerText = 'Tersalin!';
                setTimeout(() => {
                    copyText.innerText = 'Salin ID';
                }, 2000);
            });
        }
    </script>
</body>
</html>
