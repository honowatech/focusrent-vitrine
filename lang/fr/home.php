<?php

return [
    'hero' => [
        'title_before' => 'Qui a payé',
        'title_highlight' => 'à temps',
        'title_after' => ', combien il reste à encaisser et quels espaces sont libres ?',
        'subtitle' => 'Gérez vos chambres, studios, appartements, meublés et boutiques au même endroit.',
        'cta' => 'Essayer la démo sans compte',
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
                'icon' => 'university',
                'title' => 'Gestion de contrats',
                'text' => 'Créez, stockez et archivez vos baux, renouvellements, quittances et notifications automatisées.',
            ],
            [
                'icon' => 'calendar-check',
                'title' => 'Alertes et relances',
                'text' => 'Notifications automatiques pour loyers en retard. Relance manuelle à volonté.',
            ],
            [
                'icon' => 'chart-line',
                'title' => 'Tableaux de bord et relevé annuel',
                'text' => 'Pilotez votre patrimoine avec des tableaux de bord détaillés et un relevé annuel des loyers attendus, reçus et impayés, par mois et par local, exportable en PDF et en CSV.',
                'link' => 'releve',
                'link_label' => 'Voir un exemple de relevé annuel',
            ],
            [
                'icon' => 'sync-alt',
                'title' => 'Suivi des transactions',
                'text' => 'Chaque paiement effectué est enregistré de façon définitive, pour une visibilité sur le long terme.',
            ],
            [
                'icon' => 'comments',
                'title' => 'Communication facile',
                'text' => 'Envoyez des SMS à vos locataires à tout moment, pour informer ou relancer.',
            ],
            [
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
        'trial' => ':duree d’essai gratuit, puis paiement par Orange Money ou MTN Mobile Money. Sans engagement.',
        'trial_months' => ':count mois|:count mois',
        'trial_days' => ':count jour|:count jours',
        'or' => 'ou',
        'choose' => 'Choisir :name',
        // Formules de SECOURS : la vitrine affiche celles de l'application
        // (App\Support\Formules). Celles-ci ne servent que si l'application
        // n'a jamais répondu. Indexées par le code partagé avec l'application.
        'plans' => [
            'starter' => [
                'name' => 'Starter',
                'price_value' => 10000,
                'icon' => 'home',
                'units' => '1 à 10 espaces à louer',
                'users_icon' => 'user',
                'users' => '01 seul utilisateur',
                'highlighted' => true,
                'features' => [
                    ['icon' => 'folder-open', 'text' => 'Gestion des contrats de bail'],
                    ['icon' => 'bell', 'text' => 'Tableaux de bord'],
                    ['icon' => 'file-invoice', 'text' => 'Suivi des loyers et relances automatiques'],
                    ['icon' => 'file-invoice', 'text' => 'Maintenance et interventions'],
                    ['icon' => 'message', 'text' => 'Support e-mail et WhatsApp'],
                ],
            ],
            'business' => [
                'name' => 'Business',
                'price_value' => 28000,
                'icon' => 'home',
                'units' => 'Jusqu’à 50 espaces à louer',
                'users_icon' => 'users',
                'users' => 'Multi-utilisateurs',
                'highlighted' => false,
                'features' => [
                    ['icon' => 'folder-open', 'text' => 'Gestion des contrats de bail'],
                    ['icon' => 'bell', 'text' => 'Tableaux de bord'],
                    ['icon' => 'file-invoice', 'text' => 'Suivi des loyers et relances automatiques'],
                    ['icon' => 'file-invoice', 'text' => 'Maintenance et interventions'],
                    ['icon' => 'message', 'text' => 'Support e-mail et WhatsApp'],
                ],
            ],
            'premium' => [
                'name' => 'Premium',
                'price_value' => 59000,
                'icon' => 'building',
                'units' => 'Jusqu’à 120 espaces à louer',
                'users_icon' => 'users',
                'users' => 'Multi-utilisateurs',
                'highlighted' => false,
                'features' => [
                    ['icon' => 'folder-open', 'text' => 'Gestion des contrats de bail'],
                    ['icon' => 'bell', 'text' => 'Tableaux de bord'],
                    ['icon' => 'file-invoice', 'text' => 'Suivi des loyers et relances automatiques'],
                    ['icon' => 'file-invoice', 'text' => 'Maintenance et interventions'],
                    ['icon' => 'message', 'text' => 'Support e-mail et WhatsApp'],
                ],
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
