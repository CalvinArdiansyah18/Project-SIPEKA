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
        $mail->Port = (int) ($_ENV['MAIL_PORT'] ?? 587);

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
    <table width='100%' align='center' cellpadding='0' cellspacing='0'
           style='width:100%; background:#ffffff; border-collapse:collapse;'>
                    <!-- BANNER HEADER -->
                    <tr>
                        <td background='https://project-sipeka.my.id/frontend/assets/images/backgrounds/gedungSipil.jpg' style='background-color:#1769aa; background-image:url(https://project-sipeka.my.id/frontend/assets/images/backgrounds/gedungSipil.jpg); background-position:center; background-size:cover; background-repeat:no-repeat; padding:40px 25px; text-align:center; color:#ffffff;'>
                            <div style='font-size:25px;
                                letter-spacing:3px; font-weight:bold;
                                color:#dbeafe;'>
                                SISTEM INFORMASI
                            </div>

                            <h1 style='margin:12px 0 5px;
                                font-size:40px; color:#ffffff;
                                letter-spacing:2px;'>
                                SIPEKA
                            </h1>

                            <p style='margin:0; font-size:22px;
                                color:#e0f2fe;'>
                                Sistem Pengaduan Kampus
                            </p>

                            <div style='margin:22px auto 0;
                                width:55px; height:4px;
                                background:#7dd3fc;
                                border-radius:10px;'>
                            </div>
                        </td>
                    </tr>

                    <!-- ISI EMAIL -->
                    <tr>
                        <td style='padding:35px 30px 25px;'>

                            <h2 style='margin:0 0 15px;
                                color:#16345c; font-size:22px;'>
                                Halo, {$namaAman}!
                            </h2>

                            <p style='font-size:15px;
                                line-height:1.8; color:#526174;
                                margin-bottom:22px;'>
                                Ada informasi terbaru untuk kamu
                                dari aplikasi <b>SIPEKA</b>.
                            </p>

                            <!-- KARTU PESAN -->
                            <div style='background:#f0f7ff;
                                border-left:5px solid #2584d8;
                                padding:20px;
                                border-radius:8px;
                                margin-bottom:25px;'>

                                <p style='margin:0 0 8px;
                                    color:#1769aa;
                                    font-size:13px;
                                    font-weight:bold;
                                    text-transform:uppercase;
                                    letter-spacing:1px;'>
                                    Informasi Notifikasi
                                </p>

                                <div style='font-size:15px;
                                    line-height:1.8;
                                    color:#334155;'>
                                    {$pesanAman}
                                </div>
                            </div>

                            <p style='font-size:14px;
                                line-height:1.8; color:#64748b;'>
                                Yuk, buka aplikasi SIPEKA untuk melihat
                                detail informasi dan perkembangan
                                laporan kamu.
                            </p>

                            <!-- TOMBOL -->
                            <div style='text-align:center; margin:30px 0;'>
                                <a href='https://project-sipeka.my.id/frontend/content/auth/login.php'
                                   style='display:inline-block; background:#1769aa;
                                   color:#ffffff; text-decoration:none;
                                   padding:14px 32px; border-radius:8px;
                                   font-size:14px; font-weight:bold;'>
                                    Buka Aplikasi SIPEKA
                                </a>
                            </div>

                            <p style='font-size:13px;
                                color:#94a3b8; line-height:1.7;
                                text-align:center;'>
                                Terima kasih telah menggunakan
                                layanan SIPEKA.
                            </p>

                        </td>
                    </tr>

                    <!-- FOOTER -->
                    <tr>
                        <td style='background:#f1f5f9;
                            padding:22px 25px;
                            text-align:center;'>

                            <p style='margin:0 0 7px;
                                font-size:13px;
                                color:#475569;
                                font-weight:bold;'>
                                SIPEKA - Sistem Pengaduan Kampus
                            </p>

                            <p style='margin:0;
                                font-size:11px;
                                color:#94a3b8;
                                line-height:1.7;'>
                                Email ini dikirim secara otomatis
                                oleh sistem SIPEKA.<br>
                                Mohon tidak membalas email ini.
                            </p>

                        </td>
                    </tr>
                    <tr>
                        <td style='background-color:#eef3f9; padding:18px 12px 12px;
                            text-align:center; font-size:11px; color:#94a3b8;'>
                            &copy; " . date('Y') . " SIPEKA. All rights reserved.
                        </td>
                    </tr>
                </table>
