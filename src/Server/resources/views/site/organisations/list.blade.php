@inject('urls', 'App\Site\Urls')
<section class="area-section" aria-label="{{ $heading }}">
    <div class="row-head"><h2>{{ $heading }}</h2></div>
    <div class="card-grid">
        @foreach ($organisations as $organisation)
            @include('partials.organisation-card', ['organisation' => $organisation])
        @endforeach
    </div>
</section>
