<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="robots" content="noindex, nofollow">
    <meta name="referrer" content="{{ request()->routeIs('reviews.*') ? 'strict-origin-when-cross-origin' : 'no-referrer' }}">
    <title>@yield('title', 'Mon espace — AeroConnect')</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    @stack('head')
</head>
<body class="db-page {{ request()->routeIs('reviews.*') ? 'rv-mode' : '' }}">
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
                <a @if (request()->routeIs('reviews.*')) class="is-active" aria-current="page" @endif href="{{ route('reviews.index') }}">Avis</a>
                <a @if (request()->routeIs('posts.*')) class="is-active" aria-current="page" @endif href="{{ route('posts.index') }}">Posts</a>
                @if (request()->routeIs('posts.*'))
                    <details class="ps-header-menu ps-nav-menu"><summary>Aide</summary><section class="db-popover"><h2>Objets perdus et trouvés</h2><p>Signalez un objet perdu ou trouvé, échangez des informations dans les commentaires et conservez vos likes.</p><p>Le menu « … » permet de modifier ou supprimer vos posts. Depuis Modifier, passez le signalement en « Résolu » lorsque l’objet est retrouvé ou rendu.</p></section></details>
                @elseif (request()->routeIs('reviews.*'))
                    <details class="ps-header-menu ps-nav-menu"><summary>Aide</summary><section class="db-popover"><h2>Avis voyageurs</h2><p>Recherchez une ville ou un pays, ou sélectionnez un lieu sur la carte. Consultez sa note moyenne et les expériences des voyageurs, puis partagez votre avis avec une note et jusqu’à cinq photos.</p></section></details>
                @elseif (request()->routeIs('profile.*'))
                    <details class="ps-header-menu ps-nav-menu"><summary>Aide</summary><section class="db-popover"><h2>Votre profil</h2><p>Modifiez votre nom, votre présentation et votre photo. Pour changer de mot de passe, saisissez d’abord le mot de passe actuel.</p></section></details>
                @else
                    <button type="button" class="db-nav-link" data-open-dialog="help-dialog">Aide</button>
                @endif
            </nav>

            <div class="db-header-actions">
                @if (request()->routeIs('posts.*', 'reviews.*', 'profile.*'))
                    <details class="db-menu-wrapper ps-header-menu"><summary class="db-icon-button" aria-label="Notifications"><x-dashboard.icon name="bell" /></summary><section class="db-popover" aria-label="Notifications"><h2>Notifications</h2><p>Aucune nouvelle notification.</p></section></details>
                    <details class="db-menu-wrapper ps-header-menu"><summary class="db-avatar ps-header-avatar" aria-label="Profil de {{ $user->name }}"><x-user-avatar :user="$user" /></summary><section class="db-popover" aria-label="Votre profil"><h2>{{ $user->name }}</h2><p>{{ $user->email }}</p><p>{{ ucfirst($user->role->value) }}</p><a class="pf-menu-link" href="{{ route('profile.edit') }}">Modifier mon profil →</a></section></details>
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
                    <button class="db-avatar" type="button" data-toggle-menu="profile-menu" aria-label="Profil de {{ $user->name }}" aria-expanded="false" aria-controls="profile-menu"><x-user-avatar :user="$user" /></button>
                    <section id="profile-menu" class="db-popover" aria-label="Votre profil" hidden>
                        <h2>{{ $user->name }}</h2>
                        <p>{{ $user->email }}</p>
                        <p>{{ ucfirst($user->role->value) }}</p>
                        <a class="pf-menu-link" href="{{ route('profile.edit') }}">Modifier mon profil →</a>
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
