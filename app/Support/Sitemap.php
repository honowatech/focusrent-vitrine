<?php

namespace App\Support;

class Sitemap
{
    public static function entries(): array
    {
        $entries = [];

        foreach (array_keys(Locales::pages()) as $page) {
            foreach (Locales::codes() as $locale) {
                $entries[] = [
                    'loc' => Locales::route($page, [], $locale),
                    'lastmod' => self::lastmod($page, $locale),
                    'changefreq' => self::changefreq($page),
                    'priority' => self::priority($page),
                    'alternates' => Locales::hreflang($page),
                    'images' => $page === 'index' ? self::images() : [],
                ];
            }
        }

        return $entries;
    }

    /**
     * Date de la dernière vraie modification de la page (config/sitemap.php).
     *
     * Plus de date tirée des fichiers : chaque déploiement réécrit les fichiers
     * et changeait le <lastmod> des 14 adresses sans que le contenu change.
     * Une page absente de la configuration prend la date de ses propres
     * fichiers (vue et fichier de langue), jamais celle du gabarit commun.
     */
    public static function lastmod(string $page, string $locale): string
    {
        $date = config('sitemap.lastmod.'.$page);

        if (is_string($date) && preg_match('/^\d{4}-\d{2}-\d{2}$/', $date)) {
            return $date;
        }

        $files = [
            resource_path('views/'.$page.'.blade.php'),
            lang_path($locale.'/'.$page.'.php'),
        ];

        $mtime = 0;
        foreach ($files as $file) {
            if (is_file($file)) {
                $mtime = max($mtime, (int) filemtime($file));
            }
        }

        return gmdate('Y-m-d', $mtime ?: time());
    }

    public static function changefreq(string $page): string
    {
        return match ($page) {
            'index' => 'weekly',
            'pricing', 'about', 'faq', 'contact' => 'monthly',
            default => 'yearly',
        };
    }

    public static function priority(string $page): string
    {
        return match ($page) {
            'index' => '1.0',
            'pricing' => '0.9',
            'about', 'contact' => '0.8',
            'faq' => '0.7',
            default => '0.4',
        };
    }

    public static function images(): array
    {
        return [
            [
                'loc' => asset('images/og-image.png'),
                'title' => 'Focus Rent',
            ],
            [
                'loc' => asset('images/hero-bg.webp'),
                'title' => 'Focus Rent',
            ],
            [
                'loc' => asset('images/all_stats.webp'),
                'title' => 'Focus Rent dashboard',
            ],
        ];
    }
}
