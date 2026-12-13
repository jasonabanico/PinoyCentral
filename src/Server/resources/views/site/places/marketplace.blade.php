@extends('site.places._layout')
@inject('urls', 'App\Site\Urls')

@section('channel')
    @include('partials.market', [
        'market' => $market, 'query' => $query, 'category' => $category,
        'path' => $urls->channel($place, 'marketplace'), 'areaName' => $place->title, 'cityId' => $isCity ? $place->id : null,
    ])
@endsection
