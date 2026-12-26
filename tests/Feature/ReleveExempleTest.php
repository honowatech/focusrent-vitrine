<?php

namespace Tests\Feature;

use App\Support\Blog;
use App\Support\ReleveExemple;
use App\Support\SearchIndex;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * L'exemple de relevé annuel des loyers : fichiers produits par
 * l'application (public/exemples/), page d'aperçu, bouton de l'article
 * sur les impôts, mention sur l'accueil.
 */
class ReleveExempleTest extends TestCase
{
    use RefreshDatabase;

    private const ARTICLE = '/blog/impots-loyers-proprietaire-cameroun';

    public function test_the_tax_article_describes_the_statement_and_links_to_the_sample(): void
    {
        $response = $this->get(self::ARTICLE)->assertOk();

        $response->assertSee('relevé annuel des loyers', false)
            ->assertSee('les loyers attendus, les sommes reçues', false)
            ->assertSee('détail par local et par bail', false)
            ->assertSee('en PDF', false)
            ->assertSee('en CSV', false)
            ->assertSee('href="http://localhost/exemple-releve-annuel" class="blog-cta-secondary"', false)
            ->assertSee('Voir un exemple de bilan annuel', false)
            // La fonction n'est pas encore en ligne dans l'application : aucun lien direct.
            ->assertDontSee('location.focusrent.cm/releve-annuel', false);

        $this->assertStringContainsString('relevé annuel', Blog::find('impots-loyers-proprietaire-cameroun')['cta']['text']);
    }

    public function test_other_articles_keep_a_single_cta_button(): void
    {
        $this->get('/blog/quittance-de-loyer')->assertOk()->assertDontSee('data-blog-cta-secondary', false);
    }

    public function test_the_button_and_the_sample_files_respond(): void
    {
        $article = $this->get(self::ARTICLE)->assertOk()->getContent();
        preg_match('#<a href="([^"]+)" class="blog-cta-secondary" data-blog-cta-secondary#', $article, $bouton);
        $this->assertNotEmpty($bouton, 'Bouton « Voir un exemple de bilan annuel » introuvable');

        $page = $this->get(parse_url($bouton[1], PHP_URL_PATH))->assertOk()->getContent();

        // Les deux liens de téléchargement mènent à des fichiers publiés.
        // Le préfixe dépend d'ASSET_URL (« /public » sur l'hébergement) : seul compte le chemin sous public/.
        preg_match_all('#href="[^"]*?/(exemples/[^"]+)"[^>]*data-releve-download="(pdf|csv)"#', $page, $liens, PREG_SET_ORDER);
        $this->assertCount(2, $liens);

        foreach ($liens as [, $chemin, $format]) {
            $fichier = public_path($chemin);
            $this->assertFileExists($fichier);
            $contenu = (string) file_get_contents($fichier);
            $format === 'pdf'
                ? $this->assertStringStartsWith('%PDF-', $contenu)
                : $this->assertStringStartsWith("\xEF\xBB\xBF", $contenu);
        }
    }

    public function test_the_sample_files_are_marked_as_fictional_and_readable_in_a_spreadsheet(): void
    {
        foreach (['fr' => 'exemple fictif', 'en' => 'fictional example'] as $locale => $mention) {
            $csv = (string) file_get_contents(public_path(ReleveExemple::fichier('csv', $locale)));

            $this->assertStringStartsWith("\xEF\xBB\xBF", $csv, "{$locale} : BOM UTF-8 manquant");
            $this->assertSame(substr_count($csv, "\n"), substr_count($csv, "\r\n"), "{$locale} : fins de ligne CRLF attendues");
            $this->assertStringContainsString($mention, $csv);
            $this->assertFileExists(public_path(ReleveExemple::fichier('pdf', $locale)));

            // Montants en entiers nus, séparés par « ; ».
            foreach (explode("\r\n", trim(substr($csv, 3))) as $ligne) {
                // Mois (2026-01), locaux (A01…) et totaux ; pas l'en-tête.
                if (! preg_match('/^(\d{4}-\d{2};|Total;|[A-C]\d{2};)/', $ligne)) {
                    continue;
                }
                foreach (array_slice(str_getcsv($ligne, ';', '"', '\\'), -8) as $montant) {
                    $this->assertMatchesRegularExpression('/^-?\d+$/', $montant, "{$locale} : {$ligne}");
                }
            }
        }
    }

