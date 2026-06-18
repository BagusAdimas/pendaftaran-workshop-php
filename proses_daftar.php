<?php
/**
 * proses_daftar.php
 * ------------------------------------------
 */

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: index.php');
    exit;
}

// ---------- 1. Ambil & validasi input ----------
$nama     = trim($_POST['nama_lengkap'] ?? '');
$email    = trim($_POST['email'] ?? '');
$no_hp    = trim($_POST['no_hp'] ?? '');
$instansi = trim($_POST['asal_instansi'] ?? '');

$errors = [];
if ($nama === '') {
    $errors[] = 'Nama lengkap wajib diisi.';
}
if ($email === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
    $errors[] = 'Format email tidak valid.';
}
if ($no_hp === '' || !preg_match('/^[0-9+\-\s]{8,20}$/', $no_hp)) {
    $errors[] = 'Nomor HP tidak valid.';
}

if (!empty($errors)) {
    $query = http_build_query([
        'error'         => implode('|', $errors),
        'nama_lengkap'  => $nama,
        'email'         => $email,
        'no_hp'         => $no_hp,
        'asal_instansi' => $instansi,
    ]);
    header('Location: index.php?' . $query);
    exit;
}

// ---------- MEMUAT FILE CONFIG ----------
require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/config/mailer.php';

// ---------- DETEKSI PHPMAILER OTOMATIS ----------
$phpmailerLoaded = false;

// Cek 1: Jika memakai Composer
if (file_exists(__DIR__ . '/vendor/autoload.php')) {
    require_once __DIR__ . '/vendor/autoload.php';
    $phpmailerLoaded = true;
}
// Cek 2: Jika file diletakkan di folder PHPMailer/src/
elseif (file_exists(__DIR__ . '/PHPMailer/src/PHPMailer.php')) {
    require_once __DIR__ . '/PHPMailer/src/Exception.php';
    require_once __DIR__ . '/PHPMailer/src/PHPMailer.php';
    require_once __DIR__ . '/PHPMailer/src/SMTP.php';
    $phpmailerLoaded = true;
}
// Cek 3: Jika file berada di folder utama (root)
elseif (file_exists(__DIR__ . '/PHPMailer.php')) {
    require_once __DIR__ . '/Exception.php';
    require_once __DIR__ . '/PHPMailer.php';
    require_once __DIR__ . '/SMTP.php';
    $phpmailerLoaded = true;
}

