    <div class="ps-card-copy">
        <div class="ps-item-badges"><span class="ps-item-badge {{ $post->kind === 'found' ? 'ps-item-found' : '' }}">{{ ['lost' => 'Objet perdu', 'found' => 'Objet trouvé'][$post->kind] ?? 'Type à préciser' }}</span><span class="ps-item-badge {{ $post->status === 'resolved' ? 'ps-item-resolved' : 'ps-item-open' }}">{{ $post->status === 'resolved' ? 'Résolu' : 'En cours' }}</span></div>
        @if ($post->title)<h2>@if ($inFeed)<a href="{{ route('posts.show', $post) }}">{{ $post->title }}</a>@else{{ $post->title }}@endif</h2>@endif
        @if ($post->location || $post->occurred_on)<p class="ps-item-meta">@if ($post->location)<span><x-dashboard.icon name="map" />{{ $post->location }}</span>@endif @if ($post->occurred_on)<span><x-dashboard.icon name="calendar" /><time datetime="{{ $post->occurred_on->format('Y-m-d') }}">{{ $post->occurred_on->format('d/m/Y') }}</time></span>@endif</p>@endif
    </div>
    <div class="ps-post-description">
        <p class="ps-body">{{ $inFeed ? \Illuminate\Support\Str::limit($post->body, 700) : $post->body }}</p>
        @if ($inFeed && \Illuminate\Support\Str::length($post->body) > 700)<a class="ps-read-more" href="{{ route('posts.show', $post) }}">Lire la suite →</a>@endif
    </div>
