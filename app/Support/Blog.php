<?php

namespace App\Support;

use Illuminate\Support\Carbon;
use Illuminate\Support\Str;
use League\CommonMark\GithubFlavoredMarkdownConverter;

/**
 * Articles du blog, lus depuis les fichiers Markdown de config('blog.path').
 *
 * Chaque article est rendu une fois par requête (mémo statique) et mis en
 * cache selon la date de modification des fichiers : ajouter ou corriger un
 * article ne demande aucune commande.
 */
class Blog
{
    /** @var array<string, array<string, mixed>>|null */
    protected static ?array $posts = null;

    /**
     * Articles publiés, du plus récent au plus ancien. Sur l'ordinateur d'un
     * relecteur (showsScheduled), les articles programmés y sont aussi.
     *
     * @return list<array<string, mixed>>
     */
    public static function all(): array
    {
        if (self::showsScheduled()) {
            return self::load();
        }

        return array_values(array_filter(self::load(), fn (array $post) => ! self::isScheduled($post)));
    }

    /** L'article a-t-il une date de publication à venir ? */
    public static function isScheduled(array $post): bool
    {
        return $post['published'] > Carbon::today()->toDateString();
    }

    /**
     * Relecture en local : les articles programmés s'affichent quand le site
     * tourne en APP_ENV=local ET qu'une page est demandée à une adresse locale
     * (localhost, 127.0.0.1, *.test). Les deux conditions sont voulues : un
     * serveur public resté en APP_ENV=local ne montre rien avant la date. Hors
     * d'une page (search:index au déploiement), jamais.
     */
    public static function showsScheduled(): bool
    {
        if (! app()->isLocal() || request()->route() === null) {
            return false;
        }

        $host = request()->getHost();

        return in_array($host, ['localhost', '127.0.0.1', '[::1]'], true) || str_ends_with($host, '.test');
    }

    /**
     * @return array<string, mixed>|null
     */
    public static function find(string $slug): ?array
    {
        foreach (self::all() as $post) {
            if ($post['slug'] === $slug) {
                return $post;
            }
        }

        return null;
    }

    /**
     * @return list<array<string, mixed>>
     */
    public static function inCategory(string $category): array
    {
        return array_values(array_filter(self::all(), fn (array $post) => $post['category'] === $category));
    }

    /**
     * Catégories qui ont au moins un article, dans l'ordre de la config.
     *
     * @return array<string, array{slug: string, name: string, description: string, count: int}>
     */
    public static function categories(?string $locale = null): array
    {
        $locale ??= app()->getLocale();
        $counts = array_count_values(array_column(self::all(), 'category'));
        $categories = [];

        foreach ((array) config('blog.categories', []) as $slug => $labels) {
            if (empty($counts[$slug])) {
                continue;
            }

            $label = $labels[$locale] ?? $labels[config('blog.locale', 'fr')] ?? ['name' => $slug, 'description' => ''];
            $categories[$slug] = [
                'slug' => $slug,
                'name' => $label['name'],
                'description' => $label['description'],
                'count' => $counts[$slug],
            ];
        }

        return $categories;
    }

    public static function category(string $slug, ?string $locale = null): ?array
    {
        return self::categories($locale)[$slug] ?? null;
    }

    public static function categoryName(string $slug, ?string $locale = null): string
    {
        $locale ??= app()->getLocale();
        $labels = config('blog.categories.'.$slug, []);

        return $labels[$locale]['name'] ?? $labels[config('blog.locale', 'fr')]['name'] ?? $slug;
    }

    /**
     * Articles liés : même catégorie, puis mots-clés partagés, puis les plus récents.
     *
     * @return list<array<string, mixed>>
     */
    public static function related(array $post, int $limit = 3): array
    {
        $scored = [];

        foreach (self::all() as $index => $candidate) {
            if ($candidate['slug'] === $post['slug']) {
                continue;
            }

            $score = ($candidate['category'] === $post['category'] ? 10 : 0)
                + 3 * count(array_intersect($candidate['tags'], $post['tags']))
                + 2 * substr_count($post['html'], '/blog/'.$candidate['slug'].'"')
                - $index * 0.01;

            $scored[] = ['score' => $score, 'post' => $candidate];
        }

        usort($scored, fn (array $a, array $b) => $b['score'] <=> $a['score']);

        return array_map(fn (array $item) => $item['post'], array_slice($scored, 0, $limit));
    }

