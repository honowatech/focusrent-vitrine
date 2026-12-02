<?php

/*
|--------------------------------------------------------------------------
| Recherche publique
|--------------------------------------------------------------------------
|
| Partagé par la palette (resources/js/search.js, via components/search.blade.php)
| et la page de résultats serveur (App\Support\SearchEngine) : les deux
| cherchent de la même façon, avec ou sans JavaScript.
|
| Les termes sont comparés sans accents ni majuscules, mot entier : chaque
| terme d'un groupe de synonymes élargit la recherche aux autres.
|
*/

return [

    'min_chars' => 2,

    'max_chars' => 80,

    // Résultats par groupe : palette, puis page de résultats (tous si l'on filtre un groupe).
    'per_group' => 5,
    'per_group_page' => 8,

    // Ordre d'affichage des groupes : fonctionnalités, formules, questions, pages.
    'groups' => ['feature', 'plan', 'faq', 'page'],

    // Slug de la page de résultats, par langue (/recherche, /en/search).
    'slugs' => [
        'fr' => 'recherche',
        'en' => 'search',
    ],

    // Pondération des champs : intitulé (section ou titre) > extrait > titre de page et catégorie > corps.
    'boost' => [
        'label' => 5,
        'title' => 1.5,
        'excerpt' => 2,
        'domain' => 1.5,
        'body' => 1,
    ],

    // Un mot de la requête qui existe tel quel dans l'index (« loyer ») est un mot complet :
    // ses prolongements (« loyers » mis à part, « loyerimmo ») restent trouvés, mais loin derrière.
    // Un mot plus court, ou absent de l'index (« contr »), garde le préfixe plein : il est en cours de frappe.
    'known_word' => [
        'min_chars' => 4,
        'prefix_weight' => 0.25,
    ],

    // Métier de la gestion locative, en français et en anglais (sans accents).
    'synonyms' => [
        ['prix', 'tarif', 'tarifs', 'cout', 'abonnement', 'formule', 'price', 'pricing', 'cost', 'subscription', 'plan'],
        ['bail', 'baux', 'contrat', 'contrats', 'lease', 'leases', 'contract'],
        ['quittance', 'quittances', 'receipt', 'receipts'],
        ['mobile money', 'momo', 'orange money', 'mtn', 'paiement', 'payment'],
        ['sms', 'texto', 'textos', 'text message'],
        ['relance', 'relances', 'rappel', 'reminder', 'reminders', 'follow up'],
        ['logement', 'logements', 'espace', 'espaces', 'space', 'spaces', 'appartement', 'maison', 'unite', 'immeuble', 'unit', 'units', 'apartment', 'building'],
        ['locataire', 'locataires', 'tenant', 'tenants'],
        ['proprietaire', 'bailleur', 'landlord', 'owner'],
        ['demo', 'essai', 'trial'],
        ['maintenance', 'intervention', 'interventions', 'reparation', 'repair'],
        ['tableau de bord', 'tableaux de bord', 'dashboard', 'dashboards', 'statistiques', 'rapport', 'rapports'],
        ['donnees personnelles', 'confidentialite', 'privacy', 'rgpd', 'gdpr'],
    ],

    // Nom de la marque, présent dans presque chaque texte : retiré des champs cherchables
    // (pas de l'affichage), sinon « rent » trouverait toutes les pages au lieu des loyers.
    'ignored_phrases' => ['focus rent', 'focusrent'],

    'stop_words' => [
        'le', 'la', 'les', 'un', 'une', 'des', 'de', 'du', 'et', 'ou', 'en', 'au', 'aux', 'pour', 'par', 'sur', 'avec', 'dans', 'que', 'qui', 'est',
        'ce', 'ces', 'se', 'sa', 'son', 'ses', 'vos', 'votre', 'nos', 'notre', 'il', 'on', 'ne', 'pas', 'plus',
        'the', 'of', 'and', 'or', 'to', 'in', 'for', 'on', 'with', 'is', 'an', 'at', 'your', 'our', 'it', 'by', 'be', 'are',
    ],

];
