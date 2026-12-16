@extends('pit.layouts.app')

@section('content')
@php
    $isEdit = $managedUser !== null;
    $safeOld = static function (string $key, $default = ''): string {
        $value = old($key, $default);
        return is_string($value) || is_int($value) ? (string) $value : '';
    };
    $roleId = $safeOld('role_id', $managedUser?->role_id);
    $unitId = $safeOld('work_unit_id', $managedUser?->work_unit_id);
@endphp
@verbatim
<style>
    #pit-user-form {
        --pf-ink: var(--ink);
        --pf-muted: var(--muted);
        --pf-border: var(--border);
        --pf-primary: var(--primary);
        --pf-soft: var(--primary-soft);
        color: var(--pf-ink);
        min-width: 0;
        max-width: 100%;
    }
    #pit-user-form *, #pit-user-form *::before, #pit-user-form *::after { box-sizing: border-box; }
    #pit-user-form .pf-wrap { max-width: 860px; }
    #pit-user-form .pf-back { display: inline-flex; align-items: center; gap: 6px; color: var(--pf-muted); text-decoration: none; font-size: 13px; font-weight: 600; margin-bottom: 14px; }
    #pit-user-form .pf-back:hover { color: var(--pf-primary); }
    #pit-user-form .pf-heading { margin: 0 0 7px; font-size: clamp(24px, 3vw, 26px); line-height: 1.2; letter-spacing: -.45px; font-weight: 650; }
    #pit-user-form .pf-subtitle { color: var(--pf-muted); font-size: 14px; line-height: 1.5; margin: 0 0 24px; }
    #pit-user-form .pf-card { background: #fff; border: 1px solid var(--pf-border); border-radius: var(--radius); overflow: hidden; min-width: 0; box-shadow: var(--shadow); }
    #pit-user-form .pf-section { padding: 24px; border-bottom: 1px solid var(--pf-border); }
    #pit-user-form .pf-section-heading { display: flex; gap: 11px; align-items: center; margin-bottom: 18px; }
    #pit-user-form .pf-section-icon { display: grid; place-items: center; width: 36px; height: 36px; border-radius: 9px; flex: 0 0 36px; background: var(--pf-soft); color: var(--pf-primary); }
    #pit-user-form .pf-section-heading h2 { margin: 0; font-size: 15px; font-weight: 700; letter-spacing: -.15px; }
    #pit-user-form .pf-grid { display: grid; grid-template-columns: repeat(2,minmax(0,1fr)); gap: 18px; }
    #pit-user-form .pf-field { min-width: 0; }
    #pit-user-form .pf-label { display: block; margin-bottom: 7px; font-weight: 600; font-size: 13px; }
    #pit-user-form .pf-required { color: var(--danger); }
    #pit-user-form .pf-control { width: 100%; min-width: 0; background: white; border: 1px solid var(--border-strong); border-radius: 8px; min-height: 44px; padding: 10px 12px; color: var(--pf-ink); font: inherit; font-size: 14px; }
    #pit-user-form .pf-control:focus { outline: 2px solid var(--focus); outline-offset: 1px; border-color: var(--pf-primary); }
    #pit-user-form .pf-control[aria-invalid="true"] { border-color: var(--danger); }
    #pit-user-form .pf-help { font-size: 12px; line-height: 1.5; color: var(--pf-muted); margin: 7px 0 0; }
    #pit-user-form .pf-error { color: var(--danger); margin: 6px 0 0; font-size: 12px; line-height: 1.4; }
    #pit-user-form .pf-alert { margin: 0 0 16px; border-radius: 9px; padding: 12px 16px; background: var(--danger-soft); color: #992d34; border: 1px solid #ead4d7; font-size: 13px; }
    #pit-user-form .pf-alert ul { margin: 6px 0 0; padding-left: 18px; }
    #pit-user-form .pf-info { margin-top: 17px; background: var(--surface-soft); border: 1px solid var(--pf-border); border-radius: 8px; padding: 12px; display: flex; gap: 9px; color: #52645a; font-size: 12px; line-height: 1.5; align-items: flex-start; }
    #pit-user-form .pf-icon { width: 18px; height: 18px; flex: 0 0 18px; display: block; }
    #pit-user-form .pf-actions { display: flex; align-items: center; justify-content: space-between; flex-wrap: wrap; gap: 12px; padding: 17px 24px; }
    #pit-user-form .pf-actions-buttons { display: flex; align-items: center; gap: 9px; }
    #pit-user-form .pf-btn { height: 40px; padding: 0 14px; display: inline-flex; justify-content: center; align-items: center; gap: 7px; white-space: nowrap; color: white; background: var(--pf-primary); border: 1px solid var(--pf-primary); border-radius: 8px; font: inherit; font-size: 13px; font-weight: 650; text-decoration: none; cursor: pointer; }
    #pit-user-form .pf-btn:hover { background: var(--primary-dark); color: white; }
    #pit-user-form .pf-btn-secondary { background: #fff; color: #52645a; border-color: var(--pf-border); }
    #pit-user-form .pf-btn-secondary:hover { background: var(--surface-soft); color: var(--pf-ink); }
    #pit-user-form .pf-footnote { font-size: 12px; color: var(--pf-muted); }
    #pit-user-form .pf-back:focus-visible, #pit-user-form .pf-btn:focus-visible { outline: 2px solid var(--focus); outline-offset: 2px; }
    @media (max-width: 640px) {
        #pit-user-form .pf-grid { grid-template-columns: minmax(0,1fr); gap: 14px; }
        #pit-user-form .pf-section, #pit-user-form .pf-actions { padding: 18px; }
        #pit-user-form .pf-actions-buttons { width: 100%; }
        #pit-user-form .pf-actions-buttons .pf-btn { flex: 1; }
    }
