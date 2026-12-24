<?php

use App\Http\Controllers\Admin\AuditLogController;
use App\Http\Controllers\Admin\CategoryController;
use App\Http\Controllers\Admin\CustomerController;
use App\Http\Controllers\Admin\DashboardController;
use App\Http\Controllers\Admin\OrderController;
use App\Http\Controllers\Admin\ProductController;
use App\Http\Controllers\Admin\ProductImageController;
use App\Http\Controllers\Admin\ReportController;
use App\Http\Controllers\Admin\RoleController;
use App\Http\Controllers\Admin\UserController;
use Illuminate\Support\Facades\Route;

Route::get('dashboard', DashboardController::class)->middleware('permission:dashboard.view');

Route::get('categories', [CategoryController::class, 'index'])->middleware('permission:categories.view');
Route::post('categories', [CategoryController::class, 'store'])->middleware('permission:categories.create');
Route::patch('categories/{category}', [CategoryController::class, 'update'])->middleware('permission:categories.update');
Route::delete('categories/{category}', [CategoryController::class, 'destroy'])->middleware('permission:categories.delete');

Route::get('products', [ProductController::class, 'index'])->middleware('permission:products.view');
Route::get('products/{product}', [ProductController::class, 'show'])->middleware('permission:products.view');
Route::post('products', [ProductController::class, 'store']);
Route::patch('products/{product}', [ProductController::class, 'update']);
Route::delete('products/{product}', [ProductController::class, 'destroy'])->middleware('permission:products.delete');

Route::middleware('permission:product-images.manage')->group(function () {
    Route::post('products/{product}/images', [ProductImageController::class, 'store']);
    Route::delete('products/{product}/images/{image}', [ProductImageController::class, 'destroy'])->scopeBindings();
});

Route::get('customers', [CustomerController::class, 'index'])->middleware('permission:customers.view');
Route::get('customers/{user}', [CustomerController::class, 'show'])->middleware('permission:customers.view');
Route::patch('customers/{user}', [CustomerController::class, 'update'])->middleware('permission:customers.update');
Route::patch('customers/{user}/status', [CustomerController::class, 'status'])->middleware('permission:customers.deactivate');

Route::get('orders', [OrderController::class, 'index'])->middleware('permission:orders.view');
Route::get('orders/{order}', [OrderController::class, 'show'])->middleware('permission:orders.view');
Route::get('orders/{order}/invoice', [OrderController::class, 'invoice'])->middleware('permission:orders.view');
Route::patch('orders/{order}/status', [OrderController::class, 'status']);

Route::middleware('permission:roles.view')->group(function () {
    Route::get('permissions', [RoleController::class, 'permissions']);
    Route::get('roles', [RoleController::class, 'index']);
});
Route::middleware('permission:roles.manage')->group(function () {
    Route::post('roles', [RoleController::class, 'store']);
    Route::patch('roles/{role}', [RoleController::class, 'update']);
    Route::delete('roles/{role}', [RoleController::class, 'destroy']);
});

Route::middleware('permission:roles.assign')->group(function () {
    Route::get('users', [UserController::class, 'index']);
    Route::put('users/{user}/roles', [UserController::class, 'roles']);
});

Route::get('reports', [ReportController::class, 'index'])->middleware('permission:reports.view');
Route::post('reports', [ReportController::class, 'store'])->middleware(['permission:reports.generate', 'throttle:reports']);
Route::get('reports/{report}/download', [ReportController::class, 'download'])->middleware('permission:reports.download');

Route::get('audit-logs', AuditLogController::class)->middleware('permission:audit-logs.view');
