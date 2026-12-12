@extends('pit.layouts.app')

@section('content')
<div id="timelinePage">
  <div class="tl-head">
    <div><h1>Timeline Kegiatan</h1><p>Agenda dan tenggat waktu pelaporan · Data ilustrasi</p></div>
    <div class="tl-head-actions"><span class="pill outline" id="tlRoleLabel">Akun Satker · Baca</span><button class="btn primary" id="tlAdd" hidden><svg class="ico sm" aria-hidden="true"><use href="#i-plus"/></svg> Tambah agenda</button></div>
  </div>
  <div class="tl-controls">
    <div class="segment" role="group" aria-label="Tampilan Timeline">
      <button type="button" class="active" data-tl-view="calendar" aria-pressed="true"><svg class="ico sm" aria-hidden="true"><use href="#i-calendar"/></svg> Kalender</button>
      <button type="button" data-tl-view="list" aria-pressed="false"><svg class="ico sm" aria-hidden="true"><use href="#i-table"/></svg> Daftar</button>
    </div>
    <div class="tl-month"><button class="icon-btn" id="tlPrev" aria-label="Bulan sebelumnya"><svg class="ico sm"><use href="#i-left"/></svg></button><span class="tl-month-label" id="tlMonth"></span><button class="icon-btn" id="tlNext" aria-label="Bulan berikutnya"><svg class="ico sm"><use href="#i-chevron"/></svg></button><button class="btn outline sm" id="tlToday" title="Kembali ke bulan dan tanggal hari ini (WIB)">Hari ini</button></div>
    <div class="tl-filters"><select class="input" id="tlCategory" aria-label="Kategori agenda"><option value="all">Semua kategori</option><option value="Pelaporan">Pelaporan</option><option value="Anggaran">Anggaran</option><option value="Agenda">Agenda</option><option value="Deadline">Deadline</option></select></div>
  </div>
  <div class="tl-layout">
    <section class="tl-left" aria-label="Kalender atau daftar agenda">
      <div id="tlCalendar" class="tl-calendar-scroll"></div>
      <div id="tlList" class="card tl-list" hidden></div>
      <div class="tl-legend"><strong>Keterangan:</strong><span><i class="tl-key tl-pelaporan"></i>Pelaporan</span><span><i class="tl-key tl-anggaran"></i>Anggaran</span><span><i class="tl-key tl-agenda"></i>Agenda</span><span><i class="tl-key tl-deadline"></i>Deadline</span><span>· <span id="tlTodayLabel"></span></span></div>
    </section>
    <aside class="card tl-right" aria-labelledby="tlUpcomingTitle">
      <div class="card-title"><div><h3 id="tlUpcomingTitle">Tenggat Terdekat</h3><p class="card-desc">Agenda hari ini dan mendatang · WIB</p></div><span class="iconwrap"><svg class="ico"><use href="#i-clock"/></svg></span></div>
      <div id="tlUpcoming"></div>
      <div class="chart-meta"><span id="tlUpcomingMeta"></span><button class="btn ghost sm" id="tlUpcomingAll">Lihat daftar <svg class="ico sm"><use href="#i-chevron"/></svg></button></div>
    </aside>
  </div>
  <footer class="footer"><span>Portal Informasi Terpadu · Ditjen Rehabilitasi Sosial</span><span>Prototype v1.0 · Seluruh data merupakan ilustrasi</span></footer>
</div>
@endsection
