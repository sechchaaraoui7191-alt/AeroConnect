<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="referrer" content="no-referrer">
    <meta name="robots" content="noindex, nofollow">
    <title>@yield('title', 'AeroConnect')</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="auth-page">
    <div class="auth-background" aria-hidden="true">
        <span class="auth-cloud auth-cloud--one"></span>
        <span class="auth-cloud auth-cloud--two"></span>
        <span class="auth-cloud auth-cloud--three"></span>
    </div>

    <main class="auth-shell auth-shell--@yield('card-width', 'regular')">
        <aside class="auth-story" aria-label="Bienvenue sur AeroConnect">
            <a class="auth-brand" href="{{ route('login') }}" aria-label="AeroConnect, accueil">
                <svg class="auth-brand-mark" viewBox="0 0 24 24" fill="none" aria-hidden="true">
                    <path d="m21 3-7 18-4-7-7-4L21 3Z" stroke="currentColor" stroke-width="1.7" stroke-linejoin="round"/>
                    <path d="m10 14 5-5" stroke="currentColor" stroke-width="1.7" stroke-linecap="round"/>
                </svg>
                <span class="auth-brand-name">AeroConnect</span>
            </a>

            <div class="auth-story-copy">
                <h2>Votre voyage<br>commence ici.</h2>
                <p>Retrouvez votre espace AeroConnect, en toute simplicité.</p>
            </div>

            <x-sky-scene />
            <p class="auth-story-caption">Bienvenue à bord</p>
        </aside>

        <section class="auth-card" aria-label="Votre espace AeroConnect">
            @if (session('success') || (session('status') && !request()->routeIs('password.request')))
                <p class="auth-notice" role="status">{{ session('success') ?? session('status') }}</p>
            @endif
            @yield('content')
        </section>
    </main>
    @stack('scripts')
</body>
</html>
