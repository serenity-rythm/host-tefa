# Konteks Repository TEFA JOSS

Dokumen ini merangkum checkout saat ini. Referensi menunjuk ke kode sumber; `.env` asli dan log tidak dibaca. Hal yang belum dapat dibuktikan ditandai **UNKNOWN**.

## 1. RINGKASAN

TEFA JOSS adalah panel web Laravel untuk hosting proyek PBL, pengajuan/ulasan proyek, layanan dan pembayaran, serta administrasi akun (lihat `routes/web.php`, `app/Http/Controllers/Student/ProjectController.php`, dan `app/Http/Controllers/Admin/ProjectReviewController.php`). Peran yang dikenali model adalah `admin`, `student` (label Mahasiswa), dan `user`; tipe akun juga dibedakan sebagai mahasiswa/umum dan internal/eksternal (`app/Models/User.php`).

- Runtime yang dideklarasikan: PHP `^8.3`. Laravel constraint `^13.17`, terpasang di lock sebagai v13.45.0 (`composer.json`, `composer.lock`).
- DB default SQLite; konfigurasi juga menyediakan MySQL/MariaDB, PostgreSQL, dan SQL Server. DB produksi: **UNKNOWN** (`config/database.php`).
- Paket runtime utama: `laravel/framework`, `laravel/tinker`, `midtrans/midtrans-php`. Dev: PHPUnit, Faker, Mockery, Laravel Pint/Pail/Pao, Collision (`composer.json`).
- Frontend: Vite 8, Laravel Vite plugin 3, Tailwind CSS 4 (`package.json`, `vite.config.js`).

## 2. ARSITEKTUR

- `app/Http/Controllers`: endpoint HTML/JSON; terpisah Admin, Auth, Student, dan controller umum.
- `app/Http/Requests`: validasi/otorisasi request; `HasProjectValidationRules` dipakai bersama untuk input proyek.
- `app/Services`: operasi bisnis/integrasi (auth OTP, billing, Midtrans, provisioning aaPanel/Proxmox, file manager, GitHub Actions). Provisioning proyek berjalan melalui `ProjectProvisioningService`; `ProvisionProjectJob` memanggil service tersebut (`app/Services/Hosting/ProjectProvisioningService.php`, `app/Jobs/ProvisionProjectJob.php`).
- `app/Jobs`: provisioning/deploy/delete background jobs; `app/Models`, `app/Enums`, `app/Notifications`, `app/Rules`, `app/Support`, dan `app/View/Components` berisi domain/data pendukung.
- `routes/web.php` adalah rute aplikasi aktif. `bootstrap/app.php` tidak mendaftarkan `routes/auth.php`; jangan menambah rute di file auth scaffold tanpa menghubungkannya.
- Tidak ditemukan direktori/dedicated implementation `app/Repositories`, `app/Policies`, atau `app/Events`. Logika domain ada campuran di model (status/relasi), Form Request, controller, dan Service; jangan mengasumsikan pola Repository/Policy.
- `database/migrations` berisi migrasi Laravel; `database/tefa-schema.sql` adalah skema SQL terpisah dan bukan migrasi Laravel.

## 3. DATA

Tabel inti dari migrasi: `users`, `password_reset_tokens`, `sessions`, `cache`, `cache_locks`, `jobs`, `job_batches`, `failed_jobs`, `projects`, `deployment_logs`, `notifications`, `plans`, `services`, `orders`, `invoices`, `project_update_requests`, dan `payments` (`database/migrations/*.php`).

