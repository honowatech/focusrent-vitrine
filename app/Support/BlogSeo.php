<?php

namespace App\Support;

/**
 * Balises et données structurées des pages du blog.
 *
 * Les articles n'existent qu'en français : leurs alternates hreflang ne
 * listent que « fr » et « x-default ». La liste du blog en anglais existe
 * pour la navigation mais n'est pas indexée (noindex, follow).
 */
class BlogSeo
{
    public static function isTranslatedLocale(): bool
    {
        return app()->getLocale() === config('blog.locale', 'fr');
    }

    public static function robots(): string
    {
        return self::isTranslatedLocale()
            ? 'index, follow, max-image-preview:large, max-snippet:-1, max-video-preview:-1'
            : 'noindex, follow';
    }

    /**
     * @return list<array{hreflang: string, href: string}>
     */
    public static function alternates(string $url): array
    {
        $locale = (string) config('blog.locale', 'fr');
        $hreflang = Locales::available()[$locale]['hreflang'] ?? $locale;

        return [
            ['hreflang' => $hreflang, 'href' => $url],
            ['hreflang' => 'x-default', 'href' => $url],
        ];
    }

    public static function indexUrl(): string
    {
        return Locales::route('blog', [], (string) config('blog.locale', 'fr'));
    }

    public static function categoryUrl(string $category): string
    {
        return Locales::route('blog.category', ['category' => $category], (string) config('blog.locale', 'fr'));
    }

    /**
     * @param  list<array<string, mixed>>  $posts
     * @return array<string, mixed>
     */
    public static function listing(array $posts, ?array $category = null): array
    {
        $url = $category ? self::categoryUrl($category['slug']) : self::indexUrl();
        $blogId = self::indexUrl().'#blog';
        $name = $category ? $category['name'].' | '.__('blog.title') : __('blog.title');

        $crumbs = [
            ['name' => __('site.nav.home'), 'url' => locale_route('index')],
            ['name' => __('blog.nav'), 'url' => self::indexUrl()],
        ];
        if ($category) {
            $crumbs[] = ['name' => $category['name'], 'url' => $url];
        }

        $graph = [
            Seo::organization(),
            Seo::website(),
            [
                '@type' => 'CollectionPage',
                '@id' => $url.'#webpage',
                'url' => $url,
                'name' => $name,
                'description' => $category['description'] ?? __('blog.description'),
                'inLanguage' => Locales::meta()['hreflang'],
                'isPartOf' => ['@id' => rtrim(config('app.url'), '/').'/#website'],
                'breadcrumb' => self::breadcrumb($crumbs, $url),
                'mainEntity' => [
                    '@type' => 'ItemList',
                    'itemListElement' => array_values(array_map(fn (array $post, int $i) => [
                        '@type' => 'ListItem',
                        'position' => $i + 1,
                        'url' => Blog::url($post),
                        'name' => $post['title'],
                    ], $posts, array_keys($posts))),
                ],
            ],
        ];

        if (! $category) {
            $graph[] = [
                '@type' => 'Blog',
                '@id' => $blogId,
                'url' => self::indexUrl(),
                'name' => __('blog.title'),
                'description' => __('blog.description'),
                'inLanguage' => config('blog.locale', 'fr'),
                'publisher' => ['@id' => rtrim(config('app.url'), '/').'/#organization'],
                'blogPost' => array_map(fn (array $post) => ['@id' => Blog::url($post).'#article'], $posts),
            ];
        }

        return ['@context' => 'https://schema.org', '@graph' => $graph];
    }

    /**
     * @return array<string, mixed>
     */
    public static function article(array $post): array
    {
        $url = Blog::url($post);
        $orgId = rtrim(config('app.url'), '/').'/#organization';
        $image = Blog::image($post);
        $category = Blog::categoryName($post['category']);

        $article = [
            '@type' => 'BlogPosting',
            '@id' => $url.'#article',
            'mainEntityOfPage' => ['@id' => $url.'#webpage'],
            'url' => $url,
            'headline' => $post['title'],
            'name' => $post['seo_title'],
            'description' => $post['description'],
            'abstract' => $post['excerpt'],
            'inLanguage' => config('blog.locale', 'fr'),
            'datePublished' => $post['published'].'T08:00:00+01:00',
            'dateModified' => $post['updated'].'T08:00:00+01:00',
            'author' => [
                '@type' => 'Organization',
                '@id' => $orgId,
                'name' => 'Focus Rent',
                'url' => locale_route('about'),
            ],
            'publisher' => ['@id' => $orgId],
            'isPartOf' => ['@id' => self::indexUrl().'#blog'],
            'articleSection' => $category,
            'keywords' => implode(', ', array_unique(array_filter(array_merge([$post['keyword']], $post['tags'])))),
            'wordCount' => $post['words'],
            'timeRequired' => 'PT'.$post['minutes'].'M',
            'audience' => ['@type' => 'Audience', 'audienceType' => $post['audience']],
            'about' => ['@type' => 'Thing', 'name' => $post['keyword']],
            'spatialCoverage' => ['@type' => 'Country', 'name' => 'Cameroun'],
        ];

        if ($image) {
            $article['image'] = [
                '@type' => 'ImageObject',
                'url' => $image['src'],
                'width' => $image['width'],
                'height' => $image['height'],
                'caption' => $image['alt'],
            ];
            $article['thumbnailUrl'] = $image['og'];
        }

        if ($post['sources'] !== []) {
            $article['citation'] = array_map(fn (array $source) => [
                '@type' => 'CreativeWork',
                'name' => $source['label'],
                'url' => $source['url'],
            ], $post['sources']);
        }

        $crumbs = [
            ['name' => __('site.nav.home'), 'url' => locale_route('index')],
            ['name' => __('blog.nav'), 'url' => self::indexUrl()],
            ['name' => $category, 'url' => self::categoryUrl($post['category'])],
            ['name' => $post['title'], 'url' => $url],
        ];

        return [
            '@context' => 'https://schema.org',
            '@graph' => [
                Seo::organization(),
                Seo::website(),
                array_filter([
                    '@type' => 'WebPage',
                    '@id' => $url.'#webpage',
                    'url' => $url,
                    'name' => $post['seo_title'],
                    'description' => $post['description'],
                    'inLanguage' => config('blog.locale', 'fr'),
                    'isPartOf' => ['@id' => rtrim(config('app.url'), '/').'/#website'],
                    'primaryImageOfPage' => $image ? ['@type' => 'ImageObject', 'url' => $image['src']] : null,
                    'breadcrumb' => self::breadcrumb($crumbs, $url),
                    'speakable' => [
                        '@type' => 'SpeakableSpecification',
                        'cssSelector' => ['.blog-lead', '.blog-takeaways'],
                    ],
                ]),
                $article,
            ],
        ];
    }

    /**
     * @param  list<array{name: string, url: string}>  $crumbs
     * @return array<string, mixed>
     */
    protected static function breadcrumb(array $crumbs, string $url): array
    {
        return [
            '@type' => 'BreadcrumbList',
            '@id' => $url.'#breadcrumb',
            'itemListElement' => array_values(array_map(fn (array $crumb, int $i) => [
                '@type' => 'ListItem',
                'position' => $i + 1,
                'name' => $crumb['name'],
                'item' => $crumb['url'],
            ], $crumbs, array_keys($crumbs))),
        ];
    }
}
