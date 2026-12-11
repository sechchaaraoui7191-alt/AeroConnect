<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Connexion — AeroConnect</title>

    <style>
        * {
            box-sizing: border-box;
        }

        body {
            margin: 0;
            min-height: 100vh;
            display: grid;
            place-items: center;
            padding: 20px;
            background: #f1f5fb;
            color: #17243b;
            font-family: Arial, sans-serif;
            line-height: 1.6;
        }

        .card {
            width: 100%;
            max-width: 440px;
            padding: 32px;
            background: white;
            border: 1px solid #dbe3ef;
            border-radius: 16px;
        }

        .brand {
            color: #2563eb;
            font-size: 22px;
            font-weight: bold;
        }

        h1 {
            font-size: 25px;
        }

        label {
            display: block;
            margin-bottom: 8px;
            font-weight: bold;
        }

        input {
            width: 100%;
            padding: 12px;
            margin-bottom: 16px;
            border: 1px solid #64748b;
            border-radius: 8px;
            font-size: 16px;
        }

        input:focus {
            outline: 3px solid #93c5fd;
            outline-offset: 2px;
        }

        .error {
            color: #b91c1c;
            font-size: 14px;
        }

        button {
            width: 100%;
            padding: 13px;
            margin-top: 12px;
            background: #2563eb;
            color: white;
            border: 0;
            border-radius: 8px;
            font-size: 16px;
            font-weight: bold;
            cursor: pointer;
        }

        button:hover {
            background: #1d4ed8;
        }
    </style>
    @include('auth.theme')
    <link rel="stylesheet" href="{{ asset('css/auth-sky.css') }}?v=5">
    <noscript><style>.auth-sky .sky-login-panel{opacity:1!important;visibility:visible!important;transform:none!important;pointer-events:auto!important}.auth-sky .sky-plane{display:none!important}</style></noscript>
</head>

<body class="auth-page auth-sky" data-sky-login data-keep-visible="{{ $errors->any() || session('status') || session('success') || old('email') ? 'true' : 'false' }}">
    <div class="sky-backdrop" aria-hidden="true">
        <video data-sky-video autoplay muted loop playsinline preload="metadata" tabindex="-1">
            <source src="{{ asset('media/auth/clouds.mp4') }}" type="video/mp4">
        </video>
    </div>
    <div class="sky-layout">
        <section class="sky-invitation" aria-label="Décollage vers la connexion">
            <button class="sky-plane" type="button" data-sky-plane aria-label="Afficher le formulaire de connexion" aria-controls="sky-login-panel">
                <canvas data-sky-aircraft aria-hidden="true"></canvas>
                <img class="sky-plane-placeholder" src="{{ asset('media/auth/airplane-front.png') }}" alt="" fetchpriority="high">
            </button>
            <button class="sky-open" type="button" data-sky-open aria-controls="sky-login-panel">Afficher la connexion <span aria-hidden="true">→</span></button>
        </section>

    <main class="card sky-login-panel" id="sky-login-panel" data-sky-panel aria-label="Connexion à AeroConnect">

        <div class="brand">AeroConnect</div>

        <h1>Connexion</h1>

        <p>Connectez-vous à votre compte AeroConnect.</p>

        @if (session('success') || session('status'))
            <p role="status">{{ session('success') ?? session('status') }}</p>
        @endif

        <form method="POST" action="{{ route('login.submit') }}">

            @csrf

            <label for="email">Adresse email</label>

            <input
                type="email"
                id="email"
                name="email"
                value="{{ is_string(old('email')) ? old('email') : '' }}"
                autocomplete="username"
                maxlength="255"
                placeholder="exemple@email.com"
                required
            >

            @error('email')
                @if (! preg_match('/^Veuillez patienter [0-9]+ secondes avant de demander un code\.$/u', $message))
                    <p class="error">{{ $message }}</p>
                @endif
            @enderror

            <label for="password">Mot de passe</label>

            <input
                type="password"
                id="password"
                name="password"
                autocomplete="current-password"
                placeholder="Votre mot de passe"
                required
            >

            @error('password')
                <p class="error">{{ $message }}</p>
            @enderror

            <button type="submit">Se connecter</button>

        </form>

        <p><a href="{{ route('password.request') }}">Mot de passe oublié ?</a></p>
        <p>Pas encore de compte ? <a href="{{ route('register') }}">S’inscrire</a></p>

    </main>
    </div>
    @vite('resources/js/auth-sky.js')
    <script>
        // The login remains usable if the module cannot load at all.
        window.setTimeout(function () {
            const scene = document.querySelector('[data-sky-login]');
            if (scene && scene.dataset.threeReady !== 'true') {
                scene.classList.add('sky-flight-complete');
                scene.querySelector('[data-sky-panel]').inert = false;
            }
        }, 7000);
    </script>

</body>
</html>
