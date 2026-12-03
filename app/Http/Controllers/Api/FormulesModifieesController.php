<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Support\FocusRentApi;
use App\Support\Formules;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Log;
use Throwable;

/**
 * Webhook « formules modifiées » émis par l'application Focus Rent.
 *
 * L'application signe chaque appel : signature = HMAC-SHA256 de
 * « horodatage.corps_brut » avec le secret partagé, envoyée dans
 * X-FocusRent-Signature (« sha256=<hex> ») avec X-FocusRent-Timestamp.
 * Le contenu du corps n'est pas utilisé : l'appel signifie seulement
 * « relis les formules ». On vide le cache, on le réchauffe et on
 * reconstruit l'index de recherche (qui contient les formules).
 *
 * Le secret et la signature ne sont jamais journalisés.
 */
class FormulesModifieesController extends Controller
{
    public function __invoke(Request $request, FocusRentApi $api): Response
    {
        $secret = (string) config('focusrent.webhook_secret');

        // Sans secret configuré, le webhook est désactivé.
        if ($secret === '') {
            return response('', 503);
        }

        if (! $this->horodatageValide($request->header('X-FocusRent-Timestamp'))) {
            Log::notice('Webhook formules : horodatage absent ou périmé', ['ip' => $request->ip()]);

            return response('', 401);
        }

        if (! $this->signatureValide($request, $secret)) {
            Log::notice('Webhook formules : signature invalide', ['ip' => $request->ip()]);

            return response('', 401);
        }

        $api->oublier();
        Formules::reinitialiser();

        /*
         * On répond 204 tout de suite, SANS rappeler l'application ici :
         * elle envoie ce webhook pendant l'enregistrement de la formule et
         * attend notre réponse. La rappeler maintenant, c'est risquer
         * qu'elle soit encore occupée (un seul processus, transaction pas
         * encore validée) : l'appel échouait au bout du délai et la
         * vitrine gardait l'ancienne version 60 s (constaté le 03/12/2026).
         *
         * Le prochain visiteur relira l'API. L'index de recherche, qui cite
         * les prix, est reconstruit après l'envoi de la réponse.
         */
        app()->terminating(function () {
            try {
                Artisan::call('search:index');
            } catch (Throwable $e) {
                Log::warning('Webhook formules : échec de la reconstruction de l\'index de recherche', [
                    'erreur' => $e->getMessage(),
                ]);
            }
        });

        return response('', 204);
    }

    /**
     * Horodatage présent, numérique et assez proche de l'heure locale
     * (contre le rejeu d'un appel intercepté).
     */
    private function horodatageValide(?string $horodatage): bool
    {
        if ($horodatage === null || ! ctype_digit($horodatage)) {
            return false;
        }

        $tolerance = (int) config('focusrent.webhook_tolerance', 300);

        return abs(time() - (int) $horodatage) <= $tolerance;
    }

    /**
     * Signature « sha256=<hex> » conforme au corps brut, comparée en temps constant.
     */
    private function signatureValide(Request $request, string $secret): bool
    {
        $signature = (string) $request->header('X-FocusRent-Signature', '');

        if (! str_starts_with($signature, 'sha256=')) {
            return false;
        }

        $attendue = hash_hmac(
            'sha256',
            $request->header('X-FocusRent-Timestamp').'.'.$request->getContent(),
            $secret
        );

        return hash_equals($attendue, substr($signature, 7));
    }
}
