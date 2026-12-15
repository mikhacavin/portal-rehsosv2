<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ $pageTitle }} | Portal Informasi Terpadu</title>
    @vite(['resources/css/pit.css', 'resources/js/pit/app.js'])
</head>
<body data-page="{{ $page }}" data-asset-base="{{ asset('pit-assets') }}" data-user-role="{{ Auth::user()->role->slug ?? '' }}" data-user-name="{{ Auth::user()->name }}" data-user-initials="{{ strtoupper(substr(Auth::user()->name, 0, 1)) }}" data-user-role-name="{{ Auth::user()->role->name ?? '' }}" data-work-unit-name="{{ Auth::user()->workUnit->name ?? '' }}">
    @include('pit.partials.icons')
    <div class="shell" id="shell">
        <div class="mobile-shade" id="mobileShade"></div>
        @include('pit.partials.sidebar')
        <main class="main">
            @include('pit.partials.header')
            <div class="content">
                @yield('content')
            </div>
        </main>
    </div>
    @include('pit.dialogs.ocFormDialog')
    @include('pit.dialogs.dcFormDialog')
    @include('pit.dialogs.lkFormDialog')
    @include('pit.dialogs.tlFormDialog')
    @include('pit.dialogs.detailDialog')
    @include('pit.dialogs.searchDialog')
    @if ($page === 'dashboard')
        @include('pit.dialogs.bannerDialog')
    @endif
    <noscript>Aktifkan JavaScript untuk menampilkan data simulasi portal.</noscript>
    @stack('scripts')
</body>
</html>
