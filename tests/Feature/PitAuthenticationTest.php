<?php

namespace Tests\Feature;

use App\Models\User;
use App\Models\WorkUnit;
use App\Models\Role;
use App\Models\Permission;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Foundation\Vite;
use Tests\TestCase;

class PitAuthenticationTest extends TestCase
{
    use RefreshDatabase;

    private function seedRbac(): void
    {
        $this->seed(\Database\Seeders\WorkUnitSeeder::class);
        $this->seed(\Database\Seeders\RbacSeeder::class);
    }

    private function createTestUser(array $overrides = []): User
    {
        $workUnit = WorkUnit::first();
        $role = Role::where('slug', 'super_admin')->first();

        $user = User::create([
            'name' => 'Test User',
            'email' => 'test@example.com',
            'password' => Hash::make('password12345678'),
        ]);
        $user->role_id = $overrides['role_id'] ?? $role->id;
        $user->work_unit_id = $overrides['work_unit_id'] ?? $workUnit->id;
        $user->is_active = $overrides['is_active'] ?? true;
        $user->save();

        return $user;
    }

    public function test_guest_can_open_login_page()
    {
        $this->seedRbac();

        $response = $this->get(route('pit.login'));

        $response->assertStatus(200);
        $response->assertViewIs('pit.auth.login');
    }
    public function test_valid_user_can_login()
    {
        $this->seedRbac();
        $user = $this->createTestUser();

        $response = $this->post(route('pit.store'), [
            'email' => 'TEST@EXAMPLE.COM',
            'password' => 'password12345678',
        ]);

        $response->assertRedirect(route('pit.dashboard'));
        $this->assertAuthenticatedAs($user);
    }
    public function test_session_id_changes_after_authentication()
    {
        $this->seedRbac();
        $user = $this->createTestUser();

        $sessionIdBefore = $this->app['session']->getId();

        $this->post(route('pit.store'), [
            'email' => 'test@example.com',
            'password' => 'password12345678',
        ]);

        $sessionIdAfter = $this->app['session']->getId();

        $this->assertNotSame($sessionIdBefore, $sessionIdAfter);
    }
    public function test_wrong_password_is_rejected()
    {
        $this->seedRbac();
        $this->createTestUser();

        $response = $this->post(route('pit.store'), [
            'email' => 'test@example.com',
            'password' => 'wrongpassword12345678',
        ]);

        $response->assertStatus(302);
        $response->assertSessionHasErrors('email');
        $this->assertGuest();
    }
    public function test_unregistered_email_is_rejected()
    {
        $this->seedRbac();
        $response = $this->post(route('pit.store'), [
            'email' => 'unknown@example.com',
            'password' => 'password12345678',
        ]);

        $response->assertStatus(302);
        $response->assertSessionHasErrors('email');
        $this->assertGuest();
    }
    public function test_inactive_user_is_rejected()
    {
        $this->seedRbac();
        $this->createTestUser(['is_active' => false]);

        $response = $this->post(route('pit.store'), [
            'email' => 'test@example.com',
            'password' => 'password12345678',
        ]);

        $response->assertStatus(302);
        $response->assertSessionHasErrors('email');
        $this->assertGuest();
    }
    public function test_inactive_role_is_rejected()
    {
        $this->seedRbac();
        $workUnit = WorkUnit::first();
        $role = Role::where('slug', 'super_admin')->first();
        $role->is_active = false;
        $role->save();

        $user = User::create([
            'name' => 'Test User',
            'email' => 'test@example.com',
            'password' => Hash::make('password12345678'),
        ]);
        $user->role_id = $role->id;
        $user->work_unit_id = $workUnit->id;
        $user->is_active = true;
        $user->save();

        $response = $this->post(route('pit.store'), [
            'email' => 'test@example.com',
            'password' => 'password12345678',
        ]);

        $response->assertStatus(302);
        $response->assertSessionHasErrors('email');
        $this->assertGuest();
    }
    public function test_inactive_work_unit_is_rejected()
    {
        $this->seedRbac();
        $workUnit = WorkUnit::first();
        $workUnit->update(['is_active' => false]);

        $role = Role::where('slug', 'super_admin')->first();

        $user = User::create([
            'name' => 'Test User',
            'email' => 'test@example.com',
            'password' => Hash::make('password12345678'),
        ]);
        $user->role_id = $role->id;
        $user->work_unit_id = $workUnit->id;
        $user->is_active = true;
        $user->save();

        $response = $this->post(route('pit.store'), [
            'email' => 'test@example.com',
            'password' => 'password12345678',
        ]);

        $response->assertStatus(302);
        $response->assertSessionHasErrors('email');
        $this->assertGuest();
    }
    public function test_user_without_role_or_work_unit_is_rejected()
    {
        $this->seedRbac();
        $user = User::create([
            'name' => 'Test User',
            'email' => 'test@example.com',
            'password' => Hash::make('password12345678'),
        ]);
        $user->role_id = null;
        $user->work_unit_id = null;
        $user->is_active = true;
        $user->save();

        $response = $this->post(route('pit.store'), [
            'email' => 'test@example.com',
            'password' => 'password12345678',
        ]);

        $response->assertStatus(302);
        $response->assertSessionHasErrors('email');
        $this->assertGuest();
    }
    public function test_login_attempts_are_rate_limited()
    {
        $this->seedRbac();
        // 5 failed attempts
        for ($i = 0; $i < 5; $i++) {
            $this->post(route('pit.store'), [
                'email' => 'test@example.com',
                'password' => 'wrongpassword12345678',
            ]);
        }

        // 6th attempt should be rate limited
        $response = $this->post(route('pit.store'), [
            'email' => 'test@example.com',
            'password' => 'wrongpassword12345678',
        ]);

        $response->assertStatus(302);
        $response->assertSessionHasErrors('email');
        $this->assertStringContainsString('Terlalu banyak percobaan', $response->getSession()->get('errors')->first('email'));
    }
    public function test_successful_login_resets_email_ip_limiter()
    {
        $this->seedRbac();
        $this->createTestUser();

        // Trigger rate limiter hits
        for ($i = 0; $i < 3; $i++) {
            $this->post(route('pit.store'), [
                'email' => 'test@example.com',
                'password' => 'wrongpassword12345678',
            ]);
        }

        // Successful login should clear the limiter
        $response = $this->post(route('pit.store'), [
            'email' => 'test@example.com',
            'password' => 'password12345678',
        ]);

        $response->assertRedirect(route('pit.dashboard'));
        $this->assertAuthenticated();
    }
    public function test_logout_ends_session()
    {
        $this->seedRbac();
        $user = $this->createTestUser();

        $this->actingAs($user);

        $response = $this->post(route('pit.logout'));

        $response->assertRedirect(route('pit.login'));
        $this->assertGuest();
    }
    public function test_logout_via_get_is_not_available()
    {
        $this->seedRbac();
        $user = $this->createTestUser();

        $this->actingAs($user);

        $response = $this->get(route('pit.logout'));

        $response->assertStatus(405);
    }
    public function test_password_is_not_flashed_in_input()
    {
        $this->seedRbac();
        $this->createTestUser();

        $response = $this->post(route('pit.store'), [
            'email' => 'test@example.com',
            'password' => 'wrongpassword12345678',
        ]);

        $response->assertSessionHasErrors('email');
        $oldInput = $response->getSession()->get('_old_input', []);
        $this->assertArrayNotHasKey('password', $oldInput);
    }
    public function test_no_public_registration_route_exists()
    {
        $this->seedRbac();
        $response = $this->get('/pit/register');

        $response->assertStatus(404);
    }
    public function test_email_case_variation_does_not_reset_rate_limiter()
    {
        $this->seedRbac();
        // 5 failed attempts with one email case
        for ($i = 0; $i < 5; $i++) {
            $this->post(route('pit.store'), [
                'email' => 'Test@Example.COM',
                'password' => 'wrongpassword12345678',
            ]);
        }

        // 6th attempt with different case should still be rate limited
        $response = $this->post(route('pit.store'), [
            'email' => 'test@example.com',
            'password' => 'wrongpassword12345678',
        ]);

        $response->assertStatus(302);
        $response->assertSessionHasErrors('email');
        $this->assertStringContainsString('Terlalu banyak percobaan', $response->getSession()->get('errors')->first('email'));
    }
    public function test_ip_rate_limit_applies_across_different_emails()
    {
        $this->seedRbac();
        // 30 failed attempts with different emails, all from same IP
        for ($i = 0; $i < 30; $i++) {
            $this->post(route('pit.store'), [
                'email' => 'user-' . $i . '@example.com',
                'password' => 'wrongpassword12345678',
            ]);
        }

        // 31st attempt should be rate limited by IP limiter
        $response = $this->post(route('pit.store'), [
            'email' => 'user-31@example.com',
            'password' => 'wrongpassword12345678',
        ]);

        $response->assertStatus(302);
        $response->assertSessionHasErrors('email');
        $this->assertStringContainsString('Terlalu banyak percobaan', $response->getSession()->get('errors')->first('email'));
    }
    public function test_guest_post_logout_redirected_to_login()
    {
        $this->seedRbac();
        $response = $this->post(route('pit.logout'));

        $response->assertRedirect(route('pit.login'));
    }
    public function test_rate_limiter_works_again_after_cooldown()
    {
        $this->seedRbac();
        $this->createTestUser();

        // Trigger rate limiter (5 failed attempts)
        for ($i = 0; $i < 5; $i++) {
            $this->post(route('pit.store'), [
                'email' => 'test@example.com',
                'password' => 'wrongpassword12345678',
            ]);
        }

        // Should be rate limited
        $response = $this->post(route('pit.store'), [
            'email' => 'test@example.com',
            'password' => 'wrongpassword12345678',
        ]);
        $response->assertStatus(302);
        $response->assertSessionHasErrors('email');

        // Advance time beyond the cooldown (60 seconds)
        $this->travel(61)->seconds();

        // Should be able to login again
        $response = $this->post(route('pit.store'), [
            'email' => 'test@example.com',
            'password' => 'password12345678',
        ]);

        $response->assertRedirect(route('pit.dashboard'));
        $this->assertAuthenticated();
    }
    public function test_five_failed_attempts_are_counted_correctly()
    {
        $this->seedRbac();
        $this->createTestUser();

        for ($i = 0; $i < 5; $i++) {
            $response = $this->post(route('pit.store'), [
                'email' => 'test@example.com',
                'password' => 'wrongpassword12345678',
            ]);
            $response->assertStatus(302);
            $response->assertSessionHasErrors('email');
        }

        $this->assertSame(5, RateLimiter::attempts(
            'pit.login:email-ip:' . hash('sha256', 'test@example.com|127.0.0.1')
        ));
    }
    public function test_sixth_attempt_with_same_email_and_ip_is_blocked()
    {
        $this->seedRbac();
        $this->createTestUser();

        for ($i = 0; $i < 5; $i++) {
            $this->post(route('pit.store'), [
                'email' => 'test@example.com',
                'password' => 'wrongpassword12345678',
            ]);
        }

        $response = $this->post(route('pit.store'), [
            'email' => 'test@example.com',
            'password' => 'password12345678',
        ]);

        $response->assertStatus(302);
        $response->assertSessionHasErrors('email');
        $this->assertGuest();
    }
    public function test_email_case_and_whitespace_variations_share_counter()
    {
        $this->seedRbac();
        $this->createTestUser();

        $variations = [
            ' TEST@EXAMPLE.COM ',
            'Test@example.com',
            'test@example.com',
            'TEST@example.COM',
            '  test@Example.com  ',
        ];

        foreach ($variations as $email) {
            $this->post(route('pit.store'), [
                'email' => $email,
                'password' => 'wrongpassword12345678',
            ]);
        }

        $response = $this->post(route('pit.store'), [
            'email' => 'test@example.com',
            'password' => 'wrongpassword12345678',
        ]);

        $response->assertStatus(302);
        $response->assertSessionHasErrors('email');
        $this->assertStringContainsString('Terlalu banyak percobaan', $response->getSession()->get('errors')->first('email'));
    }
    public function test_different_emails_have_separate_email_ip_counters()
    {
        $this->seedRbac();
        $this->createTestUser();

        for ($i = 0; $i < 5; $i++) {
            $this->post(route('pit.store'), [
                'email' => 'user-a@example.com',
                'password' => 'wrongpassword12345678',
            ]);
        }

        $response = $this->post(route('pit.store'), [
            'email' => 'user-b@example.com',
            'password' => 'wrongpassword12345678',
        ]);

        $response->assertStatus(302);
        $response->assertSessionHasErrors('email');
        $this->assertStringNotContainsString('Terlalu banyak percobaan', $response->getSession()->get('errors')->first('email'));
    }
    public function test_thirty_failed_attempts_across_different_emails_trigger_ip_limiter()
    {
        $this->seedRbac();
        for ($i = 0; $i < 30; $i++) {
            $this->post(route('pit.store'), [
                'email' => 'user-' . $i . '@example.com',
                'password' => 'wrongpassword12345678',
            ]);
        }

        $response = $this->post(route('pit.store'), [
            'email' => 'user-31@example.com',
            'password' => 'wrongpassword12345678',
        ]);

        $response->assertStatus(302);
        $response->assertSessionHasErrors('email');
        $this->assertStringContainsString('Terlalu banyak percobaan', $response->getSession()->get('errors')->first('email'));
    }
    public function test_successful_login_clears_only_email_ip_counter()
    {
        $this->seedRbac();
        $this->createTestUser();

        for ($i = 0; $i < 3; $i++) {
            $this->post(route('pit.store'), [
                'email' => 'test@example.com',
                'password' => 'wrongpassword12345678',
            ]);
        }

        $response = $this->post(route('pit.store'), [
            'email' => 'test@example.com',
            'password' => 'password12345678',
        ]);

        $response->assertRedirect(route('pit.dashboard'));
        $this->assertAuthenticated();

        $this->assertSame(0, RateLimiter::attempts(
            'pit.login:email-ip:' . hash('sha256', 'test@example.com|127.0.0.1')
        ));

        $this->assertSame(3, RateLimiter::attempts(
            'pit.login:ip:127.0.0.1'
        ));
    }
    public function test_missing_email_returns_validation_error()
    {
        $this->seedRbac();
        $response = $this->post(route('pit.store'), [
            'password' => 'password12345678',
        ]);

        $response->assertStatus(302);
        $response->assertSessionHasErrors('email');
        $this->assertGuest();
    }
    public function test_email_array_returns_validation_error()
    {
        $this->seedRbac();
        $response = $this->post(route('pit.store'), [
            'email' => ['test@example.com', 'other@example.com'],
            'password' => 'password12345678',
        ]);

        $response->assertStatus(302);
        $response->assertSessionHasErrors('email');
        $this->assertGuest();
    }
    public function test_missing_password_returns_validation_error()
    {
        $this->seedRbac();
        $response = $this->post(route('pit.store'), [
            'email' => 'test@example.com',
        ]);

        $response->assertStatus(302);
        $response->assertSessionHasErrors('password');
        $this->assertGuest();
    }
    public function test_no_access_page_keeps_logout_without_loading_portal_shell_script()
    {
        $this->app->make(Vite::class)->useHotFile(public_path('build/.phpunit-hot'));
        $this->seedRbac();
        $role = Role::create(['name' => 'No Grants', 'slug' => 'no_grants']);
        $user = $this->createTestUser(['role_id' => $role->id]);

        $response = $this->post(route('pit.store'), [
            'email' => $user->email,
            'password' => 'password12345678',
        ]);

        $response->assertOk()
            ->assertViewIs('pit.auth.no-access')
            ->assertSee('action="'.route('pit.logout').'"', false)
            ->assertSee('name="_token"', false)
            ->assertDontSee('<script', false);
        $this->assertAuthenticatedAs($user);
        $this->post(route('pit.logout'))->assertRedirect(route('pit.login'));
        $this->assertGuest();
    }

    public function test_bcrypt_login_enforces_the_byte_limit_and_counts_failed_attempts(): void
    {
        $this->seedRbac();
        $user = $this->createTestUser();
        $password = str_repeat('é', 36);
        $user->password = Hash::make($password);
        $user->saveOrFail();

        $this->post(route('pit.store'), [
            'email' => $user->email,
            'password' => str_repeat('à', 37),
        ])->assertSessionHasErrors('email');
        $this->assertGuest('web');
        $this->assertSame(1, RateLimiter::attempts('pit.login:ip:127.0.0.1'));

        $this->post(route('pit.store'), [
            'email' => $user->email,
            'password' => $password,
        ])->assertRedirect(route('pit.dashboard'));
        $this->assertAuthenticatedAs($user, 'web');
    }

}