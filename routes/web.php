<?php

use App\Enums\Ability;
use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\CategoryController;
use App\Http\Controllers\EquipmentController;
use App\Http\Controllers\EquipmentPageController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\RoleController;
use App\Http\Controllers\UserController;
use App\Models\Equipment;
use Illuminate\Support\Facades\Route;

// Guests are sent to /login by the auth middleware on /equipment.
Route::get('/', function () {
    return redirect('/equipment');
});

Route::middleware('guest')->group(function () {
    Route::get('/login', [LoginController::class, 'create'])->name('login');
    // Rate limit against password guessing.
    Route::post('/login', [LoginController::class, 'store'])->middleware('throttle:5,1');
});

Route::post('/logout', [LoginController::class, 'destroy'])
    ->middleware('auth')
    ->name('logout');

// Equipment pages. The list fetches its data from the JSON API below.
// Reading needs `equipment.view`; writes are checked per action (see EquipmentPolicy).
Route::prefix('equipment')->middleware(['auth', 'can:'.Ability::ViewEquipment->value])->group(function () {
    Route::get('/', [EquipmentPageController::class, 'index'])->name('equipment.index');

    Route::get('create', [EquipmentPageController::class, 'create'])
        ->middleware('can:create,'.Equipment::class)
        ->name('equipment.create');

    // Not guarded by `can:update`: viewers get the form in read-only mode (see controller).
    Route::get('{equipment}/edit', [EquipmentPageController::class, 'edit'])
        ->name('equipment.edit');
});

// Categories. Reading needs `category.view`; writing needs `category.manage`.
Route::prefix('categories')->middleware('auth')->name('categories.')->group(function () {
    Route::get('/', [CategoryController::class, 'index'])
        ->middleware('can:'.Ability::ViewCategories->value)
        ->name('index');

    Route::middleware('can:'.Ability::ManageCategories->value)->group(function () {
        Route::get('create', [CategoryController::class, 'create'])->name('create');
        Route::post('/', [CategoryController::class, 'store'])->name('store');
        Route::get('{category}/edit', [CategoryController::class, 'edit'])->name('edit');
        Route::put('{category}', [CategoryController::class, 'update'])->name('update');
        Route::delete('{category}', [CategoryController::class, 'destroy'])->name('destroy');
    });
});

// User management: `user.manage` only. Every action is refused with 403 for other roles.
Route::prefix('users')->middleware(['auth', 'can:'.Ability::ManageUsers->value])->name('users.')->group(function () {
    Route::get('/', [UserController::class, 'index'])->name('index');
    Route::get('create', [UserController::class, 'create'])->name('create');
    Route::post('/', [UserController::class, 'store'])->name('store');
    Route::get('{user}/edit', [UserController::class, 'edit'])->name('edit');
    Route::put('{user}', [UserController::class, 'update'])->name('update');
    Route::delete('{user}', [UserController::class, 'destroy'])->name('destroy');
});

// Roles and their permissions: `role.manage` only. Every action is refused with 403 for other roles.
Route::prefix('roles')->middleware(['auth', 'can:'.Ability::ManageRoles->value])->name('roles.')->group(function () {
    Route::get('/', [RoleController::class, 'index'])->name('index');
    Route::get('create', [RoleController::class, 'create'])->name('create');
    Route::post('/', [RoleController::class, 'store'])->name('store');
    Route::get('{role}/edit', [RoleController::class, 'edit'])->name('edit');
    Route::put('{role}', [RoleController::class, 'update'])->name('update');
    Route::delete('{role}', [RoleController::class, 'destroy'])->name('destroy');
});

// Profile of the signed-in user. Every role may use it; it only ever acts on the current user.
Route::prefix('profile')->middleware('auth')->name('profile.')->group(function () {
    Route::get('/', [ProfileController::class, 'edit'])->name('edit');
    Route::put('/', [ProfileController::class, 'update'])->name('update');
    Route::put('password', [ProfileController::class, 'updatePassword'])->name('password');
});

// JSON API lives on the web stack so it uses the session cookie and CSRF protection.
// Guests get a 401 JSON envelope (see bootstrap/app.php).
Route::prefix('api')->middleware('auth')->group(function () {
    Route::get('equipment', [EquipmentController::class, 'index'])
        ->middleware('can:'.Ability::ViewEquipment->value)
        ->name('api.equipment.index');

    Route::post('equipment', [EquipmentController::class, 'store'])
        ->middleware('can:create,'.Equipment::class)
        ->name('api.equipment.store');

    Route::put('equipment/{equipment}', [EquipmentController::class, 'update'])
        ->middleware('can:update,equipment')
        ->name('api.equipment.update');

    Route::delete('equipment/{equipment}', [EquipmentController::class, 'destroy'])
        ->middleware('can:delete,equipment')
        ->name('api.equipment.destroy');
});
