<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Inscription — AeroConnect</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-screen overflow-y-auto bg-gradient-to-br from-blue-950 via-blue-900 to-sky-800 flex items-center justify-center p-3 text-slate-800 antialiased">

    <div class="w-full max-w-lg bg-white rounded-2xl shadow-2xl border border-sky-100 overflow-hidden">
        <!-- En-tête bleu & blanc -->
        <div class="bg-gradient-to-r from-blue-800 to-sky-600 px-6 py-4 text-white text-center">
            <h1 id="main-title" class="text-xl sm:text-2xl font-bold tracking-tight">
                Bienvenue sur AeroConnect
            </h1>
            <p id="main-subtitle" class="text-xs sm:text-sm text-sky-100 mt-0.5">
                Votre prochain voyage commence ici
            </p>
        </div>

        <div class="p-5 sm:p-6">
            <!-- ÉTAPE 1 : Bienvenue -->
            <div id="step-welcome" class="space-y-3" hidden>
                <div class="w-full p-4 rounded-xl border-2 border-sky-100 bg-sky-50/40">
                    <div>
                        <div class="font-bold text-blue-950 text-base">Voyageur</div>
                        <div class="text-xs text-sky-700">Compte passager</div>
                    </div>
                </div>
                <button id="continue-button" type="button" onclick="openRegistration()"
                    class="w-full rounded-lg bg-gradient-to-r from-blue-700 to-sky-600 hover:from-blue-800 hover:to-sky-700 text-white font-semibold py-2.5 text-sm shadow-md transition-all cursor-pointer">
                    Continuer →
                </button>
            </div>

            <!-- ÉTAPE 2 : Formulaire voyageur -->
            <form id="step-form" method="POST" action="{{ route('register.store') }}" class="space-y-3">
                @csrf

                <div class="flex items-center justify-between text-xs pb-1.5 border-b border-sky-100">
                    <button id="back-button" type="button" onclick="backToWelcome()" class="text-blue-700 hover:text-blue-900 font-semibold cursor-pointer" hidden>
                        ← Retour à l’accueil
                    </button>
                    <span class="px-2.5 py-0.5 rounded-full bg-sky-100 text-blue-800 font-semibold">Voyageur</span>
                </div>

                <!-- Nom complet & Email côte à côte -->
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-2.5">
                    <div>
                        <label for="name" class="block text-xs font-semibold text-blue-950 mb-1">Nom complet</label>
                        <input id="name" type="text" name="name" value="{{ is_string(old('name')) ? old('name') : '' }}" autocomplete="name" maxlength="255" required
                            class="w-full rounded-lg border border-sky-200 bg-white px-3 py-1.5 text-sm text-slate-900 focus:border-blue-600 focus:outline-none focus:ring-2 focus:ring-blue-500/20">
                        @error('name') <p class="text-[11px] text-red-600 mt-0.5 leading-tight">{{ $message }}</p> @enderror
                    </div>

                    <div>
                        <label for="email" class="block text-xs font-semibold text-blue-950 mb-1">Adresse e-mail</label>
                        <input id="email" type="email" name="email" value="{{ is_string(old('email')) ? old('email') : '' }}" autocomplete="email" maxlength="255" required
                            class="w-full rounded-lg border border-sky-200 bg-white px-3 py-1.5 text-sm text-slate-900 focus:border-blue-600 focus:outline-none focus:ring-2 focus:ring-blue-500/20">
                        @error('email') <p class="text-[11px] text-red-600 mt-0.5 leading-tight">{{ $message }}</p> @enderror
                    </div>
                </div>

                <!-- Mot de passe & Confirmation côte à côte avec icône œil -->
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-2.5">
                    <div>
                        <label for="password" class="block text-xs font-semibold text-blue-950 mb-1">Mot de passe</label>
                        <div class="flex items-center rounded-lg border border-sky-200 bg-white px-3 focus-within:border-blue-600 focus-within:ring-2 focus-within:ring-blue-500/20">
                            <input id="password" type="password" name="password" autocomplete="new-password" required
                                class="w-full py-1.5 text-sm text-slate-900 bg-transparent focus:outline-none">
                            <button type="button" onclick="togglePwd('password', 'eye-pwd')"
                                class="text-slate-400 hover:text-blue-700 ml-1.5 shrink-0 cursor-pointer"
                                aria-label="Afficher le mot de passe" aria-pressed="false" title="Afficher / Masquer">
                                <svg id="eye-pwd" class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M2.036 12.322a1.012 1.012 0 010-.639C3.423 7.51 7.36 4.5 12 4.5c4.638 0 8.573 3.007 9.963 7.178.07.207.07.431 0 .639C20.577 16.49 16.64 19.5 12 19.5c-4.638 0-8.573-3.007-9.963-7.178z" />
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" />
                                </svg>
                            </button>
                        </div>
                    </div>

                    <div>
                        <label for="password_confirmation" class="block text-xs font-semibold text-blue-950 mb-1">Confirmer le mot de passe</label>
                        <div class="flex items-center rounded-lg border border-sky-200 bg-white px-3 focus-within:border-blue-600 focus-within:ring-2 focus-within:ring-blue-500/20">
                            <input id="password_confirmation" type="password" name="password_confirmation" autocomplete="new-password" required
                                class="w-full py-1.5 text-sm text-slate-900 bg-transparent focus:outline-none">
                            <button type="button" onclick="togglePwd('password_confirmation', 'eye-confirm')"
                                class="text-slate-400 hover:text-blue-700 ml-1.5 shrink-0 cursor-pointer"
                                aria-label="Afficher la confirmation du mot de passe" aria-pressed="false" title="Afficher / Masquer">
                                <svg id="eye-confirm" class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M2.036 12.322a1.012 1.012 0 010-.639C3.423 7.51 7.36 4.5 12 4.5c4.638 0 8.573 3.007 9.963 7.178.07.207.07.431 0 .639C20.577 16.49 16.64 19.5 12 19.5c-4.638 0-8.573-3.007-9.963-7.178z" />
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" />
                                </svg>
                            </button>
                        </div>
                    </div>
                </div>
                @error('password') <p class="text-[11px] text-red-600 leading-tight">{{ $message }}</p> @enderror
                <p class="text-xs text-slate-500">Au moins 8 caractères, dont une majuscule, une minuscule, un chiffre et un caractère spécial.</p>

                <button type="submit"
                    class="w-full rounded-lg bg-gradient-to-r from-blue-700 to-sky-600 hover:from-blue-800 hover:to-sky-700 text-white font-semibold py-2.5 text-sm shadow-md transition-all cursor-pointer mt-1">
                    Créer le compte
                </button>
            </form>

            <p class="text-center text-xs text-slate-500 mt-4">
                Déjà inscrit ?
                <a href="{{ route('login') }}" class="font-semibold text-blue-700 hover:underline">Se connecter</a>
            </p>
        </div>
    </div>

    <script>
        const eyeOpen = '<path stroke-linecap="round" stroke-linejoin="round" d="M2.036 12.322a1.012 1.012 0 010-.639C3.423 7.51 7.36 4.5 12 4.5c4.638 0 8.573 3.007 9.963 7.178.07.207.07.431 0 .639C20.577 16.49 16.64 19.5 12 19.5c-4.638 0-8.573-3.007-9.963-7.178z" /><path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" />';
        const eyeClosed = '<path stroke-linecap="round" stroke-linejoin="round" d="M3.98 8.223A10.477 10.477 0 001.934 12C3.226 16.338 7.244 19.5 12 19.5c.993 0 1.953-.138 2.863-.395M6.228 6.228A10.45 10.45 0 0112 4.5c4.756 0 8.773 3.162 10.065 7.498a10.523 10.523 0 01-4.293 5.774M6.228 6.228L3 3m3.228 3.228l3.65 3.65m7.894 7.894L21 21m-3.228-3.228l-3.65-3.65m0 0a3 3 0 10-4.243-4.243m4.242 4.242L9.88 9.88" />';

        function togglePwd(inputId, iconId) {
            const input = document.getElementById(inputId);
            const icon = document.getElementById(iconId);
            const show = input.type === 'password';
            input.type = show ? 'text' : 'password';
            icon.innerHTML = show ? eyeClosed : eyeOpen;
            const button = icon.closest('button');
            button.setAttribute('aria-pressed', String(show));
            button.setAttribute('aria-label', show ? 'Masquer le mot de passe' : 'Afficher le mot de passe');
        }

        function openRegistration(focus = true) {
            document.getElementById('step-welcome').hidden = true;
            document.getElementById('step-form').hidden = false;
            document.getElementById('main-title').textContent = 'Inscription AeroConnect';
            document.getElementById('main-subtitle').textContent = 'Création de votre compte voyageur';
            if (focus) document.getElementById('name').focus();
        }

        function backToWelcome(focus = true) {
            document.getElementById('step-form').hidden = true;
            document.getElementById('step-welcome').hidden = false;
            document.getElementById('main-title').textContent = 'Bienvenue sur AeroConnect';
            document.getElementById('main-subtitle').textContent = 'Votre prochain voyage commence ici';
            if (focus) document.getElementById('continue-button').focus();
        }

        document.getElementById('back-button').hidden = false;
        if (@json($errors->any())) {
            openRegistration(false);
        } else {
            backToWelcome(false);
        }
    </script>
</body>
</html>
