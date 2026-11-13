<?php

namespace App\Support;

use Illuminate\Support\Str;

/**
 * Documents de la recherche publique, construits à partir des contenus déjà rendus par le
 * site (fichiers lang/) : un document de tête par page, puis un document par section
 * (avec son ancre), plus les fonctionnalités, les formules et les questions fréquentes.
 *
 * Écrit dans public/search/{locale}.json par `php artisan search:index` (npm run build),
 * lu par la palette (resources/js/search.js) et par la page de résultats (SearchEngine).
 */
class SearchIndex
{
    public const EXCERPT = 160;

    public const BODY = 1500;

    /**
     * @return list<array<string, mixed>>
     */
    public function build(string $locale): array
    {
        $previous = app()->getLocale();
        app()->setLocale($locale);

        try {
            return array_values(array_merge(
                $this->features($locale),
                $this->plans($locale),
                $this->faqs($locale),
                $this->pages($locale),
            ));
        } finally {
            app()->setLocale($previous);
        }
    }

    public static function path(string $locale): string
    {
        return public_path('search/'.$locale.'.json');
    }

    /**
     * Fonctionnalités principales (accueil, une ancre par fonctionnalité).
     */
    private function features(string $locale): array
    {
        $breadcrumb = [__('site.nav.home'), __('home.features.title')];

        return array_map(fn (array $item) => $this->document(
            id: 'feature:'.$item['slug'],
            type: 'feature',
            title: $item['title'],
            url: $this->url('index', $locale, $item['slug']),
            breadcrumb: $breadcrumb,
            body: $item['text'],
            extra: ['domain' => __('home.features.title'), 'icon' => $item['icon']],
        ), (array) __('home.features.items'));
    }

    /**
     * Formules d'abonnement (page Tarifs) : le prix, les logements et les utilisateurs sont
     * des métadonnées, affichées sur la carte.
     */
    private function plans(string $locale): array
    {
        return array_map(function (array $plan) use ($locale) {
            $price = $plan['price'].' '.__('home.pricing.currency').' '.__('home.pricing.period');

            return $this->document(
                id: 'plan:'.Str::slug($plan['name']),
                type: 'plan',
                title: $plan['name'],
                url: $this->url('pricing', $locale, Str::slug($plan['name'])),
                breadcrumb: [__('seo.pricing.nav')],
                body: implode("\n", [$plan['units'], $plan['users'], ...$plan['features']]),
                // Logements et utilisateurs sont déjà en métadonnées : l'extrait liste les fonctions incluses.
                excerpt: implode(' · ', $plan['features']),
                extra: [
                    'domain' => __('pricing.plans_title'),
                    'price' => $price,
                    'units' => $plan['units'],
                    'users' => $plan['users'],
                    'icon' => $plan['icon'],
                ],
            );
        }, (array) __('home.pricing.plans'));
    }

    /**
     * Questions fréquentes : page FAQ et questions sur les tarifs.
     */
    private function faqs(string $locale): array
    {
        $documents = [];

        foreach ([['faq', 'faq.items', 'seo.faq.nav'], ['pricing', 'pricing.faq', 'seo.pricing.nav']] as [$page, $key, $crumb]) {
            foreach ((array) __($key) as $item) {
                $documents[] = $this->document(
                    id: 'faq:'.$item['slug'],
                    type: 'faq',
                    title: $item['q'],
                    url: $this->url($page, $locale, $item['slug']),
                    breadcrumb: [__($crumb)],
                    body: $this->mostlyKept($item['a']) ?? (string) __('pricing.home_more'),
                );
            }
        }

        return $documents;
    }

    /**
     * Pages du site : document de tête (titre, description, chapeau), puis une section par titre H2.
     * Les sections déjà indexées ailleurs (fonctionnalités, formules, questions) sont écartées.
     */
    private function pages(string $locale): array
    {
        $documents = [];

        foreach ($this->sections() as $page => [$lead, $sections]) {
            $title = (string) __('seo.'.$page.'.nav');
            $documents[] = $this->document(
                id: 'page:'.$page,
                type: 'page',
                title: $title,
                url: $this->url($page, $locale),
                breadcrumb: [],
                body: $this->withoutPrices($lead),
                excerpt: $this->mostlyKept((string) __('seo.'.$page.'.description')),
            );

            foreach ($sections as $anchor => [$section, $body]) {
                $documents[] = $this->document(
                    id: 'page:'.$page.'#'.$anchor,
                    type: 'page',
                    title: $title,
                    url: $this->url($page, $locale, $anchor),
                    breadcrumb: [$title],
                    body: $this->withoutPrices($body),
                    section: $section,
                );
            }
        }

        return $documents;
    }

