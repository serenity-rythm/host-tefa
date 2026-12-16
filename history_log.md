# History Log

Record of every change, fix, and removal made to the TEFA JOSS PBL Hosting Panel.
Newest entry first.

---

## 2026-12-16 — Registrasi OTP dan tiga peran (Admin, Mahasiswa, User)

### Added

- **Registrasi publik** di `/register` dengan verifikasi OTP email: 6 digit, berlaku 10 menit, kirim ulang tiap 60 detik, kode dibatalkan setelah 5 kali salah. Kode disimpan sebagai hash HMAC. Konfigurasi lewat `HOSTING_OTP_*` di `.env`.
- **Peran otomatis**: email `@mhs.politala.ac.id` (subdomain ikut) menjadi Mahasiswa, email lain menjadi User. Domain diatur di `HOSTING_MAHASISWA_EMAIL_DOMAINS`.
- **Ubah peran di panel Pengguna**: kolom Peran berisi pilihan Admin / Mahasiswa / User dengan tombol Simpan (`PUT admin/users/{user}/role`). Admin tidak dapat mengubah peran akunnya sendiri. Sesi aktif pengguna yang diubah ikut dicabut bila sesi disimpan di database.
- Migration `2026_12_16_000001_add_otp_columns_to_users_table.php` menambah kolom OTP dan mengisi `email_verified_at` untuk semua akun lama.
- `App\Services\Auth\EmailOtp`, `RegistrationOtpNotification`, `RegisterController`, view `auth/register` dan `auth/verify-otp`.
- Tests: `tests/Feature/OtpRegistrationTest.php`.

### Changed

- Nilai database untuk Mahasiswa tetap `student`; tampilannya "Mahasiswa". Nilai baru: `user`.
- Login menolak akun yang belum verifikasi OTP dan mengirim ke halaman verifikasi dengan kode baru.
- Akun buatan admin (form dan impor) langsung terverifikasi.
- Pengajuan hosting hanya untuk Admin dan Mahasiswa. Role User melihat pemberitahuan dan tidak melihat tombol Ajukan Hosting.
- Aturan email kampus saat ganti email di profil hanya berlaku untuk Mahasiswa.
- Filter peran di daftar Pengguna dan form tambah pengguna mendukung peran User.
- Tes lama yang mengharapkan `/register` bernilai 404 diperbarui.

### Catatan

- `MAIL_MAILER` bawaan adalah `log`: kode OTP hanya tertulis di `storage/logs/laravel.log` sampai SMTP diatur.
- Mengganti email di profil menghapus status verifikasi, jadi login berikutnya meminta OTP ke email baru (perilaku lama, kini berdampak).

---

## 2026-12-15 — Panel Admin redesign (reference screenshot) and matching UI across the site

### Added

- **New Panel Admin layout** (`resources/views/admin/projects/index.blade.php`): header with icon tile and two actions, four summary cards (Menunggu Verifikasi, Hosting Aktif, Ditolak / Revisi, aaPanel VM 2), status tabs with counts, search, Semester and Stack filters, a bulk-action bar that appears only when rows are selected, a table with Semester and dot-style status chips, and numbered pagination with a "Menampilkan x–y dari z" line.
- **Semester on projects.** Migration `2026_12_15_000001_add_semester_to_projects_table.php` adds `projects.semester` and fills existing rows from their submission date. New projects get the current semester automatically. Ganjil = Aug–Jan, Genap = Feb–Jul (`Project::semesterFor()`, `Project::semesterOptions()`).
- **Sync aaPanel** button (`POST admin/aapanel/sync`, `admin.aapanel.sync`): refreshes the server status card. In `mock` mode it says that no real check was made.
- **Server status card**: `App\Services\Hosting\ServerStatus` reads RAM and disk from aaPanel (`/system?action=GetNetWork`, `/system?action=GetDiskInfo`), cached 60 seconds, 5 second timeout, so a dead aaPanel never stalls the page. States: Online, Offline, Simulasi (mock). `AaPanelClient::withTimeout()` added.
- **Cleanup Semester** (`POST admin/projects/cleanup-semester`, `admin.projects.cleanup`): dialog to pick a semester and type `HAPUS`. Runs the same delete flow as the Hapus button for each project in that semester. Projects that are provisioning or already deleting are skipped and listed.
- `<x-page-header>` component, `vendor/pagination/tefa.blade.php`, `ProjectStatus::shortLabel()/chipClasses()/dotClasses()`, `ProjectStack::shortLabel()`.
- Tests: `tests/Feature/AdminPanelRedesignTest.php` (semester labels, auto semester, sync, server status online/offline, cleanup with confirmation, admin-only).

