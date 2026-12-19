@props(['module', 'kolaborator', 'ownerName' => 'Dosen Lain'])

@php
    $authUser = Auth::user();
    $myCollab = null;
    if ($authUser && $kolaborator) {
        foreach ($kolaborator as $item) {
            if (\App\Services\KolaboratorClaimService::isCollaboratorSelf($authUser, $item, $module)) {
                $myCollab = $item;
                break;
            }
        }
    }
    $claimStatus = $myCollab ? ($myCollab->claim_status ?: \App\Services\KolaboratorClaimService::STATUS_CLAIMED) : null;
    $claimEndpoint = $myCollab ? route('kolaborator.claim.respond', ['module' => $module, 'id' => $myCollab->id]) : null;
    $displayOwner = trim((string) $ownerName) !== '' ? $ownerName : 'Dosen Lain';
@endphp

@if ($myCollab)
    <div id="kolaboratorClaimBanner"
         data-module="{{ $module }}"
         data-collab-id="{{ $myCollab->id }}"
         data-claim-status="{{ $claimStatus }}"
         style="margin-bottom: 14px; padding: 12px 14px; border-radius: 10px; background-color: #F8FAFC; border: 1px solid #E2E8F0;">
        <div style="display: flex; flex-wrap: wrap; align-items: center; justify-content: space-between; gap: 10px;">
            <div style="flex: 1; min-width: 200px;">
                <div style="display: flex; flex-wrap: wrap; align-items: center; gap: 8px; margin-bottom: 4px;">
                    @if ($claimStatus === 'pending')
                        <span style="font-size: 13px; font-weight: 600; color: #1E293B;">
                            Konfirmasi Kolaborasi
                        </span>
                    @elseif ($claimStatus === 'rejected')
                        <span style="font-size: 13px; font-weight: 600; color: #1E293B;">
                            Kolaborasi Ditolak
                        </span>
                    @else
                        <span style="font-size: 13px; font-weight: 600; color: #1E293B;">
                            Kolaborasi Diklaim
                        </span>
                    @endif
                    <x-kolaborator-claim-badge :status="$claimStatus" :note="$myCollab->claim_note ?? null" />
                </div>

                @if ($claimStatus === 'pending')
                    <p style="margin: 0; font-size: 12px; line-height: 1.45; color: #475569;">
                        Anda diundang sebagai kolaborator atas nama <strong>{{ $displayOwner }}</strong>. Pilih untuk mengklaim atau menolak.
                    </p>
                @elseif ($claimStatus === 'rejected')
                    <p style="margin: 0; font-size: 12px; line-height: 1.45; color: #475569;">
                        Anda menolak kolaborasi atas nama <strong>{{ $displayOwner }}</strong>.
                    </p>
                    @if (!empty($myCollab->claim_note))
                        <p style="margin: 4px 0 0 0; font-size: 11.5px; color: #64748B;">
                            Catatan: "{{ $myCollab->claim_note }}"
                        </p>
                    @endif
                @else
                    <p style="margin: 0; font-size: 12px; line-height: 1.45; color: #475569;">
                        Kolaborasi atas nama <strong>{{ $displayOwner }}</strong> telah diklaim dan masuk ke data Anda.
                    </p>
                @endif
            </div>

            <div style="display: flex; flex-wrap: wrap; align-items: center; gap: 6px; flex-shrink: 0;">
                @if ($claimStatus === 'pending')
                    <button type="button"
                            id="btnClaimKolaborator"
                            onclick="window.submitKolaboratorClaimDecision('{{ $claimEndpoint }}', 'claimed')"
                            style="padding: 6px 12px; font-size: 12px; font-weight: 600; color: #ffffff; background-color: #006A71; border: none; border-radius: 7px; cursor: pointer; white-space: nowrap;">
                        Klaim
                    </button>
                    <button type="button"
                            id="btnRejectKolaborator"
                            onclick="window.submitKolaboratorClaimDecision('{{ $claimEndpoint }}', 'rejected')"
                            style="padding: 6px 12px; font-size: 12px; font-weight: 600; color: #475569; background-color: #ffffff; border: 1px solid #CBD5E1; border-radius: 7px; cursor: pointer; white-space: nowrap;">
                        Tolak
                    </button>
                @elseif ($claimStatus === 'claimed')
                    <button type="button"
                            id="btnCancelClaimKolaborator"
                            onclick="window.submitKolaboratorClaimDecision('{{ $claimEndpoint }}', 'rejected')"
                            style="padding: 5px 11px; font-size: 11.5px; font-weight: 600; color: #64748B; background-color: #ffffff; border: 1px solid #CBD5E1; border-radius: 7px; cursor: pointer; white-space: nowrap;">
                        Batalkan Klaim
                    </button>
                @else
                    <button type="button"
                            id="btnReclaimKolaborator"
                            onclick="window.submitKolaboratorClaimDecision('{{ $claimEndpoint }}', 'claimed')"
                            style="padding: 5px 12px; font-size: 11.5px; font-weight: 600; color: #006A71; background-color: #ffffff; border: 1px solid #006A71; border-radius: 7px; cursor: pointer; white-space: nowrap;">
                        Klaim Ulang
                    </button>
                @endif
            </div>
        </div>
    </div>

    @once
        <script>
            window.submitKolaboratorClaimDecision = async function (endpointUrl, decision) {
                let claimNote = '';

                if (decision === 'rejected') {
                    if (typeof Swal !== 'undefined') {
                        const res = await Swal.fire({
                            title: 'Tolak / Batalkan Klaim Kolaborasi?',
                            text: 'Rekognisi ini tidak akan ditampilkan di daftar maupun dihitung pada statistik dashboard Anda.',
                            input: 'textarea',
                            inputLabel: 'Alasan penolakan (opsional)',
                            inputPlaceholder: 'Contoh: Saya tidak terlibat pada kegiatan ini...',
                            inputAttributes: { maxlength: 500 },
                            icon: 'warning',
                            showCancelButton: true,
                            confirmButtonColor: '#DC2626',
                            cancelButtonColor: '#64748B',
                            confirmButtonText: 'Ya, Tolak',
                            cancelButtonText: 'Batal',
                        });
                        if (!res.isConfirmed) return;
                        claimNote = (res.value || '').trim();
                    } else if (!window.confirm('Yakin ingin menolak/membatalkan klaim kolaborasi ini?')) {
                        return;
                    }
                } else {
                    if (typeof Swal !== 'undefined') {
                        const res = await Swal.fire({
                            title: 'Klaim Kolaborasi Ini?',
                            text: 'Rekognisi ini akan dikonfirmasi sebagai kolaborasi Anda dan ikut dihitung pada daftar serta statistik dashboard Anda.',
                            icon: 'question',
                            showCancelButton: true,
                            confirmButtonColor: '#006A71',
                            cancelButtonColor: '#64748B',
                            confirmButtonText: 'Ya, Klaim',
                            cancelButtonText: 'Batal',
                        });
                        if (!res.isConfirmed) return;
                    } else if (!window.confirm('Yakin ingin mengklaim kolaborasi ini?')) {
                        return;
                    }
                }

                try {
                    const response = await fetch(endpointUrl, {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/json',
                            'Accept': 'application/json',
                            'X-CSRF-TOKEN': '{{ csrf_token() }}',
                            'X-Requested-With': 'XMLHttpRequest',
                        },
                        body: JSON.stringify({
                            decision: decision,
                            claim_note: claimNote || null,
                        }),
                    });

                    const payload = await response.json().catch(() => ({}));
                    if (!response.ok) {
                        const errMsg = payload.message || payload.error || 'Gagal menyimpan keputusan kolaborasi.';
                        if (typeof Swal !== 'undefined') {
                            Swal.fire('Gagal', errMsg, 'error');
                        } else {
                            alert(errMsg);
                        }
                        return;
                    }

                    if (typeof Swal !== 'undefined') {
                        await Swal.fire({
                            icon: 'success',
                            title: decision === 'claimed' ? 'Kolaborasi Diklaim' : 'Kolaborasi Ditolak',
                            text: payload.message || 'Keputusan kolaborasi berhasil disimpan.',
                            timer: 1700,
                            showConfirmButton: false,
                        });
                    }
                    window.location.reload();
                } catch (e) {
                    if (typeof Swal !== 'undefined') {
                        Swal.fire('Error', 'Terjadi gangguan jaringan saat mengirim keputusan.', 'error');
                    } else {
                        alert('Terjadi gangguan jaringan saat mengirim keputusan.');
                    }
                }
            };
        </script>
    @endonce
@endif
