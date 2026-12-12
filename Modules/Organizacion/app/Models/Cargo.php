<?php

namespace Modules\Organizacion\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Spatie\Permission\Models\Role;

#[Fillable(['area_id', 'departamento_id', 'nombre', 'descripcion', 'activo'])]
class Cargo extends Model
{
    protected $table = 'cargos';

    public function rolesPredeterminados(): BelongsToMany
    {
        return $this->belongsToMany(Role::class, 'cargo_rol', 'cargo_id', 'role_id')
            ->where('roles.activo', true)->where('roles.guard_name', 'web')->where('roles.name', '!=', 'admin');
    }

    public function puestos(): HasMany
    {
        return $this->hasMany(Puesto::class);
    }

    protected function casts(): array
    {
        return ['activo' => 'boolean'];
    }

    public function scopeHabilitados(Builder $query): Builder
    {
        return $query->where('activo', true)
            ->whereHas('area', fn (Builder $area) => $area->where('activo', true))
            ->where(fn (Builder $departamento) => $departamento->whereNull('departamento_id')
                ->orWhereHas('departamento', fn (Builder $q) => $q->where('activo', true)));
    }

    public function area(): BelongsTo
    {
        return $this->belongsTo(Area::class);
    }

    public function departamento(): BelongsTo
    {
        return $this->belongsTo(Departamento::class);
    }
}
