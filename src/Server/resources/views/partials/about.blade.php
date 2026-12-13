{{-- The About text of a place: the first paragraph, the rest behind "Read more". --}}
@php([$first, $rest] = \App\Site\Markdown::split($text))
@if (trim($first) !== '')
    <div class="area-about markdown">
        {!! $first !!}
        @if ($rest !== '')
            <details><summary>Read more about {{ $name }}</summary>{!! $rest !!}</details>
        @endif
    </div>
@endif
