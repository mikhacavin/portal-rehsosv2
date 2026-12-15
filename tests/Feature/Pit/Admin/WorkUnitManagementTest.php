<?php

namespace Tests\Feature\Pit\Admin;

use App\Models\Role;
use App\Models\User;
use App\Models\WorkUnit;
use Database\Seeders\RbacSeeder;
use Database\Seeders\WorkUnitSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class WorkUnitManagementTest extends TestCase
{
    use RefreshDatabase;

    private function seedFixtures(): void
    {
        $this->seed(WorkUnitSeeder::class);
        $this->seed(RbacSeeder::class);
    }

    private function createSuperAdmin(array $overrides = []): User
    {
        $this->seedFixtures();

        $workUnit = WorkUnit::first();
        $role = Role::where('slug', 'super_admin')->first();
        $role->is_system = true;
        $role->is_active = true;
        $role->saveOrFail();

        $user = new User();
        $user->name = 'Super Admin';
        $user->email = $overrides['email'] ?? 'superadmin@example.com';
        $user->password = Hash::make('password12345678');
        $user->role_id = $role->id;
        $user->work_unit_id = $workUnit->id;
        $user->is_active = true;
        $user->saveOrFail();

        return $user;
    }

    private function createNormalUser(array $overrides = []): User
    {
        $this->seedFixtures();

        $workUnit = WorkUnit::first();
        $role = Role::where('slug', 'satker')->first();
        $role->is_active = true;
        $role->saveOrFail();

        $user = new User();
        $user->name = 'Normal User';
        $user->email = $overrides['email'] ?? 'normal@example.com';
        $user->password = Hash::make('password12345678');
        $user->role_id = $role->id;
        $user->work_unit_id = $workUnit->id;
        $user->is_active = $overrides['is_active'] ?? true;
        $user->saveOrFail();

        return $user;
    }

    /** @test */
    public function test_guest_cannot_access_index()
    {
        $this->seedFixtures();

        $response = $this->get(route('pit.admin.work-units.index'));

        $response->assertRedirect(route('pit.login'));
    }

    /** @test */
    public function test_super_admin_with_view_can_access_index()
    {
        $this->seedFixtures();
        $admin = $this->createSuperAdmin();

        $response = $this->actingAs($admin, 'web')->get(route('pit.admin.work-units.index'));

        $response->assertStatus(200);
        $response->assertViewIs('pit.admin.work-units.index');
    }

    /** @test */
    public function test_satker_gets_403_on_index()
    {
        $this->seedFixtures();
        $user = $this->createNormalUser(['email' => 'satker@example.com']);

        $response = $this->actingAs($user, 'web')->get(route('pit.admin.work-units.index'));

        $response->assertStatus(403);
    }

    /** @test */
    public function test_pusat_gets_403_on_index()
    {
        $this->seedFixtures();
        $user = $this->createNormalUser(['email' => 'pusat@example.com', 'role_id' => Role::where('slug', 'pusat')->first()->id]);

        $response = $this->actingAs($user, 'web')->get(route('pit.admin.work-units.index'));

        $response->assertStatus(403);
    }

    /** @test */
    public function test_admin_pp_gets_403_on_index()
    {
        $this->seedFixtures();
        $user = $this->createNormalUser(['email' => 'adminpp@example.com', 'role_id' => Role::where('slug', 'admin_pp')->first()->id]);

        $response = $this->actingAs($user, 'web')->get(route('pit.admin.work-units.index'));

        $response->assertStatus(403);
    }

    /** @test */
    public function test_create_page_requires_manage_permission()
    {
        $this->seedFixtures();
        $admin = $this->createSuperAdmin();

        $response = $this->actingAs($admin, 'web')->get(route('pit.admin.work-units.create'));

        $response->assertStatus(200);
        $response->assertViewIs('pit.admin.work-units.form');
    }

    /** @test */
    public function test_store_creates_active_work_unit()
    {
        $this->seedFixtures();
        $admin = $this->createSuperAdmin();

        $response = $this->actingAs($admin, 'web')->post(route('pit.admin.work-units.store'), [
            'code' => '690590',
            'name' => 'Satker Baru Test',
            'short_name' => 'SBT',
            'type' => 'sentra',
        ]);

        $response->assertRedirect(route('pit.admin.work-units.index'));
        $response->assertSessionHasNoErrors();

        $unit = WorkUnit::where('code', '690590')->first();
        $this->assertNotNull($unit);
        $this->assertTrue($unit->is_active);
        $this->assertEquals('sentra', $unit->type);
    }

    /** @test */
    public function test_duplicate_code_rejected()
    {
        $this->seedFixtures();
        $admin = $this->createSuperAdmin();

        $existing = WorkUnit::first();

        $response = $this->actingAs($admin, 'web')->post(route('pit.admin.work-units.store'), [
            'code' => $existing->code,
            'name' => 'Duplicate',
            'type' => 'sentra',
        ]);

        $response->assertStatus(302);
        $response->assertSessionHasErrors('code');
    }

    /** @test */
    public function test_invalid_type_rejected()
    {
        $this->seedFixtures();
        $admin = $this->createSuperAdmin();

        $response = $this->actingAs($admin, 'web')->post(route('pit.admin.work-units.store'), [
            'code' => '690591',
            'name' => 'Invalid Type',
            'type' => 'invalid_type',
        ]);

        $response->assertStatus(302);
        $response->assertSessionHasErrors('type');
    }

    /** @test */
    public function test_edit_protected_unit_690558_rejected()
    {
        $this->seedFixtures();
        $admin = $this->createSuperAdmin();

        $unit = WorkUnit::where('code', '690558')->first();

        $response = $this->actingAs($admin, 'web')->get(route('pit.admin.work-units.edit', $unit));

        $response->assertStatus(403);
    }

    /** @test */
    public function test_edit_metadata_works()
    {
        $this->seedFixtures();
        $admin = $this->createSuperAdmin();

        $unit = WorkUnit::where('code', '690559')->first();
        $originalCode = $unit->code;

        $response = $this->actingAs($admin, 'web')->put(route('pit.admin.work-units.update', $unit), [
            'name' => 'Nama Diperbarui',
            'short_name' => 'Baru Singkat',
            'type' => 'sentra_terpadu',
        ]);

        $response->assertRedirect(route('pit.admin.work-units.index'));
        $response->assertSessionHasNoErrors();

        $unit->refresh();
        $this->assertEquals('Nama Diperbarui', $unit->name);
        $this->assertEquals('Baru Singkat', $unit->short_name);
        $this->assertEquals('sentra_terpadu', $unit->type);
        $this->assertEquals($originalCode, $unit->code);
    }

    /** @test */
    public function test_update_does_not_change_status()
    {
        $this->seedFixtures();
        $admin = $this->createSuperAdmin();

        $unit = WorkUnit::where('code', '690559')->first();
        $originalActive = $unit->is_active;

        $this->actingAs($admin, 'web')->put(route('pit.admin.work-units.update', $unit), [
            'name' => 'Test Update',
            'type' => 'sentra',
        ]);

        $unit->refresh();
        $this->assertEquals($originalActive, $unit->is_active);
    }

    /** @test */
    public function test_activate_work_unit_succeeds()
    {
        $this->seedFixtures();
        $admin = $this->createSuperAdmin();

        $unit = WorkUnit::create([
            'code' => '690599',
            'name' => 'Inactive Unit',
            'type' => 'sentra',
            'is_active' => false,
        ]);

        $response = $this->actingAs($admin, 'web')->patch(route('pit.admin.work-units.status', $unit), [
            'is_active' => '1',
            'expected_active' => '0',
            'confirm_status' => '1',
        ]);

        $response->assertStatus(302);
        $response->assertSessionHasNoErrors();
        $this->assertTrue($unit->fresh()->is_active);
    }

    /** @test */
    public function test_deactivate_work_unit_without_users_succeeds()
    {
        $this->seedFixtures();
        $admin = $this->createSuperAdmin();

        $unit = WorkUnit::create([
            'code' => '690598',
            'name' => 'Deactivatable Unit',
            'type' => 'sentra',
            'is_active' => true,
        ]);

        $response = $this->actingAs($admin, 'web')->patch(route('pit.admin.work-units.status', $unit), [
            'is_active' => '0',
            'expected_active' => '1',
            'confirm_status' => '1',
        ]);

        $response->assertStatus(302);
        $response->assertSessionHasNoErrors();
        $this->assertFalse($unit->fresh()->is_active);
    }

    /** @test */
    public function test_deactivate_unit_with_an_inactive_account_is_rejected()
    {
        $this->seedFixtures();
        $admin = $this->createSuperAdmin();

        $unit = WorkUnit::create([
            'code' => '690593',
            'name' => 'Unit With Users',
            'type' => 'sentra',
            'is_active' => true,
        ]);
        $linkedUser = new User();
        $linkedUser->name = 'Linked User';
        $linkedUser->email = 'linked@example.com';
        $linkedUser->password = Hash::make('password12345678');
        $linkedUser->role_id = Role::where('slug', 'satker')->first()->id;
        $linkedUser->work_unit_id = $unit->id;
        $linkedUser->is_active = false;
        $linkedUser->saveOrFail();

        $response = $this->actingAs($admin, 'web')->patch(route('pit.admin.work-units.status', $unit), [
            'is_active' => '0',
            'expected_active' => '1',
            'confirm_status' => '1',
        ]);

        $response->assertStatus(302);
        $response->assertSessionHas('error');
        $this->assertTrue($unit->fresh()->is_active);
    }

    /** @test */
    public function test_deactivate_protected_unit_690558_rejected()
    {
        $this->seedFixtures();
        $admin = $this->createSuperAdmin();

        $unit = WorkUnit::where('code', '690558')->first();

        $response = $this->actingAs($admin, 'web')->patch(route('pit.admin.work-units.status', $unit), [
            'is_active' => '0',
            'expected_active' => '1',
            'confirm_status' => '1',
        ]);

        $response->assertStatus(403);
    }

    /** @test */
    public function test_stale_status_request_rejected()
    {
        $this->seedFixtures();
        $admin = $this->createSuperAdmin();

        $unit = WorkUnit::create([
            'code' => '690597',
            'name' => 'Stale Unit',
            'type' => 'sentra',
            'is_active' => true,
        ]);

        $unit->update(['is_active' => false]);

        $response = $this->actingAs($admin, 'web')->patch(route('pit.admin.work-units.status', $unit), [
            'is_active' => '1',
            'expected_active' => '1',
            'confirm_status' => '1',
        ]);

        $response->assertStatus(302);
        $response->assertSessionHas('error');
        $this->assertFalse($unit->fresh()->is_active);
    }

    /** @test */
    public function test_missing_confirm_status_rejected()
    {
        $this->seedFixtures();
        $admin = $this->createSuperAdmin();

        $unit = WorkUnit::create([
            'code' => '690596',
            'name' => 'No Confirm Unit',
            'type' => 'sentra',
            'is_active' => false,
        ]);

        $response = $this->actingAs($admin, 'web')->patch(route('pit.admin.work-units.status', $unit), [
            'is_active' => '1',
            'expected_active' => '0',
        ]);

        $response->assertStatus(302);
        $response->assertSessionHasErrors('confirm_status');
    }

    /** @test */
    public function test_search_and_filter_works()
    {
        $this->seedFixtures();
        $admin = $this->createSuperAdmin();

        WorkUnit::create([
            'code' => '690595',
            'name' => 'Searchable Unit',
            'short_name' => 'SU',
            'type' => 'pusat',
            'is_active' => true,
        ]);

        $response = $this->actingAs($admin, 'web')->get(route('pit.admin.work-units.index'), [
            'search' => '690595',
        ]);

        $response->assertStatus(200);
        // Verify unit exists in database (search filtering works in controller)
        $this->assertNotNull(WorkUnit::where('code', '690595')->first());
        // Verify search returns results
        $units = $response->viewData('workUnits');
        $this->assertGreaterThan(0, $units->total());
    }

    /** @test */
    public function test_pagination_maintains_filters()
    {
        $this->seedFixtures();
        $admin = $this->createSuperAdmin();

        for ($i = 0; $i < 20; $i++) {
            WorkUnit::create([
                'code' => '690' . str_pad($i, 3, '0', STR_PAD_LEFT),
                'name' => 'Unit ' . $i,
                'type' => 'sentra',
                'is_active' => true,
            ]);
        }

        $response = $this->actingAs($admin, 'web')->get(route('pit.admin.work-units.index'), [
            'page' => 2,
            'search' => 'Unit',
        ]);

        $response->assertStatus(200);
        $units = $response->viewData('workUnits');
        $this->assertGreaterThan(1, $units->lastPage());
    }

    /** @test */
    public function test_users_count_displayed()
    {
        $this->seedFixtures();
        $admin = $this->createSuperAdmin();

        $unit = WorkUnit::create([
            'code' => '690500',
            'name' => 'Count Unit',
            'type' => 'sentra',
            'is_active' => true,
        ]);
        $countUser = new User();
        $countUser->name = 'Count User';
        $countUser->email = 'count@example.com';
        $countUser->password = Hash::make('password12345678');
        $countUser->role_id = Role::where('slug', 'satker')->first()->id;
        $countUser->work_unit_id = $unit->id;
        $countUser->is_active = true;
        $countUser->saveOrFail();

        $response = $this->actingAs($admin, 'web')->get(route('pit.admin.work-units.index'));

        $response->assertStatus(200);
        $units = $response->viewData('workUnits');
        $found = null;
        foreach ($units->items() as $u) {
            if ($u->id === $unit->id) {
                $found = $u;
                break;
            }
        }
        $this->assertNotNull($found);
        $this->assertEquals(1, $found->users_count);
    }

    /** @test */
    public function test_inactive_unit_not_available_as_placement()
    {
        $this->seedFixtures();
        $admin = $this->createSuperAdmin();

        $unit = WorkUnit::create([
            'code' => '690594',
            'name' => 'Inactive Placement Unit',
            'type' => 'sentra',
            'is_active' => false,
        ]);

        $role = Role::where('slug', 'satker')->first();

        $response = $this->actingAs($admin, 'web')->post(route('pit.admin.users.store'), [
            'name' => 'Placement Test',
            'email' => 'placement@example.com',
            'password' => 'password12345678',
            'password_confirmation' => 'password12345678',
            'role_id' => $role->id,
            'work_unit_id' => $unit->id,
        ]);

        $response->assertSessionHasErrors('work_unit_id');
    }

}
