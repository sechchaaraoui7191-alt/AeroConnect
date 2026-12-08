@extends('layouts.dashboard')
@section('title', 'Posts — La communauté AeroConnect')
@section('content')
<main class="db-main ps-page">
    <header class="ps-hero">
        <div class="ps-hero-copy"><p class="ps-eyebrow">La communauté AeroConnect</p><h1>Le voyage<br>se partage<span>.</span></h1><p class="ps-intro">Une escale à raconter, une adresse à recommander.<br>Faites une place à vos découvertes.</p><a class="ps-primary" href="{{ route('posts.create') }}"><x-dashboard.icon name="plus" />Créer un post</a></div>
        <div class="ps-hero-art" aria-hidden="true"><div class="ps-ticket-shadow"></div><div class="ps-ticket ps-ticket-back"></div><div class="ps-ticket"><div class="ps-ticket-top"><span>AERO<span class="ps-ticket-light">CONNECT</span></span><x-dashboard.icon name="spark" /></div><div class="ps-ticket-main"><span>Votre prochaine histoire</span><strong>À vous<br>de l’écrire.</strong><div class="ps-ticket-route"><i></i><span></span><i></i></div></div><div class="ps-ticket-bottom"><span>RENCONTRER · DÉCOUVRIR · PARTAGER</span><div class="ps-barcode"></div></div></div></div>
    </header>
    @include('posts.feedback')
    <div class="ps-grid">
        <section class="ps-feed" aria-label="Fil des publications">
            <nav class="ps-tabs" aria-label="Filtrer les publications"><a href="{{ route('posts.index') }}" @if (! $mine) aria-current="page" @endif>Tous les posts</a><a href="{{ route('posts.index', ['mine' => 1]) }}" @if ($mine) aria-current="page" @endif>Mes posts</a><span>Les plus récents d’abord</span></nav>
            @forelse ($posts as $post)
                @include('posts.card', ['inFeed' => true])
            @empty
                <div class="ps-empty"><span class="ps-empty-icon"><x-dashboard.icon name="edit" /></span><h2>{{ $mine ? 'Votre carnet attend sa première histoire.' : 'Et si vous ouvriez la conversation ?' }}</h2><p>{{ $mine ? 'Vos publications apparaîtront ici, au fil de vos voyages.' : 'Partagez un souvenir, un conseil ou une découverte avec les autres voyageurs.' }}</p><a class="ps-primary" href="{{ route('posts.create') }}">Écrire le premier post <x-dashboard.icon name="arrow" /></a></div>
            @endforelse
            @include('posts.pagination', ['paginator' => $posts])
        </section>
        <aside class="ps-sidebar" aria-label="Votre espace communautaire">
            <section class="ps-profile-card"><span class="ps-avatar ps-avatar-large">{{ \Illuminate\Support\Str::upper(\Illuminate\Support\Str::substr(trim($user->name), 0, 1)) }}</span><p class="ps-eyebrow">Votre carnet de voyage</p><h2>{{ $user->name }}</h2><p>{{ $myPostCount }} {{ $myPostCount === 1 ? 'post partagé' : 'posts partagés' }}</p><a href="{{ route('posts.index', ['mine' => 1]) }}">Voir mes publications <x-dashboard.icon name="arrow" /></a></section>
            <section class="ps-note"><x-dashboard.icon name="spark" /><h2>Les petits conseils<br>font les grands voyages.</h2><p>Une bonne adresse, un détail qui change tout… votre expérience peut aider quelqu’un.</p><a href="{{ route('posts.create') }}">Partager une découverte →</a></section>
            <p class="ps-community-note">Un espace d’échange entre voyageurs. Gardons les discussions bienveillantes et les informations personnelles privées.</p>
        </aside>
    </div>
</main>
@endsection
