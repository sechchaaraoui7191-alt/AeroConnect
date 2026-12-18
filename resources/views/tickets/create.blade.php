@extends('layouts.dashboard')

@section('title', 'Informations du passager — AeroConnect')

@section('content')
<main class="db-main db-ticket-form-page">

    <h1 class="db-greeting">Préparez votre billet</h1>

    <button
        type="button"
        class="db-ticket-back"
        onclick="if (window.history.length > 1) { window.history.back(); } else { window.location.href='{{ route('dashboard') }}'; }"
    >
        <i class="fa-solid fa-arrow-left"></i>
        Retour aux vols
    </button>

    <div class="db-ticket-create-layout">

                                    
        <div class="db-panel db-ticket-flight-panel">

            <header class="db-panel-header">
                <h2 class="db-section-title">Votre vol sélectionné</h2>
            </header>

            <div id="ticket-flight-summary">
                Chargement des informations du vol...
            </div>

                </section>

        
                                
        <section class="db-panel db-passenger-panel">

            <header class="db-panel-header">
                <h2 class="db-section-title">Informations du passager</h2>
            </header>

            <p class="db-passenger-description">
                Veuillez remplir les informations nécessaires
                pour générer votre billet de simulation.
            </p>

            <form
                id="passenger-form"
                method="POST"
                action="{{ route('tickets.confirm') }}"
            >
                @csrf

                <div class="db-passenger-fields">

                    <div class="db-search-field">
                        <label for="passenger-name">Nom complet</label>

                        <input
                            class="db-field-value"
                            type="text"
                            id="passenger-name"
                            name="name"
                            value="{{ $user->name }}"
                            placeholder="Votre nom complet"
                            required
                        >
                    </div>

                    <div class="db-search-field">
                        <label for="passenger-email">Adresse e-mail</label>

                        <input
                            class="db-field-value"
                            type="email"
                            id="passenger-email"
                            name="email"
                            value="{{ $user->email }}"
                            placeholder="exemple@email.com"
                            required
                        >
                    </div>

                    <div class="db-search-field">
                        <label for="passenger-phone">Téléphone</label>

                        <input
                            class="db-field-value"
                            type="tel"
                            id="passenger-phone"
                            name="phone"
                            placeholder="+212 6XX XXX XXX"
                            required
                        >
                    </div>

                </div>

                <div class="db-passenger-submit">

                    <button type="submit" class="db-ticket-button">
                        <span>Confirmer les informations</span>
                        <i class="fa-solid fa-arrow-right"></i>
                    </button>

                    <p class="db-ticket-note">
                        Simulation uniquement — aucun paiement requis.
                    </p>

                </div>

            </form>

        </section>

    </div>

</main>
@endsection