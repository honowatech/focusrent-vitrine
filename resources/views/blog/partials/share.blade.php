<ul class="blog-share-list">
    @foreach ($shares as $share)
        <li>
            <a href="{{ $share['href'] }}" target="_blank" rel="noopener nofollow" class="blog-share-button"
                aria-label="{{ __('blog.share_on', ['network' => $share['network']]) }}" title="{{ __('blog.share_on', ['network' => $share['network']]) }}">
                <x-icon :name="$share['icon']" />
            </a>
        </li>
    @endforeach
    <li>
        <button type="button" class="blog-share-button" data-blog-copy="{{ $url }}" data-copied-label="{{ __('blog.copied') }}"
            aria-label="{{ __('blog.copy_link') }}" title="{{ __('blog.copy_link') }}">
            <x-icon name="copy" />
        </button>
    </li>
    <li class="blog-share-native" hidden>
        <button type="button" class="blog-share-button" data-blog-share data-title="{{ $post['title'] }}" data-url="{{ $url }}"
            aria-label="{{ __('blog.share') }}" title="{{ __('blog.share') }}">
            <x-icon name="share" />
        </button>
    </li>
</ul>
