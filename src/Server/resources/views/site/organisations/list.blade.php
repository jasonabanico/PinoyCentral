@inject('urls', 'App\Site\Urls')
<section class="area-section" aria-label="{{ $heading }}">
    <div class="area-section-head"><h2>{{ $heading }}</h2></div>
    <div class="hub-grid">
        @foreach ($organisations as $organisation)
            <a href="{{ $urls->for($organisation) }}" class="hub-card">
                <h3>{{ $organisation->title }}</h3>
                @if ($organisation->summary)<p class="text-muted text-sm">{{ $organisation->summary }}</p>@endif
            </a>
        @endforeach
    </div>
</section>
