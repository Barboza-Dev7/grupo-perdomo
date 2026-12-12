<x-app-layout>
    <x-slot:title>Nuevo usuario</x-slot:title>

    <section class="organization-overview user-admin" aria-labelledby="usuario-nuevo-title">
        <nav class="user-admin-path" aria-label="Ubicación en el panel">
            <a href="{{ route('control-acceso.index') }}">Control de acceso</a>
            <span aria-hidden="true">/</span>
            <a href="{{ route('control-acceso.usuarios.index') }}">Usuarios</a>
        </nav>
        <header class="organization-heading">
            <h1 id="usuario-nuevo-title">Nuevo usuario</h1>
            <p>Configura una cuenta de acceso y vincúlala a un empleado.</p>
        </header>
        @include('control-acceso.usuarios.feedback')

        <form class="user-admin-card user-admin-form" method="POST" action="{{ route('control-acceso.usuarios.store') }}">
            @csrf
            <div class="companies-form-fields">
                <div class="companies-field">
                    <label for="usuario-nombre">Nombre de la cuenta</label>
                    <input id="usuario-nombre" name="name" value="{{ old('name') }}" maxlength="255" required>
                </div>
                <div class="companies-field">
                    <label for="usuario-correo">Correo de inicio de sesión</label>
                    <input id="usuario-correo" name="email" type="email" autocomplete="off" value="{{ old('email') }}" maxlength="255" required>
                </div>
                <div class="companies-field">
                    <label for="usuario-clave">Contraseña inicial</label>
                    <input id="usuario-clave" name="password" type="password" autocomplete="new-password" required>
                </div>
                <div class="companies-field">
                    <label for="usuario-confirmacion">Confirmar contraseña</label>
                    <input id="usuario-confirmacion" name="password_confirmation" type="password" autocomplete="new-password" required>
                </div>
                @include('control-acceso.usuarios.empleado-select')
                <label class="user-admin-excepcion">
                    <input type="checkbox" name="sin_empleado" value="1" @checked(old('sin_empleado'))>
                    Confirmo que esta cuenta puede quedar sin empleado vinculado
                </label>
            </div>
            <footer class="companies-form-actions">
                <a class="companies-control" href="{{ route('control-acceso.usuarios.index') }}">Cancelar</a>
                <button type="submit" class="companies-primary">Crear usuario</button>
            </footer>
        </form>
    </section>
</x-app-layout>
