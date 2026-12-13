@php
    $porNivel = $permisos->groupBy(fn ($permiso) => \App\Support\AccesoPorAlcance::nivelMinimo($permiso->name));
    $aplican = $porNivel->filter(fn ($grupo, $minimo) => $minimo <= $nivel)->count() > 0;
@endphp
<details open>
    <summary>Permisos según el alcance</summary>
    @if (!$aplican)
        <p>Este rol no tiene permisos aplicables a este alcance.</p>
    @endif
    @foreach ($porNivel as $minimo => $grupo)
        <p><strong>{{ $minimo <= $nivel ? 'Aplica' : ($minimo === 2 ? 'Requiere empresa completa' : 'Requiere alcance de grupo') }}</strong></p>
        <ul>
            @foreach ($grupo as $permiso)
                <li>{{ $permiso->nombre_visible ?? $permiso->name }}</li>
            @endforeach
        </ul>
    @endforeach
</details>
