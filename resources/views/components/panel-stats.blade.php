@props(['stats', 'label'])

<dl class="organization-stats" aria-label="{{ $label }}">
    @foreach ($stats as [$icon, $name, $value])
        <div class="organization-stat">
            <span class="organization-icon"><x-panel-icon :name="$icon" /></span>
            <div>
                <dt>{{ $name }}</dt>
                <dd>{{ $value }}</dd>
            </div>
        </div>
    @endforeach
</dl>
