{{-- The Articles or Blogs tab of a profile. --}}
@php($s = $sections)
@inject('urls', 'App\Site\Urls')
@if ($s['tab'] === 'articles')
    <section class="content-block" aria-labelledby="articlesHeading">
        <div class="section-hdr-row">
            <h2 id="articlesHeading">Articles</h2>
            @if ($s['canWrite'])<a class="btn btn-outline btn-sm" href="/account/new/article?parent={{ $s['subject']->id }}">Write an article</a>@endif
        </div>
        @forelse ($s['articles'] as $article)
            <article class="page-item">
                <h3><a href="{{ $urls->for($article) }}">{{ $article->title }}</a> @include('partials.draft', ['item' => $article])</h3>
                @if ($article->summary)<p class="text-muted">{{ $article->summary }}</p>@endif
            </article>
        @empty
            <p class="text-muted">No articles yet.</p>
        @endforelse
    </section>
@elseif ($s['tab'] === 'blogs')
    <section class="content-block" aria-labelledby="blogsHeading">
        <div class="section-hdr-row">
            <h2 id="blogsHeading">Blogs</h2>
            @if ($s['canWrite'])<a class="btn btn-outline btn-sm" href="/account/new/blog?parent={{ $s['subject']->id }}">Start a blog</a>@endif
        </div>
        @forelse ($s['blogs'] as $blog)
            <article class="page-item">
                <h3><a href="{{ $urls->for($blog) }}">{{ $blog->title }}</a> @include('partials.draft', ['item' => $blog])</h3>
                @if ($blog->summary)<p class="text-muted">{{ $blog->summary }}</p>@endif
            </article>
        @empty
            <p class="text-muted">No blogs yet.</p>
        @endforelse
    </section>
@endif
