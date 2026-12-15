<?php

namespace App\Http\Controllers\Pit\Admin;

use App\Http\Controllers\Controller;
use App\Models\Role;
use App\Models\User;
use App\Models\WorkUnit;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class UserController extends Controller
{
    /**
     * Daftar pengguna (read-only).
     */
    public function index(Request $request)
    {
        if (!Gate::allows('pit.permission', ['users.view'])) {
            abort(403);
        }

        $validated = $request->validate([
            'search' => 'nullable|string|max:100',
            'role_id' => 'nullable|integer|exists:roles,id',
            'work_unit_id' => 'nullable|integer|exists:work_units,id',
            'status' => 'nullable|in:active,inactive',
        ]);

        $search = $validated['search'] ?? null;
        $roleId = $validated['role_id'] ?? null;
        $workUnitId = $validated['work_unit_id'] ?? null;
        $status = $validated['status'] ?? null;

        $query = User::select('id', 'name', 'email', 'role_id', 'work_unit_id', 'is_active')
            ->with(['role', 'workUnit']);

        if ($search) {
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', '%' . $search . '%')
                    ->orWhere('email', 'like', '%' . $search . '%');
            });
        }

        if ($roleId) {
            $query->where('role_id', $roleId);
        }

        if ($workUnitId) {
            $query->where('work_unit_id', $workUnitId);
        }

        if ($status === 'active') {
            $query->where('is_active', true);
        } elseif ($status === 'inactive') {
            $query->where('is_active', false);
        }

        $users = $query->orderBy('name')->orderBy('id')->paginate(15)
            ->appends($request->only(['search', 'role_id', 'work_unit_id', 'status']));

        $roles = Role::select('id', 'name', 'slug')
            ->orderBy('name')
            ->get();

        $workUnits = WorkUnit::select('id', 'code', 'name', 'short_name')
            ->orderBy('code')
            ->get();

        $filters = [
            'search' => $search,
            'role_id' => $roleId,
            'work_unit_id' => $workUnitId,
            'status' => $status,
        ];

        return view('pit.admin.users.index', [
            'users' => $users,
            'roles' => $roles,
            'workUnits' => $workUnits,
            'filters' => $filters,
            'page' => 'admin-users',
            'pageTitle' => 'Manajemen Akun',
        ]);
    }

    public function create(Request $request)
    {
        if (!Gate::allows('pit.permission', ['users.manage'])) {
            abort(403);
        }

        $roles = Role::where('is_active', true)
            ->where('is_system', false)
            ->where('slug', '!=', 'super_admin')
            ->select('id', 'name', 'slug')
            ->orderBy('name')
            ->get();

        $workUnits = WorkUnit::where('is_active', true)
            ->select('id', 'code', 'name', 'short_name')
            ->orderBy('code')
            ->get();

        return view('pit.admin.users.form', [
            'managedUser' => null,
            'roles' => $roles,
            'workUnits' => $workUnits,
            'page' => 'admin-users',
            'pageTitle' => 'Tambah Akun',
        ]);
    }

    public function store(Request $request)
    {
        if (!Gate::allows('pit.permission', ['users.manage'])) {
            abort(403);
        }

        $validated = $this->validateAccount($request);
        $passwordHash = Hash::make($validated['password']);

        DB::transaction(function () use ($validated, $passwordHash) {
            $this->lockAssignableRole($validated['role_id']);
            $this->lockActiveWorkUnit($validated['work_unit_id']);

            $user = new User();
            $user->password = $passwordHash;
            $user->is_active = false;
            $this->saveAccount($user, $validated);
        });

        return redirect()->route('pit.admin.users.index')
            ->with('success', 'Akun baru telah disimpan dalam status tidak aktif.');
    }

    public function edit(Request $request, User $user)
    {
        if (!Gate::allows('pit.permission', ['users.manage'])) {
            abort(403);
        }

        $role = Role::where('id', $user->role_id)->first();

        if ($role?->is_system || $role?->slug === 'super_admin') {
            abort(403);
        }

        $roles = Role::where('is_active', true)
            ->where('is_system', false)
            ->where('slug', '!=', 'super_admin')
            ->select('id', 'name', 'slug')
            ->orderBy('name')
            ->get();

        $workUnits = WorkUnit::where('is_active', true)
            ->select('id', 'code', 'name', 'short_name')
            ->orderBy('code')
            ->get();

        return view('pit.admin.users.form', [
            'managedUser' => $user,
            'roles' => $roles,
            'workUnits' => $workUnits,
            'page' => 'admin-users',
            'pageTitle' => 'Edit Akun',
        ]);
    }

    public function update(Request $request, User $user)
    {
        if (!Gate::allows('pit.permission', ['users.manage'])) {
            abort(403);
        }

        $role = Role::where('id', $user->role_id)->first();

        if ($role?->is_system || $role?->slug === 'super_admin') {
            abort(403);
        }

        $validated = $this->validateAccount($request, $user);

        DB::transaction(function () use ($user, $validated) {
            $this->lockAssignableRole($validated['role_id']);
            $this->lockActiveWorkUnit($validated['work_unit_id']);
            $target = User::whereKey($user->id)->lockForUpdate()->firstOrFail();

            abort_if($target->role?->is_system || $target->role?->slug === 'super_admin', 403);

            $this->saveAccount($target, $validated);
        });

        return redirect()->route('pit.admin.users.index')
            ->with('success', 'Data akun telah diperbarui.');
    }

    /**
     * Halaman kelola akses akun.
     */
    public function access(Request $request, User $user)
    {
        if (!Gate::allows('pit.permission', ['users.manage'])) {
            abort(403);
        }

        $user->load('role', 'workUnit');

        // Perlindungan system account dan super_admin
        if ($user->role?->is_system || $user->role?->slug === 'super_admin') {
            abort(403);
        }

        // Perlindungan administrator yang sedang login
        if ((string) $user->id === (string) Auth::guard('web')->id()) {
            abort(403);
        }

        return view('pit.admin.users.access', [
            'managedUser' => $user,
            'page' => 'admin-users',
            'pageTitle' => 'Kelola Akses Akun',
        ]);
    }

    /**
     * Perbarui status akun (aktif/nonaktif).
     */
    public function updateStatus(Request $request, User $user)
    {
        if (!Gate::allows('pit.permission', ['users.manage'])) {
            abort(403);
        }

        // Perlindungan system account dan super_admin
        $user->load('role', 'workUnit');
        if ($user->role?->is_system || $user->role?->slug === 'super_admin') {
            abort(403);
        }

        $validated = $request->validate([
            'is_active' => ['required', Rule::in(["0", "1"])],
            'expected_active' => ['required', Rule::in(["0", "1"])],
            'confirm_status' => ['required', function ($attribute, $value, $fail) {
                if (!in_array($value, [1, "1", true], true)) {
                    $fail('Konfirmasi perubahan status akun terlebih dahulu.');
                }
            }],
        ], [
            'confirm_status.required' => 'Konfirmasi perubahan status akun terlebih dahulu.',
        ]);

        $newActive = (bool) (int) $validated['is_active'];
        $expectedActive = (bool) (int) $validated['expected_active'];

        $target = DB::transaction(function () use ($user, $newActive, $expectedActive) {
            $target = User::whereKey($user->id)->lockForUpdate()->firstOrFail();
            $target->load('role', 'workUnit');

            abort_if($target->role?->is_system || $target->role?->slug === 'super_admin', 403);

            if ($target->is_active !== $expectedActive) {
                return null;
            }

            if ($newActive && (!$target->role?->is_active || !$target->workUnit?->is_active)) {
                throw ValidationException::withMessages([
                    'is_active' => 'Role dan satuan kerja harus aktif dan valid untuk aktivasi akun.',
                ]);
            }

            $target->is_active = $newActive;
            $target->saveOrFail();
            $target->refresh();

            if ($target->is_active !== $newActive) {
                throw ValidationException::withMessages([
                    'is_active' => 'Gagal menyimpan status akun. Silakan coba lagi.',
                ]);
            }

            if (!$newActive) {
                $this->revokeUserSessions($target->id);
            }

            return $target;
        });

        if (!$target) {
            return redirect()->route('pit.admin.users.access', $user)
                ->with('error', 'Status akun telah berubah oleh pengguna lain. Muat ulang halaman.');
        }

        $action = $newActive ? 'diaktifkan' : 'dinonaktifkan';

        return redirect()->route('pit.admin.users.access', $target)
            ->with('success', "Akun {$target->name} telah {$action}.");
    }

    /**
     * Reset kata sandi pengguna.
     */
    public function resetPassword(Request $request, User $user)
    {
        if (!Gate::allows('pit.permission', ['users.manage'])) {
            abort(403);
        }

        $user->load('role', 'workUnit');

        // Perlindungan system account dan super_admin
        if ($user->role?->is_system || $user->role?->slug === 'super_admin') {
            abort(403);
        }

        $validated = $request->validate([
            'password' => $this->passwordRules(),
            'confirm_password' => ['required', function ($attribute, $value, $fail) {
                if (!in_array($value, [1, "1", true], true)) {
                    $fail('Konfirmasi penggantian kata sandi terlebih dahulu.');
                }
            }],
        ], [
            'confirm_password.required' => 'Konfirmasi penggantian kata sandi terlebih dahulu.',
        ]);

        DB::transaction(function () use ($user, $validated) {
            // Query ulang dan lock
            $target = User::where('id', $user->id)->lockForUpdate()->first();

            if (!$target) {
                abort(404);
            }

            $target->load('role', 'workUnit');

            // Perlindungan system account
            if ($target->role?->is_system || $target->role?->slug === 'super_admin') {
                abort(403);
            }

            $target->password = Hash::make($validated['password']);
            $target->remember_token = Str::random(60);
            $target->saveOrFail();

            // Cabut database sessions target
            $this->revokeUserSessions($target->id);
        });

        return redirect()->route('pit.admin.users.access', $user)
            ->with('success', 'Kata sandi telah diubah. Password lama tidak berlaku lagi.');
    }

    private function validateAccount(Request $request, ?User $target = null): array
    {
        $email = $request->input('email');
        if (is_string($email)) {
            $request->merge(['email' => strtolower(trim($email))]);
        }

        $rules = [
            'name' => 'required|string|max:255',
            'email' => [
                'bail', 'required', 'string', 'email', 'max:255',
                function ($attribute, $value, $fail) use ($target) {
                    $accounts = User::whereRaw('LOWER(email) = ?', [$value]);
                    if ($target) {
                        $accounts->whereKeyNot($target->id);
                    }

                    if ($accounts->exists()) {
                        $fail('Email sudah digunakan.');
                    }
                },
            ],
            'role_id' => [
                'required', 'integer',
                Rule::exists('roles', 'id')->where(fn ($query) => $query
                    ->where('is_active', true)
                    ->where('is_system', false)
                    ->where('slug', '!=', 'super_admin')),
            ],
            'work_unit_id' => [
                'required', 'integer',
                Rule::exists('work_units', 'id')->where('is_active', true),
            ],
        ];

        if (!$target) {
            $rules['password'] = $this->passwordRules();
        }

        return $request->validate($rules);
    }

    private function passwordRules(): array
    {
        return [
            'bail', 'required', 'string', 'confirmed', 'min:8', 'max:72',
            function ($attribute, $value, $fail) {
                if (config('hashing.driver') === 'bcrypt') {
                    if (strlen($value) > 72) {
                        $fail('Kata sandi tidak boleh melebihi 72 byte.');
                    } elseif (str_contains($value, "\0")) {
                        $fail('Kata sandi tidak boleh memuat karakter null.');
                    }
                }
            },
        ];
    }

    private function lockAssignableRole(int $id): void
    {
        // Placement locks the destination role, destination work unit, and then the user.
        // Deactivation locks its own parent first. Moving away only reduces the source count.
        $role = Role::whereKey($id)->lockForUpdate()->first();

        if (!$role?->is_active || $role->is_system || $role->slug === 'super_admin') {
            throw ValidationException::withMessages(['role_id' => 'Pilih role aktif yang dapat ditetapkan ke akun.']);
        }
    }

    private function lockActiveWorkUnit(int $id): void
    {
        $unit = WorkUnit::whereKey($id)->lockForUpdate()->first();

        if (!$unit?->is_active) {
            throw ValidationException::withMessages(['work_unit_id' => 'Satuan kerja harus aktif.']);
        }
    }

    private function saveAccount(User $user, array $validated): void
    {
        $user->name = $validated['name'];
        $user->email = $validated['email'];
        $user->role_id = $validated['role_id'];
        $user->work_unit_id = $validated['work_unit_id'];

        try {
            $user->saveOrFail();
        } catch (UniqueConstraintViolationException $exception) {
            // SQLite reports the column, while MySQL reports the index name.
            $constraint = $exception->errorInfo[2] ?? '';
            if (!str_contains($constraint, 'users.email') && !str_contains($constraint, 'users_email_unique')) {
                throw $exception;
            }

            throw ValidationException::withMessages(['email' => 'Email sudah digunakan.']);
        }
    }

    private function revokeUserSessions(int $userId): void
    {
        if (config('session.driver') === 'database') {
            DB::connection(config('session.connection'))
                ->table(config('session.table'))
                ->where('user_id', $userId)
                ->delete();
        }
    }
}
