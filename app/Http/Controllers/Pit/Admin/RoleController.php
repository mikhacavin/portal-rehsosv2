<?php

namespace App\Http\Controllers\Pit\Admin;

use App\Http\Controllers\Controller;
use App\Models\Permission;
use App\Models\Role;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use RuntimeException;

class RoleController extends Controller
{
    private const DEFAULT_SLUGS = ['admin_pp', 'pusat', 'satker'];

    private const BUSINESS_KEYS = [
        'dashboard.view',
        'budgets.view', 'budgets.update', 'budgets.import', 'budgets.download',
        'timeline.view', 'timeline.create', 'timeline.update', 'timeline.delete',
        'links.view', 'links.create', 'links.update', 'links.delete',
        'documents.view', 'documents.upload', 'documents.update', 'documents.delete', 'documents.download',
        'officials.view', 'officials.create', 'officials.update', 'officials.delete',
    ];

    private const RESERVED_KEYS = [
        'users.view', 'users.manage', 'roles.view', 'roles.manage', 'work_units.view', 'work_units.manage',
    ];

    public function index(Request $request)
    {
        $filters = $request->validate([
            'q' => 'nullable|string|max:100',
            'type' => 'nullable|in:system,default,custom',
            'status' => 'nullable|in:active,inactive',
        ], [
            'q.max' => 'Pencarian maksimal 100 karakter.',
            'q.string' => 'Pencarian harus berupa teks.',
            'type.in' => 'Jenis role tidak valid.',
            'status.in' => 'Status role tidak valid.',
        ]);

        $query = Role::withCount(['users', 'permissions']);
        if (($filters['q'] ?? '') !== '') {
            $search = '%'.$filters['q'].'%';
            $query->where(fn ($roles) => $roles->where('name', 'like', $search)->orWhere('slug', 'like', $search));
        }

        $type = $filters['type'] ?? null;
        if ($type === 'system') {
            $query->where(fn ($roles) => $roles->where('is_system', true)->orWhere('slug', 'super_admin'));
        } elseif ($type === 'default') {
            $query->where('is_system', false)->whereIn('slug', self::DEFAULT_SLUGS);
        } elseif ($type === 'custom') {
            $query->where('is_system', false)->whereNotIn('slug', ['super_admin', ...self::DEFAULT_SLUGS]);
        }

        if (isset($filters['status'])) {
            $query->where('is_active', $filters['status'] === 'active');
        }

        return view('pit.admin.roles.index', [
            'roles' => $query->orderByRaw('CASE WHEN slug = ? THEN 0 ELSE 1 END', ['super_admin'])
                ->orderBy('name')->orderBy('id')->paginate(15)->appends($filters),
            'filters' => $filters,
            'page' => 'admin.roles',
            'pageTitle' => 'Manajemen Role',
            'permissionCatalog' => array_keys($this->catalog()),
        ]);
    }

    public function create()
    {
        return $this->roleView('form', 'Tambah Role');
    }

    public function store(Request $request)
    {
        $slug = $request->input('slug');
        if (is_string($slug)) {
            $request->merge(['slug' => strtolower(trim($slug))]);
        }

        $catalog = $this->catalog();
        $validated = $this->validateForm($request, $catalog, creating: true);
        $active = (bool) ($validated['activate'] ?? false);
        $keys = $validated['permissions'] ?? [];
        $this->requireViewIfActive($keys, $active, 'activate');

        DB::transaction(function () use ($validated, $active, $keys, $catalog) {
            $role = new Role();
            $role->slug = $validated['slug'];
            $role->name = $validated['name'];
            $role->description = $validated['description'] ?? null;
            $role->is_system = false;
            $role->is_active = $active;

            try {
                $this->saveRole($role);
            } catch (UniqueConstraintViolationException) {
                throw ValidationException::withMessages(['slug' => 'Kode role sudah digunakan.']);
            }

            $this->syncPermissions($role, $keys, $catalog);
        });

        return redirect()->route('pit.admin.roles.index')->with('success', 'Role dan hak akses telah disimpan.');
    }

    public function edit(Role $role)
    {
        $this->ensureEditable($role);

        return $this->roleView('form', 'Edit Role', $role);
    }

