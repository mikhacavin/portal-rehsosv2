<?php

namespace Tests\Feature;

use App\Models\Permission;
use App\Models\Role;
use App\Models\User;
use App\Models\WorkUnit;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class BudgetExplorerPageTest extends TestCase
{
    use RefreshDatabase;

    public function test_budget_page_exposes_only_the_actions_allowed_by_pit_gate(): void
    {
        $this->seed();
        $role = Role::query()->where('slug', 'admin_pp')->firstOrFail();
        $user = User::factory()->create([
            'role_id' => $role->id,
            'work_unit_id' => WorkUnit::where('code', '690558')->value('id'),
            'is_active' => true,
        ]);

        $this->actingAs($user)->get(route('pit.target-anggaran'))
            ->assertOk()
            ->assertSee('Target dan Anggaran')
            ->assertSee('690558')
            ->assertSee('data-import="1"', false)
            ->assertSee('id="taDownload"', false);

        $role->permissions()->detach(Permission::where('key', 'budgets.import')->value('id'));
        $this->get(route('pit.target-anggaran'))
            ->assertOk()->assertSee('data-import="0"', false)->assertSee('id="taDownload"', false);

        $role->permissions()->detach(Permission::where('key', 'budgets.download')->value('id'));
        $this->get(route('pit.target-anggaran'))
            ->assertOk()->assertSee('data-import="0"', false)->assertDontSee('id="taDownload"', false);

        $role->permissions()->detach(Permission::where('key', 'budgets.view')->value('id'));
        $this->get(route('pit.target-anggaran'))->assertForbidden();
    }
}
