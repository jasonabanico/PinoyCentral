@extends('layouts.site', ['title' => 'Community ambassadors', 'description' => "The people who cover Filipino community events and stories for Pinoy Central."])

@section('content')
<div class="hub-banner"><div class="hub-banner-inner"><div><h1>Community ambassadors</h1><p>The people who cover the community's events and stories for Pinoy Central.</p></div></div></div>
<section class="section section-sm">
    @if ($ambassadors->isEmpty())
        <p class="text-muted">Our first ambassadors will be here soon.</p>
    @else
        <div class="card-grid">@foreach ($ambassadors as $profile)@include('partials.ambassador-card', ['profile' => $profile])@endforeach</div>
    @endif
</section>
@endsection
