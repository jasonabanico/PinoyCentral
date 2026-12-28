<?php

namespace App\Http\Controllers\Account;

use App\Http\Controllers\Controller;
use App\Site\Catalog;
use App\Site\Stats;
use Illuminate\Http\Request;
use Illuminate\View\View;

/** /account/stats: visits to the site, for site admins. */
class StatsController extends Controller
{
    public const PERIODS = [7, 30, 90, 365];

    public function __invoke(Request $request, Stats $stats, Catalog $catalog): View
    {
        abort_unless($request->user()->is_admin, 403);
        $days = (int) $request->query('days', 30);
        $days = in_array($days, self::PERIODS, true) ? $days : 30;
        $pages = $stats->top('view', $days);
        $links = $stats->top('click', $days);

        return view('account.stats', [
            'days' => $days,
            'totals' => $stats->totals($days),
            'pages' => $pages,
            'links' => $links,
            'items' => $catalog->findMany($pages->pluck('item_id')->concat($links->pluck('item_id'))),
            'sources' => $stats->sources($days),
            'daily' => $stats->daily($days)->take(31),
        ]);
    }
}
