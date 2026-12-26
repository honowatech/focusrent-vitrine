<?php

// Page d'aperçu de l'exemple de relevé annuel (données fictives).
// Les définitions reprennent docs/RELEVE_ANNUEL.md de l'application :
// ne rien écrire ici que le relevé ne fasse pas.

return [
    'badge' => 'Exemple, données fictives',
    'title' => 'Exemple de relevé annuel des loyers',
    'lead' => 'Le relevé qu’un bailleur obtient dans Focus Rent pour une année civile : les loyers attendus, les sommes reçues et ce qui reste impayé, mois par mois puis par local et par bail. L’agence, les locataires et les montants sont inventés ; les fichiers ont été produits par l’application elle-même.',
    'facts' => [
        'agency' => 'Agence',
        'as_at' => 'Arrêté au',
        'currency' => 'Montants en',
    ],
    'downloads' => [
        'title' => 'Les deux fichiers d’exemple',
        'pdf' => 'Télécharger le PDF',
        'pdf_hint' => 'À imprimer ou à remettre à votre comptable',
        'csv' => 'Télécharger le CSV',
        'csv_hint' => 'Pour Excel ou un autre tableur',
        'note' => 'Exemple : données fictives. Le CSV s’ouvre dans Excel en français : séparateur « ; », accents conservés, montants en nombres entiers.',
    ],
    'summary' => [
        'attendu' => 'Loyers attendus',
        'recu' => 'Loyers reçus',
        'impaye' => 'Impayé au 31 décembre',
        'net' => 'Net encaissé',
    ],
    'monthly' => [
        'title' => 'Mois par mois',
        'month' => 'Mois',
        'total' => 'Total :annee',
    ],
    'leases' => [
        'title' => 'Par local et par bail',
        'unit' => 'Local',
        'tenant' => 'Locataire et bail',
        'since' => 'depuis le :date',
        'from_to' => 'du :debut au :fin',
        'subtotal' => 'Total :local',
    ],
    'columns' => [
        'attendu' => 'Attendu',
        'recu' => 'Reçu',
        'ecart' => 'Écart',
        'impaye' => 'Impayé',
        'net' => 'Net encaissé',
    ],
    'scroll' => 'Faites glisser le tableau pour voir toutes les colonnes.',
    'precompte' => 'Le précompte retenu par un locataire entreprise (:montant :devise sur l’année dans cet exemple) est déduit du net encaissé.',
    'definitions' => [
        'title' => 'Comment lire le relevé',
        'items' => [
            ['term' => 'Attendu', 'text' => 'Les échéances des baux tombées dans le mois, au loyer en vigueur ce jour-là. Un bail commencé en cours d’année ne compte qu’à partir de son début ; un bail résilié ne doit plus rien après sa fin.'],
            ['term' => 'Reçu', 'text' => 'L’argent entré dans le mois, quel que soit le loyer qu’il règle : un loyer d’octobre payé le 4 novembre compte en novembre. L’avance versée à la signature compte au mois de la signature, ou de l’entrée dans les lieux si celle-ci vient avant. La caution n’y figure pas.'],
            ['term' => 'Écart', 'text' => 'Attendu moins reçu, sur le même mois. Il est négatif quand on a reçu plus que l’échéance : avance, rattrapage d’un retard.'],
            ['term' => 'Impayé', 'text' => 'Ce qui reste dû sur les échéances de la période à la date d’arrêté. Un loyer payé en retard creuse l’écart du mois, mais n’est plus un impayé une fois réglé.'],
            ['term' => 'Net encaissé', 'text' => 'Le reçu, moins le précompte retenu par un locataire entreprise, plus la TVA et les pénalités de retard s’il y en a.'],
        ],
        'limit' => 'Charges, dépenses et impôts n’y figurent pas : c’est un relevé de vos loyers, pas une déclaration. Il vous donne les chiffres à reporter sur la vôtre.',
    ],
    'app' => [
        'title' => 'Dans Focus Rent',
        'text' => 'Menu Finances › Relevé annuel : choisissez l’année, lisez le relevé à l’écran, puis exportez-le en PDF ou en CSV. Le calcul part des paiements que vous enregistrez au fil de l’année.',
    ],
    'cta' => [
        'title' => 'Vos propres chiffres, prêts en janvier',
        'text' => 'Enregistrez vos paiements dans Focus Rent pendant l’année : le relevé se construit tout seul.',
        'button' => 'Essayer Focus Rent gratuitement',
        'article' => 'Lire notre guide des impôts sur les loyers',
    ],
];
