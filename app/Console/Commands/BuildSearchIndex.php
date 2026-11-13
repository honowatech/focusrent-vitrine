<?php

namespace App\Console\Commands;

use App\Support\Locales;
use App\Support\SearchIndex;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\File;

/**
 * Génère l'index de la recherche publique, un fichier JSON statique par langue
 * (public/search/{locale}.json), chargé à la demande par resources/js/search.js.
 * Lancé par `npm run build` (et `npm run dev`) : aucun accès à la base de données.
 */
class BuildSearchIndex extends Command
{
    protected $signature = 'search:index {--locale=* : Langue(s) à indexer (toutes par défaut)}';

    protected $description = 'Génère l\'index JSON de la recherche publique pour chaque langue';

    public function handle(SearchIndex $index): int
    {
        $locales = $this->option('locale') ?: Locales::codes();

        foreach ($locales as $locale) {
            if (! Locales::isSupported($locale)) {
                $this->error("Langue inconnue : {$locale}");

                return self::FAILURE;
            }

            $documents = $index->build($locale);
            $path = SearchIndex::path($locale);
            File::ensureDirectoryExists(dirname($path));
            File::put($path, json_encode([
                'locale' => $locale,
                'documents' => $documents,
            ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR));

            $counts = collect($documents)->countBy('type')->map(fn ($n, $type) => "{$type} {$n}")->implode(', ');
            $this->components->info(sprintf('%s : %d documents (%s), %s Ko', $locale, count($documents), $counts, number_format(filesize($path) / 1024, 1)));
        }

        return self::SUCCESS;
    }
}
