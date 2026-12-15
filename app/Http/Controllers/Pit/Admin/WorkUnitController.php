<?php

namespace App\Http\Controllers\Pit\Admin;

use App\Http\Controllers\Controller;
use App\Models\WorkUnit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class WorkUnitController extends Controller
{
    public function index(Request $request)
    {
        if (!Gate::allows('pit.permission', ['work_units.view'])) {
            abort(403);
        }

        $validated = $request->validate([
            'search' => 'nullable|string|max:100',
            'type' => 'nullable|in:pusat,sentra_terpadu,sentra',
            'status' => 'nullable|in:active,inactive',
        ]);

        $search = $validated['search'] ?? null;
        $type = $validated['type'] ?? null;
        $status = $validated['status'] ?? null;

        $query = WorkUnit::select('id', 'code', 'name', 'short_name', 'type', 'is_active')
            ->withCount('users')
            ->orderBy('code');

        if ($search) {
            $query->where(function ($q) use ($search) {
                $q->where('code', 'like', '%' . $search . '%')
                    ->orWhere('name', 'like', '%' . $search . '%')
                    ->orWhere('short_name', 'like', '%' . $search . '%');
            });
        }

        if ($type) {
            $query->where('type', $type);
        }

        if ($status === 'active') {
            $query->where('is_active', true);
        } elseif ($status === 'inactive') {
            $query->where('is_active', false);
        }

        $workUnits = $query->paginate(15)
            ->appends($request->only(['search', 'type', 'status']));

        $filters = [
            'search' => $search,
            'type' => $type,
            'status' => $status,
        ];

        return view('pit.admin.work-units.index', [
            'workUnits' => $workUnits,
            'filters' => $filters,
            'page' => 'admin-work-units',
            'pageTitle' => 'Manajemen Satuan Kerja',
        ]);
    }

    public function create()
    {
        if (!Gate::allows('pit.permission', ['work_units.manage'])) {
            abort(403);
        }

        return view('pit.admin.work-units.form', [
            'managedWorkUnit' => null,
            'page' => 'admin-work-units',
            'pageTitle' => 'Tambah Satker',
        ]);
    }

    public function store(Request $request)
    {
        if (!Gate::allows('pit.permission', ['work_units.manage'])) {
            abort(403);
        }

        $validated = $request->validate([
            'code' => [
                'required',
                'string',
                'max:30',
                Rule::unique('work_units', 'code'),
            ],
            'name' => 'required|string|max:255',
            'short_name' => 'nullable|string|max:100',
            'type' => ['required', 'string', Rule::in(['pusat', 'sentra_terpadu', 'sentra'])],
        ]);

        DB::transaction(function () use ($validated) {
            $unit = new WorkUnit();
            $unit->code = $validated['code'];
            $unit->name = $validated['name'];
            $unit->short_name = $validated['short_name'] ?? null;
            $unit->type = $validated['type'];
            $unit->is_active = true;
            $unit->saveOrFail();
        });

        return redirect()->route('pit.admin.work-units.index')
            ->with('success', 'Satuan kerja baru telah ditambahkan.');
    }

    public function edit(Request $request, WorkUnit $workUnit)
    {
        if (!Gate::allows('pit.permission', ['work_units.manage'])) {
            abort(403);
        }

        if ($workUnit->code === '690558') {
            abort(403);
        }

        $workUnit->loadCount('users');

        return view('pit.admin.work-units.form', [
            'managedWorkUnit' => $workUnit,
            'page' => 'admin-work-units',
            'pageTitle' => 'Edit Satker',
        ]);
    }

    public function update(Request $request, WorkUnit $workUnit)
    {
        if (!Gate::allows('pit.permission', ['work_units.manage'])) {
            abort(403);
        }

        if ($workUnit->code === '690558') {
            abort(403);
        }

        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'short_name' => 'nullable|string|max:100',
            'type' => ['required', 'string', Rule::in(['pusat', 'sentra_terpadu', 'sentra'])],
        ]);

        DB::transaction(function () use ($workUnit, $validated) {
            $workUnit->name = $validated['name'];
            $workUnit->short_name = $validated['short_name'] ?? null;
            $workUnit->type = $validated['type'];
            $workUnit->saveOrFail();
        });

        return redirect()->route('pit.admin.work-units.index')
            ->with('success', 'Data satuan kerja telah diperbarui.');
    }

    public function updateStatus(Request $request, WorkUnit $workUnit)
    {
        if (!Gate::allows('pit.permission', ['work_units.manage'])) {
            abort(403);
        }

        if ($workUnit->code === '690558') {
            abort(403);
        }

        $validated = $request->validate([
            'is_active' => ['required', Rule::in(["0", "1"])],
            'expected_active' => ['required', Rule::in(["0", "1"])],
            'confirm_status' => ['required', function ($attribute, $value, $fail) {
                if (!in_array($value, [1, "1", true], true)) {
                    $fail('Konfirmasi perubahan status satker terlebih dahulu.');
                }
            }],
        ], [
            'confirm_status.required' => 'Konfirmasi perubahan status satker terlebih dahulu.',
        ]);

        $newActive = (bool) (int) $validated['is_active'];
        $expectedActive = (bool) (int) $validated['expected_active'];

        [$target, $error] = DB::transaction(function () use ($workUnit, $newActive, $expectedActive) {
            // Account placement locks the destination unit before writing the user.
            $target = WorkUnit::whereKey($workUnit->id)->lockForUpdate()->firstOrFail();
            abort_if($target->code === '690558', 403);

            if ($target->is_active !== $expectedActive) {
                return [$target, 'Status satker telah berubah oleh pengguna lain. Muat ulang halaman.'];
            }

            if (!$newActive) {
                $userCount = $target->users()->count();
                if ($userCount > 0) {
                    return [$target, 'Satker tidak dapat dinonaktifkan karena masih memiliki ' . number_format($userCount, 0, ',', '.') . ' akun terhubung.'];
                }
            }

            $target->is_active = $newActive;
            $target->saveOrFail();
            $target->refresh();

            if ($target->is_active !== $newActive) {
                throw ValidationException::withMessages([
                    'is_active' => 'Gagal menyimpan status satker. Silakan coba lagi.',
                ]);
            }

            return [$target, null];
        });

        $redirect = redirect()->route('pit.admin.work-units.index');
        if ($error !== null) {
            return $redirect->with('error', $error);
        }

        $action = $newActive ? 'diaktifkan' : 'dinonaktifkan';

        return $redirect->with('success', 'Satker "' . $target->name . '" telah ' . $action . '.');
    }
}
