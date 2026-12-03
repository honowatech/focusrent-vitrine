<?php

namespace Tests\Feature;

use App\Support\FocusRentApi;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class FormulesWebhookTest extends TestCase
{
    private const SECRET = 'secret-de-test';

    private const URL = '/api/app/formules-modifiees';

    protected function setUp(): void
    {
        parent::setUp();

        config([
            'focusrent.webhook_secret' => self::SECRET,
            'focusrent.app_url' => 'https://app.test',
        ]);

        Http::preventStrayRequests();
    }

    public function test_signature_valide_vide_le_cache_sans_rappeler_l_application(): void
    {
        $ancienne = ['version' => 1, 'formules' => [['code' => 'ancienne']]];
        Cache::put(FocusRentApi::CLE, $ancienne, 600);

        Http::fake(['https://app.test/api/v1/formules' => Http::response(self::reponseFormules())]);

        // search:index écrit dans public/search : on ne l'exécute pas ici.
        // Il part après la réponse (terminating), que le test HTTP exécute.
        Artisan::shouldReceive('call')->once()->with('search:index')->andReturn(0);

        $this->envoyer()->assertNoContent();

        // L'application, qui attend notre réponse, n'est pas rappelée.
        Http::assertNothingSent();
        $this->assertNull(Cache::get(FocusRentApi::CLE));

        // Le visiteur suivant relit l'API.
        $this->assertSame(self::reponseFormules(), app(FocusRentApi::class)->formules());
    }

    public function test_reussit_meme_si_l_application_et_l_index_echouent(): void
    {
        Cache::put(FocusRentApi::CLE, ['version' => 1, 'formules' => []], 600);

        Http::fake(['https://app.test/*' => Http::response('', 500)]);
        Artisan::shouldReceive('call')->once()->with('search:index')->andThrow(new \RuntimeException('disque plein'));

        $this->envoyer()->assertNoContent();

        $this->assertNull(Cache::get(FocusRentApi::CLE));
    }

    public function test_signature_invalide_est_refusee(): void
    {
        Http::fake();
        Artisan::shouldReceive('call')->never();

        $this->envoyer(signature: 'sha256='.str_repeat('0', 64))->assertUnauthorized();

        $corps = '{"maj":"2026-12-03T10:00:00+01:00"}';
        $horodatage = (string) time();
        $mauvaisSecret = 'sha256='.hash_hmac('sha256', $horodatage.'.'.$corps, 'autre-secret');
        $this->envoyer(horodatage: $horodatage, signature: $mauvaisSecret, corps: $corps)->assertUnauthorized();

        // Signature sans le préfixe sha256=.
        $sansPrefixe = hash_hmac('sha256', $horodatage.'.'.$corps, self::SECRET);
        $this->envoyer(horodatage: $horodatage, signature: $sansPrefixe, corps: $corps)->assertUnauthorized();

        Http::assertNothingSent();
    }

    public function test_horodatage_perime_est_refuse(): void
    {
        Http::fake();
        Artisan::shouldReceive('call')->never();

        $this->envoyer(horodatage: (string) (time() - 301))->assertUnauthorized();
        $this->envoyer(horodatage: (string) (time() + 301))->assertUnauthorized();
        $this->envoyer(horodatage: 'demain')->assertUnauthorized();

        Http::assertNothingSent();
    }

    public function test_en_tetes_absents_sont_refuses(): void
    {
        Http::fake();
        Artisan::shouldReceive('call')->never();

        $this->call('POST', self::URL, [], [], [], ['CONTENT_TYPE' => 'application/json'], '{"maj":"x"}')
            ->assertUnauthorized();

        $this->call('POST', self::URL, [], [], [], [
            'CONTENT_TYPE' => 'application/json',
            'HTTP_X_FOCUSRENT_TIMESTAMP' => (string) time(),
        ], '{"maj":"x"}')->assertUnauthorized();

        Http::assertNothingSent();
    }

    public function test_secret_non_configure_desactive_le_webhook(): void
    {
        config(['focusrent.webhook_secret' => null]);
        Http::fake();
        Artisan::shouldReceive('call')->never();

        $this->envoyer()->assertStatus(503);

        Http::assertNothingSent();
    }

    /**
     * Envoie le webhook comme l'application : signature calculée sur
     * « horodatage.corps_brut » sauf si une signature est imposée.
     */
    private function envoyer(?string $horodatage = null, ?string $signature = null, ?string $corps = null): \Illuminate\Testing\TestResponse
    {
        $corps ??= '{"maj":"2026-12-03T10:00:00+01:00"}';
        $horodatage ??= (string) time();
        $signature ??= 'sha256='.hash_hmac('sha256', $horodatage.'.'.$corps, self::SECRET);

        return $this->call('POST', self::URL, [], [], [], [
            'CONTENT_TYPE' => 'application/json',
            'HTTP_ACCEPT' => 'application/json',
            'HTTP_X_FOCUSRENT_TIMESTAMP' => $horodatage,
            'HTTP_X_FOCUSRENT_SIGNATURE' => $signature,
        ], $corps);
    }

    /**
     * @return array<string, mixed>
     */
    public static function reponseFormules(): array
    {
        return json_decode('{"version":1,"devise":"XAF","essai_jours":30,"durees":[1,3,6,12],"maj":"2026-12-03T10:00:00+01:00","formules":[{"code":"starter","montant":10000,"periode":{"nombre":1,"unite":"mois"},"ordre":1,"mise_en_avant":true,"url_souscription":"https://location.focusrent.cm/souscrire/starter","icone_espaces":"home","icone_utilisateurs":"user","contenu":{"fr":{"nom":"Starter","periode":"/mois","espaces":"1 à 10 espaces à louer","utilisateurs":"01 seul utilisateur","avantages":[{"icone":"bell","texte":"Tableaux de bord"}],"bouton":"Choisir Starter","badge":null}}}]}', true);
    }
}
