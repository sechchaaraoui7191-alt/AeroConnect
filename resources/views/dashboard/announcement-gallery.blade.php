@if ($announcement->photoPaths())
<div class="ps-gallery" data-announcement-carousel role="region" aria-label="Photos de l’annonce">
    <div class="ps-gallery-track" tabindex="0" aria-label="Faites défiler les photos horizontalement">
        @foreach ($announcement->photoPaths() as $index => $path)
            <figure class="ps-gallery-slide" id="announcement-photo-{{ $announcement->id }}-{{ $index }}">
                <a href="{{ ($index === 0 ? route('announcements.image', $announcement) : route('announcements.photo', [$announcement, $index])) }}" target="_blank" rel="noopener" aria-label="Agrandir la photo {{ $index + 1 }}"><img src="{{ ($index === 0 ? route('announcements.image', $announcement) : route('announcements.photo', [$announcement, $index])) }}" alt="{{ $announcement->title }} — photo {{ $index + 1 }}" loading="lazy"></a>
                @if (count($announcement->photoPaths()) > 1)
                    @if ($index > 0)<a class="ps-gallery-arrow ps-gallery-prev" href="#announcement-photo-{{ $announcement->id }}-{{ $index - 1 }}" aria-label="Photo précédente"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m15 6-6 6 6 6" /></svg></a>@endif
                    @if ($index + 1 < count($announcement->photoPaths()))<a class="ps-gallery-arrow ps-gallery-next" href="#announcement-photo-{{ $announcement->id }}-{{ $index + 1 }}" aria-label="Photo suivante"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m9 6 6 6-6 6" /></svg></a>@endif
                @endif
            </figure>
        @endforeach
    </div>
    @if (count($announcement->photoPaths()) > 1)<nav class="ps-gallery-dots" aria-label="Choisir une photo">@foreach ($announcement->photoPaths() as $index => $path)<a href="#announcement-photo-{{ $announcement->id }}-{{ $index }}" aria-label="Voir la photo {{ $index + 1 }}"><span class="ps-sr-only">Photo {{ $index + 1 }}</span></a>@endforeach</nav>@endif
</div>
@endif
