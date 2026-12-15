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

class UserManagementTest extends TestCase
{
    use RefreshDatabase;

    private function seedFixtures(): void
    {
        $this->seed(WorkUnitSeeder::class);
        $this->seed(RbacSeeder::class);
    }

    public function test_guest_is_redirected_to_login()
    {
        $this->seedFixtures();

        $response = $this->get(route('pit.admin.users.index'));

        $response->assertRedirect(route('pit.login'));
    }

    public function test_super_admin_with_users_view_can_access_page()
    {
        $this->seedFixtures();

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

        $response = $this->actingAs($user, 'web')->get(route('pit.admin.users.index'));

        $response->assertStatus(200);
        $response->assertViewIs('pit.admin.users.index');
    }

    public function test_satker_gets_403()
    {
        $this->seedFixtures();

        $workUnit = WorkUnit::first();
        $role = Role::where('slug', 'satker')->first();

        $user = User::create([
            'name' => 'Satker User',
            'email' => 'satker@example.com',
            'password' => Hash::make('password12345678'),
        ]);
        $user->role_id = $role->id;
        $user->work_unit_id = $workUnit->id;
        $user->is_active = true;
        $user->save();

        $response = $this->actingAs($user, 'web')->get(route('pit.admin.users.index'));

        $response->assertStatus(403);
    }

    public function test_pusat_gets_403()
    {
        $this->seedFixtures();

        $workUnit = WorkUnit::first();
        $role = Role::where('slug', 'pusat')->first();

        $user = User::create([
            'name' => 'Pusat User',
            'email' => 'pusat@example.com',
            'password' => Hash::make('password12345678'),
        ]);
        $user->role_id = $role->id;
        $user->work_unit_id = $workUnit->id;
        $user->is_active = true;
        $user->save();

        $response = $this->actingAs($user, 'web')->get(route('pit.admin.users.index'));

        $response->assertStatus(403);
    }

    public function test_admin_pp_gets_403()
    {
        $this->seedFixtures();

        $workUnit = WorkUnit::first();
        $role = Role::where('slug', 'admin_pp')->first();

        $user = User::create([
            'name' => 'Admin PP User',
            'email' => 'adminpp@example.com',
            'password' => Hash::make('password12345678'),
        ]);
        $user->role_id = $role->id;
        $user->work_unit_id = $workUnit->id;
        $user->is_active = true;
        $user->save();

        $response = $this->actingAs($user, 'web')->get(route('pit.admin.users.index'));

        $response->assertStatus(403);
    }