Peta migrasi: `0001_01_01_000000_create_users_table`, `0001_01_01_000001_create_cache_table`, `0001_01_01_000002_create_jobs_table`; `2026_01_01_000001_add_role_to_users_table`, `2026_01_01_000002_create_projects_table`, `2026_01_01_000003_create_deployment_logs_table`; `2026_11_16_080443_create_orders_table`, `2026_11_16_080444_create_invoices_table`, `2026_11_16_081724_create_notifications_table`; `2026_11_17_100000_add_tefa_fields_to_users_table`, `100100_create_plans_table`, `100300_create_services_table`, `100500_add_tefa_foreign_keys`, `100600_fix_tefa_datetime_columns`; `2026_12_07_000001_create_project_update_requests_table`, `000002_add_phone_to_users_table`; `2026_12_09_000001_update_projects_subdomain_index_for_soft_deletes`; `2026_12_15_000001_add_semester_to_projects_table`; `2026_12_16_000001_add_otp_columns_to_users_table`, `000002_add_package_fields_to_plans_table`, `000003_add_account_and_project_payment_fields`, `000004_add_stack_options_to_plans_and_projects`; `2026_12_18_000001_add_midtrans_project_orders`, `000002_add_project_name_to_projects`. Sumber: nama file di `database/migrations/`.

| Model/tabel | Skema kunci, relasi, aturan mass assignment |
|---|---|
| `User` / users | email unik, role, account/customer type, OTP dan kredensial. `#[Fillable]`: `name,email,password,role,nim_or_nidn,phone,group_default,customer_type,account_type,mock_verified_email`; `#[Hidden]`: password, remember token, OTP. `projects()` dan `services()` HasMany; helper role/verification/kuota ada di model (`User.php`, migrasi users dan tambahan users). |
| `Project` / projects | `user_id`, `subdomain` unik (indeks diubah untuk soft delete), stack/source, status/approval, path/resource deploy, opsi DB/paket, pembayaran; soft deletes. `#[Fillable]`: `user_id,group_name,team_members,project_title,project_name,description,subdomain,semester,stack,php_version,needs_database,source_type,zip_path,git_url,git_branch,start_command,status,rejection_reason,last_error,approved_by,approved_at,deployed_at,aapanel_site_id,remote_path,app_port,db_name,db_username,db_password,plan_id,price,billing_period,payment_status,account_type,paid_at,allowed_stacks,allowed_php_versions,allow_database,max_databases`; password DB encrypted dan hidden. Relasi belongsTo User/approver/Plan; hasOne paymentOrder/pendingUpdateRequest; hasMany deploymentLogs/updateRequests. Helper: semester, domain, displayName, status edit/redeploy/update/file-manager (`Project.php`, `2026_01_01_000002_create_projects_table.php`, migrasi `2026_12_*`). |
| `Plan` / plans | `$fillable`: `type,name,description,cpu_cores,ram_mb,disk_gb,price_monthly,internal_price_monthly,proxmox_template_id,php_version,is_active,sort,bandwidth_gb,websites_count,databases_count,billing_period,internal_note,allowed_stacks,allowed_php_versions,allow_database,max_databases`; cast JSON/boolean/int. `scopeActive()` mengurutkan paket aktif; hasMany orders (`Plan.php`, migrasi plans dan package/stack options). |
| `Order` / orders | `$fillable`: `user_id,plan_id,cycle_months,label,status,project_id,gateway_order_id,amount,expires_at`; belongsTo user/plan/project; hasMany invoices/payments. |
| `Invoice` / invoices | `$fillable`: `number,user_id,order_id,service_id,amount,status,proof_path,admin_note,due_at,paid_at`; belongsTo user/order/service; `proofUrl()` membangun URL storage publik. |
| `Payment` / payments | `$fillable`: `invoice_id,order_id,user_id,transaction_code,transaction_id,amount,payment_method,payment_type,payment_proof,status,snap_token,paid_at`; belongsTo order/invoice/user. |
| `Service` / services | `$fillable`: `user_id,plan_id,order_id,type,label,status,ip_address,proxmox_vmid,aapanel_site_id,credentials,provision_error,activated_at,expires_at`; credentials `encrypted:array`; belongsTo user/plan/order dan hasMany invoices. |
| `DeploymentLog` / deployment_logs | `#[Fillable]`: `project_id,triggered_by,action,status,message,output`; belongsTo project/user; `studentSummary()` menyaring pesan teknis. |
| `ProjectUpdateRequest` / project_update_requests | `#[Fillable]`: `project_id,user_id,source_type,zip_path,git_url,git_branch,start_command,note,status,rejection_reason,reviewed_by,reviewed_at`; belongsTo project/user/reviewer; helper `isPending()`, `statusLabel()`, `sourceSummary()`. |
| Model hosting/legacy | `$fillable`: `HostingPlan` (`name,slug,description,price,billing_period,disk_space,bandwidth,max_domains,max_databases,is_active`); `HostingOrder` (`order_number,user_id,hosting_plan_id,price,billing_period,status,notes`); `HostingAccount` (`hosting_order_id,server_id,username,password,domain,status,started_at,expires_at`); `HostingDatabase` (`hosting_account_id,database_name,database_username,database_password,database_host,status`); `Server` (`name,hostname,ip_address,operating_system,web_server,status,total_storage,used_storage,description`); `ServerMetric` (`server_id,cpu_usage,ram_usage,disk_usage,network_in,network_out,recorded_at`); `SupportTicket` (`user_id,hosting_account_id,assigned_to,ticket_number,subject,message,priority,status`); `TicketReply` (`support_ticket_id,user_id,message,attachment`); `ActivityLog` (`user_id,action,description,properties,ip_address`); `Setting` (`key,value,group`). Relasi: plan→orders; order→user/plan/account/invoice; account→order/server/databases/tickets serta `domains()` ke `Domain`; database→account; server→accounts/metrics; metric→server; ticket→user/admin/account/replies; reply→ticket/user; activity→user/morph subject. Password/credentials tertentu dienkripsi/hidden (`app/Models/*.php`). |

