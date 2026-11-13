<?php

namespace App\Support;

use Illuminate\Support\Str;
use Normalizer;

/**
 * Recherche côté serveur (page /recherche, /en/search, repli sans JavaScript) sur le même index que
 * la palette : public/search/{locale}.json, ou à défaut un index construit à la volée.
 *
 * Même comportement que resources/js/search.js (config/search.php) : mots comparés sans
 * accents, préfixe, une faute tolérée à partir de 5 lettres, tous les mots requis (à
 * défaut, au moins un), synonymes, pondération intitulé > extrait > corps.
 */
class SearchEngine
{
    private const EXACT = 1.0;

    private const PREFIX = 0.6;

    private const FUZZY = 0.4;

    private const SYNONYM = 0.85;

    // Un synonyme court (« sms », « mtn ») ne cherche que le mot entier, et aucun synonyme ne tolère
    // de faute : « contract » ne doit pas trouver « contact ».
    private const SYNONYM_PREFIX_MIN = 4;

    /** @var array<string, list<array<string, mixed>>> */
    private array $documents = [];

    /** @var array<string, array<string, array<string, list<string>>>> */
    private array $tokens = [];

    /** @var array<string, array<string, true>> */
    private array $vocabulary = [];

    public function __construct(private SearchIndex $index) {}

    /**
     * Résultats groupés par type, dans l'ordre de config('search.groups'), meilleurs d'abord.
     *
     * @return array{query: string, terms: list<string>, total: int, groups: array<string, list<array<string, mixed>>>}
     */
    public function search(string $query, ?string $locale = null): array
    {
        $locale ??= app()->getLocale();
        $query = Str::limit(trim(preg_replace('/\s+/u', ' ', $query) ?? ''), (int) config('search.max_chars', 80), '');
        $groups = array_fill_keys((array) config('search.groups'), []);

        if (mb_strlen($query) < (int) config('search.min_chars', 2)) {
            return ['query' => $query, 'terms' => [], 'total' => 0, 'groups' => $groups];
        }

        $scores = [];
        $terms = [];
        $collect = function (array $hits, float $weight) use (&$scores, &$terms) {
            foreach ($hits as $id => [$score, $matched]) {
                $scores[$id] = max($scores[$id] ?? 0, $score * $weight);
                $terms = array_merge($terms, $matched);
            }
        };

        $hits = $this->run($query, $locale, all: true);
        $collect($hits ?: $this->run($query, $locale, all: false), 1.0);
        foreach ($this->variants($query) as $variant) {
            $collect($this->run($variant, $locale, all: true, prefixMin: self::SYNONYM_PREFIX_MIN, fuzzy: false), self::SYNONYM);
        }

        arsort($scores);
        $byId = collect($this->documents($locale))->keyBy('id');
        foreach ($scores as $id => $score) {
            $document = $byId[$id];
            $groups[$document['type']][] = $document + ['score' => round($score, 3)];
        }

        return [
            'query' => $query,
            'terms' => array_values(array_unique($terms)),
            'total' => count($scores),
            'groups' => $groups,
        ];
    }

    /**
     * Documents de l'index de la langue (fichier généré au build, sinon construit à la volée).
     *
     * @return list<array<string, mixed>>
     */
    public function documents(string $locale): array
    {
        if (isset($this->documents[$locale])) {
            return $this->documents[$locale];
        }

        $path = SearchIndex::path($locale);
        $documents = is_file($path)
            ? (array) (json_decode((string) file_get_contents($path), true)['documents'] ?? [])
            : $this->index->build($locale);

        return $this->documents[$locale] = $documents;
    }

    /**
     * Texte HTML échappé, termes surlignés (<mark>) sans tenir compte des accents ni de la casse,
     * au début d'un mot.
     *
     * @param  list<string>  $terms
     */
    public function highlight(string $text, array $terms): string
    {
        $html = '';
        $cursor = 0;

        foreach ($this->ranges($text, $terms) as [$start, $end]) {
            $html .= e(mb_substr($text, $cursor, $start - $cursor)).'<mark>'.e(mb_substr($text, $start, $end - $start)).'</mark>';
            $cursor = $end;
        }

        return $html.e(mb_substr($text, $cursor));
    }

