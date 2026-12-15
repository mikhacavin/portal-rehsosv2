<?php

namespace App\Console\Commands;

use App\Models\User;
use App\Models\Role;
use App\Models\WorkUnit;
use App\Models\Permission;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;

class CreateSuperAdmin extends Command
{
    protected $signature = 'pit:create-super-admin';

    protected $description = 'Membuat akun Super Admin pertama untuk PIT.';

    private const WORK_UNIT_CODE = '690558';
    private const ROLE_SLUG = 'super_admin';
    private const ADMIN_PERMISSIONS = [
        'users.view', 'users.manage',
        'roles.view', 'roles.manage',
        'work_units.view', 'work_units.manage',
        'dashboard.view',
    ];

    public function handle(): int
    {
        if (!$this->laravel->runningInConsole() || !$this->input->isInteractive()) {
            $this->error('Command ini harus dijalankan secara interaktif.');
            return self::FAILURE;
        }

        $role = Role::where('slug', self::ROLE_SLUG)
            ->where('is_active', true)
            ->where('is_system', true)
            ->first();

        if (!$role) {
            $this->error('Role super_admin tidak tersedia atau tidak aktif.');
            return self::FAILURE;
        }

        $workUnit = WorkUnit::where('code', self::WORK_UNIT_CODE)
            ->where('is_active', true)
            ->first();

        if (!$workUnit) {
            $this->error('Satuan kerja dengan kode ' . self::WORK_UNIT_CODE . ' tidak tersedia atau tidak aktif.');
            return self::FAILURE;
        }

        $missingPermissions = [];
        foreach (self::ADMIN_PERMISSIONS as $permKey) {
            if (!Permission::where('key', $permKey)->exists()) {
                $missingPermissions[] = $permKey;
            }
        }

        if (!empty($missingPermissions)) {
            $this->error('Permission berikut tidak tersedia: ' . implode(', ', $missingPermissions));
            return self::FAILURE;
        }

        $existingSuperAdmin = User::where('role_id', $role->id)->first();
        if ($existingSuperAdmin) {
            $this->info('Akun Super Admin sudah tersedia.');
            $this->info('Email: ' . $existingSuperAdmin->email);
            $this->info('Satuan kerja: ' . ($existingSuperAdmin->workUnit ? $existingSuperAdmin->workUnit->name : 'Tidak diketahui'));
            return self::SUCCESS;
        }

        $name = $this->ask('Nama');
        $email = $this->ask('Email');
        $password = $this->secret('Password');
        $passwordConfirmation = $this->secret('Konfirmasi Password');

        if (empty($name) || mb_strlen($name) > 255) {
            $this->error('Nama wajib diisi dan maksimal 255 karakter.');
            return self::FAILURE;
        }

        $email = strtolower(trim($email));

        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $this->error('Email tidak valid.');
            return self::FAILURE;
        }

        if (User::whereRaw('LOWER(email) = ?', [$email])->exists()) {
            $this->error('Email sudah digunakan.');
            return self::FAILURE;
        }

        if (mb_strlen($password) < 15) {
            $this->error('Password minimal 15 karakter.');
            return self::FAILURE;
        }

        if (config('hashing.driver') === 'bcrypt' && strlen($password) > 72) {
            $this->error('Password melebihi batas 72 byte untuk driver bcrypt.');
            return self::FAILURE;
        }

        if ($password !== $passwordConfirmation) {
            $this->error('Password dan konfirmasi password tidak sama.');
            return self::FAILURE;
        }

        $this->info('');
        $this->info('Ringkasan pembuatan akun Super Admin:');
        $this->info('  Nama     : ' . $name);
        $this->info('  Email    : ' . $email);
        $this->info('  Role     : Super Admin (' . $role->slug . ')');
        $this->info('  Satker   : ' . $workUnit->name . ' (' . $workUnit->code . ')');
        $this->info('');

        $confirm = $this->confirm('Lanjutkan membuat akun?', false);

        if (!$confirm) {
            $this->info('Pembuatan akun dibatalkan.');
            return self::SUCCESS;
        }

        try {
            DB::transaction(function () use ($name, $email, $password, $role, $workUnit) {
                $roleCheck = Role::where('id', $role->id)
                    ->where('is_active', true)
                    ->where('is_system', true)
                    ->first();

                if (!$roleCheck) {
                    throw ValidationException::withMessages([
                        'role' => 'Role super_admin tidak tersedia atau tidak aktif.',
                    ]);
                }

                $workUnitCheck = WorkUnit::where('id', $workUnit->id)
                    ->where('is_active', true)
                    ->first();

                if (!$workUnitCheck) {
                    throw ValidationException::withMessages([
                        'work_unit' => 'Satuan kerja tidak tersedia atau tidak aktif.',
                    ]);
                }

                $existingCheck = User::where('role_id', $role->id)->first();
                if ($existingCheck) {
                    throw ValidationException::withMessages([
                        'user' => 'Akun Super Admin sudah tersedia.',
                    ]);
                }

                $user = new User();
                $user->name = $name;
                $user->email = $email;
                $user->password = Hash::make($password);
                $user->role_id = $role->id;
                $user->work_unit_id = $workUnit->id;
                $user->is_active = true;
                if (!$user->saveOrFail()) {
                    throw new \RuntimeException('Penyimpanan akun dibatalkan.');
                }
            });
        } catch (ValidationException $e) {
            $this->error($e->getMessage());
            return self::FAILURE;
        } catch (\Exception) {
            $this->error('Gagal menyimpan akun Super Admin. Periksa koneksi dan struktur database.');
            return self::FAILURE;
        }

        $createdUser = User::with(['role', 'workUnit'])->where('email', $email)->first();

        $this->info('');
        $this->info('Akun Super Admin berhasil dibuat.');
        $this->info('  Nama     : ' . $createdUser->name);
        $this->info('  Email    : ' . $createdUser->email);
        $this->info('  Role     : Super Admin (' . $createdUser->role->slug . ')');
        $this->info('  Satker   : ' . $createdUser->workUnit->name . ' (' . $createdUser->workUnit->code . ')');
        $this->info('  Status   : Aktif');
        $this->info('');

        return self::SUCCESS;
    }
}