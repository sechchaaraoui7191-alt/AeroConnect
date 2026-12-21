@extends('layouts.dashboard')
@section('title', 'Annonces — AeroConnect')
@section('content')
<main class="db-main db-admin-main">
    <header class="db-admin-heading">
        <div><p class="db-admin-eyebrow">Annonces</p><h1>Annonces de l’aéroport</h1><p>Préparez et publiez les informations destinées aux voyageurs.</p></div>
        <a class="db-primary db-admin-action" href="{{ route('admin.announcements.create') }}">Créer une annonce</a>
    </header>
    @if (session('success'))<p class="db-admin-success" role="status">{{ session('success') }}</p>@endif
    <section class="db-panel db-admin-panel" aria-label="Liste des annonces">
        @forelse ($announcements as $announcement)
            @php
                $state = $announcement->status === 'draft' ? 'Brouillon' : (
                    $announcement->expires_at?->isPast() ? 'Expirée' : ($announcement->published_at?->isFuture() ? 'Programmée' : 'Publiée')
                );
            @endphp
            <article class="db-admin-row {{ $announcement->image_path ? 'has-photo' : '' }}">
                @if ($announcement->image_path)<img class="db-admin-compact-photo" src="{{ route('announcements.image', $announcement) }}" alt="{{ $announcement->title }}" loading="lazy">@endif
                <div class="db-admin-row-content">
                    <span class="db-announcement-category">{{ $state }}</span>
                    <span class="db-announcement-category">{{ ['information' => 'Information', 'services' => 'Services', 'travaux' => 'Travaux'][$announcement->category] ?? 'Information' }}</span>
                    <h2>{{ $announcement->title }}</h2>
                    <p>{{ \Illuminate\Support\Str::limit($announcement->content ?? '', 140) }}</p>
                    <small>{{ $announcement->author?->name ?? 'Ancien compte' }} · {{ $announcement->published_at?->format('d/m/Y H:i') ?? 'Non publiée' }}</small>
                </div>
                <div class="db-admin-actions">
                    @can('update', $announcement)
                        <a class="db-admin-secondary" href="{{ route('admin.announcements.edit', $announcement) }}">Modifier</a>
                    @endcan
                    @can('delete', $announcement)
                        <a class="db-admin-danger-link" href="{{ route('admin.announcements.confirm-delete', $announcement) }}">Supprimer</a>
                    @endcan
                </div>
            </article>
        @empty
            <h2>Aucune annonce pour le moment</h2><p>Créez votre première annonce, puis publiez-la quand elle est prête.</p>
        @endforelse
    </section>
    @if ($announcements->hasPages())
        <nav class="db-admin-pagination" aria-label="Pages des annonces">
            @if ($announcements->previousPageUrl())<a href="{{ $announcements->previousPageUrl() }}">← Précédente</a>@endif
            <span>Page {{ $announcements->currentPage() }}</span>
            @if ($announcements->nextPageUrl())<a href="{{ $announcements->nextPageUrl() }}">Suivante →</a>@endif
        </nav>
    @endif
</main>
@endsection
