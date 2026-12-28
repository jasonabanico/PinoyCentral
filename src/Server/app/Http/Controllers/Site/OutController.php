<?php

namespace App\Http\Controllers\Site;

use App\Site\Stats;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Throwable;

/** /out/{id}: counts a click on an Item's website link, then goes there. It only leads to the address saved on the Item. */
class OutController extends SiteController
{
    public function __invoke(Request $request, Stats $stats, string $item): RedirectResponse
    {
        $item = $this->visible($this->catalog->find($item));
        $website = $item->metadata['website'] ?? null;
        abort_unless(is_string($website) && preg_match('#^https?://#i', $website) === 1, 404);

        try {
            if (Stats::counts($request)) {
                $stats->click($item, $this->urls->for($item) ?? '');
            }
        } catch (Throwable $e) {
            report($e);
        }

        return redirect()->away($website)->withHeaders(['Cache-Control' => 'no-store', 'X-Robots-Tag' => 'noindex']);
    }
}