Tidak ditemukan migrasi `create_*` untuk sebagian model hosting tambahan tersebut; tabel/persistence-nya **UNKNOWN**. Method `HostingAccount::domains()` merujuk class `Domain`, tetapi file `app/Models/Domain.php` berisi migration anonim untuk `settings`, bukan class model Domain. Untuk kolom lengkap, lihat model sumber; tidak ada `$guarded` khusus yang ditemukan di model.

Kolom kunci proyek: `user_id`, `subdomain`, `stack`, `source_type`, `status`, `approved_by/at`, `remote_path`, `aapanel_site_id`, `db_name`, `db_password`, `plan_id`, `price`, `payment_status`; `db_password` encrypted cast dan hidden (`Project.php`). Relasi penting: proyek milik user, log deployment dan pengajuan update milik proyek; order pembayaran dapat terkait proyek (`Project.php`, migrasi proyek/orders/payments).

## 4. ROUTING

Rute berikut dimuat dari `routes/web.php`; `bootstrap/app.php` juga mendaftarkan health route `/up`. Middleware group berlaku ke setiap anggota. `guest` berarti hanya untuk tamu; login? kolom menandai apakah autentikasi wajib.

| Method | URI | Middleware | Handler | Login |
|---|---|---|---|---|
| POST | `/payments/midtrans/notification` | web; CSRF dikecualikan | `MidtransNotificationController::__invoke` | Tidak |
| GET | `/` | web | closure (redirect berdasarkan user) | Tidak |
| GET, POST | `/login` | guest; POST throttle 10/menit | `AuthController@showLogin`, `@login` | Tidak |
| GET, POST | `/register` | guest; POST throttle 6/menit | `RegisterController@show`, `@store` | Tidak |
| GET, POST | `/register/verify` | guest; POST throttle 15/menit | `RegisterController@showVerify`, `@verify` | Tidak |
| POST | `/register/resend` | guest; throttle 4/menit | `RegisterController@resend` | Tidak |
| GET, POST | `/forgot-password` | guest; POST throttle 5/menit | `PasswordResetController@showForgot`, `@sendLink` | Tidak |
| GET | `/reset-password/{token}` | guest | `PasswordResetController@showReset` | Tidak |
| POST | `/reset-password` | guest; throttle 5/menit | `PasswordResetController@reset` | Tidak |
| POST | `/logout` | auth | `AuthController@logout` | Ya |
| GET | `/dashboard` | auth | `DashboardController::__invoke` | Ya |
| GET, PATCH | `/profile` | auth | `ProfileController@edit`, `@update` | Ya |
| PUT | `/profile/password` | auth | `ProfileController@updatePassword` | Ya |
| GET | `/catalog` | auth | `CatalogController::__invoke` | Ya |
| GET, POST | `/orders/{plan}` | auth | `OrderController@create`, `@store` | Ya |
| GET | `/services`, `/services/{service}` | auth | `ServiceController@index`, `@show` | Ya |
| POST | `/services/{service}/renew` | auth | `ServiceController@renew` | Ya |
| GET | `/invoices`, `/invoices/{invoice}` | auth | `InvoiceController@index`, `@show` | Ya |
| POST | `/invoices/{invoice}/proof` | auth | `InvoiceController@proof` | Ya |
| GET | `/projects`, `/projects/create`, `/projects/{project}`, `/projects/{project}/edit` | auth | `ProjectController@index`, `@create`, `@show`, `@edit` | Ya |
| POST | `/projects`, `/projects/{project}/update-requests`, `/projects/{project}/service-change`, `/projects/{project}/payment` | auth | `ProjectController@store`, `@requestUpdate`, `@requestServiceChange`, `@startPayment` | Ya |
| PUT | `/projects/{project}` | auth | `ProjectController@update` | Ya |
| POST | `/projects/{project}/update-requests/{updateRequest}/cancel` | auth | `ProjectController@cancelUpdate` | Ya |
| GET | `/projects/{project}/files` | auth | `FileManagerController@index` | Ya |
| GET | `/projects/{project}/files/list`, `/content` | auth; throttle 240/menit | `FileManagerController@list`, `@content` | Ya |
| PUT | `/projects/{project}/files/content` | auth; throttle 90/menit | `FileManagerController@save` | Ya |
| POST | `/projects/{project}/files/create`, `/rename`, `/upload`, `/extract` | auth; throttle 90/menit | `FileManagerController@create`, `@rename`, `@upload`, `@extract` | Ya |
| DELETE | `/projects/{project}/files/item` | auth; throttle 90/menit | `FileManagerController@delete` | Ya |
| GET | `/projects/{project}/actions` | auth; pemilik proyek | `Student\GitHubActionsController@index` | Ya |
| POST | `/projects/{project}/actions/dispatch` | auth; pemilik proyek; throttle 3/menit | `Student\GitHubActionsController@dispatch` | Ya |
| GET | `/projects/{project}/actions/artifact` | auth; pemilik proyek; throttle 10/menit | `Student\GitHubActionsController@artifact` | Ya |
| GET | `/admin/dashboard` | auth, admin | `Admin\DashboardController::__invoke` | Ya |
| GET | `/admin/plans`, `/admin/plans/create`, `/admin/plans/{plan}/edit` | auth, admin | `Admin\PlanController@index`, `@create`, `@edit` | Ya |
| POST | `/admin/plans` | auth, admin | `Admin\PlanController@store` | Ya |
| PUT, DELETE | `/admin/plans/{plan}` | auth, admin | `Admin\PlanController@update`, `@destroy` | Ya |
| GET | `/admin/services` | auth, admin | `Admin\ServiceController@index` | Ya |
| POST | `/admin/services/{service}/{action}` | auth, admin | `Admin\ServiceController@action` | Ya |
| GET | `/admin/invoices` | auth, admin | `Admin\InvoiceController@index` | Ya |
| POST | `/admin/invoices/{invoice}/confirm`, `/reject` | auth, admin | `Admin\InvoiceController@confirm`, `@reject` | Ya |
| GET | `/admin/projects`, `/admin/projects/{project}` | auth, admin | `Admin\ProjectReviewController@index`, `@show` | Ya |
| POST | `/admin/aapanel/sync`, `/admin/projects/cleanup-semester`, `/admin/projects/bulk` | auth, admin | `ProjectReviewController@syncAaPanel`, `@cleanupSemester`, `@bulk` | Ya |
| GET | `/admin/projects/{project}/zip`, `/admin/projects/{project}/update-requests/{updateRequest}/zip` | auth, admin | `ProjectReviewController@downloadZip`, `@downloadUpdateZip` | Ya |
| POST | `/admin/projects/{project}/approve`, `/reject`, `/retry` | auth, admin | `ProjectReviewController@approve`, `@reject`, `@retry` | Ya |
| POST | `/admin/projects/{project}/update-requests/{updateRequest}/approve`, `/reject` | auth, admin | `ProjectReviewController@approveUpdate`, `@rejectUpdate` | Ya |
| DELETE | `/admin/projects/{project}` | auth, admin | `ProjectReviewController@destroy` | Ya |
| GET | `/admin/users`, `/admin/users/create` | auth, admin | `Admin\UserController@index`, `@create` | Ya |
| POST | `/admin/users`, `/admin/users/import`, `/admin/users/bulk` | auth, admin | `Admin\UserController@store`, `@import`, `@bulk` | Ya |
| PUT | `/admin/users/{user}/role`, `/password` | auth, admin | `Admin\UserController@updateRole`, `@updatePassword` | Ya |
| GET | `/up` | framework health | Laravel framework handler | Tidak |

