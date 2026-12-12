<dialog class="detail-dialog" id="lkFormDialog">
  <div class="dialog-head"><div><h3 id="lkFormTitle">Tambah tautan</h3><p class="small muted">Workspace Pengelola · Simulasi lokal</p></div><button class="icon-btn" data-close="lkFormDialog" aria-label="Tutup"><svg class="ico"><use href="#i-x"/></svg></button></div>
  <form id="lkForm" class="lk-form">
    <div class="dialog-body">
      <div class="field"><label for="lkTitle">Nama aplikasi / tautan *</label><input class="input" id="lkTitle" required maxlength="85" placeholder="Contoh: MyIntress"></div>
      <div class="grid grid gap-4 two" style="gap:12px">
        <div class="field"><label for="lkCategory">Kategori *</label><select class="input" id="lkCategory"><option>Perencanaan</option><option>Penganggaran</option><option>Pelaporan</option><option>Layanan</option><option>Dokumen</option></select></div>
        <div class="field"><label for="lkIcon">Ikon</label><select class="input" id="lkIcon"><option value="link">Tautan</option><option value="chart">Grafik</option><option value="grid">Aplikasi</option><option value="users">Pengguna</option><option value="folder">Folder</option><option value="file">Dokumen</option><option value="table">Tabel</option><option value="layout">Layar</option><option value="inbox">Penyimpanan</option></select></div>
      </div>
      <div class="field"><label for="lkUrl">URL aplikasi (opsional)</label><input type="url" class="input" id="lkUrl" placeholder="https://alamat-aplikasi" maxlength="500"><p class="small muted">Masukkan hanya alamat resmi yang telah diperiksa. Kosongkan jika belum tersedia.</p></div>
      <div class="field"><label for="lkDesc">Deskripsi *</label><textarea class="input" id="lkDesc" rows="3" required maxlength="250" placeholder="Fungsi aplikasi atau sumber informasi"></textarea></div>
      <label class="row flex items-center flex-wrap gap-2.5" style="font-size:12px"><input type="checkbox" id="lkPinned"> Sematkan di Akses Cepat Dashboard</label>
      <p class="small muted" style="margin-top:10px">Perubahan simulasi berlaku selama sesi ini.</p>
    </div>
    <div class="dialog-foot"><button class="btn outline" type="button" data-close="lkFormDialog">Batal</button><button class="btn primary" type="submit">Simpan tautan</button></div>
  </form>
</dialog>
