<article class="ps-card" id="post-{{ $post->id }}" aria-label="Post de {{ $post->author->name }}">
    <header class="ps-card-header"><div class="ps-author"><span class="ps-avatar">{{ \Illuminate\Support\Str::upper(\Illuminate\Support\Str::substr(trim($post->author->name), 0, 1)) }}</span><div><strong>{{ $post->author->name }}</strong><a class="ps-date" href="{{ route('posts.show', $post) }}"><time datetime="{{ $post->created_at->toIso8601String() }}">{{ $post->created_at->locale('fr')->translatedFormat('j M Y · H:i') }}</time>@if ($post->updated_at->gt($post->created_at)) · modifié @endif</a></div></div>
        @can('update', $post)
            <details class="ps-tools"><summary aria-label="Actions du post de {{ $post->author->name }}"><x-dashboard.icon name="more" /></summary><div><a href="{{ route('posts.edit', $post) }}"><x-dashboard.icon name="edit" />Modifier</a>@can('delete', $post)<a class="ps-delete-link" href="{{ route('posts.confirm-delete', $post) }}"><x-dashboard.icon name="trash" />Supprimer</a>@endcan</div></details>
        @endcan
    </header>
    <div class="ps-card-copy">
        <div class="ps-item-badges"><span class="ps-item-badge {{ $post->kind === 'found' ? 'ps-item-found' : '' }}">{{ ['lost' => 'Objet perdu', 'found' => 'Objet trouvé'][$post->kind] ?? 'Type à préciser' }}</span><span class="ps-item-badge {{ $post->status === 'resolved' ? 'ps-item-resolved' : 'ps-item-open' }}">{{ $post->status === 'resolved' ? 'Résolu' : 'En cours' }}</span></div>
        @if ($post->title)<h2>@if ($inFeed)<a href="{{ route('posts.show', $post) }}">{{ $post->title }}</a>@else{{ $post->title }}@endif</h2>@endif
        @if ($post->location || $post->occurred_on)<p class="ps-item-meta">@if ($post->location)<span><x-dashboard.icon name="map" />{{ $post->location }}</span>@endif @if ($post->occurred_on)<span><x-dashboard.icon name="calendar" /><time datetime="{{ $post->occurred_on->format('Y-m-d') }}">{{ $post->occurred_on->format('d/m/Y') }}</time></span>@endif</p>@endif
        <p class="ps-body">{{ $inFeed ? \Illuminate\Support\Str::limit($post->body, 700) : $post->body }}</p>
        @if ($inFeed && \Illuminate\Support\Str::length($post->body) > 700)<a class="ps-read-more" href="{{ route('posts.show', $post) }}">Lire la suite →</a>@endif
    </div>
    @if ($post->image_path)<a class="ps-media" href="{{ route('posts.image', $post) }}" target="_blank" rel="noopener" aria-label="Agrandir la photo du post de {{ $post->author->name }}"><img src="{{ route('posts.image', $post) }}" alt="{{ $post->title ?: 'Photo partagée par '.$post->author->name }}" loading="lazy"></a>@endif
    <footer class="ps-card-footer">
        <form method="POST" action="{{ $post->liked_by_me ? route('posts.unlike', $post) : route('posts.like', $post) }}">
            @csrf @if ($post->liked_by_me) @method('DELETE') @endif
            @if ($inFeed)<input type="hidden" name="context" value="feed"><input type="hidden" name="page" value="{{ $posts->currentPage() }}"><input type="hidden" name="mine" value="{{ $mine ? 1 : 0 }}"><input type="hidden" name="kind" value="{{ $kind }}"><input type="hidden" name="state" value="{{ $state }}">@endif
            <button class="ps-reaction {{ $post->liked_by_me ? 'is-liked' : '' }}" type="submit" aria-pressed="{{ $post->liked_by_me ? 'true' : 'false' }}" aria-label="{{ $post->liked_by_me ? 'Retirer mon like' : 'Aimer ce post' }}"><x-dashboard.icon name="heart" /><span>{{ $post->likes_count }}</span><span class="ps-reaction-label">{{ $post->liked_by_me ? 'Aimé' : 'J’aime' }}</span></button>
        </form>
        <a class="ps-reaction" href="{{ route('posts.show', $post) }}#comments"><x-dashboard.icon name="comment" /><span>{{ $post->comments_count }}</span><span>{{ $post->comments_count === 1 ? 'commentaire' : 'commentaires' }}</span></a>
        @if ($inFeed)<a class="ps-card-open" href="{{ route('posts.show', $post) }}" aria-label="Ouvrir le post de {{ $post->author->name }}"><x-dashboard.icon name="arrow" /></a>@endif
    </footer>
</article>
