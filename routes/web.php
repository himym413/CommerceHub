<?php

use App\Http\Controllers\Admin\CategoryController as AdminCategoryController;
use App\Http\Controllers\Admin\DashboardController;
use App\Http\Controllers\Admin\ProductController as AdminProductController;
use App\Http\Controllers\Admin\RoleController;
use App\Http\Controllers\Admin\StaffController;
use App\Http\Controllers\Auth\AuthenticatedSessionController;
use App\Http\Controllers\Auth\RegisteredUserController;
use App\Http\Controllers\CartController;
use App\Http\Controllers\CheckoutController;
use App\Http\Controllers\Storefront\HomeController;
use App\Http\Controllers\Storefront\ProductController as StorefrontProductController;
use Illuminate\Support\Facades\Route;

Route::get('/', [HomeController::class, 'index'])
    ->name('home');

Route::get('/products/{product}', [StorefrontProductController::class, 'show'])
    ->name('products.show');

Route::post('/cart/resolve', [CartController::class, 'resolve'])
    ->name('cart.resolve');

Route::get('/checkout', [CheckoutController::class, 'create'])
    ->name('checkout.create');

Route::post('/checkout', [CheckoutController::class, 'store'])
    ->name('checkout.store');

Route::get('/checkout/success', [CheckoutController::class, 'success'])
    ->name('checkout.success');

Route::post('/checkout/new', [CheckoutController::class, 'startNew'])
    ->name('checkout.new');

Route::middleware('guest:staff,web')->group(function () {
    Route::inertia('/login', 'auth/login')
        ->name('login');

    Route::inertia('/register', 'auth/register')
        ->name('register');

    Route::post('/login', [AuthenticatedSessionController::class, 'store'])
        ->middleware('throttle:login')
        ->name('login.store');

    Route::post('/register', [RegisteredUserController::class, 'store'])
        ->middleware('throttle:register')
        ->name('register.store');
});

Route::post('/logout', [AuthenticatedSessionController::class, 'destroy'])
    ->middleware('auth:staff,web')
    ->name('logout');

Route::middleware(['auth:staff,web', 'can:access-admin'])->prefix('admin')->name('admin.')->group(function () {
    Route::get('/dashboard', [DashboardController::class, 'index'])
        ->name('dashboard');

    Route::get('/categories', [AdminCategoryController::class, 'index'])
        ->middleware('can:view-categories')
        ->name('categories');

    Route::middleware('can:manage-categories')->group(function () {
        Route::post('/categories', [AdminCategoryController::class, 'store'])
            ->name('categories.store');

        Route::patch('/categories/{category}', [AdminCategoryController::class, 'update'])
            ->name('categories.update');

        Route::delete('/categories/{category}', [AdminCategoryController::class, 'destroy'])
            ->name('categories.destroy');
    });

    Route::get('/products', [AdminProductController::class, 'index'])
        ->middleware('can:view-products')
        ->name('products');

    Route::middleware('can:manage-products')->group(function () {
        Route::get('/products/create', [AdminProductController::class, 'create'])
            ->name('products.create');

        Route::post('/products', [AdminProductController::class, 'store'])
            ->name('products.store');

        Route::get('/products/{product}/edit', [AdminProductController::class, 'edit'])
            ->name('products.edit');

        Route::patch('/products/{product}', [AdminProductController::class, 'update'])
            ->name('products.update');

        Route::delete('/products/{product}', [AdminProductController::class, 'destroy'])
            ->name('products.destroy');
    });

    Route::get('/roles', [RoleController::class, 'index'])
        ->middleware('can:view-roles')
        ->name('roles');

    Route::middleware('can:manage-roles')->group(function () {
        Route::patch('/roles/{role}', [RoleController::class, 'update'])
            ->name('roles.update');

        Route::get('/roles/create', [RoleController::class, 'create'])
            ->name('roles.create');

        Route::post('/roles', [RoleController::class, 'store'])
            ->name('roles.store');

        Route::delete('/roles/{role}', [RoleController::class, 'destroy'])
            ->name('roles.destroy');
    });

    Route::get('/staff', [StaffController::class, 'index'])
        ->middleware('can:view-staff')
        ->name('staff');

    Route::middleware('can:manage-staff')->group(function () {
        Route::patch('/staff/{staff}/status', [StaffController::class, 'updateStatus'])
            ->name('staff.status.update');

        Route::get('/staff/create', [StaffController::class, 'create'])
            ->name('staff.create');

        Route::post('/staff', [StaffController::class, 'store'])
            ->name('staff.store');

        Route::get('/staff/{staff}/edit', [StaffController::class, 'edit'])
            ->middleware('can:update-staff,staff')
            ->name('staff.edit');

        Route::patch('/staff/{staff}', [StaffController::class, 'update'])
            ->middleware('can:update-staff,staff')
            ->name('staff.update');
    });
});
