<?php

namespace App\Http\Controllers\Site;

use App\Http\Controllers\Controller;
use App\Models\Item;
use App\Models\User;
use App\Site\Access;
use App\Site\Catalog;
use App\Site\ContentType;
use App\Site\Events;
use App\Site\Members;
use App\Site\Urls;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\View\View;

/**
 * What the public pages share: who is looking, the Articles and Blogs tabs every profile has
 * (a state, city, business, organisation or member), and showing one article.
 */
abstract class SiteController extends Controller
{
    public function __construct(
        protected readonly Catalog $catalog,
        protected readonly Access $access,
        protected readonly Urls $urls,
    ) {}

    protected function viewer(): ?User
    {
        /** @var ?User */
        return auth()->user();
    }

    /** The Item if the visitor may see it, otherwise a 404. */
    protected function visible(?Item $item, ?string $type = null): Item
    {
        abort_if($item === null || ($type !== null && $item->content_type !== $type), 404);
        abort_unless($this->access->canView($this->viewer(), $item), 404);

        return $item;
    }

    /** Only what the visitor may see, of a list. */
    protected function onlyVisible(Collection $items): Collection
    {
        return $items->filter(fn (Item $i) => $this->access->canView($this->viewer(), $i))->values();
    }

    /**
     * The tabs of a profile: its own first tab, Articles and Blogs. A tab with nothing in it is hidden,
     * except to the subject's managers, who get it so they can start writing.
     *
     * @return array{tab:string, first:string, articles:Collection, blogs:Collection, path:string, canWrite:bool}
     */
    protected function sections(Request $request, Item $subject, string $firstLabel): array
    {
        $canWrite = $this->access->canWriteFor($this->viewer(), $subject);
        $articles = $this->catalog->articles($subject, publicOnly: ! $canWrite)->filter(fn (Item $a) => ! blank($a->slug))->values();
        $blogs = $this->catalog->blogs($subject, publicOnly: ! $canWrite)->filter(fn (Item $b) => ! blank($b->slug))->values();

        $tab = match ($request->query('tab')) {
            'articles' => ($articles->isNotEmpty() || $canWrite) ? 'articles' : 'main',
            'blogs' => ($blogs->isNotEmpty() || $canWrite) ? 'blogs' : 'main',
            default => 'main',
        };

        return [
            'tab' => $tab,
            'first' => $firstLabel,
            'articles' => $articles,
            'blogs' => $blogs,
            'path' => '/'.ltrim($request->path(), '/'),
            'canWrite' => $canWrite,
            'subject' => $subject,
        ];
    }

    /** The events someone hosts, supplies or covers, for their page. @return array{coming:Collection, past:Collection} */
    protected function eventsOf(Item $item): array
    {
        $events = app(Events::class)->of($item);
        $this->catalog->findMany($events['coming']->concat($events['past'])->pluck('parent_id'));

        return array_map(fn (Collection $list) => $this->onlyVisible($list), $events);
    }

    /** One article of a subject, with the subject's other articles alongside. */
    protected function showArticle(Item $subject, string $slug, array $trail): View
    {
        $article = $this->visible($this->catalog->child(ContentType::ARTICLE, $subject, $slug), ContentType::ARTICLE);
        $others = $this->onlyVisible($this->catalog->articles($subject, publicOnly: false))
            ->filter(fn (Item $a) => ! blank($a->slug));

        return view('site.articles.show', [
            'article' => $article,
            'subject' => $subject,
            'others' => $others,
            'author' => $this->ambassadorBehind($article, $subject),
            'trail' => [...$trail, [$article->title, null]],
            'canEdit' => $this->access->canManage($this->viewer(), $article),
        ]);
    }

    /** An ambassador is named on what they write for others. Other members' articles carry no name. */
    private function ambassadorBehind(Item $article, Item $subject): ?Item
    {
        $profile = $subject->owner_id === $article->owner_id && $subject->content_type === ContentType::PROFILE ? null : $this->catalog->profileOf($article->owner_id ?? '');

        return Members::isAmbassador($profile) && $this->access->canView($this->viewer(), $profile) ? $profile : null;
    }

    /** The name and address of a member, from their profile, for bylines. @return array<string, array{name:string,url:?string}> */
    protected function authors(Collection $items): array
    {
        $ownerIds = $items->pluck('owner_id')->filter()->unique();
        $profiles = $this->catalog->query(ContentType::PROFILE)->whereIn('owner_id', $ownerIds)->get()->keyBy('owner_id');

        return $ownerIds->mapWithKeys(function ($id) use ($profiles) {
            $profile = $profiles->get($id);

            return [$id => ['name' => $profile === null ? 'member' : Members::name($profile), 'url' => $profile === null ? null : $this->urls->for($profile)]];
        })->all();
    }
}