### Changed

- **Navbar**: Panel Admin, Pengguna, a divider, then Proyek Saya and Ajukan Hosting. Active tab gets a pill and an orange underline. The "Profil" tab is gone; the name and role badge open the profile. Mobile menu uses the same order.
- Page background is lighter, cards are plain bordered (colored top accents removed).
- Page headers on Proyek Saya, project detail (admin and student), apply and edit forms, Pengguna and Profil now share one header style instead of the gradient banners.
- Status filter: the dropdown became tabs (Semua, Menunggu, Aktif, Ditolak). Gagal and Diproses tabs appear only when they have projects.
- Admin list page size 15 → 10. The list defaults to the current semester; "Semester: Semua" shows everything.
- The amber "upload ulang menunggu" banner moved into the first summary card and the status column.
- `tests/Feature/AdminProjectFilterTest.php` rewritten for tabs, semester and stack filters.

### Not done

- No SSL column in the table: the app does not store SSL status, so showing a badge would be invented data.
- Not run: PHP is not available in the build environment, so the test suite and migration have not been executed.

---

## 2026-12-09 — Dropdown status filter, Laravel SSH deploy, admin code review tools, legacy cleanup and live-server update checklist

### Added

- `database/migrations/2026_12_09_000001_update_projects_subdomain_index_for_soft_deletes.php`: updates the unique index on the project subdomain so it works with soft-deleted projects.
- **Update checklist for the live server**, from comparing the uploaded `test.tefa.my.id.zip` with the current project (without `vendor/`, `bootstrap/cache/` and runtime files in `storage/`): 146 identical, 33 modified, 28 added, 1 removed.
- `DB_QUEUE_RETRY_AFTER=660` setting (new line for the live `.env`).
- **Status dropdown filter** on the admin project list (`admin/projects/index`). The row of status chips is replaced by one "Filter status" dropdown (Semua status, Menunggu Persetujuan, Ditolak, and the other statuses, each with its count). It submits on change, has a "Terapkan" button when JavaScript is off, and a "Hapus filter" link while a filter is active. Pagination keeps the filter. An unknown `?status=` value now falls back to all projects. Test: `tests/Feature/AdminProjectFilterTest.php`.
- **Optional Laravel deploy over local SSH** (from the pasted deploy guide), off by default.
  - `app/Services/Hosting/LaravelDeployRunner.php` opens an SSH connection to `127.0.0.1` with phpseclib and a dedicated key, then runs `/usr/local/bin/deploy-laravel.sh <domain> <db_name> <db_user> <db_pass>` (arguments escaped; domain is validated first).
  - Called by `ProjectProvisioningService` after the code is uploaded, on both provision and redeploy, only for the Laravel stack. It runs inside the existing `ProvisionProjectJob` / `RedeployProjectJob`, so no separate `ProvisionStudentSite` job was needed and the browser does not wait.
  - New config block `hosting.laravel_deploy` in `config/hosting.php`: `HOSTING_LARAVEL_DEPLOY` (default `false`), `_HOST`, `_PORT`, `_USER`, `_KEY`, `_SCRIPT`, `_TIMEOUT`.
  - Admin log gets `laravel_deploy` entries (start, success, error with script output). The database password is removed from log output and error messages, output is cut to the last 4,000 characters, and students never see these entries.
  - Missing phpseclib, missing key file, a failed SSH login or a non-zero exit code stop the deploy and mark the project Failed with a clear message.
  - Setup steps (phpseclib, key, `authorized_keys` restrictions, Supervisor worker) are in the new `docs/LARAVEL_DEPLOY_SETUP.md`. The worker command there uses `--timeout=600` (not 300) to match the job timeout.
  - Tests: `tests/Feature/LaravelDeployRunnerTest.php`.
  - Security: the key lets the `www` user run a script as root. Student sites also run as `www` on the same VPS, so check that their code cannot read `storage/app/deploy_key` before enabling this (details in the doc).
