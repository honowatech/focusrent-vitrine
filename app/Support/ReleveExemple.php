<?php

namespace App\Support;

use Illuminate\Support\Carbon;

/**
 * L'exemple de relevé annuel des loyers (données fictives), produit par
 * l'application Focus Rent et publié dans public/exemples/.
 *
 * La page d'aperçu lit le CSV publié au lieu de recopier ses chiffres : ce
 * qu'on lit à l'écran est ce que contiennent les fichiers téléchargés.
 * Régénération : docs/exemple-releve-annuel/README.md.
 */
class ReleveExemple
{
    public const ANNEE = 2026;

    /** Colonnes de montants du CSV, dans l'ordre (ReleveAnnuel::MONTANTS de l'application). */
    public const MONTANTS = ['attendu', 'recu', 'ecart', 'impaye', 'precompte', 'tva', 'penalite', 'net'];

    /** @var array<string, array<string, mixed>> */
    protected static array $memo = [];

    /** Nom du fichier publié : le français sans suffixe, les autres langues suffixées. */
    public static function fichier(string $extension, ?string $locale = null): string
    {
        $locale = self::langue($locale);
        $suffixe = $locale === Locales::default() ? '' : '-'.$locale;

        return 'exemples/exemple-releve-annuel-'.self::ANNEE.$suffixe.'.'.$extension;
    }

    public static function url(string $extension, ?string $locale = null): string
    {
        return asset(self::fichier($extension, $locale));
    }

    /** Taille lisible du fichier (« 31 ko », « 31 KB »), ou null s'il manque. */
    public static function taille(string $extension, ?string $locale = null): ?string
    {
        $chemin = public_path(self::fichier($extension, $locale));
        $unite = (app()->getLocale() === 'fr') ? 'ko' : 'KB';

        return is_file($chemin) ? max(1, (int) round(filesize($chemin) / 1024)).' '.$unite : null;
    }

    /**
     * Le relevé lu dans le CSV : en-tête, douze mois, baux, totaux.
     *
     * @return array{agence: string, arrete_le: string, devise: string,
     *     mois: list<array<string, mixed>>, totaux: array<string, int>,
     *     baux: list<array<string, mixed>>}
     */
    public static function lire(?string $locale = null): array
    {
        $locale = self::langue($locale);

        return self::$memo[$locale] ??= self::analyser(public_path(self::fichier('csv', $locale)), $locale);
    }

    protected static function langue(?string $locale): string
    {
        $locale ??= app()->getLocale();
        $chemin = public_path('exemples/exemple-releve-annuel-'.self::ANNEE.'-'.$locale.'.csv');

        return $locale !== Locales::default() && ! is_file($chemin) ? Locales::default() : $locale;
    }

    /**
     * Trois blocs séparés d'une ligne vide (docs/RELEVE_ANNUEL.md de
     * l'application) : titre, agence, date d'arrêté, devise ; les douze mois
     * et leur total ; une rangée par bail et le total.
     */
    protected static function analyser(string $chemin, string $locale): array
    {
        $contenu = (string) file_get_contents($chemin);
        $contenu = str_starts_with($contenu, "\xEF\xBB\xBF") ? substr($contenu, 3) : $contenu;
        $blocs = preg_split('/\r\n\r\n/', trim($contenu)) ?: [];
        $lignes = fn (string $bloc) => array_map(
            fn (string $ligne) => str_getcsv($ligne, ';', '"', '\\'),
            explode("\r\n", $bloc)
        );

        [$entete, $mensuel, $detail] = array_map($lignes, array_pad($blocs, 3, ''));
        $montants = fn (array $rangee, int $depart) => array_combine(
            self::MONTANTS,
            array_map('intval', array_slice($rangee, $depart, count(self::MONTANTS)))
        );

        $mois = [];
        foreach (array_slice($mensuel, 1, 12) as $rangee) {
            $mois[] = ['libelle' => ucfirst(Carbon::parse($rangee[0].'-01')->locale($locale)->isoFormat('MMMM'))]
                + $montants($rangee, 1);
        }

        $baux = [];
        foreach (array_slice($detail, 1, -1) as $rangee) {
            $baux[] = [
                'local' => $rangee[0],
                'libelle' => $rangee[1],
                'locataire' => $rangee[2],
                'bail' => $rangee[3],
                'debut' => $rangee[4],
                'fin' => $rangee[5] !== '' ? $rangee[5] : null,
            ] + $montants($rangee, 6);
        }

        return [
            'agence' => (string) ($entete[1][1] ?? ''),
            'arrete_le' => (string) ($entete[2][1] ?? ''),
            'devise' => (string) ($entete[3][1] ?? 'FCFA'),
            'mois' => $mois,
            'totaux' => $montants(end($mensuel) ?: [], 1),
            'baux' => $baux,
        ];
    }

    /** 1 234 567 ; le zéro s'écrit « — », comme dans le PDF. */
    public static function montant(int $montant, string $locale): string
    {
        if ($montant === 0) {
            return '—';
        }

        return $locale === 'fr'
            ? number_format($montant, 0, ',', "\u{202F}")
            : number_format($montant, 0, '.', ',');
    }
}
