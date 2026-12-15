<?php

namespace App\Services\Pit;

use App\Models\User;
use Illuminate\Support\Facades\DB;

class AccessControl
{
    /**
     * Periksa apakah user layak mengakses sistem.
     *
     * Satu query database memeriksa user, role dan work_unit secara bersamaan.
     *
     * Layak jika:
     * - User ada dalam database.
     * - User is_active = true.
     * - User memiliki role yang valid dan aktif.
     * - User memiliki work_unit yang valid dan aktif.
     */
    public function isEligible(User $user): bool
    {
        // User yang belum tersimpan atau tidak ada di database ditolak
        if (!$user->exists) {
            return false;
        }

        return User::where('id', $user->id)
            ->where('is_active', true)
            ->whereHas('role', function ($q) {
                $q->where('is_active', true);
            })
            ->whereHas('workUnit', function ($q) {
                $q->where('is_active', true);
            })
            ->exists();
    }

    /**
     * Periksa apakah user diizinkan mengakses permission tertentu.
     *
     * Satu query database memeriksa eligibility, role, permission dan
     * assignment secara bersamaan.
     *
     * Diizinkan jika:
     * - User memenuhi isEligible().
     * - Permission key valid (format lowercase module.action).
     * - Permission benar-benar diberikan kepada role user melalui pivot.
     * - Admin permission (users.*, roles.*, work_units.*) hanya untuk
     *   role super_admin dengan is_system = true.
     */
    public function allows(User $user, string $permissionKey): bool
    {
        // User yang belum tersimpan atau tidak ada di database ditolak
        if (!$user->exists) {
            return false;
        }

        // Tolak permission key kosong atau tidak valid (format module.action lowercase)
        if (empty($permissionKey) || !preg_match('/^[a-z0-9_]+\.[a-z0-9_]+$/', $permissionKey)) {
            return false;
        }

        $adminModules = ['users', 'roles', 'work_units'];
        $module = explode('.', $permissionKey, 2)[0] ?? '';

        return User::where('id', $user->id)
            ->where('is_active', true)
            ->whereHas('role', function ($q) use ($permissionKey, $module, $adminModules) {
                $q->where('is_active', true);

                // Admin permission hanya untuk super_admin dengan is_system = true
                if (in_array($module, $adminModules, true)) {
                    $q->where('slug', 'super_admin')->where('is_system', true);
                }

                $q->whereHas('permissions', function ($p) use ($permissionKey) {
                    $p->where('key', $permissionKey);
                });
            })
            ->whereHas('workUnit', function ($q) {
                $q->where('is_active', true);
            })
            ->exists();
    }
}