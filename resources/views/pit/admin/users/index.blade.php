@extends('pit.layouts.app')

@section('content')
{{-- CP-03.06C: account edit and access-management entry points. --}}
@php
    $puCanManage = \Illuminate\Support\Facades\Gate::allows('pit.permission', ['users.manage']);
@endphp
@verbatim
<style>
    #pit-users-page {
        min-width: 0;
        max-width: 100%;
        --pu-surface: #ffffff;
        --pu-ink: var(--ink);
        --pu-muted: var(--muted);
        --pu-border: var(--border);
        --pu-primary: var(--primary);
        --pu-soft: var(--primary-soft);
        color: var(--pu-ink);
    }
    #pit-users-page *, #pit-users-page *::before, #pit-users-page *::after { box-sizing: border-box; }
    #pit-users-page .pu-head { margin-bottom: 24px; }
    #pit-users-page .pu-heading { font-size: clamp(24px, 3vw, 26px); line-height: 1.2; letter-spacing: -.45px; font-weight: 650; margin: 0 0 7px; }
    #pit-users-page .pu-subtitle { color: var(--pu-muted); font-size: 14px; margin: 0; }
    #pit-users-page .pu-card {
        background: var(--pu-surface); border: 1px solid var(--pu-border);
        border-radius: var(--radius); box-shadow: var(--shadow);
        min-width: 0; max-width: 100%; overflow: hidden;
    }
    #pit-users-page .pu-filters { padding: 20px; border-bottom: 1px solid var(--pu-border); }
    #pit-users-page .pu-filter-grid {
        display: grid; grid-template-columns: minmax(160px,1.4fr) minmax(130px,1fr) minmax(160px,1.35fr) minmax(118px,.85fr) auto;
        align-items: end; gap: 12px;
    }
    #pit-users-page .pu-field { min-width: 0; }
    #pit-users-page .pu-label { display: block; font-weight: 600; font-size: 13px; color: #52645a; margin-bottom: 7px; }
    #pit-users-page .pu-control {
        width: 100%; min-width: 0; height: 40px; background: white;
        border: 1px solid var(--border-strong); border-radius: 8px;
        color: var(--pu-ink); padding: 0 10px; font: inherit; font-size: 13px;
    }
    #pit-users-page .pu-control:focus { outline: 2px solid var(--focus); outline-offset: 1px; border-color: var(--pu-primary); }
    #pit-users-page .pu-search { position: relative; }
    #pit-users-page .pu-search .pu-control { padding-left: 34px; }
    #pit-users-page .pu-search-icon {
        position: absolute; left: 10px; top: 50%; transform: translateY(-50%);
        width: 16px; height: 16px; color: var(--pu-muted); pointer-events: none;
    }
    #pit-users-page .pu-filter-actions { display: flex; align-items: center; gap: 8px; }
    #pit-users-page .pu-btn {
        border: 1px solid var(--pu-primary); border-radius: 8px; height: 40px; padding: 0 14px;
        background: var(--pu-primary); color: #fff; font: inherit; font-size: 13px; font-weight: 650;
        text-decoration: none; display: inline-flex; align-items: center; justify-content: center; gap: 6px;
        white-space: nowrap; cursor: pointer;
    }
    #pit-users-page .pu-btn:hover { background: var(--primary-dark); color: #fff; }
    #pit-users-page .pu-btn-secondary { background: #fff; border-color: var(--pu-border); color: var(--pu-muted); }
    #pit-users-page .pu-btn-secondary:hover { background: var(--surface-soft); color: var(--pu-ink); border-color: var(--border-strong); }
    #pit-users-page .pu-card-title { display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 8px; padding: 19px 20px 15px; }
    #pit-users-page .pu-card-title h2 { margin: 0; font-size: 16px; font-weight: 700; letter-spacing: -.25px; }
    #pit-users-page .pu-count { font-size: 12px; font-weight: 600; color: var(--pu-muted); }
    #pit-users-page .pu-scroll { width: 100%; overflow-x: auto; overscroll-behavior-x: contain; }
    #pit-users-page .pu-table { border-collapse: collapse; table-layout: fixed; width: 100%; min-width: 760px; margin: 0; }
    #pit-users-page .pu-table th { padding: 11px 20px; text-align: left; color: #52645a; background: var(--surface-soft); font-size: 12px; font-weight: 700; letter-spacing: .25px; border-top: 1px solid var(--pu-border); }
    #pit-users-page .pu-table td { padding: 15px 20px; border-bottom: 1px solid var(--pu-border); font-size: 13px; vertical-align: middle; overflow-wrap: anywhere; line-height: 1.45; }
    #pit-users-page .pu-table tbody tr:last-child td { border-bottom: 0; }
    #pit-users-page .pu-table tbody tr:hover { background: #fbfcfa; }
    #pit-users-page .pu-person { display: flex; gap: 11px; align-items: center; min-width: 0; }
    #pit-users-page .pu-avatar { display: grid; place-items: center; flex: 0 0 36px; width: 36px; height: 36px; background: var(--pu-soft); color: var(--primary-dark); border-radius: 50%; font-size: 12px; font-weight: 750; }
    #pit-users-page .pu-person-copy { min-width: 0; }
    #pit-users-page .pu-person-name { font-weight: 650; color: var(--pu-ink); display: block; }
    #pit-users-page .pu-email, #pit-users-page .pu-unit-code { display: block; font-size: 12px; color: var(--pu-muted); margin-top: 3px; }
    #pit-users-page .pu-role { border-radius: 6px; padding: 4px 8px; background: #f0f3ee; color: #52645a; font-size: 11px; font-weight: 600; display: inline-block; overflow-wrap: anywhere; }
    #pit-users-page .pu-role-admin { background: var(--pu-soft); color: var(--primary-dark); }
    #pit-users-page .pu-unit { color: var(--pu-ink); font-weight: 550; }
    #pit-users-page .pu-status { display: inline-flex; align-items: center; gap: 6px; padding: 4px 9px; border-radius: 999px; font-weight: 600; font-size: 11px; white-space: nowrap; }
    #pit-users-page .pu-status-on { background: var(--primary-soft); color: var(--primary-dark); }
    #pit-users-page .pu-status-off { background: #eef0ec; color: #69716a; }
    #pit-users-page .pu-status-dot { display: inline-block; background: currentColor; width: 6px; height: 6px; border-radius: 50%; }
    #pit-users-page .pu-empty { text-align: center; padding: 45px 16px; color: var(--pu-muted); }
    #pit-users-page .pu-empty strong { display: block; color: var(--pu-ink); margin-bottom: 4px; font-size: 14px; }
    #pit-users-page .pu-empty p { font-size: 13px; margin: 0; }
    #pit-users-page .pu-foot { border-top: 1px solid var(--pu-border); display: flex; align-items: center; justify-content: space-between; flex-wrap: wrap; gap: 12px; padding: 15px 20px; }
    #pit-users-page .pu-foot-count { color: var(--pu-muted); font-size: 12px; }
    #pit-users-page .pu-pager { display: flex; align-items: center; gap: 5px; }
    #pit-users-page .pu-page-link { display: inline-flex; align-items: center; justify-content: center; min-width: 32px; height: 32px; border: 1px solid var(--pu-border); border-radius: 7px; padding: 0 8px; text-decoration: none; font-size: 12px; color: var(--pu-ink); background: #fff; }
    #pit-users-page .pu-page-link:hover { background: var(--surface-soft); }
    #pit-users-page .pu-page-current { background: var(--pu-primary); color: #fff; border-color: var(--pu-primary); }
    #pit-users-page .pu-page-current:hover { background: var(--pu-primary); }
    #pit-users-page .pu-disabled { opacity: .45; }
    #pit-users-page .pu-disabled:hover { background: white; }
    #pit-users-page .pu-icon { width: 16px; height: 16px; display: block; flex: 0 0 16px; }
    #pit-users-page .pu-empty-icon { color: var(--focus); width: 25px; height: 25px; display: block; margin: 0 auto 10px; }
    #pit-users-page .pu-page-link:focus-visible, #pit-users-page .pu-btn:focus-visible { outline: 2px solid var(--focus); outline-offset: 2px; }
    #pit-users-page .pu-head { display: flex; align-items: center; justify-content: space-between; flex-wrap: wrap; gap: 14px; }
    #pit-users-page .pu-head-copy { min-width: 0; }
    #pit-users-page .pu-notice { padding: 12px 16px; border: 1px solid #c9d9cb; border-radius: 9px; background: #edf5ed; color: var(--primary-dark); margin-bottom: 16px; font-size: 13px; }
    #pit-users-page .pu-table.pu-with-actions { min-width: 900px; }
    #pit-users-page .pu-action { color: var(--primary); display: inline-flex; align-items: center; gap: 5px; font-size: 12px; font-weight: 650; border: 1px solid var(--border-strong); border-radius: 7px; padding: 5px 8px; text-decoration: none; white-space: nowrap; }
    #pit-users-page .pu-action:hover { background: var(--surface-soft); color: var(--primary-dark); }
    #pit-users-page .pu-action-group { display: flex; align-items: center; gap: 6px; flex-wrap: wrap; }
    #pit-users-page .pu-action:focus-visible { outline: 2px solid var(--focus); outline-offset: 2px; }
    #pit-users-page .pu-protected { font-size: 11px; color: var(--pu-muted); }
    @media (max-width: 1160px) {
        #pit-users-page .pu-filter-grid { grid-template-columns: repeat(2, minmax(0, 1fr)); }
        #pit-users-page .pu-filter-actions { grid-column: 1 / -1; justify-content: flex-end; }
    }
    @media (max-width: 540px) {
        #pit-users-page .pu-filter-grid { grid-template-columns: minmax(0,1fr); }
        #pit-users-page .pu-filters, #pit-users-page .pu-card-title, #pit-users-page .pu-foot { padding-left: 14px; padding-right: 14px; }
        #pit-users-page .pu-filter-actions { justify-content: stretch; }
        #pit-users-page .pu-filter-actions .pu-btn { flex: 1; }
        #pit-users-page .pu-table th, #pit-users-page .pu-table td { padding-left: 14px; padding-right: 14px; }
    }
