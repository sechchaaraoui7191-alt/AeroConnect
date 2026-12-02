@extends('layouts.auth-form')

@section('title', 'Nouveau mot de passe — AeroConnect')

@section('content')
    <h1>Choisissez un nouveau mot de passe</h1>
    <p>Confirmez votre adresse email et saisissez votre nouveau mot de passe deux fois.</p>

    @error('token')
        <p class="error" role="alert">{{ $message }}</p>
    @enderror

    <form method="POST" action="{{ route('password.update') }}">
        @csrf
        <input type="hidden" name="token" value="{{ $token }}">

        <label for="email">Adresse email</label>
        <input
            id="email" name="email" type="email"
            value="{{ is_string(old('email', $email)) ? old('email', $email) : '' }}"
            autocomplete="email" maxlength="255" required
            aria-invalid="{{ $errors->has('email') ? 'true' : 'false' }}"
            @if ($errors->has('email')) aria-describedby="email-error" @endif
        >
        @error('email')
            <p id="email-error" class="error" role="alert">{{ $message }}</p>
        @enderror

        <label for="password">Nouveau mot de passe</label>
        <input
            id="password" name="password" type="password"
            autocomplete="new-password" required
            aria-invalid="{{ $errors->has('password') ? 'true' : 'false' }}"
            @if ($errors->has('password')) aria-describedby="password-error" @endif
        >
        @error('password')
            <p id="password-error" class="error" role="alert">{{ $message }}</p>
        @enderror

        <label for="password_confirmation">Confirmer le nouveau mot de passe</label>
        <input
            id="password_confirmation" name="password_confirmation" type="password"
            autocomplete="new-password" required
            aria-invalid="{{ $errors->has('password_confirmation') ? 'true' : 'false' }}"
            @if ($errors->has('password_confirmation')) aria-describedby="confirmation-error" @endif
        >
        @error('password_confirmation')
            <p id="confirmation-error" class="error" role="alert">{{ $message }}</p>
        @enderror

        <button type="submit">Enregistrer le nouveau mot de passe</button>
    </form>

    <p class="help">Après le changement, vous pourrez vous connecter avec votre nouveau mot de passe.</p>
    <p class="links"><a href="{{ route('password.request') }}">Demander un nouveau lien</a></p>
@endsection
