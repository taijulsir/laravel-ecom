<?php

use Illuminate\Support\Facades\Route;

Route::prefix('v1')->middleware('throttle:api')->group(function () {
    require __DIR__.'/api/shop.php';
    require __DIR__.'/api/catalog.php';

    Route::prefix('admin')
        ->middleware(['auth:sanctum', 'active', 'permission:admin.access'])
        ->group(__DIR__.'/api/admin.php');
});
