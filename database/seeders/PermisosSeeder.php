<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\PermissionRegistrar;

class PermisosSeeder extends Seeder
{
    public function run(): void
    {
        $filas = [];

        foreach (config('permisos') as $modulo => $definicion) {
            foreach ($definicion['grupos'] as $grupo => $contenido) {
                foreach ($contenido['permisos'] as $identificador => [$nombre, $descripcion]) {
                    $filas[] = [
                        'name' => $identificador,
                        'guard_name' => 'web',
                        'modulo' => $modulo,
                        'grupo' => $grupo,
                        'nombre_visible' => $nombre,
                        'descripcion' => $descripcion,
                    ];
                }
            }
        }

        Permission::query()->upsert(
            $filas,
            ['name', 'guard_name'],
            ['modulo', 'grupo', 'nombre_visible', 'descripcion'],
        );

        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }
}
