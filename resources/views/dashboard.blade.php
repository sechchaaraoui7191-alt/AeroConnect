@extends('layouts.dashboard')

@section('title', 'Mon espace — AeroConnect')

@section('content')
    <main
        class="db-main"
        id="dashboard-top"
        data-dashboard
        data-user-id="{{ $user->id }}"
        data-login-url="{{ route('login') }}"
        data-ticket-url="{{ route('tickets.create') }}"
    >
        <section class="db-travel-hero" aria-labelledby="dashboard-welcome">
            <div class="db-travel-intro">
                <p class="db-travel-eyebrow">Explorez. Rêvez. Découvrez.</p>
                <h1 class="db-greeting" id="dashboard-welcome">Bienvenue,<br><span>{{ $user->name }}.</span></h1>
                <p class="db-travel-expression">Un billet vers l’infini.<br>Au-delà des frontières, au cœur de l’évasion.</p>
            </div>
            <figure class="db-travel-visual">
                <img src="{{ asset('media/dashboard/new-york-welcome.png') }}" width="1200" height="675" alt="Les gratte-ciel de Manhattan et l’Empire State Building illuminés au crépuscule" fetchpriority="high" decoding="async">
            </figure>
            <svg class="db-travel-shape" width="0" height="0" aria-hidden="true" focusable="false"><defs><clipPath id="dashboard-travel-curve" clipPathUnits="objectBoundingBox"><path d="M .47 0 H .98 Q 1 0 1 .04 V .74 C 1 .9 .89 1 .72 1 H .28 C .15 1 .06 .89 .025 .74 C -.025 .53 .005 .36 .14 .27 C .27 .18 .39 .23 .47 0 Z"/></clipPath></defs></svg>
        </section>

                                    
        <form
            class="db-search"
            id="flight-search"
            method="GET"
            action="{{ route('dashboard') }}"
            aria-label="Rechercher un vol"
            data-airport-search-url="{{ route('airports.search') }}"
        >
            <input type="hidden" name="search" value="1">

                                       
            <label class="db-search-field" for="flight-origin">
                <x-dashboard.icon name="plane-takeoff" />

                <span class="db-autocomplete">
                    <span class="db-field-caption">Départ</span>

                    <input
                        class="db-field-value"
                        id="flight-origin"
                        type="text"
                        name="origin_label"
                        value="{{ $origin }}"
                        placeholder="Ville ou aéroport"
                        autocomplete="off"
                        role="combobox"
                        aria-autocomplete="list"
                        aria-expanded="false"
                        aria-controls="origin-suggestions"
                        required
                    >

                    <input
                        type="hidden"
                        id="flight-origin-code"
                        name="origin"
                        value="{{ $searchApplied ? $originCode : '' }}"
                    >

                    <ul
                        class="db-airport-suggestions"
                        id="origin-suggestions"
                        role="listbox"
                        hidden
                    ></ul>
                </span>
            </label>

                                   
            <button
                class="db-swap"
                type="button"
                data-swap-route
                aria-label="Inverser le départ et l’arrivée"
            >
                <x-dashboard.icon name="swap" />
            </button>

                                         
            <label class="db-search-field" for="flight-destination">
                <x-dashboard.icon name="plane-land" />

                <span class="db-autocomplete">
                    <span class="db-field-caption">Arrivée</span>

                    <input
                        class="db-field-value"
                        id="flight-destination"
                        type="text"
                        name="destination_label"
                        value="{{ $destination }}"
                        placeholder="Ville ou aéroport"
                        autocomplete="off"
                        role="combobox"
                        aria-autocomplete="list"
                        aria-expanded="false"
                        aria-controls="destination-suggestions"
                        required
                    >

                    <input
                        type="hidden"
                        id="flight-destination-code"
                        name="destination"
                        value="{{ $searchApplied ? $destinationCode : '' }}"
                    >

                    <ul
                        class="db-airport-suggestions"
                        id="destination-suggestions"
                        role="listbox"
                        hidden
                    ></ul>
                </span>
            </label>

                                    
            <label class="db-search-field db-date-field" for="flight-date">
                <x-dashboard.icon name="calendar" />

                <span>
                    <span class="db-field-caption">Date</span>

                    <input
                        class="db-field-value"
                        id="flight-date"
                        name="date"
                        type="date"
                        value="{{ $date }}"
                        required
                    >
                </span>
            </label>

            <button class="db-primary" type="submit" data-search-submit>
                <span data-search-label>Rechercher</span>
            </button>
        </form>

                                 
        <div class="db-search-status">
            <p
                id="flight-search-feedback"
                class="db-search-summary @if ($errors->any()) db-search-error @endif"
                data-search-feedback
                role="status"
                aria-live="polite"
                @if (! $errors->any() && (! $searchApplied || count($flights) === 0)) hidden @endif
            >
                @if ($errors->any())
                    {{ $errors->first() }}
                @elseif ($searchApplied)
                    {{ count($flights) }}
                    {{ count($flights) === 1 ? 'vol trouvé' : 'vols trouvés' }}
                    pour votre recherche.
                @endif
            </p>

            <a
                class="db-search-signin"
                data-search-signin
                href="{{ route('login') }}"
                hidden
            >
                Se reconnecter
            </a>
        </div>

                                        
        <div class="db-grid">
            <div class="db-primary-column">

                                                  
                <div
                    class="db-flight-workspace"
                    data-flight-workspace
                    @if (! $searchApplied) hidden @endif
                >
                    <div
                        class="db-flip-card"
                        data-flip-card
                        data-side="results"
                    >
                                              
                        <section
                            class="db-panel db-departures-panel db-card-face db-card-front"
                            id="departures"
                            data-results-face
                            aria-labelledby="departures-heading"
                            aria-hidden="false"
                        >
                            <header class="db-panel-header db-departure-heading">
                                <div>
                                    <h2
                                        class="db-section-title"
                                        id="departures-heading"
                                        tabindex="-1"
                                    >
                                        Résultats de recherche
                                    </h2>

                                    <span
                                        class="db-flight-count"
                                        data-flight-count
                                        aria-live="polite"
                                    >
                                        {{ count($flights) }}
                                        {{ count($flights) === 1 ? 'vol' : 'vols' }}
                                    </span>
                                </div>
                            </header>

                            <div
                                class="db-table-scroll"
                                tabindex="0"
                                role="region"
                                aria-label="Tableau des vols"
                            >
                                <table class="db-table">
                                    <thead>
                                        <tr>
                                            <th scope="col">Vol</th>
                                            <th scope="col">Destination</th>
                                            <th scope="col">Départ</th>
                                            <th scope="col">Porte</th>
                                            <th scope="col">
                                                <span class="db-sr-only">Favoris</span>
                                            </th>
                                            <th scope="col">
                                                <span class="db-sr-only">Choisir un vol</span>
                                            </th>
                                        </tr>
                                    </thead>

                                    <tbody data-results-body>
                                        @foreach ($flights as $flight)
                                            @include('dashboard.flight-row', ['flight' => $flight])
                                        @endforeach

                                        <tr
                                            data-empty-result
                                            @if (count($flights) > 0) hidden @endif
                                        >
                                            <td class="db-empty-state" colspan="6" aria-live="polite">
                                                Aucun vol trouvé pour cette recherche.
                                                Essayez une autre destination ou une autre date.
                                            </td>
                                        </tr>
                                    </tbody>
                                </table>
                            </div>


                        </section>

                                                              
                        <section
                            class="db-panel db-selected-flight db-card-face db-card-back"
                            data-details-face
                            aria-labelledby="selected-flight-heading"
                            aria-hidden="true"
                            inert
                        >
                            <header class="db-panel-header">
                                <h2
                                    class="db-section-title"
                                    id="selected-flight-heading"
                                    data-selected-heading
                                    tabindex="-1"
                                >
                                    Votre vol suivi
                                </h2>

                                <button
                                    class="db-text-button db-back-button"
                                    type="button"
                                    data-return-results
                                >
                                    <x-dashboard.icon name="chevron" />
                                    Retour
                                </button>
                            </header>

                            <p class="db-flight-meta">
                                <strong
                                    class="db-flight-number"
                                    data-selected-number
                                ></strong>

                                <span aria-hidden="true">·</span>
                                <span data-selected-date></span>
                            </p>

                            <h3
                                class="db-selected-route"
                                data-selected-route
                            ></h3>

                            <dl
                                class="db-selected-grid"
                                data-selected-details
                            ></dl>
                            <div class="db-ticket-action">
                               <button
                                   type="button"
                                   class="db-ticket-button"
                                   data-take-ticket
                                >
                                  <span>Prendre mon billet</span>
                                  <x-dashboard.icon name="chevron" />
                                </button>

                                <p class="db-ticket-note">
                                     Réservation simulée — aucun paiement requis.
                                </p>
                            </div>
                      </section>
                    </div>
                </div>
                @if($user->role === \App\Enums\UserRole::Administrateur)
                    @include('dashboard.user-statistics')
                @endif
                @include('dashboard.community-reviews')
            </div>

                                                      
            <aside
                class="db-secondary-column"
                aria-label="Destination et services de l’aéroport"
            >
                <figure
                    class="db-destination-image"
                    data-destination-photo
                    data-photo-endpoint="{{ route('destinations.photo') }}"
                    aria-busy="false"
                >
                    <div class="db-destination-visual">
                        <img
                            data-photo-image
                            width="1600"
                            height="900"
                            alt=""
                            decoding="async"
                            referrerpolicy="no-referrer"
                            hidden
                        >

                        <div
                            class="db-destination-placeholder"
                            data-photo-placeholder
                            role="status"
                            aria-live="polite"
                        >
                            Choisissez une destination pour découvrir sa photo.
                        </div>
                    </div>
                </figure>

                @include('dashboard.announcements')


            </aside>
        </div>

                                     
        <template id="flight-row-template">
            @include('dashboard.flight-row', ['flight' => null])
        </template>

                                               
        @php
              $dashboardData = [
                 'flights' => $allFlights,
                 'results' => $flights,
                 'date' => $date,
                 'searchApplied' => $searchApplied,
              ];
       @endphp

        <script id="dashboard-data" type="application/json">@json($dashboardData)</script>
    </main>
@endsection
