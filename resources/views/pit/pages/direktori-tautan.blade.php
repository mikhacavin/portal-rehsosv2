@extends('pit.layouts.app')

@section('content')
<div id="linksPage">
  <div class="lk-head">
    <div><h1>Direktori Tautan</h1><p>Akses cepat aplikasi dan sumber informasi</p></div>
    <div class="lk-actions">
      <div class="lk-search"><svg class="ico sm" aria-hidden="true"><use href="#i-search"/></svg><input type="search" class="input" id="lkQuery" placeholder="Cari tautan…" aria-label="Cari tautan"></div>
      <button class="btn primary" id="lkAdd" hidden><svg class="ico sm" aria-hidden="true"><use href="#i-plus"/></svg> Tambah tautan</button>
    </div>
  </div>
  <div class="lk-tabs" role="group" aria-label="Kategori tautan">
    <button class="lk-tab active" data-lk-cat="all" aria-pressed="true">Semua</button>
    <button class="lk-tab" data-lk-cat="Perencanaan" aria-pressed="false">Perencanaan</button>
    <button class="lk-tab" data-lk-cat="Penganggaran" aria-pressed="false">Penganggaran</button>
    <button class="lk-tab" data-lk-cat="Pelaporan" aria-pressed="false">Pelaporan</button>
    <button class="lk-tab" data-lk-cat="Layanan" aria-pressed="false">Layanan</button>
    <button class="lk-tab" data-lk-cat="Dokumen" aria-pressed="false">Dokumen</button>
  </div>
  <div class="lk-meta"><span id="lkCount"></span><div class="row flex items-center flex-wrap gap-2.5" style="flex-wrap:wrap"><svg class="ico sm" aria-hidden="true" style="color:var(--primary)"><use href="#i-pin"/></svg><span>Disematkan di Dashboard</span><span class="pill outline" id="lkRole"></span><div class="lk-view-tools"><span class="lk-view-label">Tampilan</span><div class="lk-view-switch" role="group" aria-label="Pilih tampilan direktori"><button class="lk-view-btn active" type="button" data-lk-view="grid" aria-pressed="true" title="Tampilan kartu dua kolom (satu kolom pada layar kecil)"><svg class="ico sm" aria-hidden="true"><use href="#i-grid"/></svg> 2 kolom</button><button class="lk-view-btn" type="button" data-lk-view="list" aria-pressed="false" title="Tampilan daftar satu kolom"><svg class="ico sm" aria-hidden="true"><use href="#i-table"/></svg> Daftar</button></div></div></div></div>
  <div class="lk-grid" id="lkGrid" aria-live="polite"></div>
  <div class="alert info lk-tip"><svg class="ico" aria-hidden="true"><use href="#i-info"/></svg><div><strong>Informasi akses</strong><p>Daftar aplikasi ini merupakan data ilustrasi. URL resmi yang belum dikonfigurasi akan menampilkan detail tautan, bukan mengarahkan pengguna ke alamat yang belum diverifikasi.</p></div></div>
  <footer class="footer"><span>Portal Informasi Terpadu · Ditjen Rehabilitasi Sosial</span><span>Prototype v1.0 · Data ilustrasi</span></footer>
</div>
@endsection
