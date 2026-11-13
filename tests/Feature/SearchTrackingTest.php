<?php

namespace Tests\Feature;

use App\Models\SearchQuery;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Artisan;
use Tests\TestCase;

class SearchTrackingTest extends TestCase
{
    use RefreshDatabase;

    private const BROWSER = 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/130.0 Safari/537.36';

    protected function setUp(): void
    {
        parent::setUp();

        $this->withHeader('User-Agent', self::BROWSER);
    }

    private function beacon(array $payload)
    {
        // sendBeacon : corps JSON en text/plain, sans jeton CSRF.
        return $this->call('POST', '/search/track', [], [], [], [
            'CONTENT_TYPE' => 'text/plain;charset=UTF-8',
            'HTTP_USER_AGENT' => self::BROWSER,
        ], json_encode($payload));
    }

    public function test_the_palette_records_a_search_and_the_chosen_result(): void
    {
        $this->beacon(['q' => '  Loyer  ', 'locale' => 'fr', 'results' => 10, 'clicked' => 'feature:alertes', 'position' => 2])
            ->assertNoContent();

        $search = SearchQuery::query()->sole();
        $this->assertSame('Loyer', $search->query);
        $this->assertSame('loyer', $search->normalized);
        $this->assertSame(SearchQuery::SOURCE_PALETTE, $search->source);
        $this->assertSame(10, $search->results_count);
        $this->assertSame('feature:alertes', $search->clicked_id);
        $this->assertSame('feature', $search->clicked_type);
        $this->assertSame(2, $search->clicked_position);
        $this->assertSame(64, strlen((string) $search->visitor_id));
        $this->assertFalse($search->is_bot);
    }

    public function test_invalid_beacons_are_rejected_without_recording(): void
    {
        $this->beacon(['q' => 'x', 'locale' => 'fr', 'results' => 0])->assertStatus(302);
        $this->beacon(['q' => 'loyer', 'locale' => 'de', 'results' => 0])->assertStatus(302);
        $this->beacon(['q' => 'loyer', 'locale' => 'fr', 'results' => 1, 'clicked' => 'javascript:alert(1)'])->assertStatus(302);
        $this->beacon(['q' => 'loyer', 'locale' => 'fr', 'results' => 1, 'clicked' => 'course:excel'])->assertStatus(302);

        $this->assertSame(0, SearchQuery::query()->count());
    }

    public function test_the_results_page_records_its_searches_once(): void
    {
        $this->get('/recherche?q=D%C3%A9mo')->assertOk();
        $this->get('/recherche?q=D%C3%A9mo&type=faq')->assertOk();
        $this->get('/recherche')->assertOk();
        $this->get('/en/search?q=zzqqxx')->assertOk();

        $searches = SearchQuery::query()->orderBy('id')->get();
        $this->assertCount(2, $searches);
        $this->assertSame(['demo', 'zzqqxx'], $searches->pluck('normalized')->all());
        $this->assertSame([SearchQuery::SOURCE_PAGE], $searches->pluck('source')->unique()->values()->all());
        $this->assertGreaterThan(0, $searches[0]->results_count);
        $this->assertSame(0, $searches[1]->results_count);
        $this->assertSame('en', $searches[1]->locale);
    }

    public function test_a_result_chosen_on_the_results_page_completes_its_search(): void
    {
        $html = $this->get('/recherche?q=contrat')->assertOk()->getContent();
        $search = SearchQuery::query()->sole();

        // Le jeton est dans la page ; filtres et retour le gardent, sans recompter la recherche.
        $this->assertStringContainsString('data-search-clicks="'.$search->token.'"', $html);
        $this->assertStringContainsString('data-search-result="feature:contrats"', $html);
        $this->assertStringContainsString('t='.$search->token, $html);
        $this->get('/recherche?q=contrat&type=feature&t='.$search->token)->assertOk()->assertSee('data-search-clicks="'.$search->token.'"', false);
        $this->get('/recherche?q=contrat&t='.$search->token)->assertOk();
        $this->assertSame(1, SearchQuery::query()->count());

        $this->beacon(['token' => $search->token, 'clicked' => 'feature:contrats', 'position' => 3])->assertNoContent();
        // Un seul choix compte, comme dans la palette.
        $this->beacon(['token' => $search->token, 'clicked' => 'faq:prix', 'position' => 1])->assertNoContent();

        $search->refresh();
        $this->assertSame('feature:contrats', $search->clicked_id);
        $this->assertSame('feature', $search->clicked_type);
        $this->assertSame(3, $search->clicked_position);
        $this->assertSame(1, SearchQuery::query()->count());
    }

