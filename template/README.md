# Portal Informasi Terpadu (PIT) — Template Lite

Enam halaman HTML terpisah, dengan dashboard versi redesign terakhir. Isi dan akun hanya ilustrasi; bukan sistem produksi.

## Jalankan
Ekstrak ZIP. Buka index.html. Jika membuka melalui file://, kemampuan penyimpanan browser dan PDF preview dapat berbeda. Untuk uji yang konsisten, jalankan:
```sh
python -m http.server 8000
```
Buka http://localhost:8000/. Tidak memerlukan Node, npm, Laravel, Vite, atau build. Tailwind CSS Play CDN memerlukan internet. Desain komponen PIT dan fallback utilitas ringan tersedia lokal sehingga halaman tetap bisa dibuka offline. Play CDN ditujukan untuk development/prototype, bukan produksi; saat deploy Laravel, compile Tailwind melalui Vite.

## Halaman
- index.html — Dashboard terbaru (progress bar, 3 kolom Informasi/Agenda/Akses Cepat, slider dan pengelolaan banner Admin/PP)
- target-anggaran.html — Target dan Anggaran (tab, filter, ekspor simulasi)
- timeline.html — Kalender/list, tanggal WIB berjalan, pengelolaan agenda
- direktori-tautan.html — Direktori, 1/2 kolom, pengelolaan tautan
- pusat-dokumen.html — Folder satker/kategori, filter, preview, unduh, unggah/metadata contoh
- direktori-pejabat.html — Bagan organisasi (sekretaris side-right langsung Dirjen), Kepala Sentra, pencarian dan profil

## Struktur
- assets/css/pit.css: design tokens sage/blue/ivory, komponen global dan fallback utilitas
- assets/css/[nama-halaman].css: layout khusus halaman
- assets/js/layout.js: satu template shell/sidebar/header dan dialog, tidak diulang di 6 HTML
- assets/js/core.js, state.js, components.js, app.js: helper, state dummy, komponen kecil, navigasi dan boot
- assets/js/modules/[nama-halaman].js: logika per fitur
- assets/data/demo.js: data dummy (tanpa gambar/dokumen base64)
- assets/media/: gambar banner dan foto ilustrasi
- assets/documents/: 12 file PDF/XLSX dummy sungguhan

## Integrasi Blade
HTML tiap halaman hanya berisi konten. Pindah shell dalam layout.js ke layouts/app.blade.php, sidebar/header ke partials, dialog ke components. Gunakan @yield('content'), route() dan data dari Controller/Eloquent. Ganti fixture demo.js dengan data server. Pindahkan hak akses, penyimpanan file, validasi dan CRUD ke backend (simulasi Admin/PP sekarang bukan autentikasi).
Foto pejabat bersifat ilustrasi sesuai referensi, bukan daftar pejabat resmi. Data berasal dari prototipe sebelumnya. Banner unggahan memakai IndexedDB; role/agenda/tautan/dokumen/profil memakai simulasi browser. URL layanan yang belum dikonfigurasi tidak diarahkan ke alamat tebakan.