`routes/auth.php` berisi rute scaffold lain, tetapi tidak aktif menurut `bootstrap/app.php`.

## 5. AUTH & OTORISASI

Login menggunakan session Laravel (`Auth::attempt`, session regenerate, logout/invalidate); registration memakai OTP email 6 digit yang disimpan sebagai HMAC, memiliki expiry/cooldown/attempt limit (`AuthController.php`, `RegisterController.php`, `Services/Auth/EmailOtp.php`). Middleware `admin` di-alias ke `EnsureUserIsAdmin`; rute admin memakai `auth` + `admin` (`bootstrap/app.php`, middleware tersebut). Tidak ada Policy/Gate yang ditemukan. Ownership proyek/invoice/service umumnya diperiksa langsung di controller; Midtrans callback memvalidasi signature (`ProjectController.php`, `InvoiceController.php`, `ServiceController.php`, `MidtransSnapService.php`).

## 6. KONVENSI KODE

- Nama kelas PHP PascalCase, method camelCase, route names bertingkat dot notation; controller memisahkan Admin/Student. Form Request mengembalikan rules, `prepareForValidation`, `authorize`, dan `validated()` (contoh `StoreProjectRequest.php`, `HasProjectValidationRules.php`).
- UI utama mengembalikan Blade `View`/redirect dengan flash `success`/`error`; endpoint yang meminta JSON memakai `expectsJson()` dan `response()->json()` (contoh `ProjectController::startPayment`).
- Gunakan `abort_unless` untuk ownership/state terlarang dan Laravel validation untuk input; exception integrasi dilaporkan melalui `report()` atau dicatat `Log` pada flow tertentu. Jangan menganggap semua controller memiliki format JSON seragam.
- Contoh nyata: request proyek menormalkan subdomain, memvalidasi enum stack dan source, lalu memeriksa policy paket/arsip di `HasProjectValidationRules.php`; `ProjectController::store` memakai transaksi DB dan menyimpan upload di disk lokal.