    /**
     * Article précédent (plus ancien) et suivant (plus récent).
     *
     * @return array{previous: array<string, mixed>|null, next: array<string, mixed>|null}
     */
    public static function neighbours(array $post): array
    {
        $posts = self::all();
        $position = array_search($post['slug'], array_column($posts, 'slug'), true);

        return [
            'previous' => $position === false ? null : ($posts[$position + 1] ?? null),
            'next' => $position === false || $position === 0 ? null : ($posts[$position - 1] ?? null),
        ];
    }

    public static function featured(): ?array
    {
        $posts = self::all();

        foreach ($posts as $post) {
            if ($post['featured']) {
                return $post;
            }
        }

        return $posts[0] ?? null;
    }

    /**
     * Adresse publique d'un article. Les articles n'existent qu'en français :
     * toujours sans préfixe de langue.
     */
    public static function url(array|string $post): string
    {
        $slug = is_array($post) ? $post['slug'] : $post;

        return Locales::route('blog.show', ['slug' => $slug], (string) config('blog.locale', 'fr'));
    }

    public static function path(array|string $post): string
    {
        return parse_url(self::url($post), PHP_URL_PATH) ?: '/blog';
    }

    /**
     * @return array{src: string, src_small: string, og: string, srcset: string, width: int, height: int, alt: string}|null
     */
    public static function image(array $post): ?array
    {
        $name = $post['image'];
        if ($name === '' || ! is_file(public_path('images/blog/'.$name.'.webp'))) {
            return null;
        }

        $small = is_file(public_path('images/blog/'.$name.'-768.webp'))
            ? asset('images/blog/'.$name.'-768.webp')
            : asset('images/blog/'.$name.'.webp');
        $og = is_file(public_path('images/blog/'.$name.'-og.jpg'))
            ? asset('images/blog/'.$name.'-og.jpg')
            : asset('images/blog/'.$name.'.webp');

        return [
            'src' => asset('images/blog/'.$name.'.webp'),
            'src_small' => $small,
            'og' => $og,
            'srcset' => $small.' 768w, '.asset('images/blog/'.$name.'.webp').' 1536w',
            'width' => 1536,
            'height' => 864,
            'alt' => $post['image_alt'],
        ];
    }

    public static function formatDate(string $date, ?string $locale = null): string
    {
        $locale ??= app()->getLocale();

        return Carbon::parse($date)->locale($locale)->isoFormat($locale === 'fr' ? 'D MMMM YYYY' : 'MMMM D, YYYY');
    }

    /**
     * Date de dernière modification du blog (article le plus récemment mis à jour).
     */
    public static function lastModified(): string
    {
        $dates = array_column(self::all(), 'updated');

        return $dates === [] ? gmdate('Y-m-d') : max($dates);
    }

    public static function flush(): void
    {
        self::$posts = null;
    }

    /**
     * @return list<array<string, mixed>>
     */
    protected static function load(): array
    {
        if (self::$posts !== null) {
            return self::$posts;
        }

        $files = glob(rtrim((string) config('blog.path'), '/\\').'/*.md') ?: [];
        sort($files);

        $posts = [];
        foreach ($files as $file) {
            $posts[] = self::parse($file);
        }

        usort($posts, fn (array $a, array $b) => [$b['published'], $a['slug']] <=> [$a['published'], $b['slug']]);

        return self::$posts = $posts;
    }

