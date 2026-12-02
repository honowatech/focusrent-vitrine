<?php

return [
    'hero' => [
        'title_before' => 'Qui a payé',
        'title_highlight' => 'à temps',
        'title_after' => ', combien il reste à encaisser et quels espaces sont libres ?',
        'subtitle' => 'Gérez vos chambres, studios, appartements, meublés et boutiques au même endroit.',
        'cta' => 'Voir la démo',
    ],
    'why' => [
        'title' => 'Pourquoi choisir Focus Rent ?',
        'items' => [
            [
                'icon' => 'bolt',
                'title' => '100 % digitale',
                'text' => 'Gérez tous vos biens depuis une interface unique et intuitive, avec alertes automatiques pour loyers et échéances.',
            ],
            [
                'icon' => 'mobile-alt',
                'title' => 'Compatibilité mobile',
                'text' => 'Travaillez de n’importe où depuis votre téléphone. Ne manquez plus une date importante.',
            ],
            [
                'icon' => 'users',
                'title' => 'Support réactif',
                'text' => '7 j/7, un agent est disponible pour un accompagnement humain et professionnel.',
            ],
        ],
    ],
    'features' => [
        'title' => 'Fonctionnalités principales',
        'cta' => 'Découvrir les tarifs',
        'items' => [
            [
                'slug' => 'contrats',
                'icon' => 'university',
                'title' => 'Gestion de contrats',
                'text' => 'Créez, stockez et archivez vos baux, renouvellements, quittances et notifications automatisées.',
            ],
            [
                'slug' => 'alertes',
                'icon' => 'calendar-check',
                'title' => 'Alertes et relances',
                'text' => 'Notifications automatiques pour loyers en retard. Relance manuelle à volonté.',
            ],
            [
                'slug' => 'tableaux-de-bord',
                'icon' => 'chart-line',
                'title' => 'Tableaux de bord en temps réel',
                'text' => 'Pilotez votre patrimoine immobilier grâce à des dashboards détaillés et des rapports personnalisés.',
            ],
            [
                'slug' => 'transactions',
                'icon' => 'sync-alt',
                'title' => 'Suivi des transactions',
                'text' => 'Chaque paiement effectué est enregistré de façon définitive, pour une visibilité sur le long terme.',
            ],
            [
                'slug' => 'communication',
                'icon' => 'comments',
                'title' => 'Communication facile',
                'text' => 'Envoyez des SMS à vos locataires à tout moment, pour informer ou relancer.',
            ],
            [
                'slug' => 'maintenance',
                'icon' => 'cogs',
                'title' => 'Maintenance et interventions',
                'text' => 'Enregistrez chaque problème signalé, vos prestataires et leurs interventions.',
            ],
        ],
    ],
    'gallery' => [
        'title' => 'Découvrez Focus Rent en images',
        'demo' => 'Démo',
        'prev' => 'Image précédente',
        'next' => 'Image suivante',
        'slides' => [
            ['src' => 'images/all_stats.webp', 'alt' => 'Tableau de bord Focus Rent'],
            ['src' => 'images/daily_stats.webp', 'alt' => 'Statistiques quotidiennes Focus Rent'],
            ['src' => 'images/settings.webp', 'alt' => 'Paramètres Focus Rent'],
        ],
    ],
    'pricing' => [
        'title' => 'Nos formules flexibles',
        'subtitle' => 'Une offre claire et adaptée à chaque gestionnaire, petit ou grand investisseur.',
        'period' => '/mois',
        'currency' => 'FCFA',
        'note' => 'Plus de 120 espaces à louer ? Contactez-nous pour en discuter',
        'note_whatsapp' => 'Bonjour, j’ai plus de 120 espaces à louer',
        'choose' => 'Choisir :name',
        'plans' => [
            [
                'name' => 'Starter',
                'price' => '10 000',
                'price_value' => '10000',
                'icon' => 'home',
                'units' => '1 à 10 espaces à louer',
                'users' => '01 seul utilisateur',
                'multi_users' => false,
                'features' => [
                    'Gestion des contrats de bail',
                    'Tableaux de bord',
                    'Suivi des loyers et relances automatiques',
                    'Maintenance et interventions',
                    'Support e-mail et WhatsApp',
                ],
                'whatsapp' => 'Bonjour ! Je viens du site Focus Rent et je souhaite souscrire à la formule Starter.',
            ],
            [
                'name' => 'Business',
                'price' => '28 000',
                'price_value' => '28000',
                'icon' => 'home',
                'units' => 'Jusqu’à 50 espaces à louer',
                'users' => 'Multi-utilisateurs',
                'multi_users' => true,
                'features' => [
                    'Gestion des contrats de bail',
                    'Tableaux de bord',
                    'Suivi des loyers et relances automatiques',
                    'Maintenance et interventions',
                    'Support e-mail et WhatsApp',
                ],
                'whatsapp' => 'Bonjour ! Je viens du site Focus Rent et je souhaite souscrire à la formule Business.',
            ],
            [
                'name' => 'Premium',
                'price' => '59 000',
                'price_value' => '59000',
                'icon' => 'building',
                'units' => 'Jusqu’à 120 espaces à louer',
                'users' => 'Multi-utilisateurs',
                'multi_users' => true,
                'features' => [
                    'Gestion des contrats de bail',
                    'Tableaux de bord',
                    'Suivi des loyers et relances automatiques',
                    'Maintenance et interventions',
                    'Support e-mail et WhatsApp',
                ],
                'whatsapp' => 'Bonjour ! Je viens du site Focus Rent et je souhaite souscrire à la formule Premium.',
            ],
        ],
    ],
    'testimonials' => [
        'title' => 'Ils nous font confiance',
        'items' => [
            [
                'quote' => 'Focus Rent nous a permis de simplifier la gestion de nos +100 boutiques à Douala. Les alertes sont un vrai plus. Plus aucun oubli possible.',
                'author' => 'Odilon Pawa, @CTN Douala',
            ],
            [
                'quote' => 'Je gère mes logements à Yaoundé depuis l’Allemagne. Simplicité et efficacité, tout ce qu’il me fallait !',
                'author' => 'Adèle Mfonfou, Berlin / Yaoundé',
            ],
            [
                'quote' => 'Excellent pour mon agence : relances automatiques, envoi de SMS aux locataires, synthèses rapides pour ma comptabilité.',
                'author' => 'Abdoul Nji., Gestionnaire pro',
            ],
        ],
    ],
];
