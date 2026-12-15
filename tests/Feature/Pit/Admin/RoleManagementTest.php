<?php

namespace Tests\Feature\Pit\Admin;

use App\Models\Permission;
use App\Models\Role;
use App\Models\User;
use App\Models\WorkUnit;
use Illuminate\Database\Events\QueryExecuted;
use Illuminate\Support\Facades\DB;
use PHPUnit\Framework\Attributes\DataProvider;

class RoleManagementTest extends RoleAdminTestCase
{
    public static function endpoints(): array
    {
        return [
            'index' => ['GET', 'index', false, false],
            'create' => ['GET', 'create', false, true],
            'store' => ['POST', 'store', false, true],
            'edit' => ['GET', 'edit', true, true],
            'update' => ['PUT', 'update', true, true],
            'permissions' => ['GET', 'permissions', true, false],
            'permissions update' => ['PUT', 'permissions.update', true, true],
            'status' => ['PATCH', 'status', true, true],
        ];
    }

    #[DataProvider('endpoints')]
    public function test_role_routes_require_eligibility_and_actual_reserved_grants(
        string $method, string $action, bool $hasTarget, bool $manage
    ): void {
        $admin = $this->admin();
        $target = $this->role('pusat');
        $url = route('pit.admin.roles.'.$action, $hasTarget ? [$target] : []);
        $this->json($method, $url)->assertUnauthorized();

        $inactive = $this->customRole('inactive');
        $inactiveUnit = WorkUnit::where('code', '!=', '690558')->firstOrFail();
        $inactiveUnit->update(['is_active' => false]);

        foreach ([
            $this->account($admin->role, ['is_active' => false]),
            $this->account($inactive),
            $this->account($admin->role, ['work_unit_id' => $inactiveUnit->id]),
            $this->account($target),
        ] as $account) {
            $this->actingAs($account, 'web')->json($method, $url)->assertForbidden();
        }

        $custom = $this->customRole('forged', true);
        $custom->permissions()->attach(Permission::whereIn('key', ['roles.view', 'roles.manage'])->pluck('id'));
        $this->actingAs($this->account($custom), 'web')->json($method, $url)->assertForbidden();

        $root = $admin->role;
        $viewId = Permission::where('key', 'roles.view')->value('id');
        $manageId = Permission::where('key', 'roles.manage')->value('id');
        $root->permissions()->detach($manageId);
        $response = $this->actingAs($admin, 'web')->json($method, $url);
        $manage ? $response->assertForbidden() : $response->assertOk();

        $root->permissions()->attach($manageId);
        $root->permissions()->detach($viewId);
        $this->json($method, $url)->assertForbidden();
    }

    public function test_role_routes_have_no_delete_or_get_mutations(): void
    {
        $role = $this->role('satker');
        $this->actingAs($this->admin(), 'web');
        $this->delete(route('pit.admin.roles.update', $role))->assertMethodNotAllowed();
        $this->get(route('pit.admin.roles.update', $role))->assertMethodNotAllowed();
        $this->get(route('pit.admin.roles.status', $role))->assertMethodNotAllowed();
        $this->assertDatabaseHas('roles', ['id' => $role->id, 'is_active' => true]);
    }

