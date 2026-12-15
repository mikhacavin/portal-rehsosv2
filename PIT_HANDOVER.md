# PIT — Handover pengembangan dari Cline ke Codex

**Tanggal:** 15 Desember 2026 (WIB)
**Proyek:** Portal Informasi Terpadu (PIT), Sekretariat Ditjen Rehabilitasi Sosial
**Checkpoint terakhir:** CP-03.08 — finalisasi fondasi
**Status:** CP-03.07 disetujui pengguna. CP-03.08 menutup audit fondasi dan menyiapkan deployment SQLite dengan frontend prebuilt. Lihat [status pengembangan](DEVELOPMENT_STATUS.md) untuk hasil verifikasi.

## 1. Ringkasan historis pengambilalihan

Buka folder repository lokal yang sudah digunakan Cline: `/Users/salemba/Documents/Application/portal-rehsosv2` (konfirmasi lokasi aktual). Jangan membuat proyek baru, clone ulang, atau menjalankan instalasi/migration secara otomatis. Hentikan Cline sebelum Codex mengedit checkout yang sama.

Baca AGENTS.md, README, PRD, dan dokumentasi proyek yang memang tersedia. Periksa branch, git status, git log, diff tracked dan untracked source files. Branch finalisasi adalah `pit/cp-03-auth-rbac`. Baseline CP-02 adalah `1de39cd`. ZIP template lokal dikecualikan dari Git.

Dokumen ini adalah ringkasan percakapan dan laporan Cline, **bukan hasil inspeksi langsung repository terkini**. Kode aktual, schema, konfigurasi, output test, dan instruksi proyek menjadi sumber kebenaran. Laporkan perbedaan, jangan mengubah kode hanya untuk mencocokkan narasi di sini.

### Aturan kerja yang berlaku

- Satu checkpoint, satu tujuan. Pengguna menyetujui tahap sebelum lanjut; hindari redesign atau refactor yang tidak diminta.
- Fokus tahap ini hanya autentikasi, route protection, login, manajemen akun/satker/role/permission, dan testing.
- Sesudah fondasi stabil, pekerjaan modul bisnis mengikuti arahan pengguna per halaman. Fokus awal yang pernah disebut adalah Timeline. Integrasi MyIntress, SIKS-CC, dan formatting data anggaran dari program hingga akun/jenis belanja masih rencana, bukan scope saat ini.
- Pertahankan UI PIT existing: sage green, ivory, komponen ringan, layout responsif. Gunakan CSS scoped per halaman/komponen. Gunakan SVG outline konsisten (mis. Feather atau ICONSVG yang lisensinya sesuai), tanpa dependency/CDN baru bila tidak perlu. Jangan ubah CSS global untuk menyelesaikan bug lokal.
- Pertahankan model protection, CSRF, otorisasi backend, dan validasi. Jangan menambah fillable untuk atribut sensitif RBAC demi mempercepat fix.
- Tidak mengubah DB development, seed ulang, migrate:fresh, menghapus akun/satker, mengubah konfigurasi, atau memasang dependency tanpa izin. Pengujian menggunakan database terisolasi. Jangan log password, hash, token, atau secrets.
- Tidak commit otomatis; review diff dan persetujuan pengguna dulu. ZIP distribusi view, .env, database development, serta secrets tidak boleh ikut commit. Jangan hapus file tanpa persetujuan.
- Template Blade yang telah disetujui pengguna dipertahankan.

## 2. Progress yang telah dicapai

| Checkpoint | Status |
|---|---|
| CP-02 | Master satuan kerja, baseline repository |
| CP-03.04A/B | RBAC foundation dan command bootstrap Super Admin |
| CP-03.04C.1/C.2 | Authentication, session management, route protection |
| CP-03.05 dan CP-03.05B | Login final, profil user sebenarnya, POST logout |
| CP-03.06A/B | Manajemen akun, list/filter/create/edit |
| CP-03.06C | Status akun, reset kata sandi, revocation session |
| CP-03.06D | Manajemen satuan kerja |
| CP-03.06-STABILIZATION | 168/168 tests, 503 assertions, build sukses (laporan Cline) |
| CP-03.06-STABILIZATION.2 | Hardening sesi, status, navigasi, dan validasi |
| CP-03.07 | Manajemen Role dan Permission Matrix, disetujui pengguna |
| CP-03.08 | Audit akhir, SQLite production, dan frontend prebuilt |

