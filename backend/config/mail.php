
<?php
// Autoload Composer tetap dipertahankan untuk dependensi aplikasi lainnya.
$sipekaAutoload = __DIR__ . '/../../vendor/autoload.php';

if (is_file($sipekaAutoload)) {
    require_once $sipekaAutoload;
}

require_once __DIR__ . '/env.php';

/**
 * Mengirim email notifikasi SIPEKA melalui Resend API.
 * Menggunakan HTTPS sehingga tidak membutuhkan koneksi SMTP.
 * Kegagalan email tidak menggagalkan proses utama aplikasi.
 */
function kirimEmailSipeka(
    string $tujuan,
    string $nama,
    string $subjek,
    string $pesan
): bool {

    if (strtolower(env_atau('MAIL_ENABLED', 'false')) !== 'true') {
        return false;
    }

    if (!filter_var($tujuan, FILTER_VALIDATE_EMAIL)) {
        error_log('Email SIPEKA tidak valid: ' . $tujuan);
        return false;
    }

    $apiKey = env_atau('RESEND_API_KEY', '');
    $fromEmail = env_atau('RESEND_FROM_EMAIL', '');
    $fromName = env_atau('MAIL_FROM_NAME', 'SIPEKA');

    if ($apiKey === '' || $fromEmail === '') {
        error_log('Konfigurasi Resend SIPEKA belum lengkap.');
        return false;
    }

    if (!filter_var($fromEmail, FILTER_VALIDATE_EMAIL)) {
        error_log('Alamat pengirim Resend SIPEKA tidak valid.');
        return false;
    }

    try {
        $namaAman = htmlspecialchars(
            $nama,
            ENT_QUOTES,
            'UTF-8'
        );

        $pesanAman = nl2br(
            htmlspecialchars($pesan, ENT_QUOTES, 'UTF-8')
        );

        $html = "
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

        $altBody = "Halo, {$nama}\n\n{$pesan}\n\n"
            . "Silakan masuk ke aplikasi SIPEKA.";

        $dataEmail = [
            'from' => $fromName . ' <' . $fromEmail . '>',
            'to' => [$tujuan],
            'subject' => $subjek,
            'html' => $html,
            'text' => $altBody
        ];

        $jsonEmail = json_encode(
            $dataEmail,
            JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE
        );

        if ($jsonEmail === false) {
            error_log('Gagal membuat JSON email SIPEKA.');
            return false;
        }

        $options = [
            'http' => [
                'method' => 'POST',
                'header' => implode("\r\n", [
                    'Content-Type: application/json',
                    'Authorization: Bearer ' . $apiKey,
                    'Accept: application/json'
                ]),
                'content' => $jsonEmail,
                'timeout' => 20,
                'ignore_errors' => true
            ]
        ];

        $context = stream_context_create($options);

        $response = @file_get_contents(
            'https://api.resend.com/emails',
            false,
            $context
        );

        if ($response === false) {
            error_log('Tidak dapat menghubungi Resend API SIPEKA.');
            return false;
        }

        $statusCode = 0;

        foreach ($http_response_header ?? [] as $header) {
            if (preg_match('/^HTTP\/\S+\s+(\d{3})/', $header, $matches)) {
                $statusCode = (int) $matches[1];
            }
        }

        if ($statusCode < 200 || $statusCode >= 300) {
            error_log(
                'Resend API SIPEKA gagal. HTTP Status: ' . $statusCode
                . ' Response: ' . substr($response, 0, 1000)
            );

            return false;
        }

        return true;

    } catch (Throwable $e) {
        error_log(
            'Gagal mengirim email SIPEKA: ' . $e->getMessage()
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
