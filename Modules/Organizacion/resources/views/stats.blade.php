<dl class="organization-stats" aria-label="{{ $statsLabel }}">
    @foreach ($stats as [$icon, $label, $value])
        <div class="organization-stat">
            <span class="organization-icon"><x-panel-icon :name="$icon" /></span>
            <div>
                <dt>{{ $label }}</dt>
                <dd>{{ $value }}</dd>
            </div>
        </div>
    @endforeach
</dl>
