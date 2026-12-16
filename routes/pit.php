<?php

use App\Http\Controllers\Pit\Admin\RoleController;
use App\Http\Controllers\Pit\AuthController;
use App\Http\Controllers\Pit\BudgetImportController;
use Illuminate\Support\Facades\Route;

// Prototipe: middleware auth/policy diterapkan setelah backend selesai.
Route::prefix('pit')->name('pit.')->group(function () {
    // Login dan logout (diakses oleh guest atau pengguna terautentikasi)
    Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
    Route::post('/login', [AuthController::class, 'login'])->name('store');
    Route::post('/logout', [AuthController::class, 'logout'])->name('logout');

    // Halaman PIT yang dilindungi RBAC
    Route::prefix('')->name('')->group(function () {
        Route::view('', 'pit.pages.dashboard', ['page' => 'dashboard', 'pageTitle' => 'Dashboard'])
            ->middleware(['pit.auth:web', 'pit.access', 'pit.permission.middleware:dashboard.view'])
            ->name('dashboard');
        Route::get('target-anggaran', [BudgetImportController::class, 'dashboard'])
            ->middleware(['pit.auth:web', 'pit.access', 'pit.permission.middleware:budgets.view'])
            ->name('target-anggaran');

        Route::prefix('target-anggaran/impor')->name('budget-imports.')
            ->middleware(['pit.auth:web', 'pit.access', 'pit.permission.middleware:budgets.view', 'pit.permission.middleware:budgets.import'])
            ->group(function () {
                Route::get('/', [BudgetImportController::class, 'index'])->name('index');
                Route::post('/', [BudgetImportController::class, 'store'])->name('store');
                Route::post('cek-berkas', [BudgetImportController::class, 'inspect'])->name('inspect');
                Route::get('template/{kind}', [BudgetImportController::class, 'template'])
                    ->middleware('pit.permission.middleware:budgets.download')->name('template');
                Route::get('{batch}', [BudgetImportController::class, 'show'])->whereNumber('batch')->name('show');
                Route::delete('{batch}', [BudgetImportController::class, 'destroy'])->whereNumber('batch')->name('destroy');
                Route::post('{batch}/status', [BudgetImportController::class, 'transition'])->whereNumber('batch')->name('transition');
            });

        Route::view('timeline', 'pit.pages.timeline', ['page' => 'timeline', 'pageTitle' => 'Timeline'])
            ->middleware(['pit.auth:web', 'pit.access', 'pit.permission.middleware:timeline.view'])
            ->name('timeline');
        Route::view('direktori-tautan', 'pit.pages.direktori-tautan', ['page' => 'links', 'pageTitle' => 'Direktori Tautan'])
            ->middleware(['pit.auth:web', 'pit.access', 'pit.permission.middleware:links.view'])
            ->name('direktori-tautan');
        Route::view('pusat-dokumen', 'pit.pages.pusat-dokumen', ['page' => 'docs', 'pageTitle' => 'Pusat Dokumen'])
            ->middleware(['pit.auth:web', 'pit.access', 'pit.permission.middleware:documents.view'])
            ->name('pusat-dokumen');
        Route::view('direktori-pejabat', 'pit.pages.direktori-pejabat', ['page' => 'people', 'pageTitle' => 'Direktori Pejabat'])
            ->middleware(['pit.auth:web', 'pit.access', 'pit.permission.middleware:officials.view'])
            ->name('direktori-pejabat');

        // Administrasi: manajemen akun (read-only)
        Route::get('/admin/users', [\App\Http\Controllers\Pit\Admin\UserController::class, 'index'])
            ->middleware(['pit.auth:web', 'pit.access', 'pit.permission.middleware:users.view'])
            ->name('admin.users.index');

        Route::get('/admin/users/create', [\App\Http\Controllers\Pit\Admin\UserController::class, 'create'])
            ->middleware(['pit.auth:web', 'pit.access', 'pit.permission.middleware:users.view', 'pit.permission.middleware:users.manage'])
            ->name('admin.users.create');

        Route::post('/admin/users', [\App\Http\Controllers\Pit\Admin\UserController::class, 'store'])
            ->middleware(['pit.auth:web', 'pit.access', 'pit.permission.middleware:users.view', 'pit.permission.middleware:users.manage'])
            ->name('admin.users.store');

        Route::get('/admin/users/{user}/edit', [\App\Http\Controllers\Pit\Admin\UserController::class, 'edit'])
            ->middleware(['pit.auth:web', 'pit.access', 'pit.permission.middleware:users.view', 'pit.permission.middleware:users.manage'])
            ->name('admin.users.edit');

        Route::put('/admin/users/{user}', [\App\Http\Controllers\Pit\Admin\UserController::class, 'update'])
            ->middleware(['pit.auth:web', 'pit.access', 'pit.permission.middleware:users.view', 'pit.permission.middleware:users.manage'])
            ->name('admin.users.update');
        Route::get('/admin/users/{user}/access', [\App\Http\Controllers\Pit\Admin\UserController::class, 'access'])
            ->middleware(['pit.auth:web', 'pit.access', 'pit.permission.middleware:users.view', 'pit.permission.middleware:users.manage'])
            ->name('admin.users.access');

        Route::patch('/admin/users/{user}/status', [\App\Http\Controllers\Pit\Admin\UserController::class, 'updateStatus'])
            ->middleware(['pit.auth:web', 'pit.access', 'pit.permission.middleware:users.view', 'pit.permission.middleware:users.manage'])
            ->name('admin.users.status');

        Route::put('/admin/users/{user}/password', [\App\Http\Controllers\Pit\Admin\UserController::class, 'resetPassword'])
            ->middleware(['pit.auth:web', 'pit.access', 'pit.permission.middleware:users.view', 'pit.permission.middleware:users.manage'])
            ->name('admin.users.password');

        // Administrasi: manajemen satuan kerja
        Route::get('/admin/work-units', [\App\Http\Controllers\Pit\Admin\WorkUnitController::class, 'index'])
            ->middleware(['pit.auth:web', 'pit.access', 'pit.permission.middleware:work_units.view'])
            ->name('admin.work-units.index');

        Route::get('/admin/work-units/create', [\App\Http\Controllers\Pit\Admin\WorkUnitController::class, 'create'])
            ->middleware(['pit.auth:web', 'pit.access', 'pit.permission.middleware:work_units.view', 'pit.permission.middleware:work_units.manage'])
            ->name('admin.work-units.create');

        Route::post('/admin/work-units', [\App\Http\Controllers\Pit\Admin\WorkUnitController::class, 'store'])
            ->middleware(['pit.auth:web', 'pit.access', 'pit.permission.middleware:work_units.view', 'pit.permission.middleware:work_units.manage'])
            ->name('admin.work-units.store');

        Route::get('/admin/work-units/{workUnit}/edit', [\App\Http\Controllers\Pit\Admin\WorkUnitController::class, 'edit'])
            ->middleware(['pit.auth:web', 'pit.access', 'pit.permission.middleware:work_units.view', 'pit.permission.middleware:work_units.manage'])
            ->name('admin.work-units.edit');

        Route::put('/admin/work-units/{workUnit}', [\App\Http\Controllers\Pit\Admin\WorkUnitController::class, 'update'])
            ->middleware(['pit.auth:web', 'pit.access', 'pit.permission.middleware:work_units.view', 'pit.permission.middleware:work_units.manage'])
            ->name('admin.work-units.update');

        Route::patch('/admin/work-units/{workUnit}/status', [\App\Http\Controllers\Pit\Admin\WorkUnitController::class, 'updateStatus'])
            ->middleware(['pit.auth:web', 'pit.access', 'pit.permission.middleware:work_units.view', 'pit.permission.middleware:work_units.manage'])
            ->name('admin.work-units.status');

        Route::prefix('admin/roles')->name('admin.roles.')
            ->middleware(['pit.auth:web', 'pit.access', 'pit.permission.middleware:roles.view'])
            ->group(function () {
                Route::get('/', [RoleController::class, 'index'])->name('index');
                Route::get('/{role}/permissions', [RoleController::class, 'permissions'])->name('permissions');

                Route::middleware('pit.permission.middleware:roles.manage')->group(function () {
                    Route::get('/create', [RoleController::class, 'create'])->name('create');
                    Route::post('/', [RoleController::class, 'store'])->name('store');
                    Route::get('/{role}/edit', [RoleController::class, 'edit'])->name('edit');
                    Route::put('/{role}', [RoleController::class, 'update'])->name('update');
                    Route::put('/{role}/permissions', [RoleController::class, 'updatePermissions'])->name('permissions.update');
                    Route::patch('/{role}/status', [RoleController::class, 'updateStatus'])->name('status');
                });
            });
    });
});
