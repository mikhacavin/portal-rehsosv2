@extends('pit.layouts.app')

@section('content')
<div id="homePage">
  <section class="dash-welcome" aria-labelledby="welcome">
    <div><div class="dash-eyebrow"><span class="dot"></span> PORTAL INFORMASI TERPADU</div><h1 id="welcome">Selamat pagi, Sentra Handayani!</h1><p>Ringkasan informasi, kinerja, dan agenda satuan kerja Anda.</p></div>
    <div class="dash-date"><span class="iconwrap"> <svg class="ico" aria-hidden="true"><use href="#i-calendar"/></svg></span><div><span class="tiny muted">Hari ini · WIB</span><strong id="todayLabel"></strong></div></div>
  </section>
  <div id="deadlineSlot"></div>
  <!-- Satu baris penuh: ringkasan kinerja -->
  <section class="card dash-performance" aria-labelledby="kpiTitle">
    <div class="dash-perf-head"><div class="row flex items-center flex-wrap gap-2.5"><span class="iconwrap"><svg class="ico" aria-hidden="true"><use href="#i-chart"/></svg></span><div><h2 id="kpiTitle">Ringkasan Kinerja Satker</h2><p class="card-desc" id="kpiSubtitle">Sentra Handayani</p></div></div><span class="pill outline dash-year">TA 2026</span></div>
    <div class="dash-kpis" id="kpiPair"></div>
    <div class="dash-perf-footer"><span><svg class="ico sm" aria-hidden="true"><use href="#i-clock"/></svg> <span id="kpiDate"></span> <span class="dash-source">· Sumber ilustrasi: MyIntress</span></span><button class="btn ghost sm" data-open="performance">Lihat Target dan Anggaran <svg class="ico sm" aria-hidden="true"><use href="#i-chevron"/></svg></button></div>
  </section>
  <!-- Tiga kolom: informasi, agenda, akses cepat -->
  <div class="dash-triple">
    <section class="card dash-panel" aria-labelledby="infoTitle">
      <div class="dash-panel-head"><div class="dash-panel-title"><span class="iconwrap"><svg class="ico sm" aria-hidden="true"><use href="#i-bell"/></svg></span><div><h3 id="infoTitle">Informasi Portal</h3><p>Pengumuman dan pembaruan</p></div></div><button class="icon-btn dash-manage" id="bannerManage" title="Kelola banner" aria-label="Kelola banner" hidden><svg class="ico sm" aria-hidden="true"><use href="#i-settings"/></svg></button></div>
      <div class="dash-carousel" id="bannerCarousel" role="region" aria-roledescription="carousel" aria-label="Banner informasi">
        <div class="dash-slide-frame"><img id="bannerImage" alt="" draggable="false"><div class="dash-slide-count" id="bannerCount"></div><button id="bannerPrev" class="dash-slide-nav prev" aria-label="Banner sebelumnya"><svg class="ico" aria-hidden="true"><use href="#i-chevron"/></svg></button><button id="bannerNext" class="dash-slide-nav next" aria-label="Banner berikutnya"><svg class="ico" aria-hidden="true"><use href="#i-chevron"/></svg></button></div>
        <div class="dash-carousel-controls"><div id="bannerDots" class="dash-dots" aria-label="Pilih banner"></div><button id="bannerPause" class="dash-pause" aria-label="Jeda slider" title="Jeda slider">Ⅱ</button></div>
        <div class="dash-banner-copy"><strong id="bannerTitle"></strong><p id="bannerDescription"></p></div>
      </div>
      <div class="dash-panel-divider"></div>
      <div id="newsList"></div>
      <button class="btn ghost dash-panel-bottom" data-open="news">Semua informasi <svg class="ico sm" aria-hidden="true"><use href="#i-chevron"/></svg></button>
    </section>
    <section class="card dash-panel" aria-labelledby="agendaTitle">
      <div class="dash-panel-head"><div class="dash-panel-title"><span class="iconwrap blue"><svg class="ico sm" aria-hidden="true"><use href="#i-calendar"/></svg></span><div><h3 id="agendaTitle">Agenda Terdekat</h3><p>Jadwal dan tenggat kegiatan</p></div></div><span class="pill info" id="agendaCount"></span></div>
      <div class="dash-agenda-list" id="agendaList"></div>
      <button class="btn ghost dash-panel-bottom" data-open="timeline">Lihat timeline kegiatan <svg class="ico sm" aria-hidden="true"><use href="#i-chevron"/></svg></button>
    </section>
    <section class="card dash-panel" aria-labelledby="quickTitle">
      <div class="dash-panel-head"><div class="dash-panel-title"><span class="iconwrap"><svg class="ico sm" aria-hidden="true"><use href="#i-link"/></svg></span><div><h3 id="quickTitle">Akses Cepat</h3><p>Aplikasi dan referensi kerja</p></div></div></div>
      <div id="quickLinks" class="dash-quick-list"></div>
      <button class="btn ghost dash-panel-bottom" data-open="links">Semua tautan <svg class="ico sm" aria-hidden="true"><use href="#i-chevron"/></svg></button>
    </section>
  </div>
  <footer class="footer"><span>Portal Informasi Terpadu · Ditjen Rehabilitasi Sosial</span><span>Prototype · Seluruh data merupakan ilustrasi</span></footer>
</div>
@endsection
