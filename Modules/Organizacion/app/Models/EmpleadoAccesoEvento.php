<?php

namespace Modules\Organizacion\Models;

use App\Models\User;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['user_id', 'autor_id', 'tipo', 'nombre_cuenta', 'correo_cuenta', 'created_at'])]
class EmpleadoAccesoEvento extends Model
{
    public $timestamps = false;

    protected $table = 'empleado_acceso_eventos';

    protected function casts(): array
    {
        return ['created_at' => 'datetime'];
    }

    public function autor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'autor_id');
    }
}
