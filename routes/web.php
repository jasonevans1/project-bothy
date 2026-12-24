<?php

use App\Http\Controllers\HomeController;
use App\Http\Controllers\InviteController;
use App\Http\Controllers\LoginLinkController;
use App\Http\Controllers\LogoutController;
use App\Livewire\EditProfile;
use App\Livewire\IdeaDetail;
use App\Livewire\IdeaForm;
use App\Livewire\IdeasBoard;
use App\Livewire\InterestMatrix;
use App\Livewire\ManageMembers;
use App\Livewire\RequestLoginLink;
use App\Livewire\TripHome;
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
    Route::get('/ideas', IdeasBoard::class)->middleware('can:view,trip')->name('trips.ideas');
    Route::get('/ideas/new', IdeaForm::class)->middleware('can:create,App\Models\Idea,trip')->name('trips.ideas.create');
    Route::get('/ideas/{idea}', IdeaDetail::class)->middleware('can:view,idea')->scopeBindings()->name('trips.ideas.show');
    Route::get('/ideas/{idea}/edit', IdeaForm::class)->middleware('can:update,idea')->scopeBindings()->name('trips.ideas.edit');
    Route::get('/matrix', InterestMatrix::class)->middleware('can:view,trip')->name('trips.matrix');
    Route::get('/members', ManageMembers::class)->middleware('can:update,trip')->name('trips.members');
    Route::get('/profile', EditProfile::class)->middleware('can:view,trip')->name('trips.profile');
});
