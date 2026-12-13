<section class="site-detail-general" aria-labelledby="sede-personal-title">
    <h2 id="sede-personal-title">Personal y puestos de la sede</h2>
    <p class="position-detail-note">Una persona con cobertura en varias sedes aparece en cada una. La sede base se cuenta por separado.</p>
    <dl class="site-detail-fields">
        <div><dt>Personas que cubren la sede</dt><dd>{{ $personalUnico }}</dd></div>
        <div><dt>Personas con sede base aquí</dt><dd>{{ $personalConSedeBase }}</dd></div>
        <div><dt>Puestos activos</dt><dd>{{ $puestos->count() }}</dd></div>
        <div><dt>Puestos ocupados</dt><dd>{{ $ocupados->count() }}</dd></div>
        <div><dt>Puestos vacantes</dt><dd>{{ $puestos->count() - $ocupados->count() }}</dd></div>
    </dl>
    @if ($puestos->isNotEmpty())
        <div class="assignment-history">
            @foreach ($puestos as $puesto)
                @php($ocupante = $puesto->asignaciones->first()?->empleado)
                <article class="assignment-history-item">
                    <div>
                        <h3><a class="employee-profile-link" href="{{ route('organizacion.puestos.show', $puesto) }}">{{ $puesto->nombre }}</a></h3>
                        <p>{{ $puesto->cargo->area->nombre }} · {{ $puesto->cargo->nombre }}</p>
                    </div>
                    @if ($ocupante)
                        <a class="companies-control" href="{{ route('organizacion.empleados.show', $ocupante) }}">{{ $ocupante->nombreCompleto() }}</a>
                    @else
                        <span class="companies-status companies-status--inactive">Vacante</span>
                    @endif
                </article>
            @endforeach
        </div>
        <dl class="site-detail-fields">
            @foreach ($distribucion as $tipo => $grupos)
                <div>
                    <dt>{{ $tipo }} con ocupación vigente</dt>
                    <dd>@forelse ($grupos as $grupo => $total) <div>{{ $grupo }} · {{ $total }}</div> @empty — @endforelse</dd>
                </div>
            @endforeach
        </dl>
    @else
        <p class="position-detail-note">Esta sede todavía no tiene puestos activos.</p>
    @endif
</section>
