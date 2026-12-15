<?php

namespace Tests\Feature\Pit\Admin;

use App\Models\Role;
use App\Models\User;
use App\Models\WorkUnit;
use Database\Seeders\RbacSeeder;
use Database\Seeders\WorkUnitSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

abstract class RoleAdminTestCase extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed([WorkUnitSeeder::class, RbacSeeder::class]);
    }

    protected function role(string $slug): Role
    {
        return Role::where('slug', $slug)->firstOrFail();
    }

    protected function customRole(string $slug, bool $active = false): Role
    {
        $role = new Role(['slug' => $slug, 'name' => $slug]);
        $role->is_active = $active;
        $role->saveOrFail();

        return $role;
    }

    protected function admin(): User
    {
        return $this->account($this->role('super_admin'));
    }

    protected function account(Role $role, array $attributes = []): User
    {
        $account = User::factory()->make($attributes);
        $account->role_id = $role->id;
        $account->work_unit_id = $attributes['work_unit_id'] ?? WorkUnit::where('code', '690558')->value('id');
        $account->is_active = $attributes['is_active'] ?? true;
        $account->saveOrFail();

        return $account;
    }

    protected function keys(Role $role): array
    {
        return $role->permissions()->orderBy('permissions.key')->pluck('permissions.key')->all();
    }

    protected function matrix(Role $role, array $keys): array
    {
        return [
            'permission_version' => hash('sha256', json_encode($this->keys($role), JSON_THROW_ON_ERROR)),
            'permissions_present' => '1',
            'permissions' => $keys,
        ];
    }

    protected function statusPayload(string $expected, string $active): array
    {
        return ['expected_active' => $expected, 'is_active' => $active, 'confirm_status' => '1'];
    }

    protected function accountPayload(Role $role): array
    {
        return [
            'name' => 'Placement', 'email' => 'placement@example.com', 'role_id' => $role->id,
            'work_unit_id' => WorkUnit::where('code', '690558')->value('id'),
            'password' => 'pit-fixture-password', 'password_confirmation' => 'pit-fixture-password',
        ];
    }
}
