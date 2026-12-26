<?php

namespace App\Support;

use Illuminate\Support\Facades\Route;

class Locales
{
    public static function default(): string
    {
        return (string) config('locales.default', 'fr');
    }

    public static function available(): array
    {
        return (array) config('locales.available', []);
    }

    public static function codes(): array
    {
        return array_keys(self::available());
    }

    public static function prefixed(): array
    {
        return array_values(array_filter(
            self::codes(),
            fn (string $code) => $code !== self::default()
        ));
    }

    public static function isSupported(string $locale): bool
    {
        return array_key_exists($locale, self::available());
    }

    public static function meta(?string $locale = null): array
    {
        $locale ??= app()->getLocale();
        $available = self::available();

        return $available[$locale] ?? $available[self::default()] ?? [
            'name' => $locale,
            'native' => $locale,
            'regional' => $locale,
            'hreflang' => $locale,
            'dir' => 'ltr',
        ];
    }

    public static function pages(): array
    {
        return (array) config('locales.pages', []);
    }

    /**
     * Chemin d'une page dans une langue, sans le préfixe de langue
     * (ex. pricing : /tarifs en français, /pricing en anglais).
     */
    public static function pagePath(string $page, ?string $locale = null): string
    {
        $locale ??= self::default();
        $localized = (array) config('locales.localized_paths.'.$page, []);

        return (string) ($localized[$locale] ?? self::pages()[$page] ?? '/');
    }

    /**
     * Anciens chemins à rediriger en 301 vers le chemin traduit :
     * [ancien chemin complet => nouveau chemin complet].
     */
    public static function localizedRedirects(): array
    {
        $redirects = [];

        foreach ((array) config('locales.localized_paths', []) as $page => $paths) {
            foreach ((array) $paths as $locale => $path) {
                if (! self::isSupported($locale) || ! array_key_exists($page, self::pages())) {
                    continue;
                }

                $old = self::withPrefix(self::pages()[$page], $locale);
                $new = self::withPrefix($path, $locale);

                if ($old !== $new) {
                    $redirects[$old] = $new;
                }
            }
        }

        return $redirects;
    }

    /**
     * Langue du groupe de routes en cours de déclaration (routes/site.php est
     * chargé une fois sans préfixe, puis une fois par langue préfixée).
     */
    public static function groupLocale(): string
    {
        $stack = Route::getGroupStack();
        $prefix = trim((string) (end($stack)['prefix'] ?? ''), '/');

        return in_array($prefix, self::prefixed(), true) ? $prefix : self::default();
    }

    protected static function withPrefix(string $path, string $locale): string
    {
        $path = '/'.ltrim($path, '/');

        if ($locale === self::default()) {
            return $path;
        }

        return $path === '/' ? '/'.$locale : '/'.$locale.$path;
    }

    public static function searchSlug(?string $locale = null): string
    {
        $locale ??= app()->getLocale();
        $slugs = (array) config('locales.search', []);

        return $slugs[$locale] ?? $slugs[self::default()] ?? 'search';
    }

    public static function currentPage(): string
    {
        $name = Route::currentRouteName() ?: 'index';

        if (preg_match('/^([a-z]{2})\.(.+)$/', $name, $matches) && self::isSupported($matches[1])) {
            return $matches[2];
        }

        return $name;
    }

    public static function routeName(string $page, ?string $locale = null): string
    {
        $locale ??= app()->getLocale();

        if (! self::isSupported($locale)) {
            $locale = self::default();
        }

        $name = $locale === self::default() ? $page : $locale.'.'.$page;

        return Route::has($name) ? $name : $page;
    }

    public static function route(string $page, array $parameters = [], ?string $locale = null, bool $absolute = true): string
    {
        return route(self::routeName($page, $locale), $parameters, $absolute);
    }

    public static function routeIs(string ...$pages): bool
    {
        return in_array(self::currentPage(), $pages, true);
    }

    public static function switch(string $locale): string
    {
        $page = self::currentPage();

        if ($page === 'search') {
            $q = request()->query('q');
            $type = request()->query('type');
            $query = array_filter([
                'q' => is_string($q) ? mb_substr(trim($q), 0, (int) config('search.max_chars', 80)) : null,
                'type' => is_string($type) && in_array($type, (array) config('search.groups', []), true) ? $type : null,
            ], fn ($value) => is_string($value) && $value !== '');

            return self::route('search', $query, $locale);
        }

        // Les articles n'existent qu'en français : changer de langue mène à la liste du blog.
        if (str_starts_with($page, 'blog')) {
            return self::route('blog', [], $locale);
        }

        if (! array_key_exists($page, self::pages()) && ! in_array($page, ['llms', 'llms-full'], true)) {
            $page = 'index';
        }

        return self::route($page, [], $locale);
    }

    public static function hreflang(string $page): array
    {
        $tags = [];

        foreach (self::codes() as $code) {
            $tags[] = [
                'hreflang' => self::available()[$code]['hreflang'] ?? $code,
                'href' => self::route($page, [], $code),
            ];
        }

        $tags[] = [
            'hreflang' => 'x-default',
            'href' => self::route($page, [], self::default()),
        ];

        return $tags;
    }

    public static function pathFor(string $page, string $locale): string
    {
        $path = $page === 'search'
            ? '/'.self::searchSlug($locale)
            : self::pagePath($page, $locale);
        $path = '/'.ltrim($path, '/');

        if ($path === '/') {
            return $locale === self::default() ? '/' : '/'.$locale;
        }

        return $locale === self::default() ? $path : '/'.$locale.$path;
    }
}
