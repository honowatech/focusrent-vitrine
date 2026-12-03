<?php

namespace App\Support;

/**
 * Les formules d'abonnement telles que la vitrine les affiche.
 *
 * Seul point d'entrée des vues (cartes, tableau comparatif), du SEO
 * (JSON-LD, llms.txt) et de l'index de recherche.
 *
 * Source : l'application Focus Rent, où l'exploitant règle prix, période
 * et contenu de chaque carte (FocusRentApi). Si l'application n'a jamais
 * répondu, on retombe sur les formules de secours de lang/{fr,en}/home.php.
 *
 * Chaque formule est normalisée sous la même forme, quelle que soit sa
 * source :
 *
 *   code, name, price (formaté), price_value (int), currency, period,
 *   icon (espaces), units, users_icon, users, features [{icon, text}],
 *   button, badge, highlighted, url (souscription), source (api|local)
 */
class Formules
{
    public const ICONE_PAR_DEFAUT = 'check-circle';

    public const DUREE_PAR_DEFAUT = 1;

    /** @var array<string, list<array<string, mixed>>> */
    protected static array $memo = [];

    /**
     * @return list<array<string, mixed>>
     */
    public static function pour(?string $locale = null): array
    {
        $locale ??= app()->getLocale();

        return static::$memo[$locale] ??= static::construire($locale);
    }

    /**
     * Durée de l'essai gratuit, en jours, annoncée sous les cartes.
     */
    public static function essaiJours(): int
    {
        $api = app(FocusRentApi::class)->formules();
        $jours = (int) ($api['essai_jours'] ?? 0);

        return $jours > 0 ? $jours : (int) config('focusrent.essai_jours', 30);
    }

    /**
     * « 1 mois », « 2 mois » pour un multiple de 30 jours, sinon « 21 jours ».
     */
    public static function libelleEssai(?string $locale = null): string
    {
        $jours = static::essaiJours();

        if ($jours % 30 === 0) {
            return trans_choice('home.pricing.trial_months', intdiv($jours, 30), ['count' => intdiv($jours, 30)], $locale);
        }

        return trans_choice('home.pricing.trial_days', $jours, ['count' => $jours], $locale);
    }

    /**
     * Les cartes viennent-elles de l'application ?
     */
    public static function depuisApplication(): bool
    {
        return app(FocusRentApi::class)->formules() !== null;
    }

    /**
     * FAQ de la page Tarifs : les réponses peuvent citer `:formules` (prix
     * et contenu de chaque formule, à jour) et `:essai` (« 1 mois »), pour
     * qu'aucun prix ne reste écrit en dur dans les fichiers de langue.
     *
     * @return list<array{q: string, a: string}>
     */
    public static function faqTarifs(?string $locale = null): array
    {
        $locale ??= app()->getLocale();

        $lignes = array_map(function (array $plan) use ($locale) {
            $details = implode(', ', array_filter([$plan['units'], $plan['users']], fn ($part) => $part !== ''));

            return trim((string) __('pricing.faq_plan_line', [
                'name' => $plan['name'],
                'price' => $plan['price'],
                'currency' => $plan['currency'],
                'period' => $plan['period'],
                'details' => $details,
            ], $locale));
        }, static::pour($locale));

        $remplacements = [
            ':formules' => implode(' ', $lignes),
            ':essai' => static::libelleEssai($locale),
        ];

        return array_values(array_map(fn (array $item) => [
            'q' => static::remplir(strtr((string) $item['q'], $remplacements), $locale),
            'a' => static::remplir(strtr((string) $item['a'], $remplacements), $locale),
        ], (array) __('pricing.faq', [], $locale)));
    }

    public const MARQUEURS = [':prix_min', ':prix_max', ':prix_liste', ':tarifs', ':essai'];

