@extends('layouts.site', ['title' => 'Not allowed'])
@section('content')
<section class="section reading text-center">
    <h1>You cannot do that here</h1>
    <p class="text-muted mb-6">Only the people who manage this can change it. Ask a site admin if you think you should.</p>
    <a class="btn btn-primary" href="/account">Go to your account</a>
</section>
@endsection