    public function test_custom_role_without_users_view_gets_403()
    {
        $this->seedFixtures();

        $workUnit = WorkUnit::first();
        $customRole = Role::create([
            'name' => 'Custom No View',
            'slug' => 'custom_no_view',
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

        $response = $this->actingAs($user, 'web')->get(route('pit.admin.users.index'));

        $response->assertStatus(403);
    }

    public function test_super_admin_without_users_view_gets_403()
    {
        $this->seedFixtures();

        $workUnit = WorkUnit::first();
        $role = Role::where('slug', 'super_admin')->first();

        $role->permissions()->detach();

        $user = User::create([
            'name' => 'Super Admin No Perms',
            'email' => 'superadmin_noperms@example.com',
            'password' => Hash::make('password12345678'),
        ]);
        $user->role_id = $role->id;
        $user->work_unit_id = $workUnit->id;
        $user->is_active = true;
        $user->save();

        $response = $this->actingAs($user, 'web')->get(route('pit.admin.users.index'));

        $response->assertStatus(403);
    }

    public function test_sidebar_shows_management_menu_for_super_admin()
    {
        $this->seedFixtures();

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

        $response = $this->actingAs($user, 'web')->get(route('pit.admin.users.index'));

        $response->assertStatus(200);
        $response->assertSee('data-open="admin-users"', false);
        $response->assertSee('data-open="admin-work-units"', false);
        $response->assertSee('Administrasi');

        $role->permissions()->detach($role->permissions()->where('key', 'users.view')->firstOrFail());

        $this->get(route('pit.dashboard'))
            ->assertOk()
            ->assertDontSee('data-open="admin-users"', false)
            ->assertSee('data-open="admin-work-units"', false)
            ->assertSee('Administrasi');
    }

    public function test_sidebar_hides_management_menu_without_permission()
    {
        $this->seedFixtures();

        $workUnit = WorkUnit::first();
        $role = Role::where('slug', 'satker')->first();

        $user = User::create([
            'name' => 'Satker User',
            'email' => 'satker@example.com',
            'password' => Hash::make('password12345678'),
        ]);
        $user->role_id = $role->id;
        $user->work_unit_id = $workUnit->id;
        $user->is_active = true;
        $user->save();

        $this->actingAs($user, 'web')->get(route('pit.dashboard'))
            ->assertOk()
            ->assertDontSee('data-open="admin-users"', false)
            ->assertDontSee('data-open="admin-work-units"', false)
            ->assertDontSee('<div class="side-title">Administrasi</div>', false);

        $this->get(route('pit.admin.users.index'))->assertForbidden();
    }

    public function test_search_by_name_works()
    {
        $this->seedFixtures();

        $workUnit = WorkUnit::first();
        $role = Role::where('slug', 'super_admin')->first();

        $u1 = User::create([
            'name' => 'John Doe',
            'email' => 'john@example.com',
            'password' => Hash::make('password12345678'),
        ]);
        $u1->role_id = $role->id;
        $u1->work_unit_id = $workUnit->id;
        $u1->is_active = true;
        $u1->save();

        $user = User::create([
            'name' => 'Jane Smith',
            'email' => 'jane@example.com',
            'password' => Hash::make('password12345678'),
        ]);
        $user->role_id = $role->id;
        $user->work_unit_id = $workUnit->id;
        $user->is_active = true;
        $user->save();

        $response = $this->actingAs($user, 'web')
            ->get(route('pit.admin.users.index', ['search' => 'John']));

        $response->assertStatus(200);
        $users = $response->viewData('users');
        $this->assertCount(1, $users->items());
        $this->assertEquals('John Doe', $users->items()[0]->name);
    }

    public function test_search_by_email_works()
    {
        $this->seedFixtures();

        $workUnit = WorkUnit::first();
        $role = Role::where('slug', 'super_admin')->first();

        $user = User::create([
            'name' => 'John Doe',
            'email' => 'john@example.com',
            'password' => Hash::make('password12345678'),
        ]);
        $user->role_id = $role->id;
        $user->work_unit_id = $workUnit->id;
        $user->is_active = true;
        $user->save();

        $response = $this->actingAs($user, 'web')
            ->get(route('pit.admin.users.index', ['search' => 'john@example.com']));

        $response->assertStatus(200);
        $users = $response->viewData('users');
        $this->assertCount(1, $users->items());
        $this->assertEquals('john@example.com', $users->items()[0]->email);
    }

    public function test_filter_by_role_works()
    {
        $this->seedFixtures();

        $workUnit = WorkUnit::first();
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

        $response = $this->actingAs($user, 'web')
            ->get(route('pit.admin.users.index', ['role_id' => $role->id]));

        $response->assertStatus(200);
        $users = $response->viewData('users');
        foreach ($users->items() as $item) {
            $this->assertEquals($role->id, $item->role_id);
        }
    }

    public function test_filter_by_work_unit_works()
    {
        $this->seedFixtures();

        $workUnit = WorkUnit::first();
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

        $response = $this->actingAs($user, 'web')
            ->get(route('pit.admin.users.index', ['work_unit_id' => $workUnit->id]));

        $response->assertStatus(200);
        $users = $response->viewData('users');
        foreach ($users->items() as $item) {
            $this->assertEquals($workUnit->id, $item->work_unit_id);
        }
    }

    public function test_filter_by_status_works()
    {
        $this->seedFixtures();

        $workUnit = WorkUnit::first();
        $role = Role::where('slug', 'super_admin')->first();

        $activeUser = User::create([
            'name' => 'Active User',
            'email' => 'active@example.com',
            'password' => Hash::make('password12345678'),
        ]);
        $activeUser->role_id = $role->id;
        $activeUser->work_unit_id = $workUnit->id;
        $activeUser->is_active = true;
        $activeUser->save();

        $inactiveUser = User::create([
            'name' => 'Inactive User',
            'email' => 'inactive@example.com',
            'password' => Hash::make('password12345678'),
        ]);
        $inactiveUser->role_id = $role->id;
        $inactiveUser->work_unit_id = $workUnit->id;
        $inactiveUser->is_active = false;
        $inactiveUser->save();

        $response = $this->actingAs($activeUser, 'web')
            ->get(route('pit.admin.users.index', ['status' => 'active']));

        $response->assertStatus(200);
        $users = $response->viewData('users');
        foreach ($users->items() as $item) {
            $this->assertTrue($item->is_active);
        }
    }

    public function test_combined_filters_work()
    {
        $this->seedFixtures();

        $workUnit = WorkUnit::first();
        $role = Role::where('slug', 'super_admin')->first();

        $filteredUser = User::create([
            'name' => 'Filtered User',
            'email' => 'filtered@example.com',
            'password' => Hash::make('password12345678'),
        ]);
        $filteredUser->role_id = $role->id;
        $filteredUser->work_unit_id = $workUnit->id;
        $filteredUser->is_active = true;
        $filteredUser->save();

        $response = $this->actingAs($filteredUser, 'web')
            ->get(route('pit.admin.users.index', [
                'search' => 'Filtered',
                'role_id' => $role->id,
                'work_unit_id' => $workUnit->id,
                'status' => 'active',
            ]));

        $response->assertStatus(200);
        $users = $response->viewData('users');
        $this->assertCount(1, $users->items());
        $this->assertEquals('Filtered User', $users->items()[0]->name);
    }

    public function test_pagination_maintains_filters()
    {
        $this->seedFixtures();

        $workUnit = WorkUnit::first();
        $role = Role::where('slug', 'super_admin')->first();

        for ($i = 0; $i < 20; $i++) {
            $u = User::create([
                'name' => 'User ' . $i,
                'email' => 'user' . $i . '@example.com',
                'password' => Hash::make('password12345678'),
            ]);
            $u->role_id = $role->id;
            $u->work_unit_id = $workUnit->id;
            $u->is_active = true;
            $u->save();
        }

        $paginateUser = User::create([
            'name' => 'Paginate User',
            'email' => 'paginate@example.com',
            'password' => Hash::make('password12345678'),
        ]);
        $paginateUser->role_id = $role->id;
        $paginateUser->work_unit_id = $workUnit->id;
        $paginateUser->is_active = true;
        $paginateUser->save();

        $response = $this->actingAs($paginateUser, 'web')
            ->get(route('pit.admin.users.index', ['page' => 1, 'search' => 'User']));

        $response->assertStatus(200);
        $users = $response->viewData('users');
        $this->assertEquals(1, $users->currentPage());
        $nextUrl = $users->nextPageUrl();
        $this->assertStringContainsString('search=User', $nextUrl ?? '');
    }

    public function test_empty_state_and_nullable_relations_work()
    {
        $this->seedFixtures();

        $workUnit = WorkUnit::first();
        $role = Role::where('slug', 'super_admin')->first();

        $accessUser = User::create([
            'name' => 'Access User',
            'email' => 'access@example.com',
            'password' => Hash::make('password12345678'),
        ]);
        $accessUser->role_id = $role->id;
        $accessUser->work_unit_id = $workUnit->id;
        $accessUser->is_active = true;
        $accessUser->save();

        $nullUnitUser = User::create([
            'name' => 'No Unit User',
            'email' => 'nounit@example.com',
            'password' => Hash::make('password12345678'),
        ]);
        $nullUnitUser->role_id = $role->id;
        $nullUnitUser->work_unit_id = null;
        $nullUnitUser->is_active = true;
        $nullUnitUser->save();

        $response = $this->actingAs($accessUser, 'web')->get(route('pit.admin.users.index'));

        $response->assertStatus(200);
        $users = $response->viewData('users');
        $this->assertCount(2, $users->items());
        foreach ($users->items() as $item) {
            if ($item->email === 'nounit@example.com') {
                $this->assertNull($item->work_unit_id);
                break;
            }
        }
    }

    public function test_no_password_hash_or_token_in_response()
    {
        $this->seedFixtures();

        $workUnit = WorkUnit::first();
        $role = Role::where('slug', 'super_admin')->first();

        $hashUser = User::create([
            'name' => 'Test User',
            'email' => 'test@example.com',
            'password' => Hash::make('password12345678'),
        ]);
        $hashUser->role_id = $role->id;
        $hashUser->work_unit_id = $workUnit->id;
        $hashUser->is_active = true;
        $hashUser->save();

        $response = $this->actingAs($hashUser, 'web')->get(route('pit.admin.users.index'));

        $response->assertStatus(200);
        $content = $response->getContent();
        $this->assertStringNotContainsString('$2y$', $content);
        $this->assertStringNotContainsString('remember_token', $content);
    }

    public function test_get_request_does_not_modify_user_data()
    {
        $this->seedFixtures();

        $workUnit = WorkUnit::first();
        $role = Role::where('slug', 'super_admin')->first();

        $modifyUser = User::create([
            'name' => 'Test User',
            'email' => 'test@example.com',
            'password' => Hash::make('password12345678'),
        ]);
        $modifyUser->role_id = $role->id;
        $modifyUser->work_unit_id = $workUnit->id;
        $modifyUser->is_active = true;
        $modifyUser->save();

        $originalName = $modifyUser->name;
        $originalEmail = $modifyUser->email;

        $this->actingAs($modifyUser, 'web')->get(route('pit.admin.users.index'));

        $modifyUser->refresh();
        $this->assertEquals($originalName, $modifyUser->name);
        $this->assertEquals($originalEmail, $modifyUser->email);
    }
}
