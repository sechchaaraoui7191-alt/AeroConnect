@extends('layouts.dashboard')
@section('title', 'Mon profil — AeroConnect')
@section('content')
<main class="pf-page">
    <header class="pf-heading"><p>VOTRE ESPACE PERSONNEL</p><h1>Mon profil<span>.</span></h1><span>Personnalisez votre profil et les informations de votre compte.</span></header>
    <div class="pf-layout">
        <aside class="pf-summary"><div class="pf-large-avatar"><x-user-avatar :user="$user" /></div><h2>{{ $user->name }}</h2><p>{{ $user->email }}</p><span class="pf-role">{{ ucfirst($user->role->value) }}</span>@if($user->bio)<p class="pf-bio">{{ $user->bio }}</p>@endif<a href="{{ route('dashboard') }}">← Retour à mon espace</a></aside>
        <div class="pf-settings">
            <section class="pf-card" aria-labelledby="profile-title">
                <header><span class="pf-step">01</span><div><h2 id="profile-title">Vos informations</h2><p>Votre nom et votre photo accompagnent vos publications.</p></div></header>
                @if(session('profile_success'))<p class="pf-success" role="status">{{ session('profile_success') }}</p>@endif
                @if($errors->profile->any())<ul class="pf-errors" role="alert">@foreach($errors->profile->all() as $error)<li>{{ $error }}</li>@endforeach</ul>@endif
                <form method="POST" action="{{ route('profile.update') }}" enctype="multipart/form-data" data-profile-form>
                    @csrf @method('PATCH')
                    <div class="pf-photo-editor"><div class="pf-photo-preview" data-profile-preview><x-user-avatar :user="$user" /></div><div><label for="avatar">Photo de profil</label><input id="avatar" name="avatar" type="file" accept="image/jpeg,image/png,image/webp" aria-describedby="avatar-help"><p id="avatar-help">JPG, PNG ou WebP · 2 Mo maximum.</p>@if($user->avatar_path)<label class="pf-checkbox"><input type="checkbox" name="remove_avatar" value="1" data-remove-avatar> Retirer ma photo actuelle</label>@endif</div></div>
                    <label for="profile-name">Nom complet</label><input id="profile-name" name="name" type="text" value="{{ is_string(old('name', $user->name)) ? old('name', $user->name) : $user->name }}" maxlength="255" autocomplete="name" required @if($errors->profile->has('name')) aria-invalid="true" @endif>
                    <label for="profile-bio">Petite présentation <small>(facultatif)</small></label><textarea id="profile-bio" name="bio" rows="3" maxlength="500" placeholder="Quelques mots sur vous et vos voyages…">{{ is_string(old('bio', $user->bio)) ? old('bio', $user->bio) : '' }}</textarea>
                    <div class="pf-readonly"><span>Adresse email de connexion</span><strong>{{ $user->email }}</strong></div>
                    <button class="pf-button" type="submit">Enregistrer les modifications <span aria-hidden="true">→</span></button>
                </form>
            </section>
            <section class="pf-card" aria-labelledby="password-title">
                <header><span class="pf-step">02</span><div><h2 id="password-title">Mot de passe</h2><p>Confirmez votre mot de passe actuel pour en choisir un nouveau.</p></div></header>
                @if(session('password_success'))<p class="pf-success" role="status">{{ session('password_success') }}</p>@endif
                @if($errors->password->any())<ul class="pf-errors" role="alert">@foreach($errors->password->all() as $error)<li>{{ $error }}</li>@endforeach</ul>@endif
                <form method="POST" action="{{ route('profile.password') }}">
                    @csrf @method('PUT')
                    <label for="current-password">Mot de passe actuel</label><div class="pf-password"><input id="current-password" name="current_password" type="password" autocomplete="current-password" required><button type="button" data-password-toggle="current-password" aria-label="Afficher le mot de passe actuel" aria-pressed="false">Afficher</button></div>
                    <div class="pf-password-grid"><div><label for="new-password">Nouveau mot de passe</label><div class="pf-password"><input id="new-password" name="password" type="password" minlength="8" maxlength="72" autocomplete="new-password" required aria-describedby="password-help"><button type="button" data-password-toggle="new-password" aria-label="Afficher le nouveau mot de passe" aria-pressed="false">Afficher</button></div></div><div><label for="confirm-password">Confirmer le nouveau mot de passe</label><div class="pf-password"><input id="confirm-password" name="password_confirmation" type="password" maxlength="72" autocomplete="new-password" required><button type="button" data-password-toggle="confirm-password" aria-label="Afficher la confirmation du mot de passe" aria-pressed="false">Afficher</button></div></div></div>
                    <p class="pf-help" id="password-help">8 caractères minimum, avec une majuscule, une minuscule, un chiffre et un symbole.</p>
                    <button class="pf-button" type="submit">Changer mon mot de passe <span aria-hidden="true">→</span></button>
                </form>
            </section>
        </div>
    </div>
</main>
@endsection
