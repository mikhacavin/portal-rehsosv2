<?php

namespace Tests\Feature;

use App\Models\Permission;
use App\Models\Role;
use App\Models\User;
use App\Models\WorkUnit;
use App\Services\Pit\AccessControl;
use Database\Seeders\RbacSeeder;
use Database\Seeders\WorkUnitSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Gate;
use Tests\TestCase;

class PitAccessControlTest extends TestCase
{
    use RefreshDatabase;

    private function seedFixtures(): void
    {
        $this->seed(WorkUnitSeeder::class);
        $this->seed(RbacSeeder::class);
    }

    private function createUser(array $overrides = []): User
    {
        $user = User::create([
            'name' => 'Test User',
            'email' => 'test@example.com',
            'password' => 'secret',
        ]);

        $user->is_active = $overrides['is_active'] ?? true;
        $user->role_id = $overrides['role_id'] ?? null;
        $user->work_unit_id = $overrides['work_unit_id'] ?? null;
        $user->save();

        return $user;
    }

    public function test_guest_ditolak(): void
    {
        $this->seedFixtures();

        $this->assertFalse(Gate::forUser(null)->allows('pit.enter'));
        $this->assertFalse(Gate::forUser(null)->allows('pit.permission', 'dashboard.view'));
    }

    public function test_user_aktif_dengan_role_dan_satker_aktif_dapat_lewati_pit_enter(): void
    {
        $this->seedFixtures();

        $workUnit = WorkUnit::first();
        $role = Role::where('slug', 'satker')->first();

        $user = $this->createUser([
            'work_unit_id' => $workUnit->id,
            'role_id' => $role->id,
        ]);

        $this->assertTrue(Gate::forUser($user)->allows('pit.enter'));
    }

    public function test_user_nonaktif_ditolak(): void
    {
        $this->seedFixtures();

        $workUnit = WorkUnit::first();
        $role = Role::where('slug', 'satker')->first();

        $user = $this->createUser([
            'work_unit_id' => $workUnit->id,
            'role_id' => $role->id,
            'is_active' => false,
        ]);

        $this->assertFalse(Gate::forUser($user)->allows('pit.enter'));
        $this->assertFalse(Gate::forUser($user)->allows('pit.permission', 'dashboard.view'));
    }

    public function test_user_tanpa_role_ditolak(): void
    {
        $this->seedFixtures();

        $workUnit = WorkUnit::first();

        $user = $this->createUser([
            'work_unit_id' => $workUnit->id,
            'role_id' => null,
        ]);

        $this->assertFalse(Gate::forUser($user)->allows('pit.enter'));
    }

    public function test_user_tanpa_satker_ditolak(): void
    {
        $this->seedFixtures();

        $role = Role::where('slug', 'satker')->first();

        $user = $this->createUser([
            'work_unit_id' => null,
            'role_id' => $role->id,
        ]);

        $this->assertFalse(Gate::forUser($user)->allows('pit.enter'));
    }

    public function test_role_nonaktif_menyebabkan_akses_ditolak(): void
    {
        $this->seedFixtures();

        $workUnit = WorkUnit::first();
        $role = Role::where('slug', 'satker')->first();
        $role->is_active = false;
        $role->save();

        $user = $this->createUser([
            'work_unit_id' => $workUnit->id,
            'role_id' => $role->id,
        ]);

        $this->assertFalse(Gate::forUser($user)->allows('pit.enter'));
        $this->assertFalse(Gate::forUser($user)->allows('pit.permission', 'dashboard.view'));
    }

    public function test_satker_nonaktif_menyebabkan_akses_ditolak(): void
    {
        $this->seedFixtures();

        $workUnit = WorkUnit::first();
        $workUnit->update(['is_active' => false]);
        $role = Role::where('slug', 'satker')->first();

        $user = $this->createUser([
            'work_unit_id' => $workUnit->id,
            'role_id' => $role->id,
        ]);

        $this->assertFalse(Gate::forUser($user)->allows('pit.enter'));
        $this->assertFalse(Gate::forUser($user)->allows('pit.permission', 'dashboard.view'));
    }

