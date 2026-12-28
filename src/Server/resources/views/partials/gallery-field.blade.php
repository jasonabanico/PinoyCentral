{{-- The gallery on an edit form (App\Site\PhotoForm). $photos: [{url, caption}]. --}}
<div class="form-group">
    <label for="photos">Gallery: add photos</label>
    <input class="form-control" id="photos" name="photos[]" type="file" accept="image/jpeg,image/png,image/webp" multiple data-photos data-limit="{{ \App\Site\Photos::formLimit() }}" />
    <p class="form-hint">Up to {{ \App\Site\PhotoForm::MAX_AT_ONCE }} at a time. Only add photos you may use, and ask a parent before you add photos of children.</p>
    @include('partials.field-error', ['name' => 'photos'])
    @include('partials.field-error', ['name' => 'photos.*'])
    @if ($photos !== [])
        <ul class="gallery-edit">
            @foreach ($photos as $photo)
                @php($id = \App\Site\PhotoForm::idOf($photo['url']))
                <li>
                    <img src="{{ \App\Site\Photos::card($photo['url']) }}" alt="" loading="lazy" />
                    <input class="form-control" name="captions[{{ $id }}]" value="{{ old("captions.{$id}", $photo['caption']) }}" maxlength="200" placeholder="Caption" aria-label="Caption for photo {{ $loop->iteration }}" />
                    <label class="check"><input type="checkbox" name="remove_photos[]" value="{{ $id }}" /> Remove</label>
                </li>
            @endforeach
        </ul>
    @endif
</div>
