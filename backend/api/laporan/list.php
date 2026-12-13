<?php
// GET /backend/api/laporan/list.php?status=all&q=
// Riwayat pengaduan milik mahasiswa yang sedang login.
//
// Parameter (opsional):
//   status   : all | menunggu | dalam_penanganan | selesai | ditolak
//   q        : kata kunci (no. tiket, judul, atau nama kategori)
//   page     : halaman (default 1)
//   per_page : jumlah baris per halaman (default 10, maks 100)
//   limit    : (lama) jumlah baris maksimal; diabaikan bila per_page diisi
//
// Jawaban: { "laporan": [ { id_laporan, no_tiket, nama_kategori, nama_unit, judul_laporan,
//                           lokasi, tanggal_kejadian, tanggal_lapor, status } ],
//            "pagination": { "page", "per_page", "total", "total_pages" } }

require __DIR__ . '/../../config/bootstrap.php';
require __DIR__ . '/../../config/laporan-helper.php';

if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
    json_out(['message' => 'Method tidak diizinkan, gunakan GET'], 405);
}

$user = butuh_login('mahasiswa');
$id_mahasiswa = $user['id_mahasiswa'];
if ($id_mahasiswa === null) {
    json_out(['message' => 'Profil mahasiswa tidak ditemukan'], 404);
}

$where = ['l.id_mahasiswa = :me', 'l.dihapus_at IS NULL'];
$params = [':me' => $id_mahasiswa];

$status = trim($_GET['status'] ?? 'all');
if ($status !== '' && $status !== 'all') {
    $kondisi = kondisi_status('l.status');
    if (!isset($kondisi[$status])) {
        json_out(['message' => 'Filter status tidak dikenal'], 400);
    }
    $where[] = $kondisi[$status];
}

$q = trim($_GET['q'] ?? '');
if ($q !== '') {
    // nama parameter harus berbeda-beda pada PDO pgsql
    $where[] = '(' . sql_no_tiket('l.') . ' ILIKE :q1 OR l.judul_laporan ILIKE :q2 OR k.nama_kategori ILIKE :q3)';
    $like = '%' . addcslashes($q, '%_\\') . '%';
    foreach ([':q1', ':q2', ':q3'] as $p) {
        $params[$p] = $like;
    }
}

$perPage = isset($_GET['per_page'])
    ? max(1, min(100, (int)$_GET['per_page']))
    : (isset($_GET['limit']) ? max(1, min(100, (int)$_GET['limit'])) : 5);
$page = max(1, (int)($_GET['page'] ?? 1));

$acuanSla = sql_acuan_sla('l.tanggal_lapor', 'l.id_laporan');
$dariSql = 'FROM laporan  l
        JOIN kategori k  ON k.id_kategori = l.id_kategori
        JOIN unit     un ON un.id_unit    = k.id_unit
        WHERE ' . implode(' AND ', $where);

// total baris (untuk paginasi), memakai filter yang sama dengan daftar
$st = $pdo->prepare('SELECT COUNT(*) ' . $dariSql);
foreach ($params as $k => $v) {
    $st->bindValue($k, $v, is_int($v) ? PDO::PARAM_INT : PDO::PARAM_STR);
}
$st->execute();
$total = (int)$st->fetchColumn();

$totalPages = max(1, (int)ceil($total / $perPage));
if ($page > $totalPages) {
    $page = $totalPages;
}
$offset = ($page - 1) * $perPage;

$sql = 'SELECT l.id_laporan,
            ' . sql_no_tiket('l.') . ' AS no_tiket,
            k.nama_kategori,
            un.nama_unit,
            l.judul_laporan,
            l.lokasi,
            l.tanggal_kejadian,
            l.tanggal_lapor,
            l.status,
            (SELECT COUNT(*) FROM tanggapan t WHERE t.id_laporan = l.id_laporan) AS jumlah_tanggapan,
            ' . $acuanSla . ' AS sla_acuan
        ' . $dariSql . '
        ORDER BY l.tanggal_lapor DESC, l.id_laporan DESC
        LIMIT :lim OFFSET :off';

$st = $pdo->prepare($sql);
foreach ($params as $k => $v) {
    $st->bindValue($k, $v, is_int($v) ? PDO::PARAM_INT : PDO::PARAM_STR);
}
$st->bindValue(':lim', $perPage, PDO::PARAM_INT);
$st->bindValue(':off', $offset, PDO::PARAM_INT);
$st->execute();

$laporan = array_map(function ($r) {
    $jumlahTanggapan = (int)$r['jumlah_tanggapan'];
    $sla = sla_meta((string)$r['status'], $r['sla_acuan'], $jumlahTanggapan);

    $r['id_laporan'] = (int)$r['id_laporan'];
    $r['jumlah_tanggapan'] = $jumlahTanggapan;
    $r['tanggal_lapor'] = iso_waktu($r['tanggal_lapor']);
    unset($r['sla_acuan']);
    return array_merge($r, $sla);
}, $st->fetchAll());

json_out([
    'laporan' => $laporan,
    'pagination' => [
        'page' => $page,
        'per_page' => $perPage,
        'total' => $total,
        'total_pages' => $totalPages,
    ],
]);
