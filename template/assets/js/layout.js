// Shared layout — move shell and dialogs into Blade layouts/partials when integrating Laravel.
function mountPitLayout(){
 const page=document.body.dataset.page;
 const content=document.getElementById('pitContent').innerHTML;
 const layoutStart = `<svg xmlns="http://www.w3.org/2000/svg" style="position:absolute;width:0;height:0;overflow:hidden" aria-hidden="true">
<symbol id="i-logo" viewBox="0 0 24 24"><path d="M4 11 12 4l8 7v9H4z"/><path d="M9 20v-7h6v7M8 8l4-4 4 4"/></symbol>
<symbol id="i-grid" viewBox="0 0 24 24"><rect x="3" y="3" width="7" height="7" rx="1.5"/><rect x="14" y="3" width="7" height="7" rx="1.5"/><rect x="3" y="14" width="7" height="7" rx="1.5"/><rect x="14" y="14" width="7" height="7" rx="1.5"/></symbol>
<symbol id="i-palette" viewBox="0 0 24 24"><path d="M12 3a9 9 0 1 0 0 18h1a2 2 0 0 0 1-4 2 2 0 0 1 1-4h3a3 3 0 0 0 3-3c0-4-4-7-9-7Z"/><path d="M7 10h.01M10 6.5h.01M15 7h.01M6 15h.01"/></symbol>
<symbol id="i-type" viewBox="0 0 24 24"><path d="M4 5h16M12 5v15M8 20h8M4 5v4M20 5v4"/></symbol>
<symbol id="i-layout" viewBox="0 0 24 24"><rect x="3" y="4" width="18" height="16" rx="2"/><path d="M8 4v16M8 9h13"/></symbol>
<symbol id="i-click" viewBox="0 0 24 24"><path d="m5 3 14 10-7 1-3 7-4-18Z"/><path d="m14 14 5 6"/></symbol>
<symbol id="i-form" viewBox="0 0 24 24"><rect x="4" y="3" width="16" height="18" rx="2"/><path d="M8 8h8M8 12h8M8 16h4"/></symbol>
<symbol id="i-table" viewBox="0 0 24 24"><rect x="3" y="4" width="18" height="16" rx="2"/><path d="M3 10h18M3 15h18M10 4v16"/></symbol>
<symbol id="i-chart" viewBox="0 0 24 24"><path d="M11 3a9 9 0 1 0 10 10H11z"/><path d="M14 3v7h7a9 9 0 0 0-7-7Z"/></symbol>
<symbol id="i-calendar" viewBox="0 0 24 24"><rect x="3" y="5" width="18" height="16" rx="2"/><path d="M7 3v4M17 3v4M3 10h18"/></symbol>
<symbol id="i-file" viewBox="0 0 24 24"><path d="M6 3h8l4 4v14H6zM14 3v5h4M9 13h6M9 17h6"/></symbol>
<symbol id="i-users" viewBox="0 0 24 24"><circle cx="9" cy="8" r="3"/><path d="M3 20v-2a6 6 0 0 1 12 0v2M16 5a3 3 0 0 1 0 6M21 20v-2a6 6 0 0 0-4-5"/></symbol>
<symbol id="i-bell" viewBox="0 0 24 24"><path d="M6 9a6 6 0 0 1 12 0v5l2 3H4l2-3zM10 21h4"/></symbol>
<symbol id="i-search" viewBox="0 0 24 24"><circle cx="10.5" cy="10.5" r="6.5"/><path d="m16 16 4 4"/></symbol>
<symbol id="i-chevron" viewBox="0 0 24 24"><path d="m9 6 6 6-6 6"/></symbol>
<symbol id="i-down" viewBox="0 0 24 24"><path d="m6 9 6 6 6-6"/></symbol>
<symbol id="i-left" viewBox="0 0 24 24"><path d="m15 6-6 6 6 6"/></symbol>
<symbol id="i-plus" viewBox="0 0 24 24"><path d="M12 5v14M5 12h14"/></symbol>
<symbol id="i-check" viewBox="0 0 24 24"><path d="m5 12 4 4L19 6"/></symbol>
<symbol id="i-info" viewBox="0 0 24 24"><circle cx="12" cy="12" r="9"/><path d="M12 11v5M12 7h.01"/></symbol>
<symbol id="i-clock" viewBox="0 0 24 24"><circle cx="12" cy="12" r="9"/><path d="M12 7v5l3 2"/></symbol>
<symbol id="i-alert" viewBox="0 0 24 24"><path d="M12 3 2.8 20h18.4zM12 9v4M12 17h.01"/></symbol>
<symbol id="i-download" viewBox="0 0 24 24"><path d="M12 3v12m-4-4 4 4 4-4M4 16v5h16v-5"/></symbol>
<symbol id="i-upload" viewBox="0 0 24 24"><path d="M12 16V4m-4 4 4-4 4 4M4 16v5h16v-5"/></symbol>
<symbol id="i-eye" viewBox="0 0 24 24"><path d="M2 12s4-7 10-7 10 7 10 7-4 7-10 7S2 12 2 12Z"/><circle cx="12" cy="12" r="2.8"/></symbol>
<symbol id="i-external" viewBox="0 0 24 24"><path d="M13 4h7v7m0-7-9 9M10 5H4v15h15v-6"/></symbol>
<symbol id="i-more" viewBox="0 0 24 24"><circle cx="5" cy="12" r="1"/><circle cx="12" cy="12" r="1"/><circle cx="19" cy="12" r="1"/></symbol>
<symbol id="i-x" viewBox="0 0 24 24"><path d="m6 6 12 12M6 18 18 6"/></symbol>
<symbol id="i-menu" viewBox="0 0 24 24"><path d="M4 6h16M4 12h16M4 18h16"/></symbol>
<symbol id="i-folder" viewBox="0 0 24 24"><path d="M3 6h7l2 2h9v12H3z"/></symbol>
<symbol id="i-link" viewBox="0 0 24 24"><path d="m10 14 4-4M8 16l-2 2a4 4 0 0 1-6-6l5-5a4 4 0 0 1 6 0m2 1 2-2a4 4 0 0 1 6 6l-5 5a4 4 0 0 1-6 0" transform="translate(1 0)"/></symbol>
<symbol id="i-pin" viewBox="0 0 24 24"><path d="m14 3 7 7-4 2-4 4-2 5-2-6-6-2 5-2 4-4z"/></symbol>
<symbol id="i-shield" viewBox="0 0 24 24"><path d="m12 3 8 3v6c0 5-8 9-8 9s-8-4-8-9V6z"/><path d="m8 12 3 3 5-6"/></symbol>
<symbol id="i-edit" viewBox="0 0 24 24"><path d="m14 5 5 5L8 21H3v-5zM14 5l3-3 5 5-3 3"/></symbol>
<symbol id="i-inbox" viewBox="0 0 24 24"><path d="M3 12 6 4h12l3 8v8H3zM3 12h6l1 3h4l1-3h6"/></symbol>
<symbol id="i-copy" viewBox="0 0 24 24"><rect x="8" y="8" width="12" height="12" rx="2"/><path d="M16 8V4H4v12h4"/></symbol>
<symbol id="i-settings" viewBox="0 0 24 24"><circle cx="12" cy="12" r="3"/><path d="m10 3 4 0 1 3 3 1 3 3v4l-3 1-1 3-3 3h-4l-1-3-3-1-3-3v-4l3-1 1-3z"/></symbol>
</svg>
<div class="shell" id="shell"><div class="mobile-shade" id="mobileShade"></div>
<aside class="side" id="sidebar" aria-label="Navigasi utama">
<div class="brand"><div class="brandmark"><svg class="ico" aria-hidden="true"><use href="#i-logo"/></svg></div><div class="brand-text"><b>Portal Informasi<br>Terpadu</b><small>Ditjen Rehabilitasi Sosial</small></div></div>
<div class="sidegroup"><div class="side-title">Menu utama</div><a href="index.html" class="nav-link active" data-open="dashboard" title="Dashboard" aria-current="page"><svg class="ico" aria-hidden="true"><use href="#i-grid"/></svg><span class="nav-label">Dashboard</span></a><a href="target-anggaran.html" class="nav-link" data-open="performance" title="Target dan Anggaran"><svg class="ico" aria-hidden="true"><use href="#i-chart"/></svg><span class="nav-label">Target dan Anggaran</span></a><a href="timeline.html" class="nav-link" data-open="timeline" title="Timeline"><svg class="ico" aria-hidden="true"><use href="#i-calendar"/></svg><span class="nav-label">Timeline</span></a><a href="direktori-tautan.html" class="nav-link" data-open="links" title="Direktori Tautan"><svg class="ico" aria-hidden="true"><use href="#i-link"/></svg><span class="nav-label">Direktori Tautan</span></a><a href="pusat-dokumen.html" class="nav-link" data-open="docs" title="Pusat Dokumen"><svg class="ico" aria-hidden="true"><use href="#i-folder"/></svg><span class="nav-label">Pusat Dokumen</span></a><a href="direktori-pejabat.html" class="nav-link" data-open="people" title="Direktori Pejabat"><svg class="ico" aria-hidden="true"><use href="#i-users"/></svg><span class="nav-label">Direktori Pejabat</span></a></div>
<div class="sidegroup workspace hide" id="workspaceNav"><div class="side-title">Pengelolaan</div><button class="nav-link" data-open="workspace" title="Workspace Pengelola"><svg class="ico" aria-hidden="true"><use href="#i-settings"/></svg><span class="nav-label">Workspace Pengelola</span></button></div>
<div class="side-footer"><div class="row tw-flex tw-items-center tw-flex-wrap tw-gap-2.5"><span class="dot"></span><strong class="small footer-label">Portal Informasi Terpadu</strong></div><div class="side-demo" style="margin-top:7px">Prototype · Data ilustrasi</div></div></aside>
<main class="main"><header class="topbar"><div class="row tw-flex tw-items-center tw-flex-wrap tw-gap-2.5"><button class="icon-btn mob-toggle" id="sidebarToggle" aria-label="Ciutkan navigasi" aria-controls="sidebar" aria-expanded="true"><svg class="ico" aria-hidden="true"><use href="#i-menu"/></svg></button><div class="crumb"><svg class="ico sm" aria-hidden="true"><use href="#i-logo"/></svg> <strong>Beranda</strong></div></div>
<div class="top-actions"><button class="global-search" id="openSearch" aria-label="Cari informasi"><svg class="ico sm" aria-hidden="true"><use href="#i-search"/></svg><span class="search-text">Cari informasi, dokumen…</span><span class="kbd">Ctrl K</span></button><button class="icon-btn" id="bellButton" aria-label="Notifikasi" title="Notifikasi"><svg class="ico" aria-hidden="true"><use href="#i-bell"/></svg><span class="bell-count" id="bellCount">2</span></button><div class="popover"><button class="profile profile-button" id="profileButton" aria-expanded="false"><span class="avatar" id="avatar">SH</span><div class="profile-name"><b class="small" id="profileName">Sentra Handayani</b><div class="tiny muted" id="profileRole">Akun Satker</div></div><svg class="ico sm" aria-hidden="true"><use href="#i-down"/></svg></button><div class="menu profile-menu hide" id="profileMenu"></div></div></div></header>
<div class="content">`;
 const layoutEnd = `</div></main></div><dialog class="detail-dialog" id="ocFormDialog">
  <div class="dialog-head"><div><h3>Edit profil pejabat</h3><p class="small muted">Workspace Pengelola · Simulasi lokal</p></div><button class="icon-btn" data-close="ocFormDialog" aria-label="Tutup"><svg class="ico"><use href="#i-x"/></svg></button></div>
  <form id="ocForm" class="oc-form"><div class="dialog-body">
    <div class="row tw-flex tw-items-center tw-flex-wrap tw-gap-2.5" style="gap:12px;margin-bottom:16px"><div class="oc-form-photo" id="ocFormPhoto"></div><div class="field grow tw-flex-1 tw-min-w-0" style="margin:0"><label for="ocUpload">Ganti foto (opsional)</label><input class="input" type="file" id="ocUpload" accept="image/jpeg,image/png,image/webp"><p class="small muted" style="margin-top:5px">JPG, PNG, WEBP · Maks. 2 MB</p></div></div>
    <div class="field"><label for="ocName">Nama pejabat *</label><input class="input" id="ocName" maxlength="65" required></div>
    <div class="field"><label for="ocOfficialRole">Jabatan *</label><input class="input" id="ocOfficialRole" maxlength="130" required></div>
    <div class="field"><label for="ocUnit">Satuan kerja *</label><input class="input" id="ocUnit" required maxlength="130"></div>
    <div class="grid tw-grid tw-gap-4 two"><div class="field"><label for="ocStart">Mulai menjabat</label><input class="input" id="ocStart" type="date"></div><div class="field"><label for="ocUpdated">Diperbarui *</label><input class="input" id="ocUpdated" type="date" required></div></div>
    <div id="ocSentraFields" hidden><div class="field"><label for="ocLocation">Lokasi</label><input class="input" id="ocLocation" maxlength="100"></div><div class="grid tw-grid tw-gap-4 two"><div class="field"><label for="ocRegionEdit">Wilayah</label><input class="input" id="ocRegionEdit" maxlength="50"></div><div class="field"><label for="ocTypeEdit">Jenis UPT</label><select class="input" id="ocTypeEdit"><option>Sentra</option><option>Sentra Terpadu</option></select></div></div></div>
    <div id="ocPlacementFields" hidden><hr class="rule"><div class="grid tw-grid tw-gap-4 two"><div class="field"><label for="ocPlacement">Posisi visual di bagan</label><select class="input" id="ocPlacement"><option value="below">Baris bawah</option><option value="side-right">Cabang samping kanan</option><option value="side-left">Cabang samping kiri</option></select></div><div class="field"><label for="ocSortOrder">Urutan tampil</label><input class="input" type="number" id="ocSortOrder" min="0" max="9999" step="1"></div></div><p class="small muted" style="margin-bottom:12px">Posisi visual tidak mengubah atasan langsung (parent_id).</p></div>
    <p class="small muted">Perubahan profil berlaku selama sesi simulasi. Bagan organisasi tidak mengubah hubungan antarjabatan.</p>
  </div><div class="dialog-foot"><button class="btn outline" type="button" data-close="ocFormDialog">Batal</button><button type="submit" class="btn primary" id="ocSaveBtn">Simpan profil</button></div></form>
</dialog>
<dialog class="detail-dialog" id="dcFormDialog">
  <div class="dialog-head"><div><h3 id="dcFormTitle">Tambah dokumen</h3><p class="small muted">Workspace Pengelola · Simulasi lokal</p></div><button class="icon-btn" data-close="dcFormDialog" aria-label="Tutup"><svg class="ico"><use href="#i-x"/></svg></button></div>
  <form id="dcForm" class="dc-form">
  <div class="dialog-body">
    <div class="alert info"><svg class="ico"><use href="#i-info"/></svg><p>Dokumen draf hanya terlihat oleh Admin/PP. Dokumen terbit tersedia untuk semua akun pembaca.</p></div>
    <div class="field"><label for="dcTitle">Nama dokumen *</label><input class="input" id="dcTitle" required maxlength="140" placeholder="Nama dokumen"></div>
    <div class="grid tw-grid tw-gap-4 two"><div class="field"><label for="dcCategory">Kategori *</label><select class="input" id="dcCategory"><option>Pedoman</option><option>Regulasi</option><option>Format Pelaporan</option><option>Panduan Teknis</option><option>Anggaran</option><option>Laporan</option></select></div><div class="field"><label for="dcScope">Satuan kerja / cakupan *</label><select class="input" id="dcScope"></select></div></div>
    <div class="grid tw-grid tw-gap-4 two"><div class="field"><label for="dcDate">Tanggal pembaruan *</label><input type="date" class="input" id="dcDate" required></div><div class="field"><label for="dcPublish">Status *</label><select class="input" id="dcPublish"><option value="draft">Draf</option><option value="published">Terbit</option></select></div></div>
    <div class="field"><label for="dcFile">File dokumen <span id="dcRequired">*</span></label><input class="input" id="dcFile" type="file" accept=".pdf,.xlsx,.docx,.csv"><p class="small muted" id="dcFileHint">PDF, XLSX, DOCX, CSV · Maks. 20 MB</p></div>
    <div class="field"><label for="dcDesc">Deskripsi</label><textarea class="input" id="dcDesc" rows="3" maxlength="500" placeholder="Ringkasan isi dokumen"></textarea></div>
    <p class="small muted">File dan perubahan yang dibuat hanya tersedia selama sesi simulasi, belum tersimpan di server.</p>
  </div><div class="dialog-foot"><button class="btn outline" type="button" data-close="dcFormDialog">Batal</button><button class="btn primary" type="submit">Simpan dokumen</button></div>
  </form>
</dialog>
<dialog class="detail-dialog" id="lkFormDialog">
  <div class="dialog-head"><div><h3 id="lkFormTitle">Tambah tautan</h3><p class="small muted">Workspace Pengelola · Simulasi lokal</p></div><button class="icon-btn" data-close="lkFormDialog" aria-label="Tutup"><svg class="ico"><use href="#i-x"/></svg></button></div>
  <form id="lkForm" class="lk-form">
    <div class="dialog-body">
      <div class="field"><label for="lkTitle">Nama aplikasi / tautan *</label><input class="input" id="lkTitle" required maxlength="85" placeholder="Contoh: MyIntress"></div>
      <div class="grid tw-grid tw-gap-4 two" style="gap:12px">
        <div class="field"><label for="lkCategory">Kategori *</label><select class="input" id="lkCategory"><option>Perencanaan</option><option>Penganggaran</option><option>Pelaporan</option><option>Layanan</option><option>Dokumen</option></select></div>
        <div class="field"><label for="lkIcon">Ikon</label><select class="input" id="lkIcon"><option value="link">Tautan</option><option value="chart">Grafik</option><option value="grid">Aplikasi</option><option value="users">Pengguna</option><option value="folder">Folder</option><option value="file">Dokumen</option><option value="table">Tabel</option><option value="layout">Layar</option><option value="inbox">Penyimpanan</option></select></div>
      </div>
      <div class="field"><label for="lkUrl">URL aplikasi (opsional)</label><input type="url" class="input" id="lkUrl" placeholder="https://alamat-aplikasi" maxlength="500"><p class="small muted">Masukkan hanya alamat resmi yang telah diperiksa. Kosongkan jika belum tersedia.</p></div>
      <div class="field"><label for="lkDesc">Deskripsi *</label><textarea class="input" id="lkDesc" rows="3" required maxlength="250" placeholder="Fungsi aplikasi atau sumber informasi"></textarea></div>
      <label class="row tw-flex tw-items-center tw-flex-wrap tw-gap-2.5" style="font-size:12px"><input type="checkbox" id="lkPinned"> Sematkan di Akses Cepat Dashboard</label>
      <p class="small muted" style="margin-top:10px">Perubahan simulasi berlaku selama sesi ini.</p>
    </div>
    <div class="dialog-foot"><button class="btn outline" type="button" data-close="lkFormDialog">Batal</button><button class="btn primary" type="submit">Simpan tautan</button></div>
  </form>
</dialog>
<dialog class="detail-dialog" id="tlFormDialog">
  <div class="dialog-head"><div><h3 id="tlFormTitle">Tambah agenda</h3><p class="small muted">Workspace Pengelola · Simulasi lokal</p></div><button class="icon-btn" data-close="tlFormDialog" aria-label="Tutup"><svg class="ico"><use href="#i-x"/></svg></button></div>
  <form id="tlForm" class="tl-form">
    <div class="dialog-body">
      <div class="alert info"><svg class="ico"><use href="#i-info"/></svg><p>Agenda yang disimpan akan muncul di Timeline dan Dashboard selama sesi simulasi ini.</p></div>
      <div class="field"><label for="tlTitle">Nama agenda *</label><input class="input" id="tlTitle" required maxlength="120" placeholder="Contoh: Rapat koordinasi capaian"></div>
      <div class="grid tw-grid tw-gap-4 two"><div class="field"><label for="tlFormDate">Tanggal *</label><input class="input" type="date" id="tlFormDate" required></div><div class="field"><label for="tlFormTime">Waktu (WIB)</label><input class="input" type="time" id="tlFormTime"></div></div>
      <div class="grid tw-grid tw-gap-4 two"><div class="field"><label for="tlFormCat">Kategori *</label><select class="input" id="tlFormCat"><option>Agenda</option><option>Pelaporan</option><option>Anggaran</option><option>Deadline</option></select></div><div class="field"><label for="tlWhere">Lokasi / cakupan *</label><input class="input" id="tlWhere" required maxlength="100" placeholder="Daring / seluruh satker"></div></div>
      <div class="field"><label for="tlDescription">Deskripsi</label><textarea class="input" id="tlDescription" rows="3" maxlength="600" placeholder="Keterangan agenda atau tindak lanjut"></textarea></div>
      <label class="row tw-flex tw-items-center tw-flex-wrap tw-gap-2.5" style="font-size:12px"><input type="checkbox" id="tlIsDeadline"> Jadikan tenggat pelaporan (H-berapa dihitung otomatis)</label>
    </div>
    <div class="dialog-foot"><button class="btn outline" type="button" data-close="tlFormDialog">Batal</button><button class="btn primary" type="submit">Simpan agenda</button></div>
  </form>
</dialog>

<dialog class="detail-dialog" id="detailDialog"><div class="dialog-head"><div><h3 id="detailTitle"></h3><p class="small muted" id="detailSubtitle">Pratinjau · Data ilustrasi</p></div><button class="icon-btn" data-close="detailDialog" aria-label="Tutup"><svg class="ico" aria-hidden="true"><use href="#i-x"/></svg></button></div><div class="dialog-body detail-body" id="detailBody"></div><div class="dialog-foot"><button class="btn outline" id="backDetail" hidden>Kembali</button><button class="btn primary" data-close="detailDialog">Tutup</button></div></dialog>
<dialog id="searchDialog"><div class="dialog-head"><h3>Cari informasi</h3><button class="icon-btn" data-close="searchDialog" aria-label="Tutup"><svg class="ico" aria-hidden="true"><use href="#i-x"/></svg></button></div><div class="dialog-body"><div class="input-icon"><svg class="ico" aria-hidden="true"><use href="#i-search"/></svg><input id="searchInput" class="input" placeholder="Cari agenda, dokumen, menu…" aria-label="Cari informasi"></div><div class="search-results" id="searchResults" aria-live="polite"></div></div></dialog>
`;
 const dashboardDialog = `<dialog id="bannerDialog" class="detail-dialog dash-banner-dialog"><div class="dialog-head"><div><h3>Kelola Banner Informasi</h3><p class="small muted">Khusus Admin/PP · JPG, PNG, WebP (maks. 2 MB)</p></div><button class="icon-btn" data-close="bannerDialog" aria-label="Tutup"><svg class="ico" aria-hidden="true"><use href="#i-x"/></svg></button></div><div class="detail-body"><form id="bannerForm" class="stack tw-flex tw-flex-col tw-gap-3"><label class="field"><span>Judul banner</span><input class="input" id="bannerInputTitle" maxlength="100" required placeholder="Contoh: Pengumuman pelaporan"></label><label class="field"><span>Keterangan (opsional)</span><input class="input" id="bannerInputDesc" maxlength="160" placeholder="Keterangan singkat"></label><label class="field"><span>Gambar banner</span><input id="bannerFile" type="file" accept="image/jpeg,image/png,image/webp" required></label><p class="tiny muted">Rasio 16:9 atau 16:10 disarankan. Gambar ditampilkan utuh tanpa dipotong.</p><button class="btn primary" type="submit" id="bannerSubmit">Unggah banner</button><p id="bannerStatus" class="small" role="status"></p></form><hr class="rule"><h4>Banner aktif</h4><div class="stack tw-flex tw-flex-col tw-gap-3" id="bannerAdminList" style="margin-top:10px"></div></div></dialog>`;
 document.body.innerHTML=layoutStart+content+layoutEnd+(page==='dashboard'?dashboardDialog:'');
 const titles={dashboard:'Beranda',performance:'Target dan Anggaran',timeline:'Timeline',links:'Direktori Tautan',docs:'Pusat Dokumen',people:'Direktori Pejabat'};
 document.querySelector('.crumb strong').textContent=titles[page];
 document.querySelectorAll('.side a.nav-link').forEach(a=>{
   const active=a.dataset.open===page;a.classList.toggle('active',active);
   if(active)a.setAttribute('aria-current','page');else a.removeAttribute('aria-current');
 });
}
mountPitLayout();
