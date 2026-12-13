<?php

namespace Modules\Organizacion\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Modules\Organizacion\Support\FechaOperativa;

#[Fillable(['puesto_id', 'fecha_inicio', 'fecha_fin', 'activo', 'principal', 'temporal'])]
class Asignacion extends Model
{
    protected $table = 'asignaciones';

    protected $attributes = ['activo' => true, 'principal' => false, 'temporal' => false];

    protected function casts(): array
    {
        return ['activo' => 'boolean', 'principal' => 'boolean', 'temporal' => 'boolean', 'fecha_inicio' => 'date', 'fecha_fin' => 'date', 'estructura_cargo' => 'array'];
    }

    protected static function booted(): void
    {
        static::creating(function (Asignacion $asignacion): void {
            $puesto = $asignacion->puesto()->with('cargo.area', 'cargo.departamento')->first();
            if ($puesto !== null) {
                $asignacion->estructura_cargo = self::capturarCargo($puesto->cargo, 'al_asignar');
            }
        });
    }

    public function estructuraCargoHistorica(): array
    {
        return $this->estructura_cargo ?? self::capturarCargo($this->puesto->cargo, 'catalogo_actual');
    }

    private static function capturarCargo(Cargo $cargo, string $origen): array
    {
        return [
            'cargo' => $cargo->nombre,
            'area' => $cargo->area->nombre,
            'departamento' => $cargo->departamento?->nombre,
            'origen' => $origen,
        ];
    }

    public function scopeVigentes(Builder $query, string $fecha): Builder
    {
        return $query->coincidenPeriodo($fecha, $fecha);
    }

    public function scopeVigentesConEmpleadoActivo(Builder $query, string $fecha): Builder
    {
        return $query->vigentes($fecha)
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

    public function estadoEn(string $fecha): string
    {
        return match (true) {
            ! $this->activo => 'Anulada',
            $this->fecha_fin && $this->fecha_fin->toDateString() < $fecha => 'Finalizada',
            $this->fecha_inicio->toDateString() > $fecha => 'Programada',
            default => 'Vigente',
        };
    }

    public function editable(): bool
    {
        return $this->activo && ($this->fecha_fin === null || $this->fecha_fin->toDateString() >= FechaOperativa::hoy()->toDateString());
    }

    public function puesto(): BelongsTo
    {
        return $this->belongsTo(Puesto::class);
    }
}