    public function update(Request $request, Role $role)
    {
        $this->updateGrants($request, $role, updateIdentity: true);

        return redirect()->route('pit.admin.roles.index')->with('success', 'Identitas dan hak akses role telah diperbarui.');
    }

    public function permissions(Role $role)
    {
        return $this->roleView('permissions', 'Hak Akses Role', $role);
    }

    public function updatePermissions(Request $request, Role $role)
    {
        $this->updateGrants($request, $role, updateIdentity: false);

        return redirect()->route('pit.admin.roles.permissions', $role)->with('success', 'Hak akses role telah diperbarui.');
    }

    public function updateStatus(Request $request, Role $role)
    {
        $this->ensureEditable($role);
        $validated = $request->validate([
            'expected_active' => 'required|boolean',
            'is_active' => 'required|boolean',
            'confirm_status' => ['required', Rule::in(['1'])],
        ], [
            'expected_active.*' => 'Status awal role tidak valid. Muat ulang halaman.',
            'is_active.*' => 'Status tujuan role tidak valid.',
            'confirm_status.*' => 'Konfirmasi perubahan status role terlebih dahulu.',
        ]);
        $active = (bool) $validated['is_active'];

        DB::transaction(function () use ($role, $validated, $active) {
            // Account placement locks the destination role before its work unit and user.
            $target = $this->lockEditableRole($role);
            if ($target->is_active !== (bool) $validated['expected_active']) {
                throw ValidationException::withMessages(['is_active' => 'Status role sudah berubah. Muat ulang halaman.']);
            }

            if (!$active && $target->users()->exists()) {
                throw ValidationException::withMessages(['is_active' => 'Pindahkan seluruh akun yang terkait sebelum menonaktifkan role.']);
            }

            $this->requireViewIfActive($this->assignedKeys($target), $active, 'is_active');
            $target->is_active = $active;
            $this->saveRole($target);
        });

        return redirect()->route('pit.admin.roles.edit', $role)
            ->with('success', $active ? 'Role telah diaktifkan.' : 'Role telah dinonaktifkan.');
    }

    private function roleView(string $view, string $title, ?Role $role = null)
    {
        $keys = $role ? $this->assignedKeys($role->loadCount('users')) : [];

        return view('pit.admin.roles.'.$view, [
            'managedRole' => $role,
            'assignedPermissionKeys' => $keys,
            'permissionVersion' => $role ? $this->version($keys) : null,
            'permissionCatalog' => array_keys($this->catalog()),
            'page' => 'admin.roles',
            'pageTitle' => $title,
        ]);
    }

    private function catalog(): array
    {
        return Permission::whereIn('key', [...self::BUSINESS_KEYS, ...self::RESERVED_KEYS])->pluck('id', 'key')->all();
    }

