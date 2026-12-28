@use('App\Site\ContentType')
@php
    $label = ContentType::label($type);
    $m = $item?->metadata ?? [];
    $isNew = $item === null;
    $v = fn (string $field, $default = null) => old($field, $default);
    $parentId = old('parent_id', $item?->parent_id ?? $parent?->id);
    $chosenCategories = old('categories', $m['categories'] ?? []);
    $chosenOrganisations = old('organisation_ids', $m['organisationIds'] ?? []);
    $titleLabel = match ($type) { ContentType::BUSINESS => 'Business name', ContentType::EVENT => 'Event name', ContentType::BLOG_POST, ContentType::ARTICLE => 'Title', default => 'Name' };
    $summaryLabel = match ($type) { ContentType::BUSINESS, ContentType::ORGANISATION, ContentType::PARTNER => 'Tagline', ContentType::BLOG_POST => 'Excerpt', ContentType::EVENT => 'In a sentence', default => 'Summary' };
    $contentLabel = match ($type) { ContentType::BUSINESS, ContentType::ORGANISATION => 'About', ContentType::BLOG => 'About this blog', ContentType::STATE, ContentType::CITY => 'About this place', ContentType::EVENT => 'What to expect', ContentType::PARTNER => 'Landing page', default => 'Body' };
    $chosenCities = old('city_ids', $m['cityIds'] ?? []);
    $canPublish = ! $reviewed || $isAdmin || $approved;
    $statesById = $states->keyBy('id');
@endphp
@extends('layouts.site', ['title' => ($isNew ? "New {$label}" : "Edit {$item->title}")])

