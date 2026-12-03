<?php

namespace Tests\Feature;

use App\Support\FocusRentApi;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class SyncFormulesCommandTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        config(['focusrent.app_url' => 'https://app.test']);
        Http::preventStrayRequests();
    }

    public function test_affiche_les_formules_de_l_api(): void
    {
        Http::fake(['https://app.test/api/v1/formules' => Http::response(FormulesWebhookTest::reponseFormules())]);

        $this->artisan('focusrent:formules')
            ->expectsTable(['Code', 'Montant', 'Nom (fr)', 'Mise en avant'], [['starter', 10000, 'Starter', 'oui']])
            ->assertExitCode(0);
    }

    public function test_sans_api_affiche_un_avertissement_et_reussit(): void
    {
        Http::fake(['https://app.test/*' => Http::response('', 500)]);

        $this->artisan('focusrent:formules')
            ->expectsOutputToContain('API injoignable, affichage de secours')
            ->assertExitCode(0);
    }

    public function test_refresh_vide_le_cache_et_interroge_l_application(): void
    {
        Cache::put(FocusRentApi::CLE, ['version' => 1, 'formules' => []], 600);
        Http::fake(['https://app.test/api/v1/formules' => Http::response(FormulesWebhookTest::reponseFormules())]);

        $this->artisan('focusrent:formules', ['--refresh' => true])
            ->expectsTable(['Code', 'Montant', 'Nom (fr)', 'Mise en avant'], [['starter', 10000, 'Starter', 'oui']])
            ->assertExitCode(0);

        Http::assertSentCount(1);
        $this->assertSame(FormulesWebhookTest::reponseFormules(), Cache::get(FocusRentApi::CLE));
    }

    public function test_refresh_sans_api_echoue_meme_avec_une_reponse_de_secours(): void
    {
        $derniere = FormulesWebhookTest::reponseFormules();
        Cache::forever(FocusRentApi::CLE_DERNIERE, $derniere);
        Http::fake(['https://app.test/*' => Http::response('', 503)]);

        $this->artisan('focusrent:formules', ['--refresh' => true])
            ->expectsOutputToContain('API injoignable, affichage de secours')
            ->assertExitCode(1);

        // Le secours est conservé pour les pages de la vitrine.
        $this->assertSame($derniere, Cache::get(FocusRentApi::CLE_DERNIERE));
    }

    public function test_refresh_sans_api_ni_secours_echoue(): void
    {
        Http::fake(['https://app.test/*' => Http::response('', 500)]);

        $this->artisan('focusrent:formules', ['--refresh' => true])
            ->expectsOutputToContain('API injoignable, affichage de secours')
            ->assertExitCode(1);
    }
}
