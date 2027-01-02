@php
    use App\Support\Blog;
    use App\Support\BlogSeo;

    $url = Blog::url($post);
    $image = Blog::image($post);
    $categoryName = Blog::categoryName($post['category']);
    $categoryUrl = BlogSeo::categoryUrl($post['category']);
    $shareText = $post['title'];
    $shares = [
        ['network' => 'WhatsApp', 'icon' => 'whatsapp', 'href' => 'https://wa.me/?text='.rawurlencode($shareText.' '.$url)],
        ['network' => 'Facebook', 'icon' => 'facebook', 'href' => 'https://www.facebook.com/sharer/sharer.php?u='.rawurlencode($url)],
        ['network' => 'LinkedIn', 'icon' => 'linkedin', 'href' => 'https://www.linkedin.com/sharing/share-offsite/?url='.rawurlencode($url)],
        ['network' => 'X', 'icon' => 'twitter', 'href' => 'https://twitter.com/intent/tweet?text='.rawurlencode($shareText).'&url='.rawurlencode($url).'&via=honowa6'],
    ];
    $ctaUrl = str_starts_with($post['cta']['url'], 'http') ? $post['cta']['url'] : url($post['cta']['url']);
    $ctaSecondaryUrl = $post['cta']['secondary_url'] === '' || str_starts_with($post['cta']['secondary_url'], 'http')
        ? $post['cta']['secondary_url']
        : url($post['cta']['secondary_url']);
