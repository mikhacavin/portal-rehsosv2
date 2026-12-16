# Target dan Anggaran · Fase 1

Dokumen ini mencatat versi simulasi Fase 1. Untuk alur unggah dan data terbit saat ini, lihat [Backend Import Center](TARGET-ANGGARAN-BACKEND.md).

Modul memperluas aplikasi PIT Laravel, Blade, dan Vite. Halaman memakai sesi web dan RBAC PIT. Master satker aktif berasal dari tabel `work_units`. Seeder yang tersedia mencakup 32 satker dan cakupan mengikuti perubahan master. Basis demo berisi TA 2025–2026. Impor simulasi juga menerima TA 2027.

## Navigasi dan filter

Satu route GET bernama `pit.target-anggaran` di `/pit/target-anggaran` melayani semua tab.

| Tab | Nilai parameter `tab` | Isi |
| --- | --- | --- |
| Ikhtisar | `overview` | KPI, komposisi, tren FA, capaian output, dan versi sumber efektif |
| Capaian PM | `pm` | Indikator internal penerima manfaat |
| Realisasi Anggaran | `budget` | Rincian FA, basis, lock, sisa, dan rekonsiliasi dasar |
| Riwayat Pagu | `history` | Timeline, buka snapshot, dan bandingkan dua tanggal |
| Budget Explorer | `detail` | Hierarki dari unit hingga item, pencarian, kolom berdasarkan jenis data, filter struktur berjenjang, detail, dan CSV |
| Capaian Output | `output` | Laporan capaian menurut RO dan satuan |
| Monitoring Satker | `monitoring` | Perbandingan dan drill-down satker |
| Pembaruan Data | `freshness` | Kelengkapan, ambang umur laporan, dan status simulasi per sumber |
| Import Center | `import` | Unggah lokal, preview, validasi, draft, pengajuan, dan publikasi simulasi |

Filter global `ta`, `jenis`, `satker`, `revisi`, `fa`, `output`, `selaras`, dan `cutoff` tersimpan di URL. Filter multipilih mengikuti jenis satker dan dapat dicari dengan nama atau kode. Snapshot DIPA, periode FA, dan periode output dipilih sendiri-sendiri. Mode selaras membatasi kedua sumber laporan sampai tanggal DIPA yang dipilih. Mode tepat periode memakai laporan akhir bulan yang sama ketika periode eksplisit dipilih. Pilihan terbaru dapat menghasilkan tanggal efektif yang berbeda per satker. Filter struktur anggaran saat ini berlaku di Budget Explorer dan ekspor rincian.

## Akses dan kepemilikan

| Peran PIT | Cakupan awal | Pemantauan pusat | Impor simulasi |
| --- | --- | --- | --- |
| Satker | Satker aktif akun | — | Draft/pengajuan satker sendiri bila memperoleh `budgets.import` |
| Pusat | Semua satker aktif, dengan multipilih | Ya | Mengikuti grant. Tanpa hak publikasi, tujuan terbatas pada satker akun bila konteks tersedia |
| Admin PP / Super Admin | Semua satker aktif, dengan multipilih | Ya | Pilih tujuan dan terbitkan bila memiliki `budgets.import` serta `budgets.update` |

Seeder PIT saat ini memberi Satker dan Pusat izin lihat/unduh. Tab Impor dan tombol unduh mengikuti Gate yang ada. Seluruh dataset tampilan sintetis. Tujuan satker pada demo dibaca dari konteks akun yang dirender Blade dan diverifikasi ulang di UI saat menyimpan. Pembatasan kepemilikan dataset persisten tetap menjadi tahap backend.

Kode resmi dan ID internal master dibawa bersama identitas unit simulasi. Sekretariat dan tiga direktorat ilustrasi adalah atribusi alokasi untuk satu pemilik DIPA berkode 690558. Pemantauan menggabungkannya pada satu baris satker. Master aktif tanpa fixture berstatus belum melapor.

## Kontrak data dan agregasi