</style>
@endverbatim

<section id="pit-users-page" aria-labelledby="pu-title">
    <div class="pu-head">
        <div class="pu-head-copy">
            <h1 id="pu-title" class="pu-heading">Manajemen Akun</h1>
            <p class="pu-subtitle">Daftar pengguna, role, satuan kerja, dan status akun portal.</p>
        </div>
        @if ($puCanManage)
            <a href="{{ route('pit.admin.users.create') }}" class="pu-btn">
                <svg class="pu-icon" viewBox="0 0 24 24" width="16" height="16" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 5v14M5 12h14"/></svg>
                Tambah akun
            </a>
        @endif
    </div>
    @if (session('success'))
        <div class="pu-notice" role="status">{{ session('success') }}</div>
    @endif

    <section class="pu-card" aria-labelledby="pu-list-title">
        <form class="pu-filters" method="GET" action="{{ route('pit.admin.users.index') }}" aria-label="Filter pengguna">
            <div class="pu-filter-grid">
                <div class="pu-field">
                    <label class="pu-label" for="pu-query">Cari akun</label>
                    <div class="pu-search">
                        <svg class="pu-search-icon" viewBox="0 0 24 24" width="16" height="16" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="11" cy="11" r="7"/><path d="m20 20-4-4"/></svg>
                        <input class="pu-control" id="pu-query" type="search" name="search" value="{{ $filters['search'] ?? '' }}" placeholder="Nama atau email" maxlength="100">
                    </div>
                </div>
                <div class="pu-field">
                    <label class="pu-label" for="pu-role">Role</label>
                    <select class="pu-control" id="pu-role" name="role_id">
                        <option value="">Semua role</option>
                        @foreach ($roles as $role)
                            <option value="{{ $role->id }}" @selected((string) ($filters['role_id'] ?? '') === (string) $role->id)>{{ $role->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="pu-field">
                    <label class="pu-label" for="pu-unit">Satuan kerja</label>
                    <select class="pu-control" id="pu-unit" name="work_unit_id">
                        <option value="">Semua satker</option>
                        @foreach ($workUnits as $unit)
                            <option value="{{ $unit->id }}" @selected((string) ($filters['work_unit_id'] ?? '') === (string) $unit->id)>{{ $unit->short_name ?: $unit->name }} ({{ $unit->code }})</option>
                        @endforeach
                    </select>
                </div>
                <div class="pu-field">
                    <label class="pu-label" for="pu-status">Status akun</label>
                    <select class="pu-control" id="pu-status" name="status">
                        <option value="">Semua status</option>
                        <option value="active" @selected(($filters['status'] ?? '') === 'active')>Aktif</option>
                        <option value="inactive" @selected(($filters['status'] ?? '') === 'inactive')>Tidak aktif</option>
                    </select>
                </div>
                <div class="pu-filter-actions">
                    <button type="submit" class="pu-btn">Terapkan</button>
                    <a href="{{ route('pit.admin.users.index') }}" class="pu-btn pu-btn-secondary">Reset</a>
                </div>
            </div>
        </form>

        <div class="pu-card-title">
            <h2 id="pu-list-title">Daftar akun</h2>
            <span class="pu-count">{{ number_format($users->total(), 0, ',', '.') }} akun ditemukan</span>
        </div>

        @if ($users->isEmpty())
            <div class="pu-empty">
                <svg class="pu-empty-icon" viewBox="0 0 24 24" width="25" height="25" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="8" r="4"/><path d="M4 21v-2a5 5 0 0 1 5-5h6a5 5 0 0 1 5 5v2"/></svg>
                <strong>Tidak ada akun ditemukan</strong>
                <p>Coba ubah kata kunci atau reset filter.</p>
            </div>
        @else
            <div class="pu-scroll" tabindex="0" role="region" aria-label="Tabel daftar akun">
                <table class="pu-table {{ $puCanManage ? 'pu-with-actions' : '' }}">
                    @if ($puCanManage)
                        <colgroup><col style="width:26%"><col style="width:13%"><col style="width:26%"><col style="width:14%"><col style="width:21%"></colgroup>
                    @else
                        <colgroup><col style="width:33%"><col style="width:18%"><col style="width:33%"><col style="width:16%"></colgroup>
                    @endif
                    <thead><tr>
                        <th scope="col">Pengguna</th>
                        <th scope="col">Role</th>
                        <th scope="col">Satuan kerja</th>
                        <th scope="col">Status akun</th>
                        @if ($puCanManage)<th scope="col">Aksi</th>@endif
                    </tr></thead>
                    <tbody>
                        @foreach ($users as $user)
                            @php
                                $initials = collect(preg_split('/\s+/u', trim($user->name), -1, PREG_SPLIT_NO_EMPTY) ?: [])
                                    ->take(2)->map(fn ($part) => mb_strtoupper(mb_substr($part, 0, 1)))->implode('') ?: 'U';
                            @endphp
                            <tr>
                                <td>
                                    <div class="pu-person">
                                        <span class="pu-avatar" aria-hidden="true">{{ $initials }}</span>
                                        <div class="pu-person-copy">
                                            <span class="pu-person-name">{{ $user->name }}</span>
                                            <span class="pu-email">{{ $user->email }}</span>
                                        </div>
                                    </div>
                                </td>
                                <td><span class="pu-role {{ $user->role?->slug === 'super_admin' ? 'pu-role-admin' : '' }}">{{ $user->role?->name ?? 'Belum ditetapkan' }}</span></td>
                                <td>
                                    <span class="pu-unit">{{ $user->workUnit?->short_name ?: ($user->workUnit?->name ?? 'Belum ditetapkan') }}</span>
                                    @if ($user->workUnit)
                                        <span class="pu-unit-code">{{ $user->workUnit->code }}</span>
                                    @endif
                                </td>
                                <td><span class="pu-status {{ $user->is_active ? 'pu-status-on' : 'pu-status-off' }}"><span class="pu-status-dot" aria-hidden="true"></span>{{ $user->is_active ? 'Aktif' : 'Tidak aktif' }}</span></td>
                                @if ($puCanManage)
                                    <td>
                                        @if ($user->role?->is_system || $user->role?->slug === 'super_admin' || (string) $user->id === (string) auth('web')->id())
                                            <span class="pu-protected">Dilindungi</span>
                                        @else
                                            <div class="pu-action-group">
                                            <a class="pu-action" href="{{ route('pit.admin.users.edit', $user) }}" aria-label="Edit akun {{ $user->name }}">
                                                <svg class="pu-icon" viewBox="0 0 24 24" width="16" height="16" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m15 5 4 4M4 20l4.5-1 11-11a2.8 2.8 0 0 0-4-4l-11 11L4 20Z"/></svg>
                                                Edit
                                            </a>
                                            <a class="pu-action" href="{{ route('pit.admin.users.access', $user) }}" aria-label="Kelola akses akun {{ $user->name }}">
                                                <svg class="pu-icon" viewBox="0 0 24 24" width="16" height="16" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 22s8-4 8-11V5l-8-3-8 3v6c0 7 8 11 8 11Z"/><path d="m9 12 2 2 4-4"/></svg>
                                                Kelola akses
                                            </a>
                                            </div>
                                        @endif
                                    </td>
                                @endif
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif

        <div class="pu-foot">
            <span class="pu-foot-count">Menampilkan {{ $users->firstItem() ?? 0 }}–{{ $users->lastItem() ?? 0 }} dari {{ number_format($users->total(), 0, ',', '.') }} akun</span>
            @if ($users->hasPages())
                <nav class="pu-pager" aria-label="Halaman daftar akun">
                    @if ($users->onFirstPage())
                        <span class="pu-page-link pu-disabled" aria-disabled="true">Sebelumnya</span>
                    @else
                        <a class="pu-page-link" href="{{ $users->previousPageUrl() }}">Sebelumnya</a>
                    @endif
                    <span class="pu-page-link pu-page-current" aria-current="page">{{ $users->currentPage() }} / {{ $users->lastPage() }}</span>
                    @if ($users->hasMorePages())
                        <a class="pu-page-link" href="{{ $users->nextPageUrl() }}">Berikutnya</a>
                    @else
                        <span class="pu-page-link pu-disabled" aria-disabled="true">Berikutnya</span>
                    @endif
                </nav>
            @endif
        </div>
    </section>
</section>
@endsection
