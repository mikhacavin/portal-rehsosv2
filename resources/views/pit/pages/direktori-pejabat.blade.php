@extends('pit.layouts.app')

@section('content')
<div id="peoplePage">
  <div class="oc-head"><div><h1>Direktori Pejabat</h1><p>Informasi pejabat di lingkungan Ditjen Rehabilitasi Sosial</p></div><span class="pill outline" id="ocRoleLabel">Akun Satker · Baca</span></div>
  <div class="tabs oc-tabs" role="tablist" aria-label="Direktori Pejabat">
    <button class="tab active" data-oc-tab="org" role="tab" aria-selected="true"><svg class="ico sm"><use href="#i-users"/></svg> Struktur Organisasi</button>
    <button class="tab" data-oc-tab="sentra" role="tab" aria-selected="false"><svg class="ico sm"><use href="#i-logo"/></svg> Kepala Sentra</button>
  </div>
  <section id="ocOrgPanel" class="card oc-panel" role="tabpanel">
    <div class="oc-toolbar"><div><h3>Struktur Organisasi Ditjen Rehsos</h3><p class="card-desc">Sekretariat pada cabang samping · Direktorat terhubung langsung ke Dirjen</p></div><div class="oc-search"><svg class="ico sm"><use href="#i-search"/></svg><input class="input" type="search" id="ocOrgSearch" placeholder="Cari nama / jabatan…" aria-label="Cari pejabat dalam struktur"></div>
    <div class="oc-controls" aria-label="Kontrol bagan"><button class="icon-btn" id="ocZoomOut" aria-label="Perkecil" title="Perkecil">−</button><span class="oc-percent" id="ocZoomValue">100%</span><button class="icon-btn" id="ocZoomIn" aria-label="Perbesar" title="Perbesar">+</button><button class="btn outline sm" id="ocFit" title="Sesuaikan ke layar"><svg class="ico sm"><use href="#i-layout"/></svg> Fit</button><button class="icon-btn" id="ocExpand" aria-label="Perluas semua" title="Perluas semua"><svg class="ico sm"><use href="#i-plus"/></svg></button></div></div>
    <div class="oc-chart-wrap"><div id="ocViewport" class="oc-viewport" tabindex="0" aria-label="Bagan organisasi yang dapat digeser"><div id="ocStage" class="oc-stage"><div id="ocWorld" class="oc-world"></div></div></div></div>
    <div class="oc-meta"><span id="ocOrgCount"></span><span>Geser bidang bagan · + / − untuk zoom · klik tombol cabang untuk ciutkan</span></div>
  </section>
  <section id="ocSentraPanel" role="tabpanel" hidden>
    <div class="oc-filterrow"><div class="oc-search"><svg class="ico sm"><use href="#i-search"/></svg><input class="input" type="search" id="ocSentraSearch" placeholder="Cari nama atau satuan kerja…" aria-label="Cari kepala sentra"></div><select class="input" id="ocRegion" aria-label="Wilayah"><option value="all">Seluruh wilayah</option><option>Jawa Barat</option><option>DKI Jakarta</option></select><select class="input" id="ocType" aria-label="Jenis UPT"><option value="all">Semua jenis UPT</option><option>Sentra</option><option>Sentra Terpadu</option></select><button class="btn ghost sm" id="ocReset">Reset</button></div>
    <div class="row flex items-center flex-wrap gap-2.5 between justify-between" style="margin:0 0 12px;flex-wrap:wrap"><span class="small muted" id="ocSentraCount"></span><span class="pill outline">Contoh direktori satker</span></div>
    <div id="ocSentraGrid" class="oc-sentra-grid"></div>
  </section>
  <div class="alert info" style="margin-top:16px"><svg class="ico"><use href="#i-info"/></svg><div><strong>Foto dan nama ilustratif</strong><p>Susunan mengikuti mockup referensi, bukan daftar pejabat resmi atau konfirmasi jabatan aktif. Data resmi dapat diperbarui oleh Admin/PP saat integrasi.</p></div></div>
  <footer class="footer"><span>Portal Informasi Terpadu · Ditjen Rehabilitasi Sosial</span><span>Prototype v1.0 · Data ilustrasi</span></footer>
</div>
@endsection
