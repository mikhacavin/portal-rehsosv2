# Status pengembangan PIT

## CP-03 — Fondasi

| Checkpoint | Hasil |
|---|---|
| CP-02 | Master satuan kerja dan satker induk |
| CP-03.04–03.05 | Bootstrap Super Admin, autentikasi, sesi, RBAC, login/logout |
| CP-03.06 | Manajemen akun dan satker dengan route yang dilindungi |
| CP-03.06-STABILIZATION.2 | Pencabutan sesi, perubahan status konsisten, navigasi sesuai permission, dan validasi akun |
| CP-03.07 | Manajemen role dan matriks grant, teruji otomatis dan disetujui melalui verifikasi manual pengguna |
| CP-03.08 | Finalisasi SQLite production, seeder tanpa akun dummy, frontend prebuilt, panduan shared hosting, dan audit release |

## Baseline CP-03.08

- PHPUnit menemukan dan menjalankan **248 test**, semuanya lulus, dengan **1.090 assertions**, 0 gagal, 0 error, dan 0 dilewati. Pengujian memakai SQLite in-memory. Satu regresi isolasi lock menggunakan file kosong sementara dengan dua koneksi.
- Pemeriksaan sintaks **57/57 file PHP** dan pemeriksaan **31 route PIT** lulus. Production build Vite 8.4.4 dari lockfile berhasil.
- Smoke HTTP memakai PHP 8.5.8, dependency Composer production, dan SQLite sementara dari migrasi dan seeder. Login, dashboard, tiga area admin, matriks, logout, dan 11 aset dari manifest terverifikasi tanpa Node.js atau Vite server.
- Chrome headless memeriksa halaman login dan admin, sidebar, profil, dependensi checkbox matriks, dan logout. Tidak ada error console, JavaScript, atau request jaringan selama alur tersebut.
- Pemeriksaan integritas dan foreign key SQLite development lulus. Snapshot file dan tabel aplikasi sebelum dan sesudah verifikasi identik. Composer audit production tidak menemukan advisori pada lockfile.

Audit akhir menghapus akun contoh dari seeder default, menyamarkan kegagalan penyimpanan bootstrap, menyelaraskan validasi input bcrypt, dan memastikan transaksi SQLite mencadangkan lock tulis sebelum membaca status. PHP web hosting, HTTPS, ownership direktori, dan pemetaan document root tetap perlu diperiksa pada hosting tujuan.

## Berikutnya

CP-04 adalah tahap modul bisnis setelah persetujuan pengguna. Data bisnis yang ditampilkan saat ini masih prototipe. Integrasi MyIntress, SIKS-CC, dan data anggaran berada di checkpoint modul masing-masing.

Lihat [arsitektur](ARCHITECTURE.md), [design system](DESIGN_SYSTEM.md), dan [checklist deployment](DEPLOYMENT_CHECKLIST.md).

## CP-08A-FRONTEND — Target dan Anggaran

Implementasi frontend Explorer siap untuk tinjauan pengguna. Modul ini memakai fixture lokal dan impor sementara di memori tab. [Scope, verifikasi, dan kontrak adapter CP-08A](docs/CP-08A-FRONTEND.md).
