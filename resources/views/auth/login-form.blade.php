<section class="portal-login-layout" id="portal-login" aria-labelledby="portal-login-title" @if (! $showLogin) hidden @endif>
    <div class="portal-login-copy">
        <h1>Acceso al<br>Portal Interno</h1>
        <p class="portal-subtitle">Acceso seguro para el personal de la empresa.</p>
        <p class="portal-intro">Gestiona de forma integrada las operaciones de posventa, inventario, compras, tesorería y contabilidad.</p>
    </div>

    <div class="portal-login-card">
        <div class="portal-brand portal-login-brand" aria-label="Grupo Perdomo">
            <img class="portal-monogram" src="{{ asset('grupo-perdomo-gp-azul.png') }}" alt="" width="80" height="42">
            <span class="portal-wordmark" aria-hidden="true">Grupo<strong>Perdomo</strong></span>
        </div>
        <h2 id="portal-login-title" tabindex="-1">Iniciar sesión</h2>
        <p class="portal-login-description">Ingresa con tus credenciales corporativas.</p>

        @if (session('status'))
            <p class="portal-login-status" role="status">{{ session('status') }}</p>
        @endif

        <form method="POST" action="{{ route('login') }}">
            @csrf

            <div class="portal-login-fields">
                <div>
                    <label class="portal-sr-only" for="email">Correo electrónico</label>
                    <div class="portal-input">
                        <svg class="portal-icon" aria-hidden="true"><use href="#icon-envelope"/></svg>
                        <input id="email" type="email" name="email" value="{{ old('email') }}"
                            placeholder="Correo electrónico" required autocomplete="username"
                            @error('email') aria-invalid="true" aria-describedby="login-email-error" @enderror>
                    </div>
                    @error('email')
                        <p class="portal-field-error" id="login-email-error" role="alert">{{ $message }}</p>
                    @enderror
                </div>

                <div>
                    <label class="portal-sr-only" for="password">Contraseña</label>
                    <div class="portal-input">
                        <svg class="portal-icon" aria-hidden="true"><use href="#icon-lock"/></svg>
                        <input id="password" type="password" name="password" placeholder="Contraseña"
                            required autocomplete="current-password"
                            @error('password') aria-invalid="true" aria-describedby="login-password-error" @enderror>
                        <button class="portal-password-toggle" type="button" aria-label="Mostrar contraseña"
                            aria-pressed="false" aria-controls="password" hidden>
                            <svg class="portal-icon" aria-hidden="true"><use href="#icon-eye"/></svg>
                        </button>
                    </div>
                    @error('password')
                        <p class="portal-field-error" id="login-password-error" role="alert">{{ $message }}</p>
                    @enderror
                </div>
            </div>

            <div class="portal-login-options">
                <label class="portal-remember">
                    <input type="checkbox" id="remember_me" name="remember" @checked(old('remember'))>
                    Recordarme
                </label>
                @if (Route::has('password.request'))
                    <a href="{{ route('password.request') }}">¿Olvidaste tu contraseña?</a>
                @endif
            </div>

            <button class="portal-button portal-button-primary portal-login-submit" type="submit">
                <svg class="portal-icon" aria-hidden="true"><use href="#icon-entry"/></svg>
                Ingresar
            </button>
        </form>

        <p class="portal-login-note">
            <svg class="portal-icon" aria-hidden="true"><use href="#icon-lock"/></svg>
            Acceso exclusivo para personal autorizado.
        </p>

        <ul class="portal-login-features">
            <li>
                <span class="portal-card-icon"><svg class="portal-icon" aria-hidden="true"><use href="#icon-lock"/></svg></span>
                Acceso seguro
            </li>
            <li>
                <span class="portal-card-icon"><svg class="portal-icon" aria-hidden="true"><use href="#icon-layers"/></svg></span>
                Uso interno
            </li>
            <li>
                <span class="portal-card-icon"><svg class="portal-icon" aria-hidden="true"><use href="#icon-headset"/></svg></span>
                Soporte TI
            </li>
        </ul>
    </div>
</section>