    /**
     * Remplace dans un texte de langue les marqueurs de prix par les valeurs
     * à jour de l'application, pour qu'aucun prix ne reste écrit en dur
     * (titre et description SEO, chapeau de la page Tarifs, llms.txt) :
     *
     *   :prix_min, :prix_max  « 10 000 », « 59 000 »
     *   :prix_liste           « 10 000, 28 000 ou 59 000 »
     *   :tarifs               « Starter 10 000 FCFA (1 à 10 espaces…) ; Business … »
     *   :essai                « 1 mois »
     */
    public static function remplir(string $texte, ?string $locale = null): string
    {
        $present = false;
        foreach (self::MARQUEURS as $marqueur) {
            if (str_contains($texte, $marqueur)) {
                $present = true;
                break;
            }
        }

        if (! $present) {
            return $texte;
        }

        $locale ??= app()->getLocale();
        $plans = static::pour($locale);
        $montants = array_column($plans, 'price_value');
        sort($montants);
        $prix = array_map(fn (int $m) => static::prix($m, $locale), array_values(array_unique($montants)));

        $liste = match (count($prix)) {
            0 => '',
            1 => $prix[0],
            default => implode(', ', array_slice($prix, 0, -1)).' '.__('home.pricing.or', [], $locale).' '.end($prix),
        };

        $tarifs = implode(' ; ', array_map(function (array $plan) {
            $details = implode(', ', array_filter([$plan['units'], $plan['users']], fn ($part) => $part !== ''));

            return trim($plan['name'].' '.$plan['price'].' '.$plan['currency'].($details !== '' ? ' ('.$details.')' : ''));
        }, $plans));

        // Les plus longs d'abord : « :prix_liste » avant un éventuel préfixe commun.
        return strtr($texte, [
            ':prix_liste' => $liste,
            ':prix_min' => $prix[0] ?? '',
            ':prix_max' => $prix !== [] ? end($prix) : '',
            ':tarifs' => $tarifs,
            ':essai' => static::libelleEssai($locale),
        ]);
    }

    /**
     * Lignes « Facturation et souscription », avec la durée de l'essai.
     *
     * @return list<string>
     */
    public static function facturation(?string $locale = null): array
    {
        return array_values(array_map(
            fn ($ligne) => static::remplir((string) $ligne, $locale),
            (array) __('pricing.billing', [], $locale)
        ));
    }

    /**
     * Oublie les formules calculées pendant cette requête (tests, webhook).
     */
    public static function reinitialiser(): void
    {
        static::$memo = [];
    }

    /**
     * @return list<array<string, mixed>>
     */
    protected static function construire(string $locale): array
    {
        $api = app(FocusRentApi::class)->formules();

        $formules = $api !== null
            ? static::depuisApi($api, $locale)
            : static::depuisFichiers($locale);

        usort($formules, fn (array $a, array $b) => [$a['ordre'], $a['price_value']] <=> [$b['ordre'], $b['price_value']]);

        if ($formules !== [] && ! in_array(true, array_column($formules, 'highlighted'), true)) {
            $formules[0]['highlighted'] = true;
        }

        return array_map(function (array $formule) {
            unset($formule['ordre']);

            return $formule;
        }, $formules);
    }

    /**
     * @param  array<string, mixed>  $api
     * @return list<array<string, mixed>>
     */
    protected static function depuisApi(array $api, string $locale): array
    {
        $formules = [];

        foreach ($api['formules'] as $brute) {
            if (! is_array($brute)) {
                continue;
            }

            $code = static::code($brute['code'] ?? null);
            $contenus = is_array($brute['contenu'] ?? null) ? $brute['contenu'] : [];
            $contenu = is_array($contenus[$locale] ?? null) ? $contenus[$locale] : ($contenus['fr'] ?? null);

            if ($code === null || ! is_array($contenu) || trim((string) ($contenu['nom'] ?? '')) === '') {
                continue;
            }

            $montant = (int) round((float) ($brute['montant'] ?? 0));
            $nom = static::texte($contenu['nom'], 40);

            $formules[] = [
                'code' => $code,
                'name' => $nom,
                'price' => static::prix($montant, $locale),
                'price_value' => $montant,
                'currency' => (string) __('home.pricing.currency', [], $locale),
                'period' => static::texte($contenu['periode'] ?? null, 20) ?: (string) __('home.pricing.period', [], $locale),
                'icon' => static::icone($brute['icone_espaces'] ?? null),
                'units' => static::texte($contenu['espaces'] ?? null, 80),
                'users_icon' => static::icone($brute['icone_utilisateurs'] ?? null),
                'users' => static::texte($contenu['utilisateurs'] ?? null, 80),
                'features' => static::avantages($contenu['avantages'] ?? []),
                'button' => static::texte($contenu['bouton'] ?? null, 40) ?: (string) __('home.pricing.choose', ['name' => $nom], $locale),
                'badge' => static::texte($contenu['badge'] ?? null, 30) ?: null,
                'highlighted' => (bool) ($brute['mise_en_avant'] ?? false),
                'url' => static::urlSouscription($code, $locale, $brute['url_souscription'] ?? null),
                'source' => 'api',
                'ordre' => (int) ($brute['ordre'] ?? 0),
            ];
        }

        return $formules;
    }