// Validasi Keberadaan File
if (!$phpmailerLoaded) {
    die("<div style='font-family:sans-serif; padding:20px; background:#fbe9e5; color:#b3432b; border:1px solid #f0c9bd; border-radius:8px; max-width:600px; margin:40px auto;'>
            <h3>🚨 FATAL ERROR: File PHPMailer Tidak Ditemukan</h3>
            <p>Sistem sudah mencari di semua folder, namun tidak mendeteksi file PHPMailer.</p>
         </div>");
}

// Validasi Keberadaan Class Namespace
if (!class_exists('\\PHPMailer\\PHPMailer\\PHPMailer')) {
     die("<div style='font-family:sans-serif; padding:20px; background:#fbe9e5; color:#b3432b; border:1px solid #f0c9bd; border-radius:8px; max-width:600px; margin:40px auto;'>
            <h3>🚨 ERROR CLASS: Namespace Tidak Terbaca</h3>
            <p>File PHPMailer ditemukan, tetapi class utamanya gagal dimuat. Pastikan file tidak kosong/corrupt.</p>
         </div>");
}

// ---------- 2. Simpan ke database ----------
$sql = "INSERT INTO pendaftar (nama_lengkap, email, no_hp, asal_instansi, tanggal_daftar) 
        VALUES (:nama, :email, :no_hp, :instansi, NOW())";

$stmt = $pdo->prepare($sql);
$stmt->execute([
    ':nama'     => $nama,
    ':email'    => $email,
    ':no_hp'    => $no_hp,
    ':instansi' => $instansi ?: null
]);
$idPendaftar = (int) $pdo->lastInsertId();

// ---------- 3. Kirim email konfirmasi via PHPMailer ----------
$statusEmail = 'gagal';
$pesanError  = '';

$mail = new \PHPMailer\PHPMailer\PHPMailer(true);

try {
    $mail->isSMTP();
    $mail->Host       = SMTP_HOST;
    $mail->SMTPAuth   = true;
    $mail->Username   = SMTP_USERNAME;
    $mail->Password   = SMTP_PASSWORD;
    $mail->SMTPSecure = \PHPMailer\PHPMailer\PHPMailer::ENCRYPTION_STARTTLS;
    $mail->Port       = SMTP_PORT;
    $mail->CharSet    = 'UTF-8';

    // Bypass SSL untuk Localhost XAMPP
    $mail->SMTPOptions = [
        'ssl' => [
            'verify_peer' => false,
            'verify_peer_name' => false,
            'allow_self_signed' => true
        ]
    ];

    $mail->setFrom(SMTP_USERNAME, SMTP_FROM_NAME);
    $mail->addAddress($email, $nama);

    $mail->isHTML(true);
    $mail->Subject = 'Konfirmasi Pendaftaran Workshop';

    $instansiTampil = $instansi !== '' ? htmlspecialchars($instansi) : '-';
    $namaTampil      = htmlspecialchars($nama);
    $emailTampil     = htmlspecialchars($email);
    $hpTampil        = htmlspecialchars($no_hp);

    $mail->Body = "
        <div style='font-family:Arial,sans-serif;max-width:560px;margin:auto;color:#1c2333;'>
            <h2 style='color:#0f52ba;'>Pendaftaran Berhasil!</h2>
            <p>Halo <strong>{$namaTampil}</strong>,</p>
            <p>Terima kasih sudah mendaftar. Berikut rincian data pendaftaran kamu:</p>
            <p><strong>Nama:</strong> {$namaTampil}<br>
               <strong>Email:</strong> {$emailTampil}<br>
               <strong>No. HP:</strong> {$hpTampil}<br>
               <strong>Instansi:</strong> {$instansiTampil}</p>
            <p>Sampai jumpa di acara workshop!</p>
        </div>
    ";
    $mail->AltBody = "Halo {$nama}, pendaftaran kamu sudah kami terima.\nEmail: {$email}\nNo HP: {$no_hp}\nInstansi: " . ($instansi ?: '-');

    $mail->send();
    $statusEmail = 'terkirim';
} catch (\Exception $e) {
    $pesanError = $mail->ErrorInfo;
}

// ---------- 4. Update status pengiriman email di database ----------
$stmtUpdate = $pdo->prepare('UPDATE pendaftar SET status_email = ? WHERE id = ?');
$stmtUpdate->execute([$statusEmail, $idPendaftar]);
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Hasil Pendaftaran</title>
    <link rel="stylesheet" href="assets/style.css">
</head>
<body>
    <div class="wrap">
        <div class="brand">
            <svg viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg">
                <rect x="2" y="4" width="20" height="16" rx="3" stroke="#0f52ba" stroke-width="1.6"/>
                <path d="M3 6.5L10.4 12 a2.6 2.6 0 0 0 3.2 0L21 6.5" stroke="#0f52ba" stroke-width="1.6" stroke-linecap="round"/>
            </svg>
            <span style="color:#0f52ba; font-weight:bold;">Konfirmasi via Email</span>
        </div>

        <div class="card result-card" style="background:#fff; padding:30px; border-radius:12px; box-shadow:0 4px 10px rgba(0,0,0,0.05); border-top: 5px solid #0f52ba;">
            <?php if ($statusEmail === 'terkirim'): ?>
                <h1 style="color:#0f52ba;">Pendaftaran Berhasil</h1>
                <p class="subtitle">Email konfirmasi sudah dikirim ke <strong><?= htmlspecialchars($email) ?></strong>.</p>
            <?php else: ?>
                <h1 style="color:#b3432b;">Data Tersimpan, Email Gagal</h1>
                <p class="subtitle">Data pendaftaran masuk ke database, tetapi sistem gagal mengirim email.</p>
            <?php endif; ?>

            <div class="detail-info" style="margin: 20px 0; text-align: left; background: #e6f0fa; padding: 15px; border-radius: 6px; border: 1px solid #cce0f5;">
                <p style="color:#0f52ba;"><strong>Nama:</strong> <?= htmlspecialchars($nama) ?></p>
                <p style="color:#0f52ba;"><strong>Email:</strong> <?= htmlspecialchars($email) ?></p>
                <p style="color:#0f52ba;"><strong>No. HP:</strong> <?= htmlspecialchars($no_hp) ?></p>
                <p style="color:#0f52ba;"><strong>Instansi:</strong> <?= $instansi !== '' ? htmlspecialchars($instansi) : '-' ?></p>
                <p style="color:#0f52ba;"><strong>Status Email:</strong> <b><?= $statusEmail === 'terkirim' ? 'Terkirim' : 'Gagal' ?></b></p>
            </div>

            <?php if ($statusEmail === 'gagal' && $pesanError !== ''): ?>
                <div class="error-detail" style="color: #b3432b; background: #fbe9e5; padding: 10px; border-radius: 4px; text-align: left; font-size: 13px; border: 1px solid #f0c9bd;">
                    <strong>Detail error PHPMailer:</strong><br>
                    <code><?= htmlspecialchars($pesanError) ?></code>
                </div>
            <?php endif; ?>

            <br>
            <a href="index.php" class="back-link" style="color: #0f52ba; text-decoration: none; font-weight:bold;">&larr; Kembali ke form pendaftaran</a>
        </div>
    </div>
</body>
</html>