Manual oleh pengguna: tambah/edit akun dan penetapan role/satker, aktivasi/nonaktifkan akun, reset password 8 karakter, edit/status satker, dan terakhir tambah satker berhasil. Login/logout telah diimplementasikan. Verifikasi menyeluruh lintas role masih harus dijadwalkan.

Laporan terakhir menyebut 4 users dan 32 work_units di database development sebelum uji tambah satker terakhir. Jumlah aktual perlu dibaca ulang bila relevan; jangan menyamakan jumlah dengan cara menghapus data.

## 3. Arsitektur saat ini (konfirmasi dari source)

Laravel 13 / PHP 8.5 (versi pada screenshot: Laravel 13.46.0, PHP 8.5.8), Blade, Vite, Tailwind/CSS PIT, JavaScript vanilla. Development dan production memakai SQLite. Shared hosting mengambil aset prebuilt melalui Git Pull. Lihat [checklist deployment](DEPLOYMENT_CHECKLIST.md).

Layout: `resources/views/pit/layouts/app.blade.php`, partials header/sidebar/icons; CSS `resources/css/pit/pit.css`, JS `resources/js/pit/app.js` dan `state.js`.
- Login standalone dengan styling scoped. Header profil server-rendered, user/name/role/work unit nyata dan form POST logout + CSRF.
- Jangan hidupkan kembali simulasi pergantian akun profil. Data bisnis di halaman prototype belum merupakan integrasi nyata.
- Perbaikan Vite sebelumnya menghilangkan assignment terhadap binding import unread; jangan kembalikan bug.
- Enam halaman existing diproteksi tetapi tidak perlu dirombak.

| Route GET | Nama route | Permission |
|---|---|---|
| /pit | pit.dashboard | dashboard.view |
| /pit/target-anggaran | pit.target-anggaran | budgets.view |
| /pit/timeline | pit.timeline | timeline.view |
| /pit/direktori-tautan | pit.direktori-tautan | links.view |
| /pit/pusat-dokumen | pit.pusat-dokumen | documents.view |
| /pit/direktori-pejabat | pit.direktori-pejabat | officials.view |

Middleware: `web → pit.auth:web → pit.access → pit.permission.middleware:<key>`. Alias `pit.auth` tidak menggantikan auth global Laravel. Gate `pit.enter` dan `pit.permission` melalui `app/Services/Pit/AccessControl.php`. Eligibility harus mengecek user, role, satker aktif dari DB; permission dicabut efektif pada request berikutnya; akses tanpa izin HTTP 403 dan unauthenticated JSON 401.

Auth routes: GET /pit/login (pit.login), POST /pit/login (pit.store), POST /pit/logout (pit.logout). Tidak ada registrasi publik. Login normalisasi email, password check + eligibility, 5 percobaan email/IP dan 30 per IP dalam 60 detik, reset counter email/IP saja saat sukses, regenerate session; logout invalidate session, regenerate CSRF. Login landing ke halaman pertama yang diizinkan atau no-access, jangan redirect loop.

## 4. RBAC dan aturan bisnis

Model `User`, `Role`, `Permission`, `WorkUnit`; tabel roles, permissions, permission_role, dan user role_id/work_unit_id/is_active. Satu role + satu satker per user. Atribut status/relasi bukan bagian dari fillable umum User. Role is_active/is_system harus diatur eksplisit dari input yang sudah diotorisasi, bukan mass assignment.

