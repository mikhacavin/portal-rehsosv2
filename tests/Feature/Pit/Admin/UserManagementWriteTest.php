<?php

namespace Tests\Feature\Pit\Admin;

use App\Models\Role;
use App\Models\User;
use App\Models\WorkUnit;
use Database\Seeders\RbacSeeder;
use Database\Seeders\WorkUnitSeeder;
use Illuminate\Database\Events\QueryExecuted;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class UserManagementWriteTest extends TestCase
{
    use RefreshDatabase;

    private function seedFixtures(): void
    {
        $this->seed(WorkUnitSeeder::class);
        $this->seed(RbacSeeder::class);
    }

    private function createSuperAdmin(array $overrides = []): User
    {
        $workUnit = WorkUnit::first();
        $role = Role::where('slug', 'super_admin')->first();

        $user = User::create([
            'name' => 'Super Admin',
            'email' => 'superadmin@example.com',
            'password' => Hash::make('password12345678'),
        ]);
        $user->role_id = $role->id;
        $user->work_unit_id = $workUnit->id;
        $user->is_active = true;
        $user->save();

        return $user;
    }

    public function test_guest_cannot_access_create()
    {
        $this->seedFixtures();

        $response = $this->get(route('pit.admin.users.create'));

        $response->assertRedirect(route('pit.login'));
    }

    public function test_guest_cannot_access_store()
    {
        $this->seedFixtures();

        $response = $this->post(route('pit.admin.users.store'), []);

        $response->assertRedirect(route('pit.login'));
    }

    public function test_guest_cannot_access_edit()
    {
        $this->seedFixtures();

        $user = User::factory()->create();

        $response = $this->get(route('pit.admin.users.edit', $user));

        $response->assertRedirect(route('pit.login'));
    }

    public function test_guest_cannot_access_update()
    {
        $this->seedFixtures();

        $user = User::factory()->create();

        $response = $this->put(route('pit.admin.users.update', $user), []);

        $response->assertRedirect(route('pit.login'));
    }

    public function test_non_super_admin_cannot_access_create()
    {
        $this->seedFixtures();

        $satkerRole = Role::where('slug', 'satker')->first();
        $workUnit = WorkUnit::first();

        $user = User::create([
            'name' => 'Satker User',
            'email' => 'satker@example.com',
            'password' => Hash::make('password12345678'),
        ]);
        $user->role_id = $satkerRole->id;
        $user->work_unit_id = $workUnit->id;
        $user->is_active = true;
        $user->save();

        $response = $this->actingAs($user, 'web')->get(route('pit.admin.users.create'));

        $response->assertStatus(403);
    }

    public function test_non_super_admin_cannot_access_store()
    {
        $this->seedFixtures();

        $satkerRole = Role::where('slug', 'satker')->first();
        $workUnit = WorkUnit::first();

        $user = User::create([
            'name' => 'Satker User',
            'email' => 'satker@example.com',
            'password' => Hash::make('password12345678'),
        ]);
        $user->role_id = $satkerRole->id;
        $user->work_unit_id = $workUnit->id;
        $user->is_active = true;
        $user->save();

        $response = $this->actingAs($user, 'web')->post(route('pit.admin.users.store'), []);

        $response->assertStatus(403);
    }

    public function test_non_super_admin_cannot_access_edit()
    {
        $this->seedFixtures();

        $satkerRole = Role::where('slug', 'satker')->first();
        $workUnit = WorkUnit::first();

        $satkerUser = User::create([
            'name' => 'Satker User',
            'email' => 'satker@example.com',
            'password' => Hash::make('password12345678'),
        ]);
        $satkerUser->role_id = $satkerRole->id;
        $satkerUser->work_unit_id = $workUnit->id;
        $satkerUser->is_active = true;
        $satkerUser->save();

        $targetUser = User::create([
            'name' => 'Target User',
            'email' => 'target@example.com',
            'password' => Hash::make('password12345678'),
        ]);
        $targetRole = Role::where('slug', 'satker')->first();
        $targetUser->role_id = $targetRole->id;
        $targetUser->work_unit_id = $workUnit->id;
        $targetUser->is_active = true;
        $targetUser->save();

        $response = $this->actingAs($satkerUser, 'web')->get(route('pit.admin.users.edit', $targetUser));

        $response->assertStatus(403);
    }

    public function test_non_super_admin_cannot_access_update()
    {
        $this->seedFixtures();

        $satkerRole = Role::where('slug', 'satker')->first();
        $workUnit = WorkUnit::first();

        $satkerUser = User::create([
            'name' => 'Satker User',
            'email' => 'satker@example.com',
            'password' => Hash::make('password12345678'),
        ]);
        $satkerUser->role_id = $satkerRole->id;
        $satkerUser->work_unit_id = $workUnit->id;
        $satkerUser->is_active = true;
        $satkerUser->save();

        $targetUser = User::create([
            'name' => 'Target User',
            'email' => 'target@example.com',
            'password' => Hash::make('password12345678'),
        ]);
        $targetRole = Role::where('slug', 'satker')->first();
        $targetUser->role_id = $targetRole->id;
        $targetUser->work_unit_id = $workUnit->id;
        $targetUser->is_active = true;
        $targetUser->save();

        $response = $this->actingAs($satkerUser, 'web')->put(route('pit.admin.users.update', $targetUser), []);

        $response->assertStatus(403);
    }

    public function test_new_account_is_saved_inactive()
    {
        $this->seedFixtures();

        $superAdmin = $this->createSuperAdmin();
        $role = Role::where('slug', 'satker')->first();
        $workUnit = WorkUnit::first();

        $response = $this->actingAs($superAdmin, 'web')->post(route('pit.admin.users.store'), [
            'name' => 'New User',
            'email' => 'newuser@example.com',
            'password' => 'password12345678',
            'password_confirmation' => 'password12345678',
            'role_id' => $role->id,
            'work_unit_id' => $workUnit->id,
        ]);

        $response->assertRedirect(route('pit.admin.users.index'));
        $response->assertSessionHas('success');

        $newUser = User::where('email', 'newuser@example.com')->first();
        $this->assertNotNull($newUser);
        $this->assertFalse($newUser->is_active);
    }

    public function test_password_is_stored_as_hash()
    {
        $this->seedFixtures();

        $superAdmin = $this->createSuperAdmin();
        $role = Role::where('slug', 'satker')->first();
        $workUnit = WorkUnit::first();

        $this->actingAs($superAdmin, 'web')->post(route('pit.admin.users.store'), [
            'name' => 'New User',
            'email' => 'newuser@example.com',
            'password' => 'password12345678',
            'password_confirmation' => 'password12345678',
            'role_id' => $role->id,
            'work_unit_id' => $workUnit->id,
        ]);

        $newUser = User::where('email', 'newuser@example.com')->first();
        $this->assertNotNull($newUser);
        $this->assertTrue(Hash::check('password12345678', $newUser->password));
        $this->assertStringStartsWith('$2y$', $newUser->password);
    }

    public function test_duplicate_email_case_insensitive_is_rejected()
    {
        $this->seedFixtures();

        $superAdmin = $this->createSuperAdmin();
        $role = Role::where('slug', 'satker')->first();
        $workUnit = WorkUnit::first();

        User::create([
            'name' => 'Existing User',
            'email' => 'Existing@Example.com',
            'password' => Hash::make('password12345678'),
            'role_id' => $role->id,
            'work_unit_id' => $workUnit->id,
            'is_active' => true,
        ]);

        $response = $this->actingAs($superAdmin, 'web')->post(route('pit.admin.users.store'), [
            'name' => 'Duplicate User',
            'email' => ' EXISTING@EXAMPLE.COM ',
            'password' => 'password12345678',
            'password_confirmation' => 'password12345678',
            'role_id' => $role->id,
            'work_unit_id' => $workUnit->id,
        ]);

        $response->assertStatus(302);
        $response->assertSessionHasErrors('email');
    }

    public function test_invalid_role_is_rejected()
    {
        $this->seedFixtures();

        $superAdmin = $this->createSuperAdmin();
        $workUnit = WorkUnit::first();

        $inactiveRole = Role::create([
            'name' => 'Inactive Role',
            'slug' => 'inactive_role',
        ]);
        $inactiveRole->is_system = false;
        $inactiveRole->is_active = false;
        $inactiveRole->save();

        $response = $this->actingAs($superAdmin, 'web')->post(route('pit.admin.users.store'), [
            'name' => 'New User',
            'email' => 'newuser@example.com',
            'password' => 'password12345678',
            'password_confirmation' => 'password12345678',
            'role_id' => $inactiveRole->id,
            'work_unit_id' => $workUnit->id,
        ]);

        $response->assertSessionHasErrors('role_id');
    }

    public function test_super_admin_role_assignment_is_rejected()
    {
        $this->seedFixtures();

        $superAdmin = $this->createSuperAdmin();
        $workUnit = WorkUnit::first();
        $superAdminRole = Role::where('slug', 'super_admin')->first();

        $response = $this->actingAs($superAdmin, 'web')->post(route('pit.admin.users.store'), [
            'name' => 'New User',
            'email' => 'newuser@example.com',
            'password' => 'password12345678',
            'password_confirmation' => 'password12345678',
            'role_id' => $superAdminRole->id,
            'work_unit_id' => $workUnit->id,
        ]);

        $response->assertSessionHasErrors('role_id');
    }

    public function test_system_account_cannot_be_edited()
    {
        $this->seedFixtures();

        $superAdmin = $this->createSuperAdmin();
        $workUnit = WorkUnit::first();
        $systemRole = Role::create([
            'name' => 'System Role',
            'slug' => 'system_role',
        ]);
        $systemRole->is_system = true;
        $systemRole->is_active = true;
        $systemRole->save();

        $systemUser = User::create([
            'name' => 'System User',
            'email' => 'system@example.com',
            'password' => Hash::make('password12345678'),
        ]);
        $systemUser->role_id = $systemRole->id;
        $systemUser->work_unit_id = $workUnit->id;
        $systemUser->is_active = true;
        $systemUser->save();

        $response = $this->actingAs($superAdmin, 'web')->get(route('pit.admin.users.edit', $systemUser));

        $response->assertStatus(403);
    }

    public function test_super_admin_account_cannot_be_edited()
    {
        $this->seedFixtures();

        $superAdmin = $this->createSuperAdmin();
        $workUnit = WorkUnit::first();

        $response = $this->actingAs($superAdmin, 'web')->get(route('pit.admin.users.edit', $superAdmin));

        $response->assertStatus(403);
    }

    public function test_super_admin_account_cannot_be_updated()
    {
        $this->seedFixtures();

        $superAdmin = $this->createSuperAdmin();
        $workUnit = WorkUnit::first();
        $satkerRole = Role::where('slug', 'satker')->first();

        $response = $this->actingAs($superAdmin, 'web')->put(route('pit.admin.users.update', $superAdmin), [
            'name' => 'Changed Name',
            'email' => 'changed@example.com',
            'role_id' => $satkerRole->id,
            'work_unit_id' => $workUnit->id,
        ]);

        $response->assertStatus(403);
    }

    public function test_update_does_not_change_password()
    {
        $this->seedFixtures();

        $superAdmin = $this->createSuperAdmin();
        $workUnit = WorkUnit::first();
        $satkerRole = Role::where('slug', 'satker')->first();

        $targetUser = User::create([
            'name' => 'Target User',
            'email' => 'target@example.com',
            'password' => Hash::make('original_password_12345678'),
        ]);
        $targetUser->role_id = $satkerRole->id;
        $targetUser->work_unit_id = $workUnit->id;
        $targetUser->is_active = true;
        $targetUser->save();

        $this->actingAs($superAdmin, 'web')->put(route('pit.admin.users.update', $targetUser), [
            'name' => 'Changed Name',
            'email' => 'target@example.com',
            'role_id' => $satkerRole->id,
            'work_unit_id' => $workUnit->id,
        ]);

        $targetUser->refresh();
        $this->assertTrue(Hash::check('original_password_12345678', $targetUser->password));
    }

    public function test_update_does_not_change_is_active()
    {
        $this->seedFixtures();

        $superAdmin = $this->createSuperAdmin();
        $workUnit = WorkUnit::first();
        $satkerRole = Role::where('slug', 'satker')->first();

        $targetUser = User::create([
            'name' => 'Target User',
            'email' => 'target@example.com',
            'password' => Hash::make('password12345678'),
        ]);
        $targetUser->role_id = $satkerRole->id;
        $targetUser->work_unit_id = $workUnit->id;
        $targetUser->is_active = false;
        $targetUser->save();

        $this->actingAs($superAdmin, 'web')->put(route('pit.admin.users.update', $targetUser), [
            'name' => 'Changed Name',
            'email' => 'target@example.com',
            'role_id' => $satkerRole->id,
            'work_unit_id' => $workUnit->id,
        ]);

        $targetUser->refresh();
        $this->assertFalse($targetUser->is_active);
    }

    public function test_user_id_not_found_returns_404()
    {
        $this->seedFixtures();

        $superAdmin = $this->createSuperAdmin();

        $response = $this->actingAs($superAdmin, 'web')->get(route('pit.admin.users.edit', 99999));

        $response->assertStatus(404);
    }

    public function test_null_work_unit_can_be_edited()
    {
        $this->seedFixtures();

        $superAdmin = $this->createSuperAdmin();
        $satkerRole = Role::where('slug', 'satker')->first();

        $targetUser = User::create([
            'name' => 'No Unit User',
            'email' => 'nounit@example.com',
            'password' => Hash::make('password12345678'),
        ]);
        $targetUser->role_id = $satkerRole->id;
        $targetUser->work_unit_id = null;
        $targetUser->is_active = true;
        $targetUser->save();

        $response = $this->actingAs($superAdmin, 'web')->get(route('pit.admin.users.edit', $targetUser));

        $response->assertStatus(200);
        $response->assertViewIs('pit.admin.users.form');
    }

    public function test_action_buttons_appear_with_permission()
    {
        $this->seedFixtures();

        $superAdmin = $this->createSuperAdmin();

        $response = $this->actingAs($superAdmin, 'web')->get(route('pit.admin.users.index'));

        $response->assertStatus(200);
        $response->assertSee('Tambah');
    }

    /** @test Bug CP-03.06C-FIX: role_id and work_unit_id persisted on store */
    public function test_new_account_persists_role_and_work_unit()
    {
        $this->seedFixtures();

        $superAdmin = $this->createSuperAdmin();
        $role = Role::where('slug', 'satker')->first();
        $workUnit = WorkUnit::first();

        $response = $this->actingAs($superAdmin, 'web')->post(route('pit.admin.users.store'), [
            'name' => 'New User',
            'email' => 'newuser@example.com',
            'password' => 'password12345678',
            'password_confirmation' => 'password12345678',
            'role_id' => $role->id,
            'work_unit_id' => $workUnit->id,
        ]);

        $response->assertRedirect(route('pit.admin.users.index'));
        $response->assertSessionHasNoErrors();

        $newUser = User::where('email', 'newuser@example.com')->first();
        $this->assertNotNull($newUser);
        $this->assertEquals($role->id, $newUser->role_id);
        $this->assertEquals($workUnit->id, $newUser->work_unit_id);
        $this->assertFalse($newUser->is_active);
    }

    /** @test Bug CP-03.06C-FIX: role_id and work_unit_id persisted on update */
    public function test_update_persists_role_and_work_unit()
    {
        $this->seedFixtures();

        $superAdmin = $this->createSuperAdmin();
        $satkerRole = Role::where('slug', 'satker')->first();
        $workUnit = WorkUnit::first();

        $targetUser = User::create([
            'name' => 'Target User',
            'email' => 'target@example.com',
            'password' => Hash::make('password12345678'),
        ]);
        $targetUser->role_id = null;
        $targetUser->work_unit_id = null;
        $targetUser->is_active = false;
        $targetUser->save();

        $response = $this->actingAs($superAdmin, 'web')->put(route('pit.admin.users.update', $targetUser), [
            'name' => 'Changed Name',
            'email' => ' TARGET@EXAMPLE.COM ',
            'role_id' => $satkerRole->id,
            'work_unit_id' => $workUnit->id,
        ]);

        $response->assertRedirect(route('pit.admin.users.index'));
        $response->assertSessionHasNoErrors();

        $targetUser->refresh();
        $this->assertEquals('Changed Name', $targetUser->name);
        $this->assertSame('target@example.com', $targetUser->email);
        $this->assertEquals($satkerRole->id, $targetUser->role_id);
        $this->assertEquals($workUnit->id, $targetUser->work_unit_id);
        $this->assertFalse($targetUser->is_active); // is_active should not change
    }

    public function test_update_rejects_case_insensitive_email_owned_by_another_account()
    {
        $this->seedFixtures();
        $admin = $this->createSuperAdmin();
        $target = User::factory()->create(['email' => 'target@example.com']);
        $other = User::factory()->create(['email' => 'Legacy@Example.com']);

        $this->actingAs($admin, 'web')->put(route('pit.admin.users.update', $target), [
            'name' => 'Changed Name',
            'email' => ' LEGACY@EXAMPLE.COM ',
            'id' => $other->id,
            'role_id' => Role::where('slug', 'satker')->value('id'),
            'work_unit_id' => WorkUnit::first()->id,
        ])->assertSessionHasErrors('email');

        $this->assertSame('target@example.com', $target->fresh()->email);
    }

    public static function accountWrites(): array
    {
        return ['create' => [false], 'update' => [true]];
    }

    #[DataProvider('accountWrites')]
    public function test_email_constraint_collision_after_validation_returns_a_field_error(bool $editing)
    {
        $this->seedFixtures();
        $admin = $this->createSuperAdmin();
        $target = User::factory()->create(['email' => 'target@example.com']);
        $email = 'claimed@example.com';

        // Simulate another writer claiming the email after the uniqueness query has read its result.
        DB::listen(function (QueryExecuted $query) use ($email) {
            if (str_contains($query->sql, 'LOWER(email) = ?') && in_array($email, $query->bindings, true)) {
                User::factory()->create(['email' => $email]);
            }
        });

        $this->writeAccount($admin, $target, $editing, [
            'email' => ' CLAIMED@EXAMPLE.COM ',
            'work_unit_id' => WorkUnit::first()->id,
        ])->assertSessionHasErrors('email');

        $this->assertSame(1, User::where('email', $email)->count());
        $this->assertSame('target@example.com', $target->fresh()->email);
    }

    #[DataProvider('accountWrites')]
    public function test_account_placement_rechecks_satker_after_initial_validation(bool $editing)
    {
        $this->seedFixtures();
        $admin = $this->createSuperAdmin();
        $target = User::factory()->create(['work_unit_id' => $admin->work_unit_id]);
        $destination = WorkUnit::whereKeyNot($admin->work_unit_id)->first();
        $email = 'placement@example.com';

        // Deactivate the destination immediately after the initial availability query reads it.
        DB::listen(function (QueryExecuted $query) use ($destination) {
            if (str_contains($query->sql, 'count(*) as "aggregate" from "work_units"') &&
                in_array((string) $destination->id, array_map('strval', $query->bindings), true)) {
                WorkUnit::whereKey($destination->id)->update(['is_active' => false]);
            }
        });

        $this->writeAccount($admin, $target, $editing, [
            'email' => $email,
            'work_unit_id' => $destination->id,
        ])->assertSessionHasErrors('work_unit_id');

        $this->assertFalse($destination->fresh()->is_active);
        $this->assertSame($admin->work_unit_id, $target->fresh()->work_unit_id);
        $this->assertDatabaseMissing('users', ['email' => $email]);
    }

    private function writeAccount(User $admin, User $target, bool $editing, array $overrides)
    {
        $payload = $overrides + [
            'name' => 'Changed Name',
            'role_id' => Role::where('slug', 'satker')->value('id'),
            'password' => 'password12345678',
            'password_confirmation' => 'password12345678',
        ];

        $this->actingAs($admin, 'web');

        return $editing
            ? $this->put(route('pit.admin.users.update', $target), $payload)
            : $this->post(route('pit.admin.users.store'), $payload);
    }
}