    /**
     * @return array<string, mixed>
     */
    public static function parse(string $file): array
    {
        $raw = str_replace("\r\n", "\n", (string) file_get_contents($file));
        [$meta, $markdown] = self::splitFrontMatter($raw);
        $slug = basename($file, '.md');

        $meta = array_map(fn ($value) => is_array($value) ? array_map([self::class, 'typography'], $value) : self::typography((string) $value), $meta);
        [$html, $toc] = self::render($markdown);
        $text = trim(preg_replace('/\s+/u', ' ', html_entity_decode(strip_tags($html), ENT_QUOTES | ENT_HTML5, 'UTF-8')) ?? '');
        $words = count(preg_split('/\s+/u', $text, -1, PREG_SPLIT_NO_EMPTY) ?: []);
        $published = (string) ($meta['published'] ?? gmdate('Y-m-d', (int) filemtime($file)));

        return [
            'slug' => $slug,
            'title' => (string) ($meta['title'] ?? $slug),
            'seo_title' => (string) ($meta['seo_title'] ?? $meta['title'] ?? $slug),
            'description' => (string) ($meta['description'] ?? ''),
            'excerpt' => (string) ($meta['excerpt'] ?? $meta['description'] ?? ''),
            'keyword' => (string) ($meta['keyword'] ?? ''),
            'category' => (string) ($meta['category'] ?? 'gestion-locative'),
            'tags' => array_values((array) ($meta['tags'] ?? [])),
            'audience' => (string) ($meta['audience'] ?? ''),
            'published' => $published,
            'updated' => max($published, (string) ($meta['updated'] ?? $published)),
            'image' => (string) ($meta['image'] ?? $slug),
            'image_alt' => (string) ($meta['image_alt'] ?? ''),
            'featured' => filter_var($meta['featured'] ?? false, FILTER_VALIDATE_BOOLEAN),
            'notice' => (string) ($meta['notice'] ?? ''),
            'takeaways' => array_values((array) ($meta['takeaways'] ?? [])),
            'cta' => [
                'title' => (string) ($meta['cta_title'] ?? ''),
                'text' => (string) ($meta['cta_text'] ?? ''),
                'label' => (string) ($meta['cta_label'] ?? ''),
                'url' => (string) ($meta['cta_url'] ?? '/tarifs'),
                // Bouton secondaire facultatif, placé avant le lien vers la démo.
                'secondary_label' => (string) ($meta['cta_secondary_label'] ?? ''),
                'secondary_url' => (string) ($meta['cta_secondary_url'] ?? ''),
            ],
            'disclaimer' => (string) ($meta['disclaimer'] ?? ''),
            'sources' => array_values(array_map(function (string $line) {
                [$label, $url] = array_pad(array_map('trim', explode('|', $line, 2)), 2, '');

                return ['label' => $label, 'url' => $url];
            }, (array) ($meta['sources'] ?? []))),
            'html' => $html,
            'toc' => $toc,
            'text' => $text,
            'words' => $words,
            'minutes' => max(1, (int) ceil($words / max(1, (int) config('blog.words_per_minute', 200)))),
            'sections' => self::sections($html),
            'file' => $file,
        ];
    }

    /**
     * Sépare l'en-tête « --- … --- » du corps. Sous-ensemble de YAML :
     * « clé: valeur », listes « - élément », guillemets facultatifs.
     *
     * @return array{0: array<string, mixed>, 1: string}
     */
    public static function splitFrontMatter(string $raw): array
    {
        if (! preg_match('/\A---\n(.*?)\n---\n?(.*)\z/s', $raw, $matches)) {
            return [[], $raw];
        }

        $meta = [];
        $current = null;

        foreach (explode("\n", $matches[1]) as $line) {
            if (trim($line) === '' || str_starts_with(ltrim($line), '#')) {
                continue;
            }

            if (preg_match('/^\s+-\s+(.*)$/', $line, $item) && $current !== null) {
                $meta[$current] = (array) ($meta[$current] ?? []);
                $meta[$current][] = self::scalar($item[1]);

                continue;
            }

            if (preg_match('/^([a-z_]+):\s*(.*)$/', $line, $pair)) {
                $current = $pair[1];
                $meta[$current] = $pair[2] === '' ? [] : self::scalar($pair[2]);
            }
        }

        return [$meta, $matches[2]];
    }

