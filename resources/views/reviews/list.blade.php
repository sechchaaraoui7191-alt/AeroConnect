<section class="rv-community" data-review-section="experiences" aria-labelledby="reviews-title">
    @php($coverReview = $reviews->getCollection()->first(fn ($item) => !empty($item->image_paths)))
    <header class="rv-section-heading">
        <div><p class="rv-eyebrow">{{ $place ? 'CARNET DE DESTINATION' : 'LES DERNIÈRES ESCALES' }}</p><h2 id="reviews-title" tabindex="-1">{{ $place ? $place['name'] : 'Leurs voyages, vos inspirations' }}</h2>@if($place && $place['country'] && $place['country'] !== $place['name'])<p>{{ $place['country'] }}</p>@endif</div>
        @if($place && $coverReview)<figure class="rv-city-cover"><img src="{{ route('reviews.photo', [$coverReview, 0]) }}" alt="Souvenir partagé à {{ $place['name'] }}" loading="lazy" width="700" height="260"><figcaption>Photo partagée par {{ $coverReview->author->name }}</figcaption></figure>@endif
        <div class="rv-score">@if($count)<strong>{{ number_format($average, 1, ',', ' ') }}<small>/ 5</small></strong><div><span class="rv-stars" aria-label="Note moyenne : {{ $average }} sur 5">★</span><p>{{ $count }} {{ $count > 1 ? 'avis voyageurs' : 'avis voyageur' }}</p></div>@else<p>Aucun avis pour le moment</p>@endif</div>
    </header>
    @if($place)
        <button class="rv-button rv-add-review" type="button" data-share-experience>＋ Ajouter mon avis</button>
    @endif
    @if(!$place)<p class="rv-subtitle">Sélectionnez une destination pour retrouver ses avis et partager votre expérience.</p>@endif
    <div class="rv-review-grid">
    @forelse($reviews as $review)
        <article class="rv-review">
            <header><span class="rv-avatar" aria-hidden="true"><x-user-avatar :user="$review->author" /></span><div><h3>{{ $review->author->name }}</h3><p>Voyageur · <time datetime="{{ $review->created_at->toIso8601String() }}">{{ $review->created_at->format('d/m/Y') }}</time></p></div><span class="rv-rating" aria-label="{{ $review->rating }} sur 5">{{ $review->rating }} ★</span></header>
            <a class="rv-destination" href="{{ route('reviews.index', ['destination' => $review->destination->id]) }}">{{ $review->destination->name }}@if($review->destination->country && $review->destination->name !== $review->destination->country), {{ $review->destination->country }}@endif ↗</a>
            @if($review->image_paths)
                <div class="rv-photos" tabindex="0" aria-label="Photos du voyage, défilement horizontal">
                    @foreach($review->image_paths as $i => $path)<a href="{{ route('reviews.photo', [$review, $i]) }}" target="_blank" rel="noopener"><img src="{{ route('reviews.photo', [$review, $i]) }}" alt="Photo {{ $i + 1 }} du voyage à {{ $review->destination->name }}" loading="lazy" width="520" height="350"></a>@endforeach
                </div>
                @if(count($review->image_paths)>1)<small class="rv-photo-hint">{{ count($review->image_paths) }} photos · faites défiler ↔</small>@endif
            @endif
            <p class="rv-body">{{ $review->body }}</p>
            @if($user->id === $review->author_id || $user->role === \App\Enums\UserRole::Administrateur)
                <div class="rv-review-management">
                    <details class="rv-review-editor">
                        <summary>Modifier</summary>
                        <form action="{{ route('reviews.update', $review) }}" method="POST" enctype="multipart/form-data">
                            @csrf @method('PUT')
                            <label for="rating-{{ $review->id }}">Note</label>
                            <select id="rating-{{ $review->id }}" name="rating" required>@for($star=1;$star<=5;$star++)<option value="{{ $star }}" @selected($review->rating === $star)>{{ $star }} ★</option>@endfor</select>
                            <label for="body-{{ $review->id }}">Votre expérience</label>
                            <textarea id="body-{{ $review->id }}" name="body" minlength="10" maxlength="5000" rows="4" required>{{ $review->body }}</textarea>
                            @if($review->image_paths)
                                <div class="rv-edit-photos">@foreach($review->image_paths as $i => $path)<label><img src="{{ route('reviews.photo', [$review, $i]) }}" alt="Photo {{ $i + 1 }}" loading="lazy"><span><input type="checkbox" name="remove_images[]" value="{{ $i }}"> Retirer</span></label>@endforeach</div>
                            @endif
                            <label for="images-{{ $review->id }}">Ajouter des photos</label>
                            <input id="images-{{ $review->id }}" name="images[]" type="file" accept="image/jpeg,image/png,image/webp" multiple>
                            <small>5 photos au total maximum. Cochez les photos à remplacer.</small>
                            <button class="rv-button" type="submit">Enregistrer</button>
                        </form>
                    </details>
                    <form action="{{ route('reviews.destroy', $review) }}" method="POST" data-delete-review>@csrf @method('DELETE')<button type="submit">Supprimer</button></form>
                </div>
            @endif
        </article>
    @empty
        <div class="rv-empty"><span aria-hidden="true">◎</span><h3>Cette destination attend votre histoire.</h3><p>Un souvenir, un conseil, une belle découverte… Soyez la première personne à partager son expérience.</p>@if($place)<button type="button" class="rv-button" data-share-experience>Raconter mon expérience ↗</button>@endif</div>
    @endforelse
    </div>
    <div class="rv-pagination">{{ $reviews->links() }}</div>
</section>
<section class="rv-compose" data-review-section="compose" id="review-compose" aria-labelledby="compose-title">
    <div><p class="rv-eyebrow">VOTRE VOYAGE COMPTE</p><h2 id="compose-title">Partagez votre escale.</h2><p>Vos conseils aident d’autres voyageurs à préparer leur prochain départ.</p></div>
    @if($place)
    <form action="{{ route('reviews.store') }}" method="POST" enctype="multipart/form-data">
        @csrf
        <input type="hidden" name="place" value="{{ $place['token'] }}">
        <p class="rv-compose-place">Votre avis sur <strong>{{ $place['name'] }}</strong>@if($place['country']) · {{ $place['country'] }}@endif</p>
        <fieldset class="rv-star-input"><legend>Votre note</legend><div>@for($star=1;$star<=5;$star++)<label><input type="radio" name="rating" value="{{ $star }}" @checked((string)old('rating') === (string)$star) required><span>{{ $star }} ★</span></label>@endfor</div></fieldset>
        <label for="review-body">Votre expérience</label><textarea id="review-body" name="body" minlength="10" maxlength="5000" rows="4" placeholder="Ce que vous avez aimé, vos conseils et vos découvertes…" required>{{ old('body') }}</textarea>
        <label for="review-images">Vos photos <small>(facultatif, 5 au maximum)</small></label><input id="review-images" name="images[]" type="file" accept="image/jpeg,image/png,image/webp" multiple aria-describedby="review-photo-help"><small id="review-photo-help">JPG, PNG ou WebP · 5 Mo par photo.</small>
        <div class="rv-upload-preview" data-upload-preview aria-label="Aperçu de vos photos"></div>
        <button type="submit" class="rv-button">Publier mon avis <span aria-hidden="true">↗</span></button>
    </form>
    @else<p class="rv-select-first">Recherchez d’abord une ville ou un pays, ou sélectionnez un lieu sur la carte.</p>@endif
</section>
