@extends('pit.layouts.app')
@section('content')
@include('pit.admin.roles.partials.styles')
@php
    $canManage = \Illuminate\Support\Facades\Gate::allows('pit.permission', ['roles.manage']);
    $builtIns = ['admin_pp','pusat','satker'];
    $totalCatalog = count($permissionCatalog);
@endphp
<div id="pit-roles">
    <div class="pr-head">
        <div><h1 class="pr-title">Manajemen Role</h1><p class="pr-sub">Kelola peran pengguna dan hak akses terhadap modul portal.</p></div>
        @if ($canManage)
            <a class="pr-btn pr-btn-primary" href="{{ route('pit.admin.roles.create') }}">@include('pit.admin.roles.partials.icon',['name'=>'plus']) Tambah role</a>
        @endif
    </div>
    @include('pit.admin.roles.partials.feedback')
    <div class="pr-card">
        <form class="pr-filters" action="{{ route('pit.admin.roles.index') }}" method="GET">
            <div class="pr-field">
                <label class="pr-label" for="pr-q">Cari role</label>
                <div class="pr-search">@include('pit.admin.roles.partials.icon',['name'=>'search'])<input class="pr-control" id="pr-q" name="q" value="{{ $filters['q'] ?? '' }}" placeholder="Nama atau kode role" maxlength="100"></div>
            </div>
            <div class="pr-field">
                <label class="pr-label" for="pr-type">Jenis role</label>
                <select class="pr-control" id="pr-type" name="type">
                    <option value="">Semua jenis</option>
                    @foreach (['system'=>'Sistem','default'=>'Bawaan','custom'=>'Kustom'] as $value=>$label)
                        <option value="{{ $value }}" @selected(($filters['type'] ?? '') === $value)>{{ $label }}</option>
                    @endforeach
                </select>
            </div>
            <div class="pr-field">
                <label class="pr-label" for="pr-status">Status role</label>
                <select class="pr-control" id="pr-status" name="status">
                    <option value="">Semua status</option>
                    <option value="active" @selected(($filters['status'] ?? '') === 'active')>Aktif</option>
                    <option value="inactive" @selected(($filters['status'] ?? '') === 'inactive')>Tidak aktif</option>
                </select>
            </div>
            <div class="pr-actions">
                <button class="pr-btn pr-btn-primary" type="submit">Terapkan</button>
                <a class="pr-btn" href="{{ route('pit.admin.roles.index') }}">Reset</a>
            </div>
        </form>
        <div class="pr-card-title"><h2>Daftar role</h2><span class="pr-count">{{ number_format($roles->total(),0,',','.') }} role ditemukan</span></div>
        @if ($roles->isEmpty())
            <div class="pr-empty"><strong>Tidak ada role ditemukan</strong>Sesuaikan pencarian atau filter.</div>
        @else
            <div class="pr-scroll"><table class="pr-table pr-list-table">
                <thead><tr>
                    <th scope="col" style="width:25%">Role</th><th scope="col" style="width:12%">Jenis</th><th scope="col" style="width:12%">Pengguna</th><th scope="col" style="width:15%">Hak akses</th><th scope="col" style="width:12%">Status</th><th scope="col">Aksi</th>
                </tr></thead>
                <tbody>
                @foreach ($roles as $role)
                    @php
                        $protected = (bool) $role->is_system || $role->slug === 'super_admin';
                        $type = $protected ? 'system' : (in_array($role->slug,$builtIns,true) ? 'default' : 'custom');
                    @endphp
                    <tr>
                        <td><div class="pr-namecell">
                            <span class="pr-mark {{ $type === 'custom' ? 'pr-mark-blue' : ($type === 'default' ? 'pr-mark-neutral' : '') }}">@include('pit.admin.roles.partials.icon',['name'=>$protected?'lock':'shield'])</span>
                            <div><div class="pr-name">{{ $role->name }}</div><span class="pr-secondary">{{ $role->slug }}</span></div>
                        </div></td>
                        <td><span class="pr-tag {{ $protected?'pr-tag-system':($type==='custom'?'pr-tag-custom':'') }}">{{ ['system'=>'Sistem','default'=>'Bawaan','custom'=>'Kustom'][$type] }}</span></td>
                        <td><span class="pr-num">{{ number_format($role->users_count,0,',','.') }}</span> akun</td>
                        <td><span class="pr-num">{{ $role->permissions_count }}</span> <span class="pr-secondary" style="display:inline">/ {{ $totalCatalog }}</span></td>
                        <td><span class="pr-status {{ $role->is_active?'':'pr-status-off' }}"><span class="pr-dot"></span>{{ $role->is_active?'Aktif':'Tidak aktif' }}</span></td>
                        <td><div class="pr-actions">
                            @if ($canManage && !$protected)
                                <a class="pr-btn pr-btn-small" href="{{ route('pit.admin.roles.edit',$role) }}">@include('pit.admin.roles.partials.icon',['name'=>'edit']) Edit</a>
                            @endif
                            <a class="pr-btn pr-btn-small" href="{{ route('pit.admin.roles.permissions',$role) }}">@include('pit.admin.roles.partials.icon',['name'=>($canManage&&!$protected)?'key':'eye']) {{ ($canManage&&!$protected)?'Hak akses':'Lihat akses' }}</a>
                        </div></td>
                    </tr>
                @endforeach
                </tbody>
            </table></div>
        @endif
        <div class="pr-foot">
            <span>Menampilkan {{ $roles->firstItem() ?? 0 }}–{{ $roles->lastItem() ?? 0 }} dari {{ number_format($roles->total(),0,',','.') }} role</span>
            @if ($roles->hasPages())
                <nav class="pr-actions" aria-label="Paginasi role">
                    @if (!$roles->onFirstPage())<a class="pr-btn pr-btn-small" href="{{ $roles->previousPageUrl() }}">Sebelumnya</a>@endif
                    <span>{{ $roles->currentPage() }} / {{ $roles->lastPage() }}</span>
                    @if ($roles->hasMorePages())<a class="pr-btn pr-btn-small" href="{{ $roles->nextPageUrl() }}">Berikutnya</a>@endif
                </nav>
            @endif
        </div>
    </div>
    <div class="pr-list-note">@include('pit.admin.roles.partials.icon',['name'=>'lock']) Role Super Admin dilindungi. Hak administrasi hanya tersedia untuk role sistem tersebut.</div>
</div>
@endsection
