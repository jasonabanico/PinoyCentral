{{-- What a blog belongs to, as a link. --}}
@inject('urls', 'App\Site\Urls')
@if ($subject)
    @php($kind = \App\Site\ContentType::label($subject->content_type))
    <a href="{{ $urls->for($subject) }}">{{ $subject->content_type === \App\Site\ContentType::PROFILE ? \App\Site\Members::name($subject) : $subject->title }}</a>
    <span class="text-muted">· {{ $subject->content_type === \App\Site\ContentType::PROFILE ? (\App\Site\Members::isAmbassador($subject) ? 'Community ambassador' : 'Member blog') : "{$kind} blog" }}</span>
@endif
