@extends('pit.layouts.app')

@section('content')
@php
    $pwCanManage = \Illuminate\Support\Facades\Gate::allows('pit.permission', ['work_units.manage']);
    $pwTypes = ['pusat' => 'Pusat', 'sentra_terpadu' => 'Sentra Terpadu', 'sentra' => 'Sentra'];
@endphp
@verbatim
<style>
    #pit-work-units-page {
        min-width: 0;
        max-width: 100%;
        --pw-surface: #ffffff;
        --pw-ink: var(--ink);
        --pw-muted: var(--muted);
        --pw-border: var(--border);
        --pw-primary: var(--primary);
        --pw-soft: var(--primary-soft);
        color: var(--pw-ink);
    }
    #pit-work-units-page *, #pit-work-units-page *::before, #pit-work-units-page *::after { box-sizing: border-box; }
    #pit-work-units-page .pw-head { margin-bottom: 24px; }
    #pit-work-units-page .pw-heading { font-size: clamp(24px, 3vw, 26px); line-height: 1.2; letter-spacing: -.45px; font-weight: 650; margin: 0 0 7px; }
    #pit-work-units-page .pw-subtitle { color: var(--pw-muted); font-size: 14px; margin: 0; }
    #pit-work-units-page .pw-card {
        background: var(--pw-surface); border: 1px solid var(--pw-border);
        border-radius: var(--radius); box-shadow: var(--shadow);
        min-width: 0; max-width: 100%; overflow: hidden;
    }
    #pit-work-units-page .pw-filters { padding: 20px; border-bottom: 1px solid var(--pw-border); }
    #pit-work-units-page .pw-filter-grid {
        display: grid; grid-template-columns: minmax(200px,1.7fr) minmax(140px,1fr) minmax(130px,.9fr) auto;
        align-items: end; gap: 12px;
    }
    #pit-work-units-page .pw-field { min-width: 0; }
    #pit-work-units-page .pw-label { display: block; font-weight: 600; font-size: 13px; color: #52645a; margin-bottom: 7px; }
    #pit-work-units-page .pw-control {
        width: 100%; min-width: 0; height: 40px; background: white;
        border: 1px solid var(--border-strong); border-radius: 8px;
        color: var(--pw-ink); padding: 0 10px; font: inherit; font-size: 13px;
    }
    #pit-work-units-page .pw-control:focus { outline: 2px solid var(--focus); outline-offset: 1px; border-color: var(--pw-primary); }
    #pit-work-units-page .pw-search { position: relative; }
    #pit-work-units-page .pw-search .pw-control { padding-left: 34px; }
    #pit-work-units-page .pw-search-icon {
        position: absolute; left: 10px; top: 50%; transform: translateY(-50%);
        width: 16px; height: 16px; color: var(--pw-muted); pointer-events: none;
    }
    #pit-work-units-page .pw-filter-actions { display: flex; align-items: center; gap: 8px; }
    #pit-work-units-page .pw-btn {
        border: 1px solid var(--pw-primary); border-radius: 8px; height: 40px; padding: 0 14px;
        background: var(--pw-primary); color: #fff; font: inherit; font-size: 13px; font-weight: 650;
        text-decoration: none; display: inline-flex; align-items: center; justify-content: center; gap: 6px;
        white-space: nowrap; cursor: pointer;
    }
    #pit-work-units-page .pw-btn:hover { background: var(--primary-dark); color: #fff; }
    #pit-work-units-page .pw-btn-secondary { background: #fff; border-color: var(--pw-border); color: var(--pw-muted); }
    #pit-work-units-page .pw-btn-secondary:hover { background: var(--surface-soft); color: var(--pw-ink); border-color: var(--border-strong); }
    #pit-work-units-page .pw-card-title { display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 8px; padding: 19px 20px 15px; }
    #pit-work-units-page .pw-card-title h2 { margin: 0; font-size: 16px; font-weight: 700; letter-spacing: -.25px; }
    #pit-work-units-page .pw-count { font-size: 12px; font-weight: 600; color: var(--pw-muted); }
    #pit-work-units-page .pw-scroll { width: 100%; overflow-x: auto; overscroll-behavior-x: contain; }
    #pit-work-units-page .pw-table { border-collapse: collapse; table-layout: fixed; width: 100%; min-width: 760px; margin: 0; }
    #pit-work-units-page .pw-table th { padding: 11px 20px; text-align: left; color: #52645a; background: var(--surface-soft); font-size: 12px; font-weight: 700; letter-spacing: .25px; border-top: 1px solid var(--pw-border); }
    #pit-work-units-page .pw-table td { padding: 15px 20px; border-bottom: 1px solid var(--pw-border); font-size: 13px; vertical-align: middle; overflow-wrap: anywhere; line-height: 1.45; }
    #pit-work-units-page .pw-table tbody tr:last-child td { border-bottom: 0; }
    #pit-work-units-page .pw-table tbody tr:hover { background: #fbfcfa; }
    #pit-work-units-page .pw-person { display: flex; gap: 11px; align-items: center; min-width: 0; }
    #pit-work-units-page .pw-avatar { display: grid; place-items: center; flex: 0 0 36px; width: 36px; height: 36px; background: var(--pw-soft); color: var(--primary-dark); border-radius: 50%; font-size: 12px; font-weight: 750; }
    #pit-work-units-page .pw-person-copy { min-width: 0; }
    #pit-work-units-page .pw-person-name { font-weight: 650; color: var(--pw-ink); display: block; }
    #pit-work-units-page .pw-email, #pit-work-units-page .pw-unit-code { display: block; font-size: 12px; color: var(--pw-muted); margin-top: 3px; }
    #pit-work-units-page .pw-role { border-radius: 6px; padding: 4px 8px; background: #f0f3ee; color: #52645a; font-size: 11px; font-weight: 600; display: inline-block; overflow-wrap: anywhere; }
    #pit-work-units-page .pw-role-admin { background: var(--pw-soft); color: var(--primary-dark); }
    #pit-work-units-page .pw-unit { color: var(--pw-ink); font-weight: 550; }
    #pit-work-units-page .pw-status { display: inline-flex; align-items: center; gap: 6px; padding: 4px 9px; border-radius: 999px; font-weight: 600; font-size: 11px; white-space: nowrap; }
    #pit-work-units-page .pw-status-on { background: var(--primary-soft); color: var(--primary-dark); }
    #pit-work-units-page .pw-status-off { background: #eef0ec; color: #69716a; }
    #pit-work-units-page .pw-status-dot { display: inline-block; background: currentColor; width: 6px; height: 6px; border-radius: 50%; }
    #pit-work-units-page .pw-empty { text-align: center; padding: 45px 16px; color: var(--pw-muted); }
    #pit-work-units-page .pw-empty strong { display: block; color: var(--pw-ink); margin-bottom: 4px; font-size: 14px; }
    #pit-work-units-page .pw-empty p { font-size: 13px; margin: 0; }
    #pit-work-units-page .pw-foot { border-top: 1px solid var(--pw-border); display: flex; align-items: center; justify-content: space-between; flex-wrap: wrap; gap: 12px; padding: 15px 20px; }
    #pit-work-units-page .pw-foot-count { color: var(--pw-muted); font-size: 12px; }
    #pit-work-units-page .pw-pager { display: flex; align-items: center; gap: 5px; }
    #pit-work-units-page .pw-page-link { display: inline-flex; align-items: center; justify-content: center; min-width: 32px; height: 32px; border: 1px solid var(--pw-border); border-radius: 7px; padding: 0 8px; text-decoration: none; font-size: 12px; color: var(--pw-ink); background: #fff; }
    #pit-work-units-page .pw-page-link:hover { background: var(--surface-soft); }
    #pit-work-units-page .pw-page-current { background: var(--pw-primary); color: #fff; border-color: var(--pw-primary); }
    #pit-work-units-page .pw-page-current:hover { background: var(--pw-primary); }
    #pit-work-units-page .pw-disabled { opacity: .45; }
    #pit-work-units-page .pw-disabled:hover { background: white; }
    #pit-work-units-page .pw-icon { width: 16px; height: 16px; display: block; flex: 0 0 16px; }
    #pit-work-units-page .pw-empty-icon { color: var(--focus); width: 25px; height: 25px; display: block; margin: 0 auto 10px; }
    #pit-work-units-page .pw-page-link:focus-visible, #pit-work-units-page .pw-btn:focus-visible { outline: 2px solid var(--focus); outline-offset: 2px; }
    #pit-work-units-page .pw-head { display: flex; align-items: center; justify-content: space-between; flex-wrap: wrap; gap: 14px; }
    #pit-work-units-page .pw-head-copy { min-width: 0; }
    #pit-work-units-page .pw-notice { padding: 12px 16px; border: 1px solid #c9d9cb; border-radius: 9px; background: #edf5ed; color: var(--primary-dark); margin-bottom: 16px; font-size: 13px; }
    #pit-work-units-page .pw-table.pw-with-actions { min-width: 780px; }
    #pit-work-units-page .pw-action { color: var(--primary); display: inline-flex; align-items: center; gap: 5px; font-size: 12px; font-weight: 650; border: 1px solid var(--border-strong); border-radius: 7px; padding: 5px 8px; text-decoration: none; white-space: nowrap; }
    #pit-work-units-page .pw-action:hover { background: var(--surface-soft); color: var(--primary-dark); }
    #pit-work-units-page .pw-protected { font-size: 11px; color: var(--pw-muted); }
    @media (max-width: 1160px) {
        #pit-work-units-page .pw-filter-grid { grid-template-columns: repeat(2, minmax(0, 1fr)); }
        #pit-work-units-page .pw-filter-actions { grid-column: 1 / -1; justify-content: flex-end; }
    }
    @media (max-width: 540px) {
        #pit-work-units-page .pw-filter-grid { grid-template-columns: minmax(0,1fr); }
        #pit-work-units-page .pw-filters, #pit-work-units-page .pw-card-title, #pit-work-units-page .pw-foot { padding-left: 14px; padding-right: 14px; }
        #pit-work-units-page .pw-filter-actions { justify-content: stretch; }
        #pit-work-units-page .pw-filter-actions .pw-btn { flex: 1; }
        #pit-work-units-page .pw-table th, #pit-work-units-page .pw-table td { padding-left: 14px; padding-right: 14px; }
    }
    #pit-work-units-page .pw-code { font-size: 13px; font-weight: 650; font-variant-numeric: tabular-nums; }
    #pit-work-units-page .pw-accounts { font-variant-numeric: tabular-nums; font-weight: 600; }
    #pit-work-units-page .pw-unit-title { display: block; font-weight: 650; }
