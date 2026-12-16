@extends('pit.layouts.app')

@section('content')
@php
    $isEdit = $managedWorkUnit !== null;
    $wfTypes = ['pusat' => 'Pusat', 'sentra_terpadu' => 'Sentra Terpadu', 'sentra' => 'Sentra'];
    $safeOld = static function (string $key, $default = ''): string {
        $value = old($key, $default);
        return is_string($value) || is_int($value) ? (string) $value : '';
    };
@endphp
@verbatim
<style>
    #pit-work-unit-form {
        --wf-ink: var(--ink);
        --wf-muted: var(--muted);
        --wf-border: var(--border);
        --wf-primary: var(--primary);
        --wf-soft: var(--primary-soft);
        color: var(--wf-ink);
        min-width: 0;
        max-width: 100%;
    }
    #pit-work-unit-form *, #pit-work-unit-form *::before, #pit-work-unit-form *::after { box-sizing: border-box; }
    #pit-work-unit-form .wf-wrap { max-width: 860px; }
    #pit-work-unit-form .wf-back { display: inline-flex; align-items: center; gap: 6px; color: var(--wf-muted); text-decoration: none; font-size: 13px; font-weight: 600; margin-bottom: 14px; }
    #pit-work-unit-form .wf-back:hover { color: var(--wf-primary); }
    #pit-work-unit-form .wf-heading { margin: 0 0 7px; font-size: clamp(24px, 3vw, 26px); line-height: 1.2; letter-spacing: -.45px; font-weight: 650; }
    #pit-work-unit-form .wf-subtitle { color: var(--wf-muted); font-size: 14px; line-height: 1.5; margin: 0 0 24px; }
    #pit-work-unit-form .wf-card { background: #fff; border: 1px solid var(--wf-border); border-radius: var(--radius); overflow: hidden; min-width: 0; box-shadow: var(--shadow); }
    #pit-work-unit-form .wf-section { padding: 24px; border-bottom: 1px solid var(--wf-border); }
    #pit-work-unit-form .wf-section-heading { display: flex; gap: 11px; align-items: center; margin-bottom: 18px; }
    #pit-work-unit-form .wf-section-icon { display: grid; place-items: center; width: 36px; height: 36px; border-radius: 9px; flex: 0 0 36px; background: var(--wf-soft); color: var(--wf-primary); }
    #pit-work-unit-form .wf-section-heading h2 { margin: 0; font-size: 15px; font-weight: 700; letter-spacing: -.15px; }
    #pit-work-unit-form .wf-grid { display: grid; grid-template-columns: repeat(2,minmax(0,1fr)); gap: 18px; }
    #pit-work-unit-form .wf-field { min-width: 0; }
    #pit-work-unit-form .wf-label { display: block; margin-bottom: 7px; font-weight: 600; font-size: 13px; }
    #pit-work-unit-form .wf-required { color: var(--danger); }
    #pit-work-unit-form .wf-control { width: 100%; min-width: 0; background: white; border: 1px solid var(--border-strong); border-radius: 8px; min-height: 44px; padding: 10px 12px; color: var(--wf-ink); font: inherit; font-size: 14px; }
    #pit-work-unit-form .wf-control:focus { outline: 2px solid var(--focus); outline-offset: 1px; border-color: var(--wf-primary); }
    #pit-work-unit-form .wf-control[aria-invalid="true"] { border-color: var(--danger); }
    #pit-work-unit-form .wf-help { font-size: 12px; line-height: 1.5; color: var(--wf-muted); margin: 7px 0 0; }
    #pit-work-unit-form .wf-error { color: var(--danger); margin: 6px 0 0; font-size: 12px; line-height: 1.4; }
    #pit-work-unit-form .wf-alert { margin: 0 0 16px; border-radius: 9px; padding: 12px 16px; background: var(--danger-soft); color: #992d34; border: 1px solid #ead4d7; font-size: 13px; }
    #pit-work-unit-form .wf-alert ul { margin: 6px 0 0; padding-left: 18px; }
    #pit-work-unit-form .wf-info { margin-top: 17px; background: var(--surface-soft); border: 1px solid var(--wf-border); border-radius: 8px; padding: 12px; display: flex; gap: 9px; color: #52645a; font-size: 12px; line-height: 1.5; align-items: flex-start; }
    #pit-work-unit-form .wf-icon { width: 18px; height: 18px; flex: 0 0 18px; display: block; }
    #pit-work-unit-form .wf-actions { display: flex; align-items: center; justify-content: space-between; flex-wrap: wrap; gap: 12px; padding: 17px 24px; }
    #pit-work-unit-form .wf-actions-buttons { display: flex; align-items: center; gap: 9px; }
    #pit-work-unit-form .wf-btn { height: 40px; padding: 0 14px; display: inline-flex; justify-content: center; align-items: center; gap: 7px; white-space: nowrap; color: white; background: var(--wf-primary); border: 1px solid var(--wf-primary); border-radius: 8px; font: inherit; font-size: 13px; font-weight: 650; text-decoration: none; cursor: pointer; }
    #pit-work-unit-form .wf-btn:hover { background: var(--primary-dark); color: white; }
    #pit-work-unit-form .wf-btn-secondary { background: #fff; color: #52645a; border-color: var(--wf-border); }
    #pit-work-unit-form .wf-btn-secondary:hover { background: var(--surface-soft); color: var(--wf-ink); }
    #pit-work-unit-form .wf-footnote { font-size: 12px; color: var(--wf-muted); }
    #pit-work-unit-form .wf-back:focus-visible, #pit-work-unit-form .wf-btn:focus-visible { outline: 2px solid var(--focus); outline-offset: 2px; }
    @media (max-width: 640px) {
        #pit-work-unit-form .wf-grid { grid-template-columns: minmax(0,1fr); gap: 14px; }
        #pit-work-unit-form .wf-section, #pit-work-unit-form .wf-actions { padding: 18px; }
        #pit-work-unit-form .wf-actions-buttons { width: 100%; }
        #pit-work-unit-form .wf-actions-buttons .wf-btn { flex: 1; }
    }
    #pit-work-unit-form .wf-full { grid-column: 1 / -1; }
    #pit-work-unit-form .wf-control[readonly] { background: var(--surface-soft); color: #52645a; }
    #pit-work-unit-form .wf-status { display: inline-flex; align-items: center; gap: 6px; border-radius: 999px; padding: 4px 9px; font-weight: 600; font-size: 12px; }
    #pit-work-unit-form .wf-status-on { color: var(--primary-dark); background: var(--primary-soft); }
    #pit-work-unit-form .wf-status-off { color: #69716a; background: #eef0ec; }
    #pit-work-unit-form .wf-status-head { display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 12px; margin-bottom: 14px; }
    #pit-work-unit-form .wf-status-head .wf-section-heading { margin: 0; }
    #pit-work-unit-form .wf-status-card { margin-top: 16px; }
    #pit-work-unit-form .wf-confirm { display: flex; align-items: flex-start; gap: 9px; color: var(--wf-muted); font-size: 12px; flex: 1 1 200px; }
    #pit-work-unit-form .wf-confirm input { width: 16px; height: 16px; flex: 0 0 16px; margin: 2px 0 0; accent-color: var(--wf-primary); }
    #pit-work-unit-form .wf-btn-danger { color: var(--danger); background: var(--danger-soft); border-color: #edd3d6; }
    #pit-work-unit-form .wf-btn-danger:hover { color: #992d34; background: #f7dadb; }
