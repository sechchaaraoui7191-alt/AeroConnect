@extends('layouts.dashboard')
@section('title', 'Avis voyageurs — AeroConnect')
@push('head')
    @vite('resources/js/reviews.js')
@endpush
@section('content')
<main class="rv-page" data-reviews data-search-url="{{ route('reviews.search') }}" data-index-url="{{ route('reviews.index') }}">
    <header class="rv-heading">
        <div><p class="rv-eyebrow">LE MONDE, RACONTÉ PAR VOUS</p><h1>Avis voyageurs<span>.</span></h1><p>Une destination en tête ? Découvrez les expériences de ceux qui y sont allés.</p></div>
        <a class="rv-button" href="#review-compose">Partager mon expérience <span aria-hidden="true">↗</span></a>
    </header>
    @if(session('success'))<p class="rv-notice" role="status">{{ session('success') }}</p>@endif
    @if($errors->any())<div class="rv-error" role="alert"><strong>Vérifiez votre avis</strong><ul>@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div>@endif
    <section class="rv-explore" aria-label="Explorer les destinations">
        <div class="rv-map-wrap">
            <div id="review-map" class="rv-map" role="region" aria-label="Carte mondiale interactive des avis voyageurs" tabindex="0" data-tiles="{{ config('reviews.tiles') }}" data-attribution="{{ config('reviews.attribution') }}"></div>
            <span class="rv-map-label">Votre prochaine histoire commence ici</span>
        </div>
        <aside class="rv-search-panel">
            <span class="rv-compass" aria-hidden="true">◎</span><p class="rv-eyebrow">À VOUS D’EXPLORER</p>
            <h2>Où partons-nous ?</h2><p>Une ville, un pays, une envie d’ailleurs.</p>
            <form action="{{ route('reviews.index') }}" method="GET" data-place-search>
                <label for="destination-query">Rechercher une destination</label>
                <div class="rv-search-field"><input id="destination-query" type="search" name="q" value="{{ request('q') }}" placeholder="Ville ou pays…" minlength="2" maxlength="120" required autocomplete="off"><button type="submit" aria-label="Rechercher une destination">↗</button></div>
            </form>
            <p class="rv-search-status" data-search-status role="status" aria-live="polite">{{ $searchError }}</p>
            <ul class="rv-search-results" data-search-results aria-label="Destinations trouvées">
                @foreach($results as $result)<li><a href="{{ route('reviews.index', ['place' => $result['token']]) }}">{{ $result['name'] }} <small>{{ $result['country'] }}</small></a></li>@endforeach
            </ul>
            <div class="rv-map-help"><span aria-hidden="true">✦</span><p>Cliquez sur un repère pour découvrir ses avis, ou sur la carte pour explorer un nouveau lieu.</p></div>
            <p class="rv-provider">Recherche géographique : Photon · données OpenStreetMap.</p>
        </aside>
    </section>
    <noscript><p class="rv-notice">Activez JavaScript pour déplacer la carte. La recherche et la publication restent disponibles ci-dessous.</p></noscript>
    <p class="rv-map-status" data-map-status role="status"></p>
    <div data-review-content>@include('reviews.list')</div>
    <script type="application/json" data-review-markers>{!! json_encode($markers, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) !!}</script>
    <script type="application/json" data-selected-place>{!! json_encode($place, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) !!}</script>
</main>
@endsection
