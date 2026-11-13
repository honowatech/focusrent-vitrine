<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\SearchQuery;
use App\Support\Locales;
use App\Support\SearchEngine;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\View\View;

/**
 * Recherches du site public : ce que les visiteurs cherchent, ce qu'ils ne trouvent pas
 * (contenus à écrire) et les résultats qu'ils choisissent. Robots exclus.
 */
class SearchQueryController extends Controller
{
    public const TIMEZONE = 'Africa/Douala';

    /** Périodes proposées : clé => nombre de jours (null = tout l'historique). */
    public const PERIODS = ['today' => 1, '7' => 7, '30' => 30, '90' => 90, 'all' => null];

    private const LIMIT = 20;

    public function index(Request $request, SearchEngine $engine): View
    {
        $period = array_key_exists((string) $request->query('period'), self::PERIODS) ? (string) $request->query('period') : '30';
        $locale = in_array($request->query('locale'), Locales::codes(), true) ? (string) $request->query('locale') : null;
        $source = in_array($request->query('source'), [SearchQuery::SOURCE_PALETTE, SearchQuery::SOURCE_PAGE], true) ? (string) $request->query('source') : null;

        $days = self::PERIODS[$period];
        $base = SearchQuery::query()->humans()
            ->when($days, fn (Builder $query) => $query->where('searched_at', '>=', now(self::TIMEZONE)->subDays($days - 1)->startOfDay()->utc()))
            ->when($locale, fn (Builder $query) => $query->where('locale', $locale))
            ->when($source, fn (Builder $query) => $query->where('source', $source));

        $total = (clone $base)->count();
        $zero = (clone $base)->where('results_count', 0)->count();
        $clicks = (clone $base)->whereNotNull('clicked_id')->count();

        return view('admin.searches', [
            'period' => $period,
            'locale' => $locale,
            'source' => $source,
            'stats' => [
                'total' => $total,
                'unique' => (clone $base)->whereNotNull('visitor_id')->distinct()->count('visitor_id'),
                'zero_rate' => $total ? (int) round($zero / $total * 100) : 0,
                'click_rate' => $total ? (int) round($clicks / $total * 100) : 0,
            ],
            'top' => $this->grouped(clone $base),
            'missing' => $this->grouped((clone $base)->where('results_count', 0)),
            'clicked' => $this->clicked(clone $base, $engine),
        ]);
    }

    /**
     * Requêtes regroupées sans accents ni majuscules, les plus fréquentes d'abord.
     */
    private function grouped(Builder $query): Collection
    {
        return $query
            ->select('normalized')
            ->selectRaw('MAX(query) as label, MAX(locale) as locale, COUNT(*) as total, ROUND(AVG(results_count)) as results')
            ->selectRaw('SUM(CASE WHEN clicked_id IS NULL THEN 0 ELSE 1 END) as clicks, MAX(searched_at) as last_at')
            ->groupBy('normalized')
            ->orderByDesc('total')
            ->orderByDesc('last_at')
            ->limit(self::LIMIT)
            ->get();
    }

    /**
     * Résultats choisis (palette et page de résultats), avec leur titre lu dans l'index français.
     */
    private function clicked(Builder $query, SearchEngine $engine): Collection
    {
        $documents = collect(Locales::codes())
            ->reverse()
            ->flatMap(fn (string $code) => $engine->documents($code))
            ->keyBy('id');

        return $query
            ->whereNotNull('clicked_id')
            ->select('clicked_id', 'clicked_type')
            ->selectRaw('COUNT(*) as total, ROUND(AVG(clicked_position), 1) as position')
            ->groupBy('clicked_id', 'clicked_type')
            ->orderByDesc('total')
            ->limit(self::LIMIT)
            ->get()
            ->map(function ($row) use ($documents) {
                $document = $documents[$row->clicked_id] ?? null;
                $row->title = $document ? ($document['section'] ?: $document['title']) : $row->clicked_id;
                $row->url = $document['url'] ?? null;

                return $row;
            });
    }
}
