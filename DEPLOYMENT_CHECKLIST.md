# Deployment PIT pada shared hosting

## Persyaratan hosting

- PHP **8.4.1 atau lebih baru dalam seri 8.x yang didukung lockfile**. Versi Symfony yang terkunci menetapkan batas ini. Samakan versi PHP CLI dan web, lalu jalankan `composer check-platform-reqs --no-dev`.
- Aktifkan PDO dan `pdo_sqlite`, serta ekstensi Laravel dan dependency production, termasuk Ctype, cURL, DOM/XML, Fileinfo, Filter, Hash, Iconv, Mbstring, OpenSSL, PCRE, Session, dan Tokenizer.
- Arahkan document root ke `public/`. Jika panel mewajibkan `public_html`, simpan checkout di luar web root dan petakan `public_html` ke direktori `public/` menggunakan konfigurasi hosting atau symlink yang didukung. Minta provider membantu jika panel tidak menyediakan pemetaan yang aman.
- Pastikan PHP bisa menulis `storage/`, `bootstrap/cache/`, file SQLite, dan direktori induknya. Gunakan izin minimum dan disk lokal hosting. SQLite harus berada di luar web root.
- Layani aplikasi dengan HTTPS, `APP_DEBUG=false`, dan directory listing mati. Periksa bahwa URL yang menyerupai `.env`, database, log, dan direktori konfigurasi tidak menyajikan file tersebut. [Dokumentasi deployment Laravel](https://laravel.com/docs/13.x/deployment)

## Instalasi pertama

```sh
git clone --branch pit/cp-03-auth-rbac --single-branch https://github.com/mikhacavin/portal-rehsosv2.git
cd portal-rehsosv2
composer install --no-dev --optimize-autoloader
composer check-platform-reqs --no-dev
```

Jika Composer tidak tersedia di hosting, lakukan instalasi dependency production di lingkungan privat dengan platform PHP yang setara, lalu transfer `vendor/` terpisah.

1. Salin `.env.production.example` ke `.env` pada instalasi baru. Isi `APP_URL` dengan origin HTTPS hosting. Jika `DB_DATABASE` tidak disetel, PIT memakai `database/database.sqlite`. Untuk lokasi lain, gunakan path absolut privat di hosting. Pakai `SESSION_DRIVER=database` dengan koneksi default.
2. Jalankan `php artisan key:generate --force` satu kali untuk instalasi baru. Simpan `APP_KEY` yang sudah ada ketika memakai database instalasi sebelumnya.
3. Buat file SQLite kosong pada path yang dipilih dan periksa akses tulis PHP. Setelah memeriksa target database, jalankan perintah berikut.

   ```sh
   php artisan migrate --force
   php artisan db:seed --force
   php artisan pit:create-super-admin
   php artisan config:cache
   ```

4. Pastikan checkout memuat `public/build/manifest.json` dan `public/build/assets/`. Pastikan `public/hot` absen agar Blade memakai manifest production.
5. Buka `/pit/login`. Periksa login/logout, menu yang diizinkan, aset visual, dan ketiga halaman administrasi.

Seeder default menyiapkan master satker dan katalog RBAC tanpa akun. Buat Super Admin melalui command interaktif. Simpan konfigurasi dan database di luar repository.

## Update berikutnya

1. Cadangkan database SQLite dan `.env` secara privat. Gunakan `php artisan down` jika update memerlukan penghentian penulisan.
2. Jalankan `git pull --ff-only origin pit/cp-03-auth-rbac`. Pertahankan `.env` dan SQLite pada lokasi sebelumnya.
3. Jalankan `composer install --no-dev --optimize-autoloader` jika lockfile PHP berubah. Jalankan `php artisan migrate --force` jika ada migrasi baru. Buat ulang cache konfigurasi dengan `php artisan config:cache` setelah perubahan konfigurasi.
4. Jalankan `php artisan up` bila diperlukan, lalu ulangi smoke test. Perubahan frontend dibuild dengan `npm ci` dan `npm run build` di development sebelum commit. Hosting mengambil release prebuilt dari Git.

## Backup dan restore

- Gunakan backup panel yang mendukung SQLite atau perintah `.backup` pada klien `sqlite3` untuk mengambil snapshot database aktif. Simpan snapshot dan salinan `.env` secara privat. Verifikasi snapshot dengan `PRAGMA integrity_check` dan `PRAGMA foreign_key_check`. [Dokumentasi backup SQLite](https://www.sqlite.org/backup.html)
- Saat restore, hentikan request dan proses penulis, amankan file lama, pulihkan snapshot dan `APP_KEY` yang sesuai, periksa ownership serta integritas, lalu jalankan smoke test.
- Pantau error I/O dan lock SQLite melalui log privat. Uji beban sesuai kapasitas hosting sebelum memperluas pemakaian.

## Instalasi staging dari clone

Dari checkout baru branch `pit/cp-03-auth-rbac`, jalankan secara interaktif:

```sh
php scripts/setup-staging.php
```

Installer memakai Composer untuk memasang dependency PHP dari lockfile, membuat `.env` dari template staging dengan APP_KEY baru, dan menyalin template bersih ke `database/staging.sqlite`. Jawab prompt bootstrap Super Admin di akhir. Template Git berisi master satker dan RBAC tanpa akun atau sesi. Jalankan Laravel dengan konfigurasi `.env` normal, tanpa argumen `--env=staging` agar Laravel tidak memilih template Git.

Buka `/pit/login`. Atur `APP_URL` ke URL hosting di `.env` bila diperlukan. Pada HTTPS, atur juga `SESSION_SECURE_COOKIE=true`. Git Pull dan installer mempertahankan `.env`, APP_KEY, dan SQLite runtime. Jika SQLite runtime sudah ada sementara `.env` hilang, pulihkan `.env` asli dari backup. Untuk migrasi staging berikutnya, gunakan `php artisan migrate --force` setelah backup SQLite runtime dan pengecekan target. Aset prebuilt di checkout dapat langsung dipakai tanpa Node.js.
