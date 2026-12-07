<?php

namespace App\Livewire\Concerns;

use Illuminate\Support\Facades\Auth;

trait AuthorizesAdmin
{
    /**
     * Pastikan pengguna memiliki peran admin pada setiap siklus hidup request Livewire.
     */
    public function bootAuthorizesAdmin(): void
    {
        if (! Auth::check() || Auth::user()->role !== 'admin') {
            abort(403, 'Akses khusus administrator BASOKU.');
        }
    }

    /**
     * Logout sesi admin secara aman dan arahkan kembali ke gerbang masuk.
     */
    public function logout(): mixed
    {
        Auth::logout();

        session()->invalidate();
        session()->regenerateToken();

        return $this->redirect('/masuk', navigate: true);
    }
}
