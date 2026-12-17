{{--
    Airbnb's pill search bar: labelled segments in one rounded white bar, ended by a round search button.
    $action, $id (input id), $label (segment label), $name (default q), $value, $placeholder, $button (button text),
    $hidden (name => value, kept when set), $where (url => place name: adds a "Where" segment that sends the search there).
--}}
<form class="pill-search" action="{{ $action }}" method="get" role="search">
    <div class="pill-seg">
        <label for="{{ $id }}">{{ $label }}</label>
        <input id="{{ $id }}" type="search" name="{{ $name ?? 'q' }}" value="{{ $value ?? '' }}" placeholder="{{ $placeholder }}" />
    </div>
    @foreach (($hidden ?? []) as $hName => $hValue)
        @if ($hValue !== null && $hValue !== '')<input type="hidden" name="{{ $hName }}" value="{{ $hValue }}" />@endif
    @endforeach
    @isset($where)
        <div class="pill-seg pill-seg-where">
            <label for="{{ $id }}Where">Where</label>
            <select id="{{ $id }}Where" onchange="this.form.action = this.value || '{{ $action }}'">
                <option value="">All places</option>
                @foreach ($where as $url => $name)<option value="{{ $url }}">{{ $name }}</option>@endforeach
            </select>
        </div>
    @endisset
    <button class="pill-orb" type="submit">
        <svg viewBox="0 0 24 24" aria-hidden="true"><circle cx="11" cy="11" r="7"/><path d="M20 20l-3.5-3.5"/></svg>
        <span>{{ $button ?? 'Search' }}</span>
    </button>
</form>
