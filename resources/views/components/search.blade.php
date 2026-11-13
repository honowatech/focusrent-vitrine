{{--
    Palette de recherche (resources/js/search.js) : <dialog> natif ouvert par la loupe du header,
    le champ du menu mobile, Ctrl+K / Cmd+K ou « / ». L'index JSON de la langue
    (php artisan search:index) et MiniSearch ne sont chargés qu'à la première ouverture.
--}}
@php
    $locale = app()->getLocale();
    $indexFile = \App\Support\SearchIndex::path($locale);
    $indexUrl = asset('search/'.$locale.'.json').(is_file($indexFile) ? '?v='.filemtime($indexFile) : '');
    $i18n = [
        'groups' => __('search.groups'),
        'status' => __('search.status'),
        'empty' => __('search.empty.title'),
        'recent' => __('search.initial.recent'),
        'see_all' => __('search.see_all'),
    ];
    // Règles partagées avec la page de résultats (config/search.php) ; synonymes en « a|b|c ».
    $rules = \Illuminate\Support\Arr::only(config('search'), ['min_chars', 'per_group', 'groups', 'boost', 'stop_words', 'known_word', 'ignored_phrases']);
    $rules['synonyms'] = array_map(fn (array $group) => implode('|', $group), config('search.synonyms'));
    $faq = collect(__('faq.items'))->keyBy('slug');
    $popular = [
        ['href' => locale_route('pricing'), 'icon' => 'file-invoice', 'title' => __('seo.pricing.nav'), 'text' => __('pricing.plans_title')],
        ['href' => locale_route('faq').'#mobile-money', 'icon' => 'question-circle', 'title' => $faq['mobile-money']['q'] ?? '', 'text' => __('seo.faq.nav')],
        ['href' => locale_route('faq').'#demarrer', 'icon' => 'question-circle', 'title' => $faq['demarrer']['q'] ?? '', 'text' => __('seo.faq.nav')],
        ['href' => locale_route('contact'), 'icon' => 'envelope', 'title' => __('about.cta.demo'), 'text' => __('seo.contact.nav')],
    ];
    $templates = collect(__('home.features.items'))->pluck('icon')
        ->merge(collect(__('home.pricing.plans'))->pluck('icon'))
        ->unique();
