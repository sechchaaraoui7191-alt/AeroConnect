@extends('layouts.dashboard')
@section('title', 'Mon profil — AeroConnect')
@section('content')
<main class="pf-page pf-account">
    <h1 class="pf-page-title">Mon profil</h1>
    <div class="pf-account-grid">
        <aside class="pf-summary">
            <div class="pf-large-avatar"><x-user-avatar :user="$user" /></div>
            <h2>{{ $user->name }}</h2><p>{{ $user->email }}</p><span class="pf-role">{{ ucfirst($user->role->value) }}</span>
            @if($user->bio)<p class="pf-bio">{{ $user->bio }}</p>@endif
            <a href="{{ route('dashboard') }}">← Retour à mon espace</a>
        </aside>
        <section class="pf-card pf-info-card" aria-labelledby="profile-title">
            <header><svg class="pf-section-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><circle cx="9" cy="7" r="4"/><path d="M2 21v-3a7 7 0 0 1 11-5M16 21l6-6-3-3-6 6-1 4 4-1Z"/></svg><h2 id="profile-title">Informations personnelles</h2></header>
            @if(session('profile_success'))<p class="pf-success" role="status">{{ session('profile_success') }}</p>@endif
            @if($errors->profile->any())<ul class="pf-errors" role="alert">@foreach($errors->profile->all() as $error)<li>{{ $error }}</li>@endforeach</ul>@endif
            <form method="POST" action="{{ route('profile.update') }}">
                @csrf @method('PATCH')<input type="hidden" name="section" value="info">
                <label for="profile-name">Nom</label><input id="profile-name" name="name" type="text" value="{{ is_string(old('name', $user->name)) ? old('name', $user->name) : $user->name }}" maxlength="255" autocomplete="name" required @if($errors->profile->has('name')) aria-invalid="true" @endif>
                <label for="profile-email">Email</label><input id="profile-email" type="email" value="{{ $user->email }}" readonly aria-describedby="profile-email-help"><small id="profile-email-help" class="pf-help">Votre adresse de connexion.</small>
                <label for="profile-bio">Présentation <small>(facultatif)</small></label><textarea id="profile-bio" name="bio" rows="3" maxlength="500" placeholder="Quelques mots sur vous…">{{ is_string(old('bio', $user->bio)) ? old('bio', $user->bio) : '' }}</textarea>
                <button class="pf-button" type="submit"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><path d="M5 3h12l4 4v14H3V3h2Z M7 3v6h10V3 M7 21v-8h10v8"/></svg>Enregistrer</button>
            </form>
        </section>
        <section class="pf-card pf-photo-card" aria-labelledby="photo-title">
            <header><svg class="pf-section-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><rect x="3" y="3" width="18" height="18" rx="2"/><circle cx="8" cy="8" r="2"/><path d="m3 17 5-5 4 4 4-6 5 7"/></svg><h2 id="photo-title">Photo de profil</h2></header>
            @if(session('photo_success'))<p class="pf-success" role="status">{{ session('photo_success') }}</p>@endif
            @if($errors->photo->any())<ul class="pf-errors" role="alert">@foreach($errors->photo->all() as $error)<li>{{ $error }}</li>@endforeach</ul>@endif
            <form method="POST" action="{{ route('profile.update') }}" enctype="multipart/form-data" data-profile-form>
                @csrf @method('PATCH')<input type="hidden" name="section" value="photo">
                <div class="pf-photo-editor"><div class="pf-photo-preview" data-profile-preview><x-user-avatar :user="$user" /></div><div><label for="avatar">Nouvelle photo</label><input id="avatar" name="avatar" type="file" accept="image/jpeg,image/png,image/webp" aria-describedby="avatar-help"><p id="avatar-help">JPG, PNG ou WebP · 2 Mo maximum.</p>@if($user->avatar_path)<label class="pf-checkbox"><input type="checkbox" name="remove_avatar" value="1" data-remove-avatar> Retirer ma photo actuelle</label>@endif</div></div>
                <button class="pf-button" type="submit"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><path d="M12 17V3m-5 5 5-5 5 5M3 15v6h18v-6"/></svg>Changer la photo</button>
            </form>
        </section>
        <section class="pf-card pf-security-card" aria-labelledby="password-title">
            <header><svg class="pf-section-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><rect x="4" y="10" width="16" height="12" rx="2"/><path d="M8 10V6a4 4 0 0 1 8 0v4M12 15v3"/></svg><h2 id="password-title">Sécurité du compte</h2></header>
            @if(session('password_success'))<p class="pf-success" role="status">{{ session('password_success') }}</p>@endif
            @if($errors->password->any())<ul class="pf-errors" role="alert">@foreach($errors->password->all() as $error)<li>{{ $error }}</li>@endforeach</ul>@endif
            <form method="POST" action="{{ route('profile.password') }}">
                @csrf @method('PUT')
                <label for="current-password">Ancien mot de passe</label><div class="pf-password"><input id="current-password" name="current_password" type="password" autocomplete="current-password" required><x-password-eye target="current-password" label="Afficher le mot de passe actuel" /></div>
                <label for="new-password">Nouveau mot de passe</label><div class="pf-password"><input id="new-password" name="password" type="password" minlength="8" maxlength="72" autocomplete="new-password" required aria-describedby="password-help"><x-password-eye target="new-password" label="Afficher le nouveau mot de passe" /></div>
                <label for="confirm-password">Confirmer le mot de passe</label><div class="pf-password"><input id="confirm-password" name="password_confirmation" type="password" maxlength="72" autocomplete="new-password" required><x-password-eye target="confirm-password" label="Afficher la confirmation du mot de passe" /></div>
                <p class="pf-help" id="password-help">8 caractères minimum : majuscule, minuscule, chiffre et symbole.</p>
                <button class="pf-button" type="submit">Changer le mot de passe</button>
            </form>
        </section>
    </div>
</main>
@endsection
