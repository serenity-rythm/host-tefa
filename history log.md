# History Log

Record of every change, fix, and removal made to the TEFA JOSS PBL Hosting Panel.
Newest entry first.

---

## 2026-12-07 — Remove Sakuga VFX components

All components from [finktheartist/sakuga-vfx](https://github.com/finktheartist/sakuga-vfx) (MIT) were removed. Upload forms and success messages go back to plain HTML and server redirects.

### Changed

- **Success message**: the toast (`<sakuga-toast>`) is gone. `layouts/app.blade.php` shows the green success banner for every `success` flash message again, with the full text, instead of only when the toast was too short.
- **Submit buttons**: `<sakuga-button>` replaced by the normal Tailwind `<button type="submit">` (44px touch target kept) on `student/projects/create.blade.php` ("Ajukan Hosting") and `student/projects/show.blade.php` ("Kirim Pengajuan Upload Ulang"). The hidden `sk-fallback` class is gone.
- **Upload forms** (apply form and re-upload form): no more `data-sakuga-upload`. The form submits normally, the browser reloads the page, and validation errors show in the standard error banner at the top of the page.
- **`Student\ProjectController::store()` and `requestUpdate()`**: the `expectsJson()` branch that returned `{redirect: ...}` for the XHR upload was removed. Both always redirect to the project page with the success message.

### Removed

- `public/sakuga-vfx/` (`toast.js`, `button.js`, `progress.js`, `LICENSE`).
- `resources/views/partials/sakuga.blade.php` (loader script, TEFA color overrides, XHR upload handler) and the now-empty `partials/` folder.
- `<sakuga-progress>` upload progress bar and the `data-upload-errors` box on both upload forms.
- `<sakuga-toast>` element and the `@include('partials.sakuga')` line in `layouts/app.blade.php`.
- Upload progress bar behavior: students no longer see a progress bar while a `.zip` uploads.

### Needs your action

1. Run `php artisan view:clear`.

### Checked

- No `sakuga`, `finktheartist`, or `sk-` references remain in `app/`, `resources/`, `routes/`, `config/`, `tests/`, `public/`, or `database/`.
- `ProjectController.php` passes `php -l`; Blade `@if`/`@endif` balance checked by script. The app and tests were not run (no `vendor` autoload run here).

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
