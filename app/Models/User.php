<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Modules\Organizacion\Models\Empleado;
use Spatie\Permission\Traits\HasRoles;

#[Fillable(['name', 'email', 'password'])]
#[Hidden(['password', 'remember_token'])]
class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, HasRoles, Notifiable;

    protected static function booted(): void
    {
        static::deleting(function (): never {
            throw new \LogicException('Las cuentas de usuario se bloquean y se conservan en el historial.');
        });
    }

    public function scopeGestionables(Builder $query): Builder
    {
        return $query->whereDoesntHave('roles', fn (Builder $roles) => $roles
            ->where('roles.name', 'admin')->where('roles.guard_name', 'web'));
    }

    public function empleado(): HasOne
    {
        return $this->hasOne(Empleado::class);
    }

    public function bloqueadoPor(): BelongsTo
    {
        return $this->belongsTo(self::class, 'acceso_bloqueado_por_id');
    }

    public function accesoBloqueado(): bool
    {
        return $this->acceso_bloqueado_en !== null;
    }

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'acceso_bloqueado_en' => 'datetime',
            'version_acceso' => 'integer',
            'ultimo_acceso_en' => 'datetime',
        ];
    }
}
