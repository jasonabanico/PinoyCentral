{{-- Below every page: one partner of each kind (App\Site\PartnerType), local to the page's place where there is one. --}}
@inject('urls', 'App\Site\Urls')
@inject('catalog', 'App\Site\Catalog')
@php($featuredPartners = $catalog->featuredPartners($partnerPlace ?? null))
@if ($featuredPartners !== [])
    <section class="partners-strip" aria-labelledby="partnersStripHeading">
        <div class="partners-strip-inner">
            <h2 id="partnersStripHeading">Our partners</h2>
            <div class="partners-strip-grid">
                @foreach ($featuredPartners as $kind => $partner)
                    <a class="partner-tile" href="{{ $urls->for($partner) }}">
                        <span class="partner-kind">{{ \App\Site\PartnerType::ICONS[$kind] ?? '' }} {{ \App\Site\PartnerType::label($kind) }}</span>
                        <strong>{{ $partner->title }}</strong>
                        @if ($partner->summary)<span class="partner-summary">{{ $partner->summary }}</span>@endif
                    </a>
                @endforeach
            </div>
        </div>
    </section>
@endif
