<?php

namespace Modules\Organizacion\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['razon_social', 'nombre_comercial', 'nit', 'logo', 'activa'])]
class Empresa extends Model
{
    protected $table = 'empresas';

    public function sedes(): HasMany
    {
        return $this->hasMany(Sede::class);
    }

    public function puestos(): HasMany
    {
        return $this->hasMany(Puesto::class);
    }

    protected function casts(): array
    {
        return [
            'activa' => 'boolean',
        ];
    }
}
