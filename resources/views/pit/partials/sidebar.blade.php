<aside class="side" id="sidebar" aria-label="Navigasi utama">
<div class="brand"><div class="brandmark"><svg class="ico" aria-hidden="true"><use href="#i-logo"/></svg></div><div class="brand-text"><b>Portal Informasi<br>Terpadu</b><small>Ditjen Rehabilitasi Sosial</small></div></div>
@php
    $menu = [
        ['page' => 'dashboard', 'route' => 'pit.dashboard', 'label' => 'Dashboard', 'icon' => 'grid'],
        ['page' => 'performance', 'route' => 'pit.target-anggaran', 'label' => 'Target dan Anggaran', 'icon' => 'chart'],
        ['page' => 'timeline', 'route' => 'pit.timeline', 'label' => 'Timeline', 'icon' => 'calendar'],
        ['page' => 'links', 'route' => 'pit.direktori-tautan', 'label' => 'Direktori Tautan', 'icon' => 'link'],
        ['page' => 'docs', 'route' => 'pit.pusat-dokumen', 'label' => 'Pusat Dokumen', 'icon' => 'folder'],
        ['page' => 'people', 'route' => 'pit.direktori-pejabat', 'label' => 'Direktori Pejabat', 'icon' => 'users'],
    ];
@endphp
<div class="sidegroup">
    <div class="side-title">Menu utama</div>
    @foreach ($menu as $item)
        <a href="{{ route($item['route']) }}"
           @class(['nav-link', 'active' => $page === $item['page']])
           data-open="{{ $item['page'] }}"
           @if ($page === $item['page']) aria-current="page" @endif
           title="{{ $item['label'] }}">
            <svg class="ico" aria-hidden="true"><use href="#i-{{ $item['icon'] }}"/></svg>
            <span class="nav-label">{{ $item['label'] }}</span>
        </a>
    @endforeach
</div>
<div class="sidegroup workspace hide" id="workspaceNav"><div class="side-title">Pengelolaan</div><button class="nav-link" data-open="workspace" title="Workspace Pengelola"><svg class="ico" aria-hidden="true"><use href="#i-settings"/></svg><span class="nav-label">Workspace Pengelola</span></button></div>
<div class="side-footer"><div class="row flex items-center flex-wrap gap-2.5"><span class="dot"></span><strong class="small footer-label">Portal Informasi Terpadu</strong></div><div class="side-demo" style="margin-top:7px">Prototype · Data ilustrasi</div></div></aside>
