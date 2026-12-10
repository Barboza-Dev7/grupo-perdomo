<?php

use App\Http\Responses\PanelPage;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use Modules\Organizacion\Http\Controllers\EmpresaController;
use Modules\Organizacion\Http\Controllers\MarcaController;
use Modules\Organizacion\Http\Controllers\SedeController;
use Modules\Organizacion\Models\Empresa;
use Modules\Organizacion\Models\Marca;
use Modules\Organizacion\Models\Sede;

Route::prefix('organizacion')->name('organizacion.')->middleware(['web', 'auth', 'verified'])->group(function (): void {
    Route::get('/', function (Request $request) {
        return PanelPage::render($request, 'organizacion::index', 'organizacion::content', [
            'empresasTotal' => Empresa::query()->count(),
            'marcasTotal' => Marca::query()->count(),
            'sedesTotal' => Sede::query()->count(),
        ]);
    })->name('index');

    Route::resource('empresas', EmpresaController::class)
        ->parameters(['empresas' => 'empresa'])
        ->only(['index', 'create', 'store', 'edit', 'update']);

    Route::get('empresas/{empresa}/logo', [EmpresaController::class, 'logo'])->name('empresas.logo');
    Route::get('marcas/{marca}/logo', [MarcaController::class, 'logo'])->name('marcas.logo');

    Route::resource('marcas', MarcaController::class)
        ->parameters(['marcas' => 'marca'])
        ->only(['index', 'create', 'store', 'edit', 'update']);

    Route::resource('sedes', SedeController::class)
        ->parameters(['sedes' => 'sede'])
        ->only(['index', 'create', 'store', 'edit', 'update']);
});
