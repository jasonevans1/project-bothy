<?php

use App\Http\Controllers\HomeController;
use App\Http\Controllers\InviteController;
use App\Http\Controllers\LoginLinkController;
use App\Http\Controllers\LogoutController;
use App\Livewire\EditProfile;
use App\Livewire\ManageMembers;
use App\Livewire\RequestLoginLink;
use App\Livewire\TripHome;
use App\Models\Trip;
use Illuminate\Support\Facades\Route;

Route::get('/', HomeController::class)->middleware('auth')->name('home');

Route::get('/login', RequestLoginLink::class)->middleware('guest')->name('login');
Route::get('/login/{token}', [LoginLinkController::class, 'show'])->name('login.link');
Route::post('/login/{token}', [LoginLinkController::class, 'store'])->name('login.link.use');
Route::post('/logout', LogoutController::class)->middleware('auth')->name('logout');

Route::get('/invites/{token}', [InviteController::class, 'show'])->name('invites.show');
Route::post('/invites/{token}', [InviteController::class, 'store'])->name('invites.accept');

Route::middleware('auth')->prefix('trips/{trip}')->group(function () {
    Route::get('/', TripHome::class)->middleware('can:view,trip')->name('trips.show');
    // ponytail: placeholder, spec 03 replaces it with the ideas board
    Route::get('/ideas', fn (Trip $trip) => view('trips.ideas', ['trip' => $trip]))
        ->middleware('can:view,trip')->name('trips.ideas');
    Route::get('/members', ManageMembers::class)->middleware('can:update,trip')->name('trips.members');
    Route::get('/profile', EditProfile::class)->middleware('can:view,trip')->name('trips.profile');
});
