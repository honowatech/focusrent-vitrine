<?php

namespace App\Support;

use App\Models\SearchQuery;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Throwable;

/**
 * Journal des recherches publiques : écrit après l'envoi de la réponse, sans jamais
 * casser le site, sans adresse IP (seule l'empreinte de session, comme les visites).
 */
class SearchTracker
{
    /** Délai pendant lequel un clic de la page de résultats complète sa recherche. */
    public const CLICK_WINDOW_MINUTES = 60;

    /**
     * Enregistre une recherche ; renvoie le jeton qui permettra d'y rattacher un clic
     * (page de résultats), ou null si la requête est trop courte.
     *
     * @param  array{query: string, locale: string, source: string, results_count: int, clicked_id?: ?string, clicked_type?: ?string, clicked_position?: ?int}  $search
     */
    public function record(Request $request, array $search): ?string
    {
        $query = Str::limit(trim((string) preg_replace('/\s+/u', ' ', $search['query'])), (int) config('search.max_chars', 80), '');

        if (mb_strlen($query) < (int) config('search.min_chars', 2)) {
            return null;
        }

        $token = Str::random(32);

        $attributes = [
            'query' => $query,
            'normalized' => Str::limit(SearchEngine::fold($query), 80, ''),
            'locale' => $search['locale'],
            'source' => $search['source'],
            'token' => $token,
            'results_count' => max(0, min(65535, (int) $search['results_count'])),
            'clicked_id' => $search['clicked_id'] ?? null,
            'clicked_type' => $search['clicked_type'] ?? null,
            'clicked_position' => $search['clicked_position'] ?? null,
            'visitor_id' => $request->hasSession() ? hash('sha256', $request->session()->getId()) : null,
            'is_bot' => VisitorAgent::isBot($request->userAgent()),
            'searched_at' => now(),
        ];

        $this->later(fn () => SearchQuery::query()->create($attributes));

        return $token;
    }

    /**
     * Résultat choisi sur la page de résultats : complète la recherche du jeton, une seule
     * fois (premier choix), dans l'heure qui suit.
     */
    public function click(string $token, string $clicked, ?int $position): void
    {
        $this->later(fn () => SearchQuery::query()
            ->where('token', $token)
            ->where('source', SearchQuery::SOURCE_PAGE)
            ->whereNull('clicked_id')
            ->where('searched_at', '>=', now()->subMinutes(self::CLICK_WINDOW_MINUTES))
            ->update([
                'clicked_id' => $clicked,
                'clicked_type' => strstr($clicked, ':', true),
                'clicked_position' => $position,
            ]));
    }

    /**
     * Écriture après l'envoi de la réponse ; le suivi ne doit jamais casser la recherche.
     */
    private function later(callable $write): void
    {
        // Une seule exécution : les rappels de fin de requête restent attachés à l'application
        // (tests, workers longue durée) et seraient sinon rejoués à chaque requête suivante.
        $done = false;
        app()->terminating(function () use ($write, &$done) {
            if ($done) {
                return;
            }
            $done = true;

            try {
                $write();
            } catch (Throwable) {
                // Table absente, base indisponible : la recherche continue sans journal.
            }
        });
    }
}
