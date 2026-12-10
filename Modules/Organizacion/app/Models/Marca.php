<?php

namespace Modules\Organizacion\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

#[Fillable(['nombre', 'descripcion', 'logo', 'activo'])]
class Marca extends Model
{
    protected $table = 'marcas';

    protected function casts(): array
    {
        return [
            'activo' => 'boolean',
        ];
    }
}
