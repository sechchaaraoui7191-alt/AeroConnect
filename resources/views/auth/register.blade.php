<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Inscription — AeroConnect</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    @include('auth.theme')
</head>
<body class="auth-page auth-register min-h-screen overflow-y-auto bg-gradient-to-br from-blue-950 via-blue-900 to-sky-800 flex items-center justify-center p-3 text-slate-800 antialiased">
    @include('auth.terminal-background')

    <div class="auth-register-card w-full max-w-lg bg-white rounded-2xl shadow-2xl border border-sky-100 overflow-hidden">
                                      
        <div class="auth-register-header bg-gradient-to-r from-blue-800 to-sky-600 px-6 py-4 text-white text-center">
            <h1 id="main-title" class="text-xl sm:text-2xl font-bold tracking-tight">
                <x-auth-logo /><span id="main-title-text">Bienvenue sur AeroConnect</span>
            </h1>
            <p id="main-subtitle" class="text-xs sm:text-sm text-sky-100 mt-0.5">
                Choisissez votre profil pour continuer
            </p>
        </div>

        <div class="p-5 sm:p-6">
                                                                
            <div id="step-role" class="space-y-3">
                <button type="button" onclick="selectRole('voyageur')"
                    class="w-full flex items-center justify-between p-4 rounded-xl border-2 border-sky-100 bg-sky-50/40 hover:border-blue-600 hover:bg-sky-50 transition-all cursor-pointer text-left">
                    <div>
                        <div class="font-bold text-blue-950 text-base">Voyageur</div>
                        <div class="text-xs text-sky-700">Compte passager</div>
                    </div>
                    <span class="text-blue-700 font-bold text-lg">→</span>
                </button>

                <button type="button" onclick="selectRole('administrateur')"
                    class="w-full flex items-center justify-between p-4 rounded-xl border-2 border-sky-100 bg-sky-50/40 hover:border-blue-600 hover:bg-sky-50 transition-all cursor-pointer text-left">
                    <div>
                        <div class="font-bold text-blue-950 text-base">Administrateur</div>
                        <div class="text-xs text-sky-700">Compte administrateur</div>
                    </div>
                    <span class="text-blue-700 font-bold text-lg">→</span>
                </button>
            </div>

                                          
            <form id="step-form" method="POST" action="{{ route('register.store') }}" class="hidden space-y-3">
                @csrf
                <input type="hidden" name="role" id="role-input" value="{{ in_array(old('role'), ['voyageur', 'administrateur'], true) ? old('role') : '' }}">

                <div class="flex items-center justify-between text-xs pb-1.5 border-b border-sky-100">
                    <button type="button" onclick="backToRole()" class="text-blue-700 hover:text-blue-900 font-semibold cursor-pointer">
                        ← Changer de profil
                    </button>
                    <span id="role-badge" class="px-2.5 py-0.5 rounded-full bg-sky-100 text-blue-800 font-semibold"></span>
                </div>

                                                           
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

                                                                                               
                <div id="admin-fields" class="hidden grid grid-cols-1 sm:grid-cols-2 gap-2.5 p-3 rounded-xl bg-sky-50/80 border border-sky-200">
                    <div>
                        <label for="service" class="block text-xs font-semibold text-blue-950 mb-1">Service</label>
                        <select id="service" name="service" disabled
                            class="w-full rounded-lg border border-sky-200 bg-white px-3 py-1.5 text-sm text-slate-900 focus:border-blue-600 focus:outline-none">
                            <option value="">Choisir...</option>
                            <option value="Sûreté & Sécurité" {{ old('service') === 'Sûreté & Sécurité' ? 'selected' : '' }}>Sûreté & Sécurité</option>
                            <option value="Exploitation" {{ old('service') === 'Exploitation' ? 'selected' : '' }}>Exploitation</option>
                            <option value="Informatique (IT)" {{ old('service') === 'Informatique (IT)' ? 'selected' : '' }}>Informatique (IT)</option>
                            <option value="Administration" {{ old('service') === 'Administration' ? 'selected' : '' }}>Administration</option>
                        </select>
                        @error('service') <p class="text-[11px] text-red-600 mt-0.5 leading-tight">{{ $message }}</p> @enderror
                    </div>

                    <div>
                        <label for="admin_code" class="block text-xs font-semibold text-blue-950 mb-1">Code d'accréditation</label>
                        <div class="flex items-center rounded-lg border border-sky-200 bg-white px-3 focus-within:border-blue-600 focus-within:ring-2 focus-within:ring-blue-500/20">
                            <input id="admin_code" type="password" name="admin_code" autocomplete="off" disabled
                                class="w-full py-1.5 text-sm text-slate-900 bg-transparent focus:outline-none">
                            <button type="button" onclick="togglePwd('admin_code', 'eye-admin')"
                                class="text-slate-400 hover:text-blue-700 ml-1.5 shrink-0 cursor-pointer"
                                title="Afficher / Masquer">
                                <svg id="eye-admin" class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M2.036 12.322a1.012 1.012 0 010-.639C3.423 7.51 7.36 4.5 12 4.5c4.638 0 8.573 3.007 9.963 7.178.07.207.07.431 0 .639C20.577 16.49 16.64 19.5 12 19.5c-4.638 0-8.573-3.007-9.963-7.178z" />
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" />
                                </svg>
                            </button>
                        </div>
                        @error('admin_code') <p class="text-[11px] text-red-600 mt-0.5 leading-tight">{{ $message }}</p> @enderror
                    </div>
                </div>

                                                                                    
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-2.5">
                    <div>
                        <label for="password" class="block text-xs font-semibold text-blue-950 mb-1">Mot de passe</label>
                        <div class="flex items-center rounded-lg border border-sky-200 bg-white px-3 focus-within:border-blue-600 focus-within:ring-2 focus-within:ring-blue-500/20">
                            <input id="password" type="password" name="password" autocomplete="new-password" required
                                class="w-full py-1.5 text-sm text-slate-900 bg-transparent focus:outline-none">
                            <button type="button" onclick="togglePwd('password', 'eye-pwd')"
                                class="text-slate-400 hover:text-blue-700 ml-1.5 shrink-0 cursor-pointer"
                                title="Afficher / Masquer">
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
                                title="Afficher / Masquer">
                                <svg id="eye-confirm" class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M2.036 12.322a1.012 1.012 0 010-.639C3.423 7.51 7.36 4.5 12 4.5c4.638 0 8.573 3.007 9.963 7.178.07.207.07.431 0 .639C20.577 16.49 16.64 19.5 12 19.5c-4.638 0-8.573-3.007-9.963-7.178z" />
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" />
                                </svg>
                            </button>
                        </div>
                    </div>
                </div>
                @error('password') <p class="text-[11px] text-red-600 leading-tight">{{ $message }}</p> @enderror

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
        }

        function selectRole(role) {
            if (role !== 'voyageur' && role !== 'administrateur') return;
            document.getElementById('role-input').value = role;
            document.getElementById('step-role').classList.add('hidden');
            document.getElementById('step-form').classList.remove('hidden');

            const isAdmin = role === 'administrateur';
            document.getElementById('admin-fields').classList.toggle('hidden', !isAdmin);
            for (const id of ['service', 'admin_code']) {
                const field = document.getElementById(id);
                field.disabled = !isAdmin;
                field.required = isAdmin;
            }
            if (!isAdmin) document.getElementById('admin_code').value = '';
            document.getElementById('role-badge').textContent = isAdmin ? 'Administrateur' : 'Voyageur';
            document.getElementById('main-title-text').textContent = 'Inscription AeroConnect';
            document.getElementById('main-subtitle').textContent = isAdmin
                ? 'Création du compte administrateur'
                : 'Création compte voyageur';
        }

        function backToRole() {
            document.getElementById('step-form').classList.add('hidden');
            document.getElementById('step-role').classList.remove('hidden');
            document.getElementById('main-title-text').textContent = 'Bienvenue sur AeroConnect';
            document.getElementById('main-subtitle').textContent = 'Choisissez votre profil pour continuer';
            for (const id of ['service', 'admin_code']) {
                const field = document.getElementById(id);
                field.disabled = true;
                field.required = false;
            }
            document.getElementById('admin_code').value = '';
        }

        const oldRole = document.getElementById('role-input').value;
        if (oldRole === 'voyageur' || oldRole === 'administrateur') {
            selectRole(oldRole);
        }
    </script>
</body>
</html>
