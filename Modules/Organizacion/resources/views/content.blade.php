@php
    $stats = [
        ['building', 'Empresas', $empresasTotal],
        ['tag', 'Marcas', $marcasTotal],
        ['pin', 'Sedes', $sedesTotal],
        ['organization', 'Empleados', $empleadosTotal],
    ];

    $sections = [
        ['building', 'Empresas', 'Personas jurídicas del grupo'],
        ['tag', 'Marcas', 'Marcas comercializadas'],
        ['pin', 'Sedes', 'Establecimientos y ubicaciones'],
        ['layers', 'Áreas y departamentos', 'Divisiones empresariales'],
        ['briefcase', 'Cargos', 'Catálogo de cargos laborales'],
        ['hierarchy', 'Puestos', 'Plazas y dependencias jerárquicas', 'puestos'],
        ['organization', 'Empleados', 'Personal del grupo'],
        ['hierarchy', 'Asignaciones', 'Ocupación de puestos laborales', 'asignaciones'],
        ['hierarchy', 'Organigrama', 'Estructura y jerarquía empresarial', 'organigrama'],
    ];
@endphp

<section class="organization-overview" aria-labelledby="organization-title">
    <header class="organization-heading">
        <h1 id="organization-title">Organización</h1>
        <p>Administra la estructura empresarial de Grupo Perdomo.</p>
    </header>

    @include('organizacion::stats', ['statsLabel' => 'Resumen de organización'])

    <h2>Estructura empresarial</h2>
    <ul class="organization-sections">
        @foreach ($sections as $section)
            @php([$icon, $label, $description] = $section)
            @php($tab = $section[3] ?? ['building' => 'empresas', 'tag' => 'marcas', 'pin' => 'sedes', 'layers' => 'areas', 'briefcase' => 'cargos', 'organization' => 'empleados'][$icon] ?? null)
            <li @class(['organization-section-wide' => $tab === 'organigrama'])>
                @if ($tab !== null)
                    <a class="organization-section" href="{{ route('organizacion.'.$tab.'.index') }}" data-panel-open="{{ $tab }}">
                @else
                    <div class="organization-section">
                @endif
                    <span class="organization-icon"><x-panel-icon :name="$icon" /></span>
                    <div>
                        <h3>{{ $label }}</h3>
                        <p>{{ $description }}</p>
                    </div>
                    <span class="organization-chevron"><x-panel-icon name="chevron" /></span>
                @if ($tab !== null)
                    </a>
                @else
                    </div>
                @endif
            </li>
        @endforeach
    </ul>
</section>
