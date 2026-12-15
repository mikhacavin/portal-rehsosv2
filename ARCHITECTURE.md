# Arsitektur PIT

Portal Informasi Terpadu memakai Laravel, Blade, Tailwind CSS, JavaScript vanilla, dan Vite. PHP melayani request dan membaca SQLite. Vite menghasilkan aset statis di `public/build/`. Shared hosting menjalankan PHP dan web server.

## Autentikasi dan RBAC

- Route PIT berada di `routes/pit.php`. Route terlindungi melewati `web → pit.auth:web → pit.access → pit.permission.middleware`. Form mutasi memakai CSRF dan method spoofing Laravel.
- `AuthController` menormalisasi email, membatasi percobaan per email/IP dan per IP, memeriksa password dan kelayakan, lalu meregenerasi sesi. Landing mengikuti izin yang tersedia. Logout POST menginvalidasi sesi dan merotasi token CSRF.
- `AccessControl` membaca status akun, role, satker, dan grant pada request. Pencabutan grant berlaku pada request berikutnya. Permission administrasi mensyaratkan role `super_admin` berstatus sistem, grant aktual, dan kelayakan akun. Operasi admin memerlukan `view` dan `manage`.
- Manajemen akun menangani penetapan role/satker, status dan reset password. Akun baru nonaktif. Aturan bcrypt akun biasa adalah minimum delapan karakter, maksimum 72 byte. Deaktivasi dan reset mencabut sesi target. Reset merotasi `remember_token`.
- Manajemen Role menyediakan 22 izin bisnis. Enam izin administrasi dicadangkan. Izin tindakan memerlukan izin lihat modul yang sama. Perubahan grant memakai fingerprint dan transaksi. Super Admin, role sistem, dan satker induk `690558` dilindungi.
- Kode satker dan slug role immutable. Deaktivasi role atau satker ditolak selama masih terhubung dengan akun, termasuk akun nonaktif.

## SQLite dan konsistensi

Relasi `users → roles` dan `users → work_units` menyimpan satu role dan satker per akun. Pivot `permission_role` menyimpan grant. SQLite juga menyimpan sesi dan cache. Seeder default memanggil `WorkUnitSeeder` dan `RbacSeeder` tanpa membuat akun. Bootstrap Super Admin dilakukan secara interaktif.

SQLite memakai `BEGIN IMMEDIATE` dan waktu tunggu lock 5 detik. Transaksi memperoleh reservasi tulis sebelum membaca status yang akan diubah. Penetapan akun mengikuti urutan role tujuan, satker tujuan, lalu akun. Perubahan status membandingkan nilai awal dari form dengan nilai yang dibaca ulang. Production memakai koneksi yang sama untuk sesi dan akun agar pencabutan sesi ikut transaksi perubahan akun.

| Lokasi | Tanggung jawab |
|---|---|
| `app/Http/Controllers/Pit` | Autentikasi dan administrasi |
| `app/Http/Middleware`, `app/Services/Pit` | Kelayakan dan penegakan permission |
| `app/Models`, `database/migrations`, `database/seeders` | Relasi, schema, data master, dan katalog |
| `resources/views/pit`, `resources/css/pit`, `resources/js/pit` | Layout, komponen, halaman, dan interaksi |
| `public/pit-assets`, `public/build` | Aset statis dan hasil kompilasi |
| `tests/Feature` | Regresi autentikasi, RBAC, transaksi, sesi, dan administrasi |

Enam halaman bisnis telah dilindungi berdasarkan permission dan masih menampilkan data prototipe. Integrasi data, operasi bisnis server-side, dan akses dokumen produksi mengikuti scope CP-04.
