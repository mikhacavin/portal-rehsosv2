@extends('pit.layouts.app')

@section('content')
@php
    $isActive = (bool) $managedUser->is_active;
    $hasAssignment = $managedUser->role && $managedUser->role->is_active
        && !$managedUser->role->is_system && $managedUser->role->slug !== 'super_admin'
        && $managedUser->workUnit && $managedUser->workUnit->is_active;
    $initials = collect(preg_split('/\s+/u', trim($managedUser->name), -1, PREG_SPLIT_NO_EMPTY) ?: [])
        ->take(2)->map(fn ($part) => mb_strtoupper(mb_substr($part, 0, 1)))->implode('') ?: 'U';
@endphp

@verbatim
<style>
    #pit-user-access {
        --pa-ink: var(--ink); --pa-muted: var(--muted); --pa-border: var(--border);
        --pa-primary: var(--primary); --pa-soft: var(--primary-soft); --pa-danger: var(--danger);
        color: var(--pa-ink); min-width: 0; max-width: 100%;
    }
    #pit-user-access *, #pit-user-access *::before, #pit-user-access *::after { box-sizing: border-box; }
    #pit-user-access .pa-wrap { max-width: 860px; }
    #pit-user-access .pa-back { display: inline-flex; align-items: center; gap: 6px; color: var(--pa-muted); text-decoration: none; font-size: 13px; font-weight: 600; margin-bottom: 14px; }
    #pit-user-access .pa-back:hover { color: var(--pa-primary); }
    #pit-user-access .pa-heading { margin: 0 0 7px; font-size: clamp(24px, 3vw, 26px); font-weight: 650; line-height: 1.2; letter-spacing: -.45px; }
    #pit-user-access .pa-subtitle { color: var(--pa-muted); font-size: 14px; margin: 0 0 24px; }
    #pit-user-access .pa-card { background: white; border: 1px solid var(--pa-border); border-radius: var(--radius); overflow: hidden; min-width: 0; box-shadow: var(--shadow); margin-bottom: 16px; }
    #pit-user-access .pa-identity { display: flex; align-items: center; gap: 13px; padding: 20px 24px; flex-wrap: wrap; }
    #pit-user-access .pa-avatar { width: 48px; height: 48px; flex: 0 0 48px; display: grid; place-items: center; color: var(--primary-dark); background: var(--pa-soft); border-radius: 50%; font-weight: 750; font-size: 17px; }
    #pit-user-access .pa-identity-copy { flex: 1; min-width: 150px; overflow-wrap: anywhere; }
    #pit-user-access .pa-name { font-weight: 700; font-size: 16px; }
    #pit-user-access .pa-email { color: var(--pa-muted); font-size: 13px; margin-top: 2px; }
    #pit-user-access .pa-status { display: inline-flex; align-items: center; gap: 6px; font-size: 12px; font-weight: 650; border-radius: 999px; padding: 5px 10px; white-space: nowrap; }
    #pit-user-access .pa-status-on { background: var(--pa-soft); color: var(--primary-dark); }
    #pit-user-access .pa-status-off { background: #eef0ec; color: #69716a; }
    #pit-user-access .pa-dot { width: 6px; height: 6px; background: currentColor; border-radius: 50%; }
    #pit-user-access .pa-details { margin: 0; padding: 16px 24px; border-top: 1px solid var(--pa-border); display: grid; grid-template-columns: repeat(2,minmax(0,1fr)); gap: 14px; }
    #pit-user-access .pa-details dt { font-size: 12px; color: var(--pa-muted); margin-bottom: 4px; }
    #pit-user-access .pa-details dd { margin: 0; font-weight: 600; font-size: 13px; overflow-wrap: anywhere; }
    #pit-user-access .pa-section { padding: 22px 24px; }
    #pit-user-access .pa-section-head { display: flex; align-items: center; gap: 11px; margin-bottom: 16px; }
    #pit-user-access .pa-icon { width: 18px; height: 18px; flex: 0 0 18px; display: block; }
    #pit-user-access .pa-icon-box { width: 36px; height: 36px; border-radius: 9px; display: grid; place-items: center; background: var(--pa-soft); color: var(--pa-primary); flex: 0 0 36px; }
    #pit-user-access .pa-section-head h2 { margin: 0; font-size: 15px; font-weight: 700; letter-spacing: -.15px; }
    #pit-user-access .pa-text { font-size: 13px; color: var(--pa-muted); line-height: 1.55; margin: 0 0 16px; }
    #pit-user-access .pa-form-actions { display: flex; align-items: center; justify-content: space-between; flex-wrap: wrap; gap: 14px; padding: 16px 24px; border-top: 1px solid var(--pa-border); }
    #pit-user-access .pa-confirm { display: flex; align-items: flex-start; gap: 9px; font-size: 12px; color: var(--pa-muted); flex: 1 1 240px; cursor: pointer; }
    #pit-user-access .pa-confirm input { width: 16px; height: 16px; flex: 0 0 16px; margin: 2px 0 0; accent-color: var(--pa-primary); }
    #pit-user-access .pa-btn { height: 40px; border: 1px solid var(--pa-primary); border-radius: 8px; padding: 0 14px; font: inherit; font-size: 13px; font-weight: 650; text-decoration: none; white-space: nowrap; display: inline-flex; align-items: center; justify-content: center; gap: 7px; color: #fff; background: var(--pa-primary); cursor: pointer; }
    #pit-user-access .pa-btn:hover { background: var(--primary-dark); color: white; }
    #pit-user-access .pa-btn-danger { border-color: #edd3d6; background: var(--danger-soft); color: var(--pa-danger); }
    #pit-user-access .pa-btn-danger:hover { background: #f7dadb; color: #992d34; }
    #pit-user-access .pa-btn-secondary { background: #fff; color: var(--pa-primary); border-color: var(--pa-border); }
    #pit-user-access .pa-btn-secondary:hover { background: var(--surface-soft); color: var(--primary-dark); }
    #pit-user-access .pa-grid { display: grid; grid-template-columns: repeat(2,minmax(0,1fr)); gap: 18px; }
    #pit-user-access .pa-label { display: block; font-size: 13px; font-weight: 600; margin-bottom: 7px; }
    #pit-user-access .pa-required { color: var(--pa-danger); }
    #pit-user-access .pa-control { min-width: 0; width: 100%; min-height: 44px; padding: 10px 12px; border: 1px solid var(--border-strong); border-radius: 8px; font: inherit; font-size: 14px; color: var(--pa-ink); background: white; }
    #pit-user-access .pa-control[aria-invalid="true"] { border-color: var(--pa-danger); }
    #pit-user-access .pa-help { color: var(--pa-muted); font-size: 12px; margin: 7px 0 0; line-height: 1.5; }
    #pit-user-access .pa-info { background: var(--surface-soft); border: 1px solid var(--pa-border); border-radius: 8px; padding: 12px; display: flex; align-items: flex-start; gap: 9px; color: #52645a; font-size: 12px; line-height: 1.5; }
    #pit-user-access .pa-alert { margin-bottom: 16px; border: 1px solid #ead4d7; border-radius: 9px; background: var(--danger-soft); color: #992d34; padding: 12px 16px; font-size: 13px; }
    #pit-user-access .pa-alert ul { padding-left: 18px; margin: 6px 0 0; }
    #pit-user-access .pa-success { padding: 12px 16px; border: 1px solid #c9d9cb; border-radius: 9px; background: #edf5ed; color: var(--primary-dark); margin-bottom: 16px; font-size: 13px; }
    #pit-user-access .pa-control:focus-visible, #pit-user-access .pa-btn:focus-visible, #pit-user-access .pa-back:focus-visible, #pit-user-access .pa-confirm input:focus-visible { outline: 2px solid var(--focus); outline-offset: 2px; }
    @media (max-width: 640px) {
        #pit-user-access .pa-details, #pit-user-access .pa-grid { grid-template-columns: minmax(0,1fr); }
        #pit-user-access .pa-section, #pit-user-access .pa-identity, #pit-user-access .pa-details, #pit-user-access .pa-form-actions { padding: 18px; }
        #pit-user-access .pa-form-actions .pa-btn { width: 100%; }
    }
