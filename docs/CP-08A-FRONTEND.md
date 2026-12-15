# CP-08A-FRONTEND — Advanced Target dan Anggaran

Halaman `/pit/target-anggaran` tetap menggunakan layout, sesi, dan Gate PIT. Tab awal **Ikhtisar**. Enam tab lain mencakup PM, realisasi, riwayat, rincian, output, serta **Data & Impor** bila akun memiliki `budgets.import`. Unduh tabel, template, JSON, dan arsip memerlukan `budgets.download`. CP ini tidak menambah permission, tabel, migration, route tulis, atau penyimpanan impor.

## Data ilustrasi dan cutoff

- TA 2025/2026 berisi 10 unit ilustrasi. Label satker yang cocok dibaca dari master aktif. Empat unit organisasi pusat U01–U04 adalah atribusi ilustrasi yang terpisah di bawah satker pemegang DIPA `690558`. Tiga direktorat tersebut tidak diberi DIPA mandiri. Rekap menjumlahkan fakta detail tiap unit ilustrasi sekali.
- Cutoff untuk *Seluruh unit ilustrasi* memilih snapshot yang berlaku untuk tiap unit. Tanggal revisi dapat berbeda. FA, output, dan RPD memakai laporan terakhir sampai cutoff. Cakupan dan periode FA sebenarnya ditampilkan. Nilai tidak tersedia ditandai `—`.
- Sisa bruto adalah pagu revisi dikurangi realisasi kumulatif. Blokir dan lock tetap dua nilai terpisah. Realisasi satu basis memakai satu laporan kumulatif per unit, termasuk koreksi negatif yang sah. Bandingkan pagu referensi FA dengan pagu versi aktif dan periksa item yang belum cocok.
- Capaian output ditampilkan per unit, RO, indikator, dan satuan. Pagu dan realisasi RO mengikuti kunci RO yang cocok. Capaian PM menampilkan MyIntress dan SIKS-CC secara terpisah menggunakan data dummy. RPD kumulatif memiliki ringkasan sendiri di Ikhtisar.

## Memeriksa workflow impor

Gunakan sampel dari paket referensi `PIT_Target_Anggaran_v2_Codex/samples`. Pilih U01 dan TA 2027. Simpan alokasi pada `2027-01-01`, lalu FA (basis SP2D), output, dan RPD pada `2027-01-31`. Pilih **Validasi** sebelum **Simpan snapshot demo**. Periksa hasil dengan filter TA 2027, U01, dan Januari. Impor berulang untuk kombinasi tanggal/unit/jenis/basis yang sama ditolak. Muat ulang halaman untuk kembali ke fixture awal.

CSV, JSON, dan worksheet pertama XLSX dibaca sebagai template normalisasi. Batasnya 15 MB per file dan 20.000 baris. Gunakan kode teks untuk nol di depan. Parser memakai nilai tersimpan, bukan mengevaluasi formula, dan memeriksa ukuran dekompresi serta checksum anggota ZIP yang dibaca. Arsip ADK/PDF hanya berada di memori tab. Header PDF diperiksa untuk klasifikasi berkas, tanpa mengekstrak angka atau memvalidasi isi dokumen. Jangan gunakan data sensitif.

## Kontrak adapter berikutnya

| Bagian | Integrasi saat ini | Pemetaan setelah sampel resmi tersedia |
|---|---|---|
| Unit dan DIPA | ID UI Uxx dan mapping kode satker dari master | Pertahankan kunci satker pemegang DIPA dan atribusi organisasi sebagai relasi eksplisit |
| `stable_line_key` | Unit ilustrasi, TA, program, kegiatan, KRO, RO, komponen, subkomponen, akun, sumber dana, dan ID item | Pakai identitas DIPA/satker dan seluruh segmen COA sumber yang diperlukan, termasuk identitas baris/atribusi agar stabil lintas revisi |
| FA | ID baris pada template harus cocok pada snapshot alokasi unit/TA, lalu FA menyimpan kunci COA hasil resolusi | Pemetaan kolom workbook, basis, referensi revisi, baris detail/subtotal, koreksi, dan rekonsiliasi kumulatif |
| Output dan RPD | Indikator hanya terhubung pada RO yang dapat diidentifikasi tanpa ambiguitas. RPD adalah kumulatif | Gunakan COA RO lengkap, versi target, unit ukur, dan periode; tentukan apakah rencana sumber bulanan atau kumulatif |

Untuk CP-08B diperlukan **contoh resmi yang telah disanitasi** berupa DIPA awal dan revisi, kertas kerja atau Quick Report alokasi/ADK, ADK mentah bila parser native diperlukan, FA Detail asli beserta basis dan periode, serta sampel output/indikator dan RPD yang bisa direkonsiliasi dengan TA serta satker yang sama. Sertakan data contoh blokir, buka blokir, lock, koreksi realisasi, dan atribusi direktorat ke DIPA pusat. Adapter backend perlu memvalidasi ulang permission/scope, metadata, tipe, dan isi file, serta menyimpan file secara privat dan menerbitkan versi secara atomik.

## Build dan regresi

Jalankan `node --test tests/Frontend/budget-model.test.js`, suite PHPUnit pada SQLite in-memory, dan `npm run build` di development. Saat deployment, Blade memakai manifest dan aset Vite prebuilt termasuk chunk Target dan Anggaran. Hosting tidak menjalankan Node.js. Jangan sertakan `public/hot`, ZIP referensi, arsip impor, runtime database, atau konfigurasi aktual.

Verifikasi final memakai Chrome headless pada 1536, 1440, dan 390 px dengan Laravel dan aset production. Pengujian mencakup cutoff historis, perbandingan, drill-down dan cari/filter rincian, unggahan lokal template XLSX/CSV/JSON, validasi duplikat dan metadata, arsip ADK/PDF, unduh, serta akun view-only. PHP dan SQLite smoke berjalan dengan fixture terisolasi.
