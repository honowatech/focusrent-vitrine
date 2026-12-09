<?php

return [
    'hero' => [
        'eyebrow' => 'FocusRent · Logiciel de gestion locative à Douala',
        'title' => 'Le 5 du mois, savez-vous ce qu’il reste à encaisser ?',
        'lead' => 'Un locataire vous dit qu’il a versé 50 000 FCFA. Un autre vous demande si la chambre est libre. Avec FocusRent, vous retrouvez au même endroit qui occupe chaque espace, qui a payé à temps, ce qu’il reste à encaisser et ce que vous pouvez remettre en location.',
        'audience' => 'Pour les propriétaires et les gestionnaires de chambres, studios, appartements, meublés et boutiques à Douala.',
        'cta_demo' => 'Essayer la démo sans compte',
        'cta_pricing' => 'Voir les tarifs',
    ],
    'example' => [
        'title' => 'Le point du 5 : trois portes, trois situations',
        'caption' => 'Exemple fictif dans un immeuble à Bépanda.',
        'col_space' => 'Espace',
        'col_status' => 'Situation au 5 du mois',
        'rows' => [
            [
                'space' => 'Studio B2',
                'state' => 'partial',
                'status' => 'Occupé · 50 000 FCFA encaissés sur 75 000 · 25 000 FCFA à encaisser',
            ],
            [
                'space' => 'Boutique A1',
                'state' => 'paid',
                'status' => 'Occupée · 45 000 FCFA réglés à temps',
            ],
            [
                'space' => 'Chambre C3',
                'state' => 'free',
                'status' => 'Libre · disponible à la location',
            ],
        ],
        'states' => [
            'partial' => 'Reste à encaisser',
            'paid' => 'Payé',
            'free' => 'Libre',
        ],
        'summary' => 'Voilà votre point du mois : 95 000 FCFA encaissés, 25 000 FCFA à encaisser et une chambre disponible. Vous savez quel locataire relancer et quel espace proposer au prochain appel.',
    ],
    'steps' => [
        'title' => 'Du premier bail au prochain loyer',
        'items' => [
            [
                'icon' => 'folder-open',
                'title' => 'Retrouvez le bon bail.',
                'text' => 'Quand vous devez vérifier une date ou préparer un renouvellement, vous retrouvez le contrat de l’espace concerné.',
            ],
            [
                'icon' => 'bell',
                'title' => 'Relancez sur le bon montant.',
                'text' => 'Si une partie du loyer a déjà été versée, la question est simple : combien reste-t-il à payer ? Retrouvez le solde avant de relancer.',
            ],
            [
                'icon' => 'cogs',
                'title' => 'Gardez une trace des réparations.',
                'text' => 'Une fuite signalée dans un studio ? Notez le problème et suivez l’intervention au même endroit que le reste de votre gestion.',
            ],
        ],
    ],
    'proof' => [
        'title' => 'Déjà utilisé à Douala',
        'text' => 'Odilon Pawa, chez CTN Douala, explique que FocusRent lui a simplifié le suivi de plus de 100 boutiques. Il souligne notamment l’utilité des alertes pour éviter les oublis.',
        'link' => 'Voir le témoignage',
    ],
    'faq' => [
        'title' => 'Quelques questions avant de commencer',
        'items' => [
            [
                'q' => 'Puis-je gérer des chambres et des boutiques dans le même compte ?',
                'a' => 'Oui. Une chambre, un studio, un appartement, un meublé ou une boutique compte pour un espace à louer. Vous pouvez aussi gérer plusieurs immeubles dans la même formule.',
            ],
            [
                'q' => 'Combien ça coûte ?',
                'a' => 'La formule Starter couvre jusqu’à 10 espaces à louer pour :prix_min FCFA HT par mois, après :essai d’essai gratuit.',
                'link' => 'pricing',
            ],
            [
                'q' => 'Quelle différence entre la démo et l’essai ?',
                'a' => 'La démo s’ouvre sans compte et contient des données fictives. L’essai commence après la création du compte et vous permet de travailler avec vos propres locations.',
            ],
        ],
        'pricing_link' => 'Voir le détail des formules',
    ],
    'cta' => [
        'title' => 'Ouvrez la démo avec une question en tête',
        'question' => '« Si je devais faire mon point des loyers aujourd’hui, où regarderais-je ? »',
        'button' => 'Essayer la démo sans compte',
    ],
    'ai' => [
        'heading' => 'Gestion locative à Douala (page bailleurs)',
        'summary' => 'Page dédiée aux propriétaires et gestionnaires de Douala (chambres, studios, appartements, meublés, boutiques). FocusRent montre au même endroit qui occupe chaque espace, qui a payé à temps, le solde restant à encaisser après un paiement partiel et les espaces libres à remettre en location. Il conserve aussi les baux et le suivi des réparations.',
    ],
];
