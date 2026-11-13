<?php

return [
    'open' => 'Search',
    'open_hint' => 'Search the site (Ctrl+K)',
    'field' => 'Search a feature, a question…',
    'title' => 'Search the site',
    'label' => 'Search',
    'placeholder' => 'Feature, plan, question…',
    'close' => 'Close search',
    'clear' => 'Clear',
    'results' => 'Search results',

    'groups' => [
        'feature' => 'Features',
        'plan' => 'Plans',
        'faq' => 'Frequently asked questions',
        'page' => 'Pages',
    ],

    'initial' => [
        'recent' => 'Recent searches',
        'clear_recent' => 'Clear history',
        'features' => 'Features',
        'popular' => 'Most viewed',
    ],

    'status' => [
        'min' => 'Type at least 2 characters.',
        'loading' => 'Loading search…',
        'none' => 'No results.',
        'one' => '1 result.',
        'many' => ':count results.',
        'error' => 'Search is temporarily unavailable.',
    ],

    'empty' => [
        'title' => 'No results for “:query”',
        'lead' => 'Try another word (“rent”, “lease”, “Mobile Money”…), or ask us directly:',
        'contact' => 'Contact us',
        'demo' => 'Request a demo',
    ],

    'error' => [
        'title' => 'Search is not responding',
        'lead' => 'Check your connection and try again, or open the search page.',
        'retry' => 'Try again',
    ],

    'see_all' => 'See all results for “:query”',

    // Results page (/en/search): no-JavaScript fallback and “all results”.
    'page' => [
        'kicker' => 'Search',
        'title' => 'Search the site',
        'title_results' => 'Results for “:query”',
        'description' => 'Search for a feature, a plan or an answer on the Focus Rent website.',
        'lead' => 'Features, plans, frequently asked questions and site pages.',
        'submit' => 'Search',
        'all' => 'All',
        'count' => '{0} No results|{1} 1 result|[2,*] :count results',
        'see_group' => '{1} See the result|[2,*] See all :count results',
        'back' => 'All results',
        'min' => 'Type at least :min characters to search.',
        'start' => 'Where to start?',
    ],

    'keys' => [
        'navigate' => 'navigate',
        'open' => 'open',
        'close' => 'close',
    ],
];
