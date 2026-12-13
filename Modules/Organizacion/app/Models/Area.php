<?php

namespace Modules\Organizacion\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['nombre', 'descripcion', 'activo'])]
class Area extends Model
{
    protected $table = 'areas';

    protected function casts(): array
    {
        return ['activo' => 'boolean'];
    }

    public function departamentos(): HasMany
    {
        return $this->hasMany(Departamento::class);
    }
}
