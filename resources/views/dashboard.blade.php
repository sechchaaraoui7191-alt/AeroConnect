@extends('layouts.dashboard')

@section('title', 'Mon espace — AeroConnect')

@section('content')
    <main class="db-main" id="dashboard-top" data-dashboard data-user-id="{{ $user->id }}">
        <h1 class="db-greeting">Bonjour, {{ $user->name }}.</h1>

        <form class="db-search" id="flight-search" method="GET" action="{{ route('dashboard') }}" aria-label="Rechercher un vol">
            <input type="hidden" name="search" value="1">
            <label class="db-search-field" for="flight-origin">
                <x-dashboard.icon name="plane-takeoff" />
                <span><span class="db-field-caption">Départ</span>
                    <select class="db-field-value" id="flight-origin" name="origin">
                        <option value="">Toutes les villes</option>
                        @foreach ($airports as $airport)
                            <option value="{{ $airport['city'] }}" @selected($origin === $airport['city'])>{{ $airport['city'] }}</option>
                        @endforeach
                    </select>
                </span>
            </label>
            <button class="db-swap" type="button" data-swap-route aria-label="Inverser le départ et l’arrivée"><x-dashboard.icon name="swap" /></button>
            <label class="db-search-field" for="flight-destination">
                <x-dashboard.icon name="plane-land" />
                <span><span class="db-field-caption">Arrivée</span>
                    <select class="db-field-value" id="flight-destination" name="destination">
                        <option value="">Toutes les villes</option>
                        @foreach ($airports as $airport)
                            <option value="{{ $airport['city'] }}" @selected($destination === $airport['city'])>{{ $airport['city'] }}</option>
                        @endforeach
                    </select>
                </span>
            </label>
            <label class="db-search-field db-date-field" for="flight-date">
                <x-dashboard.icon name="calendar" />
                <span><span class="db-field-caption">Date</span><input class="db-field-value" id="flight-date" name="date" type="date" value="{{ $date }}" required></span>
            </label>
            <button class="db-primary" type="submit">Rechercher</button>
        </form>

        @if ($errors->any())
            <p class="db-search-summary db-search-error" role="alert">{{ $errors->first() }}</p>
        @elseif ($searchApplied)
            <p class="db-search-summary" role="status">{{ count($flights) }} {{ count($flights) === 1 ? 'vol trouvé' : 'vols trouvés' }} pour votre recherche. <a href="{{ route('dashboard') }}">Effacer la recherche</a></p>
        @endif

        <div class="db-grid">
            <div class="db-primary-column">
                <section class="db-panel" aria-labelledby="tracked-flight-heading">
                    <header class="db-panel-header">
                        <h2 class="db-section-title" id="tracked-flight-heading">Votre vol suivi</h2>
                        <button class="db-text-button" type="button" data-flight-details="{{ $trackedFlight['id'] }}">Voir les détails <x-dashboard.icon name="arrow" /></button>
                    </header>

                    <p class="db-flight-meta"><strong class="db-flight-number">{{ $trackedFlight['number'] }}</strong><span aria-hidden="true">·</span><span>{{ $dateLabel }}</span></p>

                    <div class="db-route-grid">
                        <div class="db-route-cities">
                            <div class="db-city-names"><span>{{ $trackedFlight['origin'] }}</span><x-dashboard.icon name="arrow" /><span>{{ $trackedFlight['destination'] }}</span></div>
                            <div class="db-airport-codes"><span>{{ $trackedFlight['origin_code'] }}</span><span>{{ $trackedFlight['destination_code'] }}</span></div>
                        </div>
                        <div class="db-route-times">
                            <time datetime="{{ $trackedFlight['departure'] }}">{{ $trackedFlight['departure'] }}</time>
                            <span class="db-route-line" aria-hidden="true"><x-dashboard.icon name="plane" /></span>
                            <time datetime="{{ $trackedFlight['arrival'] }}">{{ $trackedFlight['arrival'] }}</time>
                        </div>
                    </div>

                    <dl class="db-flight-facts">
                        <div><dt><x-dashboard.icon name="terminal" />Terminal</dt><dd>{{ $trackedFlight['terminal'] }}</dd></div>
                        <div><dt><x-dashboard.icon name="door" />Porte</dt><dd class="db-gate">{{ $trackedFlight['gate'] }}</dd></div>
                        <div><dt><x-dashboard.icon name="users" />Embarquement à</dt><dd>{{ $trackedFlight['boarding'] }}</dd></div>
                    </dl>

                    <ol class="db-journey" aria-label="Exemple des étapes du parcours">
                        <li data-state="complete"><span class="db-step-dot"><x-dashboard.icon name="check" /></span><span>Enregistrement</span></li>
                        <li data-state="current" aria-current="step"><span class="db-step-dot"></span><span>Contrôle</span></li>
                        <li data-state="upcoming"><span class="db-step-dot"></span><span>Embarquement</span></li>
                        <li data-state="upcoming"><span class="db-step-dot"></span><span>Départ</span></li>
                    </ol>
                </section>

                <section class="db-panel db-departures-panel" id="departures" aria-labelledby="departures-heading">
                    <header class="db-panel-header db-departure-heading">
                        <div><h2 class="db-section-title" id="departures-heading">Départs du jour</h2><span class="db-flight-count" data-flight-count aria-live="polite">{{ count($flights) }} {{ count($flights) === 1 ? 'vol' : 'vols' }}</span></div>
                        <div class="db-filters" role="group" aria-label="Filtrer par statut">
                            <button class="db-filter" type="button" data-status-filter="all" aria-pressed="true">Tous</button>
                            <button class="db-filter" type="button" data-status-filter="on_time" aria-pressed="false">À l’heure</button>
                            <button class="db-filter" type="button" data-status-filter="delayed" aria-pressed="false">Retardés</button>
                        </div>
                    </header>

                    <div class="db-table-scroll" tabindex="0" role="region" aria-label="Tableau des vols">
                        <table class="db-table">
                            <thead><tr><th scope="col">Vol</th><th scope="col">Destination</th><th scope="col">Départ</th><th scope="col">Porte</th><th scope="col">Statut</th><th scope="col"><span class="db-sr-only">Favoris</span></th></tr></thead>
                            <tbody>
                                @foreach ($flights as $flight)
                                    <tr data-flight-row data-flight-id="{{ $flight['id'] }}" data-status="{{ $flight['status'] }}">
                                        <th scope="row"><button class="db-flight-link" type="button" data-flight-details="{{ $flight['id'] }}">{{ $flight['number'] }}</button></th>
                                        <td>{{ $flight['destination'] }}</td>
                                        <td><time datetime="{{ $flight['departure'] }}">{{ $flight['departure'] }}</time></td>
                                        <td>{{ $flight['gate'] }}</td>
                                        <td>{{ $flight['status'] === 'delayed' ? 'Retard +'.$flight['delay_minutes'].' min' : $flight['status_label'] }}</td>
                                        <td><button class="db-favorite" type="button" data-favorite="{{ $flight['id'] }}" aria-pressed="false" aria-label="Ajouter le vol {{ $flight['number'] }} aux favoris"><x-dashboard.icon name="star" /></button></td>
                                    </tr>
                                @endforeach
                                <tr data-empty-result @if (count($flights) > 0) hidden @endif><td class="db-empty-state" colspan="6">Aucun vol d’exemple ne correspond à votre recherche.</td></tr>
                            </tbody>
                        </table>
                    </div>
                    <div class="db-table-footer"><a class="db-text-button" href="{{ route('dashboard') }}#departures">Voir tous les vols <x-dashboard.icon name="arrow" /></a></div>
                </section>
            </div>

            <aside class="db-secondary-column" aria-label="Votre destination et les services">
                <figure class="db-destination-image">
                    <img src="{{ asset('images/paris-arrival.png') }}" width="640" height="360" alt="Toits de Paris avec la tour Eiffel à l’horizon." decoding="async">
                    <figcaption>À l’arrivée · {{ $trackedFlight['destination'] }}</figcaption>
                </figure>
                <section id="airport-services" aria-labelledby="services-heading">
                    <h2 class="db-services-title" id="services-heading">Vos essentiels à l’aéroport</h2>
                    <div class="db-service-list">
                        <button class="db-service-link" type="button" data-open-dialog="terminal-dialog"><x-dashboard.icon name="map" /><span>Plan du terminal</span><x-dashboard.icon name="chevron" /></button>
                        <button class="db-service-link" type="button" data-open-dialog="services-dialog"><x-dashboard.icon name="store" /><span>Services</span><x-dashboard.icon name="chevron" /></button>
                        <button class="db-service-link" type="button" data-open-dialog="help-dialog"><x-dashboard.icon name="help" /><span>Assistance</span><x-dashboard.icon name="chevron" /></button>
                    </div>
                </section>
                <p class="db-demo-note">Vols et parcours présentés à titre d’exemple.</p>
            </aside>
        </div>

        <script id="dashboard-data" type="application/json">@json(['flights' => $allFlights, 'date' => $demoDate])</script>
    </main>
@endsection
