{{-- A partner's landing page. --}}
@extends('layouts.site', ['title' => $partner->title, 'description' => $partner->summary, 'pageItem' => $partner])
@inject('urls', 'App\Site\Urls')
@php($m = $partner->metadata)

@section('content')
<section class="partner-hero">
    <div class="partner-hero-inner">
        @if (! empty($m['logoUrl']))<img class="partner-hero-logo" src="{{ $m['logoUrl'] }}" alt="{{ $partner->title }} logo" />@endif
        <p class="eyebrow">Pinoy Central {{ \App\Site\PartnerType::label($m['partnerType'] ?? null) }}</p>
        <h1>{{ $partner->title }} @include('partials.draft', ['item' => $partner])</h1>
        @if ($partner->summary)<p class="promise">{{ $partner->summary }}</p>@endif
        <p class="hero-actions">
            @if (! empty($m['website']))<a class="btn btn-primary" href="/out/{{ $partner->id }}" rel="sponsored noopener" target="_blank">Visit {{ $partner->title }}</a>@endif
            @if ($canEdit)<a class="btn btn-outline" href="/account/items/{{ $partner->id }}/edit">Edit this page</a>@endif
        </p>
    </div>
</section>
<section class="section section-sm reading">
    @include('partials.cover', ['item' => $partner])
    @include('partials.markdown', ['text' => $partner->content])
    @if ($cities->isNotEmpty())
        <p class="text-muted text-sm mt-6">Partner in
            @foreach ($cities as $city)<a href="{{ $urls->for($city) }}">{{ $city->title }}</a>@if (! $loop->last), @endif @endforeach
        </p>
    @endif
    @include('partials.share', ['item' => $partner])
</section>
@endsection
