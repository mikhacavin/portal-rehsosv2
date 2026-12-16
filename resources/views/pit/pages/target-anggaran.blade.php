@extends('pit.layouts.app')

@section('content')
<div id="targetPage" class="ta-page"
     data-home-unit="{{ auth()->user()->role->slug === 'satker' ? auth()->user()->workUnit->code : '' }}"
     data-central="{{ in_array(auth()->user()->role->slug, ['super_admin', 'admin_pp', 'pusat'], true) ? '1' : '0' }}"
     data-import="{{ Gate::allows('pit.permission', ['budgets.import']) ? '1' : '0' }}"
     data-import-url="{{ route('pit.budget-imports.index') }}"
     data-simulation="{{ $simulation ? '1' : '0' }}"
     data-year="{{ $publishedYear }}"
     data-download="{{ Gate::allows('pit.permission', ['budgets.download']) ? '1' : '0' }}">
    <script type="application/json" data-budget-years>@json($publishedYears)</script>
    <script type="application/json" data-budget-financial-years>@json($financialYears)</script>
    <script type="application/json" data-budget-snapshots>@json($budgetDatasets)</script>
    <script type="application/json" data-budget-units>@json($workUnits)</script>
    <div class="page-title">
        <div><h1>Target dan Anggaran</h1><p>Pemantauan perencanaan, alokasi, realisasi dan capaian kinerja</p></div>
        <div class="filter-actions">
            <a class="btn" href="{{ route('pit.target-anggaran', $simulation ? [] : ['mode' => 'simulasi']) }}">{{ $simulation ? 'Data terbit' : 'Lihat simulasi' }}</a>
            @can('pit.permission', ['budgets.import'])
                <a class="btn primary" href="{{ route('pit.budget-imports.index') }}">Import Center</a>
            @endcan
            @can('pit.permission', ['budgets.download'])
                <button type="button" class="btn" id="taDownload"><svg aria-hidden="true"><use href="#i-download"/></svg> Unduh data aktif</button>
            @endcan
        </div>
    </div>
    <div class="filter-card">
        <div class="filter-grid">
            <label>Tahun anggaran<select id="taYear"></select></label>
            <label>Jenis unit kerja<select id="taType"></select></label>
            <details id="taScopePicker">
                <summary id="taScopeSummary">Satuan kerja</summary>
                <div class="scope-options">
                    <label>Cari satuan kerja<input id="taScopeSearch" type="search" placeholder="Nama atau kode satker"></label>
                    <div id="taScope"></div>
                </div>
            </details>
            <label>Versi anggaran<select id="taVersion"></select></label>
            <label>Periode realisasi<select id="taPeriod"></select></label>
            <label>Periode capaian<select id="taOutputPeriod"></select></label>
        </div>
        <div class="filter-end">
            <span id="taContext" aria-live="polite"></span>
            <div class="filter-actions">
                <label class="inline-check"><input id="taAligned" type="checkbox"> Selaraskan ke tanggal revisi</label>
                <label class="inline-check"><input id="taExact" type="checkbox"> Wajib tepat periode</label>
                <button id="taReset" type="button" class="btn small">Reset filter</button>
                <span class="badge demo"><i></i> {{ $simulation ? 'Data Simulasi' : 'Data Terbit' }}</span>
            </div>
        </div>
    </div>
    <div role="tablist" aria-label="Menu Target dan Anggaran" class="tabs" id="taTabs"></div>
    <div id="taPanel" role="tabpanel" tabindex="0"></div>
    <footer class="main-footer">
        <span>Portal Informasi Terpadu · Ditjen Rehabilitasi Sosial</span>
        <span>{{ $simulation ? 'Data ilustrasi' : 'Sumber data dari batch yang dipublikasikan' }}</span>
    </footer>
    <dialog id="taModal" aria-labelledby="taModalTitle"><div id="taModalBody"></div></dialog>
    <div id="taToast" role="status" aria-live="polite"></div>
</div>
@endsection
