<?php

use App\Livewire\Dashboard\Dashboard;
use Illuminate\Support\Facades\Route;

// No public pages: the root URL sends guests to login and users to the dashboard.
Route::redirect('/', '/dashboard')->name('home');

Route::middleware(['auth', 'verified'])->group(function () {
    Route::livewire('dashboard', Dashboard::class)->name('dashboard');
});

require __DIR__.'/settings.php';
