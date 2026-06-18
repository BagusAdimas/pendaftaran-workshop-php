<?php
// Ambil pesan error & data lama dari query string (dikirim ulang oleh proses_daftar.php)
$errors = [];
if (isset($_GET['error'])) {
    $errors = explode('|', $_GET['error']);
}
$old = [
    'nama_lengkap'  => $_GET['nama_lengkap'] ?? '',
    'email'         => $_GET['email'] ?? '',
    'no_hp'         => $_GET['no_hp'] ?? '',
    'asal_instansi' => $_GET['asal_instansi'] ?? '',
];
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Pendaftaran Workshop</title>
    <link rel="stylesheet" href="assets/style.css">
</head>
<body>
    <div class="wrap">
        <div class="brand">
            <svg viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg">
                <rect x="2" y="4" width="20" height="16" rx="3" stroke="#2f6f5e" stroke-width="1.6"/>
                <path d="M3 6.5L10.4 12a2.6 2.6 0 0 0 3.2 0L21 6.5" stroke="#2f6f5e" stroke-width="1.6" stroke-linecap="round"/>
            </svg>
            <span>Konfirmasi via Email</span>
        </div>

        <div class="card">
            <h1>Form Pendaftaran Workshop</h1>
            <p class="subtitle">Isi data di bawah ini. Setelah mendaftar, kamu akan menerima email konfirmasi otomatis.</p>

            <?php if (!empty($errors)): ?>
                <div class="alert alert-error">
                    <strong>Periksa kembali data kamu:</strong>
                    <ul>
                        <?php foreach ($errors as $err): ?>
                            <li><?= htmlspecialchars($err) ?></li>
                        <?php endforeach; ?>
                    </ul>
                </div>
            <?php endif; ?>

            <form action="proses_daftar.php" method="POST">
                <div class="field">
                    <label for="nama_lengkap">Nama Lengkap</label>
                    <input type="text" id="nama_lengkap" name="nama_lengkap" placeholder="Contoh: Bagus Pratama"
                           value="<?= htmlspecialchars($old['nama_lengkap']) ?>" required>
                </div>

                <div class="field">
                    <label for="email">Alamat Email</label>
                    <input type="email" id="email" name="email" placeholder="nama@email.com"
                           value="<?= htmlspecialchars($old['email']) ?>" required>
                </div>

                <div class="field">
                    <label for="no_hp">Nomor HP / WhatsApp</label>
                    <input type="tel" id="no_hp" name="no_hp" placeholder="08xxxxxxxxxx"
                           value="<?= htmlspecialchars($old['no_hp']) ?>" required>
                </div>

                <div class="field">
                    <label for="asal_instansi">Asal Instansi / Sekolah <span class="hint">(opsional)</span></label>
                    <input type="text" id="asal_instansi" name="asal_instansi" placeholder="Contoh: ITB STIKOM Bali"
                           value="<?= htmlspecialchars($old['asal_instansi']) ?>">
                </div>

                <button type="submit">Daftar Sekarang</button>
            </form>
        </div>
    </div>
</body>
</html>
