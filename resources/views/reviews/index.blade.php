@extends('layouts.dashboard')
@section('title', 'Avis voyageurs — AeroConnect')
@push('head')
    @vite('resources/js/reviews.js')
@endpush
@section('content')
<main class="rv-page rv-immersive {{ $place || $errors->any() || session('success') ? 'rv-panel-open' : '' }}" data-reviews data-search-url="{{ route('reviews.search') }}" data-index-url="{{ route('reviews.index') }}" data-form-errors="{{ $errors->any() ? 'true' : 'false' }}">
    <section class="rv-stage" aria-label="Explorer le monde et les expériences des voyageurs">
        <div id="review-map" class="rv-map" role="region" aria-label="Carte mondiale interactive des avis voyageurs" tabindex="0" data-tiles="{{ config('reviews.tiles') }}" data-attribution="{{ config('reviews.attribution') }}" data-night-tiles="{{ config('reviews.night_tiles') }}" data-world-outline="{{ asset('media/maps/world-countries.geojson') }}"></div>
        <div class="rv-atmosphere" aria-hidden="true"></div>
        <aside class="rv-explorer">
            <p class="rv-eyebrow">LE MONDE, RACONTÉ PAR VOUS</p>
            <h1>Chaque escale,<br>une histoire<span>.</span></h1>
            <p class="rv-explorer-caption">Cliquez sur une ville. Découvrez ses voyageurs.</p>
            <form action="{{ route('reviews.index') }}" method="GET" data-place-search>
                <label class="rv-sr-only" for="destination-query">Rechercher une destination</label>
                <div class="rv-search-field"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" aria-hidden="true"><circle cx="10.5" cy="10.5" r="6.5"/><path d="m16 16 5 5"/></svg><input id="destination-query" type="search" name="q" value="{{ request('q') }}" placeholder="Votre prochaine destination…" minlength="2" maxlength="120" required autocomplete="off"><button type="submit" aria-label="Rechercher une destination">↗</button></div>
            </form>
            <p class="rv-search-status" data-search-status role="status" aria-live="polite">{{ $searchError }}</p>
            <ul class="rv-search-results" data-search-results aria-label="Destinations trouvées">
                @foreach($results as $result)<li><a href="{{ route('reviews.index', ['place' => $result['token']]) }}">{{ $result['name'] }} <small>{{ $result['country'] }}</small></a></li>@endforeach
            </ul>
        </aside>
        <div class="rv-map-actions">
            <button class="rv-world-button" type="button" data-world-view><span aria-hidden="true">◎</span> Vue monde</button>
            <button class="rv-button" type="button" data-share-experience>Partager une expérience <span aria-hidden="true">＋</span></button>
        </div>
        <div class="rv-view-tools"><button type="button" data-night-toggle aria-pressed="true">◎ Vue nocturne</button><button type="button" data-city-zoom @if(!$place) hidden @endif>⌕ Zoomer sur la ville</button></div>
        <p class="rv-map-status" data-map-status role="status"></p>
        <aside class="rv-destination-panel" data-destination-panel aria-label="Expériences de la destination" @if(!$place && !$errors->any() && !session('success')) hidden @endif>
            <header class="rv-panel-toolbar"><span>VOTRE CARNET DE VOYAGE</span><button type="button" data-close-reviews aria-label="Fermer les expériences et revenir à la carte">×</button></header>
            <nav class="rv-panel-tabs" aria-label="Consulter ou partager"><button type="button" data-review-tab="experiences" aria-pressed="true">Les expériences</button><button type="button" data-review-tab="compose" aria-pressed="false">Partager la mienne ↗</button></nav>
            <div class="rv-panel-scroll" data-panel-scroll>
                @if(session('success'))<p class="rv-notice" role="status">{{ session('success') }}</p>@endif
                @if($errors->any())<div class="rv-error" role="alert"><strong>Vérifiez votre avis</strong><ul>@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div>@endif
                <div data-review-content>@include('reviews.list')</div>
            </div>
        </aside>
    </section>
    <dialog class="rv-photo-dialog" data-review-photo-dialog aria-label="Photos du voyage"><button type="button" data-close-photo aria-label="Fermer la photo">×</button><img alt="Photo du voyage en grand format"><div><button type="button" data-photo-prev aria-label="Photo précédente"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="m14 6-6 6 6 6"/></svg></button><span data-photo-position></span><button type="button" data-photo-next aria-label="Photo suivante"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="m10 6 6 6-6 6"/></svg></button></div></dialog>
    <noscript><style>.rv-mode{overflow:auto}.rv-stage{position:relative;min-height:90vh}.rv-explorer{position:relative;top:auto;left:auto;margin:20px}.rv-destination-panel[hidden]{display:block!important}.rv-destination-panel{position:relative;top:auto;right:auto;bottom:auto;width:auto;margin:20px;max-height:none}.rv-panel-scroll{overflow:visible}.rv-map-actions,.rv-panel-tabs,.rv-panel-toolbar button{display:none}</style><p class="rv-notice">Activez JavaScript pour explorer la carte. La recherche et la publication restent accessibles.</p></noscript>
    <script type="application/json" data-review-markers>{!! json_encode($markers, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) !!}</script>
    <script type="application/json" data-selected-place>{!! json_encode($place, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) !!}</script>
</main>
@endsection
