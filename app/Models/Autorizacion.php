<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Modules\Organizacion\Models\Asignacion;
use Modules\Organizacion\Models\Empresa;
use Modules\Organizacion\Models\Sede;
use Spatie\Permission\Models\Role;

class Autorizacion extends Model
{
    protected $table = 'autorizaciones_acceso';

    protected $guarded = ['id'];

    public function usuario()
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function rol()
    {
        return $this->belongsTo(Role::class, 'role_id');
    }

    public function asignacion()
    {
        return $this->belongsTo(Asignacion::class);
    }

    public function empresa()
    {
        return $this->belongsTo(Empresa::class);
    }

    public function sede()
    {
        return $this->belongsTo(Sede::class);
    }
}
