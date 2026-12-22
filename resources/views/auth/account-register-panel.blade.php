<form class="card" id="registerForm" method="post" action="{{ route('register.store') }}" @unless ($initialPanel === 'register') hidden @endunless>
@csrf
<h2>Créer un compte</h2>
<p class="sub">Rejoignez les voyageurs AeroConnect.</p>
@if ($initialPanel === 'register' && $errors->any())
<div class="msg" role="alert"><ul class="register-errors">@foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div>
@endif
<div class="register-fields">
<div class="full"><label for="register-name">Nom complet</label><div class="field"><input id="register-name" name="name" type="text" autocomplete="name" maxlength="255" required value="{{ is_string(old('name')) ? old('name') : '' }}"></div></div>
<div class="full"><label for="register-email">Adresse e-mail</label><div class="field"><input id="register-email" name="email" type="email" autocomplete="email" maxlength="255" required value="{{ is_string(old('email')) ? old('email') : '' }}"></div></div>
<div><label for="register-password">Mot de passe</label><div class="field pw"><input id="register-password" name="password" type="password" autocomplete="new-password" minlength="8" required><button type="button" data-toggle-password="register-password" aria-controls="register-password" aria-label="Afficher le mot de passe" title="Afficher le mot de passe" aria-pressed="false"><svg class="eye-open" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><path d="M2 12s3.5-7 10-7 10 7 10 7-3.5 7-10 7S2 12 2 12Z"/><circle cx="12" cy="12" r="3"/></svg><svg class="eye-closed" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><path d="m3 3 18 18M10.6 10.6a2 2 0 0 0 2.8 2.8M9.9 5.2A11 11 0 0 1 12 5c6.5 0 10 7 10 7a17 17 0 0 1-3.1 4.1M6.2 6.2A18 18 0 0 0 2 12s3.5 7 10 7a12 12 0 0 0 5.1-1.1"/></svg></button></div></div>
<div><label for="register-confirmation">Confirmer le mot de passe</label><div class="field pw"><input id="register-confirmation" name="password_confirmation" type="password" autocomplete="new-password" minlength="8" required><button type="button" data-toggle-password="register-confirmation" aria-controls="register-confirmation" aria-label="Afficher le mot de passe" title="Afficher le mot de passe" aria-pressed="false"><svg class="eye-open" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><path d="M2 12s3.5-7 10-7 10 7 10 7-3.5 7-10 7S2 12 2 12Z"/><circle cx="12" cy="12" r="3"/></svg><svg class="eye-closed" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><path d="m3 3 18 18M10.6 10.6a2 2 0 0 0 2.8 2.8M9.9 5.2A11 11 0 0 1 12 5c6.5 0 10 7 10 7a17 17 0 0 1-3.1 4.1M6.2 6.2A18 18 0 0 0 2 12s3.5 7 10 7a12 12 0 0 0 5.1-1.1"/></svg></button></div></div>
</div>
<p class="register-help">Au moins 8 caractères avec majuscule, minuscule, chiffre et symbole.</p>
<button class="submit register-submit" type="submit">Créer le compte</button>
<p class="switch">Déjà inscrit ? <a href="{{ route('login') }}#login" id="registerToLogin">Se connecter</a></p>
</form>