@endphp
<dialog id="site-search" class="search-dialog" aria-labelledby="site-search-title"
        data-search-index="{{ $indexUrl }}" data-search-locale="{{ $locale }}" data-search-i18n="{{ json_encode($i18n, JSON_UNESCAPED_UNICODE) }}"
        data-search-rules="{{ json_encode($rules, JSON_UNESCAPED_UNICODE) }}" data-search-page="{{ locale_route('search') }}" data-search-track="{{ route('search.track', [], false) }}">
    <div class="search-panel">
        <h2 id="site-search-title" class="sr-only">{{ __('search.title') }}</h2>

        {{-- Entrée sans résultat actif : la page de résultats (même recherche, côté serveur). --}}
        <form class="search-head" method="get" action="{{ locale_route('search') }}" role="search" data-search-form>
            <span class="search-head-icon" aria-hidden="true">
                <x-icon name="magnifying-glass" />
            </span>
            <label for="site-search-input" class="sr-only">{{ __('search.label') }}</label>
            <input id="site-search-input" type="text" name="q" class="search-input" placeholder="{{ __('search.placeholder') }}"
                   role="combobox" aria-expanded="true" aria-controls="site-search-list" aria-autocomplete="list"
                   autocomplete="off" autocapitalize="off" spellcheck="false" enterkeyhint="search" maxlength="{{ config('search.max_chars', 80) }}">
            <button type="button" class="search-clear" data-search-clear hidden>
                <span>{{ __('search.clear') }}</span>
            </button>
            <button type="button" class="search-close" data-search-close aria-label="{{ __('search.close') }}">
                <kbd class="search-close-kbd">Esc</kbd>
                <x-icon name="xmark" class="search-close-icon" />
            </button>
        </form>

        <div class="search-body" data-search-body>
            <div id="site-search-list" role="listbox" aria-label="{{ __('search.results') }}">
                <div data-search-initial>
                    <div role="group" aria-labelledby="search-group-recent" class="search-group" data-search-recent hidden>
                        <div class="search-group-label" id="search-group-recent">
                            <span>{{ __('search.initial.recent') }}</span>
                            <button type="button" class="search-group-action" data-search-clear-recent tabindex="-1">{{ __('search.initial.clear_recent') }}</button>
                        </div>
                        <div data-search-recent-list></div>
                    </div>

                    <div role="group" aria-labelledby="search-group-features" class="search-group">
                        <div class="search-group-label" id="search-group-features"><span>{{ __('search.initial.features') }}</span></div>
                        <div class="search-grid">
                            @foreach (__('home.features.items') as $item)
                                <a href="{{ locale_route('index') }}#{{ $item['slug'] }}" id="search-feature-{{ $item['slug'] }}" role="option" aria-selected="false" tabindex="-1" class="search-option search-option-compact">
                                    <span class="search-option-icon"><x-icon :name="$item['icon']" /></span>
                                    <span class="search-option-text">
                                        <span class="search-option-title">{{ $item['title'] }}</span>
                                    </span>
                                </a>
                            @endforeach
                        </div>
                    </div>

                    <div role="group" aria-labelledby="search-group-popular" class="search-group">
                        <div class="search-group-label" id="search-group-popular"><span>{{ __('search.initial.popular') }}</span></div>
                        @foreach ($popular as $item)
                            <a href="{{ $item['href'] }}" id="search-popular-{{ $loop->index }}" role="option" aria-selected="false" tabindex="-1" class="search-option">
                                <span class="search-option-icon"><x-icon :name="$item['icon']" /></span>
                                <span class="search-option-text">
                                    <span class="search-option-title">{{ $item['title'] }}</span>
                                    <span class="search-option-meta"><span>{{ $item['text'] }}</span></span>
                                </span>
                                <x-icon name="arrow-turn-down" class="search-option-enter" />
                            </a>
                        @endforeach
                    </div>
                </div>

                <div data-search-results hidden></div>
            </div>

            <div class="search-state" data-search-empty hidden>
                <span class="search-state-icon" aria-hidden="true"><x-icon name="magnifying-glass" /></span>
                <p class="search-state-title" data-search-empty-title></p>
                <p class="search-state-lead">{{ __('search.empty.lead') }}</p>
                <div class="search-state-actions">
                    <a href="{{ locale_route('contact') }}" class="search-state-primary">
                        <x-icon name="envelope" />
                        {{ __('search.empty.contact') }}
                    </a>
                    <a href="{{ __('site.demo_url') }}" target="_blank" rel="noopener noreferrer" class="search-state-secondary">
                        <x-icon name="external-link" />
                        {{ __('search.empty.demo') }}
                    </a>
                </div>
            </div>

            <div class="search-state" data-search-error hidden>
                <span class="search-state-icon is-error" aria-hidden="true"><x-icon name="sync-alt" /></span>
                <p class="search-state-title">{{ __('search.error.title') }}</p>
                <p class="search-state-lead">{{ __('search.error.lead') }}</p>
                <div class="search-state-actions">
                    <button type="button" class="search-state-primary" data-search-retry>{{ __('search.error.retry') }}</button>
                    <a href="{{ locale_route('search') }}" class="search-state-secondary" data-search-page-link>{{ __('search.page.title') }}</a>
                </div>
            </div>
        </div>

        <div class="search-foot" aria-hidden="true">
            <span><kbd>↑</kbd><kbd>↓</kbd> {{ __('search.keys.navigate') }}</span>
            <span><kbd>↵</kbd> {{ __('search.keys.open') }}</span>
            <span><kbd>Esc</kbd> {{ __('search.keys.close') }}</span>
        </div>

        <p class="sr-only" aria-live="polite" aria-atomic="true" data-search-status></p>
    </div>

    {{-- Icônes des résultats, clonées par le script. --}}
    <template data-search-icon="feature"><x-icon name="bolt" /></template>
    <template data-search-icon="plan"><x-icon name="file-invoice" /></template>
    <template data-search-icon="faq"><x-icon name="question-circle" /></template>
    <template data-search-icon="page"><x-icon name="file-lines" /></template>
    <template data-search-icon="recent"><x-icon name="clock-rotate-left" /></template>
    <template data-search-icon="all"><x-icon name="magnifying-glass" /></template>
    <template data-search-icon="enter"><x-icon name="arrow-turn-down" class="search-option-enter" /></template>
    @foreach ($templates as $name)
        <template data-search-icon="icon:{{ $name }}"><x-icon :name="$name" /></template>
    @endforeach
</dialog>
