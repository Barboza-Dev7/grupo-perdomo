<?php

namespace App\Http\Controllers;

use App\Http\Responses\PanelPage;
use App\Support\ActividadAcceso;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

final class ActividadController
{
    public function index(Request $request)
    {
        $acciones = ActividadAcceso::ACCIONES;
        $filtros = $request->validate([
            'accion' => ['nullable', Rule::in(array_keys($acciones))],
            'actor' => ['nullable', 'string', 'max:100'],
            'desde' => ['nullable', 'date_format:Y-m-d'],
            'hasta' => ['nullable', 'date_format:Y-m-d'],
        ]);
        $eventos = DB::table('actividad_acceso as actividad')
            ->leftJoin('users', 'users.id', '=', 'actividad.actor_id')
            ->when($filtros['actor'] ?? null, fn ($q, $actor) => $q->whereLike('users.name', '%'.$actor.'%'))
            ->when($filtros['accion'] ?? null, fn ($q, $accion) => $q->where('actividad.accion', $accion))
            ->when($filtros['desde'] ?? null, fn ($q, $fecha) => $q->where('actividad.created_at', '>=',
                Carbon::parse($fecha, config('app.business_timezone'))->utc()))
            ->when($filtros['hasta'] ?? null, fn ($q, $fecha) => $q->where('actividad.created_at', '<',
                Carbon::parse($fecha, config('app.business_timezone'))->addDay()->utc()))
            ->orderByDesc('actividad.id')->paginate(25, ['actividad.id', 'actividad.accion', 'actividad.recurso',
                'actividad.recurso_id', 'actividad.detalle', 'actividad.created_at', 'users.name as actor'])->withQueryString();

        return PanelPage::render($request, 'control-acceso.actividad.index', 'control-acceso.actividad.content',
            compact('eventos', 'filtros', 'acciones'));
    }
}
