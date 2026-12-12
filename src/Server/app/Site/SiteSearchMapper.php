<?php

namespace App\Site;

use App\Models\Item;
use App\Search\ItemSearchMapper;
use App\Search\SearchDocumentBuilder;
use App\Search\SearchTypeSchema;

/**
 * RegalCms' Item search mapping with PinoyCentral's addresses, and the Market's filter values:
 * a listing's categories, state, city and organisations.
 */
class SiteSearchMapper extends ItemSearchMapper
{
    public function __construct(string $siteKey, private readonly Urls $urls, private readonly Catalog $catalog)
    {
        parent::__construct($siteKey);
    }

    protected function urlOf(Item $item, string $slug): string
    {
        return $this->urls->for($item) ?? parent::urlOf($item, $slug);
    }

    protected function describe(Item $item, SearchDocumentBuilder $builder, SearchTypeSchema $schema): void
    {
        if ($item->content_type !== ContentType::BUSINESS) {
            return;
        }

        $city = $this->catalog->find($item->parent_id);
        if ($city !== null) {
            $builder->term('city', $city->id);
            if ($city->parent_id !== null) {
                $builder->term('state', $city->parent_id);
            }
        }
        $categories = Market::categoriesOf($item);
        if ($categories !== []) {
            $builder->term('category', ...$categories);
        }
        $organisations = array_values(array_filter((array) ($item->metadata['organisationIds'] ?? []), 'is_string'));
        if ($organisations !== []) {
            $builder->term('organisation', ...$organisations);
        }
        $builder->flag('featured', Market::isFeatured($item));
    }
}
