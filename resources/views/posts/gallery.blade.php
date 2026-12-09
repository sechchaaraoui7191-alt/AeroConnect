@if ($post->photoPaths())
<div class="ps-gallery" role="region" aria-label="Photos du signalement">
    <div class="ps-gallery-track" tabindex="0" aria-label="Faites défiler les photos horizontalement">
        @foreach ($post->photoPaths() as $index => $path)
            <figure class="ps-gallery-slide" id="photo-{{ $post->id }}-{{ $index }}">
                <a href="{{ route('posts.photo', [$post, $index]) }}" target="_blank" rel="noopener" aria-label="Agrandir la photo {{ $index + 1 }}"><img src="{{ route('posts.photo', [$post, $index]) }}" alt="{{ $post->title }} — photo {{ $index + 1 }}" loading="lazy"></a>
                @if (count($post->photoPaths()) > 1)
                    <span class="ps-gallery-count">{{ $index + 1 }} / {{ count($post->photoPaths()) }}</span>
                    @if ($index > 0)<a class="ps-gallery-arrow ps-gallery-prev" href="#photo-{{ $post->id }}-{{ $index - 1 }}" aria-label="Photo précédente">‹</a>@endif
                    @if ($index + 1 < count($post->photoPaths()))<a class="ps-gallery-arrow ps-gallery-next" href="#photo-{{ $post->id }}-{{ $index + 1 }}" aria-label="Photo suivante">›</a>@endif
                @endif
            </figure>
        @endforeach
    </div>
    @if (count($post->photoPaths()) > 1)<nav class="ps-gallery-dots" aria-label="Choisir une photo">@foreach ($post->photoPaths() as $index => $path)<a href="#photo-{{ $post->id }}-{{ $index }}" aria-label="Voir la photo {{ $index + 1 }}">{{ $index + 1 }}</a>@endforeach</nav>@endif
</div>
@endif
