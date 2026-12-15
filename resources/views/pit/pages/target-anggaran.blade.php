@extends('pit.layouts.app')

@section('content')
<div id="targetPage" class="ta-page"
     data-import="{{ Gate::allows('pit.permission', ['budgets.import']) ? '1' : '0' }}"
     data-download="{{ Gate::allows('pit.permission', ['budgets.download']) ? '1' : '0' }}">
    <script type="application/json" data-budget-units>@json($workUnits)</script>
    <div class="page-title">
        <div><h1>Target dan Anggaran</h1><p>Pemantauan perencanaan, alokasi, realisasi dan capaian kinerja</p></div>
        @can('pit.permission', ['budgets.download'])
            <button type="button" class="btn primary" id="taDownload"><svg aria-hidden="true"><use href="#i-download"/></svg> Unduh data aktif</button>
        @endcan
    </div>
    <div class="filter-card">
        <div class="filter-grid">
            <label>Tahun anggaran<select id="taYear"></select></label>
            <label>Jenis unit kerja<select id="taType"></select></label>
            <label>Unit kerja<select id="taScope"></select></label>
            <label>Periode laporan<select id="taPeriod"></select></label>
            <label>Versi anggaran / tanggal<select id="taVersion"></select></label>
        </div>
        <div class="filter-end"><span id="taContext" aria-live="polite"></span><span class="badge demo"><i></i> Data ilustrasi</span></div>
    </div>
    <div role="tablist" aria-label="Menu Target dan Anggaran" class="tabs" id="taTabs"></div>
    <div id="taPanel" role="tabpanel" tabindex="0"></div>
    <footer class="main-footer">
        <span>Portal Informasi Terpadu · Ditjen Rehabilitasi Sosial</span>
        <span>Data ilustrasi · tidak terhubung ke SAKTI</span>
    </footer>
    <dialog id="taModal" aria-labelledby="taModalTitle"><div id="taModalBody"></div></dialog>
    <div id="taToast" role="status" aria-live="polite"></div>
</div>
@endsection
