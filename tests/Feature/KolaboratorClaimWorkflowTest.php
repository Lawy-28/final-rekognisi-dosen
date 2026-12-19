<?php

namespace Tests\Feature;

use App\Models\Dosen;
use App\Models\KolaboratorRekognisi;
use App\Models\KolaboratorRekognisiLainnya;
use App\Models\Notifikasi;
use App\Models\Rekognisi;
use App\Models\RekognisiLainnya;
use App\Models\User;
use App\Services\DashboardRekognisiChartService;
use App\Services\KolaboratorClaimService;
use App\Services\RekognisiLevelStatisticsService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class KolaboratorClaimWorkflowTest extends TestCase
{
    use RefreshDatabase;

    private User $ownerUser;
    private Dosen $ownerDosen;
    private User $collabUser;
    private Dosen $collabDosen;
    private User $otherUser;
    private Dosen $otherDosen;

    protected function setUp(): void
    {
        parent::setUp();

        $this->ownerUser = User::forceCreate([
            'email' => 'owner.claim@yarsi.ac.id',
            'password' => Hash::make('password'),
            'role' => 'dosen',
            'auth_provider' => 'local',
        ]);
        $this->ownerDosen = Dosen::create([
            'user_id' => $this->ownerUser->id,
            'nama_lengkap' => 'Dr. Pemilik Rekognisi',
            'nip' => '198001012010011001',
            'prodi' => 'Teknik Informatika',
            'email' => 'owner.claim@yarsi.ac.id',
        ]);

        $this->collabUser = User::forceCreate([
            'email' => 'collab.claim@yarsi.ac.id',
            'password' => Hash::make('password'),
            'role' => 'dosen',
            'auth_provider' => 'local',
        ]);
        $this->collabDosen = Dosen::create([
            'user_id' => $this->collabUser->id,
            'nama_lengkap' => 'Dr. Kolaborator Bebas',
            'nip' => '198202022011022002',
            'prodi' => 'Teknik Informatika',
            'email' => 'collab.claim@yarsi.ac.id',
        ]);

        $this->otherUser = User::forceCreate([
            'email' => 'other.claim@yarsi.ac.id',
            'password' => Hash::make('password'),
            'role' => 'dosen',
            'auth_provider' => 'local',
        ]);
        $this->otherDosen = Dosen::create([
            'user_id' => $this->otherUser->id,
            'nama_lengkap' => 'Dr. Dosen Lain',
            'nip' => '198303032012033003',
            'prodi' => 'Teknik Informatika',
            'email' => 'other.claim@yarsi.ac.id',
        ]);
    }

    public function test_collaborator_invite_notification_claim_reject_and_dashboard_stats_sync(): void
    {
        $rekognisi = Rekognisi::create([
            'dosen_id' => $this->ownerDosen->id,
            'nama_dosen' => $this->ownerDosen->nama_lengkap,
            'kategori' => 'Rekognisi',
            'bentuk_rekognisi' => 'Keynote Speaker AI',
            'tahun' => 2025,
            'penyelenggara' => 'IEEE',
            'tingkat' => 'Internasional',
            'status' => 'Disetujui',
        ]);

        // 1. Pemilik menambahkan kolaborator -> status awal pending & kirim notifikasi atas nama pemilik
        $this->actingAs($this->ownerUser)
            ->postJson(route('add.kolaborasi.rekognisi'), [
                'dosen_id' => $this->collabDosen->id,
                'rekognisi_id' => $rekognisi->id,
            ])
            ->assertStatus(200);

        $collab = KolaboratorRekognisi::where('rekognisi_id', $rekognisi->id)
            ->where('dosen_id', $this->collabDosen->id)
            ->firstOrFail();

        $this->assertSame(KolaboratorClaimService::STATUS_PENDING, $collab->claim_status);

        $inviteNotif = Notifikasi::where('user_id', $this->collabUser->id)
            ->where('url', 'detail-rekognisi/' . $rekognisi->id)
            ->first();
        $this->assertNotNull($inviteNotif);
        $this->assertSame(
            'Anda telah diundang sebagai kolaborator Rekognisi. Silakan buka detail atau klik notifikasi ini.',
            $inviteNotif->komentar
        );

        // 2. Saat masih pending: banner konfirmasi tampil di halaman detail,
        //    tetapi BELUM ikut dihitung ke dashboard, grafik batang, maupun persentase level kolaborator
        $this->actingAs($this->collabUser)
            ->get(route('detail.rekognisi', ['rekognisi_id' => $rekognisi->id]))
            ->assertStatus(200)
            ->assertSee('id="kolaboratorClaimBanner"', false)
            ->assertSee('Konfirmasi Kolaborasi')
            ->assertSee('id="btnClaimKolaborator"', false)
            ->assertSee('id="btnRejectKolaborator"', false);

        $pendingLevelStats = RekognisiLevelStatisticsService::getForDosen($this->collabDosen->id);
        $this->assertSame(0, $pendingLevelStats['total']);

        $pendingChart = DashboardRekognisiChartService::getAllByYearForUser($this->collabUser, 2025, 2025);
        $this->assertSame(0, $pendingChart['rekognisiByYear'][2025] ?? 0);

        $this->actingAs($this->collabUser)
            ->get(route('home'))
            ->assertStatus(200)
            ->assertViewHas('totalRekognisiAktif', 0);

        // 3. Pemilik maupun dosen lain tidak boleh mengklaim atas nama kolaborator (403)
        $this->actingAs($this->ownerUser)
            ->postJson(route('kolaborator.claim.respond', ['module' => 'rekognisi', 'id' => $collab->id]), [
                'decision' => 'claimed',
            ])
            ->assertStatus(403);

        $this->actingAs($this->otherUser)
            ->postJson(route('kolaborator.claim.respond', ['module' => 'rekognisi', 'id' => $collab->id]), [
                'decision' => 'claimed',
            ])
            ->assertStatus(403);

        // 4. Kolaborator mengklaim kolaborasi -> status claimed, pemilik dapat notifikasi balik,
        //    dan data langsung terhitung ke Dashboard, Grafik Batang, dan Persentase Level Rekognisi
        $this->actingAs($this->collabUser)
            ->postJson(route('kolaborator.claim.respond', ['module' => 'rekognisi', 'id' => $collab->id]), [
                'decision' => 'claimed',
            ])
            ->assertStatus(200)
            ->assertJsonPath('claim_status', 'claimed');

        $collab->refresh();
        $this->assertSame(KolaboratorClaimService::STATUS_CLAIMED, $collab->claim_status);
        $this->assertNotNull($collab->claimed_at);

        $ownerNotifClaimed = Notifikasi::where('user_id', $this->ownerUser->id)
            ->where('url', 'detail-rekognisi/' . $rekognisi->id)
            ->first();
        $this->assertNotNull($ownerNotifClaimed);
        $this->assertSame('Telah mengklaim kolaborasi Rekognisi.', $ownerNotifClaimed->komentar);

        $claimedLevelStats = RekognisiLevelStatisticsService::getForDosen($this->collabDosen->id);
        $this->assertSame(1, $claimedLevelStats['total']);
        $claimedDetail = RekognisiLevelStatisticsService::getDetailBreakdownForDosen($this->collabDosen->id);
        $this->assertSame(1, $claimedDetail['total']);

        $claimedChart = DashboardRekognisiChartService::getAllByYearForUser($this->collabUser, 2025, 2025);
        $this->assertSame(1, $claimedChart['rekognisiByYear'][2025] ?? 0);

        $this->actingAs($this->collabUser)
            ->get(route('home'))
            ->assertStatus(200)
            ->assertViewHas('totalRekognisiAktif', 1);

        $this->actingAs($this->collabUser)
            ->get(route('detail.rekognisi', ['rekognisi_id' => $rekognisi->id]))
            ->assertStatus(200)
            ->assertSee('Kolaborasi Diklaim')
            ->assertSee('Batalkan Klaim');

        // 5. Kolaborator diberi kebebasan membatalkan klaim / menolak dengan alasan ->
        //    hilang dari daftar modul, dashboard, grafik, dan persentase level, tetapi masih bisa klaim ulang
        $this->actingAs($this->collabUser)
            ->postJson(route('kolaborator.claim.respond', ['module' => 'rekognisi', 'id' => $collab->id]), [
                'decision' => 'rejected',
                'claim_note' => 'Saya bukan pembicara pada acara ini.',
            ])
            ->assertStatus(200)
            ->assertJsonPath('claim_status', 'rejected');

        $collab->refresh();
        $this->assertSame(KolaboratorClaimService::STATUS_REJECTED, $collab->claim_status);
        $this->assertSame('Saya bukan pembicara pada acara ini.', $collab->claim_note);

        $ownerNotifRejected = Notifikasi::where('user_id', $this->ownerUser->id)
            ->where('komentar', 'like', '%Menolak kolaborasi%')
            ->first();
        $this->assertNotNull($ownerNotifRejected);
        $this->assertStringContainsString('Saya bukan pembicara pada acara ini.', $ownerNotifRejected->komentar);

        $this->assertSame(0, RekognisiLevelStatisticsService::getForDosen($this->collabDosen->id)['total']);
        $this->assertSame(0, DashboardRekognisiChartService::getAllByYearForUser($this->collabUser, 2025, 2025)['rekognisiByYear'][2025] ?? 0);
        $this->actingAs($this->collabUser)
            ->get(route('home'))
            ->assertStatus(200)
            ->assertViewHas('totalRekognisiAktif', 0);

        // Tidak lagi tampil di halaman daftar maupun pencarian Rekognisi kolaborator
        $this->actingAs($this->collabUser)
            ->get(route('rekognisi.dosen'))
            ->assertStatus(200)
            ->assertViewHas('rekognisi', fn ($list) => $list->isEmpty());

        $this->actingAs($this->collabUser)
            ->getJson(route('search.rekognisi'))
            ->assertStatus(200)
            ->assertExactJson([]);

        // Masih bisa melihat halaman detail dan memiliki tombol Klaim Ulang
        $this->actingAs($this->collabUser)
            ->get(route('detail.rekognisi', ['rekognisi_id' => $rekognisi->id]))
            ->assertStatus(200)
            ->assertSee('Kolaborasi Ditolak')
            ->assertSee('Klaim Ulang');
    }

    public function test_rekognisi_lainnya_now_sends_collaborator_notification_and_supports_claim(): void
    {
        $rl = RekognisiLainnya::create([
            'dosen_id' => $this->ownerDosen->id,
            'nama_dosen' => $this->ownerDosen->nama_lengkap,
            'judul_rekognisi' => 'Juri Lomba Nasional',
            'tahun_rekognisi' => 2025,
            'tingkat_rekognisi' => 'Nasional',
            'penyelenggara_rekognisi' => 'Kemdikbud',
            'status' => 'Disetujui',
        ]);

        $this->actingAs($this->ownerUser)
            ->postJson(route('rekognisi-lainnya.kolaborasi.add', ['id' => $rl->id]), [
                'dosen_id' => $this->collabDosen->id,
            ])
            ->assertStatus(200);

        $collab = KolaboratorRekognisiLainnya::where('rekognisi_lainnya_id', $rl->id)
            ->where('dosen_id', $this->collabDosen->id)
            ->firstOrFail();
        $this->assertSame(KolaboratorClaimService::STATUS_PENDING, $collab->claim_status);

        $notif = Notifikasi::where('user_id', $this->collabUser->id)
            ->where('url', 'rekognisi-lainnya/' . $rl->id)
            ->first();
        $this->assertNotNull($notif);
        $this->assertSame(
            'Anda telah diundang sebagai kolaborator Rekognisi Lainnya. Silakan buka detail atau klik notifikasi ini.',
            $notif->komentar
        );

        // Klaim -> tampil di halaman detail & terhitung di dashboard Rekognisi Lainnya
        $this->actingAs($this->collabUser)
            ->postJson(route('kolaborator.claim.respond', ['module' => 'rekognisi_lainnya', 'id' => $collab->id]), [
                'decision' => 'claimed',
            ])
            ->assertStatus(200)
            ->assertJsonPath('claim_status', 'claimed');

        $this->actingAs($this->collabUser)
            ->get(route('home'))
            ->assertStatus(200)
            ->assertViewHas('totalRekognisiLainnyaAktif', 1);

        $this->actingAs($this->collabUser)
            ->get(route('rekognisi-lainnya.show', ['id' => $rl->id]))
            ->assertStatus(200)
            ->assertSee('Kolaborasi Diklaim');
    }
}
