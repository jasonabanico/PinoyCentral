@extends('layouts.site', ['title' => 'Partners'])
@inject('urls', 'App\Site\Urls')

@section('content')
<div class="hub-banner">
    <div class="hub-banner-inner">
        <div>
            <h1>Partners</h1>
            <p>The organisations and businesses that support Pinoy Central and the Filipino community.</p>
        </div>
    </div>
</div>
<section class="section section-sm">
    @if ($partners->isEmpty())
        <p class="text-muted">No partners yet.</p>
    @else
        <div class="partner-grid">
            @foreach ($partners as $partner)
                <a href="{{ $urls->for($partner) }}" class="partner-card">
                    <span class="partner-logo" aria-hidden="true">@if (! empty($partner->metadata['logoUrl']))<img src="{{ $partner->metadata['logoUrl'] }}" alt="" />@else{{ mb_substr($partner->title, 0, 1) }}@endif</span>
                    <span class="partner-text">
                        <span class="partner-kind">{{ \App\Site\PartnerType::label($partner->metadata['partnerType'] ?? null) }}</span>
                        <strong>{{ $partner->title }}</strong>
                        @if ($partner->summary)<span class="text-muted text-sm">{{ $partner->summary }}</span>@endif
                    </span>
                </a>
            @endforeach
        </div>
    @endif
</section>
@endsection
