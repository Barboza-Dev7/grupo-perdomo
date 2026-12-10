<?php

namespace Modules\Organizacion\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['empresa_id', 'sede_id', 'cargo_id', 'supervisor_asignacion_id', 'fecha_inicio', 'fecha_fin', 'activo'])]
class Asignacion extends Model
{
    protected $table = 'asignaciones';

    protected function casts(): array
    {
        return ['activo' => 'boolean', 'fecha_inicio' => 'date', 'fecha_fin' => 'date'];
    }

    public function scopeVigentes(Builder $query, string $fecha): Builder
    {
        return $query->coincidenPeriodo($fecha, $fecha)
            ->whereHas('empleado', fn (Builder $empleado) => $empleado->where('activo', true));
    }

    public function scopeCoincidenPeriodo(Builder $query, string $inicio, ?string $fin = null): Builder
    {
        return $query->where('activo', true)
            ->where(fn (Builder $query) => $query->whereNull('fecha_fin')->orWhereDate('fecha_fin', '>=', $inicio))
            ->when($fin !== null, fn (Builder $query) => $query->whereDate('fecha_inicio', '<=', $fin));
    }

    public function vigenteEn(string $fecha): bool
    {
        return $this->activo && $this->fecha_inicio->toDateString() <= $fecha
            && ($this->fecha_fin === null || $this->fecha_fin->toDateString() >= $fecha);
    }

    public function empleado(): BelongsTo
    {
        return $this->belongsTo(Empleado::class);
    }

    public function empresa(): BelongsTo
    {
        return $this->belongsTo(Empresa::class);
    }

    public function sede(): BelongsTo
    {
        return $this->belongsTo(Sede::class);
    }

    public function cargo(): BelongsTo
    {
        return $this->belongsTo(Cargo::class);
    }

    public function supervisor(): BelongsTo
    {
        return $this->belongsTo(self::class, 'supervisor_asignacion_id');
    }
}
