{{-- The social pages part of an edit form (App\Site\Social). $social: what is saved. --}}
<fieldset class="form-group">
    <legend>Social pages</legend>
    <div class="form-row">
        @foreach (\App\Site\Social::NETWORKS as $network => [$networkLabel, $hosts])
            <div class="form-group">
                <label for="social_{{ $network }}">{{ $networkLabel }}</label>
                <input class="form-control" id="social_{{ $network }}" name="social_{{ $network }}" type="url" value="{{ old("social_{$network}", $social[$network] ?? null) }}" maxlength="255" placeholder="https://www.{{ $hosts[0] }}/…" />
                @include('partials.field-error', ['name' => "social_{$network}"])
            </div>
        @endforeach
    </div>
</fieldset>
