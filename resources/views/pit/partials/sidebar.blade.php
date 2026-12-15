<aside class="side" id="sidebar" aria-label="Navigasi utama">
<div class="brand"><div class="brandmark"><svg class="ico" aria-hidden="true"><use href="#i-logo"/></svg></div><div class="brand-text"><b>Portal Informasi<br>Terpadu</b><small>Ditjen Rehabilitasi Sosial</small></div></div>
@php
    $menu = [
        ['page' => 'dashboard', 'route' => 'pit.dashboard', 'permission' => 'dashboard.view', 'label' => 'Dashboard', 'icon' => 'grid'],
        ['page' => 'performance', 'route' => 'pit.target-anggaran', 'permission' => 'budgets.view', 'label' => 'Target dan Anggaran', 'icon' => 'chart'],
        ['page' => 'timeline', 'route' => 'pit.timeline', 'permission' => 'timeline.view', 'label' => 'Timeline', 'icon' => 'calendar'],
        ['page' => 'links', 'route' => 'pit.direktori-tautan', 'permission' => 'links.view', 'label' => 'Direktori Tautan', 'icon' => 'link'],
        ['page' => 'docs', 'route' => 'pit.pusat-dokumen', 'permission' => 'documents.view', 'label' => 'Pusat Dokumen', 'icon' => 'folder'],
        ['page' => 'people', 'route' => 'pit.direktori-pejabat', 'permission' => 'officials.view', 'label' => 'Direktori Pejabat', 'icon' => 'users'],
    ];
    $canViewUsers = Gate::allows('pit.permission', ['users.view']);
    $canViewWorkUnits = Gate::allows('pit.permission', ['work_units.view']);
    $canViewRoles = Gate::allows('pit.permission', ['roles.view']);
@endphp
<div class="sidegroup">
    <div class="side-title">Menu utama</div>
    @foreach ($menu as $item)
        @can('pit.permission', [$item['permission']])
            <a href="{{ route($item['route']) }}"
               @class(['nav-link', 'active' => $page === $item['page']])
               data-open="{{ $item['page'] }}"
               @if ($page === $item['page']) aria-current="page" @endif
               title="{{ $item['label'] }}">
                <svg class="ico" aria-hidden="true"><use href="#i-{{ $item['icon'] }}"/></svg>
                <span class="nav-label">{{ $item['label'] }}</span>
            </a>
        @endcan
    @endforeach
</div>
<div class="sidegroup workspace hide" id="workspaceNav"><div class="side-title">Pengelolaan</div><button class="nav-link" data-open="workspace" title="Workspace Pengelola"><svg class="ico" aria-hidden="true"><use href="#i-settings"/></svg><span class="nav-label">Workspace Pengelola</span></button></div>
@if ($canViewUsers || $canViewWorkUnits || $canViewRoles)
<div class="sidegroup">
    <div class="side-title">Administrasi</div>
    @if ($canViewUsers)
        <a href="{{ route('pit.admin.users.index') }}"
           @class(['nav-link', 'active' => $page === 'admin-users'])
           data-open="admin-users"
           @if ($page === 'admin-users') aria-current="page" @endif
           title="Manajemen Akun">
            <svg class="ico" aria-hidden="true"><use href="#i-users"/></svg>
            <span class="nav-label">Manajemen Akun</span>
        </a>
    @endif
    @if ($canViewWorkUnits)
        <a href="{{ route('pit.admin.work-units.index') }}"
           @class(['nav-link', 'active' => $page === 'admin-work-units'])
           data-open="admin-work-units"
           @if ($page === 'admin-work-units') aria-current="page" @endif
           title="Manajemen Satuan Kerja">
            <svg class="ico" aria-hidden="true"><use href="#i-folder"/></svg>
            <span class="nav-label">Manajemen Satuan Kerja</span>
        </a>
    @endif
    @if ($canViewRoles)
        <a href="{{ route('pit.admin.roles.index') }}"
           @class(['nav-link', 'active' => $page === 'admin.roles'])
           data-open="admin-roles"
           @if ($page === 'admin.roles') aria-current="page" @endif
           title="Manajemen Role">
            <svg class="ico" aria-hidden="true"><use href="#i-lock"/></svg>
            <span class="nav-label">Manajemen Role</span>
        </a>
    @endif
</div>
@endif
<div class="side-footer"><div class="row flex items-center flex-wrap gap-2.5"><span class="dot"></span><strong class="small footer-label">Portal Informasi Terpadu</strong></div><div class="side-demo" style="margin-top:7px">Prototype · Data ilustrasi</div></div></aside>
