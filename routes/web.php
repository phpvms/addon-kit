<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Route;
use Modules\AddonKit\Http\Controllers\ExampleRecordController;

Route::middleware(['web', 'auth'])
    ->prefix((string) config('addon-kit.route_prefix', 'addon-kit'))
    ->name('addon-kit.examples.')
    ->group(function (): void {
        Route::get('/', [ExampleRecordController::class, 'index'])->name('index');
        Route::post('/', [ExampleRecordController::class, 'store'])->name('store');
        Route::delete('/{record}', [ExampleRecordController::class, 'destroy'])->name('destroy');
    });
