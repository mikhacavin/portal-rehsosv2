<dialog class="detail-dialog" id="dcFormDialog">
  <div class="dialog-head"><div><h3 id="dcFormTitle">Tambah dokumen</h3><p class="small muted">Workspace Pengelola · Simulasi lokal</p></div><button class="icon-btn" data-close="dcFormDialog" aria-label="Tutup"><svg class="ico"><use href="#i-x"/></svg></button></div>
  <form id="dcForm" class="dc-form">
  <div class="dialog-body">
    <div class="alert info"><svg class="ico"><use href="#i-info"/></svg><p>Dokumen draf hanya terlihat oleh Admin/PP. Dokumen terbit tersedia untuk semua akun pembaca.</p></div>
    <div class="field"><label for="dcTitle">Nama dokumen *</label><input class="input" id="dcTitle" required maxlength="140" placeholder="Nama dokumen"></div>
    <div class="grid grid gap-4 two"><div class="field"><label for="dcCategory">Kategori *</label><select class="input" id="dcCategory"><option>Pedoman</option><option>Regulasi</option><option>Format Pelaporan</option><option>Panduan Teknis</option><option>Anggaran</option><option>Laporan</option></select></div><div class="field"><label for="dcScope">Satuan kerja / cakupan *</label><select class="input" id="dcScope"></select></div></div>
    <div class="grid grid gap-4 two"><div class="field"><label for="dcDate">Tanggal pembaruan *</label><input type="date" class="input" id="dcDate" required></div><div class="field"><label for="dcPublish">Status *</label><select class="input" id="dcPublish"><option value="draft">Draf</option><option value="published">Terbit</option></select></div></div>
    <div class="field"><label for="dcFile">File dokumen <span id="dcRequired">*</span></label><input class="input" id="dcFile" type="file" accept=".pdf,.xlsx,.docx,.csv"><p class="small muted" id="dcFileHint">PDF, XLSX, DOCX, CSV · Maks. 20 MB</p></div>
    <div class="field"><label for="dcDesc">Deskripsi</label><textarea class="input" id="dcDesc" rows="3" maxlength="500" placeholder="Ringkasan isi dokumen"></textarea></div>
    <p class="small muted">File dan perubahan yang dibuat hanya tersedia selama sesi simulasi, belum tersimpan di server.</p>
  </div><div class="dialog-foot"><button class="btn outline" type="button" data-close="dcFormDialog">Batal</button><button class="btn primary" type="submit">Simpan dokumen</button></div>
  </form>
</dialog>
