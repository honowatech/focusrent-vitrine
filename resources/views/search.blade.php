{{-- Page de résultats de recherche (SearchController) : même index et mêmes règles que la palette. --}}
@php
    $query = $results['query'];
    $groups = array_filter($results['groups']);
    $shown = $type ? array_intersect_key($groups, [$type => true]) : $groups;
    $limit = (int) config('search.per_group_page', 8);
    $icons = ['feature' => 'bolt', 'plan' => 'file-invoice', 'faq' => 'question-circle', 'page' => 'file-lines'];
    // Liens internes à la page : le jeton (t) rattache filtres et clics à la recherche déjà comptée.
    $searchUrl = fn (array $params = []) => locale_route('search').'?'.http_build_query(array_filter(['q' => $query] + $params + ['t' => $token ?? null]));
    $position = 0;
    $title = $query !== '' ? __('search.page.title_results', ['query' => $query]) : __('search.page.title');
@endphp
<x-layout :title="$title.' | Focus Rent'" :description="__('search.page.description')" robots="noindex, follow" :canonical="locale_route('search')">
    <x-header />

    <main id="main-content">
        <section class="border-b border-gray-800 bg-gradient-to-br from-[#21153D] via-[#140925] to-black">
            <div class="mx-auto max-w-4xl px-4 py-10 md:py-14">
                <p class="mb-2 text-xs font-semibold uppercase tracking-[0.2em] text-[#FC912C]">{{ __('search.page.kicker') }}</p>
                <h1 class="text-3xl font-bold gradient-text md:text-4xl" style="overflow-wrap: anywhere">{{ $title }}</h1>
                <p class="mt-2 text-gray-300">{{ __('search.page.lead') }}</p>

                <form method="get" action="{{ locale_route('search') }}" role="search" class="search-page-form mt-6">
                    <label for="search-page-q" class="sr-only">{{ __('search.label') }}</label>
                    <x-icon name="magnifying-glass" class="search-page-form-icon" />
                    <input id="search-page-q" type="search" name="q" value="{{ $query }}" placeholder="{{ __('search.placeholder') }}"
                           maxlength="{{ config('search.max_chars', 80) }}" autocomplete="off" autocapitalize="off" enterkeyhint="search" @if ($query === '') autofocus @endif>
                    @if ($type)
                        <input type="hidden" name="type" value="{{ $type }}">
                    @endif
                    <button type="submit">{{ __('search.page.submit') }}</button>
                </form>

                @if ($results['total'] > 0)
                    <nav class="mt-5 flex flex-wrap gap-2" aria-label="{{ __('search.results') }}">
                        <a href="{{ $searchUrl() }}" class="search-filter {{ $type ? '' : 'is-active' }}" @if (! $type) aria-current="page" @endif>
                            {{ __('search.page.all') }} <span>{{ $results['total'] }}</span>
                        </a>
                        @foreach ($groups as $group => $items)
                            <a href="{{ $searchUrl(['type' => $group]) }}" class="search-filter {{ $type === $group ? 'is-active' : '' }}" @if ($type === $group) aria-current="page" @endif>
                                {{ __('search.groups.'.$group) }} <span>{{ count($items) }}</span>
                            </a>
                        @endforeach
                    </nav>
                @endif
            </div>
        </section>

        <div class="mx-auto max-w-4xl px-4 py-10" @if ($token) data-search-clicks="{{ $token }}" data-search-track="{{ route('search.track', [], false) }}" @endif>
            @if ($query !== '')
                <p class="mb-6 text-sm font-medium text-gray-300" role="status">
                    @if ($tooShort)
                        {{ __('search.page.min', ['min' => config('search.min_chars', 2)]) }}
                    @else
                        {{ trans_choice('search.page.count', $results['total'], ['count' => $results['total']]) }}
                    @endif
                </p>
            @endif

            @if ($query !== '' && ! $tooShort && $results['total'] === 0)
                <div class="search-state rounded-2xl border border-gray-800 bg-[#130822]">
                    <span class="search-state-icon" aria-hidden="true"><x-icon name="magnifying-glass" /></span>
                    <h2 class="search-state-title">{{ __('search.empty.title', ['query' => $query]) }}</h2>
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
            @endif

            @foreach ($shown as $group => $items)
                <section class="search-page-group" aria-labelledby="search-page-{{ $group }}">
                    <h2 id="search-page-{{ $group }}" class="search-page-group-title">
                        {{ __('search.groups.'.$group) }}
                        <span>{{ count($items) }}</span>
                    </h2>
                    <ul class="space-y-2">
                        @foreach ($type ? $items : array_slice($items, 0, $limit) as $item)
                            <li>
                                <a href="{{ $item['url'] }}" class="search-option search-result" data-search-result="{{ $item['id'] }}" data-search-position="{{ ++$position }}">
                                    <span class="search-option-icon">
                                        <x-icon :name="$item['icon'] ?? $icons[$item['type']]" />
                                    </span>
                                    <span class="search-option-text">
                                        @if (! empty($item['breadcrumb']))
                                            <span class="search-option-crumb">{{ implode(' › ', $item['breadcrumb']) }}</span>
                                        @endif
                                        <span class="search-option-title">{!! $engine->highlight($item['section'] ?: $item['title'], $results['terms']) !!}</span>
                                        @if ($excerpt = $engine->snippet($item, $results['terms']))
                                            <span class="search-option-excerpt">{!! $engine->highlight($excerpt, $results['terms']) !!}</span>
                                        @endif
                                        @if ($item['type'] === 'plan')
                                            <span class="search-option-meta">
                                                <span class="search-price">{{ $item['price'] }}</span>
                                                <span>{{ $item['units'] }}</span>
                                                <span>{{ $item['users'] }}</span>
                                            </span>
                                        @endif
                                    </span>
                                    <x-icon name="arrow-right" class="search-result-arrow" />
                                </a>
                            </li>
                        @endforeach
                    </ul>
                    @if (! $type && count($items) > $limit)
                        <a href="{{ $searchUrl(['type' => $group]) }}" class="search-page-more">
                            {{ trans_choice('search.page.see_group', count($items), ['count' => count($items)]) }}
                            <x-icon name="arrow-right" />
                        </a>
                    @endif
                </section>
            @endforeach

            @if ($type)
                <a href="{{ $searchUrl() }}" class="search-page-more">{{ __('search.page.back') }} <x-icon name="arrow-right" /></a>
            @endif

            @if ($query === '' || $tooShort)
                <h2 class="mb-4 text-lg font-bold text-white">{{ __('search.page.start') }}</h2>
                <div class="grid gap-6 md:grid-cols-2">
                    <section aria-labelledby="search-page-features">
                        <h3 id="search-page-features" class="search-group-label">{{ __('search.initial.features') }}</h3>
                        <ul class="space-y-1">
                            @foreach (__('home.features.items') as $item)
                                <li>
                                    <a href="{{ locale_route('index') }}#{{ $item['slug'] }}" class="search-option">
                                        <span class="search-option-icon"><x-icon :name="$item['icon']" /></span>
                                        <span class="search-option-text">
                                            <span class="search-option-title">{{ $item['title'] }}</span>
                                            <span class="search-option-excerpt">{{ $item['text'] }}</span>
                                        </span>
                                    </a>
                                </li>
                            @endforeach
                        </ul>
                    </section>
                    <section aria-labelledby="search-page-plans">
                        <h3 id="search-page-plans" class="search-group-label">{{ __('search.groups.plan') }}</h3>
                        <ul class="space-y-1">
                            @foreach (__('home.pricing.plans') as $plan)
                                <li>
                                    <a href="{{ locale_route('pricing') }}#{{ \Illuminate\Support\Str::slug($plan['name']) }}" class="search-option">
                                        <span class="search-option-icon"><x-icon :name="$plan['icon']" /></span>
                                        <span class="search-option-text">
                                            <span class="search-option-title">{{ $plan['name'] }}</span>
                                            <span class="search-option-meta">
                                                <span class="search-price">{{ $plan['price'] }} {{ __('home.pricing.currency') }} {{ __('home.pricing.period') }}</span>
                                                <span>{{ $plan['units'] }}</span>
                                            </span>
                                        </span>
                                    </a>
                                </li>
                            @endforeach
                        </ul>
                    </section>
                </div>
            @endif
        </div>
    </main>

    <x-footer />
</x-layout>
