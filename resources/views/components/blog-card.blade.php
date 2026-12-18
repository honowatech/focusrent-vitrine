@props(['post', 'heading' => 'h3', 'large' => false, 'eager' => false])
@php
    use App\Support\Blog;

    $image = Blog::image($post);
    $url = Blog::url($post);
    $lang = config('blog.locale', 'fr');
@endphp
<article {{ $attributes->class(['blog-card group', 'blog-card-large' => $large]) }} lang="{{ $lang }}">
    <a href="{{ $url }}" class="blog-card-media" tabindex="-1" aria-hidden="true">
        @if ($image)
            <img src="{{ $large ? $image['src'] : $image['src_small'] }}"
                srcset="{{ $image['srcset'] }}"
                sizes="{{ $large ? '(min-width: 1024px) 60vw, 100vw' : '(min-width: 1024px) 33vw, (min-width: 640px) 50vw, 100vw' }}"
                alt="" width="{{ $image['width'] }}" height="{{ $image['height'] }}"
                loading="{{ $eager ? 'eager' : 'lazy' }}" @if($eager) fetchpriority="high" @endif decoding="async">
        @else
            <span class="blog-card-placeholder"><x-icon name="article" /></span>
        @endif
    </a>
    <div class="blog-card-body">
        <p class="blog-card-meta">
            <a href="{{ \App\Support\BlogSeo::categoryUrl($post['category']) }}" class="blog-chip">{{ Blog::categoryName($post['category']) }}</a>
            <span><x-icon name="clock" class="mr-1" />{{ trans('blog.minutes', ['count' => $post['minutes']]) }}</span>
        </p>
        <{{ $heading }} class="blog-card-title">
            <a href="{{ $url }}" class="blog-card-link">{{ $post['title'] }}</a>
        </{{ $heading }}>
        <p class="blog-card-excerpt">{{ $post['excerpt'] }}</p>
        <p class="blog-card-footer">
            <time datetime="{{ $post['published'] }}">{{ Blog::formatDate($post['published']) }}</time>
            <span class="blog-card-more" aria-hidden="true">{{ __('blog.read') }} <x-icon name="arrow-right" class="ml-1" /></span>
        </p>
    </div>
</article>
