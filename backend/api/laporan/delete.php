<?php
// POST /backend/api/laporan/delete.php
// Body JSON: { "tiket": "SPK-2026-00012" }
//
// SOFT DELETE: laporan TIDAK dihapus dari database. Baris hanya ditandai
// lewat kolom `dihapus_at` sehingga hilang dari dashboard/daftar mahasiswa
// dan unit, tetapi tetap tersimpan utuh untuk keperluan audit.
//
// Mahasiswa hanya dapat menghapus (menyembunyikan) laporan MILIKNYA yang
// masih berstatus 'menunggu'. Laporan yang sudah diproses tidak bisa
// disembunyikan agar jejak audit tetap lengkap.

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
                . '" sehingga tidak dapat dihapus dari dashboard.',
        ], 409);
    }

    $st = $pdo->prepare(
        'UPDATE laporan SET dihapus_at = now() WHERE id_laporan = :id'
    );
    $st->execute([':id' => $id_laporan]);

    $pdo->commit();
} catch (PDOException $e) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    throw $e;
} catch (Throwable $e) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    throw $e;
}

json_out([
    'message' => 'Laporan berhasil dihapus dari dashboard. Data tetap tersimpan untuk audit.',
]);
