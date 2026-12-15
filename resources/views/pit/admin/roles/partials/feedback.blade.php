@if (session('success'))
    <div class="pr-notice" role="status">{{ session('success') }}</div>
@endif
@if ($errors->any())
    <div class="pr-notice pr-error" role="alert">
        <strong>Perubahan belum dapat disimpan.</strong>
        <ul>@foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul>
    </div>
@endif
