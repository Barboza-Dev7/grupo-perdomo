<?php

namespace Modules\Organizacion\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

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

    public function scopeCubreEmpresa(Builder $query, int $empresa): Builder
    {
        return $query->where(fn (Builder $q) => $q->where('cobertura', 'grupo')
            ->orWhereHas('empresasCobertura', fn (Builder $catalogo) => $catalogo->whereKey($empresa))
            ->orWhere(fn (Builder $base) => $base->where('empresa_id', $empresa)->whereDoesntHave('empresasCobertura')));
    }

    public function scopeCubreSede(Builder $query, Sede $sede): Builder
    {
        return $query->where(fn (Builder $q) => $q->where('cobertura', 'grupo')
            ->orWhereHas('sedesCobertura', fn (Builder $catalogo) => $catalogo->whereKey($sede->id))
            ->orWhere(fn (Builder $empresa) => $empresa
                ->whereHas('empresasCobertura', fn (Builder $catalogo) => $catalogo->whereKey($sede->empresa_id))
                ->whereDoesntHave('sedesCobertura', fn (Builder $catalogo) => $catalogo->where('puesto_sede.empresa_id', $sede->empresa_id)))
            ->orWhere(fn (Builder $base) => $base->where('empresa_id', $sede->empresa_id)->whereDoesntHave('empresasCobertura')
                ->where(fn (Builder $ubicacion) => $ubicacion->whereNull('sede_id')->orWhere('sede_id', $sede->id))));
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
