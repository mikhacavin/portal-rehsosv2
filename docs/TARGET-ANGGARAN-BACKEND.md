# Backend Import Center Target dan Anggaran

Buka **Target dan Anggaran → Import Center** di `/pit/target-anggaran/impor`. Dashboard `/pit/target-anggaran` mengambil batch berstatus terbit pada tahun yang dipilih. **Lihat simulasi** memakai fixture terpisah.

## Unggah dan publikasi

Pilih salah satu sumber, tentukan satker tujuan bila memiliki cakupan admin, lalu unggah.

| Sumber | Isi yang dibaca | Periode dan tujuan |
| --- | --- | --- |
| ADK SAKTI | RAR luar atau paket RAR tunggal `.sNN`, berisi tabel XML alokasi | Tahun dan kode satker diverifikasi dari XML. Isi tanggal berlaku dan nama versi berdasarkan dokumen sumber. |
| eFA Detail 16 Segmen | XLSX Laporan Ketersediaan Dana Detail dengan hierarki akun | Kode satker, tahun, dan bulan dibaca dari header. Periode disimpan pada tanggal akhir bulan laporan. |
| Template PIT | Alokasi, FA, output, atau RPD dalam CSV UTF-8 atau JSON | Isi `satker_code` pada setiap baris. Untuk JSON, gunakan array objek atau objek dengan properti `rows`. FA dan output template memakai referensi alokasi terbit. |

Klik **Periksa file** untuk ADK SAKTI atau eFA. Pemeriksaan ini menampilkan satker, periode, dan jumlah baris tanpa membuat batch. **Simpan draft** menjalankan validasi lagi di server. Setelah memeriksa draft, ajukan validasi. Admin PP dan Super Admin berwenang dapat menyetujui publikasi atau meminta perbaikan. Batch, status, dan feedback terdahulu tetap tercatat.

Akun Satker dengan `budgets.import` mendapat tujuan otomatis dari `users.work_unit_id`. Server membatasi daftar, rincian, serta pengajuan pada satker akun dan menolak ID tujuan lain atau file yang memuat kode satker berbeda. Admin PP dan Super Admin dengan izin impor dan ubah anggaran dapat memilih satker aktif dari master. Peran view-only memakai dashboard data terbit sesuai Gate PIT.

## Database dan penyimpanan

- `budget_import_batches` menyimpan pemilik master satker, kode satker, pengunggah, periode, jenis, basis, status, referensi, checksum SHA-256 dan jumlah baris. FA/Output menyimpan batch alokasi referensinya.
- `budget_import_rows` menyimpan baris normalisasi dengan ID sumber unik di dalam batch. Nominal memakai bilangan bulat hingga rentang aman untuk tampilan JavaScript.
- `budget_import_events` merekam aktor, status, waktu, dan feedback. Status dikunci selama perubahan. Publikasi mempertahankan histori berdasarkan tanggal dan basis. Satu batch aktif per satker, tahun, jenis, tanggal, dan basis diberlakukan oleh indeks unik database.
- Berkas mentah memakai nama penyimpanan yang dibuat Laravel dan berada di disk privat `budget-imports/{work_unit_id}/{year}`.

Migrasi diterapkan pada SQLite lokal melalui `php artisan migrate --no-interaction`. Deployment lain memakai migrasi yang sama pada koneksi yang dikonfigurasi. Migrasi memberi izin impor kepada role bawaan Satker pada database yang sudah memiliki role dan permission tersebut. Seeder memberi izin yang sama untuk instalasi baru. Perubahan grant sesudahnya tetap dikelola lewat RBAC PIT.

## Format asli yang terverifikasi

- Sampel ADK SAKTI berisi 33 paket satker untuk TA 2027. Untuk satker 690558, parser membaca 1.276 item alokasi. Arsip gabungan memerlukan Admin PP atau Super Admin berwenang. Setiap batch mengambil satu paket berdasarkan satker tujuan. Hanya paket terpilih yang disimpan secara privat. Akun satker dapat memakai paket tunggal dengan kode miliknya.
- Sampel eFA berisi periode November 2026 untuk satker 690558. Parser mengambil 644 baris akun dan mencocokkan pagu sumber, lock, realisasi lalu, realisasi kini, realisasi kumulatif, dan sisa dengan total laporan. Subtotal dan item dilewati. Di dashboard, laporan ini tersedia melalui **Realisasi Anggaran → FA Detail**.
- File ADK dan eFA tersebut berbeda tahun. Tampilan mengikuti tahun masing-masing. Pagu dari eFA, lock, dan sisa disajikan dengan label sumber. Data eFA belum ditautkan otomatis ke item ADK.
- Hosting memerlukan `bsdtar` dengan dukungan RAR5, ekstensi PHP SimpleXML dan ZipArchive, serta batas unggah PHP yang sesuai. File asli di root proyek dikecualikan dari Git. Format lain memerlukan verifikasi sampel baru. Verifikasi MySQL serta pengujian volume produksi tetap terpisah.