## 7. FRONTEND

Blade berada di `resources/views` (admin, auth, student, profile, layouts, components, services, invoices, dll.). `layouts/app.blade.php` merupakan layout panel dan berisi navigasi/flash; `layouts/guest.blade.php` memakai Vite secara kondisional, CSS `public/css/tefa.css`, dan gambar/asset publik. Komponen Blade reusable ada di `resources/views/components` (button/input/dropdown/badge/plan/service/page header). `resources/js/app.js` minimal; Vite mengompilasi `resources/css/app.css` + JS (`vite.config.js`). Layout panel juga memuat Tailwind CDN langsung, jadi perubahan styling bisa bersinggungan dengan CSS build dan CDN.

## 8. KONFIGURASI & PIPELINE

Nama env yang dirujuk (bukan berarti semuanya wajib sekaligus): `APP_NAME`, `APP_ENV`, `APP_DEBUG`, `APP_URL`, `APP_KEY`, `APP_PREVIOUS_KEYS`; `DB_CONNECTION`, `DB_URL`, `DB_HOST`, `DB_PORT`, `DB_DATABASE`, `DB_USERNAME`, `DB_PASSWORD`; `MAIL_MAILER`, `MAIL_HOST`, `MAIL_PORT`, `MAIL_USERNAME`, `MAIL_PASSWORD`, `MAIL_FROM_ADDRESS`; `HOSTING_DRIVER`, `HOSTING_BASE_DOMAIN`, `HOSTING_FILE_MANAGER`, `STUDENT_EMAIL_DOMAINS`; `AAPANEL_URL`, `AAPANEL_API_KEY`, `PROXMOX_HOST`, `PROXMOX_TOKEN_ID`, `PROXMOX_TOKEN_SECRET`; `MIDTRANS_SERVER_KEY`, `MIDTRANS_CLIENT_KEY`, `MIDTRANS_IS_PRODUCTION`, `PAYMENT_ENABLED_METHODS`; `GITHUB_ACTIONS_TOKEN`, `GITHUB_ACTIONS_OWNER`, `GITHUB_ACTIONS_REPOSITORY`, `GITHUB_ACTIONS_WORKFLOW`, `GITHUB_ACTIONS_REF`; `TEFA_NAME`; integrasi opsional: `AWS_*`, `POSTMARK_API_KEY`, `RESEND_API_KEY`, `SLACK_*`, `PAPERTRAIL_*` (`config/*.php`). Nilai rahasia/IP tidak dicantumkan.

