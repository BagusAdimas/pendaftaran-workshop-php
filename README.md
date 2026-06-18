# Sistem Pendaftaran Workshop dengan Konfirmasi Email

Studi kasus: mengirim **konfirmasi pendaftaran melalui email**, menggunakan
**PHPMailer** dan **SMTP Google (Gmail)**.

## Struktur Proyek

```
registrasi-email/
├── PHPMailer/
│   └── src/                  # Library PHPMailer (sudah disertakan, tidak perlu Composer)
├── config/
│   ├── database.php          # Konfigurasi koneksi MySQL
│   └── mailer.php             # Konfigurasi SMTP Gmail
├── sql/
│   └── registrasi.sql         # Skema database (CREATE DATABASE + TABLE)
├── assets/
│   └── style.css
├── index.php                  # Form pendaftaran
├── proses_daftar.php          # Validasi + simpan ke DB + kirim email
└── README.md
```

## Cara Menjalankan

### 1. Pindahkan folder ke htdocs
Salin folder `registrasi-email` ke dalam `C:\xampp\htdocs\` (Windows) atau
`/Applications/XAMPP/htdocs/` (Mac), lalu nyalakan **Apache** dan **MySQL**
dari XAMPP Control Panel.

### 2. Import database
Buka **phpMyAdmin** → tab **Import** → pilih file `sql/registrasi.sql`.
File ini otomatis membuat database `db_pendaftaran` dan tabel `pendaftar`.

### 3. Atur koneksi database
Buka `config/database.php`. Secara default sudah cocok untuk XAMPP standar
(`root` tanpa password). Sesuaikan jika konfigurasi MySQL kamu berbeda.

### 4. Atur SMTP Gmail
Buka `config/mailer.php` dan ganti dua baris berikut:

```php
define('SMTP_USERNAME', 'emailkamu@gmail.com');   // email Gmail kamu
define('SMTP_PASSWORD', 'xxxx xxxx xxxx xxxx');     // App Password (BUKAN password Gmail biasa)
```

### 5. Buka di browser
```
http://localhost/registrasi-email/
```

## Cara Membuat App Password Gmail (Wajib)

Sejak Mei 2022, Google **tidak mengizinkan** aplikasi pihak ketiga login
memakai password akun biasa. Kamu wajib membuat **App Password**:

1. Aktifkan **Verifikasi 2 Langkah** di akun Google kamu:
   `myaccount.google.com/security` → **2-Step Verification** → aktifkan.
2. Setelah aktif, buka **myaccount.google.com/apppasswords**.
3. Pilih app **Mail**, lalu pilih device **Other** dan beri nama bebas
   (misalnya "PHPMailer").
4. Google akan menampilkan kode 16 digit (contoh: `abcd efgh ijkl mnop`).
   Salin kode ini ke `SMTP_PASSWORD` di `config/mailer.php`.
5. Kode ini hanya tampil sekali — jika hilang, buat App Password baru.

> Jika opsi "App Passwords" tidak muncul, biasanya karena Verifikasi 2 Langkah
> belum aktif, atau akun dikelola oleh organisasi/sekolah (Google Workspace)
> yang menonaktifkan fitur ini.

## Cara Kerja (Alur Program)

1. User mengisi form di `index.php` (nama, email, no. HP, instansi).
2. `proses_daftar.php` memvalidasi input. Jika ada kesalahan, user
   diarahkan kembali ke form dengan pesan error dan data yang sudah diisi
   tetap muncul kembali.
3. Jika valid, data disimpan ke tabel `pendaftar` melalui PDO.
4. PHPMailer dipanggil untuk mengirim email HTML berisi rincian pendaftaran,
   terhubung ke `smtp.gmail.com` port `587` dengan enkripsi STARTTLS.
5. Status pengiriman (`terkirim` / `gagal`) disimpan kembali ke database
   pada kolom `status_email`, lalu ditampilkan ke user.
6. Jika pengiriman gagal, pesan error asli dari PHPMailer (`$mail->ErrorInfo`)
   ikut ditampilkan agar mudah didiagnosis — data pendaftaran tetap aman
   tersimpan walau email gagal terkirim.

## Troubleshooting

| Error | Kemungkinan Penyebab |
|---|---|
| `SMTP Error: Could not authenticate` | Salah App Password, atau masih memakai password Gmail biasa |
| `Could not connect to SMTP host` | Port 587 diblokir firewall/jaringan kampus, koneksi internet mati, atau tidak ada akses ke `smtp.gmail.com` dari server |
| `Koneksi database gagal` | MySQL belum dinyalakan di XAMPP, atau nama database/kredensial di `config/database.php` salah |
| Email masuk folder Spam | Normal untuk pengiriman dari domain Gmail personal; tambahkan SPF/DKIM jika memakai domain sendiri |
| Error sertifikat SSL di XAMPP (Windows) | Tambahkan baris berikut sebelum `$mail->send();` untuk testing lokal (jangan dipakai di production): `$mail->SMTPOptions = ['ssl' => ['verify_peer' => false, 'verify_peer_name' => false, 'allow_self_signed' => true]];` |

## Catatan Keamanan

Untuk tugas/skripsi, menyimpan kredensial langsung di `config/mailer.php`
sudah cukup. Untuk proyek nyata/production, sebaiknya kredensial SMTP
disimpan di file `.env` (terpisah dari kode) dan tidak diunggah ke
repository publik (tambahkan ke `.gitignore`).
