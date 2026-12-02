@extends('layouts.auth-form')

@section('title', 'Inscription — AeroConnect')
@section('card-width', 'wide')

@section('content')
    <h1 id="main-title" class="auth-heading">Bienvenue sur AeroConnect</h1>
    <p id="main-subtitle" class="auth-intro">Choisissez votre profil pour continuer.</p>

    <div id="step-role" class="auth-profile-choices">
        <button type="button" onclick="selectRole('voyageur')" class="auth-profile-card">
            <span class="auth-profile-icon" aria-hidden="true">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7">
                    <path d="m3 11 7 2 2 7 2-6 6-2-7-2-2-7-2 6-6 2Z" stroke-linecap="round" stroke-linejoin="round" />
                </svg>
            </span>
            <span class="auth-profile-copy"><strong>Voyageur</strong><span>Compte passager</span></span>
            <span class="auth-profile-arrow" aria-hidden="true">→</span>
        </button>

        <button type="button" onclick="selectRole('administrateur')" class="auth-profile-card">
            <span class="auth-profile-icon" aria-hidden="true">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7">
                    <path d="M12 3 4 6v6c0 4 4 7 8 9 4-2 8-5 8-9V6l-8-3Z" stroke-linecap="round" stroke-linejoin="round" />
                    <path d="m8 12 3 3 5-6" stroke-linecap="round" stroke-linejoin="round" />
                </svg>
            </span>
            <span class="auth-profile-copy"><strong>Administrateur</strong><span>Personnel de l’aéroport</span></span>
            <span class="auth-profile-arrow" aria-hidden="true">→</span>
        </button>
    </div>

    <form id="step-form" method="POST" action="{{ route('register.store') }}" class="auth-form" hidden>
        @csrf
        <input type="hidden" name="role" id="role-input" value="{{ in_array(old('role'), ['voyageur', 'administrateur'], true) ? old('role') : '' }}">

        <div class="auth-step-bar">
            <button type="button" onclick="backToRole()" class="auth-back">← Changer de profil</button>
            <span id="role-badge" class="auth-badge"></span>
        </div>
        @error('role') <p class="error" role="alert">{{ $message }}</p> @enderror

        <div class="auth-grid">
            <div class="auth-field">
                <label for="name">Nom complet</label>
                <input id="name" type="text" name="name" value="{{ is_string(old('name')) ? old('name') : '' }}" autocomplete="name" maxlength="255" required class="auth-input"
                    aria-invalid="{{ $errors->has('name') ? 'true' : 'false' }}"
                    @if ($errors->has('name')) aria-describedby="name-error" @endif>
                @error('name') <p id="name-error" class="error" role="alert">{{ $message }}</p> @enderror
            </div>
            <div class="auth-field">
                <label for="email">Adresse e-mail</label>
                <input id="email" type="email" name="email" value="{{ is_string(old('email')) ? old('email') : '' }}" autocomplete="email" maxlength="255" required class="auth-input"
                    aria-invalid="{{ $errors->has('email') ? 'true' : 'false' }}"
                    @if ($errors->has('email')) aria-describedby="email-error" @endif>
                @error('email') <p id="email-error" class="error" role="alert">{{ $message }}</p> @enderror
            </div>
        </div>

        <div id="admin-fields" class="auth-admin-fields auth-grid" hidden>
            <div class="auth-field">
                <label for="service">Service</label>
                <select id="service" name="service" disabled class="auth-input"
                    aria-invalid="{{ $errors->has('service') ? 'true' : 'false' }}"
                    @if ($errors->has('service')) aria-describedby="service-error" @endif>
                    <option value="">Choisir...</option>
                    <option value="Sûreté & Sécurité" {{ old('service') === 'Sûreté & Sécurité' ? 'selected' : '' }}>Sûreté & Sécurité</option>
                    <option value="Exploitation" {{ old('service') === 'Exploitation' ? 'selected' : '' }}>Exploitation</option>
                    <option value="Informatique (IT)" {{ old('service') === 'Informatique (IT)' ? 'selected' : '' }}>Informatique (IT)</option>
                    <option value="Administration" {{ old('service') === 'Administration' ? 'selected' : '' }}>Administration</option>
                </select>
                @error('service') <p id="service-error" class="error" role="alert">{{ $message }}</p> @enderror
            </div>
            <div class="auth-field">
                <label for="admin_code">Code d’accréditation</label>
                <div class="auth-password">
                    <input id="admin_code" type="password" name="admin_code" autocomplete="off" disabled class="auth-input"
                        aria-invalid="{{ $errors->has('admin_code') ? 'true' : 'false' }}"
                        @if ($errors->has('admin_code')) aria-describedby="admin-code-error" @endif>
                    <button type="button" onclick="togglePwd('admin_code', 'eye-admin')" class="auth-eye" aria-label="Afficher le code d’accréditation" aria-pressed="false">
                        <svg id="eye-admin" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><path d="M2 12s4-7 10-7 10 7 10 7-4 7-10 7S2 12 2 12Z" /><circle cx="12" cy="12" r="3" /></svg>
                    </button>
                </div>
                @error('admin_code') <p id="admin-code-error" class="error" role="alert">{{ $message }}</p> @enderror
            </div>
        </div>

        <div class="auth-grid">
            <div class="auth-field">
                <label for="password">Mot de passe</label>
                <div class="auth-password">
                    <input id="password" type="password" name="password" autocomplete="new-password" required class="auth-input"
                        aria-invalid="{{ $errors->has('password') ? 'true' : 'false' }}"
                        @if ($errors->has('password')) aria-describedby="password-error" @endif>
                    <button type="button" onclick="togglePwd('password', 'eye-pwd')" class="auth-eye" aria-label="Afficher le mot de passe" aria-pressed="false">
                        <svg id="eye-pwd" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><path d="M2 12s4-7 10-7 10 7 10 7-4 7-10 7S2 12 2 12Z" /><circle cx="12" cy="12" r="3" /></svg>
                    </button>
                </div>
                @error('password') <p id="password-error" class="error" role="alert">{{ $message }}</p> @enderror
            </div>
            <div class="auth-field">
                <label for="password_confirmation">Confirmer le mot de passe</label>
                <div class="auth-password">
                    <input id="password_confirmation" type="password" name="password_confirmation" autocomplete="new-password" required class="auth-input"
                        aria-invalid="{{ $errors->has('password_confirmation') ? 'true' : 'false' }}"
                        @if ($errors->has('password_confirmation')) aria-describedby="confirmation-error" @endif>
                    <button type="button" onclick="togglePwd('password_confirmation', 'eye-confirm')" class="auth-eye" aria-label="Afficher la confirmation du mot de passe" aria-pressed="false">
                        <svg id="eye-confirm" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><path d="M2 12s4-7 10-7 10 7 10 7-4 7-10 7S2 12 2 12Z" /><circle cx="12" cy="12" r="3" /></svg>
                    </button>
                </div>
                @error('password_confirmation') <p id="confirmation-error" class="error" role="alert">{{ $message }}</p> @enderror
            </div>
        </div>
        <button type="submit" class="auth-primary">Créer le compte</button>
    </form>

    <p class="auth-links">Déjà inscrit ? <a href="{{ route('login') }}" class="auth-link">Se connecter</a></p>
