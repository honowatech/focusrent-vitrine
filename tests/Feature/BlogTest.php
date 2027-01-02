<?php

namespace Tests\Feature;

use App\Support\Blog;
use App\Support\SearchEngine;
use App\Support\SearchIndex;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

class BlogTest extends TestCase
{
    use RefreshDatabase;

    /**
     * Les tests se placent au jour du dernier article programmé (ou
     * aujourd'hui) : un article à venir est contrôlé dès son ajout, et sa
     * parution ne change pas le résultat des tests.
     */
    protected function setUp(): void
    {
        parent::setUp();

        $dates = array_map(fn (string $file) => Blog::parse($file)['published'], $this->files());
        $this->travelTo(Carbon::parse(max([now()->toDateString(), ...$dates]))->setTime(12, 0));
    }

    /** @return list<string> */
    private function files(): array
    {
        return glob(config('blog.path').'/*.md') ?: [];
    }

    public function test_every_article_has_complete_metadata_and_images(): void
    {
        $posts = Blog::all();
        $this->assertCount(count($this->files()), $posts);

        foreach ($posts as $post) {
            $this->assertMatchesRegularExpression('/^[a-z0-9-]+$/', $post['slug']);
            $this->assertNotSame('', $post['title'], $post['slug']);
            $this->assertLessThanOrEqual(80, mb_strlen($post['seo_title']), $post['slug'].' : titre SEO trop long');
            $this->assertGreaterThanOrEqual(110, mb_strlen($post['description']), $post['slug'].' : description trop courte');
            $this->assertLessThanOrEqual(165, mb_strlen($post['description']), $post['slug'].' : description trop longue');
            $this->assertNotNull(config('blog.categories.'.$post['category']), $post['slug'].' : catégorie inconnue');
            $this->assertNotSame('', $post['image_alt'], $post['slug'].' : texte alternatif manquant');
            $this->assertNotNull(Blog::image($post), $post['slug'].' : image manquante');
            $this->assertFileExists(public_path('images/blog/'.$post['image'].'-og.jpg'));
            $this->assertNotEmpty($post['toc'], $post['slug'].' : aucun intertitre');
            $this->assertNotEmpty($post['takeaways']);
            $this->assertStringNotContainsString('<h1', $post['html'], $post['slug'].' : un seul h1 par page');
        }
    }

    public function test_internal_links_point_to_existing_articles(): void
    {
        $slugs = array_column(Blog::all(), 'slug');

        foreach (Blog::all() as $post) {
            preg_match_all('#href="/blog/([a-z0-9-]+)"#', $post['html'], $matches);
            foreach ($matches[1] as $target) {
                $this->assertContains($target, $slugs, "{$post['slug']} renvoie vers /blog/{$target}, qui n'existe pas");
            }
        }
    }

    public function test_blog_index_lists_articles_with_seo(): void
    {
        $response = $this->get('/blog');

        $response->assertOk()
            ->assertSee('<html lang="fr"', false)
            ->assertSee('<h1 class="blog-hero-title gradient-text">', false)
            ->assertSee('Loyers impayés au Cameroun', false)
            ->assertSee('rel="canonical" href="http://localhost/blog"', false)
            ->assertSee('hreflang="x-default" href="http://localhost/blog"', false)
            ->assertDontSee('rel="alternate" hreflang="en"', false)
            ->assertSee('"@type":"Blog"', false)
            ->assertSee('"@type":"CollectionPage"', false)
            ->assertSee('application/rss+xml', false)
            ->assertSee('aria-current="page"', false);
    }

    public function test_article_page_is_complete(): void
    {
        $response = $this->get('/blog/loyers-impayes-cameroun');

        $response->assertOk()
            ->assertSee("<title>Loyers impayés au Cameroun\u{00A0}: prévenir, relancer et récupérer son argent</title>", false)
            ->assertSee('<meta property="og:type" content="article">', false)
            ->assertSee('images/blog/loyers-impayes-cameroun-og.jpg', false)
            ->assertSee('article:published_time', false)
            ->assertSee('"@type":"BlogPosting"', false)
            ->assertSee('"@type":"BreadcrumbList"', false)
            ->assertSee('"wordCount":', false)
            ->assertSee('id="la-filouterie-de-loyers-ce-que-dit-le-code-penal"', false)
            ->assertSee('href="#la-filouterie-de-loyers-ce-que-dit-le-code-penal"', false)
            ->assertSee('Ce qu’il faut retenir', false)
            ->assertSee('min de lecture', false)
            ->assertSee('href="/blog/choisir-son-locataire-cameroun"', false)
            ->assertSee('rel="noopener"', false)
            ->assertSee('https://wa.me/?text=', false)
            ->assertSee('À lire aussi', false);

        $this->assertSame(1, substr_count($response->getContent(), '<h1'));
    }

    public function test_categories_and_unknown_pages(): void
    {
        $this->get('/blog/categorie/fiscalite')->assertOk()
            ->assertSee('Impôts sur les loyers au Cameroun', false)
            ->assertDontSee('Quittance de loyer', false);

        $this->get('/blog/categorie/inconnue')->assertNotFound();
        $this->get('/blog/article-inexistant')->assertNotFound();
    }

    public function test_english_blog_is_navigable_but_not_indexed(): void
    {
        $this->get('/en/blog')->assertOk()
            ->assertSee('<html lang="en"', false)
            ->assertSee('noindex, follow', false)
            ->assertSee('written in French', false)
            ->assertSee('href="http://localhost/blog/loyers-impayes-cameroun"', false);

        $this->get('/en/blog/loyers-impayes-cameroun')->assertStatus(301)->assertRedirect('/blog/loyers-impayes-cameroun');
        $this->get('/en/blog/categorie/fiscalite')->assertStatus(301)->assertRedirect('/blog/categorie/fiscalite');
    }