    public function test_list_counts_filter_pagination_and_admin_menu(): void
    {
        $admin = $this->admin();
        $admin->role->permissions()->detach(Permission::whereIn('key', ['users.view', 'work_units.view', 'roles.manage'])->pluck('id'));
        $first = $this->customRole('timeline_extra');
        $first->permissions()->attach(Permission::where('key', 'timeline.view')->value('id'));
        $this->account($first, ['is_active' => false]);
        for ($i = 0; $i < 15; $i++) {
            $this->customRole('timeline_extra_'.str_pad((string) $i, 2, '0', STR_PAD_LEFT));
        }

        $this->actingAs($admin, 'web');
        $response = $this->get(route('pit.admin.roles.index', ['q' => 'timeline_extra', 'type' => 'custom', 'status' => 'inactive']));
        $response->assertOk()->assertSee('data-open="admin-roles"', false)
            ->assertDontSee('data-open="admin-users"', false)->assertDontSee('data-open="admin-work-units"', false)
            ->assertDontSee(route('pit.admin.roles.create'));
        $roles = $response->viewData('roles');
        $this->assertSame(16, $roles->total());
        $this->assertCount(15, $roles);
        $this->assertSame(1, $roles->first()->users_count);
        $this->assertSame(1, $roles->first()->permissions_count);
        $this->assertStringContainsString('status=inactive', $roles->nextPageUrl());
        $this->assertStringContainsString('type=custom', $roles->nextPageUrl());
        $this->assertStringContainsString('q=timeline_extra', $roles->nextPageUrl());
        $this->assertCount(1, $this->get($roles->nextPageUrl())->viewData('roles'));

        $this->assertSame(3, $this->get(route('pit.admin.roles.index', ['type' => 'default']))->viewData('roles')->total());
        $this->assertSame(['super_admin'], $this->get(route('pit.admin.roles.index', ['type' => 'system']))->viewData('roles')->pluck('slug')->all());
        $this->getJson(route('pit.admin.roles.index', ['type' => 'elsewhere']))->assertJsonValidationErrors('type');

        $this->get(route('pit.admin.roles.permissions', $admin->role))->assertOk()
            ->assertSee('Role dilindungi')->assertDontSee('name="permissions_present"', false);
        $this->get(route('pit.admin.roles.permissions', $first))->assertOk()
            ->assertSee('Anda hanya memiliki izin melihat.')->assertDontSee('name="permissions_present"', false);
    }

    public function test_create_persists_normalized_custom_role_and_grants(): void
    {
        $this->actingAs($this->admin(), 'web');
        $create = $this->get(route('pit.admin.roles.create'));
        $create->assertOk()->assertSee('name="permissions_present"', false)
            ->assertSee('name="_token"', false)->assertSee("data-pr-permission", false)
            ->assertDontSee('value="roles.manage"', false);
        $this->assertCount(28, $create->viewData('permissionCatalog'));

        $this->post(route('pit.admin.roles.store'), [
            'name' => 'Pengelola Timeline', 'slug' => ' TIMELINE_EDITOR ', 'description' => 'Agenda',
            'permissions_present' => '1', 'permissions' => ['timeline.update', 'timeline.view'],
            'activate' => '1', 'is_system' => true,
        ])->assertRedirect(route('pit.admin.roles.index'))->assertSessionHasNoErrors();

        $role = $this->role('timeline_editor');
        $this->assertSame('Pengelola Timeline', $role->name);
        $this->assertSame('Agenda', $role->description);
        $this->assertTrue($role->is_active);
        $this->assertFalse($role->is_system);
        $this->assertSame(['timeline.update', 'timeline.view'], $this->keys($role));
        $this->assertDatabaseHas('permission_role', [
            'role_id' => $role->id, 'permission_id' => Permission::where('key', 'timeline.view')->value('id'),
        ]);
    }

    public function test_inactive_role_can_be_empty_and_cannot_activate_until_it_has_a_view(): void
    {
        $this->actingAs($this->admin(), 'web')->post(route('pit.admin.roles.store'), [
            'name' => 'Draft', 'slug' => 'draft_role', 'permissions_present' => '1', 'is_active' => true,
        ])->assertRedirect(route('pit.admin.roles.index'));
        $role = $this->role('draft_role');
        $this->assertFalse($role->is_active);
        $this->assertSame([], $this->keys($role));

        $this->patch(route('pit.admin.roles.status', $role), $this->statusPayload('0', '1'))->assertSessionHasErrors('is_active');
        $this->assertFalse($role->fresh()->is_active);
        $this->put(route('pit.admin.roles.permissions.update', $role), $this->matrix($role, ['timeline.view']))
            ->assertSessionHasNoErrors();
        $this->assertFalse($role->fresh()->is_active);
        $this->patch(route('pit.admin.roles.status', $role), $this->statusPayload('0', '1'))->assertSessionHas('success');
        $this->assertTrue($role->fresh()->is_active);
        $this->patch(route('pit.admin.roles.status', $role), $this->statusPayload('0', '0'))->assertSessionHasErrors('is_active');
        $this->assertTrue($role->fresh()->is_active);

        $this->patch(route('pit.admin.roles.status', $role), $this->statusPayload('1', '0'))->assertSessionHas('success');
        $this->assertFalse($role->fresh()->is_active);
        $this->put(route('pit.admin.roles.permissions.update', $role), $this->matrix($role, []))->assertSessionHasNoErrors();
        $this->assertSame([], $this->keys($role));
    }

