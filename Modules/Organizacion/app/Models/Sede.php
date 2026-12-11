<?php

namespace Modules\Organizacion\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['empresa_id', 'nombre', 'departamento', 'ciudad', 'direccion', 'telefono', 'foto', 'activo'])]
class Sede extends Model
{
    protected $table = 'sedes';

    public function puestos(): HasMany
    {
        return $this->hasMany(Puesto::class);
    }

    protected function casts(): array
    {
        return [
            'activo' => 'boolean',
        ];
    }

    public function empresa(): BelongsTo
    {
        return $this->belongsTo(Empresa::class);
    }

    public function areas(): BelongsToMany
    {
        return $this->belongsToMany(Area::class, 'sede_area')->withPivot('id', 'activo')->withTimestamps();
    }

    public function marcas(): BelongsToMany
    {
        return $this->belongsToMany(Marca::class, 'sede_marca')->withPivot('id', 'activo')->withTimestamps();
    }
}