    protected static function scalar(string $value): string
    {
        $value = trim($value);

        if (strlen($value) >= 2 && $value[0] === '"' && str_ends_with($value, '"')) {
            return stripcslashes(substr($value, 1, -1));
        }

        if (strlen($value) >= 2 && $value[0] === "'" && str_ends_with($value, "'")) {
            return str_replace("''", "'", substr($value, 1, -1));
        }

        return $value;
    }

    /**
     * Markdown → HTML : titres ancrés, sommaire, tableaux défilants, liens externes sûrs.
     *
     * @return array{0: string, 1: list<array{id: string, title: string}>}
     */
    public static function render(string $markdown): array
    {
        $converter = new GithubFlavoredMarkdownConverter([
            'html_input' => 'strip',
            'allow_unsafe_links' => false,
        ]);

        $html = self::typography((string) $converter->convert($markdown));
        $toc = [];
        $used = [];

        $html = preg_replace_callback('/<h2>(.*?)<\/h2>/s', function (array $match) use (&$toc, &$used) {
            $title = trim(html_entity_decode(strip_tags($match[1]), ENT_QUOTES | ENT_HTML5, 'UTF-8'));
            $id = Str::slug(preg_replace('/^\d+\.\s*/', '', $title) ?: $title) ?: 'section';
            $base = $id;
            $n = 2;
            while (isset($used[$id])) {
                $id = $base.'-'.$n++;
            }
            $used[$id] = true;
            $toc[] = ['id' => $id, 'title' => $title];

            return '<h2 id="'.$id.'">'.$match[1].'</h2>';
        }, $html) ?? $html;

        $html = str_replace(['<table>', '</table>'], ['<div class="blog-table" tabindex="0"><table>', '</table></div>'], $html);

        $html = preg_replace_callback('/<a href="(https?:\/\/[^"]+)"/', function (array $match) {
            $host = parse_url($match[1], PHP_URL_HOST);
            $own = parse_url((string) config('app.url'), PHP_URL_HOST);

            return $host === $own
                ? $match[0]
                : '<a href="'.$match[1].'" target="_blank" rel="noopener"';
        }, $html) ?? $html;

        return [$html, $toc];
    }

    /**
     * Typographie française : espace insécable avant « : ; ? ! » et à
     * l'intérieur des guillemets, pour qu'un titre ne commence jamais une
     * ligne par « : ». De même dans les montants (« 690 000 FCFA »), pour
     * qu'un nombre ne soit jamais coupé en fin de ligne.
     */
    public static function typography(string $text): string
    {
        $text = preg_replace('/ ([:;?!»])/u', "\u{00A0}$1", $text) ?? $text;

        $text = preg_replace('/« /u', "«\u{00A0}", $text) ?? $text;

        $text = preg_replace_callback(
            '/(?<!\d)\d{1,3}(?: \d{3})+(?!\d)/u',
            fn (array $match) => str_replace(' ', "\u{00A0}", $match[0]),
            $text
        ) ?? $text;

        return preg_replace('/(?<=\d) (?=FCFA\b)/u', "\u{00A0}", $text) ?? $text;
    }

    /**
     * Sections ancrées (titre h2 + texte) pour l'index de recherche.
     *
     * @return list<array{id: string, title: string, body: string}>
     */
    protected static function sections(string $html): array
    {
        $parts = preg_split('/(<h2 id="[^"]+">.*?<\/h2>)/s', $html, -1, PREG_SPLIT_DELIM_CAPTURE) ?: [];
        $sections = [];

        for ($i = 1; $i < count($parts); $i += 2) {
            preg_match('/<h2 id="([^"]+)">(.*?)<\/h2>/s', $parts[$i], $heading);
            $sections[] = [
                'id' => $heading[1],
                'title' => trim(html_entity_decode(strip_tags($heading[2]), ENT_QUOTES | ENT_HTML5, 'UTF-8')),
                'body' => trim(preg_replace('/\s+/u', ' ', html_entity_decode(strip_tags($parts[$i + 1] ?? ''), ENT_QUOTES | ENT_HTML5, 'UTF-8')) ?? ''),
            ];
        }

        return $sections;
    }
}