- Instalasi script `composer setup` menjalankan `composer install`, menyalin `.env.example` bila perlu, membuat app key, **migrasi**, `npm install --ignore-scripts`, dan build. Jangan menganggapnya aman tanpa memahami efek migrasi.
- Run script yang tersedia: `composer dev` (`artisan dev`); frontend: `npm run dev`. Build: `npm run build`.
- Test: `composer test` menjalankan `config:clear` lalu `artisan test`; rincian di §9. Database test SQLite memory (`phpunit.xml`).
- `.github/workflows/build-frontend.yml` dipicu untuk proyek Git milik pengguna, meng-clone source GitHub publik di runner, menjalankan `npm ci --ignore-scripts` + `npm run build`, lalu menyimpan output standar sebagai artifact; tidak melakukan deploy. Detail batasan ada di `docs/GITHUB_ACTIONS.md`.
- CI lain: tidak ditemukan. Deploy dilakukan lewat integrasi aaPanel/Proxmox/SSH dalam Services/config; prosedur deployment operasional: **UNKNOWN**.

## 9. TES

Framework PHPUnit (constraint `^12.5.12`), suite Unit dan Feature didaftarkan di `phpunit.xml`. Lokasi saat ini: `tests/Unit` dan `tests/Feature`; nama kasus yang terlihat mencakup OTP/registration, account/profile, project workflow/admin review, deploy runner, project GitHub Actions, security hardening, dan file manager/path sandbox. Cara menjalankan yang dideklarasikan: `composer test` atau `php artisan test`.

## 10. BATASAN & JEBAKAN

