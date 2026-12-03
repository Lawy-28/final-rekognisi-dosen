-- ============================================================================
-- BUKTI UJI KOMPETENSI DATABASE PROGRAMMER (KKNI LEVEL 6) - MINGGU 2
-- Unit Kompetensi: J.620100.020.02 (Menggunakan SQL)
-- Proyek         : Sistem Informasi Rekognisi Dosen (final-rekognisi-dosen)
-- Kompatibilitas : MySQL 8.0+ / MariaDB 10.2+ (Strict / ONLY_FULL_GROUP_BY safe)
-- Catatan        : Seluruh query mengacu pada skema aktual database/migrations/
--                  dan db_rekodosen.sql (tabel: users, dosen, rekognisi,
--                  kolaborator_rekognisi, file_rekognisi).
-- ============================================================================

USE `rekognisi_dosen`;

-- ----------------------------------------------------------------------------
-- QUERY 1 [Poin a]: INNER JOIN & LEFT JOIN antar 5 tabel
-- Tujuan : Menampilkan daftar pengajuan rekognisi lengkap dengan akun pengguna
--          (users), profil dosen pemilik (dosen), jumlah kolaborator
--          (kolaborator_rekognisi), serta jumlah & daftar berkas bukti
--          (file_rekognisi).
-- ----------------------------------------------------------------------------
SELECT
    r.id AS rekognisi_id,
    u.email AS email_akun,
    u.role AS peran_pengguna,
    d.nip,
    d.nama_lengkap AS nama_dosen_pengaju,
    d.prodi,
    r.bentuk_rekognisi,
    r.penyelenggara,
    r.tingkat,
    r.tahun,
    r.status,
    COUNT(DISTINCT kr.dosen_id) AS jumlah_kolaborator,
    COUNT(DISTINCT fr.id) AS jumlah_file_bukti,
    COALESCE(
        GROUP_CONCAT(DISTINCT fr.nama_file ORDER BY fr.id SEPARATOR ', '),
        '-'
    ) AS daftar_file_bukti
FROM rekognisi r
INNER JOIN dosen d ON d.id = r.dosen_id
INNER JOIN users u ON u.id = d.user_id
LEFT JOIN kolaborator_rekognisi kr ON kr.rekognisi_id = r.id
LEFT JOIN file_rekognisi fr ON fr.rekognisi_id = r.id
GROUP BY
    r.id,
    u.email,
    u.role,
    d.nip,
    d.nama_lengkap,
    d.prodi,
    r.bentuk_rekognisi,
    r.penyelenggara,
    r.tingkat,
    r.tahun,
    r.status
ORDER BY r.tahun DESC, r.id DESC;


-- ----------------------------------------------------------------------------
-- QUERY 2 [Poin b]: Filtering multi-kondisi (WHERE, LIKE, IN, BETWEEN, status)
-- Tujuan : Menyaring data rekognisi milik dosen Program Studi Teknik
--          Informatika pada rentang tahun 2021-2026 dengan status aktif/sah
--          dan kata kunci kegiatan atau penyelenggara tertentu.
-- ----------------------------------------------------------------------------
SELECT
    r.id AS rekognisi_id,
    d.nama_lengkap,
    d.fakultas,
    d.prodi,
    r.bentuk_rekognisi,
    r.penyelenggara,
    r.tingkat,
    r.tahun,
    r.status
FROM rekognisi r
INNER JOIN dosen d ON d.id = r.dosen_id
INNER JOIN users u ON u.id = d.user_id
WHERE u.role IN ('dosen', 'penanggung_jawab')
  AND d.prodi LIKE '%Teknik Informatika%'
  AND r.tahun BETWEEN 2021 AND 2026
  AND r.status IN ('Diajukan', 'Disetujui', 'Diverifikasi')
  AND r.tingkat IN ('Lokal', 'Regional', 'Wilayah', 'Nasional', 'Internasional')
  AND (
      r.bentuk_rekognisi LIKE '%Seminar%'
      OR r.bentuk_rekognisi LIKE '%Juri%'
      OR r.bentuk_rekognisi LIKE '%Pemakalah%'
      OR r.bentuk_rekognisi LIKE '%Reviewer%'
      OR r.penyelenggara LIKE '%ACM%'
      OR r.penyelenggara LIKE '%APTIKOM%'
      OR r.penyelenggara LIKE '%Kemenristek%'
  )
ORDER BY r.tahun DESC, d.nama_lengkap ASC;


-- ----------------------------------------------------------------------------
-- QUERY 3 [Poin c]: Agregasi & Pengelompokan per Dosen dan Prodi
--                   (COUNT, MAX, GROUP BY, HAVING)
-- Tujuan : Menghitung total rekognisi, rincian per status, tahun terbaru, dan
--          waktu pengajuan terakhir untuk setiap dosen yang memiliki minimal 1
--          rekognisi.
-- ----------------------------------------------------------------------------
SELECT
    d.id AS dosen_id,
    d.nip,
    d.nama_lengkap,
    COALESCE(d.prodi, 'Belum Diisi') AS prodi,
    COUNT(r.id) AS total_rekognisi,
    SUM(CASE WHEN r.status IN ('Disetujui', 'Diverifikasi') THEN 1 ELSE 0 END) AS total_terverifikasi,
    SUM(CASE WHEN r.status = 'Diajukan' THEN 1 ELSE 0 END) AS total_diajukan,
    SUM(CASE WHEN r.status = 'Draft' THEN 1 ELSE 0 END) AS total_draft,
    MAX(r.tahun) AS tahun_rekognisi_terakhir,
    MAX(r.created_at) AS pengajuan_terakhir_pada
