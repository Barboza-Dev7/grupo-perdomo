<?php

return [
    'organization' => [
        'nombre' => 'Organización',
        'grupos' => [
            'empresas' => [
                'nombre' => 'Empresas',
                'permisos' => [
                    'organization.empresas.view' => ['Consultar empresas', 'Consulta las personas jurídicas registradas y sus datos.'],
                    'organization.empresas.create' => ['Crear empresas', 'Registra una persona jurídica del grupo y su logo.'],
                    'organization.empresas.update' => ['Editar empresas', 'Actualiza los datos generales y el logo de una empresa.'],
                    'organization.empresas.change_status' => ['Cambiar estado de empresas', 'Activa o desactiva empresas según las reglas de Organización.'],
                ],
            ],
            'marcas' => [
                'nombre' => 'Marcas',
                'permisos' => [
                    'organization.marcas.view' => ['Consultar marcas', 'Consulta las marcas registradas y sus datos.'],
                    'organization.marcas.create' => ['Crear marcas', 'Registra una marca y su logo.'],
                    'organization.marcas.update' => ['Editar marcas', 'Actualiza los datos de una marca y su logo.'],
                    'organization.marcas.change_status' => ['Cambiar estado de marcas', 'Activa o desactiva marcas.'],
                ],
            ],
            'sedes' => [
                'nombre' => 'Sedes',
                'permisos' => [
                    'organization.sedes.view' => ['Consultar sedes', 'Consulta el listado, la información general y la configuración de una sede.'],
                    'organization.sedes.create' => ['Crear sedes', 'Registra una sede para una empresa.'],
                    'organization.sedes.update' => ['Editar sedes', 'Actualiza los datos de una sede y su fotografía.'],
                    'organization.sedes.change_status' => ['Cambiar estado de sedes', 'Activa o desactiva sedes según las reglas de Organización.'],
                    'organization.sedes.configure' => ['Configurar sedes', 'Gestiona las áreas habilitadas y las marcas asociadas a una sede.'],
                    'organization.sedes.view_personal' => ['Consultar personal de sedes', 'Consulta el personal asignado a una sede.'],
                ],
            ],
            'areas-departamentos' => [
                'nombre' => 'Áreas y departamentos',
                'permisos' => [
                    'organization.areas.view' => ['Consultar áreas y departamentos', 'Consulta las áreas y sus departamentos dentro de la estructura empresarial.'],
                    'organization.areas.create' => ['Crear áreas', 'Registra un área de la organización.'],
                    'organization.areas.update' => ['Editar áreas', 'Actualiza el nombre y la descripción de un área.'],
                    'organization.areas.change_status' => ['Cambiar estado de áreas', 'Activa o desactiva áreas según las reglas de Organización.'],
                    'organization.departamentos.create' => ['Crear departamentos', 'Registra un departamento dentro de un área.'],
                    'organization.departamentos.update' => ['Editar departamentos', 'Actualiza el nombre y la descripción de un departamento.'],
                    'organization.departamentos.change_status' => ['Cambiar estado de departamentos', 'Activa o desactiva departamentos según las reglas de Organización.'],
                ],
            ],
            'cargos' => [
                'nombre' => 'Cargos',
                'permisos' => [
                    'organization.cargos.view' => ['Consultar cargos', 'Consulta el catálogo de cargos laborales.'],
                    'organization.cargos.create' => ['Crear cargos', 'Registra un cargo para un área y, si corresponde, un departamento.'],
                    'organization.cargos.update' => ['Editar cargos', 'Actualiza la información de un cargo laboral.'],
                    'organization.cargos.change_status' => ['Cambiar estado de cargos', 'Activa o desactiva cargos según las reglas de Organización.'],
                ],
            ],
            'puestos' => [
                'nombre' => 'Puestos',
                'permisos' => [
                    'organization.puestos.view' => ['Consultar puestos', 'Consulta los puestos, su cobertura y su dependencia jerárquica.'],
                    'organization.puestos.create' => ['Crear puestos', 'Crea un puesto con su cargo, cobertura y dependencia jerárquica.'],
                    'organization.puestos.update' => ['Editar puestos', 'Actualiza la configuración y cobertura de un puesto.'],
                    'organization.puestos.change_status' => ['Cambiar estado de puestos', 'Activa o desactiva puestos según las reglas de Organización.'],
                ],
            ],
            'empleados' => [
                'nombre' => 'Empleados',
                'permisos' => [
                    'organization.empleados.view' => ['Consultar empleados', 'Consulta el listado y el perfil laboral de un empleado.'],
                    'organization.empleados.create' => ['Registrar empleados', 'Registra los datos y la fotografía de un empleado.'],
                    'organization.empleados.update' => ['Editar empleados', 'Actualiza los datos y la fotografía de un empleado.'],
                    'organization.empleados.change_status' => ['Cambiar estado de empleados', 'Activa al empleado o registra su baja con los efectos correspondientes sobre sus asignaciones y su cuenta.'],
                ],
            ],
            'asignaciones' => [
                'nombre' => 'Asignaciones',
                'permisos' => [
                    'organization.asignaciones.view' => ['Consultar asignaciones', 'Consulta las asignaciones laborales y el historial de ocupación de puestos.'],
                    'organization.asignaciones.create' => ['Crear asignaciones', 'Asigna un empleado a un puesto desde una fecha determinada.'],
                    'organization.asignaciones.update' => ['Editar asignaciones', 'Actualiza los datos de una asignación laboral dentro de las reglas de vigencia.'],
                    'organization.asignaciones.finish' => ['Finalizar asignaciones', 'Registra el último día de una asignación y conserva su historial.'],
                    'organization.asignaciones.cancel' => ['Anular asignaciones', 'Anula una asignación que aún no ha comenzado.'],
                    'organization.asignaciones.transfer' => ['Trasladar asignaciones', 'Traslada al empleado a otro puesto y cierra la asignación anterior.'],
                ],
            ],
            'organigrama' => [
                'nombre' => 'Organigrama',
                'permisos' => [
                    'organization.organigrama.view' => ['Consultar el organigrama', 'Consulta la jerarquía de los puestos, sus ocupantes y las plazas vacantes.'],
                ],
            ],
        ],
    ],
    'access' => [
        'nombre' => 'Control de acceso',
        'grupos' => [
            'sesiones' => [
                'nombre' => 'Sesiones',
                'permisos' => [
                    'access.sessions.view' => ['Consultar sesiones', 'Consulta sesiones vigentes y sus dispositivos.'],
                    'access.sessions.revoke' => ['Cerrar una sesión', 'Revoca la sesión de un dispositivo.'],
                    'access.sessions.revoke_all' => ['Cerrar todas las sesiones', 'Revoca todas las sesiones de una cuenta.'],
                ],
            ],
            'actividad' => [
                'nombre' => 'Registro de actividad',
                'permisos' => [
                    'access.activity.view' => ['Consultar registro de actividad', 'Consulta los eventos de seguridad de Control de acceso.'],
                ],
            ],
            'roles' => [
                'nombre' => 'Roles',
                'permisos' => ['access.roles.view' => ['Consultar roles', 'Consulta los perfiles de seguridad, sus permisos y su historial.']],
            ],
            'autorizaciones' => [
                'nombre' => 'Autorizaciones',
                'permisos' => ['access.authorizations.view' => ['Consultar autorizaciones', 'Consulta los roles otorgados a cada cuenta, su alcance y vigencia.']],
            ],
            'usuarios' => [
                'nombre' => 'Usuarios',
                'permisos' => [
                    'access.users.view' => ['Consultar usuarios', 'Consulta el listado y los datos de las cuentas, incluido el acceso vinculado a un empleado.'],
                    'access.users.create' => ['Crear usuarios', 'Crea una cuenta para el acceso a la plataforma.'],
                    'access.users.update' => ['Editar usuarios', 'Actualiza el nombre y correo de una cuenta.'],
                    'access.users.link' => ['Vincular usuarios', 'Vincula una cuenta existente a un empleado.'],
                    'access.users.unlink' => ['Desvincular usuarios', 'Desvincula la cuenta de un empleado, bloquea su acceso y revoca sus sesiones.'],
                    'access.users.block' => ['Bloquear usuarios', 'Bloquea el acceso de una cuenta y revoca sus sesiones.'],
                    'access.users.enable' => ['Habilitar usuarios', 'Habilita una cuenta bloqueada si cumple las reglas de acceso.'],
                    'access.users.reset_password' => ['Restablecer contraseñas', 'Envía al usuario el enlace seguro para restablecer su contraseña.'],
                ],
            ],
            'permisos' => [
                'nombre' => 'Permisos',
                'permisos' => [
                    'access.permissions.view' => ['Consultar permisos', 'Consulta el catálogo, la descripción de cada permiso y sus roles asociados.'],
                ],
            ],
        ],
    ],
];