@endsection

@push('scripts')
<script>
    const eyeOpen = '<path d="M2 12s4-7 10-7 10 7 10 7-4 7-10 7S2 12 2 12Z" /><circle cx="12" cy="12" r="3" />';
    const eyeClosed = '<path d="m3 3 18 18M10 5c1-.2 1.5-.2 2-.2C18 4.8 22 12 22 12a21 21 0 0 1-4 4M6 6a23 23 0 0 0-4 6s4 7 10 7c2 0 4-.8 5-1.5" stroke-linecap="round" stroke-linejoin="round" />';

    function togglePwd(inputId, iconId) {
        const input = document.getElementById(inputId);
        const icon = document.getElementById(iconId);
        const show = input.type === 'password';
        input.type = show ? 'text' : 'password';
        icon.innerHTML = show ? eyeClosed : eyeOpen;
        const button = icon.closest('button');
        button.setAttribute('aria-pressed', String(show));
        const label = inputId === 'admin_code' ? 'le code d’accréditation' : 'le mot de passe';
        button.setAttribute('aria-label', `${show ? 'Masquer' : 'Afficher'} ${label}`);
    }

    function selectRole(role, focus = true) {
        if (role !== 'voyageur' && role !== 'administrateur') return;
        document.getElementById('role-input').value = role;
        document.getElementById('step-role').hidden = true;
        document.getElementById('step-form').hidden = false;
        const isAdmin = role === 'administrateur';
        document.getElementById('admin-fields').hidden = !isAdmin;
        for (const id of ['service', 'admin_code']) {
            const field = document.getElementById(id);
            field.disabled = !isAdmin;
            field.required = isAdmin;
        }
        if (!isAdmin) document.getElementById('admin_code').value = '';
        document.getElementById('role-badge').textContent = isAdmin ? 'Administrateur' : 'Voyageur';
        document.getElementById('main-title').textContent = 'Inscription AeroConnect';
        document.getElementById('main-subtitle').textContent = isAdmin
            ? 'Vérification personnel aéroportuaire'
            : 'Création compte voyageur';
        if (focus) document.getElementById('name').focus();
    }

    function backToRole() {
        document.getElementById('step-form').hidden = true;
        document.getElementById('step-role').hidden = false;
        document.getElementById('main-title').textContent = 'Bienvenue sur AeroConnect';
        document.getElementById('main-subtitle').textContent = 'Choisissez votre profil pour continuer.';
        for (const id of ['service', 'admin_code']) {
            const field = document.getElementById(id);
            field.disabled = true;
            field.required = false;
        }
        document.getElementById('admin_code').value = '';
        document.querySelector('#step-role button').focus();
    }

    const oldRole = document.getElementById('role-input').value;
    if (oldRole === 'voyageur' || oldRole === 'administrateur') {
        selectRole(oldRole, false);
    }
</script>
@endpush
