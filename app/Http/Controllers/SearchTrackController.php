<?php

namespace App\Http\Controllers;

use App\Models\SearchQuery;
use App\Support\Locales;
use App\Support\SearchTracker;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Validation\Rule;

/**
 * Recherche faite dans la palette (resources/js/search.js), envoyée par sendBeacon quand
 * elle aboutit : résultat choisi, palette fermée, page quittée. La page de résultats
 * serveur enregistre ses recherches elle-même (SearchController) ; seul le résultat qu'on
 * y choisit arrive ici, avec le jeton de sa recherche.
 */
class SearchTrackController extends Controller
{
    public function store(Request $request, SearchTracker $tracker): Response
    {
        // sendBeacon envoie un corps JSON en text/plain : on le lit tel quel.
        $payload = json_decode((string) $request->getContent(), true);
        if (! is_array($payload)) {
            $payload = $request->all();
        }

        $types = implode('|', (array) config('search.groups'));
        $clickedRule = ['string', 'max:191', 'regex:/^('.$types.'):[\w.#\-]+$/'];

        // Clic sur la page de résultats : complète la recherche déjà enregistrée par la page.
        if (array_key_exists('token', $payload)) {
            $data = validator($payload, [
                'token' => ['required', 'string', 'regex:/^[A-Za-z0-9]{32}$/'],
                'clicked' => ['required', ...$clickedRule],
                'position' => ['nullable', 'integer', 'min:1', 'max:5000'],
            ])->validate();

            $tracker->click($data['token'], $data['clicked'], $data['position'] ?? null);

            return response()->noContent();
        }

        $data = validator($payload, [
            'q' => ['required', 'string', 'min:'.config('search.min_chars', 2), 'max:'.config('search.max_chars', 80)],
            'locale' => ['required', Rule::in(Locales::codes())],
            'results' => ['required', 'integer', 'min:0', 'max:5000'],
            'clicked' => ['nullable', ...$clickedRule],
            'position' => ['nullable', 'integer', 'min:1', 'max:100'],
        ])->validate();

        $clicked = $data['clicked'] ?? null;

        $tracker->record($request, [
            'query' => $data['q'],
            'locale' => $data['locale'],
            'source' => SearchQuery::SOURCE_PALETTE,
            'results_count' => (int) $data['results'],
            'clicked_id' => $clicked,
            'clicked_type' => $clicked ? strstr($clicked, ':', true) : null,
            'clicked_position' => $clicked ? ($data['position'] ?? null) : null,
        ]);

        return response()->noContent();
    }
}
