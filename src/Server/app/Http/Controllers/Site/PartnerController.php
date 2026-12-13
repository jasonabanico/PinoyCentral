<?php

namespace App\Http\Controllers\Site;

use App\Site\ContentType;
use Illuminate\View\View;

/** Partners: /partners and each partner's landing page, /partners/{slug}. */
class PartnerController extends SiteController
{
    public function index(): View
    {
        return view('site.partners.index', ['partners' => $this->catalog->partners()]);
    }

    public function show(string $partner): View
    {
        $partner = $this->visible($this->catalog->bySlug(ContentType::PARTNER, mb_strtolower($partner)), ContentType::PARTNER);
        $cities = $this->onlyVisible($this->catalog->findMany((array) ($partner->metadata['cityIds'] ?? []))->values());

        return view('site.partners.show', [
            'partner' => $partner,
            'cities' => $cities,
            'canEdit' => $this->access->canManage($this->viewer(), $partner),
        ]);
    }
}