</style>
@endverbatim

<section id="pit-work-unit-form" aria-labelledby="wf-title">
    <div class="wf-wrap">
        <a class="wf-back" href="{{ route('pit.admin.work-units.index') }}">
            <svg class="wf-icon" viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m12 19-7-7 7-7M5 12h14"/></svg>
            Manajemen Satuan Kerja
        </a>
        <h1 id="wf-title" class="wf-heading">{{ $isEdit ? 'Edit satker' : 'Tambah satker' }}</h1>
        <p class="wf-subtitle">{{ $isEdit ? 'Perbarui informasi satuan kerja.' : 'Daftarkan satuan kerja baru agar tersedia untuk penempatan pengguna.' }}</p>

        @if (session('success'))
            <div class="wf-info" role="status" style="margin:0 0 16px">{{ session('success') }}</div>
        @endif
        @if ($errors->any())
            <div class="wf-alert" role="alert" id="wf-errors">
                <strong>Data belum dapat disimpan.</strong>
                <ul>@foreach ($errors->all() as $message)<li>{{ $message }}</li>@endforeach</ul>
            </div>
        @endif
        <form class="wf-card" method="POST" action="{{ $isEdit ? route('pit.admin.work-units.update', $managedWorkUnit) : route('pit.admin.work-units.store') }}">
            @csrf
            @if ($isEdit) @method('PUT') @endif
            <section class="wf-section" aria-labelledby="wf-identity-title">
                <div class="wf-section-heading">
                    <span class="wf-section-icon"><svg class="wf-icon" viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="4" y="3" width="16" height="18" rx="2"/><path d="M9 21v-5h6v5M8 7h1M15 7h1M8 11h1M15 11h1"/></svg></span>
                    <h2 id="wf-identity-title">Identitas satuan kerja</h2>
                </div>
                <div class="wf-grid">
                    <div class="wf-field">
                        <label class="wf-label" for="wf-code">Kode satker <span class="wf-required">*</span></label>
                        @if ($isEdit)
                            <input class="wf-control" id="wf-code" type="text" value="{{ $managedWorkUnit->code }}" readonly>
                            <p class="wf-help">Kode satker merupakan identitas tetap.</p>
                        @else
                            <input class="wf-control" id="wf-code" name="code" type="text" value="{{ $safeOld('code') }}" required maxlength="30" placeholder="Contoh: 690590" autocomplete="off" @error('code') aria-invalid="true" aria-describedby="wf-errors" @enderror>
                            <p class="wf-help">Gunakan kode resmi satuan kerja.</p>
                        @endif
                    </div>
                    <div class="wf-field">
                        <label class="wf-label" for="wf-type">Jenis satker <span class="wf-required">*</span></label>
                        <select class="wf-control" id="wf-type" name="type" required @error('type') aria-invalid="true" aria-describedby="wf-errors" @enderror>
                            <option value="">Pilih jenis satker</option>
                            @foreach ($wfTypes as $type => $label)
                                <option value="{{ $type }}" @selected($safeOld('type', $managedWorkUnit?->type) === $type)>{{ $label }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="wf-field wf-full">
                        <label class="wf-label" for="wf-name">Nama lengkap satker <span class="wf-required">*</span></label>
                        <input class="wf-control" id="wf-name" name="name" type="text" value="{{ $safeOld('name', $managedWorkUnit?->name) }}" required maxlength="255" placeholder="Nama resmi satuan kerja" @error('name') aria-invalid="true" aria-describedby="wf-errors" @enderror>
                    </div>
                    <div class="wf-field wf-full">
                        <label class="wf-label" for="wf-short-name">Nama singkat</label>
                        <input class="wf-control" id="wf-short-name" name="short_name" type="text" value="{{ $safeOld('short_name', $managedWorkUnit?->short_name) }}" maxlength="255" placeholder="Nama singkat yang digunakan di portal" @error('short_name') aria-invalid="true" aria-describedby="wf-errors" @enderror>
                    </div>
                </div>
                @if (!$isEdit)
                    <div class="wf-info">
                        <svg class="wf-icon" viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="12" r="9"/><path d="M12 11v5M12 8h.01"/></svg>
                        <span>Satker baru disimpan dengan status aktif dan dapat dipilih saat melakukan penempatan akun.</span>
                    </div>
                @endif
            </section>
            <div class="wf-actions">
                <span class="wf-footnote">* Wajib diisi</span>
                <div class="wf-actions-buttons">
                    <a class="wf-btn wf-btn-secondary" href="{{ route('pit.admin.work-units.index') }}">Batal</a>
                    <button class="wf-btn" type="submit">{{ $isEdit ? 'Simpan perubahan' : 'Simpan satker' }}</button>
                </div>
            </div>
        </form>

        @if ($isEdit)
            <section class="wf-card wf-status-card" aria-labelledby="wf-status-title">
                <div class="wf-section">
                    <div class="wf-status-head">
                        <div class="wf-section-heading">
                            <span class="wf-section-icon"><svg class="wf-icon" viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M18.36 6.64a9 9 0 1 1-12.72 0M12 2v10"/></svg></span>
                            <h2 id="wf-status-title">Status satker</h2>
                        </div>
                        <span class="wf-status {{ $managedWorkUnit->is_active ? 'wf-status-on' : 'wf-status-off' }}">{{ $managedWorkUnit->is_active ? 'Aktif' : 'Tidak aktif' }}</span>
                    </div>
                    <p class="wf-help">{{ number_format($managedWorkUnit->users_count,0,',','.') }} akun terhubung dengan satuan kerja ini.</p>
                    @if ($managedWorkUnit->is_active && $managedWorkUnit->users_count > 0)
                        <div class="wf-info">Satker belum dapat dinonaktifkan. Pindahkan seluruh akun yang terhubung terlebih dahulu melalui Manajemen Akun.</div>
                    @else
                        <p class="wf-help">{{ $managedWorkUnit->is_active ? 'Satker nonaktif tidak dapat dipilih untuk penempatan akun baru.' : 'Aktifkan kembali agar satker tersedia untuk penempatan akun.' }}</p>
                    @endif
                </div>
                @if (!$managedWorkUnit->is_active || (int) $managedWorkUnit->users_count === 0)
                    <form class="wf-actions" method="POST" action="{{ route('pit.admin.work-units.status', $managedWorkUnit) }}">
                        @csrf
                        @method('PATCH')
                        <input type="hidden" name="is_active" value="{{ $managedWorkUnit->is_active ? '0' : '1' }}">
                        <input type="hidden" name="expected_active" value="{{ $managedWorkUnit->is_active ? '1' : '0' }}">
                        <label class="wf-confirm" for="wf-status-confirm"><input id="wf-status-confirm" type="checkbox" name="confirm_status" value="1" required><span>Saya menyetujui perubahan status satker ini.</span></label>
                        <button class="wf-btn {{ $managedWorkUnit->is_active ? 'wf-btn-danger' : '' }}" type="submit">{{ $managedWorkUnit->is_active ? 'Nonaktifkan satker' : 'Aktifkan satker' }}</button>
                    </form>
                @endif
            </section>
        @endif
    </div>
</section>
@endsection
