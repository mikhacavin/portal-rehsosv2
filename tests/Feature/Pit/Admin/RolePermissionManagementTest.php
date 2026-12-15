<?php

namespace Tests\Feature\Pit\Admin;

use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

class RolePermissionManagementTest extends RoleAdminTestCase
{
    public function test_metadata_and_grants_save_together_and_permission_only_keeps_identity(): void
    {
        $role = $this->role('pusat');
        $account = $this->account($role);
        $originalHash = $account->password;
        $this->actingAs($this->admin(), 'web');
        $this->get(route('pit.admin.roles.edit', $role))->assertOk()->assertSee('readonly', false);
        $this->put(route('pit.admin.roles.update', $role), $this->matrix($role, ['timeline.view']) + [
            'name' => 'Tim Pusat', 'description' => 'Agenda pusat', 'slug' => 'changed', 'is_active' => false, 'is_system' => true,
        ])->assertRedirect(route('pit.admin.roles.index'))->assertSessionHasNoErrors();

        $role->refresh();
        $this->assertSame('Tim Pusat', $role->name);
        $this->assertSame('Agenda pusat', $role->description);
        $this->assertSame('pusat', $role->slug);
        $this->assertTrue($role->is_active);
        $this->assertFalse($role->is_system);
        $this->assertSame(['timeline.view'], $this->keys($role));
        $this->assertSame($role->id, $account->fresh()->role_id);
        $this->assertSame($originalHash, $account->fresh()->password);

        $before = $role->getAttributes();
        $this->put(route('pit.admin.roles.permissions.update', $role), $this->matrix($role, ['documents.download', 'documents.view']) + [
            'name' => 'Ignore', 'description' => 'Ignore', 'activate' => '0', 'is_active' => false,
        ])->assertRedirect(route('pit.admin.roles.permissions', $role));
        $this->assertSame($before, $role->fresh()->getAttributes());
        $this->assertSame(['documents.download', 'documents.view'], $this->keys($role));
    }

    public function test_stale_grant_forms_cannot_overwrite_new_grants_or_refresh_the_stale_token(): void
    {
        $role = $this->role('satker');
        $this->actingAs($this->admin(), 'web');
        $edit = route('pit.admin.roles.edit', $role);
        $permissionPage = route('pit.admin.roles.permissions', $role);
        $old = $this->get($edit)->viewData('permissionVersion');
        $this->assertSame($old, $this->get($permissionPage)->viewData('permissionVersion'));

        $this->put(route('pit.admin.roles.permissions.update', $role), $this->matrix($role, ['timeline.view']))
            ->assertSessionHasNoErrors();
        foreach ([
            [route('pit.admin.roles.update', $role), $edit],
            [route('pit.admin.roles.permissions.update', $role), $permissionPage],
        ] as [$endpoint, $form]) {
            $this->from($form)->put($endpoint, [
                'name' => 'Stale changes', 'permissions_present' => '1', 'permissions' => ['links.view'], 'permission_version' => $old,
            ])->assertRedirect($form)->assertSessionHasErrors('permission_version');
            $this->get($form)->assertOk()->assertSee('name="permission_version" value="'.$old.'"', false);
            $this->assertSame(['timeline.view'], $this->keys($role));
            $this->assertSame('Satker', $role->fresh()->name);
        }
    }

    public function test_an_active_role_cannot_lose_all_views_from_either_form(): void
    {
        $role = $this->role('satker');
        $keys = $this->keys($role);
        $this->actingAs($this->admin(), 'web');
        foreach (['update', 'permissions.update'] as $action) {
            $this->putJson(route('pit.admin.roles.'.$action, $role), $this->matrix($role, []) + ['name' => 'Changed'])
                ->assertJsonValidationErrors('permissions');
        }
        $this->assertSame($keys, $this->keys($role));
        $this->assertSame('Satker', $role->fresh()->name);
    }

