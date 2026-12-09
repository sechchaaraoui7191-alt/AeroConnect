@extends('layouts.dashboard')
@section('title', 'Posts — Objets perdus et trouvés — AeroConnect')
@section('content')
<main class="db-main ps-page">
    <header class="ps-feed-heading"><h1>Objets perdus &amp; trouvés</h1><a class="ps-primary" href="{{ route('posts.create') }}"><x-dashboard.icon name="plus" />Signaler un objet</a></header>
    @include('posts.feedback')
    <div class="ps-feed-layout">
        <section class="ps-feed" aria-label="Fil des publications">
            <nav class="ps-tabs" aria-label="Filtrer les publications"><a href="{{ route('posts.index', ['kind' => $kind, 'state' => $state]) }}" @if (! $mine) aria-current="page" @endif>Tous les posts</a><a href="{{ route('posts.index', ['mine' => 1, 'kind' => $kind, 'state' => $state]) }}" @if ($mine) aria-current="page" @endif>Mes posts</a><span>Les plus récents d’abord</span></nav>
            <form class="ps-item-filters" method="GET" action="{{ route('posts.index') }}">
                @if ($mine)<input type="hidden" name="mine" value="1">@endif
                <label for="item-kind-filter">Type<select id="item-kind-filter" name="kind"><option value="">Tous les objets</option><option value="lost" @selected($kind === 'lost')>Objets perdus</option><option value="found" @selected($kind === 'found')>Objets trouvés</option></select></label>
                <label for="item-state-filter">État<select id="item-state-filter" name="state"><option value="">Tous les états</option><option value="open" @selected($state === 'open')>En cours</option><option value="resolved" @selected($state === 'resolved')>Résolus</option></select></label>
                <button class="ps-secondary" type="submit">Filtrer</button>
            </form>
            @forelse ($posts as $post)
                @include('posts.card', ['inFeed' => true])
            @empty
                <div class="ps-empty"><span class="ps-empty-icon"><x-dashboard.icon name="search" /></span><h2>Aucun signalement pour le moment.</h2><p>{{ ($kind || $state) ? 'Aucun objet ne correspond à ces filtres. Essayez une autre sélection.' : 'Vous avez perdu ou trouvé un objet ? Publiez un signalement pour faciliter les retrouvailles.' }}</p><a class="ps-primary" href="{{ route('posts.create') }}">Signaler un objet <x-dashboard.icon name="arrow" /></a></div>
            @endforelse
            @include('posts.pagination', ['paginator' => $posts])
        </section>

    </div>
</main>
@endsection