Seeder resmi menghasilkan 4 role, 28 permission, dan 66 grant pada instalasi baru:
- super_admin: system role, 28 permission.
- admin_pp: 22 permission modul bisnis.
- pusat dan satker: masing-masing 8 permission view/download.
- Grant default seharusnya tidak mengembalikan permission yang sengaja dicabut saat seeder diulang.
- Administrasi users.*, roles.*, work_units.* dibatasi pada slug super_admin dan is_system true, permission tersebut benar-benar dimiliki dan eligibility terpenuhi. Tidak ada bypass universal.
- Permission catalog:
  - dashboard: view
  - budgets: view, update, import, download
  - timeline: view, create, update, delete
  - links: view, create, update, delete
  - documents: view, upload, update, delete, download
  - officials: view, create, update, delete
  - users, roles, work_units: view, manage
- Jangan memberikan reserved admin permission pada custom role. Pertahankan perbedaan view dan manage.
- Command `php artisan pit:create-super-admin`: bootstrap interaktif root yang dilindungi, satker induk kode 690558. Tidak membuat root duplikat. Verifikasi detail password command dari code. Password sementara di lingkungan development harus diganti sebelum deployment; jangan masukkan nilainya dalam dokumen.

### Manajemen akun

Controller `app/Http/Controllers/Pit/Admin/UserController.php`.
Views: `resources/views/pit/admin/users/{index,form,access}.blade.php`.

| Method | Path relatif /pit/admin/users | Action/route suffix |
|---|---|---|
| GET | / | index |
| GET | /create | create |
| POST | / | store |
| GET | /{user}/edit | edit |
| PUT | /{user} | update |
| GET | /{user}/access | access |
| PATCH | /{user}/status | status |
| PUT | /{user}/password | password |

Nama route pit.admin.users.*. Index users.view; operasi pengelolaan melalui users.view dan users.manage. Validasi email case-insensitive, normalisasi sebelum validasi; role aktif non-system; satker aktif. User baru nonaktif, edit tidak mengubah password/status. Password create/reset minimum 8 karakter dan batas bcrypt 72 byte sesuai keputusan pengguna (cek implementasi). Tidak ada delete, root dan akun system tidak dapat diedit/diubah status/reset di workflow biasa, self status/reset dibatasi.

Status update terpisah; expected_active untuk mendeteksi stale request; konfirmasi form HTML; explicit assignment dan saveOrFail, refresh dengan nilai persisted sebelum success message. Reset password hash, remember_token rotation, deactivation/reset revoke session target di tabel sessions dalam transaksi sesuai database session driver. Jangan membatalkan session user lain.

### Manajemen satuan kerja

Controller `app/Http/Controllers/Pit/Admin/WorkUnitController.php`; views `resources/views/pit/admin/work-units/{index,form}.blade.php`.
Enam route pit.admin.work-units.* (index, create, store, edit, update, status), prefix /pit/admin/work-units, dengan work_units.view/manage.

Satker memiliki code unik, name, short_name, type pusat/sentra_terpadu/sentra, is_active. Kode 690558 dilindungi dari edit/status. Kode immutable setelah create; status tidak dapat diubah lewat edit. Satker baru aktif. Tidak boleh menonaktifkan satker selama masih memiliki user terhubung (termasuk nonaktif sesuai aturan terakhir); tidak ada delete. Pastikan explicit assignment sesuai fillable model.

## 5. Finalisasi dan kelanjutan

CP-03.06-STABILIZATION.2 memperbaiki pencabutan sesi, persistensi akun dan satker, serta validasi email dan password. CP-03.07 menambah matriks grant, proteksi stale request, dan koordinasi transaksi akun dengan role dan satker. Pengguna mengonfirmasi verifikasi manual CP-03.07. Detail komponen dan hasil verifikasi terkini tersedia dalam dokumen berikut.

- [Arsitektur](ARCHITECTURE.md)
- [Status pengembangan](DEVELOPMENT_STATUS.md)
- [Design system](DESIGN_SYSTEM.md)
- [Checklist deployment](DEPLOYMENT_CHECKLIST.md)

CP-04 mencakup pengembangan modul bisnis setelah persetujuan pengguna. Timeline pernah disebut sebagai fokus awal. Data bisnis saat ini masih prototipe. Integrasi MyIntress, SIKS-CC, dan data anggaran mengikuti scope checkpoint masing-masing.
