{{-- $trail: [[name, url|null], ...]. The last step is the page itself. --}}
@if (count($trail) > 1)
    <nav class="breadcrumb" aria-label="Breadcrumb">
        <ol>
            @foreach ($trail as $i => [$name, $url])
                @if ($i < count($trail) - 1 && $url)
                    <li><a href="{{ $url }}">{{ $name }}</a></li>
                @else
                    <li @if ($loop->last) aria-current="page" @endif>{{ $name }}</li>
                @endif
            @endforeach
        </ol>
    </nav>
@endif