@section('content')
<section class="section section-sm reading">
    @include('partials.breadcrumb', ['trail' => [['My account', '/account'], [$isNew ? "New ".strtolower($label) : $item->title, null]]])
    <div class="section-hdr-row">
        <div>
            <h1>{{ $isNew ? "New ".strtolower($label) : $item->title }}</h1>
            @if ($parent && in_array($type, [ContentType::ARTICLE, ContentType::BLOG, ContentType::BLOG_POST], true))
                <p class="text-muted">For {{ $parent->content_type === ContentType::PROFILE ? 'your profile' : $parent->title }} ({{ ContentType::label($parent->content_type) }})</p>
            @endif
        </div>
        @if ($url)<a class="btn btn-outline btn-sm" href="{{ $url }}">View on the site</a>@endif
    </div>

    @if ($reviewed && ! $approved && ! $isAdmin)
        <p class="form-feedback">A site admin checks each new {{ strtolower($label) }} before it shows on Pinoy Central. You can keep editing it while you wait.</p>
    @endif

    <form method="post" action="{{ $isNew ? "/account/new/{$type}" : "/account/items/{$item->id}" }}" class="panel panel-body" enctype="multipart/form-data">
        @csrf
        @unless ($isNew) @method('put') @endunless

        @if (in_array($type, [ContentType::ARTICLE, ContentType::BLOG, ContentType::BLOG_POST], true) || ($type === ContentType::CITY && ! $isNew))
            <input type="hidden" name="parent_id" value="{{ $parentId }}" />
        @endif

        @if ($type === ContentType::CITY && $isNew)
            <div class="form-group">
                <label for="parent_id">State</label>
                <select class="form-control" id="parent_id" name="parent_id" required>
                    <option value="">Choose…</option>
                    @foreach ($states as $state)<option value="{{ $state->id }}" @selected($parentId === $state->id)>{{ $state->title }}</option>@endforeach
                </select>
                @include('partials.field-error', ['name' => 'parent_id'])
            </div>
        @endif

        @if (in_array($type, [ContentType::BUSINESS, ContentType::ORGANISATION, ContentType::EVENT], true))
            <div class="form-group">
                <label for="parent_id">City</label>
                <select class="form-control" id="parent_id" name="parent_id" @if ($type !== ContentType::ORGANISATION) required @endif>
                    <option value="">{{ $type !== ContentType::ORGANISATION ? 'Choose…' : 'Not based in one city' }}</option>
                    @foreach ($cities as $city)
                        <option value="{{ $city->id }}" @selected($parentId === $city->id)>{{ $city->title }}, {{ $statesById->get($city->parent_id)?->title }}</option>
                    @endforeach
                </select>
                <p class="form-hint">Your city missing? Ask a site admin to add it.</p>
                @include('partials.field-error', ['name' => 'parent_id'])
            </div>
        @endif

        <div class="form-group">
            <label for="title">{{ $titleLabel }}</label>
            <input class="form-control" id="title" name="title" value="{{ $v('title', $item?->title) }}" required maxlength="200" />
            @include('partials.field-error', ['name' => 'title'])
        </div>

        <div class="form-row">
            <div class="form-group">
                <label for="slug">Web address</label>
                <input class="form-control" id="slug" name="slug" value="{{ $v('slug', $item?->slug) }}" maxlength="80" pattern="[a-z0-9]+(-[a-z0-9]+)*" />
                <p class="form-hint">The last part of its address, e.g. {{ $type === ContentType::STATE ? 'vic' : 'my-page' }}. Left empty, it is made from the name.</p>
                @include('partials.field-error', ['name' => 'slug'])
            </div>
            @if ($type === ContentType::STATE)
                <div class="form-group">
                    <label for="code">Code</label>
                    <input class="form-control" id="code" name="code" value="{{ $v('code', $m['code'] ?? null) }}" required maxlength="10" placeholder="VIC" />
                    @include('partials.field-error', ['name' => 'code'])
                </div>
            @endif
            @if (in_array($type, [ContentType::ARTICLE, ContentType::PARTNER], true))
                <div class="form-group">
                    <label for="sort_order">Order</label>
                    <input class="form-control" id="sort_order" name="sort_order" type="number" value="{{ $v('sort_order', $item?->sort_order ?? 0) }}" />
                    <p class="form-hint">Lower numbers come first in the list.</p>
                </div>
            @endif
        </div>

        @if ($type === ContentType::EVENT)
            <div class="form-row">
                <div class="form-group">
                    <label for="starts_at">Starts</label>
                    <input class="form-control" id="starts_at" name="starts_at" type="datetime-local" value="{{ $v('starts_at', $m['startsAt'] ?? null) }}" required />
                    @include('partials.field-error', ['name' => 'starts_at'])
                </div>
                <div class="form-group">
                    <label for="ends_at">Ends (optional)</label>
                    <input class="form-control" id="ends_at" name="ends_at" type="datetime-local" value="{{ $v('ends_at', $m['endsAt'] ?? null) }}" />
                    @include('partials.field-error', ['name' => 'ends_at'])
                </div>
            </div>
            <p class="form-hint">{{ \App\Site\Calendar::timezone() }} time.</p>
            <div class="form-row">
                <div class="form-group">
                    <label for="venue">Venue</label>
                    <input class="form-control" id="venue" name="venue" value="{{ $v('venue', $m['venue'] ?? null) }}" maxlength="200" placeholder="e.g. Footscray Community Hall" />
                </div>
                <div class="form-group">
                    <label for="address">Address</label>
                    <input class="form-control" id="address" name="address" value="{{ $v('address', $m['address'] ?? null) }}" maxlength="255" />
                </div>
            </div>
            <div class="form-row">
                <div class="form-group">
                    <label for="price">Price</label>
                    <input class="form-control" id="price" name="price" value="{{ $v('price', $m['price'] ?? null) }}" maxlength="100" placeholder="e.g. Free, or $25" />
                </div>
                <div class="form-group">
                    <label for="website">Details or tickets link</label>
                    <input class="form-control" id="website" name="website" type="url" value="{{ $v('website', $m['website'] ?? null) }}" placeholder="https://" />
                    @include('partials.field-error', ['name' => 'website'])
                </div>
            </div>
            @php($hostId = old('organisation_id', $m['organisationId'] ?? ($isNew ? request('host') : null)))
            <div class="form-group">
                <label for="organisation_id">Hosted by</label>
                <select class="form-control" id="organisation_id" name="organisation_id">
                    <option value="">Not listed</option>
                    @foreach (['Organisations' => $organisations, 'Businesses' => $businesses] as $group => $options)
                        @if ($options->isNotEmpty())<optgroup label="{{ $group }}">@foreach ($options as $o)<option value="{{ $o->id }}" @selected($hostId === $o->id)>{{ $o->title }}</option>@endforeach</optgroup>@endif
                    @endforeach
                </select>
                <p class="form-hint">Whoever runs the host's page can also edit this event.</p>
                @include('partials.field-error', ['name' => 'organisation_id'])
            </div>
            <div class="form-group">
                <label for="program">Program</label>
                <textarea class="form-control" id="program" name="program" rows="6" placeholder="10:00 am | Opening parade&#10;11:00 am | Tinikling">{{ $v('program', $m['program'] ?? null) }}</textarea>
                <p class="form-hint">One line for each part: the time, a | and what happens.</p>
                @include('partials.field-error', ['name' => 'program'])
            </div>
            <div class="form-row">
                @foreach ([['supplier_ids', 'supplierIds', 'Event suppliers', $businesses, 'Caterers, sound, photography and others with a page here.'], ['ambassador_ids', 'ambassadorIds', 'Community ambassadors covering it', $ambassadors, 'They get a link to the event on their page.']] as [$field, $key, $listLabel, $options, $hint])
                    @if ($options->isNotEmpty())
                        @php($chosen = (array) old($field, $m[$key] ?? []))
                        <div class="form-group">
                            <label for="{{ $field }}">{{ $listLabel }}</label>
                            <select class="form-control" id="{{ $field }}" name="{{ $field }}[]" multiple size="6">
                                @foreach ($options->sortByDesc(fn ($o) => in_array($o->id, $chosen, true)) as $o)<option value="{{ $o->id }}" @selected(in_array($o->id, $chosen, true))>{{ $o->content_type === ContentType::PROFILE ? \App\Site\Members::name($o) : $o->title }}</option>@endforeach
                            </select>
                            <p class="form-hint">{{ $hint }} Hold Ctrl (Cmd on a Mac) to choose more than one.</p>
                            @include('partials.field-error', ['name' => $field])
                            @include('partials.field-error', ['name' => "{$field}.*"])
                        </div>
                    @endif
                @endforeach
            </div>
            @if ($isAdmin)
                <div class="form-group">
                    <input type="hidden" name="co_branded" value="0" />
                    <label><input type="checkbox" name="co_branded" value="1" @checked(old('co_branded', $m['coBranded'] ?? false)) /> A Pinoy Central event</label>
                    <p class="form-hint">Puts the Pinoy Central mark on its page and card. Site admins only.</p>
                </div>
            @endif
        @endif

        @if ($type === ContentType::PARTNER)
            <div class="form-group">
                <label for="partner_type">Kind of partner</label>
                <select class="form-control" id="partner_type" name="partner_type" required>
                    <option value="">Choose…</option>
                    @foreach (\App\Site\PartnerType::LABELS as $key => $typeLabel)<option value="{{ $key }}" @selected(old('partner_type', $m['partnerType'] ?? null) === $key)>{{ $typeLabel }}</option>@endforeach
                </select>
                <p class="form-hint">One partner of each kind is shown below every page.</p>
                @include('partials.field-error', ['name' => 'partner_type'])
            </div>
            <div class="form-row">
                <div class="form-group">
                    <label for="website">Website</label>
                    <input class="form-control" id="website" name="website" type="url" value="{{ $v('website', $m['website'] ?? null) }}" placeholder="https://" />
                    @include('partials.field-error', ['name' => 'website'])
                </div>
            </div>
            <div class="form-group">
                <label for="city_ids">Shown in</label>
                <select class="form-control" id="city_ids" name="city_ids[]" multiple size="5">
                    @foreach ($cities as $city)<option value="{{ $city->id }}" @selected(in_array($city->id, $chosenCities, true))>{{ $city->title }}, {{ $statesById->get($city->parent_id)?->title }}</option>@endforeach
                </select>
                <p class="form-hint">Pages in these cities show this partner first. Choose none to show it everywhere (unless a city has its own partner of this kind).</p>
                @include('partials.field-error', ['name' => 'city_ids.*'])
            </div>
        @endif

        <div class="form-group">
            <label for="summary">{{ $summaryLabel }}</label>
            <input class="form-control" id="summary" name="summary" value="{{ $v('summary', $item?->summary) }}" maxlength="500" />
            @include('partials.field-error', ['name' => 'summary'])
        </div>

        <div class="form-group">
            <label for="content">{{ $contentLabel }}</label>
            <textarea class="form-control" id="content" name="content" rows="{{ in_array($type, [ContentType::ARTICLE, ContentType::BLOG_POST, ContentType::PARTNER], true) ? 16 : 8 }}">{{ $v('content', $item?->content) }}</textarea>
            <p class="form-hint">Markdown: **bold**, *italic*, ## headings, [links](https://example.com), - lists, blank lines between paragraphs.</p>
            @include('partials.field-error', ['name' => 'content'])
        </div>

        @if ($type === ContentType::EVENT && ! $isNew)
            <div class="form-group">
                <label for="report">How it went (after the event)</label>
                <textarea class="form-control" id="report" name="report" rows="8">{{ $v('report', $m['report'] ?? null) }}</textarea>
                <p class="form-hint">Shows at the top of the page once the event is over. Add the photos below.</p>
                @include('partials.field-error', ['name' => 'report'])
            </div>
        @endif

        @php($photoFields = \App\Site\PhotoForm::fieldsOf($type))
        <fieldset class="form-group">
            <legend>Photos</legend>
            @if (in_array('logo', $photoFields, true))
                @include('partials.photo-field', ['field' => 'logo', 'label' => 'Logo', 'current' => $m['logoUrl'] ?? null])
            @endif
            @if (in_array('image', $photoFields, true))
                @include('partials.photo-field', ['field' => 'image', 'label' => $type === ContentType::EVENT ? 'Poster or cover photo' : 'Cover photo', 'current' => $m['imageUrl'] ?? null,
                    'hint' => 'Shown on the page and its card, and when the page is shared on Facebook. A wide photo works best.'])
            @endif
            @if (in_array($type, \App\Site\PhotoForm::GALLERY, true))
                @include('partials.gallery-field', ['photos' => \App\Site\Photos::gallery($m)])
            @endif
        </fieldset>

        @if ($type === ContentType::BUSINESS)
            <div class="form-group">
                <label for="categories">Categories (up to {{ \App\Site\Categories::MAX_PER_LISTING }})</label>
                <select class="form-control" id="categories" name="categories[]" multiple size="10" required>
                    @foreach ($categoryGroups as $group => $options)
                        <optgroup label="{{ $group }}">
                            @foreach ($options as $c)<option value="{{ $c['slug'] }}" @selected(in_array($c['slug'], $chosenCategories, true))>{{ $c['icon'] }} {{ $c['name'] }}</option>@endforeach
                        </optgroup>
                    @endforeach
                </select>
                <p class="form-hint">Hold Ctrl (Cmd on a Mac) to choose more than one.</p>
                @include('partials.field-error', ['name' => 'categories'])
                @include('partials.field-error', ['name' => 'categories.*'])
            </div>
            @if ($organisations->isNotEmpty())
                <div class="form-group">
                    <label for="organisation_ids">Member of</label>
                    <select class="form-control" id="organisation_ids" name="organisation_ids[]" multiple size="5">
                        @foreach ($organisations as $o)<option value="{{ $o->id }}" @selected(in_array($o->id, $chosenOrganisations, true))>{{ $o->title }}</option>@endforeach
                    </select>
                    @include('partials.field-error', ['name' => 'organisation_ids'])
                </div>
            @endif
        @endif

        @if (in_array($type, [ContentType::BUSINESS, ContentType::ORGANISATION], true))
            <fieldset class="form-group">
                <legend>Contact details</legend>
                <div class="form-row">
                    <div class="form-group">
                        <label for="contact_email">Email</label>
                        <input class="form-control" id="contact_email" name="contact_email" type="email" value="{{ $v('contact_email', $m['contactEmail'] ?? null) }}" />
                        <p class="form-hint">{{ $type === ContentType::BUSINESS ? 'Never shown. Messages from your contact form go here.' : 'Shown on the page.' }}</p>
                        @include('partials.field-error', ['name' => 'contact_email'])
                    </div>
                    <div class="form-group">
                        <label for="contact_phone">Phone</label>
                        <input class="form-control" id="contact_phone" name="contact_phone" value="{{ $v('contact_phone', $m['contactPhone'] ?? null) }}" />
                    </div>
                </div>
                <div class="form-row">
                    <div class="form-group">
                        <label for="website">Website</label>
                        <input class="form-control" id="website" name="website" type="url" value="{{ $v('website', $m['website'] ?? null) }}" placeholder="https://" />
                        @include('partials.field-error', ['name' => 'website'])
                    </div>
                </div>
                <div class="form-group">
                    <label for="address">Address</label>
                    <input class="form-control" id="address" name="address" value="{{ $v('address', $m['address'] ?? null) }}" />
                </div>
            </fieldset>
            @include('partials.social-fields', ['social' => $m['social'] ?? []])
        @endif

        @if (in_array($type, [ContentType::BUSINESS, ContentType::BLOG_POST], true))
            <div class="form-group">
                <label for="tags">Tags</label>
                <input class="form-control" id="tags" name="tags" value="{{ $v('tags', implode(', ', $item?->tags ?? [])) }}" placeholder="e.g. halal, delivery, Tagalog" />
                <p class="form-hint">Separate with commas. Search finds these too.</p>
            </div>
        @endif

        @if ($type === ContentType::BUSINESS && $isAdmin)
            <div class="form-group">
                <label for="featured_until">Featured until</label>
                <input class="form-control" id="featured_until" name="featured_until" type="date" value="{{ $v('featured_until', $m['featuredUntil'] ?? null) }}" />
                <p class="form-hint">Featured listings come first in the Market and on the home page. Site admins only.</p>
            </div>
        @endif

        @if ($canPublish)
            <div class="form-group">
                <input type="hidden" name="publish" value="0" />
                <label><input type="checkbox" name="publish" value="1" @checked(old('publish', $isNew ? true : \App\Site\Access::isPublic($item))) /> Show on the site</label>
                <p class="form-hint">Unticked, it is a draft that only you and its managers can see.</p>
            </div>
        @endif

        <button class="btn btn-primary" type="submit">{{ $isNew ? 'Create' : 'Save' }}</button>
        <a class="btn btn-outline" href="/account">Cancel</a>
    </form>

    @unless ($isNew)
        <p class="text-muted mt-4">In the last 30 days: <strong>{{ number_format($stats['view']) }}</strong> page {{ $stats['view'] === 1 ? 'view' : 'views' }}@if (! empty($m['website'])) and <strong>{{ number_format($stats['click']) }}</strong> {{ $stats['click'] === 1 ? 'click' : 'clicks' }} through to {{ $type === ContentType::EVENT ? 'details or tickets' : 'the website' }}@endif.</p>
        @if ($isAdmin && $reviewed && ! $approved)
            <form method="post" action="/account/items/{{ $item->id }}/approve" class="mt-4">@csrf<button class="btn btn-primary">Approve and publish</button></form>
        @endif

        @if (in_array($type, [ContentType::STATE, ContentType::CITY, ContentType::BUSINESS, ContentType::ORGANISATION, ContentType::BLOG, ContentType::EVENT], true))
            <div class="panel mt-6">
                <div class="panel-header"><h2>{{ match ($type) { ContentType::BLOG => 'Posts', ContentType::EVENT => 'Stories', default => 'Articles and blogs' } }}</h2></div>
                <div class="panel-body">
                    <ul class="side-list">
                        @forelse ($children as $child)
                            <li><a href="/account/items/{{ $child->id }}/edit">{{ $child->title }}</a> <span class="text-muted text-sm">{{ ContentType::label($child->content_type) }}</span> @include('partials.draft', ['item' => $child])</li>
                        @empty
                            <li class="text-muted">None yet.</li>
                        @endforelse
                    </ul>
                    <p class="mt-4">
                        @if ($type === ContentType::BLOG)
                            <a class="btn btn-outline btn-sm" href="/account/new/blog-post?parent={{ $item->id }}">New post</a>
                        @else
                            <a class="btn btn-outline btn-sm" href="/account/new/article?parent={{ $item->id }}">Write an article</a>
                            @if ($type !== ContentType::EVENT)<a class="btn btn-outline btn-sm" href="/account/new/blog?parent={{ $item->id }}">Start a blog</a>@endif
                        @endif
                    </p>
                </div>
            </div>
        @endif

        @if ($canManageManagers)
            <div class="panel mt-6">
                <div class="panel-header"><h2>Managers</h2></div>
                <div class="panel-body">
                    <p class="text-muted text-sm">Managers can edit this {{ strtolower($label) }} and write its {{ $type === ContentType::EVENT ? 'stories' : 'articles and blogs' }}.</p>
                    <ul class="side-list">
                        @forelse ($managers as $manager)
                            <li>{{ $manager->name }} <span class="text-muted text-sm">{{ $manager->email }}</span>
                                <form method="post" action="/account/items/{{ $item->id }}/managers/{{ $manager->id }}" class="inline-form">@csrf @method('delete')<button class="link-button">Remove</button></form></li>
                        @empty
                            <li class="text-muted">Only {{ $type === ContentType::STATE || $type === ContentType::CITY ? 'site admins' : 'you and site admins' }} for now.</li>
                        @endforelse
                    </ul>
                    <form method="post" action="/account/items/{{ $item->id }}/managers" class="form-row mt-4">
                        @csrf
                        <div class="form-group">
                            <label for="managerEmail">Add a member by email</label>
                            <input class="form-control" id="managerEmail" name="email" type="email" required />
                            @include('partials.field-error', ['name' => 'email'])
                        </div>
                        <div class="form-group"><label>&nbsp;</label><button class="btn btn-outline" type="submit">Add manager</button></div>
                    </form>
                </div>
            </div>
        @endif

        <form method="post" action="/account/items/{{ $item->id }}" class="mt-6" onsubmit="return confirm('Delete {{ addslashes($item->title) }}? This cannot be undone.')">
            @csrf @method('delete')
            <button class="btn btn-outline text-danger" type="submit">Delete this {{ strtolower($label) }}</button>
        </form>
    @endunless
</section>
@endsection