    public function test_navigation_links_to_the_blog(): void
    {
        $this->get('/')->assertOk()
            ->assertSee('href="http://localhost/blog"', false)
            ->assertSee('id="conseils"', false);

        $this->get('/blog/quittance-de-loyer')->assertOk()
            ->assertSee('href="http://localhost/en/blog"', false);
    }

    public function test_feed_sitemap_and_llms_include_articles(): void
    {
        $feed = $this->get('/blog/feed.xml');
        $feed->assertOk()->assertHeader('Content-Type', 'application/rss+xml; charset=UTF-8');
        $xml = simplexml_load_string($feed->getContent());
        $this->assertNotFalse($xml);
        $this->assertCount(count($this->files()), $xml->channel->item);
        $this->assertStringNotContainsString('href="/blog', $feed->getContent());

        $sitemap = $this->get('/sitemap.xml')->assertOk();
        $sitemap->assertSee('<loc>http://localhost/blog</loc>', false)
            ->assertSee('<loc>http://localhost/blog/quittance-de-loyer</loc>', false)
            ->assertSee('<loc>http://localhost/blog/categorie/fiscalite</loc>', false)
            ->assertSee('images/blog/quittance-de-loyer.webp', false)
            ->assertDontSee('/en/blog', false);

        $this->get('/llms.txt')->assertOk()->assertSee('/blog/impots-loyers-proprietaire-cameroun', false);
        $this->get('/llms-full.txt')->assertOk()
            ->assertSee("## Quittance de loyer\u{00A0}: pourquoi en remettre une à chaque paiement", false)
            ->assertSee('Un bail écrit et enregistré vous protège.', false);
    }

    public function test_search_finds_articles_in_french(): void
    {
        $ids = array_column(array_column(SearchEngine::for('fr')->search('filouterie'), 'document'), 'id');
        $this->assertNotEmpty($ids);
        $this->assertStringStartsWith('article:loyers-impayes-cameroun', $ids[0]);

        $ids = array_column(array_column(SearchEngine::for('fr')->search('précompte'), 'document'), 'id');
        $this->assertStringStartsWith('article:impots-loyers-proprietaire-cameroun', $ids[0]);

        $types = array_column(SearchIndex::build('en')['documents'], 'type');
        $this->assertNotContains('article', $types);

        $this->get('/recherche?q=quittance')->assertOk()->assertSee('id="group-article"', false);
    }

    public function test_a_scheduled_article_is_hidden_until_its_date(): void
    {
        $slug = 'bilan-annuel-loyers-proprietaire';

        $this->travelTo(Carbon::parse('2027-01-11 23:00'));
        $this->get('/blog/'.$slug)->assertNotFound();
        foreach (['/', '/blog', '/blog/categorie/fiscalite', '/blog/feed.xml', '/sitemap.xml', '/llms.txt', '/llms-full.txt'] as $page) {
            $this->get($page)->assertOk()->assertDontSee($slug, false);
        }
        $this->assertStringNotContainsString($slug, json_encode(SearchIndex::build('fr')));

        $this->travelTo(Carbon::parse('2027-01-12 08:00'));
        $this->get('/blog/'.$slug)->assertOk()->assertDontSee('Article programmé', false);
        $this->get('/blog')->assertOk()->assertSee('/blog/'.$slug, false);
    }

    public function test_a_scheduled_article_can_be_read_on_a_local_computer_only(): void
    {
        $path = '/blog/bilan-annuel-loyers-proprietaire';
        $this->travelTo(Carbon::parse('2026-12-29 12:00'));

        $this->app['env'] = 'local';
        foreach (['http://localhost', 'http://127.0.0.1:8000', 'http://focusrent.test'] as $local) {
            $this->get($local.$path)->assertOk()
                ->assertSee('Article programmé', false)
                ->assertSee('12 janvier 2027', false);
        }
        $this->get('http://localhost/blog')->assertOk()->assertSee($path, false);

        // Un serveur public resté en APP_ENV=local ne montre rien avant la date.
        $this->get('https://focusrent.cm'.$path)->assertNotFound();

        // Hors d'une page (search:index au déploiement), rien non plus.
        $this->app->instance('request', \Illuminate\Http\Request::create('http://localhost'));
        $this->assertNotContains(basename($path), array_column(Blog::all(), 'slug'));

        $this->app['env'] = 'production';
        $this->get('http://localhost'.$path)->assertNotFound();
    }

    public function test_amounts_are_never_split_across_lines(): void
    {
        $this->assertSame("2\u{00A0}160\u{00A0}000\u{00A0}FCFA", Blog::typography('2 160 000 FCFA'));
        $this->assertSame("690\u{00A0}000 reçus", Blog::typography('690 000 reçus'));
        $this->assertSame('le 12 janvier 2027, article 74 bis', Blog::typography('le 12 janvier 2027, article 74 bis'));
        $this->assertSame('en 2026 250 locataires', Blog::typography('en 2026 250 locataires'));
    }

    public function test_front_matter_parser(): void
    {
        [$meta, $body] = Blog::splitFrontMatter("---\ntitle: Un titre : avec deux-points\nfeatured: true\ntags:\n  - un\n  - \"deux : trois\"\n---\nCorps");

        $this->assertSame('Un titre : avec deux-points', $meta['title']);
        $this->assertSame("Prix\u{00A0}: «\u{00A0}10\u{00A0}»\u{00A0}?", Blog::typography('Prix : « 10 » ?'));
        $this->assertSame('true', $meta['featured']);
        $this->assertSame(['un', 'deux : trois'], $meta['tags']);
        $this->assertSame('Corps', $body);
    }
}