    /**
     * @return list<array<string, mixed>>
     */
    protected static function depuisFichiers(string $locale): array
    {
        $formules = [];
        $ordre = 0;

        foreach ((array) __('home.pricing.plans', [], $locale) as $code => $plan) {
            $ordre++;
            $code = static::code(is_string($code) ? $code : ($plan['code'] ?? null));

            if ($code === null || ! is_array($plan)) {
                continue;
            }

            $montant = (int) ($plan['price_value'] ?? 0);

            $formules[] = [
                'code' => $code,
                'name' => (string) $plan['name'],
                'price' => static::prix($montant, $locale),
                'price_value' => $montant,
                'currency' => (string) __('home.pricing.currency', [], $locale),
                'period' => (string) __('home.pricing.period', [], $locale),
                'icon' => static::icone($plan['icon'] ?? null),
                'units' => (string) ($plan['units'] ?? ''),
                'users_icon' => static::icone($plan['users_icon'] ?? null),
                'users' => (string) ($plan['users'] ?? ''),
                'features' => static::avantages($plan['features'] ?? []),
                'button' => (string) __('home.pricing.choose', ['name' => $plan['name']], $locale),
                'badge' => null,
                'highlighted' => (bool) ($plan['highlighted'] ?? false),
                'url' => static::urlSouscription($code, $locale),
                'source' => 'local',
                'ordre' => $ordre,
            ];
        }

        return $formules;
    }

    /**
     * Lien « Choisir » : la souscription de l'application, avec la durée,
     * la langue et l'origine. Les paramètres utm_* de la visite suivent.
     */
    public static function urlSouscription(string $code, string $locale, mixed $base = null): string
    {
        $appUrl = (string) config('focusrent.app_url');
        $base = is_string($base) && static::estUrlDeLApplication($base, $appUrl)
            ? $base
            : $appUrl.'/souscrire/'.rawurlencode($code);

        $parametres = [
            'duree' => static::DUREE_PAR_DEFAUT,
            'lang' => $locale,
            'src' => 'vitrine',
        ];

        $requete = request();
        foreach (['utm_source', 'utm_medium', 'utm_campaign'] as $cle) {
            $valeur = $requete?->query($cle);
            if (is_string($valeur) && $valeur !== '' && strlen($valeur) <= 100) {
                $parametres[$cle] = $valeur;
            }
        }

        return $base.(str_contains($base, '?') ? '&' : '?').http_build_query($parametres);
    }

    /**
     * L'URL fournie par l'API pointe bien vers l'application en HTTP(S) :
     * on n'envoie jamais un visiteur ailleurs sur la foi d'une réponse.
     */
    protected static function estUrlDeLApplication(string $url, string $appUrl): bool
    {
        $hote = parse_url($url, PHP_URL_HOST);
        $schema = parse_url($url, PHP_URL_SCHEME);

        return in_array($schema, ['http', 'https'], true)
            && is_string($hote)
            && strcasecmp($hote, (string) parse_url($appUrl, PHP_URL_HOST)) === 0;
    }

    public static function prix(int $montant, string $locale): string
    {
        return $locale === 'fr'
            ? number_format($montant, 0, ',', ' ')
            : number_format($montant, 0, '.', ',');
    }

    protected static function code(mixed $code): ?string
    {
        return is_string($code) && preg_match('/^[a-z0-9][a-z0-9_-]{0,39}$/', $code) ? $code : null;
    }

    public static function icone(mixed $nom): string
    {
        return is_string($nom) && preg_match('/^[a-z0-9-]+$/', $nom) && is_file(resource_path('svg/'.$nom.'.svg'))
            ? $nom
            : self::ICONE_PAR_DEFAUT;
    }

    protected static function texte(mixed $valeur, int $max): string
    {
        if (! is_string($valeur) && ! is_numeric($valeur)) {
            return '';
        }

        return mb_substr(trim(strip_tags((string) $valeur)), 0, $max);
    }

    /**
     * @return list<array{icon: string, text: string}>
     */
    protected static function avantages(mixed $avantages): array
    {
        if (! is_array($avantages)) {
            return [];
        }

        $liste = [];

        foreach (array_slice($avantages, 0, 8) as $avantage) {
            $texte = static::texte(is_array($avantage) ? ($avantage['texte'] ?? $avantage['text'] ?? null) : $avantage, 120);

            if ($texte !== '') {
                $liste[] = [
                    'icon' => static::icone(is_array($avantage) ? ($avantage['icone'] ?? $avantage['icon'] ?? null) : null),
                    'text' => $texte,
                ];
            }
        }

        return $liste;
    }
}
