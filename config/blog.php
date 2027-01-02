<?php

/*
|--------------------------------------------------------------------------
| Blog
|--------------------------------------------------------------------------
|
| Les articles sont des fichiers Markdown dans resources/content/blog,
| un fichier par article, nommé d'après son adresse (slug). L'en-tête
| (front matter, entre deux lignes « --- ») porte le titre SEO, la
| description, la catégorie, l'image, les points à retenir, l'appel à
| l'action (cta_title, cta_text, cta_label, cta_url, et en option un
| bouton secondaire cta_secondary_label, cta_secondary_url) et les sources. Un article dont la date « published » est
| dans le futur n'apparaît nulle part avant ce jour-là, sauf en local
| (APP_ENV=local, adresse localhost, 127.0.0.1 ou *.test) : il s'y lit avec
| un bandeau « Article programmé ». Voir Blog::showsScheduled().
|
| Images : public/images/blog/{image}.webp (1536x864),
| {image}-768.webp (cartes) et {image}-og.jpg (1200x630, partages).
|
*/

return [

    'path' => resource_path('content/blog'),

    // Langue des articles. Les autres langues affichent la liste du blog
    // dans leur interface, en signalant que les articles sont en français.
    'locale' => 'fr',

    'words_per_minute' => 200,

    'per_page' => 12,

    'categories' => [
        'gestion-locative' => [
            'fr' => [
                'name' => 'Gestion locative',
                'description' => 'Relances, quittances, choix du locataire : les bonnes pratiques pour gérer vos locations au quotidien au Cameroun.',
            ],
            'en' => [
                'name' => 'Rental management',
                'description' => 'Reminders, rent receipts, tenant screening: day-to-day rental management in Cameroon.',
            ],
        ],
        'droit-contrats' => [
            'fr' => [
                'name' => 'Droit et contrats',
                'description' => 'Bail d’habitation, avance, caution, état des lieux : ce que dit la loi camerounaise et ce qu’il faut écrire dans le contrat.',
            ],
            'en' => [
                'name' => 'Law and leases',
                'description' => 'Residential leases, advance rent, deposits: what Cameroonian law says.',
            ],
        ],
        'fiscalite' => [
            'fr' => [
                'name' => 'Fiscalité',
                'description' => 'Revenus fonciers, précompte sur loyers, enregistrement du bail : les impôts du propriétaire bailleur au Cameroun.',
            ],
            'en' => [
                'name' => 'Tax',
                'description' => 'Rental income tax, withholding, lease registration in Cameroon.',
            ],
        ],
    ],

];
