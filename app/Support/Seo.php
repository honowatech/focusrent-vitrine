<?php

namespace App\Support;

class Seo
{
    public static function page(): string
    {
        $page = Locales::currentPage();

        if ($page === 'search') {
            return 'search';
        }

        return array_key_exists($page, Locales::pages()) ? $page : 'index';
    }

    public static function title(?string $override = null): string
    {
        return $override ?: Formules::remplir((string) __('seo.'.self::page().'.title'));
    }

    public static function description(?string $override = null): string
    {
        return $override ?: Formules::remplir((string) __('seo.'.self::page().'.description'));
    }

    public static function canonical(): string
    {
        return locale_route(self::page());
    }

    public static function ogImage(): string
    {
        return asset('images/og-image.png');
    }

    public static function jsonLd(): array
    {
        $page = self::page();
        $locale = app()->getLocale();
        $meta = Locales::meta($locale);
        $home = locale_route('index');
        $orgId = rtrim(config('app.url'), '/').'/#organization';
        $appId = rtrim(config('app.url'), '/').'/#software';
        $websiteId = rtrim(config('app.url'), '/').'/#website';
        $publisherId = 'https://honowa.com/#organization';

        // Éditeur du logiciel : relie la marque Focus Rent à Honowa Technologies
        // (page produit sur honowa.com), pour les moteurs comme pour les assistants IA.
        $publisher = [
            '@type' => 'Organization',
            '@id' => $publisherId,
            'name' => 'Honowa Technologies',
            'url' => 'https://honowa.com/',
            'address' => [
                '@type' => 'PostalAddress',
                'addressLocality' => 'Douala',
                'addressCountry' => 'CM',
            ],
            'subjectOf' => [
                '@type' => 'WebPage',
                'url' => $locale === 'fr'
                    ? 'https://honowa.com/fr/logiciels-de-gestion#focus-rent'
                    : 'https://honowa.com/en/logiciels-de-gestion#focus-rent',
            ],
        ];

        $organization = self::organization();
        $website = self::website();

        $software = [
            '@type' => 'SoftwareApplication',
            '@id' => $appId,
            'name' => 'Focus Rent',
            'applicationCategory' => 'BusinessApplication',
            'operatingSystem' => 'Web, Android, iOS',
            'url' => $home,
            'description' => self::description(),
            'inLanguage' => $meta['hreflang'],
            'offers' => [
                '@type' => 'AggregateOffer',
                'priceCurrency' => 'XAF',
                'lowPrice' => '10000',
                'highPrice' => '59000',
                'offerCount' => 3,
                'url' => locale_route('pricing'),
                'offers' => self::planOffers(),
            ],
            'featureList' => array_map(
                fn (array $item) => $item['title'],
                __('home.features.items')
            ),
            'provider' => ['@id' => $orgId],
            'publisher' => ['@id' => $publisherId],
            'author' => ['@id' => $publisherId],
            // Pas de note ni d'avis tant qu'aucun avis tiers réel n'existe (fiche Google Business,
            // annuaire) : Google écarte les avis publiés par l'éditeur sur son propre produit,
            // témoignages du site compris. Le moment venu, ajouter ici :
            // 'aggregateRating' => ['@type' => 'AggregateRating', 'ratingValue' => '…', 'ratingCount' => '…'],
        ];

        $webPage = [
            '@type' => self::webPageType($page),
            '@id' => self::canonical().'#webpage',
            'url' => self::canonical(),
            'name' => self::title(),
            'description' => self::description(),
            'inLanguage' => $meta['hreflang'],
            'isPartOf' => ['@id' => $websiteId],
            'about' => ['@id' => $appId],
        ];

        // Sur l'accueil, le fil n'aurait qu'un élément (« Accueil ») : on ne l'émet pas.
        if ($page !== 'index') {
            $webPage['breadcrumb'] = [
                '@type' => 'BreadcrumbList',
                '@id' => self::canonical().'#breadcrumb',
                'itemListElement' => self::breadcrumbs($page),
            ];
        }

        if ($page === 'pricing') {
            $webPage['mainEntity'] = ['@id' => self::canonical().'#offers'];
        }

        // L'exemple de relevé annuel : les deux fichiers produits par l'application.
        if ($page === 'releve') {
            $webPage['associatedMedia'] = [
                ['@type' => 'MediaObject', 'name' => __('releve.downloads.pdf'), 'contentUrl' => ReleveExemple::url('pdf'), 'encodingFormat' => 'application/pdf'],
                ['@type' => 'MediaObject', 'name' => __('releve.downloads.csv'), 'contentUrl' => ReleveExemple::url('csv'), 'encodingFormat' => 'text/csv'],
            ];
        }

        $graph = [$organization, $publisher, $website, $software, $webPage];

        if ($page === 'faq') {
            $graph[] = [
                '@type' => 'FAQPage',
                '@id' => self::canonical().'#faq',
                'inLanguage' => $meta['hreflang'],
                'mainEntity' => array_map(function (array $item) {
                    return [
                        '@type' => 'Question',
                        'name' => $item['q'],
                        'acceptedAnswer' => [
                            '@type' => 'Answer',
                            'text' => $item['a'],
                        ],
                    ];
                }, __('faq.items')),
            ];
        }

        if (in_array($page, ['index', 'pricing'], true)) {
            $graph[] = [
                '@type' => 'OfferCatalog',
                '@id' => locale_route('pricing').'#offers',
                'name' => __('pricing.title'),
                'url' => locale_route('pricing'),
                'itemListElement' => self::planOffers(),
            ];
        }

        if ($page === 'pricing') {
            $graph[] = [
                '@type' => 'FAQPage',
                '@id' => self::canonical().'#faq',
                'url' => self::canonical().'#faq',
                'inLanguage' => $meta['hreflang'],
                'isPartOf' => ['@id' => self::canonical().'#webpage'],
                'mainEntity' => array_map(function (array $item) {
                    return [
                        '@type' => 'Question',
                        'name' => $item['q'],
                        'acceptedAnswer' => [
                            '@type' => 'Answer',
                            'text' => $item['a'],
                        ],
                    ];
                }, Formules::faqTarifs()),
            ];
        }

        return [
            '@context' => 'https://schema.org',
            '@graph' => $graph,
        ];
    }