- **Admin source review** on the admin project page (and on a pending re-upload):
  - **Git link:** a clickable "Buka repository" button that opens the repository on the submitted branch (GitHub, GitLab, Bitbucket and Codeberg URL formats). It opens in a new tab with `noopener noreferrer nofollow`. No link is made for non-HTTPS URLs, URLs with embedded credentials, or hosts outside `hosting.allowed_git_hosts`; the admin gets a note to copy the URL manually instead.
  - **Download ZIP:** admin-only button. Routes `admin.projects.zip` and `admin.projects.update-request.zip` sit inside the existing `auth` + `admin` group (students get 403, guests are sent to login). The update-request route checks the request belongs to the project. Only files under `project-uploads/` that exist are served (otherwise 404), with `X-Content-Type-Options: nosniff`.
  - **Download log:** every download writes a `zip_download` entry to the admin log. Students never see it (unknown actions are hidden from their history).
  - **ZIP contents list:** file count, total extracted size, and a collapsible list of names and sizes (read-only, nothing is extracted). Flagged files are listed first.
  - **Risk warnings:**
    - Danger: `.env` and `.env.*` (not `.env.example`), private keys and credential files (`id_rsa`, `*.pem`, `*.key`, `.npmrc`, `credentials.json` and similar), PHP files inside upload/media folders (`uploads`, `images`, `media`, `files` and similar), and PHP disguised with a double extension (`shell.php.jpg`).
    - Check: `.sh`/`.bat`/`.exe`/`.jar` and similar, `.htaccess`, database dumps (`.sql`, `.sqlite`, `.db`), and a `.git/` folder (reported once).
    - `node_modules/`, `vendor/` and virtualenv folders are skipped for script and upload-folder checks, to avoid false alarms.
  - Files: `ArchiveSecurityValidator::gitBrowseUrl()` and `inspectZipContents()`, `ProjectReviewController::downloadZip()` / `downloadUpdateZip()`, new view `admin/projects/_source-review.blade.php`, routes in `routes/web.php`.
  - Tests: new `tests/Feature/AdminSourceReviewTest.php` (git link, credential URLs, warnings, admin-only download, 404 cases, student cannot see the log entry).
  - Limits: this is a read-only helper, not a malware scanner. A clean result does not mean the code is safe.

### Changed

Files to replace on the server (33 modified):

- **Controllers and requests:** `Admin/ProjectReviewController.php`, `ProfileController.php`, `Student/ProjectController.php`, `Requests/Concerns/HasProjectValidationRules.php`, `ProfileUpdateRequest.php`, `StoreProjectRequest.php`, `UpdateProjectRequest.php`
- **Jobs, models and services:** `DeleteProjectJob.php`, `ProvisionProjectJob.php`, `RedeployProjectJob.php`, `Models/DeploymentLog.php`, `Models/Project.php`, `Models/User.php`, `Services/Hosting/AaPanelClient.php`, `Services/Hosting/ProjectProvisioningService.php`
- **Routes and config:** `routes/web.php`, `config/hosting.php`, `config/queue.php`, `.env.example`
- **Views:** `layouts/app`, `profile/edit`, `auth/login`, `auth/register`, `admin/projects/index`, `admin/projects/show`, `student/projects/_form`, `create`, `edit`, `index`, `show`
- **Tests:** `tests/Feature/PblHostingWorkflowTest.php`

Do **not** overwrite these two on the live server:

- `.env`: keep the live DB and aaPanel credentials (`HOSTING_DRIVER=live`, `AAPANEL_URL`, `AAPANEL_API_KEY`, `APP_KEY`). Only add `DB_QUEUE_RETRY_AFTER=660`, plus `HOSTING_STUDENT_VIEW_DB=false` to keep database credentials hidden from students.
- `database/database.sqlite`: local dev file, must not replace the live database.

New files to add (28):

