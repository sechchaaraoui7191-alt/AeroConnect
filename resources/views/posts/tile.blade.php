<article class="ps-tile" id="post-{{ $post->id }}">
    <a class="ps-tile-link" href="{{ route('posts.show', $post) }}" aria-label="{{ $post->title }} — {{ $post->author->name }}">
        @if ($post->photoPaths())
            <img src="{{ route('posts.photo', [$post, 0]) }}" alt="{{ $post->title }}" loading="lazy">
        @else
            <div class="ps-tile-placeholder"><x-dashboard.icon name="search" /><strong>{{ $post->title }}</strong><p>{{ \Illuminate\Support\Str::limit($post->body, 110) }}</p></div>
        @endif
        <span class="ps-tile-type {{ $post->status === 'resolved' ? 'is-resolved' : '' }}">{{ $post->status === 'resolved' ? 'Résolu' : (['lost' => 'Objet perdu', 'found' => 'Objet trouvé'][$post->kind] ?? 'Type à préciser') }}</span>
        @if (count($post->photoPaths()) > 1)<span class="ps-tile-stack" aria-label="{{ count($post->photoPaths()) }} photos"><x-dashboard.icon name="image" /></span>@endif
        <div class="ps-tile-overlay"><strong>{{ $post->title }}</strong><span class="ps-tile-author">{{ $post->author->name }}</span><div><span><x-dashboard.icon name="heart" />{{ $post->likes_count }}</span><span><x-dashboard.icon name="comment" />{{ $post->comments_count }}</span></div></div>
    </a>
</article>
