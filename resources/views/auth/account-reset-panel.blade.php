<form class="card" id="resetPasswordForm" method="POST" action="{{ route('password.update') }}">
@csrf
<input type="hidden" name="token" value="{{ $token }}">
<h2>Nouveau mot de passe</h2>
<p class="sub">Confirmez votre adresse e-mail et saisissez votre nouveau mot de passe deux fois.</p>
@foreach (['token', 'email', 'password', 'password_confirmation'] as $field)
@error($field)<div class="msg" role="alert">{{ $message }}</div>@enderror
@endforeach
<label for="reset-email">Adresse e-mail</label>
<div class="field"><input id="reset-email" name="email" type="email" autocomplete="email" maxlength="255" required value="{{ is_string(old('email', $email)) ? old('email', $email) : '' }}" aria-invalid="{{ $errors->has('email') ? 'true' : 'false' }}"></div>
<label for="reset-password">Nouveau mot de passe</label>
<div class="field pw"><input id="reset-password" name="password" type="password" autocomplete="new-password" required aria-invalid="{{ $errors->has('password') ? 'true' : 'false' }}"><button type="button" data-toggle-password="reset-password" aria-controls="reset-password" aria-label="Afficher le mot de passe" title="Afficher le mot de passe" aria-pressed="false"><svg class="eye-open" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><path d="M2 12s3.5-7 10-7 10 7 10 7-3.5 7-10 7S2 12 2 12Z"/><circle cx="12" cy="12" r="3"/></svg><svg class="eye-closed" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><path d="m3 3 18 18M10.6 10.6a2 2 0 0 0 2.8 2.8M9.9 5.2A11 11 0 0 1 12 5c6.5 0 10 7 10 7a17 17 0 0 1-3.1 4.1M6.2 6.2A18 18 0 0 0 2 12s3.5 7 10 7a12 12 0 0 0 5.1-1.1"/></svg></button></div>
<label for="reset-confirmation">Confirmer le nouveau mot de passe</label>
<div class="field pw"><input id="reset-confirmation" name="password_confirmation" type="password" autocomplete="new-password" required aria-invalid="{{ $errors->has('password_confirmation') ? 'true' : 'false' }}"><button type="button" data-toggle-password="reset-confirmation" aria-controls="reset-confirmation" aria-label="Afficher le mot de passe" title="Afficher le mot de passe" aria-pressed="false"><svg class="eye-open" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><path d="M2 12s3.5-7 10-7 10 7 10 7-3.5 7-10 7S2 12 2 12Z"/><circle cx="12" cy="12" r="3"/></svg><svg class="eye-closed" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><path d="m3 3 18 18M10.6 10.6a2 2 0 0 0 2.8 2.8M9.9 5.2A11 11 0 0 1 12 5c6.5 0 10 7 10 7a17 17 0 0 1-3.1 4.1M6.2 6.2A18 18 0 0 0 2 12s3.5 7 10 7a12 12 0 0 0 5.1-1.1"/></svg></button></div>
<button class="submit recovery-submit" type="submit">Enregistrer le mot de passe</button>
<p class="help">Après le changement, connectez-vous avec votre nouveau mot de passe.</p>
<p class="switch"><a href="{{ route('password.request') }}">Demander un nouveau lien</a></p>
</form>