    /**
     * Éditeur du site, partagé par toutes les pages (blog compris).
     *
     * @return array<string, mixed>
     */
    public static function organization(): array
    {
        $orgId = rtrim(config('app.url'), '/').'/#organization';
        $home = locale_route('index');

        return [
            '@type' => 'Organization',
            '@id' => $orgId,
            'name' => 'Focus Rent',
            'legalName' => 'Honowa Technologies',
            'url' => $home,
            'logo' => asset('images/logo.svg'),
            'email' => 'contact@focusrent.cm',
            'telephone' => '+237674970806',
            'address' => [
                '@type' => 'PostalAddress',
                'addressLocality' => 'Douala',
                'addressCountry' => 'CM',
            ],
            // Focus Rent est un produit de Honowa Technologies (nœud éditeur de l'accueil).
            'parentOrganization' => ['@id' => 'https://honowa.com/#organization'],
            'areaServed' => [
                '@type' => 'Country',
                'name' => 'Cameroon',
            ],
            'sameAs' => [
                'https://facebook.com/Tech.Honowa',
                'https://twitter.com/honowa6',
                'https://cm.linkedin.com/company/honowa-technologies',
            ],
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public static function website(): array
    {
        $orgId = rtrim(config('app.url'), '/').'/#organization';
        $websiteId = rtrim(config('app.url'), '/').'/#website';
        $home = locale_route('index');

        return [
            '@type' => 'WebSite',
            '@id' => $websiteId,
            'url' => $home,
            'name' => 'Focus Rent',
            'inLanguage' => array_values(array_map(
                fn (array $item) => $item['hreflang'],
                Locales::available()
            )),
            'publisher' => ['@id' => $orgId],
        ];
    }

    protected static function webPageType(string $page): string
    {
        return match ($page) {
            'about' => 'AboutPage',
            'contact' => 'ContactPage',
            'search' => 'SearchResultsPage',
            'faq' => 'WebPage',
            'privacy', 'terms' => 'WebPage',
            default => 'WebPage',
        };
    }

    protected static function breadcrumbs(string $page): array
    {
        $items = [[
            '@type' => 'ListItem',
            'position' => 1,
            'name' => __('site.nav.home'),
            'item' => locale_route('index'),
        ]];

        if ($page !== 'index') {
            $items[] = [
                '@type' => 'ListItem',
                'position' => 2,
                'name' => __('seo.'.$page.'.nav'),
                'item' => self::canonical(),
            ];
        }

        return $items;
    }

    protected static function planOffers(): array
    {
        $seller = rtrim(config('app.url'), '/').'/#organization';

        return array_map(function (array $plan) use ($seller) {
            $anchor = locale_route('pricing').'#'.$plan['code'];

            return [
                '@type' => 'Offer',
                'name' => 'Focus Rent '.$plan['name'],
                'url' => $anchor,
                'price' => (string) $plan['price_value'],
                'priceCurrency' => 'XAF',
                'availability' => 'https://schema.org/InStock',
                'description' => self::planDescription($plan),
                'seller' => ['@id' => $seller],
                'priceSpecification' => [
                    '@type' => 'UnitPriceSpecification',
                    'price' => (string) $plan['price_value'],
                    'priceCurrency' => 'XAF',
                    'unitText' => 'MONTH',
                    'valueAddedTaxIncluded' => false,
                ],
            ];
        }, Formules::pour());
    }

    /**
     * « 1 à 10 espaces. 01 seul utilisateur. Avantage; avantage ».
     */
    protected static function planDescription(array $plan): string
    {
        return implode('. ', array_filter([
            $plan['units'],
            $plan['users'],
            implode('; ', array_column($plan['features'], 'text')),
        ], fn ($part) => $part !== ''));
    }
}
