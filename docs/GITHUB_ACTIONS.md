# GitHub Actions build frontend

Dashboard admin (`/admin/actions`) dapat menjalankan workflow `build-frontend.yml` untuk repository platform ini. Trigger dari dashboard selalu menggunakan ref yang disetel di konfigurasi server. Workflow juga dapat dipicu manual dari GitHub oleh pengguna yang memiliki permission repo. Build menghasilkan artifact `public/build` selama 7 hari; workflow ini **tidak melakukan deploy otomatis**.

## Konfigurasi

Set pada environment server, jangan commit nilainya:

- `GITHUB_ACTIONS_TOKEN` — fine-grained token terbatas ke repository target dengan permission Actions read/write.
- `GITHUB_ACTIONS_OWNER` (default: `serenity-rythm`)
- `GITHUB_ACTIONS_REPOSITORY` (default: `host-tefa`)
- `GITHUB_ACTIONS_WORKFLOW` (default: `build-frontend.yml`)
- `GITHUB_ACTIONS_REF` (default: `main`)

Setelah mengubah environment pada deployment dengan config cache, rebuild cache konfigurasi sesuai prosedur operasional.

## Batasan keamanan

Halaman dan endpoint hanya tersedia untuk admin; repository/workflow/ref bukan input dari browser. Token hanya digunakan oleh server untuk GitHub API dan tidak diteruskan ke workflow job. Workflow diberi `contents: read`, tidak menerima deployment secret, dan dependency install memakai `npm ci --ignore-scripts` dari lockfile.

Runner GitHub mengisolasi proses build dari server hosting, tetapi **tidak menjamin source/dependency aman**: perintah build tetap mengeksekusi kode dalam runner. Lindungi branch `main`, tinjau perubahan dependency/workflow sebelum merge, dan jangan tambahkan secret ke job build tanpa kebutuhan/isolasi yang ditinjau. Artifact perlu diunduh/deploy melalui prosedur terpisah yang belum dikonfigurasi di aplikasi ini.
