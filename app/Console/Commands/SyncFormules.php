<?php

namespace App\Console\Commands;

use App\Support\FocusRentApi;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Cache;

/**
 * Affiche les formules lues depuis l'application Focus Rent.
 *
 * Avec --refresh, vide d'abord le cache pour interroger l'application :
 * utile au déploiement, où un code de sortie 1 signale que l'API ne
 * répond pas.
 */
class SyncFormules extends Command
{
    protected $signature = 'focusrent:formules {--refresh : Vide le cache et interroge l’application}';

    protected $description = 'Affiche les formules d’abonnement lues depuis l’application Focus Rent';

    public function handle(FocusRentApi $api): int
    {
        $rafraichir = (bool) $this->option('refresh');
        $derniere = null;

        if ($rafraichir) {
            $api->oublier();
            // On met de côté la dernière réponse valide : si formules()
            // rend quelque chose, c'est alors forcément l'application
            // qui a répondu, et non le secours.
            $derniere = Cache::pull(FocusRentApi::CLE_DERNIERE);
        }

        $donnees = $api->formules();

        if ($donnees === null) {
            if (is_array($derniere)) {
                Cache::forever(FocusRentApi::CLE_DERNIERE, $derniere);
                $this->afficher($derniere);
            }

            $this->warn('API injoignable, affichage de secours');

            return $rafraichir ? self::FAILURE : self::SUCCESS;
        }

        $this->afficher($donnees);

        return self::SUCCESS;
    }

    /**
     * @param  array<string, mixed>  $donnees
     */
    private function afficher(array $donnees): void
    {
        $lignes = array_map(fn (array $formule) => [
            $formule['code'] ?? '',
            $formule['montant'] ?? '',
            $formule['contenu']['fr']['nom'] ?? '',
            ! empty($formule['mise_en_avant']) ? 'oui' : 'non',
        ], array_filter($donnees['formules'], 'is_array'));

        $this->table(['Code', 'Montant', 'Nom (fr)', 'Mise en avant'], $lignes);
    }
}
