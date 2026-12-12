<dialog class="detail-dialog" id="tlFormDialog">
  <div class="dialog-head"><div><h3 id="tlFormTitle">Tambah agenda</h3><p class="small muted">Workspace Pengelola · Simulasi lokal</p></div><button class="icon-btn" data-close="tlFormDialog" aria-label="Tutup"><svg class="ico"><use href="#i-x"/></svg></button></div>
  <form id="tlForm" class="tl-form">
    <div class="dialog-body">
      <div class="alert info"><svg class="ico"><use href="#i-info"/></svg><p>Agenda yang disimpan akan muncul di Timeline dan Dashboard selama sesi simulasi ini.</p></div>
      <div class="field"><label for="tlTitle">Nama agenda *</label><input class="input" id="tlTitle" required maxlength="120" placeholder="Contoh: Rapat koordinasi capaian"></div>
      <div class="grid grid gap-4 two"><div class="field"><label for="tlFormDate">Tanggal *</label><input class="input" type="date" id="tlFormDate" required></div><div class="field"><label for="tlFormTime">Waktu (WIB)</label><input class="input" type="time" id="tlFormTime"></div></div>
      <div class="grid grid gap-4 two"><div class="field"><label for="tlFormCat">Kategori *</label><select class="input" id="tlFormCat"><option>Agenda</option><option>Pelaporan</option><option>Anggaran</option><option>Deadline</option></select></div><div class="field"><label for="tlWhere">Lokasi / cakupan *</label><input class="input" id="tlWhere" required maxlength="100" placeholder="Daring / seluruh satker"></div></div>
      <div class="field"><label for="tlDescription">Deskripsi</label><textarea class="input" id="tlDescription" rows="3" maxlength="600" placeholder="Keterangan agenda atau tindak lanjut"></textarea></div>
      <label class="row flex items-center flex-wrap gap-2.5" style="font-size:12px"><input type="checkbox" id="tlIsDeadline"> Jadikan tenggat pelaporan (H-berapa dihitung otomatis)</label>
    </div>
    <div class="dialog-foot"><button class="btn outline" type="button" data-close="tlFormDialog">Batal</button><button class="btn primary" type="submit">Simpan agenda</button></div>
  </form>
</dialog>
