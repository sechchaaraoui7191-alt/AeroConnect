@extends('layouts.dashboard')

@section('title', 'Mon espace — AeroConnect')

@section('content')
    <main
        class="db-main"
        id="dashboard-top"
        data-dashboard
        data-user-id="{{ $user->id }}"
        data-login-url="{{ route('login') }}"
    >
        <h1 class="db-greeting">Bonjour, {{ $user->name }}.</h1>

        {{-- Flight search form --}}
        <form
            class="db-search"
            id="flight-search"
            method="GET"
            action="{{ route('dashboard') }}"
            aria-label="Rechercher un vol"
            data-airport-search-url="{{ route('airports.search') }}"
        >
            <input type="hidden" name="search" value="1">

            {{-- Departure airport --}}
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

            {{-- Swap airports --}}
            <button
                class="db-swap"
                type="button"
                data-swap-route
                aria-label="Inverser le départ et l’arrivée"
            >
                <x-dashboard.icon name="swap" />
            </button>

            {{-- Destination airport --}}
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

            {{-- Departure date --}}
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

        {{-- Search feedback --}}
        <div class="db-search-status">
            <p
                id="flight-search-feedback"
                class="db-search-summary @if ($errors->any()) db-search-error @endif"
                data-search-feedback
                role="status"
                aria-live="polite"
                @if (! $errors->any() && ! $searchApplied) hidden @endif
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

        {{-- Main dashboard content --}}
        <div class="db-grid">
            <div class="db-primary-column">

                {{-- Flight results workspace --}}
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
                        {{-- Results face --}}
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

                                <div
                                    class="db-filters"
                                    role="group"
                                    aria-label="Filtrer par statut"
                                >
                                    <button
                                        class="db-filter"
                                        type="button"
                                        data-status-filter="all"
                                        aria-pressed="true"
                                    >
                                        Tous
                                    </button>

                                    <button
                                        class="db-filter"
                                        type="button"
                                        data-status-filter="on_time"
                                        aria-pressed="false"
                                    >
                                        À l’heure
                                    </button>

                                    <button
                                        class="db-filter"
                                        type="button"
                                        data-status-filter="delayed"
                                        aria-pressed="false"
                                    >
                                        Retardés
                                    </button>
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
                                            <th scope="col">Statut</th>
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
                                            <td class="db-empty-state" colspan="7">
                                                Aucun vol trouvé pour cette recherche.
                                                Essayez une autre destination ou une autre date.
                                            </td>
                                        </tr>
                                    </tbody>
                                </table>
                            </div>


                        </section>

                        {{-- Selected flight details face --}}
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


                        </section>
                    </div>
                </div>
                @include('dashboard.announcements')
            </div>

            {{-- Destination and airport services --}}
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

                <section
                    id="airport-services"
                    aria-labelledby="services-heading"
                >
                    <h2 class="db-services-title" id="services-heading">
                        Vos essentiels à l’aéroport
                    </h2>

                    <div class="db-service-list">
                        <button
                            class="db-service-link"
                            type="button"
                            data-open-dialog="terminal-dialog"
                        >
                            <x-dashboard.icon name="map" />
                            <span>Plan du terminal</span>
                            <x-dashboard.icon name="chevron" />
                        </button>

                        <button
                            class="db-service-link"
                            type="button"
                            data-open-dialog="services-dialog"
                        >
                            <x-dashboard.icon name="store" />
                            <span>Services</span>
                            <x-dashboard.icon name="chevron" />
                        </button>

                        <button
                            class="db-service-link"
                            type="button"
                            data-open-dialog="help-dialog"
                        >
                            <x-dashboard.icon name="help" />
                            <span>Assistance</span>
                            <x-dashboard.icon name="chevron" />
                        </button>
                    </div>
                </section>


            </aside>
        </div>

        {{-- Flight row template --}}
        <template id="flight-row-template">
            @include('dashboard.flight-row', ['flight' => null])
        </template>

        {{-- Dashboard data for JavaScript --}}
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