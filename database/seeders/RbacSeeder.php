<?php

namespace Database\Seeders;

use App\Models\Permission;
use App\Models\Role;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class RbacSeeder extends Seeder
{
    public function run(): void
    {
        DB::transaction(function () {
            $existingSuperAdmin = Role::where('slug', 'super_admin')->first();
            if ($existingSuperAdmin && ! $existingSuperAdmin->is_system) {
                throw new \RuntimeException(
                    'Role slug super_admin sudah tersedia tetapi bukan system role. '
                    .'RbacSeeder tidak dapat dilanjutkan untuk menghindari konflik konfigurasi.'
                );
            }

            $permissions = [
                ['key' => 'dashboard.view', 'name' => 'Lihat Dashboard', 'module' => 'dashboard', 'description' => 'Akses halaman dashboard.'],
                ['key' => 'budgets.view', 'name' => 'Lihat Anggaran', 'module' => 'budgets', 'description' => 'Akses halaman dan data anggaran.'],
                ['key' => 'budgets.update', 'name' => 'Ubah Anggaran', 'module' => 'budgets', 'description' => 'Ubah data anggaran.'],
                ['key' => 'budgets.import', 'name' => 'Impor Anggaran', 'module' => 'budgets', 'description' => 'Impor data anggaran dari file.'],
                ['key' => 'budgets.download', 'name' => 'Unduh Anggaran', 'module' => 'budgets', 'description' => 'Unduh data anggaran.'],
                ['key' => 'timeline.view', 'name' => 'Lihat Timeline', 'module' => 'timeline', 'description' => 'Akses halaman timeline.'],
                ['key' => 'timeline.create', 'name' => 'Buat Timeline', 'module' => 'timeline', 'description' => 'Tambah entri timeline baru.'],
                ['key' => 'timeline.update', 'name' => 'Ubah Timeline', 'module' => 'timeline', 'description' => 'Ubah entri timeline.'],
                ['key' => 'timeline.delete', 'name' => 'Hapus Timeline', 'module' => 'timeline', 'description' => 'Hapus entri timeline.'],
                ['key' => 'links.view', 'name' => 'Lihat Tautan', 'module' => 'links', 'description' => 'Akses halaman direktori tautan.'],
                ['key' => 'links.create', 'name' => 'Buat Tautan', 'module' => 'links', 'description' => 'Tambah tautan baru.'],
                ['key' => 'links.update', 'name' => 'Ubah Tautan', 'module' => 'links', 'description' => 'Ubah data tautan.'],
                ['key' => 'links.delete', 'name' => 'Hapus Tautan', 'module' => 'links', 'description' => 'Hapus tautan.'],
                ['key' => 'documents.view', 'name' => 'Lihat Dokumen', 'module' => 'documents', 'description' => 'Akses halaman pusat dokumen.'],
                ['key' => 'documents.upload', 'name' => 'Unggah Dokumen', 'module' => 'documents', 'description' => 'Unggah dokumen baru.'],
                ['key' => 'documents.update', 'name' => 'Ubah Dokumen', 'module' => 'documents', 'description' => 'Ubah metadata dokumen.'],
                ['key' => 'documents.delete', 'name' => 'Hapus Dokumen', 'module' => 'documents', 'description' => 'Hapus dokumen.'],
                ['key' => 'documents.download', 'name' => 'Unduh Dokumen', 'module' => 'documents', 'description' => 'Unduh file dokumen.'],
                ['key' => 'officials.view', 'name' => 'Lihat Pejabat', 'module' => 'officials', 'description' => 'Akses halaman direktori pejabat.'],
                ['key' => 'officials.create', 'name' => 'Buat Pejabat', 'module' => 'officials', 'description' => 'Tambah data pejabat baru.'],
                ['key' => 'officials.update', 'name' => 'Ubah Pejabat', 'module' => 'officials', 'description' => 'Ubah data pejabat.'],
                ['key' => 'officials.delete', 'name' => 'Hapus Pejabat', 'module' => 'officials', 'description' => 'Hapus data pejabat.'],
                ['key' => 'users.view', 'name' => 'Lihat Pengguna', 'module' => 'users', 'description' => 'Akses halaman manajemen pengguna.'],
                ['key' => 'users.manage', 'name' => 'Kelola Pengguna', 'module' => 'users', 'description' => 'Tambah, ubah, dan hapus pengguna.'],
                ['key' => 'roles.view', 'name' => 'Lihat Role', 'module' => 'roles', 'description' => 'Akses halaman manajemen role.'],
                ['key' => 'roles.manage', 'name' => 'Kelola Role', 'module' => 'roles', 'description' => 'Tambah, ubah, dan hapus role.'],
                ['key' => 'work_units.view', 'name' => 'Lihat Satuan Kerja', 'module' => 'work_units', 'description' => 'Akses halaman manajemen satuan kerja.'],
                ['key' => 'work_units.manage', 'name' => 'Kelola Satuan Kerja', 'module' => 'work_units', 'description' => 'Tambah, ubah, dan hapus satuan kerja.'],
            ];

            $permissionMap = [];
            foreach ($permissions as $permData) {
                $permission = Permission::firstOrCreate(
                    ['key' => $permData['key']],
                    [
                        'name' => $permData['name'],
                        'module' => $permData['module'],
                        'description' => $permData['description'],
                    ]
                );
                $permissionMap[$permData['key']] = $permission->id;
            }

            $roleDefinitions = [
                [
                    'slug' => 'super_admin',
                    'name' => 'Super Admin',
                    'is_system' => true,
                    'is_active' => true,
                    'permissions' => array_keys($permissionMap),
                ],
                [
                    'slug' => 'admin_pp',
                    'name' => 'Admin / PP',
                    'is_system' => false,
                    'is_active' => true,
                    'permissions' => [
                        'dashboard.view',
                        'budgets.view', 'budgets.update', 'budgets.import', 'budgets.download',
                        'timeline.view', 'timeline.create', 'timeline.update', 'timeline.delete',
                        'links.view', 'links.create', 'links.update', 'links.delete',
                        'documents.view', 'documents.upload', 'documents.update', 'documents.delete', 'documents.download',
                        'officials.view', 'officials.create', 'officials.update', 'officials.delete',
                    ],
                ],
                [
                    'slug' => 'pusat',
                    'name' => 'Pusat',
                    'is_system' => false,
                    'is_active' => true,
                    'permissions' => [
                        'dashboard.view',
                        'budgets.view', 'budgets.download',
                        'timeline.view',
                        'links.view',
                        'documents.view', 'documents.download',
                        'officials.view',
                    ],
                ],
                [
                    'slug' => 'satker',
                    'name' => 'Satker',
                    'is_system' => false,
                    'is_active' => true,
                    'permissions' => [
                        'dashboard.view',
                        'budgets.view', 'budgets.import', 'budgets.download',
                        'timeline.view',
                        'links.view',
                        'documents.view', 'documents.download',
                        'officials.view',
                    ],
                ],
            ];

            foreach ($roleDefinitions as $roleData) {
                $role = Role::firstOrNew(['slug' => $roleData['slug']]);

                $isNewRole = ! $role->exists;

                if ($isNewRole) {
                    $role->name = $roleData['name'];
                    $role->is_system = $roleData['is_system'];
                    $role->is_active = $roleData['is_active'];
                    $role->save();

                    $permissionIds = array_map(
                        fn (string $key) => $permissionMap[$key],
                        $roleData['permissions']
                    );
                    $role->permissions()->sync($permissionIds);
                }
            }
        });
    }
}
