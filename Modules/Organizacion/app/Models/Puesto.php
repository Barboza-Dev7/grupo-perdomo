<?php

namespace Modules\Organizacion\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Query\Expression;

#[Fillable(['empresa_id', 'sede_id', 'cargo_id', 'puesto_superior_id', 'nombre', 'descripcion', 'activo', 'cobertura'])]
class Puesto extends Model
{
    protected $attributes = ['activo' => true, 'cobertura' => 'empresa'];

    protected function casts(): array
    {
        return ['activo' => 'boolean'];
    }

    public function empresa(): BelongsTo
    {
        return $this->belongsTo(Empresa::class);
    }

    public function sede(): BelongsTo
    {
        return $this->belongsTo(Sede::class);
    }

    public function empresasCobertura(): BelongsToMany
    {
        return $this->belongsToMany(Empresa::class, 'puesto_empresa');
    }

    public function sedesCobertura(): BelongsToMany
    {
        return $this->belongsToMany(Sede::class, 'puesto_sede')->withPivot('empresa_id');
    }

    public function etiquetaCobertura(): string
    {
        return match ($this->cobertura) {
            'grupo' => 'Todo el grupo',
            'empresas' => 'Varias empresas',
            default => $this->empresa?->razon_social ?? 'Sin empresa base',
        };
    }

    public function scopeCubreEmpresa(Builder $query, int|Expression $empresa): Builder
    {
        return $query->where(fn (Builder $q) => $q->where('cobertura', 'grupo')
            ->orWhereExists(fn ($cobertura) => $cobertura->selectRaw('1')->from('puesto_empresa')
                ->whereColumn('puesto_empresa.puesto_id', 'puestos.id')->where('puesto_empresa.empresa_id', $empresa))
            ->orWhere(fn (Builder $base) => $base->where('puestos.empresa_id', $empresa)->whereDoesntHave('empresasCobertura')));
    }

    public function scopeCubreSede(Builder $query, Sede $sede): Builder
    {
        return $query->cubreSedes($sede->empresa_id, [$sede->id]);
    }

    public function scopeCubreSedes(Builder $query, int $empresaId, array $sedes): Builder
    {
        return $query->where(fn (Builder $q) => $q->where('cobertura', 'grupo')
            ->orWhereHas('sedesCobertura', fn (Builder $catalogo) => $catalogo->whereKey($sedes))
            ->orWhere(fn (Builder $empresa) => $empresa
                ->whereHas('empresasCobertura', fn (Builder $catalogo) => $catalogo->whereKey($empresaId))
                ->whereDoesntHave('sedesCobertura', fn (Builder $catalogo) => $catalogo->where('puesto_sede.empresa_id', $empresaId)))
            ->orWhere(fn (Builder $base) => $base->where('empresa_id', $empresaId)->whereDoesntHave('empresasCobertura')
                ->where(fn (Builder $ubicacion) => $ubicacion->whereNull('sede_id')->orWhereIn('sede_id', $sedes))));
    }

    public function cargo(): BelongsTo
    {
        return $this->belongsTo(Cargo::class);
    }

    public function puestoSuperior(): BelongsTo
    {
        return $this->belongsTo(self::class, 'puesto_superior_id');
    }

    public function puestosSubordinados(): HasMany
    {
        return $this->hasMany(self::class, 'puesto_superior_id');
    }

    public function asignaciones(): HasMany
    {
        return $this->hasMany(Asignacion::class);
    }

    public function eventos(): HasMany
    {
        return $this->hasMany(PuestoEvento::class);
    }

    public function scopeHabilitados(Builder $query): Builder
    {
        return $query->where('activo', true)
            ->where(fn (Builder $base) => $base->whereNull('empresa_id')
                ->orWhereHas('empresa', fn (Builder $empresa) => $empresa->where('activa', true)))
            ->where(fn (Builder $alcance) => $alcance->where('cobertura', 'empresa')
                ->orWhere(fn (Builder $seleccion) => $seleccion->where('cobertura', 'empresas')
                    ->whereHas('empresasCobertura', fn (Builder $empresa) => $empresa->where('empresas.activa', true)))
                ->orWhere(fn (Builder $grupo) => $grupo->where('cobertura', 'grupo')
                    ->whereExists(Empresa::query()->where('activa', true)->selectRaw('1'))))
            ->whereHas('cargo', fn (Builder $cargo) => $cargo->habilitados()
                ->where(fn (Builder $area) => $area->whereNull('puestos.sede_id')
                    ->orWhereExists(fn ($asociacion) => $asociacion->selectRaw('1')->from('sede_area')
                        ->whereColumn('sede_area.sede_id', 'puestos.sede_id')
                        ->whereColumn('sede_area.area_id', 'cargos.area_id')
                        ->where('sede_area.activo', true))))
            ->where(fn (Builder $sede) => $sede->whereNull('sede_id')
                ->orWhereHas('sede', fn (Builder $sede) => $sede->where('activo', true)));
    }
}
