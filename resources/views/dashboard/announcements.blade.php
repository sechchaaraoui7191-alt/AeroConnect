{{-- Active announcements supplied by the dashboard controller. --}}
@php
    $visibleAnnouncements = collect($announcements ?? [])->take(3);
@endphp
<section class="db-panel db-announcements" aria-labelledby="announcements-heading">
    <header class="db-panel-header">
        <h2 class="db-section-title" id="announcements-heading">Annonces de l’aéroport</h2>
        @can('viewAny', \App\Models\Announcement::class)
            <a class="db-text-button" href="{{ route('admin.announcements.index') }}">Gérer les annonces →</a>
        @endcan
    </header>
    @forelse ($visibleAnnouncements as $announcement)
        @php
            $announcementTitle = (string) data_get($announcement, 'title', '');
            $announcementContent = (string) data_get($announcement, 'content', '');
            $announcementDate = data_get($announcement, 'published_at');
            $categoryLabel = match (data_get($announcement, 'category')) {
                'services' => 'Services',
                'travaux' => 'Travaux',
                default => 'Information',
            };
        @endphp
        <article class="db-announcement">
            <div class="db-announcement-meta">
                <span class="db-announcement-category">{{ $categoryLabel }}</span>
                @if ($announcementDate)
                    <time datetime="{{ \Illuminate\Support\Carbon::parse($announcementDate)->toIso8601String() }}">{{ \Illuminate\Support\Carbon::parse($announcementDate)->format('d/m/Y') }}</time>
                @endif
            </div>
            <h3>{{ $announcementTitle }}</h3>
            @if ($announcement->image_path)
                <a href="{{ route('announcements.image', $announcement) }}" target="_blank" rel="noopener" aria-label="Agrandir l’image : {{ $announcementTitle }}">
                    <img class="db-announcement-image" src="{{ route('announcements.image', $announcement) }}" alt="{{ $announcementTitle }}" loading="lazy">
                </a>
            @endif
            @can('update', $announcement)
                <a class="db-text-button" href="{{ route('admin.announcements.edit', $announcement) }}">Modifier</a>
            @endcan
            @if ($announcementContent !== '')
            <details class="db-announcement-reading">
                <summary aria-label="Lire ou refermer l’annonce : {{ $announcementTitle }}">
                    <span class="db-announcement-excerpt">{{ \Illuminate\Support\Str::limit($announcementContent, 140) }}</span>
                    <span class="db-announcement-open">Lire l’annonce <span aria-hidden="true">→</span></span>
                    <span class="db-announcement-close">Refermer l’annonce <span aria-hidden="true">↑</span></span>
                </summary>
                <p class="db-announcement-content">{{ $announcementContent }}</p>
            </details>
            @endif
        </article>
    @empty
        <p class="db-announcements-empty">Aucune annonce pour le moment.</p>
    @endforelse
</section>
