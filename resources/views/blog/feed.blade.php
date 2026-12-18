<?php echo '<?xml version="1.0" encoding="UTF-8"?>'; ?>
<rss version="2.0" xmlns:atom="http://www.w3.org/2005/Atom" xmlns:content="http://purl.org/rss/1.0/modules/content/" xmlns:media="http://search.yahoo.com/mrss/">
  <channel>
    <title>{{ __('blog.seo_title') }}</title>
    <link>{{ \App\Support\BlogSeo::indexUrl() }}</link>
    <atom:link href="{{ route('blog.feed') }}" rel="self" type="application/rss+xml" />
    <description>{{ __('blog.description') }}</description>
    <language>fr-CM</language>
    <copyright>© {{ date('Y') }} Focus Rent, Honowa Technologies</copyright>
    <lastBuildDate>{{ \Illuminate\Support\Carbon::parse(\App\Support\Blog::lastModified())->setTime(8, 0)->toRfc2822String() }}</lastBuildDate>
    <image>
      <url>{{ asset('images/og-image.png') }}</url>
      <title>{{ __('blog.seo_title') }}</title>
      <link>{{ \App\Support\BlogSeo::indexUrl() }}</link>
    </image>
@foreach ($posts as $post)
@php $image = \App\Support\Blog::image($post); @endphp
    <item>
      <title>{{ $post['title'] }}</title>
      <link>{{ \App\Support\Blog::url($post) }}</link>
      <guid isPermaLink="true">{{ \App\Support\Blog::url($post) }}</guid>
      <pubDate>{{ \Illuminate\Support\Carbon::parse($post['published'])->setTime(8, 0)->toRfc2822String() }}</pubDate>
      <category>{{ \App\Support\Blog::categoryName($post['category']) }}</category>
      <description>{{ $post['excerpt'] }}</description>
      <content:encoded><![CDATA[{!! str_replace([']]>', 'href="/'], [']]]]><![CDATA[>', 'href="'.url('/').'/'], $post['html']) !!}]]></content:encoded>
@if ($image)
      <media:content url="{{ $image['og'] }}" medium="image" width="1200" height="630" />
@endif
    </item>
@endforeach
  </channel>
</rss>
