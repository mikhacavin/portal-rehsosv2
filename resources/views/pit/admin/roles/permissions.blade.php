@extends('pit.layouts.app')
@section('content')
@include('pit.admin.roles.partials.styles')
@php
    $protected = (bool)$managedRole->is_system || $managedRole->slug === 'super_admin';
    $isRoot = (bool)$managedRole->is_system && $managedRole->slug === 'super_admin';
    $readOnly = $protected || !\Illuminate\Support\Facades\Gate::allows('pit.permission', ['roles.manage']);
    $raw = !$readOnly && old('permissions_present') === '1' ? old('permissions',[]) : $assignedPermissionKeys;
    $selectedKeys = is_array($raw) ? array_values(array_filter($raw,'is_string')) : [];
    $businessKeys = array_values(array_filter($permissionCatalog,static fn ($key)=>is_string($key) && !preg_match('/^(users|roles|work_units)\./',$key)));
    $selectedBusiness = array_values(array_unique(array_intersect($selectedKeys,$businessKeys)));
    $adminCount = $isRoot ? count(array_intersect($selectedKeys,array_diff($permissionCatalog,$businessKeys))) : 0;
    $adminAvailable = $isRoot ? count(array_diff($permissionCatalog,$businessKeys)) : 0;
    $availableCount = count($businessKeys)+$adminAvailable;
    $selectedCount = count($selectedBusiness)+$adminCount;
    $version = old('permission_version',$permissionVersion);
@endphp
<div id="pit-roles" data-pr-admin-count="{{ $adminCount }}" data-pr-admin-available="{{ $adminAvailable }}">
    <a class="pr-back" href="{{ route('pit.admin.roles.index') }}">@include('pit.admin.roles.partials.icon',['name'=>'back']) Manajemen Role</a>
    <div class="pr-head"><div><h1 class="pr-title">Hak akses role</h1><p class="pr-sub">Atur tindakan yang diizinkan pada setiap modul portal.</p></div>
        @if ($protected)<span class="pr-tag pr-tag-system">@include('pit.admin.roles.partials.icon',['name'=>'lock']) Role dilindungi</span>@endif
    </div>
    @include('pit.admin.roles.partials.feedback')
    <div class="pr-card pr-meta">
        <span class="pr-mark">@include('pit.admin.roles.partials.icon',['name'=>$protected?'lock':'shield'])</span>
        <div class="pr-meta-copy"><div class="pr-actions"><h2>{{ $managedRole->name }}</h2><span class="pr-status {{ $managedRole->is_active?'':'pr-status-off' }}"><span class="pr-dot"></span>{{ $managedRole->is_active?'Aktif':'Tidak aktif' }}</span></div><span class="pr-secondary">{{ $managedRole->slug }}@if($managedRole->description) · {{ $managedRole->description }}@endif</span></div>
        <div class="pr-meta-stat"><span class="pr-hint">Pengguna</span><strong>{{ $managedRole->users_count }} <span class="pr-hint">akun</span></strong></div>
        <div class="pr-meta-stat"><span class="pr-hint">Permission tersimpan</span><strong>{{ count($assignedPermissionKeys) }} <span class="pr-hint">/ {{ count($permissionCatalog) }}</span></strong></div>
    </div>
    @if (!$readOnly)
        <form method="POST" action="{{ route('pit.admin.roles.permissions.update',$managedRole) }}">
            @csrf @method('PUT')
            <input type="hidden" name="permission_version" value="{{ is_string($version)?$version:'' }}">
            <input type="hidden" name="permissions_present" value="1">
    @endif
    <div class="pr-perm-layout">
        <div>
            <div class="pr-card pr-section">
                <div class="pr-matrix-title"><h2>Modul portal</h2><p class="pr-hint" style="margin-top:4px">{{ $readOnly?'Hak akses ditampilkan hanya untuk dilihat.':'Centang izin yang ingin diberikan. Izin tindakan memerlukan izin Lihat.' }}</p></div>
                @include('pit.admin.roles.partials.matrix',['readOnly'=>$readOnly,'selectedKeys'=>$selectedKeys])
            </div>
            @include('pit.admin.roles.partials.reserved',['isRoot'=>$isRoot,'selectedKeys'=>$selectedKeys])
        </div>
        <aside><div class="pr-card pr-summary">
            <h2>Ringkasan hak akses</h2>
            <div><strong class="pr-summary-total" data-pr-summary-total>{{ $selectedCount }}</strong> <span class="pr-hint">/ {{ $availableCount }} izin tersedia</span></div>
            <div class="pr-summary-track"><span data-pr-track style="width:{{ $availableCount?100*$selectedCount/$availableCount:0 }}%"></span></div>
            <dl>
                <div><dt>Modul dapat dilihat</dt><dd data-pr-summary-views>{{ count(array_filter($selectedBusiness,fn($key)=>str_ends_with($key,'.view'))) }} / 6</dd></div>
                <div><dt>Izin pengelolaan</dt><dd data-pr-summary-manage>{{ count(array_filter($selectedBusiness,fn($key)=>!str_ends_with($key,'.view')&&!str_ends_with($key,'.download'))) }}</dd></div>
                <div><dt>Izin unduh</dt><dd data-pr-summary-download>{{ count(array_filter($selectedBusiness,fn($key)=>str_ends_with($key,'.download'))) }}</dd></div>
                <div><dt>Izin administrasi</dt><dd>{{ $adminCount }}</dd></div>
            </dl>
            @if ($readOnly)
                <p class="pr-hint">{{ $protected?'Role system dan hak aksesnya tidak dapat diubah melalui halaman ini.':'Anda hanya memiliki izin melihat.' }}</p>
                <div class="pr-actions"><a class="pr-btn" href="{{ route('pit.admin.roles.index') }}">Kembali</a></div>
            @else
                <p class="pr-hint" data-pr-changes>Belum ada perubahan</p>
                <div class="pr-actions"><button class="pr-btn pr-btn-primary" data-pr-matrix-save type="submit">Simpan hak akses</button><button class="pr-btn" data-pr-reset type="button">Reset perubahan</button></div>
            @endif
        </div>
        @if (!$readOnly)
            <div class="pr-note pr-perm-note">@include('pit.admin.roles.partials.icon',['name'=>'info']) <span>Perubahan berlaku bagi seluruh akun yang menggunakan role ini pada permintaan akses berikutnya.</span></div>
        @endif
        </aside>
    </div>
    @if (!$readOnly)</form>@endif
</div>
@include('pit.admin.roles.partials.scripts')
@endsection