    public function test_the_csv_totals_add_up(): void
    {
        foreach (['fr', 'en'] as $locale) {
            $releve = ReleveExemple::lire($locale);

            $this->assertCount(12, $releve['mois']);
            $this->assertNotEmpty($releve['baux']);

            foreach (ReleveExemple::MONTANTS as $cle) {
                $this->assertSame($releve['totaux'][$cle], array_sum(array_column($releve['mois'], $cle)), "{$locale} : {$cle} par mois");
                $this->assertSame($releve['totaux'][$cle], array_sum(array_column($releve['baux'], $cle)), "{$locale} : {$cle} par bail");
            }

            $this->assertSame($releve['totaux']['attendu'] - $releve['totaux']['recu'], $releve['totaux']['ecart']);
            $this->assertGreaterThan(0, $releve['totaux']['impaye'], 'L’exemple montre un impayé');
        }
    }

    public function test_the_preview_page_in_french_and_english(): void
    {
        $fr = $this->get('/exemple-releve-annuel')->assertOk();
        $fr->assertSee('<html lang="fr"', false)
            ->assertSee('Exemple, données fictives', false)
            ->assertSee('Mois par mois', false)
            ->assertSee('Par local et par bail', false)
            ->assertSee('Décembre', false)
            ->assertSee('Les Manguiers Immobilier (exemple fictif)', false)
            ->assertSee(ReleveExemple::montant(ReleveExemple::lire('fr')['totaux']['attendu'], 'fr'), false)
            ->assertSee('exemples/exemple-releve-annuel-2026.pdf', false)
            ->assertSee('exemples/exemple-releve-annuel-2026.csv', false)
            ->assertSee('rel="canonical" href="http://localhost/exemple-releve-annuel"', false)
            ->assertSee('hreflang="en" href="http://localhost/en/exemple-releve-annuel"', false)
            ->assertSee('"associatedMedia"', false)
            ->assertSee('"@type":"BreadcrumbList"', false)
            ->assertDontSee('location.focusrent.cm/releve-annuel', false);

        $this->assertSame(1, substr_count($fr->getContent(), '<h1'));

        $this->get('/en/exemple-releve-annuel')->assertOk()
            ->assertSee('<html lang="en"', false)
            ->assertSee('Sample, fictional data', false)
            ->assertSee('December', false)
            ->assertSee('Les Manguiers Immobilier (fictional example)', false)
            ->assertSee('exemples/exemple-releve-annuel-2026-en.pdf', false)
            ->assertSee('exemples/exemple-releve-annuel-2026-en.csv', false);
    }

    public function test_the_home_page_mentions_the_statement_and_its_exports(): void
    {
        $this->get('/')->assertOk()
            ->assertSee('Tableaux de bord et relevé annuel', false)
            ->assertSee('exportable en PDF et en CSV', false)
            ->assertSee('href="http://localhost/exemple-releve-annuel"', false);

        $this->get('/en')->assertOk()
            ->assertSee('Dashboards and annual statement', false)
            ->assertSee('exportable as PDF and CSV', false)
            ->assertSee('href="http://localhost/en/exemple-releve-annuel"', false);
    }

    public function test_sitemap_llms_and_search_list_the_sample(): void
    {
        $this->get('/sitemap.xml')->assertOk()
            ->assertSee('<loc>http://localhost/exemple-releve-annuel</loc>', false)
            ->assertSee('<loc>http://localhost/en/exemple-releve-annuel</loc>', false);

        $this->get('/llms.txt')->assertOk()->assertSee('http://localhost/exemple-releve-annuel', false);
        $this->get('/llms-full.txt')->assertOk()->assertSee('Tableaux de bord et relevé annuel', false);

        foreach (['fr', 'en'] as $locale) {
            $ids = array_column(SearchIndex::build($locale)['documents'], 'id');
            $this->assertContains('page:releve', $ids);
            $this->assertContains('page:releve#lire', $ids);
        }
    }
}
