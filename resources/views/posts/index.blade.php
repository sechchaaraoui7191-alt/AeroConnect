@extends('layouts.dashboard')
@section('title', 'Posts — Objets perdus et trouvés — AeroConnect')
@section('content')
<main class="db-main ps-page">
    <header class="ps-hero">
        <div class="ps-hero-copy"><p class="ps-eyebrow">Objets perdus & trouvés</p><h1>Un objet perdu.<br>Un lien retrouvé<span>.</span></h1><p class="ps-intro">Un sac oublié, des clés retrouvées…<br>Ensemble, aidons chaque objet à retrouver son propriétaire.</p><a class="ps-primary" href="{{ route('posts.create') }}"><x-dashboard.icon name="plus" />Signaler un objet</a></div>
        <div class="ps-hero-art" aria-hidden="true"><div class="ps-ticket-shadow"></div><div class="ps-ticket ps-ticket-back"></div><div class="ps-ticket"><div class="ps-ticket-top"><span>AERO<span class="ps-ticket-light">CONNECT</span></span><x-dashboard.icon name="search" /></div><div class="ps-ticket-main"><span>Perdu ou trouvé ?</span><strong>Ensemble,<br>retrouvons-le.</strong><div class="ps-ticket-route"><i></i><span></span><i></i></div></div><div class="ps-ticket-bottom"><span>SIGNALER · ÉCHANGER · RETROUVER</span><div class="ps-barcode"></div></div></div></div>
    </header>
    @include('posts.feedback')
    <div class="ps-grid">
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
        <aside class="ps-sidebar" aria-label="Votre espace communautaire">
            <section class="ps-profile-card"><span class="ps-avatar ps-avatar-large">{{ \Illuminate\Support\Str::upper(\Illuminate\Support\Str::substr(trim($user->name), 0, 1)) }}</span><p class="ps-eyebrow">Mes signalements</p><h2>{{ $user->name }}</h2><p>{{ $myPostCount }} {{ $myPostCount === 1 ? 'post partagé' : 'posts partagés' }}</p><a href="{{ route('posts.index', ['mine' => 1]) }}">Voir mes signalements <x-dashboard.icon name="arrow" /></a></section>
            <section class="ps-note"><x-dashboard.icon name="help" /><h2>Un détail peut<br>tout changer.</h2><p>Décrivez l’objet et le lieu avec précision. Vous l’avez retrouvé ou rendu ? Passez votre signalement en « Résolu » depuis Modifier.</p><a href="{{ route('posts.create') }}">Déclarer un objet →</a></section>
            <p class="ps-community-note">Pour un objet trouvé, gardez un détail distinctif afin de vérifier l’identité de son propriétaire lors de la restitution.</p>
        </aside>
    </div>
</main>
@endsection
