<?php

return [
    'hero' => [
        'title_before' => 'Who paid',
        'title_highlight' => 'on time',
        'title_after' => ', how much is left to collect and which spaces are free?',
        'subtitle' => 'Manage your rooms, studios, apartments, furnished rentals and shops in one place.',
        'cta' => 'Try the demo, no account needed',
    ],
    'why' => [
        'title' => 'Why choose Focus Rent?',
        'items' => [
            [
                'icon' => 'bolt',
                'title' => 'Fully digital',
                'text' => 'Manage every property from one intuitive interface, with automatic alerts for rent and due dates.',
            ],
            [
                'icon' => 'mobile-alt',
                'title' => 'Mobile-ready',
                'text' => 'Work from anywhere on your phone. Never miss an important date.',
            ],
            [
                'icon' => 'users',
                'title' => 'Responsive support',
                'text' => '7 days a week, a real person is available for professional, human support.',
            ],
        ],
    ],
    'features' => [
        'title' => 'Core features',
        'cta' => 'See pricing',
        'items' => [
            [
                'icon' => 'university',
                'title' => 'Lease management',
                'text' => 'Create, store and archive leases, renewals, receipts and automated notices.',
            ],
            [
                'icon' => 'calendar-check',
                'title' => 'Alerts and reminders',
                'text' => 'Automatic notices for late rent. Manual follow-up whenever you need it.',
            ],
            [
                'icon' => 'chart-line',
                'title' => 'Dashboards and annual statement',
                'text' => 'Steer your portfolio with detailed dashboards and an annual statement of rent expected, received and owed, by month and by unit, exportable as PDF and CSV.',
                'link' => 'releve',
                'link_label' => 'See a sample annual statement',
            ],
            [
                'icon' => 'sync-alt',
                'title' => 'Transaction tracking',
                'text' => 'Every payment is recorded permanently, giving you long-term visibility.',
            ],
            [
                'icon' => 'comments',
                'title' => 'Easy communication',
                'text' => 'Text your tenants at any time to inform them or follow up.',
            ],
            [
                'icon' => 'cogs',
                'title' => 'Maintenance and jobs',
                'text' => 'Log every reported issue, your contractors and their interventions.',
            ],
        ],
    ],
    'gallery' => [
        'title' => 'See Focus Rent in pictures',
        'demo' => 'Demo',
        'prev' => 'Previous slide',
        'next' => 'Next slide',
        'slides' => [
            ['src' => 'images/all_stats.webp', 'alt' => 'Focus Rent dashboard'],
            ['src' => 'images/daily_stats.webp', 'alt' => 'Focus Rent daily statistics'],
            ['src' => 'images/settings.webp', 'alt' => 'Focus Rent settings'],
        ],
    ],
    'pricing' => [
        'title' => 'Flexible plans',
        'subtitle' => 'A clear offer for every manager, from small landlords to larger investors.',
        'period' => '/month',
        'currency' => 'XAF',
        'note' => 'More than 120 rental spaces? Contact us to talk it over',
        'note_whatsapp' => 'Hello, I have more than 120 rental spaces',
        'trial' => ':duree free trial, then pay with Orange Money or MTN Mobile Money. No commitment.',
        'trial_months' => ':count month|:count months',
        'trial_days' => ':count day|:count days',
        'or' => 'or',
        'choose' => 'Choose :name',
        // Formules de SECOURS : la vitrine affiche celles de l'application
        // (App\Support\Formules). Celles-ci ne servent que si l'application
        // n'a jamais répondu. Indexées par le code partagé avec l'application.
        'plans' => [
            'starter' => [
                'name' => 'Starter',
                'price_value' => 10000,
                'icon' => 'home',
                'units' => '1 to 10 rental spaces',
                'users_icon' => 'user',
                'users' => '1 user',
                'highlighted' => true,
                'features' => [
                    ['icon' => 'folder-open', 'text' => 'Lease management'],
                    ['icon' => 'bell', 'text' => 'Dashboards'],
                    ['icon' => 'file-invoice', 'text' => 'Rent tracking and automatic reminders'],
                    ['icon' => 'file-invoice', 'text' => 'Maintenance and jobs'],
                    ['icon' => 'message', 'text' => 'Email and WhatsApp support'],
                ],
            ],
            'business' => [
                'name' => 'Business',
                'price_value' => 28000,
                'icon' => 'home',
                'units' => 'Up to 50 rental spaces',
                'users_icon' => 'users',
                'users' => 'Multiple users',
                'highlighted' => false,
                'features' => [
                    ['icon' => 'folder-open', 'text' => 'Lease management'],
                    ['icon' => 'bell', 'text' => 'Dashboards'],
                    ['icon' => 'file-invoice', 'text' => 'Rent tracking and automatic reminders'],
                    ['icon' => 'file-invoice', 'text' => 'Maintenance and jobs'],
                    ['icon' => 'message', 'text' => 'Email and WhatsApp support'],
                ],
            ],
            'premium' => [
                'name' => 'Premium',
                'price_value' => 59000,
                'icon' => 'building',
                'units' => 'Up to 120 rental spaces',
                'users_icon' => 'users',
                'users' => 'Multiple users',
                'highlighted' => false,
                'features' => [
                    ['icon' => 'folder-open', 'text' => 'Lease management'],
                    ['icon' => 'bell', 'text' => 'Dashboards'],
                    ['icon' => 'file-invoice', 'text' => 'Rent tracking and automatic reminders'],
                    ['icon' => 'file-invoice', 'text' => 'Maintenance and jobs'],
                    ['icon' => 'message', 'text' => 'Email and WhatsApp support'],
                ],
            ],
        ],
    ],
    'testimonials' => [
        'title' => 'Trusted by property managers',
        'items' => [
            [
                'quote' => 'Focus Rent simplified the management of our 100+ shops in Douala. The alerts are a real plus. Nothing falls through the cracks.',
                'author' => 'Odilon Pawa, @CTN Douala',
            ],
            [
                'quote' => 'I manage my units in Yaoundé from Germany. Simple and effective — exactly what I needed.',
                'author' => 'Adèle Mfonfou, Berlin / Yaoundé',
            ],
            [
                'quote' => 'Excellent for my agency: automatic reminders, SMS to tenants, quick summaries for my accounts.',
                'author' => 'Abdoul Nji., professional manager',
            ],
        ],
    ],
];
