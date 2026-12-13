@extends('site.cities._layout')
@inject('urls', 'App\Site\Urls')

@section('channel')
    @include('partials.about', ['text' => $city->content, 'name' => $city->title])
    @include('partials.market', [
        'market' => $market, 'query' => $query, 'category' => $category,
        'path' => $urls->channel($city, ''), 'areaName' => $city->title, 'cityId' => $city->id,
    ])
@endsection
