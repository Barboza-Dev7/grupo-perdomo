<?php

use App\Http\Controllers\ActividadController;
use App\Http\Controllers\AutorizacionController;
use App\Http\Controllers\ControlAccesoController;
use App\Http\Controllers\PermisoController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\RolController;
use App\Http\Controllers\SesionController;
use App\Http\Controllers\UsuarioController;
use App\Http\Middleware\AutorizarAccion;
use App\Http\Responses\PanelPage;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return view('welcome');
});

Route::get('/dashboard', function (Request $request) {
    return PanelPage::render($request, 'dashboard', 'dashboard-content');
})->middleware(['auth', 'verified'])->name('dashboard');

Route::prefix('control-acceso')->name('control-acceso.')
    ->middleware(['auth', 'verified', AutorizarAccion::class])
    ->group(function (): void {
        Route::get('sesiones', [SesionController::class, 'index'])->name('sesiones.index');
        Route::delete('sesiones/{usuario}/individual', [SesionController::class, 'revoke'])->name('sesiones.revoke');
        Route::delete('sesiones/{usuario}/todas', [SesionController::class, 'revokeAll'])->name('sesiones.revoke-all');
        Route::get('actividad', [ActividadController::class, 'index'])->name('actividad.index');
        Route::get('roles', [RolController::class, 'index'])->name('roles.index');
        Route::get('roles/nuevo', [RolController::class, 'form'])->name('roles.create');
        Route::post('roles', [RolController::class, 'save'])->name('roles.store');
        Route::get('roles/{rol}', [RolController::class, 'form'])->name('roles.edit');
        Route::patch('roles/{rol}', [RolController::class, 'save'])->name('roles.update');
        Route::get('autorizaciones', [AutorizacionController::class, 'index'])->name('autorizaciones.index');
        Route::post('autorizaciones', [AutorizacionController::class, 'store'])->name('autorizaciones.store');
        Route::patch('autorizaciones/{autorizacion}/revocar', [AutorizacionController::class, 'revoke'])->name('autorizaciones.revoke');
        Route::get('/', ControlAccesoController::class)->name('index');
        Route::get('permisos', PermisoController::class)->name('permisos.index');
        Route::resource('usuarios', UsuarioController::class)
            ->parameters(['usuarios' => 'usuario'])->only(['index', 'create', 'store', 'show', 'update']);
        Route::patch('usuarios/{usuario}/vincular', [UsuarioController::class, 'link'])->name('usuarios.link');
        Route::patch('usuarios/{usuario}/bloquear', [UsuarioController::class, 'block'])->name('usuarios.block');
        Route::patch('usuarios/{usuario}/habilitar', [UsuarioController::class, 'enable'])->name('usuarios.enable');
        Route::post('usuarios/{usuario}/recuperar-clave', [UsuarioController::class, 'resetPassword'])->name('usuarios.reset');
    });

Route::middleware('auth')->group(function () {
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
});

require __DIR__.'/auth.php';
