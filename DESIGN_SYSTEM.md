# Design system PIT

Gunakan token dan markup yang sudah ada. Token utama berada di `resources/css/pit/pit.css`. CSS per halaman berada di `resources/css/pit/`. View admin memakai scope masing-masing. Matriks role memakai `#pit-roles`.

| Peran | Token dan nilai |
|---|---|
| Latar ivory dan kartu | `--canvas` #F7F8F4, `--surface` #FFFFFF, `--surface-soft` #F1F5EF |
| Aksi utama | `--primary` #416F58, `--primary-dark` #315741, `--primary-soft` #E4EEE5 |
| Sage dan aksen biru | `--sage` #92AA94, `--blue` #527D96, `--blue-soft` #E7F0F5 |
| Teks dan pembatas | `--ink` #24382F, `--muted` #68756E, `--border` #E0E6DE |
| Risiko dan validasi | `--danger` #A14B54, `--danger-soft` #F8ECEE |

- **Tipografi.** PIT memakai Segoe UI, Inter bila terpasang, lalu font sistem. Ukuran dasar 14 px dengan line height 1,5. Instrument Sans dibundel untuk entry CSS Laravel umum.
- **Tombol dan badge.** Gunakan tombol utama untuk menyimpan, outline untuk aksi sekunder, dan gaya danger untuk deaktivasi. Badge status memakai teks dan warna.
- **Form dan tabel.** Pertahankan label yang terhubung, focus ring, pesan validasi, dan konfirmasi status. Gunakan filter dan pagination yang mempertahankan query. Bungkus tabel lebar dalam kontainer scroll horizontal.
- **Ikon.** Gunakan simbol SVG outline dari partial PIT atau partial role. Beri label untuk aksi yang hanya menampilkan ikon.
- **Layout.** Pakai sidebar dan header dari `pit.layouts.app`. Token spacing tersedia dari 4 hingga 40 px. Radius umum 8, 12, dan 18 px. Pertahankan navigasi responsif dan sidebar kolaps.
- **Navigasi.** Sidebar mengikuti Gate. Middleware memutuskan akses URL dan mutasi. Profil menampilkan akun Laravel yang terautentikasi.

Lisensi font yang ikut didistribusikan tersedia pada [Instrument Sans OFL](public/pit-assets/licenses/InstrumentSans-OFL.txt).
