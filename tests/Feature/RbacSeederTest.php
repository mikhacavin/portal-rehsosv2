<?php

namespace Tests\Feature;

use App\Models\Permission;
use App\Models\Role;
use App\Models\User;
use Database\Seeders\RbacSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RbacSeederTest extends TestCase
{
    use RefreshDatabase;

    public function test_seeder_produces_four_roles_with_correct_slugs(): void
    {
        $this->seed(RbacSeeder::class);

        $this->assertSame(4, Role::count());
        $this->assertSame(['admin_pp', 'pusat', 'satker', 'super_admin'],
            Role::orderBy('slug')->pluck('slug')->toArray());
    }

    public function test_seeder_produces_twenty_eight_unique_permissions(): void
    {
        $this->seed(RbacSeeder::class);

        $this->assertSame(28, Permission::count());
        $this->assertSame(28, Permission::pluck('key')->unique()->count());
    }

    public function test_seeder_produces_sixty_seven_permission_assignments(): void
    {
        $this->seed(RbacSeeder::class);

        $this->assertSame(67, Role::first()->permissions()->count()
            + Role::where('slug', 'admin_pp')->first()->permissions()->count()
            + Role::where('slug', 'pusat')->first()->permissions()->count()
            + Role::where('slug', 'satker')->first()->permissions()->count());
    }

    public function test_super_admin_has_twenty_eight_permissions(): void
    {
        $this->seed(RbacSeeder::class);

        $superAdmin = Role::where('slug', 'super_admin')->first();
        $this->assertSame(28, $superAdmin->permissions()->count());
    }

    public function test_admin_pp_has_twenty_two_permissions_without_admin_permissions(): void
    {
        $this->seed(RbacSeeder::class);

        $adminPP = Role::where('slug', 'admin_pp')->first();
        $this->assertSame(22, $adminPP->permissions()->count());

        $adminKeys = $adminPP->permissions->pluck('key')->toArray();
        $this->assertNotContains('users.view', $adminKeys);
        $this->assertNotContains('users.manage', $adminKeys);
        $this->assertNotContains('roles.view', $adminKeys);
        $this->assertNotContains('roles.manage', $adminKeys);
        $this->assertNotContains('work_units.view', $adminKeys);
        $this->assertNotContains('work_units.manage', $adminKeys);
    }

    public function test_satker_has_the_default_upload_grant_in_addition_to_read_permissions(): void
    {
        $this->seed(RbacSeeder::class);

        $expected = [
            'budgets.download',
            'budgets.view',
            'dashboard.view',
            'documents.download',
            'documents.view',
            'links.view',
            'officials.view',
            'timeline.view',
        ];

        foreach (['pusat', 'satker'] as $slug) {
            $role = Role::where('slug', $slug)->first();
            $expectedForRole = $slug === 'satker' ? [...$expected, 'budgets.import'] : $expected;
            sort($expectedForRole);
            $this->assertSame(count($expectedForRole), $role->permissions()->count());
            $this->assertSame($expectedForRole, $role->permissions->pluck('key')->sort()->values()->toArray());
        }
    }

    public function test_only_super_admin_is_system_role(): void
    {
        $this->seed(RbacSeeder::class);

        $systemRoles = Role::where('is_system', true)->count();
        $this->assertSame(1, $systemRoles);

        $superAdmin = Role::where('slug', 'super_admin')->first();
        $this->assertTrue($superAdmin->is_system);
        $this->assertTrue($superAdmin->is_active);

        foreach (['admin_pp', 'pusat', 'satker'] as $slug) {
            $role = Role::where('slug', $slug)->first();
            $this->assertFalse($role->is_system);
        }
    }

    public function test_running_seeder_twice_produces_no_duplicates(): void
    {
        $this->seed(RbacSeeder::class);
        $this->seed(RbacSeeder::class);

        $this->assertSame(4, Role::count());
        $this->assertSame(28, Permission::count());
        $this->assertSame(67, $this->countPermissionAssignments());
    }

    public function test_seeder_does_not_overwrite_changed_role_name_and_status(): void
    {
        $this->seed(RbacSeeder::class);

        $role = Role::where('slug', 'pusat')->first();
        $role->name = 'Pusat Diubah';
        $role->is_active = false;
        $role->save();

        $this->seed(RbacSeeder::class);

        $role->refresh();
        $this->assertSame('Pusat Diubah', $role->name);
        $this->assertFalse($role->is_active);
    }

    public function test_seeder_does_not_restore_revoked_permissions(): void
    {
        $this->seed(RbacSeeder::class);

        $role = Role::where('slug', 'satker')->first();
        $permission = Permission::where('key', 'documents.download')->first();
        $role->permissions()->detach($permission->id);

        $this->seed(RbacSeeder::class);

        $role->refresh();
        $this->assertFalse($role->permissions->contains('key', 'documents.download'));
    }

    public function test_seeder_does_not_delete_custom_role_and_assignments(): void
    {
        $this->seed(RbacSeeder::class);

        $customRole = Role::create([
            'name' => 'Custom Role',
            'slug' => 'custom_role',
            'is_system' => false,
            'is_active' => true,
        ]);
        $permission = Permission::where('key', 'timeline.view')->firstOrFail();
        $customRole->permissions()->sync([$permission->id]);

        $this->seed(RbacSeeder::class);

        $this->assertSame(['timeline.view'], $customRole->fresh()->permissions()->pluck('key')->all());
        $this->assertSame(5, Role::count());
    }

    public function test_seeder_does_not_create_users(): void
    {
        $this->seed(RbacSeeder::class);

        $this->assertSame(0, User::count());
    }

    private function countPermissionAssignments(): int
    {
        $total = 0;
        foreach (Role::all() as $role) {
            $total += $role->permissions()->count();
        }

        return $total;
    }
}