    public function test_grant_insert_failure_rolls_back_role_creation_and_edits(): void
    {
        $role = $this->role('satker');
        $keys = $this->keys($role);
        $this->actingAs($this->admin(), 'web');

        DB::unprepared("CREATE TEMP TRIGGER pit_test_pivot_failure BEFORE INSERT ON permission_role BEGIN
            SELECT RAISE(ABORT, 'simulated pivot write failure');
        END");
        try {
            $this->post(route('pit.admin.roles.store'), [
                'name' => 'Rollback role', 'slug' => 'rollback_role', 'permissions_present' => '1', 'permissions' => ['timeline.view'],
            ])->assertServerError();
            $this->assertDatabaseMissing('roles', ['slug' => 'rollback_role']);

            $this->put(route('pit.admin.roles.update', $role), $this->matrix($role, ['officials.view', 'links.view', 'links.update']) + [
                'name' => 'Rollback name', 'description' => 'Rollback description',
            ])->assertServerError();
            $this->assertSame('Satker', $role->fresh()->name);
            $this->assertNull($role->fresh()->description);
            $this->assertSame($keys, $this->keys($role));
        } finally {
            DB::unprepared('DROP TRIGGER pit_test_pivot_failure');
        }
    }

    public function test_custom_role_landing_sidebar_and_permission_revocation_on_next_request(): void
    {
        config(['session.driver' => 'database', 'session.connection' => 'sqlite', 'session.table' => 'sessions']);
        $admin = $this->admin();
        $this->actingAs($admin, 'web')->post(route('pit.admin.roles.store'), [
            'name' => 'Timeline user', 'slug' => 'timeline_user', 'permissions_present' => '1', 'activate' => '1',
            'permissions' => ['timeline.view'],
        ])->assertSessionHasNoErrors();
        $role = $this->role('timeline_user');
        $user = $this->account($role, ['password' => Hash::make('pit-fixture-password')]);
        $this->post(route('pit.logout'))->assertRedirect(route('pit.login'));
        $this->useSessionCookie();
        $login = $this->post(route('pit.store'), ['email' => $user->email, 'password' => 'pit-fixture-password'])
            ->assertRedirect(route('pit.timeline'));
        $cookie = $login->getCookie(config('session.cookie'));
        $this->assertNotNull($cookie);
        $sessionId = $cookie->getValue();
        $this->assertDatabaseHas('sessions', ['id' => $sessionId, 'user_id' => $user->id]);

        $this->useSessionCookie($sessionId);
        $html = $this->get(route('pit.timeline'))->assertOk()->getContent();
        $sidebar = Str::between($html, '<aside ', '</aside>');
        $this->assertStringContainsString('data-open="timeline"', $sidebar);
        foreach (['dashboard', 'performance', 'links', 'docs', 'people', 'admin-roles'] as $item) {
            $this->assertStringNotContainsString('data-open="'.$item.'"', $sidebar);
        }
        $this->assertStringNotContainsString('Administrasi', $sidebar);
        $this->get(route('pit.dashboard'))->assertForbidden();

        $this->useSessionCookie();
        $this->actingAs($admin, 'web')->put(route('pit.admin.roles.permissions.update', $role),
            $this->matrix($role, ['documents.view']))->assertSessionHasNoErrors();

        $this->useSessionCookie($sessionId);
        $this->get(route('pit.timeline'))->assertForbidden();
        $this->assertAuthenticatedAs($user, 'web');
        $this->get(route('pit.pusat-dokumen'))->assertOk();
    }

    private function useSessionCookie(?string $id = null): void
    {
        // Reset the state shared by Laravel's in-process test client between browser requests.
        Auth::forgetGuards();
        $this->app->forgetInstance('auth.driver');
        $session = $this->app['session']->driver();
        $session->flush();
        $session->setExists(false);
        $this->defaultCookies = [];

        if ($id !== null) {
            $this->withCookie(config('session.cookie'), $id);
        }
    }
}
