<div class="site-photo-frame">
    <img src="{{ route('organizacion.sedes.foto', [$sede, 'v' => hash('sha256', $sede->foto)]) }}"
        alt="Foto de {{ $sede->nombre }}" width="16" height="9" loading="lazy" decoding="async">
</div>