- `app/Http/Requests/RequestProjectUpdateRequest.php`, `app/Models/ProjectUpdateRequest.php`, `app/Services/Hosting/ArchiveSecurityValidator.php`, `resources/views/admin/projects/_source-review.blade.php`, `app/Services/Hosting/LaravelDeployRunner.php`, `docs/LARAVEL_DEPLOY_SETUP.md`
- Migrations `2026_12_07_000001_create_project_update_requests_table.php`, `2026_12_07_000002_add_phone_to_users_table.php`, `2026_12_09_000001_update_projects_subdomain_index_for_soft_deletes.php`
- Tests `ProfileTest.php`, `SecurityHardeningTest.php`, `AdminSourceReviewTest.php`, `AdminProjectFilterTest.php`, `LaravelDeployRunnerTest.php`
- Laravel root files (only if the server does not already have them): `artisan`, `composer.json`, `composer.lock`, `phpunit.xml`, `package.json`, `vite.config.js`, `.editorconfig`, `.gitattributes`, `.gitignore`, and the `storage/` `.gitignore` placeholders
- Optional docs: `history log.md`, `simplified log.md`, `fix_09_12_2026_12_45.md` (skip `.phpunit.result.cache`)

### Removed

- `app/Http/Requests/RedeployProjectRequest.php` on the live server (replaced by `RequestProjectUpdateRequest.php`).
- **Legacy cleanup (94 unused files, project went from 177 to 83 files).** Nothing in `routes/web.php` reached these. This also covers the "unrouted legacy leftovers" noted on 2026-12-07.
  - **Views (about 40):** `catalog`, `welcome`, `dashboard`, `services/`, `invoices/`, `orders/`, `databases/`, `admin/plans/`, `admin/users/`, `admin/services/`, `admin/invoices/`, `admin/dashboard`, the Breeze pages `auth/forgot-password`, `reset-password`, `confirm-password`, `verify-email`, `profile/partials/`, every file in `components/`, `layouts/guest` and `layouts/navigation` (never included anywhere).
  - **Controllers:** `Admin/{Plan,Invoice,Service,User,Dashboard}Controller`, `InvoiceController`, `ServiceController`, `CatalogController`, `OrderController`, `DashboardController`, `HomeController`, `DatabaseController`, and all 9 Breeze controllers in `Auth/`.
  - **Routes, middleware and requests:** `routes/auth.php` (never loaded), `Middleware/EnsureAdmin` (duplicate of `EnsureUserIsAdmin`), `Requests/Auth/LoginRequest`.
  - **Models (16):** `Server`, `HostingOrder`, `HostingAccount`, `ActivityLog`, `Order`, `Plan`, `HostingPlan`, `Payment`, `Setting`, `SupportTicket`, `ServerMetric`, `Service`, `TicketReply`, `Invoice`, `Domain` (actually a migration saved in the models folder), `HostingDatabase`.
  - **Services, jobs, commands, view classes:** `MysqlManager`, `ProvisioningService`, `BillingService`, `AaPanelService`, `ProxmoxService`, `ProvisionServiceJob`, `BillingRun` and `TefaDoctor` commands, `View/Components/AppLayout` and `GuestLayout`.
  - **Config and schema:** `config/tefa.php`, `database/tefa-schema.sql`.
  - **Kept on purpose:** the old migrations (`orders`, `invoices`, `plans`, `services` tables), `database.sqlite`, and `resources/css/app.css` and `resources/js/*` (Vite config was not in the zip, so it may still point at them).
  - **Checks done:** all remaining PHP files pass `php -l`. No leftover references to removed classes. Every `view()`, `@extends`, `@include` and `route()` name resolves. The test suite was not run because there is no `vendor/`.

### Noticed but not changed

