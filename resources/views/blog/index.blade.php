@php
    use App\Support\Blog;
    use App\Support\BlogSeo;

    $isCategory = $category !== null;
    $canonical = $isCategory ? BlogSeo::categoryUrl($category['slug']) : (BlogSeo::isTranslatedLocale() ? BlogSeo::indexUrl() : locale_route('blog'));
    $title = $isCategory ? $category['name'].' | '.__('blog.seo_title') : __('blog.seo_title');
    $description = $isCategory ? $category['description'] : __('blog.description');
    $grid = $featured ? array_values(array_filter($posts, fn ($post) => $post['slug'] !== $featured['slug'])) : $posts;
    $featuredImage = $featured ? Blog::image($featured) : null;
@endphp
<x-layout
    :title="$title"
    :description="$description"
    :canonical="$canonical"
    :robots="BlogSeo::robots()"
    :alternates="BlogSeo::isTranslatedLocale() ? BlogSeo::alternates($canonical) : []"
    :json-ld="BlogSeo::listing($posts, $category)"
    :og-image="$featuredImage['og'] ?? null">
    @if ($featuredImage)
        @push('head')
        <link rel="preload" as="image" href="{{ $featuredImage['src'] }}" imagesrcset="{{ $featuredImage['srcset'] }}" imagesizes="(min-width: 1024px) 60vw, 100vw" fetchpriority="high">
        @endpush
    @endif

    <x-header />

    <main id="main-content" class="blog-shell">
        <section class="blog-hero">
            <div class="blog-container">
                <nav aria-label="{{ __('blog.breadcrumb') }}" class="blog-breadcrumb">
                    <ol>
                        <li><a href="{{ locale_route('index') }}">{{ __('site.nav.home') }}</a></li>
                        @if ($isCategory)
                            <li><a href="{{ locale_route('blog') }}">{{ __('blog.nav') }}</a></li>
                            <li aria-current="page">{{ $category['name'] }}</li>
                        @else
                            <li aria-current="page">{{ __('blog.nav') }}</li>
                        @endif
                    </ol>
                </nav>
                <p class="blog-eyebrow">{{ $isCategory ? __('blog.category_eyebrow') : __('blog.eyebrow') }}</p>
                <h1 class="blog-hero-title gradient-text">{{ $isCategory ? $category['name'] : __('blog.title') }}</h1>
                <p class="blog-hero-lead">{{ $isCategory ? $category['description'] : __('blog.lead') }}</p>
                @if (__('blog.in_french') !== '')
                    <p class="blog-lang-note"><x-icon name="lightbulb" class="mr-2 text-[#FC912C]" />{{ __('blog.in_french') }}</p>
                @endif

                <nav class="blog-filters" aria-label="{{ __('blog.categories') }}">
                    <a href="{{ locale_route('blog') }}" class="blog-filter {{ ! $isCategory ? 'is-active' : '' }}" @if(! $isCategory) aria-current="page" @endif>{{ __('blog.all') }} <span>{{ count(Blog::all()) }}</span></a>
                    @foreach ($categories as $item)
                        <a href="{{ BlogSeo::categoryUrl($item['slug']) }}" class="blog-filter {{ $isCategory && $category['slug'] === $item['slug'] ? 'is-active' : '' }}" @if($isCategory && $category['slug'] === $item['slug']) aria-current="page" @endif>{{ $item['name'] }} <span>{{ $item['count'] }}</span></a>
                    @endforeach
                </nav>
            </div>
        </section>

        <div class="blog-container pb-20">
            @if ($posts === [])
                <p class="text-center text-white/60 py-16">{{ __('blog.empty') }}</p>
            @endif

            @if ($featured)
                <section aria-labelledby="blog-featured-title" class="mb-14">
                    <h2 id="blog-featured-title" class="sr-only">{{ __('blog.featured') }}</h2>
                    <x-blog-card :post="$featured" heading="h3" :large="true" :eager="true" />
                </section>
            @endif

            @if ($grid !== [])
                <section aria-labelledby="blog-latest-title">
                    <h2 id="blog-latest-title" class="blog-section-title">{{ $isCategory ? trans_choice('blog.category_count', count($posts), ['count' => count($posts)]) : __('blog.latest') }}</h2>
                    <div class="blog-grid">
                        @foreach ($grid as $post)
                            <x-blog-card :post="$post" />
                        @endforeach
                    </div>
                </section>
            @endif

            <p class="blog-rss">
                <a href="{{ route('blog.feed') }}" type="application/rss+xml"><x-icon name="rss" class="mr-2" />{{ __('blog.rss') }}</a>
            </p>
        </div>
    </main>

    <x-footer />
</x-layout>
