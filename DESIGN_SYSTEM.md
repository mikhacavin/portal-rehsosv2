# Design system PIT

PIT adalah ruang kerja data untuk perencanaan, anggaran, kinerja, dokumen, dan administrasi. Utamakan data, label, dan tindakan yang dibutuhkan pengguna. Gunakan ruang, perataan, dan bobot teks untuk menyusun informasi. Gunakan warna untuk memperjelas makna semantik.

## Warna dan token

Token utama berada di `resources/css/pit/pit.css`. Nama yang sudah dipakai modul tetap tersedia. `--blue-dark` dan `--surface-blue` menjadi alias untuk `--blue` dan `--blue-soft`. Token admin yang berawalan `--pu-`, `--pf-`, `--pa-`, `--pw-`, `--wf-`, dan `--pr-` tetap berada di scope halaman dan mengacu ke token utama.

| Peran | Token | Nilai PIT V3 |
| --- | --- | --- |
| Kanvas, permukaan, permukaan halus | `--canvas`, `--surface`, `--surface-soft` | #F7F8F7, #FFFFFF, #F2F4F2 |
| Garis panel dan garis kontrol | `--border`, `--border-strong` | #E3E7E4, #C8D0CB |
| Judul, teks isi, metadata | `--heading`, `--ink`, `--muted` | #202A25, #35413B, #646F69 |
| Aksi, hover, pilihan aktif | `--primary`, `--primary-dark`, `--primary-soft` | #38634F, #2D5140, #E8EFE9 |
| Fokus | `--focus` | #38634F |
| Keuangan | `--blue`, `--blue-soft` | #365F7A, #EAF0F4 |
| Pembatasan anggaran | `--attention`, `--attention-ink`, `--attention-soft` | #826D91, #695579, #F1EDF4 |
| Berhasil | `--success`, `--success-soft` | #34724F, #E8F2EB |
| Error atau destruktif | `--danger`, `--danger-soft` | #B33C43, #FBECEC |
| Peringatan | `--warning`, `--warning-ink`, `--warning-soft` | #8A7139, #785F2D, #F7F2E5 |

Palet sebelum V3 memakai kanvas #F7F8F4, permukaan halus #F1F5EF, garis #E0E6DE, primer #416F58, tinta #24382F, biru #527D96, dan pembatasan #81677E. V3 menjaga permukaan putih dan memusatkan sage pada aksi utama, pilihan, dan indikator positif. Teks metadata memakai #646F69 agar tetap terbaca di permukaan halus.

## Tipografi dan angka

Urutan font PIT adalah Inter jika terpasang, Segoe UI, lalu font sistem. Entrypoint CSS Laravel umum tetap membundel Instrument Sans. Login memakai aturan lokal agar tetap dapat dirender sebagai halaman mandiri. [Lisensi Instrument Sans](public/pit-assets/licenses/InstrumentSans-OFL.txt)

| Elemen | Skala |
| --- | --- |
| Judul halaman | 26 px, bobot 650, line height sekitar 1,3. Beberapa halaman memakai 24–25 px pada viewport kecil. |
| Judul bagian dan kartu | 16 px dan 14–15 px. Bobot 600 sebagai acuan. |
| Teks isi dan tabel | Isi 14 px / 1,5. Tabel anggaran 13 px / 1,45. Metadata dan judul kolom 12 px. |
| Kontrol | Label 13 px, bobot 500–600. Tombol standar 13 px, bobot 600. |
| Metrik | Nilai sekitar 24–26 px pada ruang yang cukup. Angka dalam ringkasan padat dapat lebih kecil. |

Gunakan `font-variant-numeric: tabular-nums lining-nums` pada metrik, persentase, dan kolom jumlah. Gunakan `.right` untuk perataan kanan header dan sel numerik, serta `.num` untuk angka pada satu baris. Biarkan tabel lebar bergulir pada wadah tabel. Format rupiah, pembulatan, tanda minus, nilai nol, dan tanda data tidak tersedia mengikuti presenter yang sudah ada.

## Ruang dan komponen

- **Ruang.** Gunakan 4, 8, 12, 16, 20, 24, dan 32 px sebagai langkah utama. Token 40 px tersedia untuk pemakaian lama. Kartu umum memakai padding 16 px. Gunakan sela besar pada pemisah bagian.
- **Panel dan batas.** Gunakan permukaan putih, garis halus, radius 6–8 px, dan kartu datar. Gunakan radius hingga 12 px serta bayangan terbatas pada dialog atau popover yang perlu terlihat di atas konten.
- **Tombol.** Aksi utama memakai primer dan teks putih. Aksi sekunder memakai permukaan putih dan garis. Aksi ghost memakai latar transparan dengan hover yang terlihat. Aksi destruktif memakai token bahaya. Tinggi standar 36–40 px. Kontrol ringkas di tabel dapat memakai 30 px.
- **Form dan filter.** Pertahankan label terhubung, petunjuk, pesan validasi, nilai awal, dan perilaku disabled. Kontrol standar beradius 6–8 px. Gunakan focus ring 2 px atau state fokus lokal yang setara. Input login memakai teks 16 px untuk perangkat kecil.
- **Tabel.** Gunakan header netral, pemisah horizontal 1 px, hover halus, dan tinggi sekitar 36–44 px jika isi satu baris. Hierarki anggaran tetap memakai indentasi dan kontrol expand yang ada. Baris berketerangan atau tindakan ganda dapat lebih tinggi.
- **Badge.** Gunakan teks status, latar semantik yang halus, dan teks 11–12 px. Arti status tetap mengikuti modul. Badge dan ikon pendamping harus tetap dapat dipahami dari label atau teks.
- **Ikon.** Gunakan simbol outline yang ada pada partial PIT atau admin. Utamakan ukuran 16–18 px dan stroke seragam. Beri nama yang dapat dibaca pembaca layar untuk aksi dengan ikon saja.
- **Navigasi.** Pertahankan Blade shell, urutan menu, sidebar kolaps, pencarian, notifikasi, profil, logout, dan Gate. Header memakai permukaan putih tanpa blur. Route dan otorisasi tetap diputuskan oleh Laravel.

## Isolasi CSS, responsivitas, dan aksesibilitas

`resources/css/pit.css` memuat theme/utilities Tailwind V4 tanpa Preflight, lalu CSS dasar dan CSS modul. Ubah aturan komponen pada lapisan dan scope yang memiliki komponen. Target dan Anggaran serta Import Center memakai `#targetPage`. CSS admin tetap di view masing-masing dan matriks izin berada di `#pit-roles`. Login punya stylesheet inline tersendiri. Hindari aturan global baru untuk elemen form, SVG, tabel atau class generik. Pertahankan hook JS, markup, dan mekanisme Vite.

Gunakan garis fokus yang terlihat pada latar terang. Pasangan teks utama, aksi primer, keuangan, pembatasan, sukses, dan error telah diperiksa secara numerik. Untuk peringatan dan pembatasan, gunakan varian `*-ink` bagi teks di atas latar semantik. Verifikasi pada 1440, 1280, 1024, 768, dan 390 px. Uji scrolling yang disengaja di tabel lebar, urutan fokus, hover dan disabled, serta dialog dan dropdown pada lebar kecil.

Gunakan ruang dan garis sebagai pemisah utama. Hindari gradien dekoratif, blur, kartu membesar, badge pengisi, ornamen, dan label yang mengulang isi di sekitarnya. Pertahankan grafik, progress bar, SVG fungsional, serta penanda tipe dokumen yang membawa informasi.
