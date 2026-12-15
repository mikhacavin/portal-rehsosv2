<?php

namespace Tests\Feature;

use App\Models\User;
use App\Models\Role;
use App\Models\WorkUnit;
use App\Models\Permission;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Hash;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CreateSuperAdminTest extends TestCase
{
    use RefreshDatabase;

    private function seedFixtures(): void
    {
        $this->seed(\Database\Seeders\WorkUnitSeeder::class);
        $this->seed(\Database\Seeders\RbacSeeder::class);
    }

    public function test_command_berhasil_membuat_super_admin_pertama(): void
    {
        $this->seedFixtures();

        $this->artisan('pit:create-super-admin')
            ->expectsQuestion('Nama', 'Admin Sistem')
            ->expectsQuestion('Email', 'admin@example.com')
            ->expectsQuestion('Password', 'SuperSecretPassword12345')
            ->expectsQuestion('Konfirmasi Password', 'SuperSecretPassword12345')
            ->expectsConfirmation('Lanjutkan membuat akun?', 'yes')
            ->assertExitCode(0);

        $this->assertSame(1, User::count());

        $user = User::first();
        $this->assertSame('Admin Sistem', $user->name);
        $this->assertSame('admin@example.com', $user->email);
        $this->assertTrue($user->is_active);
        $this->assertNotNull($user->role_id);
        $this->assertNotNull($user->work_unit_id);
    }

    public function test_password_tersimpan_sebagai_hash_dan_hash_check_berhasil(): void
    {
        $this->seedFixtures();

        $this->artisan('pit:create-super-admin')
            ->expectsQuestion('Nama', 'Admin Sistem')
            ->expectsQuestion('Email', 'admin@example.com')
            ->expectsQuestion('Password', 'SuperSecretPassword12345')
            ->expectsQuestion('Konfirmasi Password', 'SuperSecretPassword12345')
            ->expectsConfirmation('Lanjutkan membuat akun?', 'yes')
            ->assertExitCode(0);

        $user = User::first();
        $this->assertTrue(Hash::check('SuperSecretPassword12345', $user->password));
        $this->assertNotSame('SuperSecretPassword12345', $user->password);
    }

    public function test_role_satker_dan_status_akun_benar(): void
    {
        $this->seedFixtures();

        $this->artisan('pit:create-super-admin')
            ->expectsQuestion('Nama', 'Admin Sistem')
            ->expectsQuestion('Email', 'admin@example.com')
            ->expectsQuestion('Password', 'SuperSecretPassword12345')
            ->expectsQuestion('Konfirmasi Password', 'SuperSecretPassword12345')
            ->expectsConfirmation('Lanjutkan membuat akun?', 'yes')
            ->assertExitCode(0);

        $user = User::first();
        $role = Role::where('slug', 'super_admin')->first();
        $workUnit = WorkUnit::where('code', '690558')->first();

        $this->assertSame($role->id, $user->role_id);
        $this->assertSame($workUnit->id, $user->work_unit_id);
        $this->assertTrue($user->is_active);
        $this->assertTrue($user->role->is_active);
        $this->assertTrue($user->role->is_system);
        $this->assertTrue($user->workUnit->is_active);
    }

    public function test_akun_dapat_melewati_gate_pit_enter_dan_permission_administrasi(): void
    {
        $this->seedFixtures();

        $this->artisan('pit:create-super-admin')
            ->expectsQuestion('Nama', 'Admin Sistem')
            ->expectsQuestion('Email', 'admin@example.com')
            ->expectsQuestion('Password', 'SuperSecretPassword12345')
            ->expectsQuestion('Konfirmasi Password', 'SuperSecretPassword12345')
            ->expectsConfirmation('Lanjutkan membuat akun?', 'yes')
            ->assertExitCode(0);

        $user = User::first();

        $this->assertTrue(Gate::forUser($user)->allows('pit.enter'));
        $this->assertTrue(Gate::forUser($user)->allows('pit.permission', 'dashboard.view'));
        $this->assertTrue(Gate::forUser($user)->allows('pit.permission', 'users.manage'));
        $this->assertTrue(Gate::forUser($user)->allows('pit.permission', 'roles.manage'));
    }

    public function test_email_tidak_valid_ditolak(): void
    {
        $this->seedFixtures();

        $this->artisan('pit:create-super-admin')
            ->expectsQuestion('Nama', 'Admin Sistem')
            ->expectsQuestion('Email', 'invalid-email')
            ->expectsQuestion('Password', 'SuperSecretPassword12345')
            ->expectsQuestion('Konfirmasi Password', 'SuperSecretPassword12345')
            ->assertExitCode(1);

        $this->assertSame(0, User::count());
    }

    public function test_email_duplikat_ditolak(): void
    {
        $this->seedFixtures();

        User::create([
            'name' => 'Existing User',
            'email' => 'existing@example.com',
            'password' => 'password123456789012345',
        ]);

        $this->artisan('pit:create-super-admin')
            ->expectsQuestion('Nama', 'Admin Sistem')
            ->expectsQuestion('Email', 'EXISTING@EXAMPLE.COM')
            ->expectsQuestion('Password', 'SuperSecretPassword12345')
            ->expectsQuestion('Konfirmasi Password', 'SuperSecretPassword12345')
            ->assertExitCode(1);

        $this->assertSame(1, User::count());
    }

    public function test_password_tidak_memenuhi_ketentuan_ditolak(): void
    {
        $this->seedFixtures();

        $this->artisan('pit:create-super-admin')
            ->expectsQuestion('Nama', 'Admin Sistem')
            ->expectsQuestion('Email', 'admin@example.com')
            ->expectsQuestion('Password', 'short')
            ->expectsQuestion('Konfirmasi Password', 'short')
            ->assertExitCode(1);

        $this->assertSame(0, User::count());
    }

    public function test_konfirmasi_password_berbeda_ditolak(): void
    {
        $this->seedFixtures();

        $this->artisan('pit:create-super-admin')
            ->expectsQuestion('Nama', 'Admin Sistem')
            ->expectsQuestion('Email', 'admin@example.com')
            ->expectsQuestion('Password', 'SuperSecretPassword12345')
            ->expectsQuestion('Konfirmasi Password', 'DifferentPassword12345')
            ->assertExitCode(1);

        $this->assertSame(0, User::count());
    }

    public function test_role_tidak_aktif_ditolak(): void
    {
        $this->seedFixtures();

        $role = Role::where('slug', 'super_admin')->first();
        $role->is_active = false;
        $role->save();

        $this->artisan('pit:create-super-admin')
            ->assertExitCode(1);

        $this->assertSame(0, User::count());
    }

    public function test_satker_tidak_aktif_ditolak(): void
    {
        $this->seedFixtures();

        $workUnit = WorkUnit::where('code', '690558')->first();
        $workUnit->is_active = false;
        $workUnit->save();

        $this->artisan('pit:create-super-admin')
            ->assertExitCode(1);

        $this->assertSame(0, User::count());
    }

    public function test_pembuatan_super_admin_kedua_ditolak(): void
    {
        $this->seedFixtures();

        $role = Role::where('slug', 'super_admin')->first();
        $workUnit = WorkUnit::where('code', '690558')->first();
        $user = User::create([
            'name' => 'Existing Super Admin',
            'email' => 'existing@example.com',
            'password' => Hash::make('SuperSecretPassword12345'),
        ]);
        $user->role_id = $role->id;
        $user->work_unit_id = $workUnit->id;
        $user->is_active = true;
        $user->save();

        $this->artisan('pit:create-super-admin')
            ->assertExitCode(0);

        $this->assertSame(1, User::count());
    }

    public function test_pembatalan_konfirmasi_tidak_membuat_akun(): void
    {
        $this->seedFixtures();

        $this->artisan('pit:create-super-admin')
            ->expectsQuestion('Nama', 'Admin Sistem')
            ->expectsQuestion('Email', 'admin@example.com')
            ->expectsQuestion('Password', 'SuperSecretPassword12345')
            ->expectsQuestion('Konfirmasi Password', 'SuperSecretPassword12345')
            ->expectsConfirmation('Lanjutkan membuat akun?', 'no')
            ->assertExitCode(0);

        $this->assertSame(0, User::count());
    }

    public function test_storage_failure_does_not_expose_internal_database_details(): void
    {
        $this->seedFixtures();
        User::creating(static fn () => throw new \RuntimeException('fixture-internal-storage-detail'));

        $this->artisan('pit:create-super-admin')
            ->expectsQuestion('Nama', 'Admin Sistem')
            ->expectsQuestion('Email', 'bootstrap@example.com')
            ->expectsQuestion('Password', 'FixturePassword12345')
            ->expectsQuestion('Konfirmasi Password', 'FixturePassword12345')
            ->expectsConfirmation('Lanjutkan membuat akun?', 'yes')
            ->expectsOutput('Gagal menyimpan akun Super Admin. Periksa koneksi dan struktur database.')
            ->doesntExpectOutputToContain('fixture-internal-storage-detail')
            ->assertExitCode(1);

        $this->assertDatabaseCount('users', 0);
    }

}