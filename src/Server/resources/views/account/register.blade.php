@extends('layouts.site', ['title' => 'Join'])
@section('content')
<section class="section section-sm auth-narrow">
    <h1>Join Pinoy Central</h1>
    <p class="text-muted mb-4">Free. List your business, add your organisation, and write articles and blogs.</p>
    <form method="post" action="/register" class="panel panel-body">
        @csrf
        <div class="form-group">
            <label for="name">Your name</label>
            <input class="form-control" id="name" name="name" value="{{ old('name') }}" required maxlength="100" autocomplete="name" />
            @include('partials.field-error', ['name' => 'name'])
        </div>
        <div class="form-group">
            <label for="username">Username</label>
            <input class="form-control" id="username" name="username" value="{{ old('username') }}" required maxlength="30" pattern="[a-z0-9]+(-[a-z0-9]+)*" autocomplete="username" />
            <p class="form-hint">Your public name on Pinoy Central, e.g. juan-dela-cruz. Your real name is not shown.</p>
            @include('partials.field-error', ['name' => 'username'])
        </div>
        <div class="form-group">
            <label for="email">Email</label>
            <input class="form-control" id="email" name="email" type="email" value="{{ old('email') }}" required autocomplete="email" />
            @include('partials.field-error', ['name' => 'email'])
        </div>
        <div class="form-row">
            <div class="form-group">
                <label for="password">Password</label>
                <input class="form-control" id="password" name="password" type="password" required minlength="8" autocomplete="new-password" />
                <p class="form-hint">At least 8 characters, with letters and numbers.</p>
                @include('partials.field-error', ['name' => 'password'])
            </div>
            <div class="form-group">
                <label for="password_confirmation">Password again</label>
                <input class="form-control" id="password_confirmation" name="password_confirmation" type="password" required autocomplete="new-password" />
            </div>
        </div>
        <button class="btn btn-primary" type="submit">Join</button>
        <p class="form-hint mt-4">Already a member? <a href="/login">Sign in</a></p>
    </form>
</section>
@endsection