</style>
@endverbatim

<section id="pit-user-form" aria-labelledby="pf-title">
    <div class="pf-wrap">
        <a class="pf-back" href="{{ route('pit.admin.users.index') }}">
            <svg class="pf-icon" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m12 19-7-7 7-7M5 12h14"/></svg>
            Manajemen Akun
        </a>
        <h1 id="pf-title" class="pf-heading">{{ $isEdit ? 'Edit akun' : 'Tambah akun' }}</h1>
        <p class="pf-subtitle">{{ $isEdit ? 'Perbarui identitas dan penempatan akun pengguna.' : 'Lengkapi identitas dan hak akses pengguna baru.' }}</p>

        @if ($errors->any())
            <div class="pf-alert" id="pf-errors" role="alert">
                <strong>Data belum dapat disimpan.</strong>
                <ul>
                    @foreach ($errors->all() as $message)
                        <li>{{ $message }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <form class="pf-card" method="POST" action="{{ $isEdit ? route('pit.admin.users.update', $managedUser) : route('pit.admin.users.store') }}">
            @csrf
            @if ($isEdit)
                @method('PUT')
            @endif

            <section class="pf-section" aria-labelledby="pf-identity">
                <div class="pf-section-heading">
                    <span class="pf-section-icon"><svg class="pf-icon" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="7" r="4"/><path d="M4 21v-2a5 5 0 0 1 5-5h6a5 5 0 0 1 5 5v2"/></svg></span>
                    <h2 id="pf-identity">Identitas pengguna</h2>
                </div>
                <div class="pf-grid">
                    <div class="pf-field">
                        <label for="pf-name" class="pf-label">Nama lengkap <span class="pf-required">*</span></label>
                        <input class="pf-control" id="pf-name" name="name" type="text" value="{{ $safeOld('name', $managedUser?->name) }}" placeholder="Nama pengguna" required maxlength="255" autocomplete="off" @error('name') aria-invalid="true" aria-describedby="pf-errors" @enderror>
                    </div>
                    <div class="pf-field">
                        <label for="pf-email" class="pf-label">Email <span class="pf-required">*</span></label>
                        <input class="pf-control" id="pf-email" name="email" type="email" value="{{ $safeOld('email', $managedUser?->email) }}" placeholder="nama@contoh.com" required maxlength="255" autocomplete="off" @error('email') aria-invalid="true" aria-describedby="pf-errors" @enderror>
                        <p class="pf-help">Alamat email digunakan untuk masuk ke portal.</p>
                    </div>
                </div>
            </section>

            <section class="pf-section" aria-labelledby="pf-assignment">
                <div class="pf-section-heading">
                    <span class="pf-section-icon"><svg class="pf-icon" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 22s8-4 8-11V5l-8-3-8 3v6c0 7 8 11 8 11Z"/><path d="m9 12 2 2 4-4"/></svg></span>
                    <h2 id="pf-assignment">Role dan satuan kerja</h2>
                </div>
                <div class="pf-grid">
                    <div class="pf-field">
                        <label for="pf-role" class="pf-label">Role <span class="pf-required">*</span></label>
                        <select class="pf-control" id="pf-role" name="role_id" required @error('role_id') aria-invalid="true" aria-describedby="pf-errors" @enderror>
                            <option value="">Pilih role</option>
                            @foreach ($roles as $role)
                                <option value="{{ $role->id }}" @selected($roleId === (string) $role->id)>{{ $role->name }}</option>
                            @endforeach
                        </select>
                        <p class="pf-help">Menentukan izin akses pengguna dalam portal.</p>
                    </div>
                    <div class="pf-field">
                        <label for="pf-work-unit" class="pf-label">Satuan kerja <span class="pf-required">*</span></label>
                        <select class="pf-control" id="pf-work-unit" name="work_unit_id" required @error('work_unit_id') aria-invalid="true" aria-describedby="pf-errors" @enderror>
                            <option value="">Pilih satuan kerja</option>
                            @foreach ($workUnits as $unit)
                                <option value="{{ $unit->id }}" @selected($unitId === (string) $unit->id)>{{ $unit->short_name ?: $unit->name }} ({{ $unit->code }})</option>
                            @endforeach
                        </select>
                    </div>
                </div>
                @if ($isEdit && (!$roles->contains('id', $managedUser->role_id) || !$workUnits->contains('id', $managedUser->work_unit_id)))
                    <div class="pf-info"><svg class="pf-icon" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="12" r="9"/><path d="M12 11v5M12 8h.01"/></svg><span>Role atau satuan kerja sebelumnya belum ditetapkan atau sudah tidak aktif. Pilih penempatan yang tersedia.</span></div>
                @endif
            </section>

            @if (!$isEdit)
                <section class="pf-section" aria-labelledby="pf-password-title">
                    <div class="pf-section-heading">
                        <span class="pf-section-icon"><svg class="pf-icon" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="5" y="10" width="14" height="11" rx="2"/><path d="M8 10V7a4 4 0 0 1 8 0v3"/></svg></span>
                        <h2 id="pf-password-title">Kata sandi awal</h2>
                    </div>
                    <div class="pf-grid">
                        <div class="pf-field">
                            <label for="pf-password" class="pf-label">Kata sandi <span class="pf-required">*</span></label>
                            <input class="pf-control" id="pf-password" name="password" type="password" placeholder="Masukkan kata sandi" required minlength="8" autocomplete="new-password" aria-describedby="pf-password-help{{ $errors->has('password') ? ' pf-errors' : '' }}" @error('password') aria-invalid="true" @enderror>
                            <p class="pf-help" id="pf-password-help">Minimal 8 karakter, maksimal 72 byte.</p>
                        </div>
                        <div class="pf-field">
                            <label for="pf-password-confirm" class="pf-label">Konfirmasi kata sandi <span class="pf-required">*</span></label>
                            <input class="pf-control" id="pf-password-confirm" name="password_confirmation" type="password" placeholder="Ulangi kata sandi" required minlength="8" autocomplete="new-password" @error('password_confirmation') aria-invalid="true" aria-describedby="pf-errors" @enderror>
                        </div>
                    </div>
                    <div class="pf-info">
                        <svg class="pf-icon" viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="12" r="9"/><path d="M12 11v5M12 8h.01"/></svg>
                        <span>Akun baru disimpan dalam status <strong>tidak aktif</strong>. Aktivasi dilakukan melalui Manajemen Akun.</span>
                    </div>
                </section>
            @endif

            <div class="pf-actions">
                <span class="pf-footnote">* Wajib diisi</span>
                <div class="pf-actions-buttons">
                    <a class="pf-btn pf-btn-secondary" href="{{ route('pit.admin.users.index') }}">Batal</a>
                    <button class="pf-btn" type="submit">{{ $isEdit ? 'Simpan perubahan' : 'Simpan akun' }}</button>
                </div>
            </div>
        </form>
    </div>
</section>
@endsection
