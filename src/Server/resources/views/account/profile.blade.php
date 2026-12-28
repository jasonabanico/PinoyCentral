@extends('layouts.site', ['title' => 'Your profile'])
@section('content')
<section class="section section-sm reading">
    @include('partials.breadcrumb', ['trail' => [['My account', '/account'], ['Profile', null]]])
    <h1>Your profile</h1>
    @if ($profile)<p class="text-muted">Public at <a href="/users/{{ $profile->slug }}">/users/{{ $profile->slug }}</a></p>@endif
    <form method="post" action="/account/profile" class="panel panel-body" enctype="multipart/form-data">
        @csrf @method('put')
        <div class="form-group">
            <label for="name">Your name</label>
            <input class="form-control" id="name" name="name" value="{{ old('name', $user->name) }}" required maxlength="100" />
            <p class="form-hint">Only shown to site admins. {{ $profile && \App\Site\Members::isAmbassador($profile) ? 'Your page shows "'.\App\Site\Members::name($profile).'". Ask a site admin to change it.' : 'Your username is your public name.' }}</p>
            @include('partials.field-error', ['name' => 'name'])
        </div>
        <div class="form-group">
            <label for="username">Username</label>
            <input class="form-control" id="username" name="username" value="{{ old('username', $profile?->slug) }}" required maxlength="30" />
            @include('partials.field-error', ['name' => 'username'])
        </div>
        <div class="form-group">
            <label for="summary">One line about you</label>
            <input class="form-control" id="summary" name="summary" value="{{ old('summary', $profile?->summary) }}" maxlength="300" />
        </div>
        <div class="form-group">
            <label for="content">About you</label>
            <textarea class="form-control" id="content" name="content" rows="8">{{ old('content', $profile?->content) }}</textarea>
            <p class="form-hint">Markdown: **bold**, *italic*, [links](https://example.com), blank lines between paragraphs.</p>
        </div>
        @include('partials.photo-field', ['field' => 'image', 'label' => 'Your photo', 'current' => $profile?->metadata['imageUrl'] ?? null, 'hint' => 'Optional. Everyone can see it on your profile.'])
        @include('partials.social-fields', ['social' => $profile?->metadata['social'] ?? []])
        <div class="form-group">
            <input type="hidden" name="public" value="0" />
            <label><input type="checkbox" name="public" value="1" @checked(old('public', $profile === null || \App\Site\Access::isPublic($profile))) /> Show my profile on the site</label>
        </div>
        <button class="btn btn-primary" type="submit">Save profile</button>
    </form>
</section>
@endsection
