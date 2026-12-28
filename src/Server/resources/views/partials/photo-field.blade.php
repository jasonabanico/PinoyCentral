{{-- One photo on an edit form (App\Site\PhotoForm). $field (logo or image), $label, $current (address or null), $hint. --}}
@php($uploaded = \App\Site\Photos::isUploaded($current))
<div class="form-group photo-field">
    <label for="{{ $field }}_file">{{ $label }}</label>
    @if ($current)
        <div class="photo-current">
            <img src="{{ \App\Site\Photos::card($current) }}" alt="The current {{ strtolower($label) }}" />
            <label class="check"><input type="checkbox" name="{{ $field }}_remove" value="1" /> Remove</label>
        </div>
    @endif
    <input class="form-control" id="{{ $field }}_file" name="{{ $field }}_file" type="file" accept="image/jpeg,image/png,image/webp" data-photos data-limit="{{ \App\Site\Photos::formLimit() }}" />
    @isset($hint)<p class="form-hint">{{ $hint }}</p>@endisset
    @include('partials.field-error', ['name' => "{$field}_file"])
    <details @if ($errors->has("{$field}_url") || ($current && ! $uploaded)) open @endif>
        <summary>Use a picture from another website</summary>
        <label for="{{ $field }}_url">Picture address</label>
        <input class="form-control" id="{{ $field }}_url" name="{{ $field }}_url" type="url" value="{{ old("{$field}_url", $uploaded ? null : $current) }}" placeholder="https://" />
        @include('partials.field-error', ['name' => "{$field}_url"])
    </details>
</div>