    public function test_satker_dapat_melihat_dan_mengunduh_dokumen(): void
    {
        $this->seedFixtures();

        $workUnit = WorkUnit::first();
        $role = Role::where('slug', 'satker')->first();

        $user = $this->createUser([
            'work_unit_id' => $workUnit->id,
            'role_id' => $role->id,
        ]);

        $this->assertTrue(Gate::forUser($user)->allows('pit.permission', 'documents.view'));
        $this->assertTrue(Gate::forUser($user)->allows('pit.permission', 'documents.download'));
    }

    public function test_satker_tidak_dapat_upload_atau_menghapus_dokumen(): void
    {
        $this->seedFixtures();

        $workUnit = WorkUnit::first();
        $role = Role::where('slug', 'satker')->first();

        $user = $this->createUser([
            'work_unit_id' => $workUnit->id,
            'role_id' => $role->id,
        ]);

        $this->assertFalse(Gate::forUser($user)->allows('pit.permission', 'documents.upload'));
        $this->assertFalse(Gate::forUser($user)->allows('pit.permission', 'documents.delete'));
    }

    public function test_admin_pp_dapat_mengelola_konten_sesuai_permission(): void
    {
        $this->seedFixtures();

        $workUnit = WorkUnit::first();
        $role = Role::where('slug', 'admin_pp')->first();

        $user = $this->createUser([
            'work_unit_id' => $workUnit->id,
            'role_id' => $role->id,
        ]);

        $this->assertTrue(Gate::forUser($user)->allows('pit.permission', 'documents.view'));
        $this->assertTrue(Gate::forUser($user)->allows('pit.permission', 'documents.upload'));
        $this->assertTrue(Gate::forUser($user)->allows('pit.permission', 'budgets.view'));
        $this->assertTrue(Gate::forUser($user)->allows('pit.permission', 'timeline.view'));
    }

    public function test_admin_pp_tidak_dapat_mengelola_role(): void
    {
        $this->seedFixtures();

        $workUnit = WorkUnit::first();
        $role = Role::where('slug', 'admin_pp')->first();

        $user = $this->createUser([
            'work_unit_id' => $workUnit->id,
            'role_id' => $role->id,
        ]);

        $this->assertFalse(Gate::forUser($user)->allows('pit.permission', 'roles.view'));
        $this->assertFalse(Gate::forUser($user)->allows('pit.permission', 'roles.manage'));
    }

    public function test_super_admin_hanya_dapat_mengakses_permission_valid(): void
    {
        $this->seedFixtures();

        $workUnit = WorkUnit::first();
        $role = Role::where('slug', 'super_admin')->first();

        $user = $this->createUser([
            'work_unit_id' => $workUnit->id,
            'role_id' => $role->id,
        ]);

        $this->assertTrue(Gate::forUser($user)->allows('pit.permission', 'users.view'));
        $this->assertTrue(Gate::forUser($user)->allows('pit.permission', 'roles.manage'));
        $this->assertTrue(Gate::forUser($user)->allows('pit.permission', 'work_units.manage'));
    }

    public function test_permission_key_tidak_terdaftar_ditolak(): void
    {
        $this->seedFixtures();

        $workUnit = WorkUnit::first();
        $role = Role::where('slug', 'super_admin')->first();

        $user = $this->createUser([
            'work_unit_id' => $workUnit->id,
            'role_id' => $role->id,
        ]);

        $this->assertFalse(Gate::forUser($user)->allows('pit.permission', 'nonexistent.permission'));
        $this->assertFalse(Gate::forUser($user)->allows('pit.permission', 'invalid.key'));
    }

