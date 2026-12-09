<?php
// POST /backend/api/laporan/create.php

require __DIR__ . '/../../config/bootstrap.php';
require __DIR__ . '/../../config/laporan-helper.php';
require_once __DIR__ . '/../../config/mail.php';

date_default_timezone_set('Asia/Jakarta');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    json_out(['message' => 'Method tidak diizinkan, gunakan POST'], 405);
}

$user = butuh_login('mahasiswa');
$id_mahasiswa = $user['id_mahasiswa'];

if ($id_mahasiswa === null) {
    json_out(['message' => 'Profil mahasiswa tidak ditemukan'], 404);
}

// Periksa batas ukuran kiriman
if (
    empty($_POST) &&
    empty($_FILES) &&
    (int)($_SERVER['CONTENT_LENGTH'] ?? 0) > 0
) {
    json_out([
        'message' => 'Ukuran data melebihi batas server (post_max_size = '
            . ini_get('post_max_size') . ').'
    ], 413);
}

// ---------- 1. Validasi input ----------
$id_kategori = (int)($_POST['id_kategori'] ?? 0);
$judul = trim((string)($_POST['judul_laporan'] ?? ''));
$lokasi = trim((string)($_POST['lokasi'] ?? ''));
$tanggal = trim((string)($_POST['tanggal_kejadian'] ?? ''));
$kronologi = trim((string)($_POST['kronologi'] ?? ''));

if ($id_kategori <= 0) {
    json_out(['message' => 'Kategori pengaduan wajib dipilih'], 400);
}

if (panjang_teks($judul) < 10 || panjang_teks($judul) > 150) {
    json_out(['message' => 'Judul pengaduan harus 10-150 karakter'], 400);
}

if ($lokasi === '' || panjang_teks($lokasi) > 150) {
    json_out(['message' => 'Lokasi kejadian wajib diisi (maksimal 150 karakter)'], 400);
}

$tgl = DateTime::createFromFormat('!Y-m-d', $tanggal);

if (!$tgl || $tgl->format('Y-m-d') !== $tanggal) {
    json_out(['message' => 'Format tanggal kejadian tidak valid'], 400);
}

if ($tgl > new DateTime('today')) {
    json_out(['message' => 'Tanggal kejadian tidak boleh lebih dari hari ini'], 400);
}

if (panjang_teks($kronologi) < 10) {
    json_out(['message' => 'Kronologi terlalu singkat, minimal 10 karakter'], 400);
}

// Validasi berkas
$daftar_berkas = periksa_berkas_upload_multi('bukti');

// ---------- 2. Simpan laporan lewat stored procedure ----------
// sp_buat_laporan menyimpan laporan + bukti dalam satu transaksi. Berkas fisik
// tetap ditangani PHP; prosedur hanya menerima daftar path-nya sebagai JSONB.
$path_tersimpan = [];
$daftarBukti = [];

try {
    if ($daftar_berkas !== []) {
        // Satu folder acak per pengajuan (tidak bergantung id_laporan yang
        // baru diketahui setelah prosedur dijalankan).
        $folderBatch = 'laporan/' . bin2hex(random_bytes(8));

        foreach ($daftar_berkas as $berkas) {
            $path = simpan_berkas_upload($berkas, $folderBatch);
            $path_tersimpan[] = $path;

            $daftarBukti[] = [
                'nama_file' => $berkas['nama'],
                'path_file' => $path,
                'jenis_file' => $berkas['mime'],
            ];
        }
    }

    $st = $pdo->prepare(
        'CALL sp_buat_laporan(
            CAST(:mhs AS int),
            CAST(:kat AS smallint),
            CAST(:judul AS varchar),
            CAST(:lokasi AS varchar),
            CAST(:tgl AS date),
            CAST(:kronologi AS text),
            CAST(:bukti AS jsonb),
            NULL,
            NULL
        )'
    );

    $st->execute([
        ':mhs' => $id_mahasiswa,
        ':kat' => $id_kategori,
        ':judul' => $judul,
        ':lokasi' => $lokasi,
        ':tgl' => $tanggal,
        ':kronologi' => $kronologi,
        ':bukti' => json_encode(
            $daftarBukti,
            JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES
        ),
    ]);

    $baris = $st->fetch();
    $st->closeCursor();

    $id_laporan = (int)$baris['o_id_laporan'];
    $no_tiket = (string)$baris['o_no_tiket'];

} catch (PDOException $e) {
    foreach ($path_tersimpan as $path) {
        @unlink(folder_uploads() . '/' . $path);
    }

    // 22023 = kategori tidak ditemukan (validasi di dalam prosedur)
    if ($e->getCode() === '22023') {
        json_out(['message' => 'Kategori pengaduan tidak ditemukan'], 400);
    }

    // 23514 = pelanggaran CHECK (mis. judul/kronologi terlalu pendek)
    if ($e->getCode() === '23514') {
        json_out(['message' => 'Data laporan tidak memenuhi aturan validasi. Periksa kembali judul, kronologi, dan tanggal.'], 400);
    }

    throw $e;

} catch (Throwable $e) {
    foreach ($path_tersimpan as $path) {
        @unlink(folder_uploads() . '/' . $path);
    }

    throw $e;
}

// ---------- 3. Kirim email kepada petugas unit ----------
// Bagian ini berjalan SETELAH commit.
// Kegagalan email tidak membatalkan laporan.

try {
    $st = $pdo->prepare(
        "SELECT
            u.nama,
            u.email
         FROM kategori k
         JOIN users u ON u.id_unit = k.id_unit
         WHERE k.id_kategori = :kategori
           AND u.role = 'unit'
         ORDER BY u.id_user"
    );

    $st->execute([':kategori' => $id_kategori]);
    $petugas = $st->fetchAll();

    $noTiket = $no_tiket;

    $pesan = 
        "Ada laporan pengaduan baru yang masuk ke SIPEKA.\n\n" .
        "Nomor tiket: {$noTiket}\n" .
        "Judul laporan: {$judul}\n" .
        "Lokasi kejadian: {$lokasi}\n" .
        "Tanggal kejadian: {$tanggal}\n\n" .
        "Silakan login ke portal unit SIPEKA untuk memeriksa " .
        "dan memproses laporan tersebut.";

    foreach ($petugas as $p) {
        kirimEmailSipeka(
            $p['email'],
            $p['nama'],
            'Laporan Baru - ' . $noTiket,
            $pesan
        );
    }

} catch (Throwable $e) {
    // Jangan gagalkan laporan jika pengiriman email bermasalah.
    error_log(
        'Notifikasi Gmail laporan baru gagal: ' . $e->getMessage()
    );
}

// ---------- 4. Respons API ----------
json_out([
    'message' => 'Pengaduan berhasil diajukan',
    'id_laporan' => $id_laporan,
    'no_tiket' => $no_tiket,
], 201);
