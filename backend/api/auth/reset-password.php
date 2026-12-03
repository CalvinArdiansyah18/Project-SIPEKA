<?php
// POST /backend/api/auth/reset-password.php
// Body JSON : { "token": "...", "password": "...", "konfirmasi": "..." }
// Khusus akun mahasiswa. Token sekali pakai dan kedaluwarsa 60 menit.

require __DIR__ . '/../../config/bootstrap.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    json_out(['message' => 'Method tidak diizinkan, gunakan POST'], 405);
}

$in = json_in();
$token = trim((string)($in['token'] ?? ''));
$baru = (string)($in['password'] ?? '');
$konfirmasi = (string)($in['konfirmasi'] ?? '');

if ($token === '') {
    json_out(['message' => 'Tautan atur ulang tidak valid'], 400);
}
if ($baru === '' || $konfirmasi === '') {
    json_out(['message' => 'Kata sandi baru dan konfirmasi wajib diisi'], 400);
}
if (strlen($baru) < 8) {
    json_out(['message' => 'Kata sandi baru minimal 8 karakter'], 400);
}
if (strlen($baru) > 72) {
    json_out(['message' => 'Kata sandi baru maksimal 72 karakter'], 400);
}
if ($baru !== $konfirmasi) {
    json_out(['message' => 'Konfirmasi kata sandi tidak cocok'], 400);
}

$tokenHash = hash('sha256', $token);

$st = $pdo->prepare(
    "SELECT t.id_reset, t.id_user
     FROM password_reset_tokens t
     JOIN users u ON u.id_user = t.id_user
     WHERE t.token_hash = :hash
       AND t.used_at IS NULL
       AND t.expires_at > now()
       AND u.role = 'mahasiswa'
     LIMIT 1"
);
$st->execute([':hash' => $tokenHash]);
$row = $st->fetch();

if (!$row) {
    json_out(['message' => 'Tautan atur ulang tidak valid atau sudah kedaluwarsa'], 400);
}

try {
    $pdo->beginTransaction();

    $st = $pdo->prepare('UPDATE users SET password_hash = :hash WHERE id_user = :id');
    $st->execute([
        ':hash' => password_hash($baru, PASSWORD_BCRYPT),
        ':id' => $row['id_user'],
    ]);

    $st = $pdo->prepare('UPDATE password_reset_tokens SET used_at = now() WHERE id_reset = :id');
    $st->execute([':id' => $row['id_reset']]);

    // Bersihkan sisa token lain milik akun ini.
    $st = $pdo->prepare('DELETE FROM password_reset_tokens WHERE id_user = :id AND id_reset <> :rid');
    $st->execute([':id' => $row['id_user'], ':rid' => $row['id_reset']]);

    $pdo->commit();
} catch (Throwable $e) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    throw $e;
}

json_out(['message' => 'Kata sandi berhasil diperbarui. Silakan masuk kembali.']);