    /**
     * Texte de chaque page : [chapeau, [ancre => [titre de section, texte]]].
     *
     * @return array<string, array{0: string, 1: array<string, array{0: string, 1: string}>}>
     */
    private function sections(): array
    {
        $join = fn (iterable $lines) => implode("\n", array_filter(array_map('strval', is_array($lines) ? $lines : iterator_to_array($lines))));
        $items = fn (string $key, string $title = 'title', string $text = 'text') => $join(array_map(
            fn (array $item) => $item[$title].' : '.$item[$text],
            (array) __($key),
        ));

        return [
            'index' => [
                $join([__('home.hero.title_before').' '.__('home.hero.title_highlight').__('home.hero.title_after'), __('home.hero.subtitle')]),
                [
                    'pourquoi' => [__('home.why.title'), $items('home.why.items')],
                    'temoignages' => [__('home.testimonials.title'), $items('home.testimonials.items', 'author', 'quote')],
                ],
            ],
            'pricing' => [
                $join([__('pricing.title'), __('pricing.lead')]),
                [
                    'facturation' => [__('pricing.billing_title'), $join((array) __('pricing.billing'))],
                ],
            ],
            'about' => [
                $join([__('about.hero.title'), __('about.hero.subtitle'), implode(', ', (array) __('about.hero.badges'))]),
                [
                    'parcours' => [__('about.timeline.title'), $items('about.timeline.items')],
                    'mission' => [__('about.mission.title'), $join([__('about.mission.heading'), __('about.mission.p1'), __('about.mission.p2')])],
                    'valeurs' => [__('about.values.title'), $items('about.values.items')],
                    'vision' => [__('about.vision.title'), $join([__('about.vision.lead'), __('about.vision.text')])],
                ],
            ],
            'faq' => [__('faq.title'), []],
            'contact' => [
                $join([__('contact.title'), __('contact.hint'), __('site.phone'), __('site.email'), __('contact.whatsapp'), __('site.footer.city')]),
                [],
            ],
            'privacy' => $this->legal('privacy'),
            'terms' => $this->legal('terms'),
        ];
    }

    /**
     * Pages légales : une section par article, ancre tirée de son titre (components/legal-page).
     *
     * @return array{0: string, 1: array<string, array{0: string, 1: string}>}
     */
    private function legal(string $file): array
    {
        $intro = __($file.'.intro');
        $sections = [];

        foreach ((array) __($file.'.sections') as $section) {
            $lines = [];
            foreach ($section['blocks'] as $block) {
                $lines = array_merge($lines, ($block['type'] ?? 'p') === 'ul' ? $block['items'] : [$block['text']]);
            }
            $sections[Str::slug($section['title'])] = [$section['title'], implode("\n", $lines)];
        }

        return [implode("\n", (array) $intro), $sections];
    }

    private function document(
        string $id,
        string $type,
        string $title,
        string $url,
        array $breadcrumb,
        string $body,
        ?string $section = null,
        ?string $excerpt = null,
        array $extra = [],
    ): array {
        $body = $this->plain($body);
        $excerpt = $this->plain($excerpt ?: $body);
        $excerpt = $type === 'plan' ? $excerpt : ($this->withoutPrices($excerpt) ?: '');

        return [
            'id' => $id,
            'type' => $type,
            'title' => $this->plain($title),
            'section' => $section !== null ? $this->plain($section) : '',
            'url' => $url,
            'breadcrumb' => array_values(array_map(fn ($crumb) => $this->plain((string) $crumb), $breadcrumb)),
            'excerpt' => $this->limit(str_replace("\n", ' · ', $excerpt), self::EXCERPT, '…'),
            'body' => $this->limit($body, self::BODY),
            ...$extra,
        ];
    }

    /**
     * Coupe un texte trop long à la fin d'un mot.
     */
    private function limit(string $text, int $max, string $end = ''): string
    {
        if (mb_strlen($text) <= $max) {
            return $text;
        }

        $cut = mb_substr($text, 0, $max);
        $space = mb_strrpos($cut, ' ');

        return rtrim($space ? mb_substr($cut, 0, $space) : $cut, ' 	
,;:·').$end;
    }

    /**
     * Adresse relative de la page dans la langue (identique en local, préproduction et production).
     */
    private function url(string $page, string $locale, ?string $anchor = null): string
    {
        return Locales::route($page, [], $locale, false).($anchor ? '#'.$anchor : '');
    }

    /**
     * Texte brut : sans balises, entités, liens Markdown ni espaces multiples.
     */
    private function plain(string $text): string
    {
        $text = html_entity_decode(strip_tags($text), ENT_QUOTES | ENT_HTML5, 'UTF-8');
        $text = (string) preg_replace('/!?\[([^\]]*)\]\([^)]*\)/u', '$1', $text);
        $text = str_replace(['**', '__', '`'], '', $text);
        $text = (string) preg_replace('/[ \t\x{00A0}\x{202F}]+/u', ' ', $text);

        return trim((string) preg_replace('/\s*\R\s*/u', "\n", $text));
    }

    /**
     * Texte sans ses phrases de tarif, ou null s'il n'en reste presque rien (une réponse
     * faite de prix renvoie alors vers les formules, plutôt qu'un fragment sans contexte).
     */
    private function mostlyKept(string $text): ?string
    {
        $kept = $this->withoutPrices($text);

        return mb_strlen($kept) >= mb_strlen($text) / 2 ? $kept : null;
    }

    /**
     * Retire les phrases qui annoncent un tarif : un prix ne s'affiche que sur la carte de sa formule.
     */
    private function withoutPrices(string $text): string
    {
        $lines = array_map(function (string $line) {
            $sentences = preg_split('/(?<=[.;!?])\s+/u', $line) ?: [];

            return implode(' ', array_filter($sentences, fn (string $sentence) => ! preg_match('/FCFA|XAF|\bCFA\b/u', $sentence)));
        }, preg_split('/\R/', $text) ?: []);

        return trim(implode("\n", array_filter($lines, fn (string $line) => trim($line) !== '')));
    }
}
