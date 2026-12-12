@extends('pit.layouts.app')

@section('content')
<div id="targetPage" class="ta-page">
  <div class="ta-head"><div><h1>Target dan Anggaran</h1><p>Pemantauan capaian kinerja dan realisasi anggaran</p></div>
  <div class="ta-filters" aria-label="Filter kinerja">
    <select class="input" id="taYear" aria-label="Tahun anggaran"><option value="2026">Tahun 2026</option></select>
    <select class="input" id="taScope" aria-label="Satuan kerja"><option value="all">Seluruh Satuan Kerja</option><option value="sh">Sentra Handayani</option><option value="stis">Sentra Terpadu Inten Soeweno</option></select>
    <select class="input" id="taPeriod" aria-label="Periode"><option value="nov">Periode November</option><option value="oct">Periode Oktober</option></select>
    <button class="btn primary" id="taDownload"><svg class="ico sm" aria-hidden="true"><use href="#i-download"/></svg> Unduh</button>
  </div></div>
  <div class="tabs ta-tabs" role="tablist" aria-label="Target dan Anggaran">
    <button role="tab" class="tab active" data-ta-tab="overview" aria-selected="true">Ikhtisar</button>
    <button role="tab" class="tab" data-ta-tab="pm" aria-selected="false">Capaian PM</button>
    <button role="tab" class="tab" data-ta-tab="budget" aria-selected="false">Realisasi Anggaran</button>
    <button role="tab" class="tab" data-ta-tab="history" aria-selected="false">Riwayat Pagu</button>
  </div>
  <div class="ta-meta"><span id="taContext"></span><span class="pill outline">Data ilustrasi · Versi 02</span></div>
  <div id="taPanel" class="ta-stack" role="tabpanel" aria-live="polite"></div>
  <footer class="footer"><span>Portal Informasi Terpadu · Ditjen Rehabilitasi Sosial</span><span>Prototype v1.0 · Seluruh data merupakan ilustrasi</span></footer>
</div>
@endsection
