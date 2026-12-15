<?php

namespace Tests\Feature\Pit\Admin;

use App\Models\Role;
use App\Models\User;
use App\Models\WorkUnit;
use Database\Seeders\RbacSeeder;
use Database\Seeders\WorkUnitSeeder;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class UserAccessManagementTest extends TestCase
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


    public function test_guest_cannot_access_access_page()
    {
        $this->seedFixtures();
        $user = $this->createNormalUser();

        $response = $this->get(route('pit.admin.users.access', $user));

        $response->assertRedirect(route('pit.login'));
    }

    public function test_guest_cannot_update_status()
    {
        $this->seedFixtures();
        $user = $this->createNormalUser();

        $response = $this->patch(route('pit.admin.users.status', $user), [
            'is_active' => 0,
            'expected_active' => 1,
            'confirm_status' => 1,
        ]);

        $response->assertRedirect(route('pit.login'));
    }

    public function test_guest_cannot_reset_password()
    {
        $this->seedFixtures();
        $user = $this->createNormalUser();

        $response = $this->put(route('pit.admin.users.password', $user), [
            'password' => 'newpassword12345678',
            'password_confirmation' => 'newpassword12345678',
            'confirm_password' => 1,
        ]);

        $response->assertRedirect(route('pit.login'));
    }

    public function test_non_super_admin_cannot_access_access_page()
    {
        $this->seedFixtures();
        $actor = $this->createNormalUser(['email' => 'actor@example.com']);
        $target = $this->createNormalUser(['email' => 'target@example.com']);

        $response = $this->actingAs($actor, 'web')
            ->get(route('pit.admin.users.access', $target));

        $response->assertStatus(403);
    }

    public function test_super_admin_can_access_access_page()
    {
        $this->seedFixtures();
        $actor = $this->createSuperAdmin();
        $target = $this->createNormalUser(['email' => 'target@example.com']);

        $response = $this->actingAs($actor, 'web')
            ->get(route('pit.admin.users.access', $target));

        $response->assertStatus(200);
        $response->assertViewIs('pit.admin.users.access');
    }

    public function test_system_account_protected_on_access_page()
    {
        $this->seedFixtures();
        $actor = $this->createSuperAdmin();

        $systemRole = new Role(['name' => 'System Role', 'slug' => 'system_role']);
        $systemRole->is_system = true;
        $systemRole->is_active = true;
        $systemRole->saveOrFail();

        $workUnit = WorkUnit::first();
        $target = new User();
        $target->name = 'System User';
        $target->email = 'system@example.com';
        $target->password = Hash::make('password12345678');
        $target->role_id = $systemRole->id;
        $target->work_unit_id = $workUnit->id;
        $target->is_active = true;
        $target->saveOrFail();

        $response = $this->actingAs($actor, 'web')
            ->get(route('pit.admin.users.access', $target));

        $response->assertStatus(403);
    }

    public function test_super_admin_account_protected_on_access_page()
    {
        $this->seedFixtures();
        $actor = $this->createSuperAdmin(['email' => 'actor@example.com']);

        $superAdminRole = Role::where('slug', 'super_admin')->first();
        $workUnit = WorkUnit::first();
        $target = new User();
        $target->name = 'Other Super Admin';
        $target->email = 'othersuper@example.com';
        $target->password = Hash::make('password12345678');
        $target->role_id = $superAdminRole->id;
        $target->work_unit_id = $workUnit->id;
        $target->is_active = true;
        $target->saveOrFail();

        $response = $this->actingAs($actor, 'web')
            ->get(route('pit.admin.users.access', $target));

        $response->assertStatus(403);
    }

    public function test_current_user_cannot_access_own_access_page()
    {
        $this->seedFixtures();
        $actor = $this->createSuperAdmin();

        $response = $this->actingAs($actor, 'web')
            ->get(route('pit.admin.users.access', $actor));

        $response->assertStatus(403);
    }


    public function test_activate_user_with_valid_role_and_unit_succeeds()
    {
        $this->seedFixtures();
        $actor = $this->createSuperAdmin(['email' => 'actor@example.com']);

        $inactiveRole = Role::where('slug', 'satker')->first();
        $inactiveRole->update(['is_active' => true]);

        $workUnit = WorkUnit::first();
        $target = new User();
        $target->name = 'Inactive Target';
        $target->email = 'inactive_target@example.com';
        $target->password = Hash::make('password12345678');
        $target->role_id = $inactiveRole->id;
        $target->work_unit_id = $workUnit->id;
        $target->is_active = false;
        $target->saveOrFail();

        $response = $this->actingAs($actor, 'web')
            ->patch(route('pit.admin.users.status', $target), [
                'is_active' => 1,
                'expected_active' => 0,
                'confirm_status' => 1,
            ]);

        $response->assertStatus(302);
        $response->assertRedirect(route('pit.admin.users.access', $target));
        $this->assertTrue($target->fresh()->is_active);
    }

    public function test_activate_without_role_or_unit_fails()
    {
        $this->seedFixtures();
        $actor = $this->createSuperAdmin(['email' => 'actor@example.com']);

        $workUnit = WorkUnit::first();
        $target = new User();
        $target->name = 'No Role Target';
        $target->email = 'no_role_target@example.com';
        $target->password = Hash::make('password12345678');
        $target->role_id = null;
        $target->work_unit_id = $workUnit->id;
        $target->is_active = false;
        $target->saveOrFail();

        $response = $this->actingAs($actor, 'web')
            ->patch(route('pit.admin.users.status', $target), [
                'is_active' => 1,
                'expected_active' => 0,
                'confirm_status' => 1,
            ]);

        $response->assertStatus(302);
        $this->assertFalse($target->fresh()->is_active);
    }

    public function test_activate_with_inactive_role_fails()
    {
        $this->seedFixtures();
        $actor = $this->createSuperAdmin(['email' => 'actor@example.com']);

        $inactiveRole = new Role(['name' => 'Inactive Role', 'slug' => 'inactive_role']);
        $inactiveRole->is_active = false;
        $inactiveRole->saveOrFail();

        $workUnit = WorkUnit::first();
        $target = new User();
        $target->name = 'Target';
        $target->email = 'target@example.com';
        $target->password = Hash::make('password12345678');
        $target->role_id = $inactiveRole->id;
        $target->work_unit_id = $workUnit->id;
        $target->is_active = false;
        $target->saveOrFail();

        $response = $this->actingAs($actor, 'web')
            ->patch(route('pit.admin.users.status', $target), [
                'is_active' => 1,
                'expected_active' => 0,
                'confirm_status' => 1,
            ]);

        $response->assertStatus(302);
        $this->assertFalse($target->fresh()->is_active);
    }


    public function test_status_payload_invalid_fails()
    {
        $this->seedFixtures();
        $actor = $this->createSuperAdmin(['email' => 'actor@example.com']);

        $target = $this->createNormalUser(['email' => 'target@example.com', 'is_active' => true]);

        $response = $this->actingAs($actor, 'web')
            ->patch(route('pit.admin.users.status', $target), [
                'is_active' => 99,
                'expected_active' => 1,
                'confirm_status' => 1,
            ]);

        $response->assertStatus(302);
        $response->assertSessionHasErrors('is_active');
    }

    public function test_status_request_without_confirmation_fails()
    {
        $this->seedFixtures();
        $actor = $this->createSuperAdmin(['email' => 'actor@example.com']);

        $target = $this->createNormalUser(['email' => 'target@example.com', 'is_active' => true]);

        $response = $this->actingAs($actor, 'web')
            ->patch(route('pit.admin.users.status', $target), [
                'is_active' => 0,
                'expected_active' => 1,
            ]);

        $response->assertStatus(302);
        $response->assertSessionHasErrors('confirm_status');
    }

    public function test_stale_expected_active_fails()
    {
        $this->seedFixtures();
        $actor = $this->createSuperAdmin(['email' => 'actor@example.com']);

        $target = new User();
        $target->name = 'Stale Target';
        $target->email = 'stale@example.com';
        $target->password = Hash::make('password12345678');
        $target->role_id = Role::where('slug', 'satker')->first()->id;
        $target->work_unit_id = WorkUnit::first()->id;
        $target->is_active = true;
        $target->saveOrFail();

        // Another admin changes status first
        $target->is_active = false;
        $target->saveOrFail();

        $response = $this->actingAs($actor, 'web')
            ->patch(route('pit.admin.users.status', $target), [
                'is_active' => 0,
                'expected_active' => 1,
                'confirm_status' => 1,
            ]);

        $response->assertStatus(302);
        $response->assertSessionHas('error');
        $this->assertFalse($target->fresh()->is_active);
    }

    public function test_deactivate_user_succeeds()
    {
        $this->seedFixtures();
        $actor = $this->createSuperAdmin(['email' => 'actor@example.com']);

        $target = $this->createNormalUser(['email' => 'target@example.com', 'is_active' => true]);

        $response = $this->actingAs($actor, 'web')
            ->patch(route('pit.admin.users.status', $target), [
                'is_active' => 0,
                'expected_active' => 1,
                'confirm_status' => 1,
            ]);

        $response->assertStatus(302);
        $response->assertRedirect(route('pit.admin.users.access', $target));
        $this->assertFalse($target->fresh()->is_active);
    }

    public function test_inactive_user_cannot_login()
    {
        $this->seedFixtures();
        $actor = $this->createSuperAdmin(['email' => 'actor@example.com']);

        $target = $this->createNormalUser(['email' => 'target@example.com', 'is_active' => true]);

        // Deactivate target
        $this->actingAs($actor, 'web')
            ->patch(route('pit.admin.users.status', $target), [
                'is_active' => 0,
                'expected_active' => 1,
                'confirm_status' => 1,
            ]);

        // Try to login as target in a separate browser session.
        $this->useBrowserSession();
        $response = $this->post(route('pit.store'), [
            'email' => 'target@example.com',
            'password' => 'password12345678',
        ]);

        $response->assertStatus(302);
        $response->assertSessionHasErrors('email');
        $this->assertGuest();
    }

    public function test_status_update_does_not_change_other_attributes()
    {
        $this->seedFixtures();
        $actor = $this->createSuperAdmin(['email' => 'actor@example.com']);

        $workUnit = WorkUnit::first();
        $role = Role::where('slug', 'satker')->first();

        $target = new User();
        $target->name = 'Original Name';
        $target->email = 'original@example.com';
        $target->password = Hash::make('password12345678');
        $target->role_id = $role->id;
        $target->work_unit_id = $workUnit->id;
        $target->is_active = true;
        $target->saveOrFail();

        $originalName = $target->name;
        $originalEmail = $target->email;
        $originalRoleId = $target->role_id;
        $originalWorkUnitId = $target->work_unit_id;

        $this->actingAs($actor, 'web')
            ->patch(route('pit.admin.users.status', $target), [
                'is_active' => 0,
                'expected_active' => 1,
                'confirm_status' => 1,
            ]);

        $target->refresh();
        $this->assertEquals($originalName, $target->name);
        $this->assertEquals($originalEmail, $target->email);
        $this->assertEquals($originalRoleId, $target->role_id);
        $this->assertEquals($originalWorkUnitId, $target->work_unit_id);
        $this->assertFalse($target->is_active);
    }


    public function test_reset_password_stored_as_hash()
    {
        $this->seedFixtures();
        $actor = $this->createSuperAdmin(['email' => 'actor@example.com']);

        $target = $this->createNormalUser(['email' => 'target@example.com']);

        $response = $this->actingAs($actor, 'web')
            ->put(route('pit.admin.users.password', $target), [
                'password' => 'newpassword12345678',
                'password_confirmation' => 'newpassword12345678',
                'confirm_password' => 1,
            ]);

        $response->assertStatus(302);
        $response->assertRedirect(route('pit.admin.users.access', $target));

        $target->refresh();
        $this->assertNotEquals('password12345678', $target->password);
        $this->assertTrue(Hash::check('newpassword12345678', $target->password));
    }

    public function test_old_password_invalid_after_reset()
    {
        $this->seedFixtures();
        $actor = $this->createSuperAdmin(['email' => 'actor@example.com']);

        $target = $this->createNormalUser(['email' => 'target@example.com']);

        $this->actingAs($actor, 'web')
            ->put(route('pit.admin.users.password', $target), [
                'password' => 'newpassword12345678',
                'password_confirmation' => 'newpassword12345678',
                'confirm_password' => 1,
            ]);

        // Old password should not work
        $this->assertFalse(Hash::check('password12345678', $target->fresh()->password));
        // New password should work
        $this->assertTrue(Hash::check('newpassword12345678', $target->fresh()->password));
    }

    public function test_password_too_short_fails()
    {
        $this->seedFixtures();
        $actor = $this->createSuperAdmin(['email' => 'actor@example.com']);

        $target = $this->createNormalUser(['email' => 'target@example.com']);

        $response = $this->actingAs($actor, 'web')
            ->put(route('pit.admin.users.password', $target), [
                'password' => 'short',
                'password_confirmation' => 'short',
                'confirm_password' => 1,
            ]);

        $response->assertStatus(302);
        $response->assertSessionHasErrors('password');
    }

    public function test_password_confirmation_mismatch_fails()
    {
        $this->seedFixtures();
        $actor = $this->createSuperAdmin(['email' => 'actor@example.com']);

        $target = $this->createNormalUser(['email' => 'target@example.com']);

        $response = $this->actingAs($actor, 'web')
            ->put(route('pit.admin.users.password', $target), [
                'password' => 'newpassword12345678',
                'password_confirmation' => 'differentpassword12345678',
                'confirm_password' => 1,
            ]);

        $response->assertStatus(302);
        $response->assertSessionHasErrors('password');
    }

    public function test_reset_password_does_not_change_status_role_unit()
    {
        $this->seedFixtures();
        $actor = $this->createSuperAdmin(['email' => 'actor@example.com']);

        $workUnit = WorkUnit::first();
        $role = Role::where('slug', 'satker')->first();

        $target = new User();
        $target->name = 'Target';
        $target->email = 'target@example.com';
        $target->password = Hash::make('password12345678');
        $target->role_id = $role->id;
        $target->work_unit_id = $workUnit->id;
        $target->is_active = true;
        $target->saveOrFail();

        $originalIsActive = $target->is_active;
        $originalRoleId = $target->role_id;
        $originalWorkUnitId = $target->work_unit_id;

        $this->actingAs($actor, 'web')
            ->put(route('pit.admin.users.password', $target), [
                'password' => 'newpassword12345678',
                'password_confirmation' => 'newpassword12345678',
                'confirm_password' => 1,
            ]);

        $target->refresh();
        $this->assertEquals($originalIsActive, $target->is_active);
        $this->assertEquals($originalRoleId, $target->role_id);
        $this->assertEquals($originalWorkUnitId, $target->work_unit_id);
    }


    public function test_deactivation_revokes_target_sessions_even_after_reactivation()
    {
        config(['session.driver' => 'database', 'session.connection' => 'sqlite', 'session.table' => 'sessions']);
        $actor = $this->createSuperAdmin();
        $target = $this->createNormalUser();
        $targetSession = $this->loginForSession($target);
        $actorSession = $this->loginForSession($actor);

        $this->useBrowserSession($actorSession);
        $this->patch(route('pit.admin.users.status', $target), [
            'is_active' => '0', 'expected_active' => '0', 'confirm_status' => '1',
        ])->assertSessionHas('error');
        $this->assertTrue($target->fresh()->is_active);
        $this->assertDatabaseHas('sessions', ['id' => $targetSession, 'user_id' => $target->id]);

        $this->useBrowserSession($actorSession);
        $this->patch(route('pit.admin.users.status', $target), [
            'is_active' => '0', 'expected_active' => '1', 'confirm_status' => '1',
        ])->assertRedirect(route('pit.admin.users.access', $target))->assertSessionHas('success');
        $this->assertFalse($target->fresh()->is_active);
        $this->assertDatabaseMissing('sessions', ['id' => $targetSession]);

        $this->useBrowserSession($actorSession);
        $this->patch(route('pit.admin.users.status', $target), [
            'is_active' => '1', 'expected_active' => '0', 'confirm_status' => '1',
        ])->assertSessionHas('success');
        $this->assertTrue($target->fresh()->is_active);

        $this->useBrowserSession($targetSession);
        $this->get(route('pit.dashboard'))->assertRedirect(route('pit.login'));
        $this->assertGuest('web');
    }

    public function test_other_users_sessions_intact_after_deactivation()
    {
        config(['session.driver' => 'database', 'session.connection' => 'sqlite', 'session.table' => 'sessions']);
        $actor = $this->createSuperAdmin();
        $target = $this->createNormalUser(['email' => 'target@example.com']);
        $other = $this->createNormalUser(['email' => 'other@example.com']);
        $targetSession = $this->loginForSession($target);
        $otherSession = $this->loginForSession($other);
        $actorSession = $this->loginForSession($actor);

        $this->useBrowserSession($actorSession);
        $this->patch(route('pit.admin.users.status', $target), [
            'is_active' => '0', 'expected_active' => '1', 'confirm_status' => '1',
        ])->assertSessionHas('success');
        $this->assertDatabaseMissing('sessions', ['id' => $targetSession]);
        $this->assertDatabaseHas('sessions', ['id' => $otherSession, 'user_id' => $other->id]);

        $this->useBrowserSession($otherSession);
        $this->get(route('pit.dashboard'))->assertOk();
        $this->assertAuthenticatedAs($other, 'web');
    }

    public function test_password_reset_revokes_sessions_on_the_configured_connection_and_table()
    {
        config([
            'database.connections.pit_session_test' => config('database.connections.sqlite'),
            'session.driver' => 'database',
            'session.connection' => 'pit_session_test',
            'session.table' => 'pit_test_sessions',
        ]);

        Schema::connection('pit_session_test')->create('pit_test_sessions', function (Blueprint $table) {
            $table->string('id')->primary();
            $table->foreignId('user_id')->nullable()->index();
            $table->string('ip_address', 45)->nullable();
            $table->text('user_agent')->nullable();
            $table->longText('payload');
            $table->integer('last_activity')->index();
        });

        $actor = $this->createSuperAdmin();
        $target = $this->createNormalUser(['email' => 'target@example.com']);
        $other = $this->createNormalUser(['email' => 'other@example.com']);
        $target->remember_token = 'previous-remember-token';
        $target->saveOrFail();

        $targetSession = $this->loginForSession($target);
        $secondTargetSession = $this->loginForSession($target);
        $otherSession = $this->loginForSession($other);
        $actorSession = $this->loginForSession($actor);

        $this->useBrowserSession($actorSession);
        $this->put(route('pit.admin.users.password', $target), [
            'password' => 'newpassword12345678',
            'password_confirmation' => 'newpassword12345678',
            'confirm_password' => '1',
        ])->assertRedirect(route('pit.admin.users.access', $target))->assertSessionHas('success');

        $this->assertDatabaseMissing('pit_test_sessions', ['user_id' => $target->id], 'pit_session_test');
        $this->assertDatabaseHas('pit_test_sessions', ['id' => $otherSession, 'user_id' => $other->id], 'pit_session_test');
        $this->assertNotEmpty($target->fresh()->remember_token);
        $this->assertNotSame('previous-remember-token', $target->fresh()->remember_token);
        $this->assertTrue($target->fresh()->is_active);

        foreach ([$targetSession, $secondTargetSession] as $oldSession) {
            $this->useBrowserSession($oldSession);
            $this->get(route('pit.dashboard'))->assertRedirect(route('pit.login'));
            $this->assertGuest('web');
        }

        $this->useBrowserSession($otherSession);
        $this->get(route('pit.dashboard'))->assertOk();
        $this->assertAuthenticatedAs($other, 'web');

        $this->useBrowserSession();
        $this->post(route('pit.store'), [
            'email' => $target->email,
            'password' => 'password12345678',
        ])->assertSessionHasErrors('email');
        $this->assertGuest('web');

        $newSession = $this->loginForSession($target, 'newpassword12345678');
        $this->useBrowserSession($newSession);
        $this->get(route('pit.dashboard'))->assertOk();
        $this->assertAuthenticatedAs($target, 'web');
    }

    private function useBrowserSession(?string $id = null): void
    {
        // Clear per-request state retained by Laravel's in-process HTTP test client.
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

    private function loginForSession(User $user, string $password = 'password12345678'): string
    {
        $this->useBrowserSession();
        $response = $this->post(route('pit.store'), ['email' => $user->email, 'password' => $password]);
        $response->assertRedirect(route('pit.dashboard'));
        $this->assertAuthenticatedAs($user, 'web');
        $cookie = $response->getCookie(config('session.cookie'));
        $this->assertNotNull($cookie);
        $id = $cookie->getValue();

        $this->assertDatabaseHas(config('session.table'), ['id' => $id, 'user_id' => $user->id], config('session.connection'));

        return $id;
    }

    public function test_unknown_user_id_returns_404()
    {
        $this->seedFixtures();
        $actor = $this->createSuperAdmin(['email' => 'actor@example.com']);

        $response = $this->actingAs($actor, 'web')
            ->get(route('pit.admin.users.access', 99999));

        $response->assertStatus(404);
    }

    /** @test CP-03.06C-FIX.2: confirm_status with string "1" */
    public function test_activate_with_string_confirm_status_succeeds()
    {
        $this->seedFixtures();
        $actor = $this->createSuperAdmin(['email' => 'actor@example.com']);

        $role = Role::where('slug', 'satker')->first();
        $role->update(['is_active' => true]);
        $workUnit = WorkUnit::first();

        $target = new User();
        $target->name = 'Inactive Target';
        $target->email = 'inactive_target@example.com';
        $target->password = Hash::make('password12345678');
        $target->role_id = $role->id;
        $target->work_unit_id = $workUnit->id;
        $target->is_active = false;
        $target->saveOrFail();

        $response = $this->actingAs($actor, 'web')
            ->patch(route('pit.admin.users.status', $target), [
                'is_active' => '1',
                'expected_active' => '0',
                'confirm_status' => '1',
            ]);

        $response->assertStatus(302);
        $response->assertSessionHasNoErrors();
        $this->assertTrue($target->fresh()->is_active);
    }

    /** @test CP-03.06C-FIX.2: deactivate with string confirm_status */
    public function test_deactivate_with_string_confirm_status_succeeds()
    {
        $this->seedFixtures();
        $actor = $this->createSuperAdmin(['email' => 'actor@example.com']);

        $target = $this->createNormalUser(['email' => 'target@example.com', 'is_active' => true]);

        $response = $this->actingAs($actor, 'web')
            ->patch(route('pit.admin.users.status', $target), [
                'is_active' => '0',
                'expected_active' => '1',
                'confirm_status' => '1',
            ]);

        $response->assertStatus(302);
        $response->assertSessionHasNoErrors();
        $this->assertFalse($target->fresh()->is_active);
    }

    /** @test CP-03.06C-FIX.2: reset password with string confirm_password */
    public function test_reset_password_with_string_confirm_password_succeeds()
    {
        $this->seedFixtures();
        $actor = $this->createSuperAdmin(['email' => 'actor@example.com']);

        $target = $this->createNormalUser(['email' => 'target@example.com']);

        $response = $this->actingAs($actor, 'web')
            ->put(route('pit.admin.users.password', $target), [
                'password' => 'newpassword12345678',
                'password_confirmation' => 'newpassword12345678',
                'confirm_password' => '1',
            ]);

        $response->assertStatus(302);
        $response->assertSessionHasNoErrors();
        $this->assertTrue(Hash::check('newpassword12345678', $target->fresh()->password));
    }

    /** @test CP-03.06C-FIX.2: reset password rotates remember token */
    public function test_reset_password_rotates_remember_token()
    {
        $this->seedFixtures();
        $actor = $this->createSuperAdmin(['email' => 'actor@example.com']);

        $target = $this->createNormalUser(['email' => 'target@example.com']);
        $target->forceFill(['remember_token' => 'old-token-123'])->save();

        $this->actingAs($actor, 'web')
            ->put(route('pit.admin.users.password', $target), [
                'password' => 'newpassword12345678',
                'password_confirmation' => 'newpassword12345678',
                'confirm_password' => 1,
            ]);

        $target->refresh();
        $this->assertNotEquals('old-token-123', $target->remember_token);
        $this->assertNotNull($target->remember_token);
    }

    /** @test CP-03.06C-FIX.2: missing confirm_status rejected */
    public function test_activate_without_confirm_status_rejected()
    {
        $this->seedFixtures();
        $actor = $this->createSuperAdmin(['email' => 'actor@example.com']);

        $target = $this->createNormalUser(['email' => 'target@example.com', 'is_active' => true]);

        $response = $this->actingAs($actor, 'web')
            ->patch(route('pit.admin.users.status', $target), [
                'is_active' => '0',
                'expected_active' => '1',
            ]);

        $response->assertStatus(302);
        $response->assertSessionHasErrors('confirm_status');
    }

    /** @test CP-03.06C-FIX.2: confirm_status "0" rejected */
    public function test_activate_with_confirm_status_zero_rejected()
    {
        $this->seedFixtures();
        $actor = $this->createSuperAdmin(['email' => 'actor@example.com']);

        $target = $this->createNormalUser(['email' => 'target@example.com', 'is_active' => false]);

        $response = $this->actingAs($actor, 'web')
            ->patch(route('pit.admin.users.status', $target), [
                'is_active' => '1',
                'expected_active' => '0',
                'confirm_status' => '0',
            ]);

        $response->assertStatus(302);
        $response->assertSessionHasErrors('confirm_status');
    }

    /** @test CP-03.06C-FIX.2: confirm_status "false" rejected */
    public function test_activate_with_confirm_status_false_rejected()
    {
        $this->seedFixtures();
        $actor = $this->createSuperAdmin(['email' => 'actor@example.com']);

        $target = $this->createNormalUser(['email' => 'target@example.com', 'is_active' => false]);

        $response = $this->actingAs($actor, 'web')
            ->patch(route('pit.admin.users.status', $target), [
                'is_active' => '1',
                'expected_active' => '0',
                'confirm_status' => 'false',
            ]);

        $response->assertStatus(302);
        $response->assertSessionHasErrors('confirm_status');
    }

    /** @test CP-03.06C-FIX.2: missing confirm_password rejected */
    public function test_reset_password_without_confirm_password_rejected()
    {
        $this->seedFixtures();
        $actor = $this->createSuperAdmin(['email' => 'actor@example.com']);

        $target = $this->createNormalUser(['email' => 'target@example.com']);

        $response = $this->actingAs($actor, 'web')
            ->put(route('pit.admin.users.password', $target), [
                'password' => 'newpassword12345678',
                'password_confirmation' => 'newpassword12345678',
            ]);

        $response->assertStatus(302);
        $response->assertSessionHasErrors('confirm_password');
    }

    /** @test CP-03.06C-FIX.2: confirm_password "0" rejected */
    public function test_reset_password_with_confirm_password_zero_rejected()
    {
        $this->seedFixtures();
        $actor = $this->createSuperAdmin(['email' => 'actor@example.com']);

        $target = $this->createNormalUser(['email' => 'target@example.com']);

        $response = $this->actingAs($actor, 'web')
            ->put(route('pit.admin.users.password', $target), [
                'password' => 'newpassword12345678',
                'password_confirmation' => 'newpassword12345678',
                'confirm_password' => '0',
            ]);

        $response->assertStatus(302);
        $response->assertSessionHasErrors('confirm_password');
    }

    /** @test CP-03.06C-FIX.2: stale expected_active still rejected */
    public function test_stale_expected_active_still_rejected()
    {
        $this->seedFixtures();
        $actor = $this->createSuperAdmin(['email' => 'actor@example.com']);

        $target = new User();
        $target->name = 'Stale Target';
        $target->email = 'stale@example.com';
        $target->password = Hash::make('password12345678');
        $target->role_id = Role::where('slug', 'satker')->first()->id;
        $target->work_unit_id = WorkUnit::first()->id;
        $target->is_active = true;
        $target->saveOrFail();

        $target->is_active = false;
        $target->saveOrFail();

        $response = $this->actingAs($actor, 'web')
            ->patch(route('pit.admin.users.status', $target), [
                'is_active' => '0',
                'expected_active' => '1',
                'confirm_status' => '1',
            ]);

        $response->assertStatus(302);
        $response->assertSessionHas('error');
        $this->assertFalse($target->fresh()->is_active);
    }

    /** @test CP-03.06C-FIX.2: password exactly 8 chars accepted on create */
    public function test_create_with_8_char_password_succeeds()
    {
        $this->seedFixtures();
        $superAdmin = $this->createSuperAdmin();
        $role = Role::where('slug', 'satker')->first();
        $workUnit = WorkUnit::first();

        $response = $this->actingAs($superAdmin, 'web')->post(route('pit.admin.users.store'), [
            'name' => 'New User',
            'email' => 'newuser@example.com',
            'password' => 'pass1234',
            'password_confirmation' => 'pass1234',
            'role_id' => $role->id,
            'work_unit_id' => $workUnit->id,
        ]);

        $response->assertRedirect(route('pit.admin.users.index'));
        $response->assertSessionHasNoErrors();

        $newUser = User::where('email', 'newuser@example.com')->first();
        $this->assertNotNull($newUser);
        $this->assertTrue(Hash::check('pass1234', $newUser->password));
    }

    /** @test CP-03.06C-FIX.2: password exactly 8 chars accepted on reset */
    public function test_reset_with_8_char_password_succeeds()
    {
        $this->seedFixtures();
        $actor = $this->createSuperAdmin(['email' => 'actor@example.com']);

        $target = $this->createNormalUser(['email' => 'target@example.com']);

        $response = $this->actingAs($actor, 'web')
            ->put(route('pit.admin.users.password', $target), [
                'password' => 'pass1234',
                'password_confirmation' => 'pass1234',
                'confirm_password' => 1,
            ]);

        $response->assertStatus(302);
        $response->assertSessionHasNoErrors();
        $this->assertTrue(Hash::check('pass1234', $target->fresh()->password));
    }

    /** @test CP-03.06C-FIX.2: password 7 chars rejected */
    public function test_create_with_7_char_password_rejected()
    {
        $this->seedFixtures();
        $superAdmin = $this->createSuperAdmin();
        $role = Role::where('slug', 'satker')->first();
        $workUnit = WorkUnit::first();

        $response = $this->actingAs($superAdmin, 'web')->post(route('pit.admin.users.store'), [
            'name' => 'New User',
            'email' => 'newuser@example.com',
            'password' => 'pass123',
            'password_confirmation' => 'pass123',
            'role_id' => $role->id,
            'work_unit_id' => $workUnit->id,
        ]);

        $response->assertStatus(302);
        $response->assertSessionHasErrors('password');
    }

    /** @test CP-03.06C-FIX.2: password confirmation mismatch rejected */
    public function test_reset_with_password_mismatch_rejected()
    {
        $this->seedFixtures();
        $actor = $this->createSuperAdmin(['email' => 'actor@example.com']);

        $target = $this->createNormalUser(['email' => 'target@example.com']);

        $response = $this->actingAs($actor, 'web')
            ->put(route('pit.admin.users.password', $target), [
                'password' => 'newpassword12345678',
                'password_confirmation' => 'differentpass12345678',
                'confirm_password' => 1,
            ]);

        $response->assertStatus(302);
        $response->assertSessionHasErrors('password');
    }

    /** @test CP-03.06C-FIX.2: activated account can login with new password */
    public function test_activated_account_can_login_with_new_password()
    {
        $this->seedFixtures();
        $actor = $this->createSuperAdmin(['email' => 'actor@example.com']);

        $role = Role::where('slug', 'satker')->first();
        $role->update(['is_active' => true]);
        $workUnit = WorkUnit::first();

        $target = new User();
        $target->name = 'Target';
        $target->email = 'target@example.com';
        $target->password = Hash::make('password12345678');
        $target->role_id = $role->id;
        $target->work_unit_id = $workUnit->id;
        $target->is_active = false;
        $target->saveOrFail();

        // Activate
        $this->actingAs($actor, 'web')
            ->patch(route('pit.admin.users.status', $target), [
                'is_active' => '1',
                'expected_active' => '0',
                'confirm_status' => '1',
            ]);

        // Reset password
        $this->actingAs($actor, 'web')
            ->put(route('pit.admin.users.password', $target), [
                'password' => 'newpassword12345678',
                'password_confirmation' => 'newpassword12345678',
                'confirm_password' => 1,
            ]);

        // Login with new password in a separate browser session.
        $this->useBrowserSession();
        $response = $this->post(route('pit.store'), [
            'email' => 'target@example.com',
            'password' => 'newpassword12345678',
        ]);

        $response->assertRedirect(route('pit.dashboard'));
        $this->assertAuthenticatedAs($target, 'web');
    }
    public static function bcryptPasswordInputs(): array
    {
        return [
            'create at 72 bytes' => [false, 36, true],
            'create above 72 bytes' => [false, 37, false],
            'reset at 72 bytes' => [true, 36, true],
            'reset above 72 bytes' => [true, 37, false],
        ];
    }

    #[DataProvider('bcryptPasswordInputs')]
    public function test_bcrypt_password_byte_limit(bool $reset, int $length, bool $accepted)
    {
        config(['hashing.driver' => 'bcrypt']);
        $actor = $this->createSuperAdmin();
        $target = $this->createNormalUser();
        $password = str_repeat('é', $length);
        $credentials = ['password' => $password, 'password_confirmation' => $password];
        $email = 'multibyte@example.com';
        $oldHash = $target->password;

        $this->actingAs($actor, 'web');
        $response = $reset
            ? $this->put(route('pit.admin.users.password', $target), $credentials + ['confirm_password' => '1'])
            : $this->post(route('pit.admin.users.store'), $credentials + [
                'name' => 'Multibyte Account',
                'email' => $email,
                'role_id' => $target->role_id,
                'work_unit_id' => $target->work_unit_id,
            ]);

        if ($accepted) {
            $response->assertSessionHasNoErrors()->assertSessionHas('success');
            $saved = $reset ? $target->fresh() : User::where('email', $email)->firstOrFail();
            $this->assertTrue(Hash::check($password, $saved->password));

            return;
        }

        $response->assertSessionHasErrors(['password' => 'Kata sandi tidak boleh melebihi 72 byte.']);
        $this->assertSame($oldHash, $target->fresh()->password);
        $this->assertDatabaseMissing('users', ['email' => $email]);
    }

    public function test_bcrypt_rejects_null_characters_on_account_create_and_reset(): void
    {
        $actor = $this->createSuperAdmin();
        $target = $this->createNormalUser();
        $oldHash = $target->password;
        $password = "test\0password";
        $credentials = ['password' => $password, 'password_confirmation' => $password];

        $this->actingAs($actor, 'web')
            ->post(route('pit.admin.users.store'), $credentials + [
                'name' => 'Bcrypt Validation',
                'email' => 'bcrypt-validation@example.com',
                'role_id' => $target->role_id,
                'work_unit_id' => $target->work_unit_id,
            ])->assertSessionHasErrors('password');
        $this->put(route('pit.admin.users.password', $target), $credentials + ['confirm_password' => '1'])
            ->assertSessionHasErrors('password');

        $this->assertDatabaseMissing('users', ['email' => 'bcrypt-validation@example.com']);
        $this->assertSame($oldHash, $target->fresh()->password);
    }

}