- `User::canSubmitHosting()` mengembalikan `isAdmin() || isMahasiswa() || isUmum()`, sementara `isUmum()` berarti bukan admin dan bukan mahasiswa; hasilnya true bagi semua role. Ini bertentangan dengan komentar di method tersebut dan memengaruhi Form Request serta UI—verifikasi aturan produk sebelum mengandalkannya (`app/Models/User.php`, `StoreProjectRequest.php`).
- Migrasi awal memberi role default `customer`, sedangkan model mengenal `admin`, `student`, `user`; ada potensi akun legacy/default yang tidak cocok (`2026_01_01_000001_add_role_to_users_table.php`, `User.php`).
- Ada dua middleware admin (`EnsureAdmin`, `EnsureUserIsAdmin`); yang dipakai alias adalah `EnsureUserIsAdmin`. Jangan memperbaiki satu tanpa memastikan referensi (`bootstrap/app.php`, `app/Http/Middleware/`).
- Model hosting seperti `HostingAccount`/`HostingPlan`/`Server` ada, tetapi migrasi tabel terkait tidak ditemukan. `app/Models/Domain.php` berisi definisi schema `settings` di lokasi/nama yang menyesatkan; keberadaan kelas Domain: **UNKNOWN**.
- Migration `2026_11_17_100500_add_tefa_foreign_keys.php` menangkap `Throwable` dan mengabaikan FK yang gagal; keberhasilan migrate tidak membuktikan semua foreign key terpasang.
- `composer setup` menjalankan migrasi; jangan gunakan sebagai langkah baca/validasi yang netral. `.env`, vendor, storage, dan build output diabaikan Git menurut `.gitignore`; jangan commit secrets atau hasil lokal.
- Proyek memiliki data sensitif deploy/payment (password DB terenkripsi, token integrasi dari config). Jangan menampilkan nilai rahasia atau error teknis mentah kepada mahasiswa; `DeploymentLog::studentSummary()` menyediakan ringkasan tersaring.

## 11. CHECKLIST PENAMBAHAN FITUR

1. Konfirmasi alur dan ownership/state existing serta model/tabel terkait; cek duplikasi model/migrasi.
2. Bila skema perlu berubah, buat migrasi additive yang kompatibel dan konsisten dengan FK/soft-delete/status.
3. Tambahkan/update model: relasi, fillable (`#[Fillable]` atau `$fillable`), casts, hidden/encryption, scope/helper bila pola existing membutuhkannya.
4. Validasi request di Form Request; gunakan trait rules bersama bila domain sama, jangan hanya percaya validasi frontend.
5. Letakkan integrasi/aturan proses panjang di Service; gunakan Job untuk kerja async sesuai pola existing.
6. Tambahkan route di `routes/web.php`, middleware auth/admin/throttle yang sesuai; cek ownership/state di server karena Policy tidak digunakan.
7. Hubungkan controller ke view Blade/layout/component yang tepat; pertahankan redirect/flash atau JSON berdasarkan jenis endpoint.
8. Tambahkan focused PHPUnit Feature/Unit test untuk izin, validasi, perubahan state dan error path; jalankan suite yang relevan.
9. Periksa build frontend bila aset berubah dan pastikan tidak ada perubahan file konfigurasi/secret yang tidak disengaja.

## 12. DAFTAR UNKNOWN

- DB engine, hosting provider, serta perbedaan schema live dengan migrasi lokal.
- Sumber pembuatan tabel untuk model hosting legacy yang tidak punya migrasi `create_*`; apakah `database/tefa-schema.sql` masih dipakai.
- Aturan produk yang dimaksud oleh `canSubmitHosting()` dan nilai role `customer` legacy.
- Email provider/SMTP produksi, aturan verifikasi email yang benar, serta status TODO mock verification.
- Cara deploy resmi, worker/scheduler production, CI eksternal, prosedur backup/restore, dan strategi rollback migrasi.
- Apakah `routes/auth.php`, scaffold auth controller, dan tabel hosting lama masih didukung atau hanya sisa legacy.
