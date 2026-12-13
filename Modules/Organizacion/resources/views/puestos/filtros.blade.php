@foreach ($opciones as $campo => [$etiqueta, $opcionesCampo])
    <select class="companies-control" name="{{ $campo }}" aria-label="{{ $etiqueta }}">
        <option value="">{{ $etiqueta }}</option>
        @foreach ($opcionesCampo as $id => $nombre)
            <option value="{{ $id }}" @selected($filtros[$campo] === $id)>{{ $nombre }}</option>
        @endforeach
    </select>
@endforeach