@endphp
<x-layout
    :title="$post['seo_title']"
    :description="$post['description']"
    :canonical="$url"
    :alternates="BlogSeo::alternates($url)"
    :json-ld="BlogSeo::article($post)"
    og-type="article"
    :og-image="$image['og'] ?? null"
    :og-image-alt="$post['image_alt']">
    @push('head')
    <meta property="article:published_time" content="{{ $post['published'] }}T08:00:00+01:00">
    <meta property="article:modified_time" content="{{ $post['updated'] }}T08:00:00+01:00">
    <meta property="article:section" content="{{ $categoryName }}">
    @foreach ($post['tags'] as $tag)
    <meta property="article:tag" content="{{ $tag }}">
    @endforeach
    <meta name="keywords" content="{{ implode(', ', array_unique(array_filter(array_merge([$post['keyword']], $post['tags'])))) }}">
    @if ($image)
    <link rel="preload" as="image" href="{{ $image['src'] }}" imagesrcset="{{ $image['srcset'] }}" imagesizes="(min-width: 1024px) 896px, 100vw" fetchpriority="high">
    @endif
    @endpush

    <x-header />

    <div class="blog-progress" aria-hidden="true"><span data-blog-progress></span></div>

    <main id="main-content" class="blog-shell">
        <article class="blog-article" data-blog-article>
            <header class="blog-article-head">
                <div class="blog-container blog-narrow">
                    <nav aria-label="{{ __('blog.breadcrumb') }}" class="blog-breadcrumb">
                        <ol>
                            <li><a href="{{ locale_route('index') }}">{{ __('site.nav.home') }}</a></li>
                            <li><a href="{{ BlogSeo::indexUrl() }}">{{ __('blog.nav') }}</a></li>
                            <li><a href="{{ $categoryUrl }}">{{ $categoryName }}</a></li>
                        </ol>
                    </nav>
                    <a href="{{ $categoryUrl }}" class="blog-chip">{{ $categoryName }}</a>
                    <h1 class="blog-article-title">{{ $post['title'] }}</h1>
                    <p class="blog-lead">{{ $post['excerpt'] }}</p>
                    <div class="blog-byline">
                        <img src="{{ asset('images/logo.svg') }}" alt="" width="40" height="40" class="blog-byline-logo">
                        <div>
                            <p class="font-semibold text-white">{{ __('blog.by') }} <a href="{{ locale_route('about') }}" rel="author" class="hover:text-[#FC912C]">{{ __('blog.author') }}</a></p>
                            <p class="blog-byline-meta">
                                <time datetime="{{ $post['published'] }}">{{ __('blog.published', ['date' => Blog::formatDate($post['published'])]) }}</time>
                                @if ($post['updated'] !== $post['published'])
                                    <span aria-hidden="true">·</span>
                                    <time datetime="{{ $post['updated'] }}">{{ __('blog.updated', ['date' => Blog::formatDate($post['updated'])]) }}</time>
                                @endif
                                <span aria-hidden="true">·</span>
                                <span><x-icon name="clock" class="mr-1" />{{ trans('blog.minutes', ['count' => $post['minutes']]) }}</span>
                            </p>
                        </div>
                    </div>
                </div>
                @if ($image)
                    <figure class="blog-cover blog-container">
                        <img src="{{ $image['src'] }}" srcset="{{ $image['srcset'] }}" sizes="(min-width: 1024px) 896px, 100vw"
                            alt="{{ $image['alt'] }}" width="{{ $image['width'] }}" height="{{ $image['height'] }}"
                            fetchpriority="high" decoding="async">
                    </figure>
                @endif
            </header>

            <div class="blog-container blog-layout">
                <aside class="blog-aside">
                    @if (count($post['toc']) > 1)
                        <details class="blog-toc" open data-blog-toc>
                            <summary>{{ __('blog.toc') }}</summary>
                            <nav aria-label="{{ __('blog.toc') }}">
                                <ol>
                                    @foreach ($post['toc'] as $entry)
                                        <li><a href="#{{ $entry['id'] }}" data-toc-link>{{ $entry['title'] }}</a></li>
                                    @endforeach
                                    @if ($post['takeaways'] !== [])
                                        <li><a href="#a-retenir" data-toc-link>{{ __('blog.takeaways') }}</a></li>
                                    @endif
                                </ol>
                            </nav>
                        </details>
                    @endif
                    <div class="blog-share blog-share-aside">
                        <p class="blog-share-title">{{ __('blog.share') }}</p>
                        @include('blog.partials.share')
                    </div>
                </aside>

                <div class="blog-main">
                    @if (Blog::isScheduled($post))
                        <aside class="blog-notice" role="note">
                            <x-icon name="clock" class="blog-notice-icon" />
                            <p><strong>{{ __('blog.scheduled') }} :</strong> {{ __('blog.scheduled_note', ['date' => Blog::formatDate($post['published'])]) }}</p>
                        </aside>
                    @endif

                    @if ($post['notice'] !== '')
                        <aside class="blog-notice" role="note">
                            <x-icon name="lightbulb" class="blog-notice-icon" />
                            <p><strong>{{ __('blog.notice') }} :</strong> {{ $post['notice'] }}</p>
                        </aside>
                    @endif

                    <div class="blog-prose" data-blog-prose>
                        {!! $post['html'] !!}
                    </div>

                    @if ($post['takeaways'] !== [])
                        <section id="a-retenir" class="blog-takeaways" aria-labelledby="a-retenir-title">
                            <h2 id="a-retenir-title"><x-icon name="check-circle" class="mr-2 text-[#FC912C]" />{{ __('blog.takeaways') }}</h2>
                            <ul>
                                @foreach ($post['takeaways'] as $item)
                                    <li>{{ $item }}</li>
                                @endforeach
                            </ul>
                        </section>
                    @endif

                    @if ($post['cta']['title'] !== '')
                        <section class="blog-cta" aria-labelledby="blog-cta-title">
                            <p class="blog-eyebrow">{{ __('blog.cta_eyebrow') }}</p>
                            <h2 id="blog-cta-title">{{ $post['cta']['title'] }}</h2>
                            <p>{{ $post['cta']['text'] }}</p>
                            <div class="blog-cta-actions">
                                <a href="{{ $ctaUrl }}" class="btn-gradient blog-cta-button" data-blog-cta="{{ $post['slug'] }}">{{ $post['cta']['label'] }} <x-icon name="arrow-right" class="ml-2" /></a>
                                @if ($post['cta']['secondary_label'] !== '' && $ctaSecondaryUrl !== '')
                                    <a href="{{ $ctaSecondaryUrl }}" class="blog-cta-secondary" data-blog-cta-secondary="{{ $post['slug'] }}">{{ $post['cta']['secondary_label'] }}</a>
                                @endif
                                <a href="{{ __('site.demo_url') }}" target="_blank" rel="noopener" class="blog-cta-secondary">{{ __('home.hero.cta') }}</a>
                            </div>
                        </section>
                    @endif

                    @if ($post['disclaimer'] !== '')
                        <p class="blog-disclaimer">{{ $post['disclaimer'] }}</p>
                    @endif

                    @if ($post['sources'] !== [])
                        <section class="blog-sources" aria-labelledby="blog-sources-title">
                            <h2 id="blog-sources-title">{{ __('blog.sources') }}</h2>
                            <ul>
                                @foreach ($post['sources'] as $source)
                                    <li><a href="{{ $source['url'] }}" target="_blank" rel="noopener">{{ $source['label'] }}<x-icon name="external-link" class="ml-1 text-xs" /></a></li>
                                @endforeach
                            </ul>
                        </section>
                    @endif

                    <div class="blog-share blog-share-bottom">
                        <p class="blog-share-title">{{ __('blog.share') }}</p>
                        @include('blog.partials.share')
                    </div>

                    <section class="blog-author" aria-label="{{ __('blog.author') }}">
                        <img src="{{ asset('images/logo.svg') }}" alt="" width="56" height="56">
                        <div>
                            <p class="font-bold text-white">{{ __('blog.author') }}</p>
                            <p>{{ __('blog.author_bio') }}</p>
                        </div>
                    </section>

                    @if ($post['tags'] !== [])
                        <ul class="blog-tags" aria-label="Mots-clés">
                            @foreach ($post['tags'] as $tag)
                                <li><a href="{{ locale_route('search', ['q' => $tag]) }}" rel="nofollow">#{{ $tag }}</a></li>
                            @endforeach
                        </ul>
                    @endif

                    @if ($neighbours['previous'] || $neighbours['next'])
                        <nav class="blog-pager" aria-label="{{ __('blog.previous') }} / {{ __('blog.next') }}">
                            @if ($neighbours['previous'])
                                <a href="{{ Blog::url($neighbours['previous']) }}" rel="prev" class="blog-pager-link">
                                    <span>{{ __('blog.previous') }}</span>{{ $neighbours['previous']['title'] }}
                                </a>
                            @endif
                            @if ($neighbours['next'])
                                <a href="{{ Blog::url($neighbours['next']) }}" rel="next" class="blog-pager-link blog-pager-next">
                                    <span>{{ __('blog.next') }}</span>{{ $neighbours['next']['title'] }}
                                </a>
                            @endif
                        </nav>
                    @endif
                </div>
            </div>
        </article>

        @if ($related !== [])
            <section class="blog-related" aria-labelledby="blog-related-title">
                <div class="blog-container">
                    <h2 id="blog-related-title" class="blog-section-title">{{ __('blog.related') }}</h2>
                    <div class="blog-grid">
                        @foreach ($related as $item)
                            <x-blog-card :post="$item" />
                        @endforeach
                    </div>
                    <p class="text-center mt-10"><a href="{{ BlogSeo::indexUrl() }}" class="blog-cta-secondary">{{ __('blog.back') }}</a></p>
                </div>
            </section>
        @endif
    </main>

    <x-footer />
</x-layout>
