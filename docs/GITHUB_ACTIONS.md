# Git Actions untuk proyek hosting

Pemilik proyek dengan sumber Git dapat membuka **Git Actions** dari halaman detail proyek. Aplikasi memicu workflow `build-frontend.yml` pada repository platform, lalu runner GitHub mengambil source proyek dari repository GitHub publik dan menjalankan build. Pengguna hanya dapat melihat build milik proyeknya sendiri dan mengunduh artifact setelah build sukses. Fitur ini tidak melakukan deploy otomatis.

## Prasyarat proyek

- Source berupa URL HTTPS repository GitHub publik (format `https://github.com/owner/repository` atau akhiran `.git`).
- Branch/ref harus valid dan tersedia di repository.
- Root repository memiliki `package.json`, `package-lock.json`, dan script `build`.
- Build menghasilkan file pada salah satu folder standar `dist`, `build`, atau `public/build`.

Workflow menggunakan Node.js 22 dan `npm ci --ignore-scripts`; artifact hanya berisi folder output standar tersebut dan disimpan selama 7 hari. Source project tidak diubah oleh workflow.

Build artifact tidak otomatis dipasang ke hosting. Jalur provisioning aplikasi saat ini mengambil arsip Git dan mengunggah/mengekstraknya di aaPanel; kode provisioning tersebut tidak menjalankan npm. Jika opsi deploy Laravel diaktifkan, skrip terpisah menjalankan Composer melalui SSH. Karena itu, hasil Git Actions harus diunduh dan dipasang manual; integrasi deploy artifact belum dibuat.

## Konfigurasi server

Set pada environment server; jangan commit token:

- `GITHUB_ACTIONS_TOKEN` — token GitHub server dengan izin minimum yang diperlukan untuk menjalankan workflow serta membaca runs/artifacts pada repository target.
- `GITHUB_ACTIONS_OWNER` (default: `serenity-rythm`)
- `GITHUB_ACTIONS_REPOSITORY` (default: `host-tefa`)
- `GITHUB_ACTIONS_WORKFLOW` (default: `build-frontend.yml`)
- `GITHUB_ACTIONS_REF` (default: `main`)

Setelah mengubah environment pada deployment dengan config cache, rebuild cache konfigurasi sesuai prosedur operasional.

## Batasan keamanan dan operasional

Route build, status, dan unduh mewajibkan login dan memeriksa kepemilikan proyek. Repository/ref workflow platform tidak berasal dari input browser; URL source dibatasi ke GitHub publik, dan input workflow diperiksa lagi sebelum clone. Token hanya digunakan oleh server untuk GitHub API dan tidak dikirim sebagai input workflow. Artifact diunduh melalui URL bertanda tangan sementara yang diberikan GitHub; server tidak menampung file artifact.

Build script dan kode dependency tetap dijalankan di runner GitHub. Ini mengisolasi eksekusi dari server hosting, tetapi **bukan jaminan bahwa kode aman**. Jangan masukkan secret produksi ke repository build. Workflow tidak menerima secret deployment; permission `GITHUB_TOKEN` dibatasi ke `contents: read`, install memakai lockfile dengan lifecycle scripts dinonaktifkan, dan checkout mematikan persistensi kredensial. Tinjau dependency dan script build sebelum menggunakannya.

Jika project repository privat, tidak memiliki lockfile/script build, atau menghasilkan output di folder lain, build tidak didukung. Deployment artifact ke hosting tetap manual/terpisah.
