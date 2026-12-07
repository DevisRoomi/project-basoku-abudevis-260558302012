<?php

use App\Livewire\Admin\Dashboard;
use App\Livewire\Admin\ManageKioskSettings;
use App\Livewire\Admin\ManageMaterials;
use App\Livewire\Admin\ManageOrders;
use App\Livewire\Admin\ManageRecipes;
use Illuminate\Routing\RedirectController;
use Illuminate\Support\Facades\Route;

// Panel Khusus Admin
Route::middleware(['auth', 'admin'])->prefix('admin')->name('admin.')->group(function () {
    Route::get('/dashboard', Dashboard::class)->name('dashboard');
    Route::get('/analytics', RedirectController::class)
        ->defaults('destination', '/admin/dashboard')
        ->defaults('status', 301)
        ->name('analytics');
    Route::get('/bahan', ManageMaterials::class)->name('materials');
    Route::get('/resep', ManageRecipes::class)->name('recipes');
    Route::get('/pesanan', ManageOrders::class)->name('orders');
    Route::get('/pengaturan-kios', ManageKioskSettings::class)->name('kiosk');
});

// Alias & Redirect Global Admin (GET-only 301 tanpa closure agar aman untuk route:cache)
Route::middleware(['auth', 'admin'])->group(function () {
    Route::get('/admin', RedirectController::class)
        ->defaults('destination', '/admin/dashboard')
        ->defaults('status', 301);
    Route::get('/dashboard', RedirectController::class)
        ->defaults('destination', '/admin/dashboard')
        ->defaults('status', 301);
    Route::get('/admin/materials', RedirectController::class)
        ->defaults('destination', '/admin/bahan')
        ->defaults('status', 301);
    Route::get('/admin/recipes', RedirectController::class)
        ->defaults('destination', '/admin/resep')
        ->defaults('status', 301);
    Route::get('/admin/orders', RedirectController::class)
        ->defaults('destination', '/admin/pesanan')
        ->defaults('status', 301);
});