    private function validateForm(Request $request, array $catalog, bool $creating = false, bool $updateIdentity = false): array
    {
        $rules = [
            'permissions_present' => ['required', Rule::in(['1'])],
            'permissions' => ['sometimes', 'array', 'list', 'max:'.count(self::BUSINESS_KEYS)],
            'permissions.*' => ['bail', 'required', 'string', 'distinct:strict', Rule::in(array_intersect(self::BUSINESS_KEYS, array_keys($catalog)))],
        ];

        if ($creating || $updateIdentity) {
            $rules['name'] = 'required|string|max:100';
            $rules['description'] = 'nullable|string|max:500';
        }

        if ($creating) {
            $rules['slug'] = ['bail', 'required', 'string', 'max:100', 'regex:/\A[a-z][a-z0-9_]*\z/', Rule::notIn(['super_admin', ...self::DEFAULT_SLUGS]), Rule::unique('roles', 'slug')];
            $rules['activate'] = 'sometimes|required|boolean';
        } else {
            $rules['permission_version'] = ['required', 'string', 'regex:/\A[a-f0-9]{64}\z/'];
        }

        $validated = $request->validate($rules, [
            'name.*' => 'Nama role wajib diisi dan maksimal 100 karakter.',
            'description.*' => 'Deskripsi harus berupa teks dengan maksimal 500 karakter.',
            'slug.regex' => 'Kode role harus diawali huruf kecil dan hanya berisi huruf kecil, angka, atau garis bawah.',
            'slug.not_in' => 'Kode tersebut diperuntukkan bagi role sistem atau bawaan.',
            'slug.unique' => 'Kode role sudah digunakan.',
            'slug.*' => 'Kode role wajib diisi dan maksimal 100 karakter.',
            'activate.*' => 'Pilihan status awal role tidak valid.',
            'permissions_present.*' => 'Matriks hak akses belum dikirim. Muat ulang halaman.',
            'permissions.*.*' => 'Setiap izin harus unik dan berasal dari katalog izin bisnis.',
            'permissions.array' => 'Hak akses harus dikirim sebagai daftar.',
            'permissions.list' => 'Hak akses harus dikirim sebagai daftar.',
            'permissions.max' => 'Maksimal 22 izin bisnis dapat dipilih.',
            'permission_version.*' => 'Versi hak akses tidak valid. Muat ulang halaman.',
        ]);

        $keys = $validated['permissions'] ?? [];
        foreach ($keys as $key) {
            [$module, $action] = explode('.', $key, 2);
            if ($action !== 'view' && !in_array($module.'.view', $keys, true)) {
                throw ValidationException::withMessages(['permissions' => 'Pilih izin Lihat pada modul yang sama untuk setiap izin tindakan.']);
            }
        }

        return $validated;
    }

    private function updateGrants(Request $request, Role $role, bool $updateIdentity): void
    {
        $this->ensureEditable($role);
        $catalog = $this->catalog();
        $validated = $this->validateForm($request, $catalog, updateIdentity: $updateIdentity);
        $keys = $validated['permissions'] ?? [];

        DB::transaction(function () use ($role, $validated, $keys, $catalog, $updateIdentity) {
            $target = $this->lockEditableRole($role);
            if ($validated['permission_version'] !== $this->version($this->assignedKeys($target))) {
                throw ValidationException::withMessages(['permission_version' => 'Hak akses telah berubah. Muat ulang halaman sebelum menyimpan.']);
            }

            $this->requireViewIfActive($keys, $target->is_active, 'permissions');
            if ($updateIdentity) {
                $target->name = $validated['name'];
                $target->description = $validated['description'] ?? null;
                $this->saveRole($target);
            }

            $this->syncPermissions($target, $keys, $catalog);
        });
    }

    private function lockEditableRole(Role $role): Role
    {
        $target = Role::whereKey($role->id)->lockForUpdate()->firstOrFail();
        $this->ensureEditable($target);

        return $target;
    }

    private function ensureEditable(Role $role): void
    {
        abort_if($role->is_system || $role->slug === 'super_admin', 403);
    }

    private function assignedKeys(Role $role): array
    {
        return $role->permissions()->orderBy('permissions.key')->pluck('permissions.key')->all();
    }

    private function version(array $keys): string
    {
        sort($keys, SORT_STRING);

        return hash('sha256', json_encode($keys, JSON_THROW_ON_ERROR));
    }

    private function requireViewIfActive(array $keys, bool $active, string $field): void
    {
        $businessViews = array_filter(self::BUSINESS_KEYS, fn ($key) => str_ends_with($key, '.view'));
        if ($active && !array_intersect($keys, $businessViews)) {
            throw ValidationException::withMessages([$field => 'Role aktif memerlukan setidaknya satu izin Lihat modul portal.']);
        }
    }

    private function saveRole(Role $role): void
    {
        $expected = $role->only('name', 'slug', 'description', 'is_system', 'is_active');
        if (!$role->saveOrFail() || $role->refresh()->only(array_keys($expected)) !== $expected) {
            throw new RuntimeException('Role gagal disimpan.');
        }
    }

    private function syncPermissions(Role $role, array $keys, array $catalog): void
    {
        $role->permissions()->sync(array_map(fn ($key) => $catalog[$key], $keys));

        if ($this->version($this->assignedKeys($role)) !== $this->version($keys)) {
            throw new RuntimeException('Hak akses role gagal disimpan.');
        }
    }
}
