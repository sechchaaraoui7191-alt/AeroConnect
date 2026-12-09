    <footer class="ps-card-footer">
        <form method="POST" action="{{ $post->liked_by_me ? route('posts.unlike', $post) : route('posts.like', $post) }}">
            @csrf @if ($post->liked_by_me) @method('DELETE') @endif
            @if ($inFeed)<input type="hidden" name="context" value="feed"><input type="hidden" name="page" value="{{ $posts->currentPage() }}"><input type="hidden" name="mine" value="{{ $mine ? 1 : 0 }}"><input type="hidden" name="kind" value="{{ $kind }}"><input type="hidden" name="state" value="{{ $state }}">@endif
            <button class="ps-reaction {{ $post->liked_by_me ? 'is-liked' : '' }}" type="submit" aria-pressed="{{ $post->liked_by_me ? 'true' : 'false' }}" aria-label="{{ $post->liked_by_me ? 'Retirer mon like' : 'Aimer ce post' }}"><x-dashboard.icon name="heart" /><span>{{ $post->likes_count }}</span><span class="ps-reaction-label">{{ $post->liked_by_me ? 'Aimé' : 'J’aime' }}</span></button>
        </form>
        <a class="ps-reaction" href="{{ route('posts.show', $post) }}#comments"><x-dashboard.icon name="comment" /><span>{{ $post->comments_count }}</span><span>{{ $post->comments_count === 1 ? 'commentaire' : 'commentaires' }}</span></a>
        @if ($inFeed)<a class="ps-card-open" href="{{ route('posts.show', $post) }}" aria-label="Ouvrir le post de {{ $post->author->name }}"><x-dashboard.icon name="arrow" /></a>@endif
    </footer>
