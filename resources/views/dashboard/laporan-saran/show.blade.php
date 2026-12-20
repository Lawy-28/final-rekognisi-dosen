<x-header></x-header>

<body class="bg-gray-100" x-data="{ sidebarOpen: localStorage.getItem('sidebarOpen') !== 'false' }">
    <x-sidebar></x-sidebar>

    <main :class="sidebarOpen ? 'sm:ml-56' : 'sm:ml-16'" class="transition-all duration-300 p-8 bg-gray-100 min-h-screen">
        <x-navbar title="Detail Laporan & Saran" description="Rincian lengkap laporan pengguna beserta foto bukti." />

        <div class="mt-6 mb-4 flex flex-wrap items-center justify-between gap-3">
            <a href="{{ route('feedback-reports.index') }}"
                class="inline-flex items-center gap-2 px-4 py-2 rounded-xl bg-white border border-gray-200 text-sm font-semibold text-gray-700 hover:bg-gray-50 transition shadow-sm">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M15 19l-7-7 7-7" />
                </svg>
                <span>Kembali ke Daftar Laporan &amp; Saran</span>
            </a>
            <button type="button"
                id="btnDeleteFeedbackReportDetail"
                onclick="confirmDeleteFeedbackReportDetail('{{ route('feedback-reports.destroy', $report) }}', {{ \Illuminate\Support\Js::from($report->reporter_name) }})"
                class="inline-flex items-center gap-2 px-4 py-2 rounded-xl bg-red-600 hover:bg-red-700 text-white text-sm font-semibold transition shadow-sm cursor-pointer">
                <span>Hapus Permanen</span>
            </button>
        </div>

        <div class="bg-white rounded-2xl shadow-lg p-6 space-y-6">
            <div class="flex flex-wrap items-center justify-between gap-3 pb-4 border-b border-gray-100">
                <div>
                    <h2 class="text-lg font-bold text-gray-900">{{ $report->reporter_name }}</h2>
                    <span class="inline-flex items-center mt-1 px-3 py-0.5 rounded-full text-xs font-semibold bg-[#E6F4F4] text-[#006A71]">
                        {{ $report->reporterRoleLabel() }}
                    </span>
                </div>
                <div class="text-right text-xs text-gray-500">
                    <div>{{ $report->created_at?->format('d M Y, H:i') ?? '-' }}</div>
                    <div class="mt-0.5 font-medium">{{ \App\Services\FeedbackReportService::countCharacters($report->description) }} karakter</div>
                </div>
            </div>

            <div>
                <h3 class="text-xs font-bold uppercase tracking-wider text-gray-500 mb-2">Deskripsi Masalah / Saran</h3>
                <p class="text-sm text-gray-800 whitespace-pre-line leading-relaxed break-words bg-gray-50 p-4 rounded-xl border border-gray-200">{{ $report->description }}</p>
            </div>

            <div>
                <h3 class="text-xs font-bold uppercase tracking-wider text-gray-500 mb-3">Foto Bukti ({{ $report->photos->count() }})</h3>
                @if ($report->photos->isEmpty())
                    <p class="text-sm text-gray-500 italic">Tidak ada foto bukti yang dilampirkan.</p>
                @else
                    <div class="grid grid-cols-2 sm:grid-cols-3 md:grid-cols-4 gap-4">
                        @foreach ($report->photos as $photo)
                            @php
                                $previewUrl = route('feedback-reports.photo.preview', ['report' => $report->id, 'photo' => $photo->id]);
                            @endphp
                            <button type="button"
                                onclick="openDetailPhotoLightbox('{{ $previewUrl }}', {{ \Illuminate\Support\Js::from($photo->original_name) }})"
                                class="group relative rounded-xl overflow-hidden border border-gray-200 bg-gray-100 aspect-square cursor-pointer">
                                <img src="{{ $previewUrl }}" alt="{{ $photo->original_name }}" loading="lazy"
                                    class="w-full h-full object-cover group-hover:scale-105 transition duration-200" />
                            </button>
                        @endforeach
                    </div>
                @endif
            </div>
        </div>
    </main>

    <div id="detailPhotoLightbox"
        onclick="if (event.target === this) closeDetailPhotoLightbox();"
        style="background-color: rgba(15, 23, 42, 0.82); backdrop-filter: blur(4px); z-index: 75;"
        class="hidden fixed inset-0 justify-center items-center w-full h-full p-4">
        <div class="relative max-w-4xl w-full flex flex-col items-center gap-3" onclick="event.stopPropagation()">
            <div class="w-full flex items-center justify-between text-white px-2">
                <p id="detailLightboxCaption" class="text-sm font-semibold truncate"></p>
                <button type="button" onclick="closeDetailPhotoLightbox()"
                    class="w-9 h-9 rounded-full bg-white/15 hover:bg-white/25 text-white inline-flex items-center justify-center cursor-pointer"
                    aria-label="Tutup preview foto">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12" />
                    </svg>
                </button>
            </div>
            <img id="detailLightboxImg" src="about:blank" alt="Preview Foto"
                class="max-h-[78vh] max-w-full rounded-xl shadow-2xl bg-white object-contain" />
        </div>
    </div>

    <script>
        function openDetailPhotoLightbox(url, caption) {
            document.getElementById('detailLightboxImg').src = url;
            document.getElementById('detailLightboxCaption').textContent = caption || 'Foto Bukti';
            const modal = document.getElementById('detailPhotoLightbox');
            modal.classList.remove('hidden');
            modal.classList.add('flex');
        }

        function closeDetailPhotoLightbox() {
            const modal = document.getElementById('detailPhotoLightbox');
            modal.classList.add('hidden');
            modal.classList.remove('flex');
            document.getElementById('detailLightboxImg').src = 'about:blank';
        }

        function confirmDeleteFeedbackReportDetail(deleteUrl, reporterName) {
            Swal.fire({
                title: 'Hapus Laporan Permanen?',
                text: 'Laporan dari ' + (reporterName || 'pengguna') + ' beserta seluruh foto terkait akan dihapus secara permanen dan tidak dapat dipulihkan.',
                icon: 'warning',
                showCancelButton: true,
                confirmButtonColor: '#DC2626',
                cancelButtonColor: '#64748B',
                confirmButtonText: 'Ya, Hapus Permanen',
                cancelButtonText: 'Batal',
                reverseButtons: true,
            }).then(function (result) {
                if (!result.isConfirmed) return;

                fetch(deleteUrl, {
                    method: 'DELETE',
                    headers: {
                        'X-CSRF-TOKEN': '{{ csrf_token() }}',
                        'Accept': 'application/json',
                        'X-Requested-With': 'XMLHttpRequest',
                    },
                })
                    .then(function (res) {
                        return res.json().then(function (data) {
                            return { ok: res.ok, data: data };
                        }).catch(function () {
                            return { ok: res.ok, data: {} };
                        });
                    })
                    .then(function (result) {
                        if (result.ok) {
                            Swal.fire({
                                icon: 'success',
                                title: 'Berhasil Dihapus',
                                text: (result.data && result.data.message) ? result.data.message : 'Laporan berhasil dihapus permanen.',
                                confirmButtonColor: '#006A71',
                            }).then(function () {
                                window.location.href = '{{ route('feedback-reports.index') }}';
                            });
                            return;
                        }

                        Swal.fire({
                            icon: 'error',
                            title: 'Gagal Menghapus',
                            text: (result.data && result.data.message) ? result.data.message : 'Gagal menghapus laporan. Silakan coba lagi.',
                            confirmButtonColor: '#006A71',
                        });
                    })
                    .catch(function () {
                        Swal.fire({
                            icon: 'error',
                            title: 'Gagal Menghapus',
                            text: 'Terjadi kesalahan jaringan saat menghapus laporan.',
                            confirmButtonColor: '#006A71',
                        });
                    });
            });
        }
    </script>
</body>

</html>
