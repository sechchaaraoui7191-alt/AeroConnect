    <header class="ps-card-header"><div class="ps-author"><span class="ps-avatar">{{ \Illuminate\Support\Str::upper(\Illuminate\Support\Str::substr(trim($post->author->name), 0, 1)) }}</span><div><strong>{{ $post->author->name }}</strong><a class="ps-date" href="{{ route('posts.show', $post) }}"><time datetime="{{ $post->created_at->toIso8601String() }}">{{ $post->created_at->locale('fr')->translatedFormat('j M Y · H:i') }}</time>@if ($post->updated_at->gt($post->created_at)) · modifié @endif</a></div></div>
        @can('update', $post)
            <details class="ps-tools"><summary aria-label="Actions du post de {{ $post->author->name }}"><x-dashboard.icon name="more" /></summary><div><a href="{{ route('posts.edit', $post) }}"><x-dashboard.icon name="edit" />Modifier</a>@can('delete', $post)<a class="ps-delete-link" href="{{ route('posts.confirm-delete', $post) }}"><x-dashboard.icon name="trash" />Supprimer</a>@endcan</div></details>
        @endcan
    </header>