FROM dosen d
LEFT JOIN rekognisi r ON r.dosen_id = d.id
GROUP BY d.id, d.nip, d.nama_lengkap, d.prodi
HAVING COUNT(r.id) >= 1
ORDER BY total_rekognisi DESC, tahun_rekognisi_terakhir DESC;


-- ----------------------------------------------------------------------------
-- QUERY 4 [Poin c]: Agregasi & Pengelompokan per Prodi dan Tingkat Rekognisi
--                   (COUNT, MAX, GROUP BY, HAVING)
-- Tujuan : Merekap distribusi jumlah rekognisi berdasarkan prodi dan tingkat
--          yang sudah dinormalisasi (Lokal, Regional / Wilayah, Nasional,
--          Internasional) beserta tahun terbaru tiap kelompok.
-- ----------------------------------------------------------------------------
SELECT
    COALESCE(d.prodi, 'Belum Diisi') AS prodi,
    CASE
        WHEN LOWER(TRIM(r.tingkat)) = 'internasional' THEN 'Internasional'
        WHEN LOWER(TRIM(r.tingkat)) = 'nasional' THEN 'Nasional'
        WHEN LOWER(TRIM(r.tingkat)) IN ('regional', 'wilayah') THEN 'Regional / Wilayah'
        WHEN LOWER(TRIM(r.tingkat)) = 'lokal' THEN 'Lokal'
        ELSE 'Lainnya'
    END AS tingkat_standar,
    COUNT(r.id) AS jumlah_rekognisi,
    MAX(r.tahun) AS tahun_terbaru
FROM rekognisi r
INNER JOIN dosen d ON d.id = r.dosen_id
WHERE r.status IN ('Disetujui', 'Diverifikasi', 'Diajukan')
GROUP BY
    COALESCE(d.prodi, 'Belum Diisi'),
    CASE
        WHEN LOWER(TRIM(r.tingkat)) = 'internasional' THEN 'Internasional'
        WHEN LOWER(TRIM(r.tingkat)) = 'nasional' THEN 'Nasional'
        WHEN LOWER(TRIM(r.tingkat)) IN ('regional', 'wilayah') THEN 'Regional / Wilayah'
        WHEN LOWER(TRIM(r.tingkat)) = 'lokal' THEN 'Lokal'
        ELSE 'Lainnya'
    END
HAVING COUNT(r.id) >= 1
ORDER BY prodi ASC, jumlah_rekognisi DESC;


-- ----------------------------------------------------------------------------
-- QUERY 5 [Poin d]: Subquery — Dosen dengan Jumlah Rekognisi di Atas Rata-Rata
-- Tujuan : Mengidentifikasi dosen berkinerja di atas rata-rata jumlah
--          rekognisi seluruh dosen menggunakan derived table dan scalar subquery.
-- ----------------------------------------------------------------------------
SELECT
    rekap.dosen_id,
    rekap.nip,
    rekap.nama_lengkap,
    rekap.prodi,
    rekap.total_rekognisi,
    (
        SELECT ROUND(AVG(sub.cnt), 2)
        FROM (
            SELECT COUNT(*) AS cnt
            FROM rekognisi
            GROUP BY dosen_id
        ) AS sub
    ) AS rata_rata_rekognisi_per_dosen
FROM (
    SELECT
        d.id AS dosen_id,
        d.nip,
        d.nama_lengkap,
        COALESCE(d.prodi, 'Belum Diisi') AS prodi,
        COUNT(r.id) AS total_rekognisi
    FROM dosen d
    INNER JOIN rekognisi r ON r.dosen_id = d.id
    GROUP BY d.id, d.nip, d.nama_lengkap, d.prodi
) AS rekap
WHERE rekap.total_rekognisi > (
    SELECT AVG(avg_tbl.cnt)
    FROM (
        SELECT COUNT(*) AS cnt
        FROM rekognisi
        GROUP BY dosen_id
    ) AS avg_tbl
)
ORDER BY rekap.total_rekognisi DESC, rekap.nama_lengkap ASC;


-- ----------------------------------------------------------------------------
-- QUERY 6 [Poin d]: CTE (Common Table Expression) — Rekap Persentase per Tingkat
-- Tujuan : Menghitung jumlah dan persentase kontribusi masing-masing tingkat
--          rekognisi (Lokal, Regional / Wilayah, Nasional, Internasional)
--          terhadap total keseluruhan pengajuan aktif/terverifikasi.
-- ----------------------------------------------------------------------------
WITH rekognisi_ternormalisasi AS (
    SELECT
        r.id,
        CASE
            WHEN LOWER(TRIM(r.tingkat)) = 'internasional' THEN 'Internasional'
            WHEN LOWER(TRIM(r.tingkat)) = 'nasional' THEN 'Nasional'
            WHEN LOWER(TRIM(r.tingkat)) IN ('regional', 'wilayah') THEN 'Regional / Wilayah'
            WHEN LOWER(TRIM(r.tingkat)) = 'lokal' THEN 'Lokal'
            ELSE 'Lainnya'
        END AS tingkat_standar
    FROM rekognisi r
    WHERE r.status IN ('Disetujui', 'Diverifikasi', 'Diajukan')
),
agregat_tingkat AS (
    SELECT
        tingkat_standar,
        COUNT(*) AS jumlah
    FROM rekognisi_ternormalisasi
    GROUP BY tingkat_standar
),
total_keseluruhan AS (
    SELECT SUM(jumlah) AS grand_total
    FROM agregat_tingkat
)
SELECT
    a.tingkat_standar AS tingkat,
    a.jumlah,
    t.grand_total AS total_keseluruhan,
    ROUND((a.jumlah * 100.0) / NULLIF(t.grand_total, 0), 2) AS persentase_persen
FROM agregat_tingkat a
CROSS JOIN total_keseluruhan t
ORDER BY a.jumlah DESC, a.tingkat_standar ASC;
