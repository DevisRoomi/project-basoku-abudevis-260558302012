<?php

use App\Livewire\Account\ManageAccount;
use App\Livewire\Customer\MyOrders;
use App\Livewire\Customer\MyRecipeLab;
use Illuminate\Routing\RedirectController;
use Illuminate\Support\Facades\Route;

// Area Pelanggan & Pengaturan Akun Terproteksi
Route::middleware(['auth'])->group(function () {
    Route::get('/racikan-saya', MyRecipeLab::class)->name('customer.recipes');
    Route::get('/resep-saya', RedirectController::class)
        ->defaults('destination', '/racikan-saya')
        ->defaults('status', 301);
    Route::get('/pesanan-saya', MyOrders::class)->name('customer.orders');
    Route::get('/order-saya', RedirectController::class)
        ->defaults('destination', '/pesanan-saya')
        ->defaults('status', 301);
    Route::get('/pengaturan-akun', ManageAccount::class)->name('account.settings');
});
