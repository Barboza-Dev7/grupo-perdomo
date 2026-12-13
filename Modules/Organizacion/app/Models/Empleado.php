<?php

namespace Modules\Organizacion\Models;

use App\Models\User;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['tipo_documento', 'numero_documento', 'nombres', 'apellidos', 'telefono', 'correo', 'foto', 'activo'])]
class Empleado extends Model
{
    public const TIPOS_DOCUMENTO = ['CC'];

    protected $table = 'empleados';

    public function nombreCompleto(): string
    {
        return $this->nombres.' '.$this->apellidos;
    }

    public function usuario(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function eventosAcceso(): HasMany
    {
        return $this->hasMany(EmpleadoAccesoEvento::class);
    }

    public function asignaciones(): HasMany
    {
        return $this->hasMany(Asignacion::class);
    }

    protected function childRouteBindingRelationshipName($childType)
    {
        return $childType === 'asignacion' ? 'asignaciones' : parent::childRouteBindingRelationshipName($childType);
    }

    public function fotoUrl(): ?string
    {
        return $this->foto === null
            ? null
            : route('organizacion.empleados.foto', [$this, 'v' => hash('sha256', $this->foto)]);
    }

    protected function casts(): array
    {
        return ['activo' => 'boolean'];
    }
}
