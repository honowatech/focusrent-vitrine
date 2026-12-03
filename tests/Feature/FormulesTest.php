<?php

namespace Tests\Feature;

use App\Support\FocusRentApi;
use App\Support\Formules;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

/**
 * Les formules de la vitrine viennent de l'application (GET /api/v1/formules),
 * avec repli sur la dernière réponse connue puis sur les fichiers de langue.
 */
class FormulesTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Cache::flush();
        config(['focusrent.app_url' => 'https://app.test']);
    }

    protected function reponse(array $surcharges = []): array
    {
        return array_replace_recursive([
            'version' => 1,
            'devise' => 'XAF',
            'essai_jours' => 30,
            'durees' => [1, 3, 6, 12],
            'maj' => '2026-12-03T10:00:00+01:00',
            'formules' => [
                [
                    'code' => 'business',
                    'montant' => 31500,
                    'periode' => ['nombre' => 1, 'unite' => 'mois'],
                    'ordre' => 2,
                    'mise_en_avant' => true,
                    'url_souscription' => 'https://app.test/souscrire/business',
                    'icone_espaces' => 'home',
                    'icone_utilisateurs' => 'users',
                    'contenu' => [
                        'fr' => [
                            'nom' => 'Business Plus',
                            'periode' => '/mois',
                            'espaces' => 'Jusqu’à 60 espaces',
                            'utilisateurs' => 'Multi-utilisateurs',
                            'avantages' => [
                                ['icone' => 'bell', 'texte' => 'Relances SMS'],
                                ['icone' => 'icone-inconnue', 'texte' => 'Export comptable'],
                            ],
                            'bouton' => 'Je prends Business',
                            'badge' => 'Le plus choisi',
                        ],
                    ],
                ],
                [
                    'code' => 'starter',
                    'montant' => 9000,
                    'periode' => ['nombre' => 1, 'unite' => 'mois'],
                    'ordre' => 1,
                    'mise_en_avant' => false,
                    'url_souscription' => 'https://ailleurs.example/piege',
                    'icone_espaces' => 'home',
                    'icone_utilisateurs' => 'user',
                    'contenu' => [
                        'fr' => ['nom' => 'Starter', 'periode' => '/mois', 'espaces' => '1 à 10 espaces', 'utilisateurs' => '1 utilisateur', 'avantages' => [['icone' => 'bell', 'texte' => 'Tableaux de bord']], 'bouton' => 'Choisir Starter', 'badge' => null],
                        'en' => ['nom' => 'Starter EN', 'periode' => '/month', 'espaces' => '1 to 10 spaces', 'utilisateurs' => '1 user', 'avantages' => [['icone' => 'bell', 'texte' => 'Dashboards']], 'bouton' => 'Choose Starter', 'badge' => null],
                    ],
                ],
                ['code' => 'sans-contenu', 'montant' => 1, 'contenu' => []],
                ['code' => 'Code Invalide!', 'montant' => 1, 'contenu' => ['fr' => ['nom' => 'X']]],
            ],
        ], $surcharges);
    }

    public function test_cards_come_from_the_application(): void
    {
        Http::fake(['app.test/api/v1/formules' => Http::response($this->reponse())]);

        $plans = Formules::pour('fr');

        $this->assertSame(['starter', 'business'], array_column($plans, 'code'));
        $this->assertSame('31 500', $plans[1]['price']);
        $this->assertSame('Business Plus', $plans[1]['name']);
        $this->assertSame('Le plus choisi', $plans[1]['badge']);
        $this->assertTrue($plans[1]['highlighted']);
        $this->assertFalse($plans[0]['highlighted']);
        $this->assertSame('check-circle', $plans[1]['features'][1]['icon']);
        $this->assertSame('api', $plans[0]['source']);
    }

    public function test_subscription_links_stay_on_the_application(): void
    {
        Http::fake(['app.test/api/v1/formules' => Http::response($this->reponse())]);

        $plans = collect(Formules::pour('fr'))->keyBy('code');

        $this->assertSame('https://app.test/souscrire/business?duree=1&lang=fr&src=vitrine', $plans['business']['url']);
        // Une URL hors de l'application est ignorée.
        $this->assertSame('https://app.test/souscrire/starter?duree=1&lang=fr&src=vitrine', $plans['starter']['url']);
    }

    public function test_english_falls_back_to_french_content(): void
    {
        Http::fake(['app.test/api/v1/formules' => Http::response($this->reponse())]);

        $plans = collect(Formules::pour('en'))->keyBy('code');

        $this->assertSame('Starter EN', $plans['starter']['name']);
        $this->assertSame('9,000', $plans['starter']['price']);
        $this->assertSame('Business Plus', $plans['business']['name']);
        $this->assertStringContainsString('lang=en', $plans['business']['url']);
    }

    public function test_pricing_page_renders_application_cards(): void
    {
        Http::fake(['app.test/api/v1/formules' => Http::response($this->reponse())]);

        $this->get('/tarifs')
            ->assertOk()
            ->assertSee('Business Plus')
            ->assertSee('31 500')
            ->assertSee('Le plus choisi')
            ->assertSee('Je prends Business')
            ->assertSee('https://app.test/souscrire/business?duree=1&amp;lang=fr&amp;src=vitrine', false)
            ->assertSee('Tarifs Focus Rent | 9 000 à 31 500 FCFA par mois', false)
            ->assertSee('"price":"31500"', false)
            ->assertSee('1 mois d’essai gratuit', false)
            ->assertDontSee('wa.me/237674970806?text=Bonjour%20%21%20Je%20viens%20du%20site', false)
            ->assertDontSee('59 000');
    }

    public function test_last_known_answer_is_used_when_the_application_is_down(): void
    {
        Cache::forever(FocusRentApi::CLE_DERNIERE, $this->reponse());
        Http::fake(['app.test/*' => Http::response('erreur', 500)]);

        $plans = Formules::pour('fr');

        $this->assertSame('Business Plus', $plans[1]['name']);
    }

    public function test_language_files_are_the_last_resort(): void
    {
        Http::fake(['app.test/*' => Http::response('erreur', 500)]);

        $plans = Formules::pour('fr');

        $this->assertSame(['starter', 'business', 'premium'], array_column($plans, 'code'));
        $this->assertSame('10 000', $plans[0]['price']);
        $this->assertSame('local', $plans[0]['source']);
        $this->assertSame('https://app.test/souscrire/premium?duree=1&lang=fr&src=vitrine', $plans[2]['url']);
        $this->assertSame('1 mois', Formules::libelleEssai('fr'));
    }

    public function test_unknown_version_is_ignored(): void
    {
        Http::fake(['app.test/*' => Http::response(['version' => 2, 'formules' => []])]);

        $this->assertSame('local', Formules::pour('fr')[0]['source']);
    }

    public function test_answer_is_cached(): void
    {
        Http::fake(['app.test/api/v1/formules' => Http::response($this->reponse())]);

        Formules::pour('fr');
        Formules::reinitialiser();
        Formules::pour('en');

        Http::assertSentCount(1);
    }

    public function test_trial_length_and_utm_parameters(): void
    {
        Http::fake(['app.test/api/v1/formules' => Http::response($this->reponse(['essai_jours' => 21]))]);

        $this->get('/tarifs?utm_source=facebook&utm_campaign=noel')
            ->assertOk()
            ->assertSee('21 jours d’essai gratuit', false)
            ->assertSee('src=vitrine&amp;utm_source=facebook&amp;utm_campaign=noel', false);
    }

    public function test_faq_and_llms_quote_application_prices(): void
    {
        Http::fake(['app.test/api/v1/formules' => Http::response($this->reponse())]);

        $this->get('/tarifs')->assertSee('Business Plus : 31 500 FCFA /mois', false);
        $this->get('/llms.txt')->assertOk()->assertSee('Business Plus 31 500 FCFA', false);
    }
}
