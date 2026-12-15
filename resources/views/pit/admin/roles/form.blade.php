@extends('pit.layouts.app')
@section('content')
@include('pit.admin.roles.partials.styles')
@php
    $isEdit = $managedRole !== null;
    $safeOld = static function (string $key, $default = ''): string {
        $value = old($key,$default);
        return is_string($value) || is_int($value) ? (string)$value : '';
    };
    $raw = old('permissions_present') === '1' ? old('permissions',[]) : $assignedPermissionKeys;
    $selectedKeys = is_array($raw) ? array_values(array_filter($raw,'is_string')) : [];
    $businessKeys = array_values(array_filter($permissionCatalog,static fn ($key)=>is_string($key) && !preg_match('/^(users|roles|work_units)\./',$key)));
    $selectedKeys = array_values(array_unique(array_intersect($selectedKeys,$businessKeys)));
    $canActivate = collect($selectedKeys)->contains(static fn ($key)=>str_ends_with($key,'.view'));
    $canChangeStatus = !$isEdit ? false : ($managedRole->is_active ? (int)$managedRole->users_count === 0 : collect($assignedPermissionKeys)->contains(static fn ($key)=>in_array($key,$businessKeys,true) && str_ends_with($key,'.view')));
@endphp
<div id="pit-roles"><div class="pr-form-wrap">
    <a class="pr-back" href="{{ route('pit.admin.roles.index') }}">@include('pit.admin.roles.partials.icon',['name'=>'back']) Manajemen Role</a>
    <div class="pr-head">
        <div><h1 class="pr-title">{{ $isEdit ? 'Edit role' : 'Tambah role' }}</h1><p class="pr-sub">{{ $isEdit?'Perbarui identitas dan hak akses role.':'Buat peran baru dan tentukan hak aksesnya dalam satu formulir.' }}</p></div>
        @if ($isEdit)<span class="pr-status {{ $managedRole->is_active?'':'pr-status-off' }}"><span class="pr-dot"></span>{{ $managedRole->is_active?'Aktif':'Tidak aktif' }}</span>@endif
    </div>
    @include('pit.admin.roles.partials.feedback')
    <form class="pr-card" method="POST" action="{{ $isEdit?route('pit.admin.roles.update',$managedRole):route('pit.admin.roles.store') }}">
        @csrf
        @if ($isEdit)
            @method('PUT')
            <input type="hidden" name="permission_version" value="{{ $safeOld('permission_version',$permissionVersion) }}">
        @endif
        <input type="hidden" name="permissions_present" value="1">
        <div class="pr-section">
            <div class="pr-section-head"><span class="pr-mark">@include('pit.admin.roles.partials.icon',['name'=>'shield'])</span><h2>Identitas role</h2></div>
            <div class="pr-form-grid">
                <div class="pr-field">
                    <label class="pr-label" for="pr-name">Nama role <span class="pr-required">*</span></label>
                    <input class="pr-control" id="pr-name" name="name" value="{{ $safeOld('name',$managedRole?->name ?? '') }}" required maxlength="100" placeholder="Contoh: Pengelola Timeline">
                    @error('name')<p class="pr-field-error">{{ $message }}</p>@enderror
                </div>
                <div class="pr-field">
                    <label class="pr-label" for="pr-slug">Kode role <span class="pr-required">*</span></label>
                    <input class="pr-control {{ $isEdit?'pr-readonly':'' }}" id="pr-slug" @if (!$isEdit)name="slug" required pattern="[a-z][a-z0-9_]*" maxlength="100" @else readonly @endif value="{{ $isEdit?$managedRole->slug:$safeOld('slug') }}" placeholder="pengelola_timeline">
                    <p class="pr-hint">Huruf kecil, angka, dan garis bawah. Kode tidak dapat diubah setelah disimpan.</p>
                    @error('slug')<p class="pr-field-error">{{ $message }}</p>@enderror
                </div>
                <div class="pr-field pr-full">
                    <label class="pr-label" for="pr-description">Deskripsi</label>
                    <textarea class="pr-control" id="pr-description" name="description" maxlength="500" placeholder="Jelaskan tanggung jawab dan cakupan role ini.">{{ $safeOld('description',$managedRole?->description ?? '') }}</textarea>
                    @error('description')<p class="pr-field-error">{{ $message }}</p>@enderror
                </div>
            </div>
        </div>
        <div class="pr-section">
            <div class="pr-perm-head"><div class="pr-section-head"><span class="pr-mark">@include('pit.admin.roles.partials.icon',['name'=>'key'])</span><h2>Hak akses modul</h2></div><span class="pr-selected" data-pr-selected>{{ count($selectedKeys) }} dari {{ count($businessKeys) }} izin dipilih</span></div>
            <p class="pr-hint">Centang hak akses untuk role ini. Izin tindakan memerlukan izin Lihat pada modul yang sama.</p>
            @include('pit.admin.roles.partials.matrix',['readOnly'=>false,'selectedKeys'=>$selectedKeys])
            <div class="pr-note pr-perm-note">@include('pit.admin.roles.partials.icon',['name'=>'lock']) <span>Hak administrasi akun, satuan kerja, dan role hanya tersedia untuk Super Admin.</span></div>
            @if ($isEdit)<p class="pr-hint" style="margin-top:12px">Perubahan hak akses akan berlaku bagi {{ number_format($managedRole->users_count,0,',','.') }} akun yang menggunakan role ini pada permintaan akses berikutnya.</p>@endif
            @error('permissions')<p class="pr-field-error">{{ $message }}</p>@enderror
        </div>
        @if (!$isEdit)
            <div class="pr-section">
                <div class="pr-section-head"><span class="pr-mark">@include('pit.admin.roles.partials.icon',['name'=>'power'])</span><h2>Status awal role</h2></div>
                <label class="pr-activate">
                    <input type="checkbox" id="pr-activate" name="activate" value="1" @checked($canActivate && $safeOld('activate')==='1')>
                    <span><b>Aktifkan role setelah disimpan</b><span class="pr-hint">Pilih setidaknya satu izin Lihat agar role dapat diaktifkan. Jika tidak dicentang, role menjadi tidak aktif.</span></span>
                </label>
                @error('activate')<p class="pr-field-error">{{ $message }}</p>@enderror
            </div>
        @endif
        <div class="pr-form-foot">
            <span class="pr-hint">* Wajib diisi</span>
            <div class="pr-actions"><a class="pr-btn" href="{{ route('pit.admin.roles.index') }}">Batal</a><button class="pr-btn pr-btn-primary" type="submit">{{ $isEdit?'Simpan perubahan':'Simpan role & hak akses' }}</button></div>
        </div>
    </form>
    @if ($isEdit)
    <div class="pr-card" style="margin-top:16px">
        <form method="POST" action="{{ route('pit.admin.roles.status',$managedRole) }}">
            @csrf @method('PATCH')
            <input type="hidden" name="expected_active" value="{{ (int)$managedRole->is_active }}">
            <input type="hidden" name="is_active" value="{{ (int)!$managedRole->is_active }}">
            <div class="pr-section">
                <div class="pr-section-head"><span class="pr-mark">@include('pit.admin.roles.partials.icon',['name'=>'power'])</span><h2>Status role</h2></div>
                <div class="pr-state-row">
                    <div><h3>{{ $managedRole->is_active?'Role aktif':'Role tidak aktif' }}</h3>
                        <p>@if ($managedRole->is_active && $managedRole->users_count>0) Pindahkan seluruh akun yang menggunakan role ini sebelum menonaktifkannya. @elseif (!$managedRole->is_active && !$canChangeStatus) Tetapkan setidaknya satu izin Lihat terlebih dahulu. @elseif ($managedRole->is_active) Nonaktifkan role agar tidak tersedia untuk penetapan akun. @else Aktifkan role agar dapat digunakan untuk penetapan akun. @endif</p>
                    </div>
                </div>
            </div>
            <div class="pr-form-foot">
                <label class="pr-activate"><input type="checkbox" name="confirm_status" value="1" required @disabled(!$canChangeStatus)><span class="pr-hint">Saya menyetujui perubahan status role ini.</span></label>
                <button class="pr-btn {{ $managedRole->is_active?'pr-btn-danger':'pr-btn-primary' }}" type="submit" @disabled(!$canChangeStatus)>{{ $managedRole->is_active?'Nonaktifkan role':'Aktifkan role' }}</button>
            </div>
        </form>
    </div>
    @endif
</div></div>
@include('pit.admin.roles.partials.scripts')
@endsection
