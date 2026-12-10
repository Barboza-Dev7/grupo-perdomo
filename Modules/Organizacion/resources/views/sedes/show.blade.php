<x-app-layout>
    <x-slot:title>{{ $sede->nombre }}</x-slot:title>

    @include('organizacion::sedes.detail')
</x-app-layout>
