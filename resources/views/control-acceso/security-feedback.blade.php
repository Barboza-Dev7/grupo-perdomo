@if (session('status'))<p class="companies-feedback" role="status">{{ session('status') }}</p>@endif
@if ($errors->any())<ul role="alert" class="companies-feedback">@foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul>@endif
