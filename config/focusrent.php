<?php

/*
|--------------------------------------------------------------------------
| Liaison avec l'application Focus Rent
|--------------------------------------------------------------------------
|
| La vitrine affiche les formules telles que l'exploitant les règle dans
| l'application (GET {app_url}/api/v1/formules) et renvoie le visiteur
| vers la souscription de l'application. Voir docs/INTEGRATION_APP.md.
|
*/

return [

    // Adresse de l'application, sans barre finale.
    'app_url' => rtrim((string) env('FOCUSRENT_APP_URL', 'https://location.focusrent.cm'), '/'),

    // Durée, en secondes, pendant laquelle la réponse de l'API est réutilisée.
    'formules_ttl' => (int) env('FOCUSRENT_FORMULES_TTL', 600),

    // Délai maximal d'un appel à l'API, en secondes : au-delà, la page
    // s'affiche avec la dernière réponse connue.
    'timeout' => (float) env('FOCUSRENT_TIMEOUT', 3),

    // Essai gratuit annoncé si l'application n'a jamais répondu (décision
    // du 03/12/2026 : un mois pour tous).
    'essai_jours' => (int) env('FOCUSRENT_ESSAI_JOURS', 30),

    // Secret partagé avec l'application pour signer le webhook
    // « formules modifiées » (VITRINE_WEBHOOK_SECRET côté application).
    'webhook_secret' => env('FOCUSRENT_WEBHOOK_SECRET'),

    // Écart toléré, en secondes, entre l'horodatage du webhook et l'heure locale.
    'webhook_tolerance' => 300,

];
