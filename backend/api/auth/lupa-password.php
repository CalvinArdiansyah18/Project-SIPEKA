<?php
// POST /backend/api/auth/lupa-password.php
// Body JSON : { "email": "..." }
// Khusus akun mahasiswa. Selalu membalas pesan generik agar keberadaan
// email tidak dapat ditebak (anti-enumerasi).

require __DIR__ . '/../../config/bootstrap.php';
require_once __DIR__ . '/../../config/mail.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    json_out(['message' => 'Method tidak diizinkan, gunakan POST'], 405);
}

$in = json_in();
$email = strtolower(trim($in['email'] ?? ''));

if ($email === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
    json_out(['message' => 'Format email tidak valid'], 400);
}

$pesanGenerik = 'Jika email terdaftar sebagai akun mahasiswa, tautan atur ulang kata sandi telah dikirim. Periksa kotak masuk Anda.';
$menitBerlaku = 60;

// Cari akun mahasiswa berdasarkan email.
$st = $pdo->prepare(
    "SELECT u.id_user, u.nama, u.email
     FROM users u
     JOIN mahasiswa m ON m.id_user = u.id_user
     WHERE LOWER(u.email) = :email AND u.role = 'mahasiswa'
     LIMIT 1"
);
$st->execute([':email' => $email]);
$u = $st->fetch();

if (!$u) {
    json_out(['message' => $pesanGenerik]);
}

// Rate limit sederhana: maksimal 3 permintaan per 10 menit per akun.
$st = $pdo->prepare(
    'SELECT COUNT(*) FROM password_reset_tokens
     WHERE id_user = :id AND created_at > now() - interval \'10 minutes\''
);
$st->execute([':id' => $u['id_user']]);
if ((int)$st->fetchColumn() >= 3) {
    error_log('Permintaan reset sandi terlalu sering untuk id_user ' . $u['id_user']);
    json_out(['message' => $pesanGenerik]);
}

$token = bin2hex(random_bytes(32));          // token asli hanya dikirim via email
$tokenHash = hash('sha256', $token);

try {
    $pdo->beginTransaction();

    // Invalidasi tautan lama, tetapi barisnya tetap disimpan agar hitungan
    // rate limit (created_at 10 menit terakhir) tetap akurat.
    $st = $pdo->prepare(
        'UPDATE password_reset_tokens SET used_at = now()
         WHERE id_user = :id AND used_at IS NULL'
    );
    $st->execute([':id' => $u['id_user']]);

    // Bersihkan baris lama di luar jendela rate limit (sudah tidak dipakai).
    $st = $pdo->prepare(
        "DELETE FROM password_reset_tokens
         WHERE id_user = :id
           AND created_at <= now() - interval '10 minutes'
           AND (used_at IS NOT NULL OR expires_at < now())"
    );
    $st->execute([':id' => $u['id_user']]);

    $st = $pdo->prepare(
        "INSERT INTO password_reset_tokens (id_user, token_hash, expires_at)
         VALUES (:id, :hash, now() + interval '60 minutes')"
    );
    $st->execute([
        ':id' => $u['id_user'],
        ':hash' => $tokenHash,
    ]);

    $pdo->commit();
} catch (Throwable $e) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    throw $e;
}

// Kegagalan email tidak mengubah jawaban ke pengguna (tetap generik).
if (!kirimEmailResetSandi($u['email'], $u['nama'], $token, $menitBerlaku)) {
    error_log('Email reset sandi gagal dikirim untuk id_user ' . $u['id_user']);
}

json_out(['message' => $pesanGenerik]);
