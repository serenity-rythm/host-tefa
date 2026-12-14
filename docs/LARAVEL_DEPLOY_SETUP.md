# Deploy Laravel via SSH lokal (opsional)

Panel ini berjalan di **VPS aaPanel yang sama** dengan situs mahasiswa. Aplikasi panel berjalan sebagai user
`www` (terbatas), jadi untuk proyek bertumpuk **Laravel** panel membuka koneksi SSH ke `127.0.0.1` dengan kunci khusus
dan menjalankan `/usr/local/bin/deploy-laravel.sh` (composer install, setup `.env`, migrate, dll.).

Fitur ini **nonaktif secara bawaan**. Kodenya ada di `app/Services/Hosting/LaravelDeployRunner.php` dan dipanggil
otomatis oleh provisioning dan redeploy untuk stack Laravel (di dalam `ProvisionProjectJob` / `RedeployProjectJob`
yang sudah berjalan di Queue Worker, sehingga browser tidak menunggu). Tidak perlu job baru.

Skrip dipanggil dengan 4 argumen (sudah di-escape):

```
/usr/local/bin/deploy-laravel.sh <domain> <db_name> <db_user> <db_pass>
```

## 1. Pasang phpseclib

```bash
cd /www/wwwroot/your-hosting-panel.com
COMPOSER_ALLOW_SUPERUSER=1 composer require phpseclib/phpseclib
```

## 2. Buat kunci SSH khusus

```bash
ssh-keygen -t ed25519 -f /www/wwwroot/your-hosting-panel.com/storage/app/deploy_key -N ""
chown www:www /www/wwwroot/your-hosting-panel.com/storage/app/deploy_key
chmod 600 /www/wwwroot/your-hosting-panel.com/storage/app/deploy_key
```

Daftarkan kunci publik di `~/.ssh/authorized_keys` milik user tujuan (root) **dengan pembatasan**:

```bash
echo "from=\"127.0.0.1\",no-port-forwarding,no-agent-forwarding,no-X11-forwarding,no-pty $(cat /www/wwwroot/your-hosting-panel.com/storage/app/deploy_key.pub)" >> ~/.ssh/authorized_keys
```

Uji sebagai user `www` (harus mencetak `root` tanpa meminta password):

```bash
sudo -u www ssh -i /www/wwwroot/your-hosting-panel.com/storage/app/deploy_key -o StrictHostKeyChecking=no root@127.0.0.1 "whoami"
```

## 3. Aktifkan di `.env` panel

```env
HOSTING_LARAVEL_DEPLOY=true
# Opsional (nilai bawaan ditampilkan):
# HOSTING_LARAVEL_DEPLOY_HOST=127.0.0.1
# HOSTING_LARAVEL_DEPLOY_PORT=22
# HOSTING_LARAVEL_DEPLOY_USER=root
# HOSTING_LARAVEL_DEPLOY_KEY=/www/wwwroot/your-hosting-panel.com/storage/app/deploy_key
# HOSTING_LARAVEL_DEPLOY_SCRIPT=/usr/local/bin/deploy-laravel.sh
# HOSTING_LARAVEL_DEPLOY_TIMEOUT=300
QUEUE_CONNECTION=database
```

Lalu: `php artisan config:clear`. `QUEUE_CONNECTION=sync` akan membuat browser menunggu, jadi gunakan `database` atau `redis`.

## 4. Jaga Queue Worker tetap hidup (aaPanel Supervisor)

App Store > Supervisor > Add Daemon:

- Run User: `www`
- Run Dir: `/www/wwwroot/your-hosting-panel.com`
- Command: `php artisan queue:work --tries=1 --timeout=600`

(Job provisioning punya batas 600 detik dan `DB_QUEUE_RETRY_AFTER=660`; `--timeout=300` akan terlalu pendek untuk composer install yang lambat.)

Setelah mengubah kode: `php artisan queue:restart`.

## Peringatan keamanan (baca sebelum mengaktifkan)

Kunci ini memberi user `www` kemampuan menjalankan skrip sebagai **root**. Siapa pun yang bisa membaca `storage/app/deploy_key` dari proses `www` bisa memakainya.

- Situs mahasiswa juga berjalan sebagai `www` di VPS yang sama. Pastikan pembatasan lintas-situs aktif (`open_basedir` / "Anti XSS attack" per situs di aaPanel) dan **uji** bahwa kode PHP di situs mahasiswa tidak bisa membaca `/www/wwwroot/your-hosting-panel.com/storage/app/deploy_key`. Bila bisa, jangan aktifkan fitur ini.
- Pembatasan di `authorized_keys` di atas (`from=127.0.0.1`, tanpa port-forwarding/pty) mengurangi dampak, tetapi kunci tetap bisa menjalankan perintah apa pun sebagai root. Langkah lanjutan yang lebih aman: tambahkan `command="/usr/local/bin/deploy-laravel.sh ..."` agar kunci hanya bisa menjalankan satu skrip (argumen dibaca dari `$SSH_ORIGINAL_COMMAND` dan harus divalidasi di skrip).
- Password database dikirim sebagai argumen skrip sehingga bisa terlihat di daftar proses (`ps`) selama skrip berjalan. Skrip sebaiknya tidak menuliskannya ke log.
- Panel menyembunyikan password dari log admin, tetapi output skrip tetap disimpan di log admin (tidak terlihat mahasiswa). Jangan cetak rahasia lain dari skrip.
- Alternatif tanpa SSH root: jalankan composer sebagai user situs lewat Supervisor/cron per situs.

---

## Akun, Registrasi, dan Email Reset Password

- Registrasi publik **dinonaktifkan**. Admin membuat akun di **Panel Admin > Pengguna** (satu per satu atau impor banyak baris).
- Akun admin pertama dibuat lewat `php artisan db:seed` atau `php artisan tinker`.
- Email mahasiswa wajib email kampus: `HOSTING_CAMPUS_EMAIL_DOMAINS=politala.ac.id` (pisahkan dengan koma; subdomain seperti `student.politala.ac.id` ikut diterima; kosongkan untuk menonaktifkan pembatasan).
- Satu akun mahasiswa hanya boleh punya satu pengajuan hosting: `HOSTING_MAX_REQUESTS_PER_ACCOUNT=1`. Kuota kembali bila admin menghapus proyeknya.
- Agar email reset password benar-benar terkirim, isi SMTP kampus di `.env` (bawaan `MAIL_MAILER=log` hanya menulis ke log):

```
MAIL_MAILER=smtp
MAIL_HOST=smtp.example.ac.id
MAIL_PORT=587
MAIL_USERNAME=noreply@politala.ac.id
MAIL_PASSWORD=...
MAIL_SCHEME=
MAIL_FROM_ADDRESS=noreply@politala.ac.id
MAIL_FROM_NAME="TEFA JOSS"
```
