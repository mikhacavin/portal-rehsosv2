@extends('pit.layouts.app')

@section('content')
<div id="docsPage">
  <div class="dc-head"><div><h1>Pusat Dokumen</h1><p>Pedoman, regulasi, format pelaporan, dan dokumen satuan kerja</p></div><div class="row flex items-center flex-wrap gap-2.5" style="flex-wrap:wrap"><span class="pill outline" id="dcRole"></span><button class="btn primary" id="dcAdd" hidden><svg class="ico sm"><use href="#i-plus"/></svg> Tambah dokumen</button></div></div>
  <div class="dc-layout">
    <aside class="card dc-nav" aria-label="Direktori berdasarkan satuan kerja"><h3>Direktori Dokumen</h3><div id="dcFolders" style="display:contents"></div><div class="dc-note">Dokumen umum berlaku untuk semua satker. Dokumen satker lain dapat dilihat dan diunduh sesuai hak akses.</div></aside>
    <section class="dc-main" aria-label="Daftar dokumen">
      <div class="dc-main-head"><div><div class="dc-crumb"><svg class="ico sm"><use href="#i-folder"/></svg> Pusat Dokumen <svg class="ico sm"><use href="#i-chevron"/></svg><span id="dcCrumb">Semua Dokumen</span></div><h2 id="dcHeading">Semua Dokumen</h2></div><span class="pill outline" id="dcTotal"></span></div>
      <div class="dc-tabs" role="group" aria-label="Kategori dokumen">
      <button class="dc-tab active" data-dc-cat="all" aria-pressed="true">Semua</button><button class="dc-tab" data-dc-cat="Pedoman" aria-pressed="false">Pedoman</button><button class="dc-tab" data-dc-cat="Regulasi" aria-pressed="false">Regulasi</button><button class="dc-tab" data-dc-cat="Format Pelaporan" aria-pressed="false">Format Pelaporan</button><button class="dc-tab" data-dc-cat="Panduan Teknis" aria-pressed="false">Panduan Teknis</button><button class="dc-tab" data-dc-cat="Anggaran" aria-pressed="false">Anggaran</button><button class="dc-tab" data-dc-cat="Laporan" aria-pressed="false">Laporan</button></div>
      <div class="dc-toolbar"><div class="dc-search"><svg class="ico sm"><use href="#i-search"/></svg><input class="input" id="dcSearch" type="search" placeholder="Cari nama dokumen, satker, kategori…" aria-label="Cari dokumen"></div><select class="input" id="dcFormat" aria-label="Format dokumen"><option value="all">Semua format</option><option>PDF</option><option>XLSX</option><option>DOCX</option><option>CSV</option></select><select class="input" id="dcStatus" aria-label="Status dokumen" hidden><option value="all">Semua status</option><option value="published">Terbit</option><option value="draft">Draf</option></select><select class="input" id="dcSort" aria-label="Urutkan dokumen"><option value="new">Terbaru</option><option value="old">Terlama</option><option value="az">Nama A–Z</option></select><button class="btn ghost sm" id="dcReset">Reset</button></div>
      <div class="dc-table"><table><thead><tr><th>Nama Dokumen</th><th>Kategori</th><th>Satuan Kerja</th><th>Diperbarui</th><th>Aksi</th></tr></thead><tbody id="dcRows"></tbody></table></div>
      <div class="dc-table-foot"><span id="dcCount"></span><div class="dc-paging" id="dcPaging"></div></div>
      <div class="alert info" style="margin-top:5px"><svg class="ico"><use href="#i-info"/></svg><div><strong>Dokumen ilustrasi</strong><p>File contoh PDF dan Excel dapat dipratinjau atau diunduh. Dokumen resmi akan dikelola melalui penyimpanan privat saat integrasi.</p></div></div>
    </section>
  </div>
  <footer class="footer"><span>Portal Informasi Terpadu · Ditjen Rehabilitasi Sosial</span><span>Prototype v1.0 · Data ilustrasi</span></footer>
</div>
@endsection
