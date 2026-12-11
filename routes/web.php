<?php

use App\Http\Controllers\ControlAccesoController;
use App\Http\Controllers\ProfileController;
use App\Http\Responses\PanelPage;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return view('welcome');
});

Route::get('/dashboard', function (Request $request) {
    return PanelPage::render($request, 'dashboard', 'dashboard-content');
})->middleware(['auth', 'verified'])->name('dashboard');

Route::get('/control-acceso', ControlAccesoController::class)
    ->middleware(['auth', 'verified', 'can:administrar-control-acceso'])
    ->name('control-acceso.index');

Route::middleware('auth')->group(function () {
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');
});

require __DIR__.'/auth.php';
