@extends('layouts.auth-form')

@section('title', 'Mot de passe oublié — AeroConnect')

@section('content')
    <h1 class="auth-heading">Mot de passe oublié ?</h1>
    <p class="auth-intro">Saisissez votre adresse email pour recevoir un lien de réinitialisation.</p>

    <form class="auth-form" method="POST" action="{{ route('password.email') }}">
        @csrf

        <div class="auth-field">
            <label for="email">Adresse email</label>
            <input
                class="auth-input"
                id="email" name="email" type="email"
                value="{{ is_string(old('email')) ? old('email') : '' }}"
                autocomplete="email" maxlength="255" required autofocus
                aria-invalid="{{ $errors->has('email') ? 'true' : 'false' }}"
                @if ($errors->has('email')) aria-describedby="email-error" @endif
            >

            @error('email')
                <p id="email-error" class="error" role="alert">{{ $message }}</p>
            @enderror
        </div>

        <button class="auth-primary" type="submit">Recevoir le lien par email</button>
    </form>

    <p class="auth-links"><a href="{{ route('login') }}">← Retour à la connexion</a></p>
@endsection
