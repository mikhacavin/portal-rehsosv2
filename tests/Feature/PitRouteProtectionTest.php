<?php

namespace Tests\Feature;

use App\Models\Permission;
use App\Models\Role;
use App\Models\User;
use App\Models\WorkUnit;
use Database\Seeders\RbacSeeder;
use Database\Seeders\WorkUnitSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Tests\TestCase;

class PitRouteProtectionTest extends TestCase
{
    use RefreshDatabase;

    protected array $pagePermissions = [
        'pit.dashboard' => 'dashboard.view',
        'pit.target-anggaran' => 'budgets.view',
        'pit.timeline' => 'timeline.view',
        'pit.direktori-tautan' => 'links.view',
        'pit.pusat-dokumen' => 'documents.view',
        'pit.direktori-pejabat' => 'officials.view',
    ];

    private function seedFixtures(): void
    {
        $this->seed(WorkUnitSeeder::class);
        $this->seed(RbacSeeder::class);
    }

    private function createUser(array $overrides = []): User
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

    private function actAsUser(User $user): void
    {
        $this->actingAs($user, 'web');
    }

    public function test_guests_cannot_access_any_pit_page()
    {
        $this->seedFixtures();

        foreach ($this->pagePermissions as $route => $permission) {
            $response = $this->get(route($route));
            $response->assertRedirect(route('pit.login'));
        }
    }

    public function test_eligible_user_with_permission_receives_http_200()
    {
        $this->seedFixtures();
        $user = $this->createUser();

        $this->actAsUser($user);

        $response = $this->get(route('pit.dashboard'));
        $response->assertStatus(200);
    }

    public function test_user_without_permission_receives_http_403()
    {
        $this->seedFixtures();
        $workUnit = WorkUnit::first();

        $customRole = Role::create([
            'name' => 'Custom No Access',
            'slug' => 'custom_no_access',
            'is_system' => false,
            'is_active' => true,
        ]);

        $user = User::create([
            'name' => 'Custom User',
            'email' => 'custom@example.com',
            'password' => Hash::make('password12345678'),
        ]);
        $user->role_id = $customRole->id;
        $user->work_unit_id = $workUnit->id;
        $user->is_active = true;
        $user->save();

        $this->actAsUser($user);

        $response = $this->get(route('pit.dashboard'));
        $response->assertStatus(403);
    }

    public function test_direct_url_access_cannot_bypass_authorization()
    {
        $this->seedFixtures();

        $customRole = Role::create([
            'name' => 'Custom No Access 2',
            'slug' => 'custom_no_access_2',
            'is_system' => false,
            'is_active' => true,
        ]);

        $user = User::create([
            'name' => 'Custom User 2',
            'email' => 'custom2@example.com',
            'password' => Hash::make('password12345678'),
        ]);
        $user->role_id = $customRole->id;
        $user->work_unit_id = WorkUnit::first()->id;
        $user->is_active = true;
        $user->save();

        $this->actingAs($user, 'web');

        $response = $this->get(route('pit.dashboard'));
        $response->assertStatus(403);
    }

    public function test_revoked_permissions_take_effect_on_next_request()
    {
        $this->seedFixtures();
        $workUnit = WorkUnit::first();
        $role = Role::where('slug', 'satker')->first();

        $user = User::create([
            'name' => 'Test User',
            'email' => 'test@example.com',
            'password' => Hash::make('password12345678'),
        ]);
        $user->role_id = $role->id;
        $user->work_unit_id = $workUnit->id;
        $user->is_active = true;
        $user->save();

        $this->actAsUser($user);

        $response = $this->get(route('pit.dashboard'));
        $response->assertStatus(200);

        $permission = \App\Models\Permission::where('key', 'dashboard.view')->first();
        $role->permissions()->detach($permission->id);

        // Revoked permission returns 403 (no redirect)
        $response = $this->get(route('pit.dashboard'));
        $response->assertStatus(403);
    }

    public function test_deactivated_user_loses_access()
    {
        $this->seedFixtures();
        $user = $this->createUser(['is_active' => false]);

        $this->actAsUser($user);

        $response = $this->get(route('pit.dashboard'));
        $response->assertRedirect(route('pit.login'));
        $this->assertGuest();
    }

