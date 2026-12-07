<?php

use App\Http\Controllers\Auth\LogoutController;
use App\Livewire\Auth\ForgotPassword;
use App\Livewire\Auth\Login;
use App\Livewire\Auth\Register;
use App\Livewire\Auth\ResetPassword;
use Illuminate\Routing\RedirectController;
use Illuminate\Support\Facades\Route;

// Gerbang Autentikasi Tamu (Guest Only)
Route::middleware('guest')->group(function () {
    Route::get('/masuk', Login::class)->name('login');
    Route::get('/login', RedirectController::class)
        ->defaults('destination', '/masuk')
        ->defaults('status', 301);
    Route::get('/daftar', Register::class)->name('register');
    Route::get('/register', RedirectController::class)
        ->defaults('destination', '/daftar')
        ->defaults('status', 301);
    Route::get('/lupa-kata-sandi', ForgotPassword::class)->name('password.request');
    Route::get('/reset-kata-sandi/{token}', ResetPassword::class)->name('password.reset');
});

// Logout Global (Auth Only)
Route::middleware('auth')->group(function () {
    Route::post('/keluar', LogoutController::class)->name('logout');
});
