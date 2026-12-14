<?php

namespace Tests\Feature;

use App\Models\WorkUnit;
use Database\Seeders\WorkUnitSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class WorkUnitSeederTest extends TestCase
{
    use RefreshDatabase;

    public function test_seeder_produces_exactly_32_work_units(): void
    {
        $this->seed(WorkUnitSeeder::class);

        $this->assertSame(32, WorkUnit::count());
    }

    public function test_all_work_unit_codes_are_unique(): void
    {
        $this->seed(WorkUnitSeeder::class);

        $codes = WorkUnit::pluck('code');
        $this->assertSame(32, $codes->unique()->count());
    }

    public function test_work_unit_classification_counts(): void
    {
        $this->seed(WorkUnitSeeder::class);

        $this->assertSame(1, WorkUnit::where('type', 'pusat')->count());
        $this->assertSame(4, WorkUnit::where('type', 'sentra_terpadu')->count());
        $this->assertSame(27, WorkUnit::where('type', 'sentra')->count());
    }

    public function test_all_work_units_are_active_after_first_seeding(): void
    {
        $this->seed(WorkUnitSeeder::class);

        $this->assertSame(32, WorkUnit::where('is_active', true)->count());
    }

    public function test_running_seeder_twice_still_produces_32_work_units(): void
    {
        $this->seed(WorkUnitSeeder::class);
        $this->seed(WorkUnitSeeder::class);

        $this->assertSame(32, WorkUnit::count());
    }

    public function test_seeder_does_not_overwrite_updated_name_or_status(): void
    {
        $this->seed(WorkUnitSeeder::class);

        $unit = WorkUnit::first();
        $unit->update([
            'name' => 'Updated Name',
            'is_active' => false,
        ]);

        $this->seed(WorkUnitSeeder::class);

        $unit->refresh();
        $this->assertSame('Updated Name', $unit->name);
        $this->assertFalse($unit->is_active);
    }

    public function test_is_active_attribute_is_cast_as_boolean(): void
    {
        $this->seed(WorkUnitSeeder::class);

        $unit = WorkUnit::first();
        $this->assertIsBool($unit->is_active);
    }
}