</style>
@endverbatim

<section id="pit-user-access" aria-labelledby="pa-title">
    <div class="pa-wrap">
        <a class="pa-back" href="{{ route('pit.admin.users.index') }}">
            <svg class="pa-icon" viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m12 19-7-7 7-7M5 12h14"/></svg>
            Manajemen Akun
        </a>
        <h1 class="pa-heading" id="pa-title">Kelola akses akun</h1>
        <p class="pa-subtitle">Atur status login dan kata sandi pengguna.</p>

        @if (session('success'))
            <div class="pa-success" role="status">{{ session('success') }}</div>
        @endif
        @if ($errors->any())
            <div class="pa-alert" id="pa-errors" role="alert">
                <strong>Perubahan belum dapat disimpan.</strong>
                <ul>
                    @foreach ($errors->all() as $message)
                        <li>{{ $message }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <section class="pa-card" aria-label="Identitas akun">
            <div class="pa-identity">
                <span class="pa-avatar" aria-hidden="true">{{ $initials }}</span>
                <div class="pa-identity-copy">
                    <div class="pa-name">{{ $managedUser->name }}</div>
                    <div class="pa-email">{{ $managedUser->email }}</div>
                </div>
                <span class="pa-status {{ $isActive ? 'pa-status-on' : 'pa-status-off' }}"><span class="pa-dot" aria-hidden="true"></span>{{ $isActive ? 'Aktif' : 'Tidak aktif' }}</span>
            </div>
            <dl class="pa-details">
                <div><dt>Role</dt><dd>{{ $managedUser->role?->name ?? 'Belum ditetapkan' }}</dd></div>
                <div><dt>Satuan kerja</dt><dd>{{ $managedUser->workUnit?->short_name ?: ($managedUser->workUnit?->name ?? 'Belum ditetapkan') }}@if ($managedUser->workUnit) ({{ $managedUser->workUnit->code }})@endif</dd></div>
            </dl>
        </section>

        <section class="pa-card" aria-labelledby="pa-status-title">
            @if (!$isActive && !$hasAssignment)
                <div class="pa-section">
                    <div class="pa-section-head">
                        <span class="pa-icon-box"><svg class="pa-icon" viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="12" r="9"/><path d="M12 3v9"/></svg></span>
                        <h2 id="pa-status-title">Status akun</h2>
                    </div>
                    <div class="pa-info"><svg class="pa-icon" viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="12" r="9"/><path d="M12 11v5M12 8h.01"/></svg><span>Akun belum dapat diaktifkan. Tetapkan role dan satuan kerja yang aktif melalui Edit akun.</span></div>
                </div>
                <div class="pa-form-actions"><a class="pa-btn pa-btn-secondary" href="{{ route('pit.admin.users.edit', $managedUser) }}">Edit akun</a></div>
            @else
                <form method="POST" action="{{ route('pit.admin.users.status', $managedUser) }}">
                    @csrf
                    @method('PATCH')
                    <input type="hidden" name="is_active" value="{{ $isActive ? '0' : '1' }}">
                    <input type="hidden" name="expected_active" value="{{ $isActive ? '1' : '0' }}">
                    <div class="pa-section">
                        <div class="pa-section-head">
                            <span class="pa-icon-box"><svg class="pa-icon" viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M18.36 6.64a9 9 0 1 1-12.72 0M12 2v10"/></svg></span>
                            <h2 id="pa-status-title">Status akun</h2>
                        </div>
                        <p class="pa-text">{{ $isActive ? 'Nonaktifkan akun untuk menghentikan akses pengguna ke portal. Data akun dan penempatan tetap tersimpan.' : 'Aktifkan akun agar pengguna dapat masuk ke portal dengan hak akses sesuai role yang ditetapkan.' }}</p>
                        @if ($isActive && !$hasAssignment)
                            <div class="pa-info">Status akun aktif, tetapi role atau satuan kerjanya belum valid. Akses login tetap tidak diberikan.</div>
                        @endif
                    </div>
                    <div class="pa-form-actions">
                        <label class="pa-confirm" for="pa-confirm-status"><input id="pa-confirm-status" name="confirm_status" value="1" type="checkbox" required><span>Saya menyetujui perubahan status akun ini.</span></label>
                        <button type="submit" class="pa-btn {{ $isActive ? 'pa-btn-danger' : '' }}">{{ $isActive ? 'Nonaktifkan akun' : 'Aktifkan akun' }}</button>
                    </div>
                </form>
            @endif
        </section>

        <section class="pa-card" aria-labelledby="pa-password-title">
            <form method="POST" action="{{ route('pit.admin.users.password', $managedUser) }}">
                @csrf
                @method('PUT')
                <div class="pa-section">
                    <div class="pa-section-head">
                        <span class="pa-icon-box"><svg class="pa-icon" viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="8" cy="15" r="5"/><path d="m11.5 11.5 8.5-8.5 2 2-3 3 1 1-3 3-1-1-3.5 3.5"/></svg></span>
                        <h2 id="pa-password-title">Reset kata sandi</h2>
                    </div>
                    <p class="pa-text">Tetapkan kata sandi baru. Kata sandi lama tidak akan berlaku lagi. Status akun tidak berubah.</p>
                    <div class="pa-grid">
                        <div>
                            <label class="pa-label" for="pa-password">Kata sandi baru <span class="pa-required">*</span></label>
                            <input class="pa-control" id="pa-password" name="password" type="password" required minlength="8" autocomplete="new-password" placeholder="Masukkan kata sandi baru" aria-describedby="pa-password-help{{ $errors->has('password') ? ' pa-errors' : '' }}" @error('password') aria-invalid="true" @enderror>
                            <p class="pa-help" id="pa-password-help">Minimal 8 karakter, maksimal 72 byte.</p>
                        </div>
                        <div>
                            <label class="pa-label" for="pa-password-confirm">Konfirmasi kata sandi <span class="pa-required">*</span></label>
                            <input class="pa-control" id="pa-password-confirm" name="password_confirmation" type="password" required minlength="8" autocomplete="new-password" placeholder="Ulangi kata sandi baru" @error('password_confirmation') aria-invalid="true" aria-describedby="pa-errors" @enderror>
                        </div>
                    </div>
                </div>
                <div class="pa-form-actions">
                    <label class="pa-confirm" for="pa-confirm-password"><input id="pa-confirm-password" name="confirm_password" value="1" type="checkbox" required><span>Saya menyetujui penggantian kata sandi.</span></label>
                    <button type="submit" class="pa-btn">Reset kata sandi</button>
                </div>
            </form>
        </section>
    </div>
</section>
@endsection
