<article class="bcard">
    <a href="{{ $post->url() }}" class="bcard__media" tabindex="-1" aria-hidden="true">
        @if ($post->imageUrl())
            <img src="{{ $post->imageUrl() }}" alt="" loading="{{ ($eager ?? false) ? 'eager' : 'lazy' }}" decoding="async" width="640" height="360">
        @else
            <span class="bcard__ph"><x-icon name="grid" :size="40" /></span>
        @endif
    </a>
    <div class="bcard__body">
        <p class="bcard__meta">
            @if ($post->published_at)<time datetime="{{ $post->published_at->toDateString() }}">{{ $post->published_at->format('j M Y') }}</time>@endif
            @if ($post->category) · {{ $post->category->name }}@endif
        </p>
        <h2 class="bcard__title"><a href="{{ $post->url() }}">{{ $post->title }}</a></h2>
        <p class="bcard__excerpt">{{ $post->summary(150) }}</p>
        <a href="{{ $post->url() }}" class="bcard__more">Read article <x-icon name="arrow-right" :size="16" /></a>
    </div>
</article>
