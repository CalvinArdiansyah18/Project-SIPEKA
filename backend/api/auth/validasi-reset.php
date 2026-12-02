<?php
// GET /backend/api/auth/validasi-reset.php?token=...
// Cek apakah token reset masih berlaku, agar halaman reset bisa menampilkan
// status "tautan tidak valid" sebelum pengguna mengisi formulir.

require __DIR__ . '/../../config/bootstrap.php';

if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
    json_out(['message' => 'Method tidak diizinkan, gunakan GET'], 405);
}

$token = trim((string)($_GET['token'] ?? ''));
if ($token === '') {
    json_out(['valid' => false]);
}

$st = $pdo->prepare(
    "SELECT 1
     FROM password_reset_tokens t
     JOIN users u ON u.id_user = t.id_user
     WHERE t.token_hash = :hash
       AND t.used_at IS NULL
       AND t.expires_at > now()
       AND u.role = 'mahasiswa'
     LIMIT 1"
);
$st->execute([':hash' => hash('sha256', $token)]);

json_out(['valid' => (bool)$st->fetchColumn()]);