    public function test_a_page_click_needs_a_valid_and_recent_token(): void
    {
        $old = SearchQuery::query()->create(['query' => 'loyer', 'normalized' => 'loyer', 'locale' => 'fr', 'source' => 'page', 'token' => str_repeat('A', 32), 'results_count' => 3, 'searched_at' => now()->subHours(2)]);

        $this->beacon(['token' => 'pas-un-jeton', 'clicked' => 'feature:alertes'])->assertStatus(302);
        $this->beacon(['token' => str_repeat('A', 32), 'clicked' => 'javascript:alert(1)'])->assertStatus(302);
        $this->beacon(['token' => str_repeat('A', 32), 'clicked' => 'feature:alertes'])->assertNoContent();

        $this->assertNull($old->fresh()->clicked_id);
        $this->assertSame(1, SearchQuery::query()->count());
    }

    public function test_bots_are_flagged_and_left_out_of_the_report(): void
    {
        $this->withHeader('User-Agent', 'Mozilla/5.0 (compatible; Googlebot/2.1; +http://www.google.com/bot.html)')
            ->get('/recherche?q=loyer')->assertOk();

        $this->assertTrue(SearchQuery::query()->sole()->is_bot);

        $this->actingAs(User::factory()->create())
            ->get(route('admin.searches'))
            ->assertOk()
            ->assertSee('Aucune recherche sur cette période.');
    }

    public function test_the_admin_report_lists_frequent_missing_and_chosen_searches(): void
    {
        $this->artisan('search:index')->assertSuccessful();

        foreach (['Loyer', 'loyer', 'LOYER'] as $query) {
            SearchQuery::query()->create(['query' => $query, 'normalized' => 'loyer', 'locale' => 'fr', 'source' => 'palette', 'results_count' => 10, 'clicked_id' => 'feature:alertes', 'clicked_type' => 'feature', 'clicked_position' => 1, 'searched_at' => now()]);
        }
        SearchQuery::query()->create(['query' => 'comptabilité', 'normalized' => 'comptabilite', 'locale' => 'fr', 'source' => 'page', 'results_count' => 0, 'searched_at' => now()]);
        SearchQuery::query()->create(['query' => 'ancienne', 'normalized' => 'ancienne', 'locale' => 'fr', 'source' => 'page', 'results_count' => 0, 'searched_at' => now()->subDays(60)]);

        $response = $this->actingAs(User::factory()->create())
            ->get(route('admin.searches'))
            ->assertOk()
            ->assertSee('comptabilité')
            ->assertDontSee('ancienne')
            ->assertSee('Alertes et relances')
            ->assertSee(locale_route('search', [], 'fr').'?q=comptabilit%C3%A9', false);

        $this->assertMatchesRegularExpression('#data-stat="total">.*?>4<#s', $response->getContent());
        // 1 recherche sur 4 sans résultat ; 3 choix sur 4 recherches.
        $this->assertMatchesRegularExpression('#data-stat="zero_rate">.*?>25 %<#s', $response->getContent());
        $this->assertMatchesRegularExpression('#data-stat="click_rate">.*?>75 %<#s', $response->getContent());

        $this->get(route('admin.searches', ['period' => '90']))->assertSee('ancienne');
        $this->get(route('admin.searches', ['source' => 'palette']))->assertDontSee('comptabilité');
    }

    public function test_only_signed_in_admins_see_the_report(): void
    {
        $this->get(route('admin.searches'))->assertRedirect(route('login'));
    }

    public function test_old_searches_are_pruned(): void
    {
        SearchQuery::query()->create(['query' => 'vieille', 'normalized' => 'vieille', 'locale' => 'fr', 'source' => 'page', 'results_count' => 1, 'searched_at' => now()->subMonths(14)]);
        SearchQuery::query()->create(['query' => 'recente', 'normalized' => 'recente', 'locale' => 'fr', 'source' => 'page', 'results_count' => 1, 'searched_at' => now()->subMonths(2)]);

        Artisan::call('model:prune', ['--model' => [SearchQuery::class]]);

        $this->assertSame(['recente'], SearchQuery::query()->pluck('query')->all());
    }
}
