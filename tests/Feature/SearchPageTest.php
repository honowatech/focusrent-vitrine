<?php

namespace Tests\Feature;

use App\Support\SearchEngine;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SearchPageTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->artisan('search:index')->assertSuccessful();
    }

    private function ids(array $results, string $type): array
    {
        return array_column($results['groups'][$type], 'id');
    }

    public function test_the_engine_finds_features_plans_and_questions_like_the_palette(): void
    {
        $engine = app(SearchEngine::class);

        $this->assertSame('feature:contrats', $this->ids($engine->search('contrat', 'fr'), 'feature')[0]);
        $this->assertSame('feature:alertes', $this->ids($engine->search('loyer', 'fr'), 'feature')[0]);
        $this->assertSame('faq:mobile-money', $this->ids($engine->search('mobile money', 'fr'), 'faq')[0]);
        $this->assertSame('feature:communication', $this->ids($engine->search('sms', 'fr'), 'feature')[0]);
        $this->assertContains('faq:prix', $this->ids($engine->search('prix', 'fr'), 'faq'));
        $this->assertSame(['plan:starter', 'plan:business', 'plan:premium'], $this->ids($engine->search('formule', 'fr'), 'plan'));

        // Sans accents, une faute de frappe tolérée, un synonyme, un mot anglais sur la version française.
        $this->assertSame('faq:demo-gratuite', $this->ids($engine->search('demo', 'fr'), 'faq')[0]);
        $this->assertSame('feature:maintenance', $this->ids($engine->search('maintenence', 'fr'), 'feature')[0]);
        $this->assertSame('feature:communication', $this->ids($engine->search('texto', 'fr'), 'feature')[0]);
        $this->assertSame('feature:contrats', $this->ids($engine->search('lease', 'fr'), 'feature')[0]);

        // En anglais.
        $this->assertSame('feature:tableaux-de-bord', $this->ids($engine->search('dashboard', 'en'), 'feature')[0]);
        $this->assertSame('feature:alertes', $this->ids($engine->search('rent', 'en'), 'feature')[0]);

        $this->assertSame(0, $engine->search('zzqqxx', 'fr')['total']);
        $this->assertSame(0, $engine->search('a', 'fr')['total']);
    }

    public function test_the_brand_name_does_not_match_every_page(): void
    {
        $engine = app(SearchEngine::class);
        $documents = count($engine->documents('en'));

        // « rent » cherche les loyers, pas « Focus Rent » présent partout.
        $this->assertLessThan($documents / 2, $engine->search('rent', 'en')['total']);
        $this->assertSame(0, $engine->search('focusrent', 'fr')['total']);
    }

    public function test_highlighting_escapes_html_and_ignores_accents(): void
    {
        $engine = app(SearchEngine::class);

        $this->assertSame(
            '<mark>Démo</mark> &lt;<mark>gratuite</mark>&gt; &amp; <mark>démo</mark>nstration',
            $engine->highlight('Démo <gratuite> & démonstration', ['demo', 'gratuite']),
        );
    }

    public function test_the_results_page_lists_grouped_results_with_highlights(): void
    {
        $this->get('/recherche?q=contrat')
            ->assertOk()
            ->assertHeader('X-Robots-Tag', 'noindex, follow')
            ->assertSee('<meta name="robots" content="noindex, follow">', false)
            ->assertSee('<link rel="canonical" href="'.locale_route('search', [], 'fr').'">', false)
            ->assertDontSee('hreflang="x-default"', false)
            ->assertSee('Résultats pour « contrat »')
            ->assertSee(__('search.groups.feature', [], 'fr'))
            ->assertSee('<mark>contrats</mark>', false)
            // Les synonymes ne tolèrent pas de faute : « contract » ne surligne pas « contact ».
            ->assertDontSee('<mark>contact</mark>', false)
            ->assertSee('href="/#contrats"', false)
            ->assertSee('10 000 FCFA /mois');

        $this->get('/en/search?q=dashboard')
            ->assertOk()
            ->assertSee('Results for “dashboard”')
            ->assertSee('href="/en#tableaux-de-bord"', false);
    }

    public function test_a_group_filter_shows_only_that_group(): void
    {
        $this->get('/recherche?q=mobile+money&type=faq')
            ->assertOk()
            ->assertSee('id="search-page-faq"', false)
            ->assertDontSee('id="search-page-page"', false)
            ->assertSee(__('search.page.back', [], 'fr'));
    }

    public function test_empty_and_initial_states(): void
    {
        $this->get('/recherche?q=zzqqxx')
            ->assertOk()
            ->assertSee('Aucun résultat pour « zzqqxx »')
            ->assertSee('href="'.locale_route('contact', [], 'fr').'"', false)
            ->assertSee('href="'.__('site.demo_url', [], 'fr').'"', false);

        $this->get('/recherche')
            ->assertOk()
            ->assertSee(__('search.page.start', [], 'fr'))
            ->assertSee('Gestion de contrats')
            ->assertSee('Premium');

        $this->get('/recherche?q=a')
            ->assertOk()
            ->assertSee('Saisissez au moins 2 caractères');
    }

    public function test_the_query_is_escaped(): void
    {
        $this->get('/recherche?q='.urlencode('<script>alert(1)</script>'))
            ->assertOk()
            ->assertDontSee('<script>alert(1)</script>', false)
            ->assertSee('&lt;script&gt;', false);

        $this->get('/recherche?q[]=x')->assertOk();
    }

    public function test_search_links_work_without_javascript(): void
    {
        $html = $this->get('/')->assertOk()->getContent();
        $page = preg_quote(locale_route('search', [], 'fr'), '#');

        // Loupe desktop, loupe mobile et champ du menu : des liens vers la page de résultats ;
        // la palette est un formulaire GET vers la même page.
        $this->assertSame(3, preg_match_all('#<a href="'.$page.'" class="[^"]*" data-search-open#', $html));
        $this->assertStringContainsString('action="'.locale_route('search', [], 'fr').'" role="search"', $html);
        $this->assertStringContainsString('name="q"', $html);

        $this->get('/en')->assertOk()->assertSee('href="'.locale_route('search', [], 'en').'"', false);
    }

    public function test_the_search_page_stays_out_of_the_sitemap_and_llms(): void
    {
        $this->get('/sitemap.xml')->assertOk()->assertDontSee('recherche')->assertDontSee('/en/search');
        $this->get('/llms.txt')->assertOk()->assertDontSee('/recherche');
    }

    public function test_the_language_switcher_keeps_the_search_page_and_query(): void
    {
        $this->get('/recherche?q=loyer')
            ->assertOk()
            ->assertSee('href="'.locale_route('search', [], 'en').'?q=loyer"', false);

        $this->get('/en/search')
            ->assertOk()
            ->assertSee('href="'.locale_route('search', [], 'fr').'"', false);
    }
}
