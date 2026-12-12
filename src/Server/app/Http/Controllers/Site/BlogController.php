<?php

namespace App\Http\Controllers\Site;

use App\Models\Item;
use App\Site\ContentType;
use Illuminate\Support\Collection;
use Illuminate\View\View;

/** Blogs: /blogs, /blogs/{blog}, /blogs/{blog}/{post}. A blog belongs to a member, state, city, business or organisation. */
class BlogController extends SiteController
{
    public function index(): View
    {
        $blogs = $this->onlyVisible($this->catalog->query(ContentType::BLOG)->orderBy('title')->get());
        $this->catalog->findMany($blogs->pluck('parent_id'));

        return view('site.blogs.index', [
            'blogs' => $blogs,
            'posts' => $this->onlyVisible($this->catalog->latestPosts(20))->take(10),
        ]);
    }

    public function show(string $blog): View
    {
        $blog = $this->find($blog);
        $posts = $this->posts($blog);

        return view('site.blogs.show', [
            'blog' => $blog,
            'subject' => $this->subjectOf($blog),
            'posts' => $posts,
            'authors' => $this->authors($posts),
            'canEdit' => $this->access->canManage($this->viewer(), $blog),
        ]);
    }

    public function post(string $blog, string $post): View
    {
        $blog = $this->find($blog);
        $post = $this->visible($this->catalog->child(ContentType::BLOG_POST, $blog, $post), ContentType::BLOG_POST);

        return view('site.blogs.post', [
            'blog' => $blog,
            'subject' => $this->subjectOf($blog),
            'post' => $post,
            'author' => $this->authors(collect([$post]))[$post->owner_id] ?? null,
            'others' => $this->posts($blog)->reject(fn (Item $p) => $p->id === $post->id)->take(3),
            'canEdit' => $this->access->canManage($this->viewer(), $post),
        ]);
    }

    private function find(string $slug): Item
    {
        return $this->visible($this->catalog->bySlug(ContentType::BLOG, mb_strtolower($slug)), ContentType::BLOG);
    }

    private function posts(Item $blog): Collection
    {
        return $this->onlyVisible($this->catalog->posts($blog, publicOnly: false))->filter(fn (Item $p) => ! blank($p->slug))->values();
    }

    private function subjectOf(Item $blog): ?Item
    {
        $subject = $this->catalog->find($blog->parent_id);

        return $subject !== null && $this->access->canView($this->viewer(), $subject) ? $subject : null;
    }
}