    /**
     * Extrait affiché : celui de l'index s'il contient un terme, sinon un passage du corps
     * autour du premier terme trouvé.
     *
     * @param  array<string, mixed>  $document
     * @param  list<string>  $terms
     */
    public function snippet(array $document, array $terms): string
    {
        $excerpt = (string) $document['excerpt'];
        $body = (string) ($document['body'] ?? '');

        if ($terms === [] || $this->ranges($excerpt, $terms) !== [] || $body === '') {
            return $excerpt;
        }

        $first = $this->ranges($body, $terms)[0] ?? null;
        if ($first === null) {
            return $excerpt;
        }

        $length = mb_strlen($body);
        $start = max(0, $first[0] - 60);
        $end = min($length, $start + 170);
        if ($start > 0) {
            $space = mb_strpos($body, ' ', $start);
            $start = $space === false ? $start : $space + 1;
        }
        if ($end < $length) {
            $space = mb_strrpos(mb_substr($body, 0, $end), ' ');
            $end = $space ?: $end;
        }

        return ($start > 0 ? '…' : '')
            .preg_replace('/\s*\R\s*/u', ' · ', mb_substr($body, $start, $end - $start))
            .($end < $length ? '…' : '');
    }

    /**
     * Minuscules sans accents (é → e, Œ → oe…).
     */
    public static function fold(string $text): string
    {
        if (class_exists(Normalizer::class)) {
            $text = (string) preg_replace('/\p{Mn}+/u', '', (string) Normalizer::normalize($text, Normalizer::FORM_D));
        } else {
            $text = Str::ascii($text);
        }

        return mb_strtolower(strtr($text, ['œ' => 'oe', 'Œ' => 'oe', 'æ' => 'ae', 'Æ' => 'ae']));
    }

    /**
     * Texte d'un champ cherchable, sans les expressions ignorées (nom de la marque).
     */
    public static function searchable(string $text): string
    {
        foreach ((array) config('search.ignored_phrases', []) as $phrase) {
            $pattern = '/'.implode('\s*', array_map(fn (string $word) => preg_quote($word, '/'), explode(' ', $phrase))).'/iu';
            $text = (string) preg_replace($pattern, ' ', $text);
        }

        return $text;
    }

    /**
     * Mots indexables d'un texte : sans accents, d'au moins deux caractères, hors mots vides.
     *
     * @return list<string>
     */
    public static function terms(string $text): array
    {
        $stop = array_flip((array) config('search.stop_words', []));
        $words = preg_split('/[^\p{L}\p{N}]+/u', static::fold($text), -1, PREG_SPLIT_NO_EMPTY) ?: [];

        return array_values(array_filter($words, fn (string $word) => mb_strlen($word) >= 2 && ! isset($stop[$word])));
    }

    /**
     * Documents qui contiennent les mots de la requête (tous, ou au moins un), avec leur score
     * et les mots de l'index qui ont correspondu.
     *
     * @return array<string, array{0: float, 1: list<string>}>
     */
    private function run(string $query, string $locale, bool $all, int $prefixMin = 2, bool $fuzzy = true): array
    {
        $terms = array_values(array_unique(static::terms($query)));
        if ($terms === []) {
            return [];
        }

        $boost = (array) config('search.boost');
        $prefixWeights = array_map(fn (string $term) => $this->prefixWeight($term, $locale), $terms);
        $hits = [];

        foreach ($this->tokenized($locale) as $id => $fields) {
            $score = 0.0;
            $matched = [];
            $found = 0;

            foreach ($terms as $t => $term) {
                $best = 0.0;
                foreach ($fields as $field => $words) {
                    [$quality, $word] = $this->match($term, $words, $prefixMin, $prefixWeights[$t], $fuzzy);
                    if ($quality > 0) {
                        $score += $quality * (float) ($boost[$field] ?? 1);
                        $best = max($best, $quality);
                        $matched[] = $word;
                    }
                }
                $found += $best > 0 ? 1 : 0;
            }

            if ($found > 0 && (! $all || $found === count($terms))) {
                $hits[$id] = [$score * $found / count($terms), array_values(array_unique($matched))];
            }
        }

        return $hits;
    }

