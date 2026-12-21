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
    @if (auth()->user()->can('update', $post) || auth()->user()->can('delete', $post))
    <button class="ps-options-trigger" type="button" data-post-options="post-options-{{ $post->id }}" aria-label="Options de la publication {{ $post->title }}" aria-haspopup="dialog">
        <svg viewBox="0 0 24 24" width="24" height="24" fill="currentColor" aria-hidden="true"><circle cx="5" cy="12" r="2"/><circle cx="12" cy="12" r="2"/><circle cx="19" cy="12" r="2"/></svg>
    </button>
    @endif
    <div class="ps-tile-info">
        <h2><a href="{{ route('posts.show', $post) }}">{{ $post->title }}</a></h2>
        <p>{{ $post->author->name }}</p>

    </div>
</article>

@if (auth()->user()->can('update', $post) || auth()->user()->can('delete', $post))
<dialog class="ps-options-dialog" id="post-options-{{ $post->id }}" aria-label="Options de la publication {{ $post->title }}">
    <nav aria-label="Gérer la publication">
        @can('delete', $post)<a class="ps-options-delete" href="{{ route('posts.confirm-delete', $post) }}">Supprimer</a>@endcan
        @can('update', $post)<a href="{{ route('posts.edit', $post) }}">Modifier</a>@endcan
        <button type="button" data-close-post-options>Annuler</button>
    </nav>
</dialog>
@endif
