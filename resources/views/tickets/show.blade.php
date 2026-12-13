@extends('layouts.dashboard')

@section('title', 'Mon billet - AeroConnect')

@section('body_class', 'db-ticket-confirmation-page')

@section('content')

<main class="db-ticket-page" data-ticket-animation>

    {{-- PRINTER --}}
    <div class="db-ticket-printer">
        <div class="db-printer-top">
            <span class="db-printer-label">TICKET PRINTER</span>
            <span class="db-printer-light"></span>
        </div>

        <div class="db-printer-slot"></div>
    </div>


    {{-- BOARDING PASS --}}
    <div class="db-ticket-card" data-ticket-paper>

        {{-- MAIN TICKET --}}
        <section class="db-ticket-content">

            <header class="db-ticket-top">
                <div class="db-ticket-brand">
                    <div class="db-ticket-logo">
                        <svg viewBox="0 0 34 28" fill="none">
                            <path d="m3 23 8-10h11l-4 4h10c-7 7-16 9-25 9l-1-1 1-2Z" fill="currentColor"/>
                            <path d="m12 11 8-9h10l-9 9h-9Z" fill="currentColor"/>
                        </svg>
                        <strong>AeroConnect</strong>
                    </div>
                </div>
            </header>


            {{-- ROUTE --}}
            <div class="db-ticket-route">

                <div class="db-ticket-airport">
                    <span class="db-ticket-city-label">DÉPART</span>
                    <strong class="db-ticket-code">
                        {{ $flight['origin'] }}
                    </strong>
                </div>

                <div class="db-ticket-route-line">
                     <svg
                         class="db-ticket-flight-path"
                         xmlns="http://www.w3.org/2000/svg"
                         viewBox="0 0 320 90"
                         role="img"
                         aria-label="Flight route from Casablanca to Paris"
                     >
                         <defs>
                             <filter id="airplaneGlow" x="-100%" y="-100%" width="300%" height="300%">
                                <feGaussianBlur stdDeviation="3" result="blur"/>
                                <feMerge>
                                    <feMergeNode in="blur"/>
                                    <feMergeNode in="SourceGraphic"/>
                               </feMerge>
                            </filter>
                       </defs>

                      <!-- Curved flight route -->
                      <path
                          class="db-flight-path-background"
                          d="M 18 65 C 90 5, 230 5, 302 65"
                       />

                       <path
                           class="db-flight-path-dashes"
                           d="M 18 65 C 90 5, 230 5, 302 65"
                        />

                        <!-- Departure marker -->
                       <circle cx="18" cy="65" r="5" class="db-flight-marker-outer"/>
                       <circle cx="18" cy="65" r="2.2" class="db-flight-marker-inner"/>
                 
                        <!-- Destination marker -->
                        <circle cx="302" cy="65" r="5" class="db-flight-marker-outer"/>
                        <circle cx="302" cy="65" r="2.2" class="db-flight-marker-inner"/>

                        <!-- Animated airplane follows the actual SVG path -->
                        <g class="db-ticket-plane-moving" filter="url(#airplaneGlow)">
                           <g transform="rotate(90 12 12)">
                              <path
                                  d="M21 16v-2l-8-5V3.5a1.5 1.5 0 0 0-3 0V9l-8 5v2l8-2.5V19l-2 1.5V22l3.5-1 3.5 1v-1.5L13 19v-5.5L21 16Z"
                                  fill="#2563EB"
                               />
                           </g>

                            <animateMotion
                                  dur="7s"
                                  repeatCount="indefinite"
                                  rotate="auto"
                                  path="M 18 65 C 90 5, 230 5, 302 65"
                            />
                         </g>

                           <!-- Static airplane used for PDF rendering -->
                         <g
                           class="db-ticket-plane-static"
                           transform="translate(148 8) rotate(90 12 12)"
                           filter="url(#airplaneGlow)"
                         >
                           <path
                               d="M21 16v-2l-8-5V3.5a1.5 1.5 0 0 0-3 0V9l-8 5v2l8-2.5V19l-2 1.5V22l3.5-1 3.5 1v-1.5L13 19v-5.5L21 16Z"
                               fill="#2563EB"
                             />
                        </g>
                 </svg>
             </div>
                

                <div class="db-ticket-airport db-ticket-destination">
                    <span class="db-ticket-city-label">DESTINATION</span>
                    <strong class="db-ticket-code">
                        {{ $flight['destination'] }}
                    </strong>
                </div>

            </div>


            <div class="db-ticket-section-title">
                INFORMATIONS DU VOL
            </div>

            <div class="db-ticket-details">

                <div class="db-ticket-detail">
                    <span>PASSAGER</span>
                    <strong>{{ $passenger['name'] }}</strong>
                </div>

                <div class="db-ticket-detail">
                    <span>NUMÉRO DU VOL</span>
                    <strong>{{ $flight['number'] ?? 'Non disponible' }}</strong>
                </div>

                <div class="db-ticket-detail">
                    <span>DATE</span>
                    <strong>{{ $flight['date'] }}</strong>
                </div>

                <div class="db-ticket-detail">
                    <span>HEURE DE DÉPART</span>
                    <strong>{{ $flight['departure'] ?? 'Non disponible' }}</strong>
                </div>

                <div class="db-ticket-detail">
                    <span>HEURE D'ARRIVÉE</span>
                    <strong>{{ $flight['arrival'] ?? 'Non disponible' }}</strong>
                </div>

                <div class="db-ticket-detail">
                    <span>PRIX INDICATIF</span>
                    <strong>
                        {{ $flight['price'] ?? 'Non disponible' }}
                        {{ $flight['currency'] ?? '' }}
                    </strong>
                </div>

                <div class="db-ticket-detail">
                    <span>ADRESSE E-MAIL</span>
                    <strong>{{ $passenger['email'] }}</strong>
                </div>

                <div class="db-ticket-detail">
                    <span>TÉLÉPHONE</span>
                    <strong>{{ $passenger['phone'] }}</strong>
                </div>

            </div>

        </section>


        {{-- DETACHABLE STUB --}}
        <aside class="db-ticket-stub">

            <span class="db-ticket-reference-label">
                RÉFÉRENCE DU BILLET
            </span>

            <strong class="db-ticket-reference">
                {{ $ticketNumber }}
            </strong>

            <div class="db-ticket-barcode">
                <div class="db-ticket-barcode-lines"></div>
            </div>

            <span class="db-ticket-stub-bottom">
                BOARDING PASS
            </span>

        </aside>

    </div>


    {{-- DOWNLOAD --}}
    <div class="db-ticket-download-area">

        <button type="button"
                class="db-primary db-ticket-download-button"
                data-ticket-download>

            <i class="fa-solid fa-plane" data-ticket-plane></i>

            <span>Télécharger mon billet</span>

            <i class="fa-solid fa-download"></i>

        </button>

        <p>
            Votre billet de simulation est prêt.
        </p>

    </div>
        {{-- CITY DISCOVERY --}}
    <section class="db-city-discovery" data-city-discovery>

        <div class="db-city-discovery-heading">
            <span>DISCOVER YOUR JOURNEY</span>
            <h2>Découvrez vos destinations</h2>
            <p>
                Explorez les villes de votre prochain voyage.
            </p>
        </div>

        <div class="db-city-discovery-grid">

            {{-- Departure --}}
            <article
                   class="db-city-card"
                   data-city-review-card
                   data-review-url="{{ route('reviews.index') }}"
                   role="link"
                   tabindex="0"
            >

                <figure
                    class="db-city-photo"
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
                            Chargement de la photo...
                        </div>

                    </div>
                </figure>

                <div class="db-city-card-info">
                    <span>VOTRE DÉPART</span>
                    <h3 data-city-name="origin">Départ</h3>
                    <a href="#"
   class="db-city-review-link"
   data-city-review-link>
    Découvrir les avis
    <span aria-hidden="true">→</span>
</a>
                </div>

            </article>

            {{-- Destination --}}
            <article
                   class="db-city-card"
                   data-city-review-card
                   data-review-url="{{ route('reviews.index') }}"
                   role="link"
                   tabindex="0"
             >

                <figure
                    class="db-city-photo"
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
                            Chargement de la photo...
                        </div>

                    </div>
                </figure>

                <div class="db-city-card-info">
                    <span>VOTRE DESTINATION</span>
                    <h3 data-city-name="destination">Destination</h3>
                    <a href="#"
   class="db-city-review-link"
   data-city-review-link>
    Découvrir les avis
    <span aria-hidden="true">→</span>
</a>
                </div>

            </article>

        </div>

    </section>

</main>

@endsection