- Snapshot alokasi menyimpan tahun, unit, tanggal efektif, label, sumber, status, dan baris detail dengan kunci stabil yang mencakup COA serta item.
- Snapshot FA terpisah menurut unit, tahun, tanggal, dan basis. Template simulasi menautkan FA ke item yang memiliki kunci COA yang cocok. Level alokasi FA asli akan ditentukan dari sampel. Pagu sumber berbeda dan baris yang gagal dipetakan terlihat dalam rekonsiliasi dasar.
- Snapshot output memakai periode terpisah, indikator RO dan satuan. Ikhtisar menjumlahkan volume yang cocok di dalam indikator dan satuan yang sama. Persentase volume dihitung dari RVRO/TVRO. Aturan PCRO resmi menunggu data sumber.
- Dashboard menjumlahkan kontributor terbit yang memiliki angka dan menampilkan cakupan. Serapan dan sisa bruto memakai subset yang memiliki pagu serta realisasi. Explorer mempertahankan status tidak tersedia untuk rincian yang belum diketahui. Nilai nol yang tersedia tetap numerik.
- Tren mengambil satu snapshot FA per bulan. Pergerakan hanya dihitung untuk bulan berturut yang memiliki cakupan unit sama. Sisa bebas blokir dan dana tersedia resmi memerlukan rekonsiliasi semantik sumber.
- Data simulasi mencakup perbedaan tanggal revisi, pagu nol, FA/output hilang, laporan tertinggal, penolakan/pengajuan contoh, dan capaian output di atas 100%.

## Impor simulasi dan tahap backend

Import Center menggunakan parser CSV, JSON, dan worksheet pertama XLSX dari template normalisasi PIT. Jenis terstruktur meliputi alokasi, FA, output, dan RPD. Kolom kode satker opsional `satker_code` diperiksa terhadap tujuan jika tersedia. Batch menggunakan kunci semantik tahun, unit, jenis, tanggal, dan basis untuk FA. Draft/pengajuan lokal tidak masuk agregasi. Preview dan arsip mentah hanya ada di tab browser. Muat ulang untuk kembali ke fixture. Untuk mencoba, gunakan sampel `allocation.csv` atau template, pilih Sekretariat dan TA 2027, lalu masukkan tanggal 1 Januari 2027.

Tahap backend dapat memakai tabel `budget_revisions`, `budget_allocations`, `financial_snapshots`, `financial_realizations`, `output_reports`, `output_realizations`, `import_batches`, `import_errors`, dan `import_events`. Hubungkan snapshot ke `work_units`, `users`, dan batch. Gunakan grain sumber yang eksplisit, rupiah tipe numerik eksak, penyimpanan berkas privat, checksum berkas, dan versi terbit immutable. Terapkan validasi, akses per satker, review, publikasi, dan pencatatan audit pada server. Struktur ini meneruskan pola database bersama yang ada.

Tahap lanjutan meliputi monitoring blokir, analisis fisik-keuangan, detail versi lanjutan, ekspor administrasi, dan alur review lintas sesi. Parser native, ketersediaan dana, mapping transaksi, PCRO, jenis blokir, dan validasi rekonsiliasi resmi memerlukan sampel MyIntress/SAKTI tersanitasi. Tahap kesiapan produksi mencakup uji isolasi backend, impor besar, audit, dan verifikasi shared hosting.

## Verifikasi

- `node --test tests/Frontend/budget-model.test.js` menguji pemilihan snapshot, ketepatan periode, cakupan master, agregasi, impor normalisasi, dan pergerakan bulanan.
- `php artisan test --compact` mencakup Gate PIT dan regresi aplikasi dengan SQLite pengujian.
- `npm run build` menghasilkan aset production yang dibaca Blade pada hosting.
- `php artisan route:list --path=pit/target-anggaran --no-interaction` memeriksa route.
- Hasil lokal pada build fase ini adalah 11/11 uji frontend, 252/252 uji PHPUnit, build Vite berhasil, dan pemeriksaan diff bersih.
- Chrome headless pada 1440 dan 390 piksel menjalankan login Admin PP dan Satker, pilihan periode independen dan histori selaras, multipilih satker, pagination, ekspansi explorer dan modal item, perbandingan revisi, serta CSV lokal hingga pengajuan draft. Uji browser memakai SQLite sementara.
