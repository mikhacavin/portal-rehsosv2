<div class="pr-card pr-reserved">
    <div class="pr-card-title"><h2>Administrasi</h2><span class="pr-tag">@include('pit.admin.roles.partials.icon', ['name'=>'lock']) Khusus Super Admin</span></div>
    <div class="pr-scroll"><table class="pr-table pr-reserved-table">
        <thead><tr><th scope="col">Modul</th><th scope="col">Lihat</th><th scope="col">Kelola</th></tr></thead>
        <tbody>
        @foreach (['users'=>'Manajemen Akun','work_units'=>'Manajemen Satuan Kerja','roles'=>'Manajemen Role'] as $module => $label)
            <tr><td>{{ $label }}</td>
            @foreach (['view','manage'] as $action)
                <td>
                    @if ($isRoot && in_array($module.'.'.$action, $selectedKeys, true))
                        <span class="pr-tiny-check" aria-label="Diizinkan">✓</span>
                    @else
                        <span title="Khusus Super Admin" aria-label="Dikunci">@include('pit.admin.roles.partials.icon',['name'=>'lock'])</span>
                    @endif
                </td>
            @endforeach
            </tr>
        @endforeach
        </tbody>
    </table></div>
</div>
