@extends('layouts.dashboard')
@section('title', 'Objets perdus et trouvés — AeroConnect')
@section('content')
<main class="db-main ps-page ps-explore-page">
    <header class="ps-feed-heading"><h1>Objets perdus et trouvés</h1><a class="ps-primary" href="{{ route('posts.create') }}"><x-dashboard.icon name="plus" />Signaler un objet</a></header>
    @include('posts.feedback')
    <div class="ps-feed-layout">
        <section class="ps-feed" aria-label="Fil des publications">
            <nav class="ps-tabs" aria-label="Filtrer les publications"><a href="{{ route('posts.index', ['kind' => $kind, 'state' => $state]) }}" @if (! $mine) aria-current="page" @endif>Toutes les publications</a><a href="{{ route('posts.index', ['mine' => 1, 'kind' => $kind, 'state' => $state]) }}" @if ($mine) aria-current="page" @endif>Mes publications</a></nav>
            <form class="ps-item-filters" method="GET" action="{{ route('posts.index') }}">
                @if ($mine)<input type="hidden" name="mine" value="1">@endif
                @include('posts.filter', ['name' => 'kind', 'label' => 'Type', 'value' => $kind, 'options' => ['' => 'Tous les objets', 'lost' => 'Objets perdus', 'found' => 'Objets trouvés']])
                @include('posts.filter', ['name' => 'state', 'label' => 'État', 'value' => $state, 'options' => ['' => 'Tous les états', 'open' => 'En cours', 'resolved' => 'Résolus']])
                <button class="ps-secondary" type="submit">Filtrer</button>
            </form>
            <div class="ps-explore-grid">
            @forelse ($posts as $post)
                @include('posts.tile')
            @empty
                <div class="ps-empty"><span class="ps-empty-icon"><x-dashboard.icon name="search" /></span><h2>Aucun signalement pour le moment.</h2><p>{{ ($kind || $state) ? 'Aucun objet ne correspond à ces filtres. Essayez une autre sélection.' : 'Vous avez perdu ou trouvé un objet ? Publiez un signalement pour faciliter les retrouvailles.' }}</p><a class="ps-primary" href="{{ route('posts.create') }}">Signaler un objet <x-dashboard.icon name="arrow" /></a></div>
            @endforelse
            </div>
            @include('posts.pagination', ['paginator' => $posts])
        </section>

    </div>
</main>
@endsection
