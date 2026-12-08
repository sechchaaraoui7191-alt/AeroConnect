<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="robots" content="noindex, nofollow">
    <meta name="referrer" content="no-referrer">
    <title>@yield('title', 'Mon espace — AeroConnect')</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="db-page">
    <header class="db-header">
        <div class="db-header-inner">
            <a class="db-brand" href="{{ route('dashboard') }}" aria-label="AeroConnect, mon espace">
                <svg class="db-brand-icon" viewBox="0 0 34 28" fill="none" aria-hidden="true"><path d="m3 23 8-10h11l-4 4h10c-7 7-16 9-25 9l-1-1 1-2Z" fill="currentColor"/><path d="m12 11 8-9h10l-9 9h-9Z" fill="currentColor"/></svg>
                <span class="db-brand-name">AeroConnect</span>
            </a>

            <nav class="db-nav" aria-label="Navigation principale">
                <a @if (request()->routeIs('dashboard')) class="is-active" aria-current="page" @endif href="{{ route('dashboard') }}">Mon espace</a>
                <a href="{{ request()->routeIs('dashboard') ? '#flight-search' : route('dashboard').'#flight-search' }}" data-show-search>Vols</a>
                <a href="{{ request()->routeIs('dashboard') ? '#airport-services' : route('dashboard').'#airport-services' }}">Services</a>
                @can('viewAny', \App\Models\Announcement::class)
                    <a @if (request()->routeIs('admin.*')) class="is-active" aria-current="page" @endif href="{{ route('admin.announcements.index') }}">Annonces</a>
                @endcan
                @if (request()->routeIs('posts.*'))
                    <details class="ps-header-menu ps-nav-menu"><summary>Avis</summary><section class="db-popover"><h2>Avis</h2><p>L’espace des avis sera bientôt disponible.</p></section></details>
                @else
                    <button type="button" class="db-nav-link" data-open-dialog="avis-dialog" aria-haspopup="dialog" aria-controls="avis-dialog">Avis</button>
                @endif
                <a @if (request()->routeIs('posts.*')) class="is-active" aria-current="page" @endif href="{{ route('posts.index') }}">Posts</a>
                @if (request()->routeIs('posts.*'))
                    <details class="ps-header-menu ps-nav-menu"><summary>Aide</summary><section class="db-popover"><h2>Objets perdus et trouvés</h2><p>Signalez un objet perdu ou trouvé, échangez des informations dans les commentaires et conservez vos likes.</p><p>Le menu « … » permet de modifier ou supprimer vos posts. Depuis Modifier, passez le signalement en « Résolu » lorsque l’objet est retrouvé ou rendu.</p></section></details>
                @else
                    <button type="button" class="db-nav-link" data-open-dialog="help-dialog">Aide</button>
                @endif
            </nav>

            <div class="db-header-actions">
                @if (request()->routeIs('posts.*'))
                    <details class="db-menu-wrapper ps-header-menu"><summary class="db-icon-button" aria-label="Notifications"><x-dashboard.icon name="bell" /></summary><section class="db-popover" aria-label="Notifications"><h2>Notifications</h2><p>Aucune nouvelle notification.</p></section></details>
                    <details class="db-menu-wrapper ps-header-menu"><summary class="db-avatar ps-header-avatar" aria-label="Profil de {{ $user->name }}">{{ \Illuminate\Support\Str::upper(\Illuminate\Support\Str::substr(trim($user->name), 0, 1)) }}</summary><section class="db-popover" aria-label="Votre profil"><h2>{{ $user->name }}</h2><p>{{ $user->email }}</p><p>{{ ucfirst($user->role->value) }}</p></section></details>
                @else
                <div class="db-menu-wrapper">
                    <button class="db-icon-button" type="button" data-toggle-menu="notifications-menu" aria-label="Notifications" aria-expanded="false" aria-controls="notifications-menu">
                        <x-dashboard.icon name="bell" /><span class="db-unread-dot" aria-hidden="true"></span>
                    </button>
                    <section id="notifications-menu" class="db-popover" aria-label="Notifications" hidden>
                       <h2>Notifications</h2>
                       <p>Aucune nouvelle notification.</p>
                    </section>
                </div>
                <div class="db-menu-wrapper">
                    <button class="db-avatar" type="button" data-toggle-menu="profile-menu" aria-label="Profil de {{ $user->name }}" aria-expanded="false" aria-controls="profile-menu">{{ \Illuminate\Support\Str::upper(\Illuminate\Support\Str::substr(trim($user->name), 0, 1)) }}</button>
                    <section id="profile-menu" class="db-popover" aria-label="Votre profil" hidden>
                        <h2>{{ $user->name }}</h2>
                        <p>{{ $user->email }}</p>
                        <p>{{ ucfirst($user->role->value) }}</p>
                    </section>
                </div>
                @endif
                <form class="db-logout-form" method="POST" action="{{ route('logout') }}">
                    @csrf
                    <button class="db-icon-button" type="submit" aria-label="Se déconnecter" title="Se déconnecter"><x-dashboard.icon name="logout" /></button>
                </form>
            </div>
        </div>
    </header>

    @yield('content')

    @include('dashboard.dialogs')
    <p class="db-toast" id="dashboard-feedback" role="status" aria-live="polite" hidden></p>
</body>
</html>
