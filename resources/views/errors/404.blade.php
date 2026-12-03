<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>404 - Halaman Tidak Ditemukan | Rekognisi Dosen YARSI</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <style>
        body { font-family: 'Inter', sans-serif; }
    </style>
</head>
<body class="bg-slate-50 text-slate-800 min-h-screen flex flex-col justify-between">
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

    <main class="flex-grow flex items-center justify-center px-4 py-12">
        <div class="max-w-lg w-full bg-white rounded-2xl shadow-xl border border-slate-100 p-8 text-center">
            <div class="w-20 h-20 mx-auto rounded-full bg-slate-100 border border-slate-200 flex items-center justify-center mb-6 text-slate-500">
                <svg class="w-10 h-10" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9.172 16.172a4 4 0 015.656 0M9 10h.01M15 10h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/>
                </svg>
            </div>

            <span class="inline-block px-3 py-1 bg-slate-100 text-slate-700 text-xs font-semibold rounded-full uppercase tracking-wider mb-3">
                Error 404 &bull; Tidak Ditemukan (Not Found)
            </span>
            <h2 class="text-2xl font-bold text-slate-900 mb-2">Halaman Tidak Ditemukan</h2>
            <p class="text-slate-600 text-sm mb-6 leading-relaxed">
                Halaman atau data yang Anda cari tidak tersedia, telah dipindahkan, atau sudah dihapus dari sistem.
            </p>

            <div class="flex flex-col sm:flex-row gap-3 justify-center">
                <a href="javascript:history.back()" class="px-5 py-2.5 rounded-xl border border-slate-300 text-slate-700 font-medium text-sm hover:bg-slate-50 transition shadow-sm">
                    Kembali ke Halaman Sebelumnya
                </a>
                <a href="/" class="px-5 py-2.5 rounded-xl bg-emerald-600 text-white font-medium text-sm hover:bg-emerald-700 transition shadow-md">
                    Ke Halaman Beranda
                </a>
            </div>
        </div>
    </main>

    <footer class="w-full text-center py-4 text-xs text-slate-400 border-t border-slate-200 bg-white">
        &copy; {{ date('Y') }} Universitas YARSI. Semua Hak Dilindungi Undang-Undang.
    </footer>
</body>
</html>