- **Temporary deploy zip on aaPanel** (`deploy_{timestamp}.zip` in `/www/wwwroot/{domain}`): `ProjectProvisioningService.php` already deletes it right after `unzipFile()` succeeds (`$this->aaPanel->deleteFile($remoteZipPath)`), and deletes the temporary Git download in `finally`. Small improvement: move `deleteFile($remoteZipPath)` into a `try/finally` so it is also removed on VM 2 when UnZip fails.
- **Student's uploaded zip** (`storage/app/private/project-uploads/{uuid}.zip`): kept after a successful deploy, deleted only when the project is deleted or replaced by an approved re-upload.
- **Auto-deleting the student zip** right after a successful deploy (then `zip_path = null`) is possible, but has a trade-off. A running zip project that uses "Ajukan Perubahan Subdomain / Layanan" does not upload a new zip, and `ProvisionProjectJob` needs `zip_path` to deploy to the new `/www/wwwroot/{new_domain}` folder. `show.blade.php` would also show "Arsip .zip (Belum ada)".
  - Option: delete the zip after a successful `provision()` / `redeploy()` but keep it on failure, so Retry still works.
  - Then either copy the files from the old site folder when the subdomain changes (single-server setup), or require a new zip upload for a subdomain change.
  - Not implemented. Waiting for a decision.

### Needs your action

After replacing the files on the server, run in the project root:

1. `php artisan migrate --force`
2. `php artisan optimize:clear`
3. `php artisan queue:restart`
4. Run `php artisan route:clear`, `php artisan view:clear` and `php artisan config:clear` (new routes, views and config).
5. Run `php artisan test` to confirm nothing depended on the removed files.
6. Only if you want Laravel deploy over SSH: follow `docs/LARAVEL_DEPLOY_SETUP.md` (`composer require phpseclib/phpseclib`, key setup, then `HOSTING_LARAVEL_DEPLOY=true`). Nothing changes until you do.
7. Optional: add a migration that drops the old `orders`, `invoices`, `plans` and `services` tables if they are no longer needed.

If `artisan` / `composer.json` were not already on the server, also run `composer install --no-dev --optimize-autoloader`.

---

## 2026-12-07 — User-view cleanup, approval-gated re-upload, cross-device UI

UI/UX guidance came from the UI UX Pro Max skill (design-system, UX, and Laravel/HTML-Tailwind searches). The TEFA brand colors (navy `#223e95`, orange `#fe9a05`) were kept on purpose instead of switching to the skill's suggested teal.

### Added