";
        $mail->AltBody = "Halo, {$namaAman}!\n\n{$pesanAman}\n\n"
            . "Silakan buka aplikasi SIPEKA untuk informasi lebih lanjut.";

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

    if (strtolower($_ENV['MAIL_ENABLED'] ?? 'false') !== 'true') {
        return false;
    }

    if (!filter_var($tujuan, FILTER_VALIDATE_EMAIL)) {
        error_log('Email reset sandi tidak valid: ' . $tujuan);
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
        $mail->Port = (int) ($_ENV['MAIL_PORT'] ?? 587);

        $mail->CharSet = 'UTF-8';
        $mail->setFrom(
            $_ENV['MAIL_FROM_EMAIL'] ?? '',
            $_ENV['MAIL_FROM_NAME'] ?? 'SIPEKA'
        );

        $mail->addAddress($tujuan, $nama);
        $mail->isHTML(true);
        $mail->Subject = 'Atur Ulang Kata Sandi SIPEKA';

        $namaAman = htmlspecialchars($nama, ENT_QUOTES, 'UTF-8');
        $tautanAman = htmlspecialchars($tautan, ENT_QUOTES, 'UTF-8');
        $menitAman = (int) $menitBerlaku;

        $mail->Body = "
        <table width='100%' align='center' cellpadding='0' cellspacing='0'
            style='width:100%; background:#ffffff; border-collapse:collapse;'>

            <!-- BANNER HEADER -->
            <tr>
                <td background='https://project-sipeka.my.id/frontend/assets/images/backgrounds/gedungSipil.jpg'
                    style='background-color:#1769aa;
                    background-image:url(https://project-sipeka.my.id/frontend/assets/images/backgrounds/gedungSipil.jpg);
                    background-position:center;
                    background-size:cover;
                    background-repeat:no-repeat;
                    padding:40px 25px;
                    text-align:center;
                    color:#ffffff;'>

                    <div style='font-size:25px;
                        letter-spacing:3px;
                        font-weight:bold;
                        color:#dbeafe;'>
                        SISTEM INFORMASI
                    </div>

                    <h1 style='margin:12px 0 5px;
                        font-size:40px;
                        color:#ffffff;
                        letter-spacing:2px;'>
                        SIPEKA
                    </h1>

                    <p style='margin:0;
                        font-size:22px;
                        color:#e0f2fe;'>
                        Sistem Pengaduan Kampus
                    </p>

                    <div style='margin:22px auto 0;
                        width:55px;
                        height:4px;
                        background:#7dd3fc;
                        border-radius:10px;'>
                    </div>

                </td>
            </tr>

            <!-- ISI EMAIL -->
            <tr>
                <td style='padding:35px 30px 25px;'>

                    <h2 style='margin:0 0 15px;
                        color:#16345c;
                        font-size:22px;'>
                        Halo, {$namaAman}!
                    </h2>

                    <p style='font-size:15px;
                        line-height:1.8;
                        color:#526174;
                        margin-bottom:22px;'>
                        Kami menerima permintaan untuk mengatur ulang
                        kata sandi akun <b>SIPEKA</b> Anda.
                    </p>

                    <!-- KARTU PESAN -->
                    <div style='background:#f0f7ff;
                        border-left:5px solid #2584d8;
                        padding:20px;
                        border-radius:8px;
                        margin-bottom:25px;'>

                        <p style='margin:0 0 8px;
                            color:#1769aa;
                            font-size:13px;
                            font-weight:bold;
                            text-transform:uppercase;
                            letter-spacing:1px;'>
                            Permintaan Reset Kata Sandi
                        </p>

                        <div style='font-size:15px;
                            line-height:1.8;
                            color:#334155;'>

                            Silakan klik tombol di bawah ini untuk
                            membuat kata sandi baru akun SIPEKA Anda.

                            <br><br>

                            Tautan ini hanya berlaku selama
                            <b>{$menitAman} menit</b> sejak email diterima.

                        </div>
                    </div>

                    <!-- TOMBOL RESET -->
                    <div style='text-align:center; margin:30px 0;'>

                        <a href='{$tautanAman}'
                            style='display:inline-block;
                            background:#1769aa;
                            color:#ffffff;
                            text-decoration:none;
                            padding:14px 32px;
                            border-radius:8px;
                            font-size:14px;
                            font-weight:bold;'>
                            Reset Kata Sandi
                        </a>

                    </div>

                    <!-- LINK ALTERNATIF -->
                    <p style='font-size:13px;
                        line-height:1.8;
                        color:#64748b;'>
                        Jika tombol tidak dapat digunakan, salin dan buka
                        tautan berikut melalui browser Anda:
                    </p>

                    <p style='font-size:13px;
                        line-height:1.8;
                        word-break:break-all;'>
                        <a href='{$tautanAman}'
                            style='color:#1769aa;'>
                            {$tautanAman}
                        </a>
                    </p>

                    <!-- PERINGATAN KEAMANAN -->
                    <div style='background:#fff7ed;
                        border-left:5px solid #f59e0b;
                        padding:18px;
                        border-radius:8px;
                        margin:25px 0;'>

                        <p style='margin:0;
                            font-size:14px;
                            line-height:1.8;
                            color:#92400e;'>
                            <b>Perhatian Keamanan</b><br>
                            Jika Anda tidak meminta pengaturan ulang
                            kata sandi, abaikan email ini.
                            Kata sandi akun Anda tidak akan berubah
                            selama tautan reset tidak digunakan.
                        </p>

                    </div>

                    <p style='font-size:13px;
                        color:#94a3b8;
                        line-height:1.7;
                        text-align:center;'>
                        Terima kasih telah menggunakan layanan SIPEKA.
                    </p>

                </td>
            </tr>

            <!-- FOOTER -->
            <tr>
                <td style='background:#f1f5f9;
                    padding:22px 25px;
                    text-align:center;'>

                    <p style='margin:0 0 7px;
                        font-size:13px;
                        color:#475569;
                        font-weight:bold;'>
                        SIPEKA - Sistem Pengaduan Kampus
                    </p>

                    <p style='margin:0;
                        font-size:11px;
                        color:#94a3b8;
                        line-height:1.7;'>
                        Email ini dikirim secara otomatis
                        oleh sistem SIPEKA.<br>
                        Mohon tidak membalas email ini.
                    </p>

                </td>
            </tr>

            <tr>
                <td style='background-color:#eef3f9;
                    padding:18px 12px 12px;
                    text-align:center;
                    font-size:11px;
                    color:#94a3b8;'>
                    &copy; " . date('Y') . " SIPEKA. All rights reserved.
                </td>
            </tr>

        </table>
        ";

        $mail->AltBody =
            "Halo, {$nama}!\n\n"
            . "Kami menerima permintaan untuk mengatur ulang "
            . "kata sandi akun SIPEKA Anda.\n\n"
            . "Buka tautan berikut untuk membuat kata sandi baru:\n"
            . $tautan . "\n\n"
            . "Tautan berlaku selama {$menitAman} menit.\n\n"
            . "Jika Anda tidak meminta pengaturan ulang kata sandi, "
            . "abaikan email ini. Kata sandi Anda tidak akan berubah.";

        return $mail->send();

    } catch (Throwable $e) {
        error_log(
            'Gagal mengirim email reset sandi SIPEKA: '
            . $e->getMessage()
        );
        return false;
    }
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
