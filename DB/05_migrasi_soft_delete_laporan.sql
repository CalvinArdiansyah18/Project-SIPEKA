-- =====================================================================
-- SIPEKA - Migrasi: SOFT DELETE LAPORAN
-- Laporan yang "dihapus" mahasiswa TIDAK dihapus dari database. Barisnya
-- hanya ditandai lewat kolom `dihapus_at` agar tidak tampil di dashboard/
-- daftar/rekap, sementara data tetap utuh untuk keperluan audit.
-- Aman dijalankan berulang pada database yang sudah berjalan.
--
-- Catatan Supabase: view di bawah dibuat ulang tanpa opsi security_invoker.
-- Untuk database Supabase yang baru, gunakan DB/90_supabase_all_in_one.sql
-- (sudah memuat kolom & view terbaru) alih-alih migrasi ini.
-- =====================================================================
BEGIN;

-- 1. Kolom penanda soft delete (NULL = laporan aktif)
ALTER TABLE laporan
    ADD COLUMN IF NOT EXISTS dihapus_at TIMESTAMPTZ;

-- 2. Index parsial untuk laporan aktif
CREATE INDEX IF NOT EXISTS idx_laporan_aktif
    ON laporan (id_mahasiswa, tanggal_lapor DESC)
    WHERE dihapus_at IS NULL;

-- 3. View dashboard unit: sembunyikan laporan yang sudah di-soft-delete
CREATE OR REPLACE VIEW v_laporan_unit AS
SELECT
    l.id_laporan,
    un.id_unit,
    un.nama_unit,
    k.nama_kategori,
    l.judul_laporan,
    l.lokasi,
    l.tanggal_kejadian,
    l.tanggal_lapor,
    l.status,
    l.updated_at,
    u.nama AS nama_pelapor,
    m.nim,
    m.program_studi,
    (
        SELECT COUNT(*)
        FROM bukti_laporan b
        WHERE b.id_laporan = l.id_laporan
    ) AS jumlah_bukti,
    (
        SELECT COUNT(*)
        FROM tanggapan t
        WHERE t.id_laporan = l.id_laporan
    ) AS jumlah_tanggapan
FROM
    laporan l
    JOIN kategori k ON k.id_kategori = l.id_kategori
    JOIN unit un ON un.id_unit = k.id_unit
    JOIN mahasiswa m ON m.id_mahasiswa = l.id_mahasiswa
    JOIN users u ON u.id_user = m.id_user
WHERE
    l.dihapus_at IS NULL;

-- 4. View rekap unit: jangan menghitung laporan yang di-soft-delete
CREATE OR REPLACE VIEW v_rekap_unit AS
SELECT
    un.id_unit,
    un.nama_unit,
    k.nama_kategori,
    COUNT(l.id_laporan) AS total_laporan,
    COUNT(*) FILTER (
        WHERE l.status = 'menunggu'
    ) AS menunggu,
    COUNT(*) FILTER (
        WHERE l.status = 'dalam_penanganan'
    ) AS dalam_penanganan,
    COUNT(*) FILTER (
        WHERE l.status = 'selesai'
    ) AS selesai,
    COUNT(*) FILTER (
        WHERE l.status = 'ditolak'
    ) AS ditolak,
    ROUND(
        (
            AVG(
                EXTRACT(
                    EPOCH
                    FROM (l.updated_at - l.tanggal_lapor)
                ) / 86400
            ) FILTER (
                WHERE l.status = 'selesai'
            )
        )::numeric,
        1
    ) AS rata_hari_penyelesaian
FROM
    unit un
    JOIN kategori k ON k.id_unit = un.id_unit
    LEFT JOIN laporan l ON l.id_kategori = k.id_kategori
        AND l.dihapus_at IS NULL
GROUP BY
    un.id_unit,
    un.nama_unit,
    k.id_kategori,
    k.nama_kategori;

COMMIT;