    public static function invalidCreatePayloads(): array
    {
        return [
            'duplicate slug' => [['slug' => ' CUSTOM_EXISTING '], 'slug'],
            'reserved root' => [['slug' => ' SUPER_ADMIN '], 'slug'],
            'reserved default' => [['slug' => 'pusat'], 'slug'],
            'slug invalid' => [['slug' => '9-action'], 'slug'],
            'sentinel missing' => [['permissions_present' => null], 'permissions_present'],
            'sentinel malformed' => [['permissions_present' => '0'], 'permissions_present'],
            'activation without view' => [['activate' => '1', 'permissions' => []], 'activate'],
            'unknown key' => [['permissions' => ['timeline.export']], 'permissions.0'],
            'unknown inserted in catalog' => [['permissions' => ['timeline.publish']], 'permissions.0'],
            'reserved key' => [['permissions' => ['roles.view']], 'permissions.0'],
            'numeric ID' => [['permissions' => [1]], 'permissions.0'],
            'nested permission' => [['permissions' => [['timeline.view']]], 'permissions.0'],
            'associative permissions' => [['permissions' => ['view' => 'timeline.view']], 'permissions'],
            'duplicate permissions' => [['permissions' => ['timeline.view', 'timeline.view']], 'permissions.1'],
            'non-array permissions' => [['permissions' => 'timeline.view'], 'permissions'],
            'view dependency' => [['permissions' => ['timeline.update', 'budgets.view']], 'permissions'],
        ];
    }

    #[DataProvider('invalidCreatePayloads')]
    public function test_invalid_create_payload_leaves_roles_and_pivot_unchanged(array $overrides, string $field): void
    {
        $admin = $this->admin();
        $this->customRole('custom_existing');
        $this->role('pusat')->delete();
        Permission::create(['key' => 'timeline.publish', 'name' => 'Unexpected', 'module' => 'timeline']);
        $counts = [Role::count(), DB::table('permission_role')->count()];
        $this->actingAs($admin, 'web')->postJson(route('pit.admin.roles.store'), $overrides + [
            'name' => 'Invalid', 'slug' => 'new_role', 'permissions_present' => '1',
        ])->assertUnprocessable()->assertJsonValidationErrors($field);
        $this->assertSame($counts, [Role::count(), DB::table('permission_role')->count()]);
    }

    public function test_unique_slug_race_returns_field_error(): void
    {
        $admin = $this->admin();
        DB::listen(function (QueryExecuted $query) {
            if (str_contains($query->sql, 'count(*)') && str_contains($query->sql, 'from "roles" where "slug"') &&
                in_array('contended_role', $query->bindings, true)) {
                $this->customRole('contended_role');
            }
        });

        $this->actingAs($admin, 'web')->postJson(route('pit.admin.roles.store'), [
            'name' => 'Contended', 'slug' => 'contended_role', 'permissions_present' => '1',
            'permissions' => ['timeline.view'],
        ])->assertJsonValidationErrors('slug');

        $role = $this->role('contended_role');
        $this->assertSame('contended_role', $role->name);
        $this->assertSame([], $this->keys($role));
    }