    public function test_pencabutan_permission_langsung_berpengaruh_meskipun_instance_model_sebelumnya_sudah_dimuat(): void
    {
        $this->seedFixtures();

        $workUnit = WorkUnit::first();
        $role = Role::where('slug', 'satker')->first();
        $permission = Permission::where('key', 'documents.download')->first();

        $user = $this->createUser([
            'work_unit_id' => $workUnit->id,
            'role_id' => $role->id,
        ]);

        $this->assertTrue(Gate::forUser($user)->allows('pit.permission', 'documents.download'));

        $role->permissions()->detach($permission->id);

        $this->assertFalse(Gate::forUser($user)->allows('pit.permission', 'documents.download'));
    }

    public function test_custom_role_tidak_dapat_mengakses_administrasi_meskipun_diberi_assignment_reserved(): void
    {
        $this->seedFixtures();

        $workUnit = WorkUnit::first();

        $customRole = Role::create([
            'name' => 'Custom Admin',
            'slug' => 'custom_admin',
            'is_system' => false,
            'is_active' => true,
        ]);

        $adminPermission = Permission::where('key', 'users.manage')->first();
        $customRole->permissions()->sync([$adminPermission->id]);

        $user = $this->createUser([
            'work_unit_id' => $workUnit->id,
            'role_id' => $customRole->id,
        ]);

        $this->assertFalse(Gate::forUser($user)->allows('pit.permission', 'users.manage'));
        $this->assertFalse(Gate::forUser($user)->allows('pit.permission', 'roles.manage'));
        $this->assertFalse(Gate::forUser($user)->allows('pit.permission', 'work_units.manage'));
    }

    public function test_user_dinonaktifkan_setelah_model_dimuat(): void
    {
        $this->seedFixtures();

        $workUnit = WorkUnit::first();
        $role = Role::where('slug', 'satker')->first();

        $user = $this->createUser([
            'work_unit_id' => $workUnit->id,
            'role_id' => $role->id,
        ]);

        // User masih aktif saat model dimuat
        $this->assertTrue(Gate::forUser($user)->allows('pit.enter'));

        // Nonaktifkan user langsung di database setelah model dimuat
        User::where('id', $user->id)->update(['is_active' => false]);

        // Akses harus ditolak meskipun instance model $user masih aktif di memori
        $this->assertFalse(Gate::forUser($user)->allows('pit.enter'));
        $this->assertFalse(Gate::forUser($user)->allows('pit.permission', 'dashboard.view'));
    }

    public function test_user_dihapus_setelah_model_dimuat(): void
    {
        $this->seedFixtures();

        $workUnit = WorkUnit::first();
        $role = Role::where('slug', 'satker')->first();

        $user = $this->createUser([
            'work_unit_id' => $workUnit->id,
            'role_id' => $role->id,
        ]);

        // User masih ada saat model dimuat
        $this->assertTrue(Gate::forUser($user)->allows('pit.enter'));

        // Hapus user langsung dari database setelah model dimuat
        User::where('id', $user->id)->delete();

        // Akses harus ditolak karena user tidak lagi ada di database
        $this->assertFalse(Gate::forUser($user)->allows('pit.enter'));
        $this->assertFalse(Gate::forUser($user)->allows('pit.permission', 'dashboard.view'));
    }

    public function test_permission_key_tidak_valid_ditolak(): void
    {
        $this->seedFixtures();

        $workUnit = WorkUnit::first();
        $role = Role::where('slug', 'super_admin')->first();

        $user = $this->createUser([
            'work_unit_id' => $workUnit->id,
            'role_id' => $role->id,
        ]);

        // Permission key kosong
        $this->assertFalse(Gate::forUser($user)->allows('pit.permission', ''));
        // Permission key tanpa titik pemisah
        $this->assertFalse(Gate::forUser($user)->allows('pit.permission', 'invalidkey'));
        // Permission key dengan huruf besar (bukan lowercase)
        $this->assertFalse(Gate::forUser($user)->allows('pit.permission', 'Dashboard.View'));
        // Permission key dengan karakter spesial
        $this->assertFalse(Gate::forUser($user)->allows('pit.permission', 'dashboard.view!'));
    }
}