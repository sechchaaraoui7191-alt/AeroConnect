@forelse($items as $item)
    <form method="POST" action="{{ route('notifications.open', $item->id) }}" class="nt-item {{ $item->read_at ? '' : 'is-unread' }}">
        @csrf
        <button type="submit" class="nt-item-button">
            <span class="nt-avatar"><x-user-avatar :user="$item->actor" /><span class="nt-kind" aria-hidden="true">{{ match($item->kind) { 'like' => '♥', 'comment' => '↩', default => '!' } }}</span></span>
            <span class="nt-copy"><span><strong>{{ $item->actor->name }}</strong> {{ match($item->kind) { 'like' => 'a aimé votre post.', 'comment' => 'a commenté votre post.', default => 'a envoyé une réclamation.' } }}</span>
                @if($item->kind === 'comment')<span class="nt-excerpt">{{ \Illuminate\Support\Str::limit($item->comment?->body, 110) }}</span>
                @elseif($item->kind === 'complaint')<span class="nt-excerpt">{{ $item->complaint?->subject }}</span>
                @else<span class="nt-excerpt">{{ \Illuminate\Support\Str::limit($item->post?->title ?: $item->post?->body, 90) }}</span>@endif
                <time datetime="{{ $item->created_at->toIso8601String() }}">{{ $item->created_at->locale('fr')->diffForHumans() }}</time>
            </span>
            @unless($item->read_at)<span class="nt-new" aria-label="Non lue"></span>@endunless
        </button>
    </form>
@empty
    <div class="nt-empty"><x-dashboard.icon name="bell" /><p>Aucune notification pour le moment.</p><small>Vos nouvelles interactions apparaîtront ici.</small></div>
@endforelse
