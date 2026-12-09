@if ($post->photoPaths())
<div class="ps-gallery" role="region" aria-label="Photos du signalement">
    <div class="ps-gallery-track" tabindex="0" aria-label="Faites défiler les photos horizontalement">
        @foreach ($post->photoPaths() as $index => $path)
            <figure class="ps-gallery-slide" id="photo-{{ $post->id }}-{{ $index }}">
                <a href="{{ route('posts.photo', [$post, $index]) }}" target="_blank" rel="noopener" aria-label="Agrandir la photo {{ $index + 1 }}"><img src="{{ route('posts.photo', [$post, $index]) }}" alt="{{ $post->title }} — photo {{ $index + 1 }}" loading="lazy"></a>
                @if (count($post->photoPaths()) > 1)
                    @if ($index > 0)<a class="ps-gallery-arrow ps-gallery-prev" href="#photo-{{ $post->id }}-{{ $index - 1 }}" aria-label="Photo précédente"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m15 6-6 6 6 6" /></svg></a>@endif
                    @if ($index + 1 < count($post->photoPaths()))<a class="ps-gallery-arrow ps-gallery-next" href="#photo-{{ $post->id }}-{{ $index + 1 }}" aria-label="Photo suivante"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m9 6 6 6-6 6" /></svg></a>@endif
                @endif
            </figure>
        @endforeach
    </div>
    @if (count($post->photoPaths()) > 1)<nav class="ps-gallery-dots" aria-label="Choisir une photo">@foreach ($post->photoPaths() as $index => $path)<a href="#photo-{{ $post->id }}-{{ $index }}" aria-label="Voir la photo {{ $index + 1 }}"><span class="ps-sr-only">Photo {{ $index + 1 }}</span></a>@endforeach</nav>@endif
</div>
@endif
