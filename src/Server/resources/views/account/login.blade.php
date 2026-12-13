@extends('layouts.site', ['title' => 'Sign in'])
@section('content')
<section class="section section-sm auth-narrow">
    <h1>Sign in</h1>
    <form method="post" action="/login" class="panel panel-body">
        @csrf
        <div class="form-group">
            <label for="email">Email</label>
            <input class="form-control" id="email" name="email" type="email" value="{{ old('email') }}" required autofocus autocomplete="email" />
            @include('partials.field-error', ['name' => 'email'])
        </div>
        <div class="form-group">
            <label for="password">Password</label>
            <input class="form-control" id="password" name="password" type="password" required autocomplete="current-password" />
        </div>
        <div class="form-group"><label><input type="checkbox" name="remember" value="1" /> Keep me signed in</label></div>
        <button class="btn btn-primary" type="submit">Sign in</button>
        <p class="form-hint mt-4">New here? <a href="/register">Join Pinoy Central</a></p>
    </form>
</section>
@endsection
