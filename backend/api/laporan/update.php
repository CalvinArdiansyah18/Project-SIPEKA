<?php
// POST /backend/api/laporan/update.php
// Body JSON: { "tiket": "SPK-2026-00012", "judul_laporan": "...", "lokasi": "...",
//              "tanggal_kejadian": "YYYY-MM-DD", "kronologi": "..." }
//
// Mahasiswa hanya dapat mengubah laporan MILIKNYA yang masih berstatus
// 'menunggu' (belum divalidasi/ditangani unit). Kategori tidak diubah agar
// disposisi unit tidak berubah di tengah proses.

require __DIR__ . '/../../config/bootstrap.php';
require __DIR__ . '/../../config/laporan-helper.php';

date_default_timezone_set('Asia/Jakarta');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    json_out(['message' => 'Method tidak diizinkan, gunakan POST'], 405);
}

$user = butuh_login('mahasiswa');
$id_mahasiswa = $user['id_mahasiswa'];

if ($id_mahasiswa === null) {
    json_out(['message' => 'Profil mahasiswa tidak ditemukan'], 404);
}

$in = json_in();

$id_laporan = id_dari_tiket((string)($in['tiket'] ?? ''));
if ($id_laporan === null) {
    json_out(['message' => 'Format nomor tiket tidak valid'], 400);
}

// ---------- 1. Validasi input ----------
$judul = trim((string)($in['judul_laporan'] ?? ''));
$lokasi = trim((string)($in['lokasi'] ?? ''));
$tanggal = trim((string)($in['tanggal_kejadian'] ?? ''));
$kronologi = trim((string)($in['kronologi'] ?? ''));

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

// ---------- 2. Periksa kepemilikan & status, lalu simpan ----------
try {
    $pdo->beginTransaction();

    $st = $pdo->prepare(
        'SELECT status, dihapus_at
           FROM laporan
          WHERE id_laporan = :id AND id_mahasiswa = :me
          FOR UPDATE'
    );
    $st->execute([':id' => $id_laporan, ':me' => $id_mahasiswa]);
    $row = $st->fetch();

    if (!$row || $row['dihapus_at'] !== null) {
        $pdo->rollBack();
        json_out(['message' => 'Laporan tidak ditemukan'], 404);
    }

    if ($row['status'] !== 'menunggu') {
        $pdo->rollBack();
        json_out([
            'message' => 'Laporan sudah "' . $row['status']
                . '" sehingga tidak dapat diubah lagi.',
        ], 409);
    }

    $st = $pdo->prepare(
        'UPDATE laporan
            SET judul_laporan = :judul,
                lokasi = :lokasi,
                tanggal_kejadian = CAST(:tgl AS date),
                kronologi = :kronologi,
                updated_at = now()
          WHERE id_laporan = :id'
    );
    $st->execute([
        ':judul' => $judul,
        ':lokasi' => $lokasi,
        ':tgl' => $tanggal,
        ':kronologi' => $kronologi,
        ':id' => $id_laporan,
    ]);

    $pdo->commit();
} catch (PDOException $e) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }

    if ($e->getCode() === '23514') {
        json_out(['message' => 'Data laporan tidak memenuhi aturan validasi'], 400);
    }

    throw $e;
} catch (Throwable $e) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    throw $e;
}

json_out([
    'message' => 'Laporan berhasil diperbarui.',
    'laporan' => [
        'no_tiket' => (string)($in['tiket'] ?? ''),
        'judul_laporan' => $judul,
        'lokasi' => $lokasi,
        'tanggal_kejadian' => $tanggal,
        'kronologi' => $kronologi,
    ],
]);
