<?php

namespace App\Http\Controllers;

use App\Models\SearchQuery;
use App\Support\SearchEngine;
use App\Support\SearchTracker;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

/**
 * Page de résultats de recherche (/recherche, /en/search) : repli de la palette quand
 * JavaScript est absent, et « tous les résultats » depuis la palette.
 * Jamais indexée (noindex) : ses résultats le sont déjà.
 */
class SearchController extends Controller
{
    public function show(Request $request, SearchEngine $engine, SearchTracker $tracker): Response
    {
        $query = is_string($request->query('q')) ? (string) $request->query('q') : '';
        $groups = (array) config('search.groups');
        $type = in_array($request->query('type'), $groups, true) ? (string) $request->query('type') : null;
        $results = $engine->search($query, app()->getLocale());

        // Une recherche par requête saisie. Les liens internes à la page (filtres de groupe,
        // retour à tous les résultats) gardent son jeton (?t=) : ils ne la recomptent pas, et
        // un clic sur un résultat y est rattaché.
        $token = is_string($request->query('t')) && preg_match('/^[A-Za-z0-9]{32}$/', $request->query('t')) ? $request->query('t') : null;
        if ($type === null && $token === null) {
            $token = $tracker->record($request, [
                'query' => $results['query'],
                'locale' => app()->getLocale(),
                'source' => SearchQuery::SOURCE_PAGE,
                'results_count' => $results['total'],
            ]);
        }

        return response()
            ->view('search', [
                'engine' => $engine,
                'results' => $results,
                'type' => $type,
                'token' => $token,
                'tooShort' => $results['query'] !== '' && mb_strlen($results['query']) < (int) config('search.min_chars', 2),
            ])
            ->header('X-Robots-Tag', 'noindex, follow');
    }
}
