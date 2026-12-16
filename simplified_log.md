```diff
LOG UPDATE 16/12/2026 - Registrasi OTP & 3 Peran

+ NEW: Halaman /register dengan verifikasi OTP email (6 digit, 10 menit, kirim ulang 60 dtk, maks 5 salah)
+ NEW: Peran otomatis: @mhs.politala.ac.id = Mahasiswa, email lain = User
+ NEW: Peran ketiga "User" (nilai database: user). Mahasiswa tetap disimpan sebagai student
+ NEW: Panel Pengguna: ubah peran Admin/Mahasiswa/User per akun (tidak bisa ubah akun sendiri)
+ NEW: Migration kolom OTP, akun lama otomatis dianggap terverifikasi
* CHANGED: Login menolak akun belum verifikasi dan mengarahkan ke halaman OTP
* CHANGED: Role User tidak bisa mengajukan hosting PBL (hanya Admin dan Mahasiswa)
* CHANGED: Akun buatan admin langsung terverifikasi
! NOTE: MAIL_MAILER=log, kode OTP muncul di storage/logs/laravel.log sampai SMTP diatur

LOG UPDATE 15/12/2026 - Panel Admin Redesign & Matching UI

+ NEW: Panel Admin layout: 4 summary cards, status tabs with counts, search, Semester and Stack filters, numbered pagination
+ NEW: Bulk action bar (Setujui, Tolak, Hapus) that only shows when rows are selected
+ NEW: Semester on every project (Ganjil/Genap), filled automatically. Old projects are filled from their submission date (migration 2026_12_15_000001)
+ NEW: Sync aaPanel button and a server card with Online/Offline, RAM, Disk and active database count
+ NEW: Cleanup Semester: pick a semester, type HAPUS, all its projects are deleted from VM 2
+ NEW: Tests for semester, sync, server status and cleanup
* CHANGED: Navbar order: Panel Admin, Pengguna, Proyek Saya, Ajukan Hosting. Profile opens from the name badge
* CHANGED: Status dropdown became tabs. Gagal and Diproses tabs show only when they have projects
* CHANGED: Same header and card style on Proyek Saya, project pages, forms, Pengguna and Profil
* CHANGED: Admin list shows 10 rows per page and starts on the current semester
! NOTE: SSL badge from the design is not shown because SSL status is not stored

LOG UPDATE 09/12/2026 - Dropdown Filter, Laravel SSH Deploy, Admin Code Review Tools, Legacy Cleanup & Server Update Checklist

+ NEW: Migration for the subdomain unique index so it works with soft deletes (2026_12_09_000001)
+ NEW: Update checklist for the live server: 33 files to replace, 28 new files, 1 file to delete, 146 unchanged
+ NEW: DB_QUEUE_RETRY_AFTER=660 setting for the live .env
+ NEW: Admin project list: status filter is now one dropdown (Semua, Menunggu Persetujuan, Ditolak, ...) with counts
+ NEW: Optional Laravel deploy over local SSH: runs the deploy script (composer install etc.) after upload. Off by default, setup in docs/LARAVEL_DEPLOY_SETUP.md
+ NEW: Laravel deploy output in the admin log, with the database password hidden
+ NEW: Admin page: clickable link that opens the student's Git repository on the right branch
+ NEW: Admin page: "Unduh ZIP" button for uploaded zips (admin only, every download is logged for admins)
+ NEW: Admin page: list of the zip's files with sizes, without extracting it
+ NEW: Warnings for risky files in a zip: .env, private keys, PHP in upload folders, PHP disguised as images, .sh scripts, .htaccess, database dumps, .git folder
+ NEW: Same review tools on pending re-upload requests
* CHANGED: Unknown status values in the admin list filter now show all projects
* CHANGED: Live server .env needs DB_QUEUE_RETRY_AFTER=660 (and HOSTING_STUDENT_VIEW_DB=false to keep database credentials hidden from students)
! NOTED: The temporary deploy zip on aaPanel is already deleted right after unzip. Small improvement possible: delete it in a try/finally so it is also removed when unzip fails
! NOTED: The student's uploaded .zip is kept after deploy and is only deleted when the project is deleted or replaced by an approved re-upload
! NOTED: Auto-deleting the student zip after a successful deploy is possible, but a later subdomain change would then have no code to deploy (not implemented, waiting for a decision)
- REMOVED: app/Http/Requests/RedeployProjectRequest.php on the live server (replaced by RequestProjectUpdateRequest.php)
- REMOVED: 94 unused files (177 down to 83). Nothing in the routes reached them
- REMOVED: Old billing/catalog pages: catalog, welcome, dashboard, services, invoices, orders, databases, admin plans/users/services/invoices/dashboard
- REMOVED: Unused Breeze pages (forgot/reset/confirm password, verify email), routes/auth.php and the 9 Auth controllers
- REMOVED: Unused components, guest layout, navigation, profile partials
- REMOVED: 16 unused models, 5 old services, ProvisionServiceJob, BillingRun and TefaDoctor commands, config/tefa.php, tefa-schema.sql
- KEPT: Old migrations and database.sqlite (to avoid breaking existing databases), plus resources/css and resources/js
```

```diff
LOG UPDATE 07/12/2026 - Approval-Gated Uploads & Cleaner User View

+ NEW: Re-upload requests: once a site is live, students send new code (.zip or Git) for admin approval. The site keeps running its current version until then
+ NEW: Admin review panel: approve or reject upload requests with a reason, plus a request history and "Upload ulang menunggu" badges in the project list
+ NEW: Approval note on the apply form and on the re-upload card
+ NEW: Phone navigation menu. Phones had no menu before
+ NEW: Same layout on every device: cards on phones, tables on larger screens, 44px touch targets, no auto-zoom in forms
+ NEW: Student status history with short friendly messages instead of raw logs
+ NEW: HOSTING_STUDENT_VIEW_DB switch to show database credentials to students again
* CHANGED: Re-deploy no longer runs instantly. It needs admin approval
* CHANGED: Student database card shows only "Aktif". Admins handle credentials
* CHANGED: Failed deploys show a generic message to students. Raw errors stay admin-only
* CHANGED: Server jargon removed from student text (aaPanel, VM 2, internal port)
* CHANGED: Footer Mode and Domain now show to admins only
* CHANGED: Small gray text and orange links are darker for readability
! FIXED: Admin log did not color failed entries red
! FIXED: Register page had no link back to login
- REMOVED: Fetch server error log button and route
- REMOVED: Instant student re-deploy route
- REMOVED: phpMyAdmin button from the student view
```
