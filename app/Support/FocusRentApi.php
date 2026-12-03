<?php

namespace App\Support;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Throwable;

/**
 * Client de l'API publique de l'application Focus Rent.
 *
 * Seul endroit qui connaît l'adresse et le format de GET /api/v1/formules.
 * Ne lève jamais d'exception : une application lente ou en panne ne doit
 * pas empêcher la vitrine de s'afficher. Dans ce cas on rend la dernière
 * réponse valide connue, puis null (et Formules retombe sur les fichiers
 * de langue).
 */
class FocusRentApi
{
    public const CLE = 'focusrent.formules';

    public const CLE_DERNIERE = 'focusrent.formules.last';

    public const VERSION = 1;

    /**
     * Réponse décodée de l'API, ou null si elle n'a jamais été obtenue.
     *
     * @return array<string, mixed>|null
     */
    public function formules(): ?array
    {
        $enCache = Cache::get(self::CLE);

        if (is_array($enCache)) {
            return $enCache;
        }

        $frais = $this->interroger();

        if ($frais !== null) {
            Cache::put(self::CLE, $frais, max(1, (int) config('focusrent.formules_ttl', 600)));
            Cache::forever(self::CLE_DERNIERE, $frais);

            return $frais;
        }

        $derniere = Cache::get(self::CLE_DERNIERE);

        if (is_array($derniere)) {
            // On réessaiera dans une minute plutôt qu'à chaque page vue.
            Cache::put(self::CLE, $derniere, 60);

            return $derniere;
        }

        return null;
    }

    /**
     * Oublie la réponse en cache : le prochain appel interroge l'application.
     * La dernière réponse valide est conservée comme secours.
     */
    public function oublier(): void
    {
        Cache::forget(self::CLE);
    }

    /**
     * Interroge l'application maintenant, sans tenir compte du cache.
     *
     * @return array<string, mixed>|null
     */
    public function interroger(): ?array
    {
        $url = config('focusrent.app_url').'/api/v1/formules';

        try {
            $reponse = Http::acceptJson()
                ->timeout((float) config('focusrent.timeout', 3))
                ->connectTimeout((float) config('focusrent.timeout', 3))
                ->get($url);
        } catch (Throwable $e) {
            Log::warning('API Focus Rent injoignable', ['url' => $url, 'erreur' => $e->getMessage()]);

            return null;
        }

        if (! $reponse->successful()) {
            Log::warning('API Focus Rent en erreur', ['url' => $url, 'statut' => $reponse->status()]);

            return null;
        }

        $donnees = $reponse->json();

        if (! $this->estValide($donnees)) {
            Log::warning('API Focus Rent : réponse illisible', ['url' => $url]);

            return null;
        }

        return $donnees;
    }

    /**
     * La réponse a la forme attendue (version connue, liste de formules).
     */
    public function estValide(mixed $donnees): bool
    {
        return is_array($donnees)
            && (int) ($donnees['version'] ?? 0) === self::VERSION
            && isset($donnees['formules'])
            && is_array($donnees['formules']);
    }
}