    /**
     * Meilleure correspondance d'un mot de la requête parmi les mots d'un champ.
     *
     * @param  list<string>  $words
     * @return array{0: float, 1: string}
     */
    private function match(string $term, array $words, int $prefixMin, float $prefixWeight = 1.0, bool $fuzzy = true): array
    {
        $best = [0.0, ''];
        $length = mb_strlen($term);
        $prefix = $length >= $prefixMin;
        $prefixQuality = self::PREFIX * $prefixWeight;

        foreach ($words as $word) {
            if ($word === $term) {
                return [self::EXACT, $word];
            }
            if ($prefix && $best[0] < $prefixQuality && str_starts_with($word, $term)) {
                $best = [$prefixQuality, $word];
            } elseif ($fuzzy && $best[0] < self::FUZZY && $length >= 5 && abs(mb_strlen($word) - $length) <= 1 && levenshtein($term, $word) <= 1) {
                $best = [self::FUZZY, $word];
            }
        }

        return $best;
    }

    /**
     * Poids d'un préfixe pour ce mot : réduit si le mot existe tel quel dans l'index
     * (« excel » ne doit pas classer « excellence » devant les pages sur Excel).
     */
    private function prefixWeight(string $term, string $locale): float
    {
        $rule = (array) config('search.known_word');
        if (mb_strlen($term) < (int) ($rule['min_chars'] ?? 4)) {
            return 1.0;
        }

        $this->vocabulary[$locale] ??= array_fill_keys(
            collect($this->tokenized($locale))->flatten()->unique()->all(),
            true,
        );

        return isset($this->vocabulary[$locale][$term]) ? (float) ($rule['prefix_weight'] ?? 0.25) : 1.0;
    }

    /**
     * Mots de chaque champ cherchable, par document (calculés une fois par requête HTTP).
     *
     * @return array<string, array<string, list<string>>>
     */
    private function tokenized(string $locale): array
    {
        return $this->tokens[$locale] ??= collect($this->documents($locale))
            ->mapWithKeys(fn (array $document) => [$document['id'] => [
                'label' => static::terms(static::searchable((string) ($document['section'] ?: $document['title']))),
                'title' => static::terms(static::searchable((string) $document['title'])),
                'excerpt' => static::terms(static::searchable((string) $document['excerpt'])),
                'domain' => static::terms(static::searchable((string) ($document['domain'] ?? ''))),
                'body' => array_values(array_unique(static::terms(static::searchable((string) ($document['body'] ?? ''))))),
            ]])
            ->all();
    }

    /**
     * Requêtes élargies par la table de synonymes (mot ou expression entière).
     *
     * @return list<string>
     */
    private function variants(string $query): array
    {
        $normalized = trim((string) preg_replace('/\s+/u', ' ', static::fold($query)));
        $variants = [];

        foreach ((array) config('search.synonyms') as $group) {
            foreach ($group as $term) {
                $pattern = '/(^|\s)'.preg_quote($term, '/').'(?=\s|$)/u';
                if (! preg_match($pattern, $normalized)) {
                    continue;
                }
                foreach ($group as $other) {
                    if ($other !== $term) {
                        $variants[] = (string) preg_replace($pattern, '$1'.$other, $normalized);
                    }
                }
            }
        }

        return array_values(array_diff(array_unique($variants), [$normalized]));
    }

    /**
     * Plages (en caractères) des termes trouvés au début d'un mot, sans chevauchement.
     *
     * @param  list<string>  $terms
     * @return list<array{0: int, 1: int}>
     */
    private function ranges(string $text, array $terms): array
    {
        // Texte replié caractère par caractère, avec la position d'origine de chaque caractère replié.
        $folded = '';
        $map = [];
        foreach (mb_str_split($text) as $index => $char) {
            foreach (mb_str_split(static::fold($char)) as $piece) {
                $folded .= $piece;
                $map[] = $index;
            }
        }

        $found = [];
        foreach ($terms as $term) {
            if (mb_strlen($term) < 2) {
                continue;
            }
            $offset = 0;
            while (($position = mb_strpos($folded, $term, $offset)) !== false) {
                $before = $position > 0 ? mb_substr($folded, $position - 1, 1) : '';
                if ($before === '' || ! preg_match('/[\p{L}\p{N}]/u', $before)) {
                    $found[] = [$map[$position], $map[$position + mb_strlen($term) - 1] + 1];
                }
                $offset = $position + mb_strlen($term);
            }
        }

        usort($found, fn (array $a, array $b) => $a[0] <=> $b[0] ?: $b[1] <=> $a[1]);

        $ranges = [];
        foreach ($found as $range) {
            if ($ranges === [] || $range[0] >= end($ranges)[1]) {
                $ranges[] = $range;
            }
        }

        return $ranges;
    }
}
