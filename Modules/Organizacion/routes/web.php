<?php

use App\Http\Responses\PanelPage;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use Modules\Organizacion\Http\Controllers\AreaController;
use Modules\Organizacion\Http\Controllers\AsignacionController;
use Modules\Organizacion\Http\Controllers\CargoController;
use Modules\Organizacion\Http\Controllers\DepartamentoController;
use Modules\Organizacion\Http\Controllers\EmpleadoAccesoController;
use Modules\Organizacion\Http\Controllers\EmpleadoController;
use Modules\Organizacion\Http\Controllers\EmpresaController;
use Modules\Organizacion\Http\Controllers\MarcaController;
use Modules\Organizacion\Http\Controllers\OrganigramaController;
use Modules\Organizacion\Http\Controllers\PuestoController;
use Modules\Organizacion\Http\Controllers\SedeConfiguracionController;
use Modules\Organizacion\Http\Controllers\SedeController;
use Modules\Organizacion\Models\Empleado;
use Modules\Organizacion\Models\Empresa;
use Modules\Organizacion\Models\Marca;
use Modules\Organizacion\Models\Sede;

Route::prefix('organizacion')->name('organizacion.')->middleware(['web', 'auth', 'verified', \App\Http\Middleware\AutorizarAccion::class])->group(function (): void {
    Route::get('/', function (Request $request) {
        return PanelPage::render($request, 'organizacion::index', 'organizacion::content', [
            'empleadosTotal' => Empleado::query()->count(),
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

    Route::get('sedes/{sede}/personal', [SedeController::class, 'personal'])->name('sedes.personal');
    Route::get('sedes/{sede}/configuracion', [SedeConfiguracionController::class, 'show'])->name('sedes.configuracion');
    Route::patch('sedes/{sede}/configuracion', [SedeConfiguracionController::class, 'update'])->name('sedes.configuracion.update');

    Route::get('sedes/{sede}/foto', [SedeController::class, 'foto'])
        ->name('sedes.foto');

    Route::resource('sedes', SedeController::class)
        ->parameters(['sedes' => 'sede'])
        ->only(['index', 'create', 'store', 'show', 'edit', 'update']);

    Route::resource('areas', AreaController::class)
        ->parameters(['areas' => 'area'])
        ->only(['index', 'create', 'store', 'edit', 'update']);

    Route::resource('areas.departamentos', DepartamentoController::class)
        ->parameters(['areas' => 'area', 'departamentos' => 'departamento'])
        ->scoped(['departamento' => 'id'])
        ->only(['create', 'store', 'edit', 'update']);

    Route::resource('cargos', CargoController::class)
        ->parameters(['cargos' => 'cargo'])
        ->only(['index', 'create', 'store', 'edit', 'update']);

    Route::get('empleados/{empleado}/foto', [EmpleadoController::class, 'foto'])->name('empleados.foto');

    Route::resource('empleados', EmpleadoController::class)
        ->parameters(['empleados' => 'empleado'])
        ->only(['index', 'create', 'store', 'edit', 'update']);

    Route::get('empleados/{empleado}', [AsignacionController::class, 'perfil'])->name('empleados.show');
    Route::prefix('empleados/{empleado}/acceso')->name('empleados.acceso.')->group(function (): void {
        Route::get('/', [EmpleadoAccesoController::class, 'show'])->name('show');
        Route::post('/', [EmpleadoAccesoController::class, 'store'])->name('store');
        Route::post('vincular', [EmpleadoAccesoController::class, 'link'])->name('link');
        Route::patch('reactivar', [EmpleadoAccesoController::class, 'reactivate'])->name('reactivate');
        Route::delete('/', [EmpleadoAccesoController::class, 'destroy'])->name('destroy');
    });
    Route::get('asignaciones', [AsignacionController::class, 'index'])->name('asignaciones.index');
    Route::get('organigrama', [OrganigramaController::class, 'index'])->name('organigrama.index');
    Route::post('puestos/vista-previa', [PuestoController::class, 'preview'])->name('puestos.preview');
    Route::get('puestos/{puesto}/asignar', [PuestoController::class, 'asignar'])->name('puestos.asignar');
    Route::resource('puestos', PuestoController::class)->parameters(['puestos' => 'puesto'])->except('destroy');
    Route::get('empleados/{empleado}/asignaciones', [AsignacionController::class, 'historial'])->name('empleados.asignaciones.index');

    Route::resource('empleados.asignaciones', AsignacionController::class)
        ->parameters(['empleados' => 'empleado', 'asignaciones' => 'asignacion'])
        ->scoped(['asignacion' => 'id'])
        ->only(['create', 'store', 'edit', 'update']);
});