- **Approval-gated re-upload.** After a site is live, a student can no longer re-deploy on their own. They submit a *re-upload request* (new `.zip` or Git update, optional note). The live site keeps running its current version until an admin decides.
  - `database/migrations/2026_12_07_000001_create_project_update_requests_table.php`
  - `app/Models/ProjectUpdateRequest.php` (statuses: pending, approved, rejected, cancelled)
  - `app/Http/Requests/RequestProjectUpdateRequest.php` (owner only, one pending request at a time)
  - `Student\ProjectController::requestUpdate()` and `cancelUpdate()`
  - `Admin\ProjectReviewController::approveUpdate()` (swaps the project's source, queues `RedeployProjectJob`) and `rejectUpdate()` (reason required, uploaded zip deleted)
  - Routes: `projects.update-request`, `projects.update-request.cancel`, `admin.projects.update-request.approve`, `admin.projects.update-request.reject`
  - `Project::updateRequests()`, `Project::pendingUpdateRequest()`, `Project::canRequestUpdate()`
- **Approval note on the apply form** (`student/projects/create.blade.php`): tells students that every re-upload after the site is live needs admin approval, and that the site keeps running meanwhile. The same note appears on the re-upload card in the project page.
- **Admin review UI**: "Pengajuan Upload Ulang Kode" panel with approve/reject on the project page, "Riwayat Pengajuan Upload Ulang" list, a pending-count banner and "Upload ulang menunggu" badges in the project list.
- **Student-safe history**: `DeploymentLog::studentSummary()` maps internal log entries to short friendly sentences and hides technical entries.
- **Config flag** `hosting.student_can_view_database` (`HOSTING_STUDENT_VIEW_DB`, default `false`) to bring the database credentials card back for students if ever needed.
- **Tests** in `tests/Feature/PblHostingWorkflowTest.php`: re-upload creates a pending request and queues nothing, one pending request per project, owner-only submit, admin approve swaps source and queues redeploy, admin reject keeps the site running, student page hides logs and DB credentials, apply form shows the approval note.
- **Mobile navigation menu** (hamburger) with keyboard support (Escape closes), plus a "skip to content" link.
- "Sudah punya akun? Masuk di sini" link on the register page.

### Changed

- **Re-upload no longer instant.** Before: the "Re-deploy Kode (Tanpa Persetujuan Admin)" card dispatched `RedeployProjectJob` immediately. Now it goes through the approval flow above.
- **Student project page** (`student/projects/show.blade.php`) rewritten:
  - "Detail Login Database" card replaced by a short database status line (credentials and phpMyAdmin link return only if the config flag is on).
  - "Riwayat Aktivitas & Deploy" (raw log messages) replaced by "Riwayat Status" with friendly sentences only.
  - "Deploy Terakhir Gagal: {raw error}" replaced by a generic message; the raw error stays visible to admins only.
  - Removed "Port Internal" from hosting info.
- **Server jargon removed from student-facing text**: "aaPanel VM 2" in the database checkbox, "Versi PHP (aaPanel)" label, "Log Error Situs (VM 2)".
- **Footer**: the "Mode: LIVE / Domain" line now shows to admins only.
- **Cross-device layout** (`layouts/app.blade.php` and all student, admin, and auth views):
  - Viewport now includes `viewport-fit=cover`; safe-area padding for notched phones; `100dvh` page height.
  - Project lists render as cards on phones and as tables from tablet width up (student and admin).
  - Touch targets at least 44px on touch screens; form fields use 16px text on phones to stop iOS/Android auto-zoom.
  - Long subdomains, URLs, and emails wrap instead of pushing the page sideways.
  - Action buttons stack full-width on phones.
  - Form labels are now linked to their inputs (`for`/`id`); added `autocomplete`, `inputmode`, and `autocapitalize` hints.
  - Visible focus ring, `prefers-reduced-motion` respected.
  - Contrast: small gray text moved from `slate-400/500` to `slate-600`; orange link text `#ea580c` (about 3.6:1 on white) changed to `#b9440a` (about 5.4:1).
  - Admin Approve/Reject buttons darkened one step for stronger contrast.

### Fixed

- **No navigation on phones.** The nav links used `hidden md:flex`, so below 768px there was no menu at all. The hamburger menu fixes this.
- Admin provisioning log colored failures red only for status `failed`, but the service writes `error`. Both are handled now.
- Admin log rows and header wrap cleanly on narrow screens.

### Removed

- Student route `POST /projects/{project}/fetch-logs` and `ProjectController::fetchErrorLogs()`: students could no longer read raw server error logs from the panel.
- Student route `POST /projects/{project}/redeploy` and `ProjectController::redeploy()`.
- `app/Http/Requests/RedeployProjectRequest.php` (replaced by `RequestProjectUpdateRequest`).
- Database credentials card and phpMyAdmin button from the default student view.
- Raw `last_error` and raw log messages from the student view.

### Needs your action

1. Run `php artisan migrate` (creates `project_update_requests`).
2. Run `php artisan view:clear` and `php artisan route:clear`.
3. Students whose apps need DB credentials must now get them from an admin, or set `HOSTING_STUDENT_VIEW_DB=true` in `.env`.

### Noticed but not changed

- `.env` was inside the uploaded zip and has `APP_DEBUG=true` and `HOSTING_DRIVER=live`. Set `APP_DEBUG=false` in production and rotate any real keys that were shared in that zip.
- `DatabaseSeeder` creates `admin@pbl.local` with the password `password`. Change it before going live.
- `layouts/app.blade.php` loads Tailwind from `cdn.tailwindcss.com`, which is meant for development. A compiled Vite build is better for production.
- Unrouted legacy leftovers: `DatabaseController`, `InvoiceController`, `OrderController`, `ServiceController`, `CatalogController`, their views (`databases/`, `invoices/`, `orders/`, `services/`, `catalog`, `dashboard`), and `routes/auth.php`. Nothing loads them today, so students cannot reach them, but they are safe to delete.
- `test_admin_approve_provisions_zip_project...` asserts `app_port === 3100`, but the mock provisioner sets `80`. That assertion looks stale and predates this change.
- The upload contained no `composer.json`, `artisan`, or `vendor/`, so the app and test suite were not run. PHP files were syntax-checked (`php -l`) and Blade tag balance was checked by script only.
