@php
    $authUser = Auth::user();
    $name = $authUser->name ?? '—';
    $words = explode(' ', $name);
    $initials = strtoupper((substr($words[0] ?? '', 0, 1)) . (isset($words[1]) ? substr($words[1], 0, 1) : ''));
    $role = $authUser->role->name ?? '—';
    $unit = $authUser->workUnit ? ucwords(strtolower($authUser->workUnit->name)) : '—';
@endphp
<header class="topbar"><div class="row flex items-center flex-wrap gap-2.5"><button class="icon-btn mob-toggle" id="sidebarToggle" aria-label="Ciutkan navigasi" aria-controls="sidebar" aria-expanded="true"><svg class="ico" aria-hidden="true"><use href="#i-menu"/></svg></button><div class="crumb"><svg class="ico sm" aria-hidden="true"><use href="#i-logo"/></svg> <strong>{{ $page === 'dashboard' ? 'Beranda' : $pageTitle }}</strong></div></div>
<div class="top-actions"><button class="global-search" id="openSearch" aria-label="Cari informasi"><svg class="ico sm" aria-hidden="true"><use href="#i-search"/></svg><span class="search-text">Cari informasi, dokumen…</span><span class="kbd">Ctrl K</span></button><button class="icon-btn" id="bellButton" aria-label="Notifikasi" title="Notifikasi"><svg class="ico" aria-hidden="true"><use href="#i-bell"/></svg><span class="bell-count" id="bellCount">2</span></button><div class="popover"><button class="profile profile-button" id="profileButton" aria-expanded="false"><span class="avatar" id="avatar">{{ $initials }}</span><div class="profile-name"><span id="profileName">{{ $name }}</span><span id="profileRole">{{ $role }}</span></div><svg class="ico sm" aria-hidden="true"><use href="#i-down"/></svg></button><div class="menu profile-menu hide" id="profileMenu"><div class="profile-info"><span class="avatar profile-dropdown-avatar">{{ $initials }}</span><div class="profile-info-text"><span class="profile-info-name">{{ $name }}</span><span class="profile-info-role">{{ $role }}</span></div></div><div class="profile-divider"></div><div class="profile-unit"><span class="profile-unit-label">Satuan kerja</span><span class="profile-unit-name">{{ $unit }}</span></div><div class="profile-divider"></div><form method="POST" action="{{ route('pit.logout') }}">
    @csrf
    <button type="submit" class="pit-profile-logout">
        <!-- Feather Icons: log-out, MIT License -->
        <svg xmlns="http://www.w3.org/2000/svg"
             width="18" height="18"
             viewBox="0 0 24 24"
             fill="none"
             stroke="currentColor"
             stroke-width="1.75"
             stroke-linecap="round"
             stroke-linejoin="round"
             aria-hidden="true">
            <path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"/>
            <polyline points="16 17 21 12 16 7"/>
            <line x1="21" y1="12" x2="9" y2="12"/>
        </svg>
        <span>Keluar</span>
    </button>
</form></div></div></div></header>