    public function test_system_roles_are_read_only_and_grants_are_preserved(): void
    {
        $admin = $this->admin();
        $system = $this->customRole('other_system', true);
        $system->is_system = true;
        $system->saveOrFail();

        $this->actingAs($admin, 'web');
        $rootView = $this->get(route('pit.admin.roles.permissions', $admin->role));
        $rootView->assertOk()->assertSee('Role dilindungi');
        $rootView->assertDontSee('name="permissions_present"', false)->assertDontSee('value="roles.view"', false);
        $this->assertCount(28, $rootView->viewData('assignedPermissionKeys'));

        foreach ([$admin->role, $system] as $role) {
            $this->get(route('pit.admin.roles.edit', $role))->assertForbidden();
            $this->put(route('pit.admin.roles.update', $role), [])->assertForbidden();
            $this->put(route('pit.admin.roles.permissions.update', $role), [])->assertForbidden();
            $this->patch(route('pit.admin.roles.status', $role), [])->assertForbidden();
        }

        $this->assertCount(28, $this->keys($admin->role));
        $this->assertTrue($admin->role->fresh()->is_active);
        $this->assertTrue($system->fresh()->is_system);
        $this->assertSame([], $this->keys($system));
    }

    public function test_status_blocks_linked_accounts_and_requires_confirmation(): void
    {
        $role = $this->role('satker');
        $account = $this->account($role);
        $this->actingAs($this->admin(), 'web');
        $endpoint = route('pit.admin.roles.status', $role);
        $this->patchJson($endpoint, ['is_active' => '0', 'expected_active' => '1'])->assertJsonValidationErrors('confirm_status');
        $this->patchJson($endpoint, $this->statusPayload('1', '0'))->assertJsonValidationErrors('is_active');
        $account->is_active = false;
        $account->saveOrFail();
        $this->patchJson($endpoint, $this->statusPayload('1', '0'))->assertJsonValidationErrors('is_active');
        $this->assertTrue($role->fresh()->is_active);
        $this->assertSame($role->id, $account->fresh()->role_id);
    }

    public function test_role_dropdown_and_server_only_allow_active_non_system_roles(): void
    {
        $admin = $this->admin();
        $active = $this->customRole('available_role', true);
        $active->permissions()->attach(Permission::where('key', 'timeline.view')->value('id'));
        $inactive = $this->customRole('inactive_role');
        $target = $this->account($this->role('satker'));

        $this->actingAs($admin, 'web');
        foreach ([route('pit.admin.users.create'), route('pit.admin.users.edit', $target)] as $url) {
            $ids = $this->get($url)->assertOk()->viewData('roles')->pluck('id')->all();
            $this->assertContains($active->id, $ids);
            $this->assertNotContains($inactive->id, $ids);
            $this->assertNotContains($admin->role_id, $ids);
        }

        foreach ([$inactive, $admin->role] as $disallowed) {
            $payload = $this->accountPayload($disallowed);
            $this->postJson(route('pit.admin.users.store'), $payload)->assertJsonValidationErrors('role_id');
            $this->putJson(route('pit.admin.users.update', $target), $payload)->assertJsonValidationErrors('role_id');
        }
        $this->post(route('pit.admin.users.store'), $this->accountPayload($active))->assertSessionHasNoErrors();
        $this->assertDatabaseHas('users', ['email' => 'placement@example.com', 'role_id' => $active->id]);
    }

    public function test_account_create_and_edit_revalidate_role_after_initial_validation(): void
    {
        $admin = $this->admin();
        $target = $this->account($this->role('satker'));
        $originalRole = $target->role_id;
        $this->actingAs($admin, 'web');

        foreach ([false, true] as $editing) {
            $destination = $this->customRole($editing ? 'edit_destination' : 'create_destination', true);
            DB::listen(function (QueryExecuted $query) use ($destination) {
                if (str_contains($query->sql, 'count(*)') && str_contains($query->sql, 'from "roles"') &&
                    in_array((string) $destination->id, array_map('strval', $query->bindings), true)) {
                    Role::whereKey($destination->id)->update(['is_active' => false]);
                }
            });

            $payload = $this->accountPayload($destination);
            $response = $editing
                ? $this->putJson(route('pit.admin.users.update', $target), $payload)
                : $this->postJson(route('pit.admin.users.store'), $payload);
            $response->assertJsonValidationErrors('role_id');
            $this->assertFalse($destination->fresh()->is_active);
        }
        $this->assertSame($originalRole, $target->fresh()->role_id);
        $this->assertDatabaseMissing('users', ['email' => 'placement@example.com']);
    }
}
