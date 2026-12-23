<?php

use App\Http\Controllers\AccountController;
use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\EmployeeController;
use App\Http\Controllers\ItemController;
use App\Http\Controllers\ItemGroupController;
use App\Http\Controllers\ItemQrController;
use App\Http\Controllers\MaintenanceListController;
use App\Http\Controllers\MaintenanceRealizationController;
use App\Http\Controllers\MaintenanceRecordController;
use App\Http\Controllers\MaintenanceScheduleController;
use App\Http\Controllers\MasterController;
use App\Http\Controllers\MutationController;
use App\Http\Controllers\ReportController;
use App\Http\Controllers\ScanController;
use Illuminate\Support\Facades\Route;

Route::get('/', fn () => auth()->check() ? redirect()->route('dashboard') : redirect()->route('login'))->name('home');

Route::get('/login', [LoginController::class, 'show'])->name('login');
Route::post('/login', [LoginController::class, 'store'])->middleware('throttle:20,1')->name('login.store');
Route::get('/scan/{code}', [ScanController::class, 'show'])->name('scan');

Route::middleware('auth')->group(function (): void {
    Route::post('/logout', [LoginController::class, 'destroy'])->name('logout');
    Route::post('/account/password', [LoginController::class, 'changePassword'])->name('account.password');
    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');
    Route::get('/dashboard/export', [DashboardController::class, 'export'])->name('dashboard.export');

    Route::get('/item-groups', [ItemGroupController::class, 'index'])->name('item-groups.index');
    Route::get('/item-groups/{itemGroup}', [ItemGroupController::class, 'show'])->name('item-groups.show');

    Route::get('/items', [ItemController::class, 'index'])->name('items.index');
    Route::get('/items/export', [ItemController::class, 'export'])->name('items.export');
    Route::get('/items/{item}', [ItemController::class, 'show'])->whereNumber('item')->name('items.show');

    Route::get('/mutations', [MutationController::class, 'index'])->name('mutations.index');
    Route::get('/mutations/export', [MutationController::class, 'export'])->name('mutations.export');
    Route::get('/mutations/options', [MutationController::class, 'options'])
        ->middleware('role:admin,technician')
        ->name('mutations.options');
    Route::post('/mutations', [MutationController::class, 'store'])
        ->middleware('role:admin,technician')
        ->name('mutations.store');

    Route::get('/master/employees', [EmployeeController::class, 'index'])
        ->middleware('role:admin,technician')
        ->name('employees.index');
    Route::get('/master/{type}', [MasterController::class, 'index'])
        ->middleware('role:admin,technician')
        ->name('master.index');

    Route::middleware('role:admin,technician')->group(function (): void {
        Route::get('/maintenance/schedules', [MaintenanceScheduleController::class, 'index'])->name('maintenance.schedules.index');
        Route::get('/maintenance/list', [MaintenanceListController::class, 'index'])->name('maintenance.list');
        Route::get('/maintenance/form/{schedule?}', [MaintenanceRecordController::class, 'edit'])->name('maintenance.form');
        Route::post('/maintenance/records', [MaintenanceRecordController::class, 'saveDraft'])->name('maintenance.records.save');
        Route::post('/maintenance/records/{schedule}/submit', [MaintenanceRecordController::class, 'submit'])->name('maintenance.records.submit');
    });

    Route::get('/maintenance/realization', [MaintenanceRealizationController::class, 'index'])->name('maintenance.realization.index');
    Route::get('/maintenance/realization/export', [MaintenanceRealizationController::class, 'export'])->name('maintenance.realization.export');
    Route::get('/maintenance/realization/{schedule}', [MaintenanceRealizationController::class, 'show'])->name('maintenance.realization.show');

    Route::get('/reports/{type}', [ReportController::class, 'index'])->name('reports.index');
    Route::get('/reports/{type}/export', [ReportController::class, 'export'])->name('reports.export');

    Route::middleware('role:admin')->group(function (): void {
        Route::post('/item-groups', [ItemGroupController::class, 'store'])->name('item-groups.store');
        Route::put('/item-groups/{itemGroup}', [ItemGroupController::class, 'update'])->name('item-groups.update');
        Route::delete('/item-groups/{itemGroup}', [ItemGroupController::class, 'destroy'])->name('item-groups.destroy');

        Route::post('/items', [ItemController::class, 'store'])->name('items.store');
        Route::post('/items/qr', [ItemQrController::class, 'create'])->name('items.qr.create');
        Route::put('/items/{item}', [ItemController::class, 'update'])->name('items.update');
        Route::delete('/items/{item}', [ItemController::class, 'destroy'])->name('items.destroy');

        Route::put('/mutations/transaction/{transactionNo}', [MutationController::class, 'updateGroup'])->name('mutations.update-group');
        Route::post('/mutations/transaction/{transactionNo}/cancel', [MutationController::class, 'cancelGroup'])->name('mutations.transaction.cancel');
        Route::put('/mutations/{mutation}', [MutationController::class, 'update'])->name('mutations.update');
        Route::post('/mutations/{mutation}/cancel', [MutationController::class, 'cancel'])->name('mutations.cancel');
        Route::post('/mutations/{mutation}/return', [MutationController::class, 'returnItems'])->name('mutations.return');

        Route::post('/master/employees', [EmployeeController::class, 'store'])->name('employees.store');
        Route::put('/master/employees/{employee}', [EmployeeController::class, 'update'])->name('employees.update');
        Route::post('/master/employees/{employee}/toggle', [EmployeeController::class, 'toggle'])->name('employees.toggle');
        Route::delete('/master/employees/{employee}', [EmployeeController::class, 'destroy'])->name('employees.destroy');

        Route::post('/master/{type}', [MasterController::class, 'store'])->name('master.store');
        Route::put('/master/{type}/{id}', [MasterController::class, 'update'])->name('master.update');
        Route::delete('/master/{type}/{id}', [MasterController::class, 'destroy'])->name('master.destroy');
        Route::post('/master/{type}/{id}/toggle', [MasterController::class, 'toggle'])->name('master.toggle');

        Route::get('/accounts', [AccountController::class, 'index'])->name('accounts.index');
        Route::post('/accounts', [AccountController::class, 'store'])->name('accounts.store');
        Route::put('/accounts/{account}', [AccountController::class, 'update'])->name('accounts.update');
        Route::post('/accounts/{account}/toggle', [AccountController::class, 'toggle'])->name('accounts.toggle');
        Route::delete('/accounts/{account}', [AccountController::class, 'destroy'])->name('accounts.destroy');

        Route::post('/maintenance/schedules', [MaintenanceScheduleController::class, 'store'])->name('maintenance.schedules.store');
        Route::put('/maintenance/schedules/{schedule}', [MaintenanceScheduleController::class, 'update'])->name('maintenance.schedules.update');
        Route::post('/maintenance/records/{schedule}/reopen', [MaintenanceRecordController::class, 'reopen'])->name('maintenance.records.reopen');
    });
});
