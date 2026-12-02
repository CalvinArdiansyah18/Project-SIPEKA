<?php
require_once __DIR__ . '/../../vendor/autoload.php';

use PHPMailer\PHPMailer\PHPMailer;

$dotenv = Dotenv\Dotenv::createImmutable(dirname(__DIR__, 2));
$dotenv->safeLoad();

/**
 * Mengirim email notifikasi SIPEKA.
 * Kegagalan email tidak akan menggagalkan proses utama aplikasi.
 */
function kirimEmailSipeka(
    string $tujuan,
    string $nama,
    string $subjek,
    string $pesan
): bool {
    if (strtolower($_ENV['MAIL_ENABLED'] ?? 'false') !== 'true') {
        return false;
    }

    if (!filter_var($tujuan, FILTER_VALIDATE_EMAIL)) {
        error_log('Email SIPEKA tidak valid: ' . $tujuan);
        return false;
    }

    try {
        $mail = new PHPMailer(true);

        $mail->isSMTP();
        $mail->Host = $_ENV['MAIL_HOST'] ?? 'smtp.gmail.com';
        $mail->SMTPAuth = true;
        $mail->Username = $_ENV['MAIL_USERNAME'] ?? '';
        $mail->Password = $_ENV['MAIL_PASSWORD'] ?? '';
        $mail->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;
        $mail->Port = (int)($_ENV['MAIL_PORT'] ?? 587);

        $mail->CharSet = 'UTF-8';
        $mail->setFrom(
            $_ENV['MAIL_FROM_EMAIL'] ?? '',
            $_ENV['MAIL_FROM_NAME'] ?? 'SIPEKA'
        );

        $mail->addAddress($tujuan, $nama);
        $mail->isHTML(true);
        $mail->Subject = $subjek;

        $namaAman = htmlspecialchars($nama, ENT_QUOTES, 'UTF-8');
        $pesanAman = nl2br(
            htmlspecialchars($pesan, ENT_QUOTES, 'UTF-8')
        );

        $mail->Body = "
            <div style='font-family:Arial,sans-serif;line-height:1.6'>
                <h2>Notifikasi SIPEKA</h2>
                <p>Halo, {$namaAman}.</p>
                <p>{$pesanAman}</p>
                <p>Silakan masuk ke aplikasi SIPEKA untuk melihat
                informasi lebih lanjut.</p>
                <hr>
                <small>Email otomatis dari Sistem Pengaduan
                Kampus (SIPEKA). Mohon tidak membalas email ini.</small>
            </div>
        ";

        $mail->AltBody = "Halo, {$nama}\n\n{$pesan}\n\nSilakan masuk ke aplikasi SIPEKA.";

        return $mail->send();
    } catch (Throwable $e) {
        error_log('Gagal mengirim email SIPEKA: ' . $e->getMessage());
        return false;
    }
}

/**
 * URL dasar aplikasi untuk menyusun tautan di email.
 * Prioritas: env APP_URL, lalu diturunkan dari SCRIPT_NAME relatif root project
 * (bagian sebelum "/backend/"), sehingga tidak memakai path filesystem.
 */
function urlDasarSipeka(): string {
    $appUrl = env_atau('APP_URL');
    if ($appUrl !== null) {
        return rtrim($appUrl, '/');
    }

    $skema = 'http';
    if (
        (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
        || (($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https')
    ) {
        $skema = 'https';
    }

    $host = $_SERVER['HTTP_HOST'] ?? 'localhost';

    // Contoh: "/Project-SIPEKA/backend/api/auth/lupa-password.php" -> "/Project-SIPEKA"
    //          "/backend/api/auth/lupa-password.php"                -> "" (root domain)
    $skrip = str_replace('\\', '/', $_SERVER['SCRIPT_NAME'] ?? '');
    $pos = strpos($skrip, '/backend/');
    $base = $pos !== false ? rtrim(substr($skrip, 0, $pos), '/') : '';

    return $skema . '://' . $host . $base;
}

/**
 * Mengirim email berisi tautan reset kata sandi.
 * Mengembalikan true bila email berhasil dikirim.
 */
function kirimEmailResetSandi(
    string $tujuan,
    string $nama,
    string $token,
    int $menitBerlaku
): bool {
    $tautan = urlDasarSipeka()
        . '/frontend/content/auth/reset-password.php?token='
        . rawurlencode($token);

    $pesan = "Kami menerima permintaan untuk mengatur ulang kata sandi akun SIPEKA Anda.\n\n"
        . "Buka tautan berikut untuk membuat kata sandi baru (berlaku {$menitBerlaku} menit):\n"
        . $tautan . "\n\n"
        . "Jika Anda tidak meminta pengaturan ulang kata sandi, abaikan email ini. "
        . "Kata sandi Anda tidak akan berubah.";

    return kirimEmailSipeka(
        $tujuan,
        $nama,
        'Atur Ulang Kata Sandi SIPEKA',
        $pesan
    );
}

/**
 * Mengambil data laporan dan email mahasiswa pemilik laporan.
 */
function ambilDataEmailMahasiswa(PDO $pdo, int $idLaporan): ?array {
    $sql = "
        SELECT
            l.id_laporan,
            l.judul_laporan,
            l.status,
            l.tanggal_lapor,
            m.id_user,
            u.nama,
            u.email
        FROM laporan l
        JOIN mahasiswa m ON m.id_mahasiswa = l.id_mahasiswa
        JOIN users u ON u.id_user = m.id_user
        WHERE l.id_laporan = :id
        LIMIT 1
    ";

    $stmt = $pdo->prepare($sql);
    $stmt->execute([':id' => $idLaporan]);

    $data = $stmt->fetch();
    return $data ?: null;
}

/**
 * Menghasilkan nomor tiket laporan.
 */
function tiketEmailSipeka(array $laporan): string {
    return 'SPK-' .
        date('Y', strtotime($laporan['tanggal_lapor'])) .
        '-' .
        str_pad((string)$laporan['id_laporan'], 5, '0', STR_PAD_LEFT);
}
