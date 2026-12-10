<span class="organization-icon organization-record-logo">
    @if ($record->logo)
        <img src="{{ route($logoRoute, [$record, 'v' => hash('sha256', $record->logo)]) }}" alt="" loading="lazy">
    @else
        <x-panel-icon :name="$fallback" />
    @endif
</span>
