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
<body class="db-page @yield('body_class') {{ request()->routeIs('posts.*') ? 'posts-area' : '' }} {{ request()->routeIs('admin.announcements.*') ? 'announcements-area' : '' }} {{ request()->routeIs('dashboard') ? 'db-dashboard-page' : '' }} {{ request()->routeIs('reviews.*') ? 'rv-mode' : '' }} {{ request()->routeIs('profile.*', 'notifications.*', 'complaints.*') ? 'pf-body' : '' }}">
    <header class="db-header">
        <div class="db-header-inner">
            <a class="db-brand" href="{{ route('dashboard') }}" aria-label="AeroConnect, mon espace">
                <x-brand-logo class="db-brand-icon" />
                <span class="db-brand-name">AeroConnect</span>
            </a>

            <nav class="db-nav" aria-label="Navigation principale">
                <a @if (request()->routeIs('dashboard')) class="is-active" aria-current="page" @endif href="{{ route('dashboard') }}">Mon espace</a>
                <a href="{{ request()->routeIs('dashboard') ? '#flight-search' : route('dashboard').'#flight-search' }}" data-show-search>Vols</a>
                @can('viewAny', \App\Models\Announcement::class)
                    <a @if (request()->routeIs('admin.*')) class="is-active" aria-current="page" @endif href="{{ route('admin.announcements.index') }}">Annonces</a>
                @endcan
                <a @if (request()->routeIs('reviews.*')) class="is-active" aria-current="page" @endif href="{{ route('reviews.index') }}">Avis</a>
                <a @if (request()->routeIs('posts.*')) class="is-active" aria-current="page" @endif href="{{ route('posts.index') }}">Publications</a>
                    <button type="button" class="db-nav-link" data-traveler-help="traveler-help-dialog" aria-haspopup="dialog">Aide</button>
            </nav>

            <div class="db-header-actions">
                <x-notification-bell />
                <a class="db-avatar pf-profile-link" href="{{ route('profile.edit') }}" aria-label="Ouvrir mon profil" title="Mon profil"><x-user-avatar :user="$user" /></a>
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
