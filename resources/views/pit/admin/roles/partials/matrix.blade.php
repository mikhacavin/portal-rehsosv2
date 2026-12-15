@php
    // Presentation mapping only. Controller owns the canonical permission allow-list.
    $prModules = [
        ['dashboard', 'Dashboard', 'grid'],
        ['budgets', 'Target dan Anggaran', 'chart'],
        ['timeline', 'Timeline', 'calendar'],
        ['links', 'Direktori Tautan', 'link'],
        ['documents', 'Pusat Dokumen', 'folder'],
        ['officials', 'Direktori Pejabat', 'users'],
    ];
    $prActions = ['view'=>'Lihat','create'=>'Tambah','update'=>'Ubah','delete'=>'Hapus','import'=>'Impor','upload'=>'Unggah','download'=>'Unduh'];
    $prAvailable = array_values(array_filter($permissionCatalog, static fn ($key) => is_string($key) && !preg_match('/^(users|roles|work_units)\./', $key)));
    $prSelected = array_values(array_intersect($selectedKeys, $prAvailable));
    $prOriginal = array_values(array_intersect($assignedPermissionKeys, $prAvailable));
    sort($prOriginal, SORT_STRING);
@endphp
<div class="pr-matrix-wrap" data-pr-matrix data-pr-max="{{ count($prAvailable) }}" data-pr-original="{{ implode('|', $prOriginal) }}">
    <div class="pr-scroll">
        <table class="pr-table pr-matrix">
            <thead><tr><th scope="col">Modul</th>@foreach ($prActions as $label)<th scope="col">{{ $label }}</th>@endforeach</tr></thead>
            <tbody>
                @foreach ($prModules as [$module, $label, $icon])
                    <tr>
                        <td><div class="pr-module-name">@include('pit.admin.roles.partials.icon', ['name'=>$icon]){{ $label }}</div></td>
                        @foreach ($prActions as $action => $actionLabel)
                            @php($key = $module.'.'.$action)
                            <td>
                                @if (in_array($key, $prAvailable, true))
                                    <input type="checkbox" class="pr-check" name="permissions[]" value="{{ $key }}" data-pr-permission data-pr-module="{{ $module }}" data-pr-action="{{ $action }}"
                                        aria-label="{{ $label }} — {{ $actionLabel }}" @checked(in_array($key, $prSelected, true)) @disabled($readOnly)>
                                @else
                                    <span class="pr-na" aria-label="Tidak tersedia">–</span>
                                @endif
                            </td>
                        @endforeach
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
    <div class="pr-matrix-footer"><span><span class="pr-tiny-check">✓</span> Diizinkan</span><span><span class="pr-na">–</span> Tidak tersedia</span></div>
</div>
