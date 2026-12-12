@if (session('usuario_status'))
    <p class="companies-feedback" role="status">{{ session('usuario_status') }}</p>
@endif
@if ($errors->any())
    <ul class="assignment-errors" role="alert">
        @foreach ($errors->all() as $error)
            <li>{{ $error }}</li>
        @endforeach
    </ul>
@endif
