<section class="dc-community" aria-labelledby="dashboard-community-title">
    <header class="dc-heading"><h2 id="dashboard-community-title">La communauté en escale</h2><a href="{{ route('reviews.index') }}">Explorer les avis voyageurs <span aria-hidden="true">→</span></a></header>
    <div class="dc-reviews">
        @forelse($communityReviews as $review)
            <article class="dc-review">
                @if(!empty($review->image_paths))
                    <a class="dc-thumbnail" href="{{ route('reviews.index', ['destination' => $review->destination->id]) }}" aria-label="Découvrir les avis sur {{ $review->destination->name }}"><img src="{{ route('reviews.photo', [$review, 0]) }}" width="180" height="150" alt="Photo de {{ $review->destination->name }} partagée par {{ $review->author->name }}" loading="lazy"></a>
                @endif
                <div class="dc-copy"><div class="dc-author"><span class="dc-avatar"><x-user-avatar :user="$review->author" /></span><span>{{ $review->author->name }}</span></div><h3><a href="{{ route('reviews.index', ['destination' => $review->destination->id]) }}">Une escale à {{ $review->destination->name }}</a></h3><p>{{ \Illuminate\Support\Str::limit($review->body, 105) }}</p></div>
            </article>
        @empty
            <p class="dc-empty">Les premières expériences des voyageurs apparaîtront ici.</p>
        @endforelse
        @if($communityReviews->count() === 1)
            <article class="dc-review dc-invitation"><div class="dc-copy"><h3>Et votre prochaine escale ?</h3><p>Une destination, une photo, un souvenir à partager.</p><a href="{{ route('reviews.index') }}">Partager mon expérience <span aria-hidden="true">→</span></a></div></article>
        @endif
    </div>
</section>
