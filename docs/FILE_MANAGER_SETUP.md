# File Manager proyek (tanpa terminal)

Pengelola file berbasis web di halaman **Proyek Saya → detail proyek → File Manager**.
Fitur: telusuri folder, unggah file, unggah + ekstrak `.zip`, buat file/folder, edit teks/kode di browser,
ubah nama, hapus. **Tidak ada terminal, shell, atau SSH.**

## Cara kerja dan isolasi

- Root folder ditentukan **server** dari data proyek (`projects.remote_path`, harus sama dengan
  `{AAPANEL_WWWROOT}/{subdomain}.{HOSTING_BASE_DOMAIN}`). Browser hanya mengirim path *relatif*;
  parameter `root`/`site`/`project_id` apa pun diabaikan.
- Hanya pemilik proyek (dan admin) yang boleh masuk, hanya untuk proyek yang sudah disetujui dan berstatus
  Running/Failed (bukan saat provisioning atau dihapus).
- `PathSandbox` menolak `.`/`..`, path absolut, NUL/karakter kontrol, backslash, dan nama berkarakter shell
  (`; & | $ \` " ' < >`). Penolakan, bukan pembersihan.
- `.user.ini` (berisi `open_basedir` situs) tidak dapat dibaca, diubah, dihapus, dibuat, atau diunggah,
  termasuk di dalam `.zip`.
- Symlink tidak diikuti di mana pun dalam rantai path dan tidak bisa dibuka/diedit. Symlink hanya bisa dihapus
  (yang terhapus hanya tautannya).
- Zip divalidasi di server panel **sebelum** dikirim ke aaPanel: Zip Slip, path absolut, symlink, jumlah entri,
  ukuran hasil ekstraksi, dan nama entri. Arsip tidak disimpan di proyek.
- Setiap perubahan dicatat ke log proyek (aksi `files`, hanya terlihat admin).

## Driver

| Driver | Dipakai saat | Cara kerja |
|---|---|---|
| `aapanel` | `HOSTING_DRIVER=live` | API aaPanel `/files?action=...` dengan kunci API yang sama dengan provisioning. Panel tidak butuh akses filesystem ke `/www/wwwroot`, dan aaPanel boleh di server lain. |
| `local` | `HOSTING_DRIVER=mock` | Folder nyata `storage/app/mock-sites/<domain>` untuk dev dan test. |

Paksa dengan `HOSTING_FILE_MANAGER_DRIVER=aapanel|local`.

## Pengaturan yang perlu diperiksa di server

1. **API aaPanel**: aaPanel → Settings → API. API aktif, IP server panel TEFA ada di whitelist, kunci ada di
   `AAPANEL_API_KEY`. (Sama seperti yang sudah dipakai provisioning.)
2. **Batas unggah di server panel TEFA** (situs Laravel panel, bukan situs mahasiswa):
   - Nginx: `client_max_body_size 60m;`
   - PHP: `upload_max_filesize = 55M`, `post_max_size = 60M`, `max_execution_time = 120`
   - `.env`: `AAPANEL_TIMEOUT=120` (bawaan 30 detik terlalu pendek untuk unggah/ekstrak besar).
   - Batas aplikasi: `HOSTING_FILE_MANAGER_MAX_UPLOAD_MB` (bawaan 50) dan `HOSTING_MAX_ZIP_KB`.
3. **Recycle bin aaPanel**: bila aktif, file yang dihapus mahasiswa pindah ke `/www/.Recycle_bin` dan
   tetap memakan disk. Kosongkan berkala atau nonaktifkan.
4. **Jangan ubah** `.user.ini`/`open_basedir` bawaan situs. Biarkan `disable_functions` bawaan aaPanel
   (`symlink`, `readlink`, `exec`, `shell_exec`, `system`, `passthru`, `popen`, dll.) tetap aktif.
5. **Node.js/Python** berjalan sebagai user `www` tanpa `open_basedir`. File Manager menolak symlink, tetapi
   isolasi proses aplikasi itu sendiri tetap tanggung jawab server (user terpisah/container bila diperlukan).
6. Setelah unggah/ekstrak, aaPanel mengatur kepemilikan ke `www:www` sendiri. Tidak perlu `chown` manual.

## Uji cepat setelah deploy (driver aapanel)

1. Buka File Manager proyek aktif: daftar harus tampil (bila kosong padahal ada file, format baris `GetDir`
   aaPanel berubah; lihat `AaPanelBackend::parseEntry`).
2. Buat folder, buat file, edit, simpan, ubah nama, hapus.
3. Unggah `.zip` kecil dengan opsi ekstrak. File muncul dan zip sementara hilang.
4. Coba akses proyek orang lain dengan mengganti ID di URL: harus 403.

## Batasan yang disengaja

- Ekstrak `.zip` hanya saat unggah pada driver `aapanel` (isi arsip yang sudah ada di server tidak bisa
  diperiksa dulu dari panel). Driver `local` mendukung ekstrak arsip yang sudah ada.
- Arsip untuk diekstrak maksimal 49 MB (aaPanel mengekstrak arsip ≥ 50 MB lewat antrean).
- Folder yang namanya memuat karakter khusus (mis. `(group)`) bisa dibuka, tetapi untuk menghapusnya harus
  diganti nama dulu: aaPanel menghapus folder lewat shell tanpa quoting.
- File di path yang memuat `nginx`, `apache`, atau `rewrite` tidak bisa diedit (aaPanel memperlakukannya
  sebagai konfigurasi web dan me-reload layanan saat simpan).
- Editor: hanya teks UTF-8, maks. `HOSTING_FILE_MANAGER_MAX_EDIT_KB` (bawaan 1024 KB).
- `.env` proyek **dapat diedit** (Laravel/Node membutuhkannya) dan memuat kredensial database. Bila mahasiswa
  tidak boleh melihatnya (`HOSTING_STUDENT_VIEW_DB=false`), tambahkan `.env` ke daftar nama cadangan di
  `PathSandbox::RESERVED_FRAGMENTS`.
- Kuota: `STUDENT_STORAGE_MB` (mahasiswa) atau `disk_gb` paket (akun umum). Bila aaPanel tidak bisa
  menghitung ukuran, pemeriksaan kuota dilewati.

## Upload ulang kode

Alur "pengajuan upload ulang + persetujuan admin" sudah dihapus. Pemilik proyek mengganti file sendiri lewat
File Manager tanpa persetujuan admin. Mematikan `HOSTING_FILE_MANAGER=false` berarti mahasiswa tidak punya
cara mengubah file sama sekali (selain admin lewat aaPanel).

Perubahan lewat File Manager **tidak** memicu redeploy: tidak ada `composer install`, migrasi, `npm install`,
atau restart aplikasi Node/Python. Untuk Laravel/Node/Python, langkah itu tetap dilakukan admin (tombol retry
di panel admin) atau tidak otomatis.
