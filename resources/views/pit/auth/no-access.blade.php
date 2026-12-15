<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>Tidak Ada Akses | Portal Informasi Terpadu</title>
    @vite('resources/css/pit.css')
</head>
<body data-page="no-access" data-asset-base="{{ asset('pit-assets') }}">
    <div class="login-shell">
        <div class="login-card">
            <div class="login-brand">
                <div class="brandmark">
                    <svg class="ico" aria-hidden="true"><use href="#i-logo"/></svg>
                </div>
                <div>
                    <strong>Portal Informasi Terpadu</strong>
                    <div class="tiny muted">Ditjen Rehabilitasi Sosial</div>
                </div>
            </div>

            <h2>Tidak Ada Akses</h2>
            <p class="muted">Akun Anda tidak memiliki izin untuk mengakses halaman Portal Informasi Terpadu.</p>

            <form method="POST" action="{{ route('pit.logout') }}">
                @csrf
                <button type="submit" class="btn btn-primary">Keluar</button>
            </form>

            <p class="help">
                Hubungi administrator satker Anda untuk meminta izin akses.
            </p>
        </div>
    </div>
</body>
</html>