    public function test_deactivated_role_loses_access()
    {
        $this->seedFixtures();
        $workUnit = WorkUnit::first();
        $role = Role::where('slug', 'satker')->first();
        $role->is_active = false;
        $role->save();

        $user = $this->createUser(['role_id' => $role->id]);

        $this->actAsUser($user);

        $response = $this->get(route('pit.dashboard'));
        $response->assertRedirect(route('pit.login'));
        $this->assertGuest();
    }

    public function test_deactivated_work_unit_loses_access()
    {
        $this->seedFixtures();
        $workUnit = WorkUnit::first();
        $workUnit->is_active = false;
        $workUnit->save();

        $user = $this->createUser(['work_unit_id' => $workUnit->id]);

        $this->actAsUser($user);

        $response = $this->get(route('pit.dashboard'));
        $response->assertRedirect(route('pit.login'));
        $this->assertGuest();
    }

    public function test_ineligible_session_is_invalidated()
    {
        $this->seedFixtures();
        $user = $this->createUser();

        $this->actAsUser($user);

        $response = $this->get(route('pit.dashboard'));
        $response->assertStatus(200);
        $this->assertAuthenticated();

        User::where('id', $user->id)->update(['is_active' => false]);

        $response = $this->get(route('pit.dashboard'));
        $response->assertRedirect(route('pit.login'));
        $this->assertGuest();
    }

    public function test_custom_role_without_dashboard_view_receives_403()
    {
        $this->seedFixtures();
        $workUnit = WorkUnit::first();

        $customRole = Role::create([
            'name' => 'Custom Budgets Only',
            'slug' => 'custom_budgets',
            'is_system' => false,
            'is_active' => true,
        ]);

        $budgetsPermission = \App\Models\Permission::where('key', 'budgets.view')->first();
        $customRole->permissions()->sync([$budgetsPermission->id]);

        $user = User::create([
            'name' => 'Custom User',
            'email' => 'custom@example.com',
            'password' => Hash::make('password12345678'),
        ]);
        $user->role_id = $customRole->id;
        $user->work_unit_id = $workUnit->id;
        $user->is_active = true;
        $user->save();

        $this->actAsUser($user);

        $response = $this->get(route('pit.dashboard'));
        $response->assertStatus(403);
    }

    public function test_custom_role_dashboard_only()
    {
        $this->seedFixtures();
        $workUnit = WorkUnit::first();

        $customRole = Role::create([
            'name' => 'Custom Dashboard Only',
            'slug' => 'custom_dashboard_only',
            'is_system' => false,
            'is_active' => true,
        ]);

        $dashboardPermission = Permission::where('key', 'dashboard.view')->first();
        $customRole->permissions()->sync([$dashboardPermission->id]);

        $user = User::create([
            'name' => 'Custom User',
            'email' => 'custom@example.com',
            'password' => Hash::make('password12345678'),
        ]);
        $user->role_id = $customRole->id;
        $user->work_unit_id = $workUnit->id;
        $user->is_active = true;
        $user->save();

        $this->actAsUser($user);

        // GET /pit returns HTTP 200 (dashboard.view permitted)
        $response = $this->get(route('pit.dashboard'));
        $response->assertOk();
        $sidebar = Str::between($response->getContent(), '<aside ', '</aside>');
        $this->assertStringContainsString('data-open="dashboard"', $sidebar);
        foreach (['performance', 'timeline', 'links', 'docs', 'people'] as $item) {
            $this->assertStringNotContainsString('data-open="'.$item.'"', $sidebar);
        }
        $this->assertAuthenticated();

        // GET /pit/target-anggaran returns HTTP 403 (budgets.view not permitted)
        $response = $this->get(route('pit.target-anggaran'));
        $response->assertStatus(403);
        $this->assertAuthenticated();

        // JSON request to same page returns HTTP 403
        $response = $this->withHeaders([
            'Accept' => 'application/json',
        ])->get(route('pit.target-anggaran'));
        $response->assertStatus(403);
    }

}
