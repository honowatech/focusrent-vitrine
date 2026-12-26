<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Date de dernière modification de chaque page (balise <lastmod>)
    |--------------------------------------------------------------------------
    |
    | Date (AAAA-MM-JJ) de la dernière modification réelle du contenu de la page,
    | pour toutes ses langues. Google et Bing ne se fient à <lastmod> que s'il
    | change quand le contenu change, et seulement dans ce cas : un déploiement,
    | un changement de menu ou de pied de page ne doit pas la faire bouger.
    |
    | À mettre à jour à la main, dans le même commit que le changement de texte
    | de la page (vue, fichier de langue, title ou meta).
    |
    | Valeurs de départ : date du dernier commit qui a touché la vue ou le
    | fichier de langue propre à la page (historique Git au 2026-12-17).
    |
    */

    'lastmod' => [
        'index' => '2026-12-26',
        'pricing' => '2026-12-03',
        'about' => '2026-11-13',
        'faq' => '2026-12-02',
        'contact' => '2026-09-25',
        'privacy' => '2026-09-25',
        'terms' => '2026-12-03',
        'releve' => '2026-12-26',
    ],

];
