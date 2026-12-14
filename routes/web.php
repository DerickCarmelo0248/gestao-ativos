<?php

use App\Http\Controllers\Auth\LoginController;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\CategoryController;
use App\Http\Controllers\ItemController;
use App\Http\Controllers\AssetBatchController;
use App\Http\Controllers\AssetController;
use App\Http\Controllers\StockEntryController;
use App\Http\Controllers\StockBalanceController;
use App\Http\Controllers\StockExitController;
use App\Http\Controllers\StockReplacementController;
use App\Http\Controllers\AssetExitController;
use App\Http\Controllers\AssetReplacementController;
use App\Http\Controllers\AssetReturnController;
use App\Http\Controllers\DisposalContainerController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\UserController;
use App\Http\Controllers\AccountController;

Route::get('/', function () {
    return view('welcome');
});

Route::middleware('guest')->group(function () {
    Route::get('/login', [LoginController::class, 'create'])
        ->name('login');

    Route::post('/login', [LoginController::class, 'store'])
        ->middleware('throttle:10,1')
        ->name('login.store');
});

Route::middleware('auth')->group(function () {
    Route::get('/dashboard/stock-export', \App\Http\Controllers\LowStockExportController::class)->name('dashboard.stock-export');
    Route::put('/stock-balances/{stockBalance}/adjust', [StockBalanceController::class, 'adjust'])->whereNumber('stockBalance')->name('stock-balances.adjust');
    Route::get('/movements/exit-history/export', [\App\Http\Controllers\ExitHistoryController::class, 'export'])->name('movements.exit-history.export');
    Route::get('/movements/exit-history', [\App\Http\Controllers\ExitHistoryController::class, 'index'])->name('movements.exit-history');
    Route::controller(\App\Http\Controllers\ItemRequisitionController::class)->prefix('requisitions')->name('requisitions.')->group(function () {
        Route::get('/', 'index')->name('index');
        Route::get('/create', 'create')->name('create');
        Route::post('/', 'store')->name('store');
        Route::get('/{requisition}', 'show')->whereNumber('requisition')->name('show');
        Route::get('/{requisition}/edit', 'edit')->whereNumber('requisition')->name('edit');
        Route::put('/{requisition}', 'update')->whereNumber('requisition')->name('update');
        Route::post('/{requisition}/accept', 'accept')->whereNumber('requisition')->name('accept');
        Route::post('/{requisition}/reject', 'reject')->whereNumber('requisition')->name('reject');
    });
    Route::get('/maintenance', [\App\Http\Controllers\MaintenanceController::class, 'index'])->name('maintenance.index');
    Route::get('/maintenance/create', [\App\Http\Controllers\MaintenanceController::class, 'create'])->name('maintenance.create');
    Route::post('/maintenance', [\App\Http\Controllers\MaintenanceController::class, 'store'])->name('maintenance.store');
    Route::get('/maintenance/{maintenance}', [\App\Http\Controllers\MaintenanceController::class, 'show'])->whereNumber('maintenance')->name('maintenance.show');
    Route::post('/maintenance/{maintenance}/return', [\App\Http\Controllers\MaintenanceController::class, 'returnEquipment'])->whereNumber('maintenance')->name('maintenance.return');
    Route::get('/transfers', [\App\Http\Controllers\InventoryTransferController::class, 'index'])->name('transfers.index');
    Route::post('/transfers', [\App\Http\Controllers\InventoryTransferController::class, 'store'])->name('transfers.store');
    Route::get('/movements/entry', [\App\Http\Controllers\MovementController::class, 'entry'])->name('movements.entry');
    Route::get('/movements/exit', [\App\Http\Controllers\MovementController::class, 'exit'])->name('movements.exit');
    Route::get('/items', [ItemController::class, 'index'])->name('items.index');
    Route::get('/items/{item}/edit', [ItemController::class, 'edit'])->whereNumber('item')->name('items.edit');
    Route::put('/items/{item}', [ItemController::class, 'update'])->whereNumber('item')->name('items.update');
    Route::delete('/items/{item}', [ItemController::class, 'destroy'])->whereNumber('item')->name('items.destroy');
    Route::get('/assets/{asset}/edit', [AssetController::class, 'edit'])
        ->whereNumber('asset')->name('assets.edit');
    Route::delete('/assets/{asset}', [AssetController::class, 'destroy'])
        ->whereNumber('asset')->name('assets.destroy');
    Route::put('/assets/{asset}', [AssetController::class, 'update'])
        ->whereNumber('asset')->name('assets.update');
    Route::get('/categories/{category}/edit', [CategoryController::class, 'edit'])
        ->whereNumber('category')->name('categories.edit');
    Route::put('/categories/{category}', [CategoryController::class, 'update'])
        ->whereNumber('category')->name('categories.update');
    Route::delete('/categories/{category}', [CategoryController::class, 'destroy'])
        ->whereNumber('category')->name('categories.destroy');
    Route::get('/dashboard', [DashboardController::class, 'index'])
    ->name('dashboard');
        Route::get('/categories/create', [CategoryController::class, 'create'])
    ->name('categories.create');

Route::post('/categories', [CategoryController::class, 'store'])
    ->name('categories.store');

    Route::post('/logout', [LoginController::class, 'destroy'])
        ->name('logout');

        Route::get('/categories', [CategoryController::class, 'index'])
    ->name('categories.index');

    Route::get('/items/create', [ItemController::class, 'create'])
    ->name('items.create');

Route::post('/items', [ItemController::class, 'store'])
    ->name('items.store');

    Route::get('/assets/batch/create', [AssetBatchController::class, 'create'])
    ->name('assets.batch.create');

Route::post('/assets/batch', [AssetBatchController::class, 'store'])
    ->name('assets.batch.store');

    Route::get('/disposal-containers/{container}/export', \App\Http\Controllers\DisposalContainerExportController::class)->whereNumber('container')->name('disposal-containers.export');
    Route::get('/assets/export', \App\Http\Controllers\AssetExportController::class)->name('assets.export');
    Route::get('/assets', [AssetController::class, 'index'])
    ->name('assets.index');

    Route::get('/assets/{asset}', [AssetController::class, 'show'])
    ->whereNumber('asset')
    ->name('assets.show');

    Route::get('/stock-entries/create', [StockEntryController::class, 'create'])
    ->name('stock-entries.create');

Route::post('/stock-entries', [StockEntryController::class, 'store'])
    ->name('stock-entries.store');

    Route::get('/stock-balances', [StockBalanceController::class, 'index'])
    ->name('stock-balances.index');

    Route::get(
    '/stock-balances/{stockBalance}',
    [StockBalanceController::class, 'show']
)
    ->whereNumber('stockBalance')
    ->name('stock-balances.show');

    Route::get('/stock-exits/create', [StockExitController::class, 'create'])
    ->name('stock-exits.create');

Route::post('/stock-exits', [StockExitController::class, 'store'])
    ->name('stock-exits.store');

    Route::get(
    '/stock-replacements',
    [StockReplacementController::class, 'index']
)->name('stock-replacements.index');

Route::post(
    '/stock-replacements/{replacement}/complete',
    [StockReplacementController::class, 'complete']
)
    ->whereNumber('replacement')
    ->name('stock-replacements.complete');

    Route::get('/asset-exits/create', [AssetExitController::class, 'create'])
    ->name('asset-exits.create');

Route::post('/asset-exits', [AssetExitController::class, 'store'])
    ->name('asset-exits.store');

    Route::get(
    '/asset-replacements',
    [AssetReplacementController::class, 'index']
)->name('asset-replacements.index');

Route::get(
    '/asset-replacements/{replacement}/receive',
    [AssetReplacementController::class, 'edit']
)
    ->whereNumber('replacement')
    ->name('asset-replacements.edit');

Route::post(
    '/asset-replacements/{replacement}/complete',
    [AssetReplacementController::class, 'complete']
)
    ->whereNumber('replacement')
    ->name('asset-replacements.complete');

    Route::get('/asset-returns/create', [AssetReturnController::class, 'create'])
    ->name('asset-returns.create');

Route::post('/asset-returns', [AssetReturnController::class, 'store'])
    ->name('asset-returns.store');

    Route::get(
    '/disposal-containers',
    [DisposalContainerController::class, 'index']
)->name('disposal-containers.index');

Route::post(
    '/disposal-containers',
    [DisposalContainerController::class, 'store']
)->name('disposal-containers.store');

Route::get(
    '/disposal-containers/{container}',
    [DisposalContainerController::class, 'show']
)
    ->whereNumber('container')
    ->name('disposal-containers.show');

Route::post(
    '/disposal-containers/{container}/assets',
    [DisposalContainerController::class, 'addAsset']
)
    ->whereNumber('container')
    ->name('disposal-containers.assets.store');

    Route::post(
    '/disposal-containers/{container}/external-materials',
    [DisposalContainerController::class, 'addExternal']
)
    ->whereNumber('container')
    ->name('disposal-containers.external.store');

    Route::post(
    '/disposal-containers/{container}/close',
    [DisposalContainerController::class, 'close']
)
    ->whereNumber('container')
    ->name('disposal-containers.close');

    Route::get('/users/{user}/role', [UserController::class, 'editRole'])->whereNumber('user')->name('users.role.edit');
    Route::put('/users/{user}/role', [UserController::class, 'updateRole'])->whereNumber('user')->middleware('throttle:10,1')->name('users.role.update');
    Route::get('/users/{user}/name', [UserController::class, 'editName'])->whereNumber('user')->name('users.name.edit');
    Route::put('/users/{user}/name', [UserController::class, 'updateName'])->whereNumber('user')->name('users.name.update');
    Route::get('/users/{user}/reset-password', [UserController::class, 'resetPasswordForm'])->whereNumber('user')->name('users.password.edit');
    Route::put('/users/{user}/reset-password', [UserController::class, 'resetPassword'])->whereNumber('user')->middleware('throttle:10,1')->name('users.password.reset');
    Route::get('/users', [UserController::class, 'index'])
    ->name('users.index');

Route::post('/users', [UserController::class, 'store'])
    ->name('users.store');

    Route::get('/my-account', [AccountController::class, 'edit'])
    ->name('account.edit');

Route::put(
    '/my-account/password',
    [AccountController::class, 'updatePassword']
)
    ->middleware('throttle:6,1')
    ->name('account.password.update');
});
