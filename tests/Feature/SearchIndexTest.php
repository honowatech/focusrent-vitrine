<?php

namespace Tests\Feature;

use App\Support\Locales;
use App\Support\SearchIndex;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SearchIndexTest extends TestCase
{
    use RefreshDatabase;

    public function test_the_command_writes_one_index_per_locale_with_every_kind_of_document(): void
    {
        $this->artisan('search:index')->assertSuccessful();

        foreach (Locales::codes() as $locale) {
            $path = SearchIndex::path($locale);
            $this->assertFileExists($path);

            $index = json_decode((string) file_get_contents($path), true, flags: JSON_THROW_ON_ERROR);
            $this->assertSame($locale, $index['locale']);

            $documents = collect($index['documents']);
            $this->assertSame($documents->count(), $documents->pluck('id')->unique()->count(), "Identifiants en double ({$locale})");

            foreach (config('search.groups') as $type) {
                $this->assertTrue($documents->contains('type', $type), "Aucun document {$type} ({$locale})");
            }

            // Même identifiant d'une langue à l'autre : le rapport regroupe les clics.
            $this->assertNotNull($documents->firstWhere('id', 'feature:contrats'));
            $this->assertNotNull($documents->firstWhere('id', 'faq:mobile-money'));

            $plan = $documents->firstWhere('id', 'plan:starter');
            $this->assertMatchesRegularExpression('/^10.000 (FCFA|XAF) /u', $plan['price']);
            $this->assertNotEmpty($plan['units']);
            $this->assertNotEmpty($plan['users']);

            $documents->each(function (array $document) use ($locale) {
                $this->assertStringStartsWith($locale === Locales::default() ? '/' : '/'.$locale, $document['url']);
                $this->assertNotSame('', $document['title']);
                $this->assertLessThanOrEqual(161, mb_strlen($document['excerpt']), $document['id']);
                $this->assertStringNotContainsString('](', $document['body'], "Markdown résiduel dans {$document['id']}");
                $this->assertStringNotContainsString('**', $document['body'], "Markdown résiduel dans {$document['id']}");
                $this->assertStringNotContainsString('<', $document['body'].$document['excerpt'], "HTML résiduel dans {$document['id']}");
            });

            // Pas de tarif en texte libre hors des formules : le prix n'est qu'une métadonnée.
            $documents->where('type', '!=', 'plan')->each(function (array $document) {
                $this->assertDoesNotMatchRegularExpression('/FCFA|XAF|\bCFA\b/u', $document['excerpt'].$document['body'], $document['id']);
            });

            // Une section de page mène à son ancre, pas au haut de la page.
            $documents->filter(fn (array $document) => str_contains($document['id'], '#'))
                ->each(fn (array $document) => $this->assertStringContainsString('#', $document['url'], "Section sans ancre : {$document['id']}"));

            // Chaque adresse répond 200 et chaque ancre existe dans la page.
            $documents->groupBy(fn (array $document) => strtok($document['url'], '#'))
                ->each(function ($group, string $path) {
                    $html = $this->get($path)->assertOk()->getContent();

                    $group->pluck('url')
                        ->map(fn (string $url) => parse_url($url, PHP_URL_FRAGMENT))
                        ->filter()
                        ->unique()
                        ->each(fn (string $anchor) => $this->assertStringContainsString('id="'.$anchor.'"', $html, "Ancre #{$anchor} absente de {$path}"));
                });
        }
    }

    public function test_the_layout_points_to_the_index_of_the_current_locale(): void
    {
        $this->artisan('search:index')->assertSuccessful();

        $this->get('/')->assertOk()
            ->assertSee('data-search-index="'.asset('search/fr.json'), false)
            ->assertSee('role="listbox"', false);

        $this->get('/en')->assertOk()
            ->assertSee('data-search-index="'.asset('search/en.json'), false);
    }
}