</style>
@endverbatim

<section id="pit-work-units-page" aria-labelledby="pw-title">
    <div class="pw-head">
        <div class="pw-head-copy">
            <h1 id="pw-title" class="pw-heading">Manajemen Satuan Kerja</h1>
            <p class="pw-subtitle">Kelola data satuan kerja dan penempatan akun pengguna portal.</p>
        </div>
        @if ($pwCanManage)
            <a class="pw-btn" href="{{ route('pit.admin.work-units.create') }}">
                <svg class="pw-icon" viewBox="0 0 24 24" width="16" height="16" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 5v14M5 12h14"/></svg>
                Tambah satker
            </a>
        @endif
    </div>
    @if (session('success'))
        <div class="pw-notice" role="status">{{ session('success') }}</div>
    @endif

    <section class="pw-card" aria-labelledby="pw-list-title">
        <form class="pw-filters" method="GET" action="{{ route('pit.admin.work-units.index') }}" aria-label="Filter satuan kerja">
            <div class="pw-filter-grid">
                <div class="pw-field">
                    <label class="pw-label" for="pw-query">Cari satker</label>
                    <div class="pw-search">
                        <svg class="pw-search-icon" viewBox="0 0 24 24" width="16" height="16" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="11" cy="11" r="7"/><path d="m20 20-4-4"/></svg>
                        <input class="pw-control" id="pw-query" type="search" name="search" value="{{ $filters['search'] ?? '' }}" placeholder="Nama atau kode satker" maxlength="100">
                    </div>
                </div>
                <div class="pw-field">
                    <label class="pw-label" for="pw-type">Jenis satker</label>
                    <select class="pw-control" id="pw-type" name="type">
                        <option value="">Semua jenis</option>
                        @foreach ($pwTypes as $type => $label)
                            <option value="{{ $type }}" @selected(($filters['type'] ?? '') === $type)>{{ $label }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="pw-field">
                    <label class="pw-label" for="pw-status">Status satker</label>
                    <select class="pw-control" id="pw-status" name="status">
                        <option value="">Semua status</option>
                        <option value="active" @selected(($filters['status'] ?? '') === 'active')>Aktif</option>
                        <option value="inactive" @selected(($filters['status'] ?? '') === 'inactive')>Tidak aktif</option>
                    </select>
                </div>
                <div class="pw-filter-actions">
                    <button type="submit" class="pw-btn">Terapkan</button>
                    <a class="pw-btn pw-btn-secondary" href="{{ route('pit.admin.work-units.index') }}">Reset</a>
                </div>
            </div>
        </form>
        <div class="pw-card-title">
            <h2 id="pw-list-title">Daftar satuan kerja</h2>
            <span class="pw-count">{{ number_format($workUnits->total(), 0, ',', '.') }} satker ditemukan</span>
        </div>
        @if ($workUnits->isEmpty())
            <div class="pw-empty">
                <svg class="pw-empty-icon" viewBox="0 0 24 24" width="25" height="25" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="4" y="3" width="16" height="18" rx="2"/><path d="M9 21v-5h6v5M8 7h1M15 7h1M8 11h1M15 11h1"/></svg>
                <strong>Tidak ada satuan kerja ditemukan</strong>
                <p>Coba ubah kata kunci atau reset filter.</p>
            </div>
        @else
            <div class="pw-scroll" tabindex="0" role="region" aria-label="Daftar satuan kerja">
                <table class="pw-table {{ $pwCanManage ? 'pw-with-actions' : '' }}">
                    @if ($pwCanManage)
                        <colgroup><col style="width:12%"><col style="width:35%"><col style="width:16%"><col style="width:10%"><col style="width:15%"><col style="width:12%"></colgroup>
                    @else
                        <colgroup><col style="width:14%"><col style="width:40%"><col style="width:19%"><col style="width:12%"><col style="width:15%"></colgroup>
                    @endif
                    <thead><tr>
                        <th scope="col">Kode satker</th><th scope="col">Satuan kerja</th><th scope="col">Jenis</th><th scope="col">Akun</th><th scope="col">Status</th>
                        @if ($pwCanManage)<th scope="col">Aksi</th>@endif
                    </tr></thead>
                    <tbody>
                        @foreach ($workUnits as $unit)
                            <tr>
                                <td><span class="pw-code">{{ $unit->code }}</span></td>
                                <td>
                                    <span class="pw-unit-title">{{ $unit->name }}</span>
                                    @if ($unit->short_name && $unit->short_name !== $unit->name)
                                        <span class="pw-email">{{ $unit->short_name }}</span>
                                    @endif
                                </td>
                                <td><span class="pw-role {{ $unit->type === 'pusat' ? 'pw-role-admin' : '' }}">{{ $pwTypes[$unit->type] ?? $unit->type }}</span></td>
                                <td><span class="pw-accounts">{{ number_format($unit->users_count,0,',','.') }}</span></td>
                                <td><span class="pw-status {{ $unit->is_active ? 'pw-status-on' : 'pw-status-off' }}"><span class="pw-status-dot" aria-hidden="true"></span>{{ $unit->is_active ? 'Aktif' : 'Tidak aktif' }}</span></td>
                                @if ($pwCanManage)
                                    <td>
                                        @if ((string) $unit->code === '690558')
                                            <span class="pw-protected">Dilindungi</span>
                                        @else
                                            <a class="pw-action" href="{{ route('pit.admin.work-units.edit', $unit) }}" aria-label="Edit satker {{ $unit->name }}">
                                                <svg class="pw-icon" viewBox="0 0 24 24" width="16" height="16" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m15 5 4 4M4 20l4.5-1 11-11a2.8 2.8 0 0 0-4-4l-11 11L4 20Z"/></svg>
                                                Edit
                                            </a>
                                        @endif
                                    </td>
                                @endif
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
        <div class="pw-foot">
            <span class="pw-foot-count">Menampilkan {{ $workUnits->firstItem() ?? 0 }}–{{ $workUnits->lastItem() ?? 0 }} dari {{ number_format($workUnits->total(), 0, ',', '.') }} satker</span>
            @if ($workUnits->hasPages())
                <nav class="pw-pager" aria-label="Halaman daftar satker">
                    @if ($workUnits->onFirstPage())
                        <span class="pw-page-link pw-disabled" aria-disabled="true">Sebelumnya</span>
                    @else
                        <a class="pw-page-link" href="{{ $workUnits->previousPageUrl() }}">Sebelumnya</a>
                    @endif
                    <span class="pw-page-link pw-page-current" aria-current="page">{{ $workUnits->currentPage() }} / {{ $workUnits->lastPage() }}</span>
                    @if ($workUnits->hasMorePages())
                        <a class="pw-page-link" href="{{ $workUnits->nextPageUrl() }}">Berikutnya</a>
                    @else
                        <span class="pw-page-link pw-disabled" aria-disabled="true">Berikutnya</span>
                    @endif
                </nav>
            @endif
        </div>
    </section>
</section>
@endsection
