<div class="companies-field companies-field--wide">
    <label for="logo">Logotipo <span>(opcional)</span></label>

    @if ($record->logo)
        <div class="organization-logo-preview">
            @include('organizacion::logo-image')
            <span>Logotipo actual</span>
        </div>
    @endif

    <input type="file" id="logo" name="logo" accept="image/jpeg,image/png,image/webp"
        aria-describedby="logo-help @error('logo') logo-error @enderror"
        @error('logo') aria-invalid="true" @enderror>
    <p id="logo-help" class="companies-field-help">JPG, PNG o WebP, hasta 2 MB.</p>
    @error('logo')
        <p id="logo-error" class="companies-field-error" role="alert">{{ $message }}</p>
    @enderror
</div>
