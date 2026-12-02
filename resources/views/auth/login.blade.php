@extends('layouts.auth-form')

@section('title', 'Connexion — AeroConnect')

@section('content')
    <h1 class="auth-heading">Connexion</h1>
    <p class="auth-intro">Connectez-vous à votre compte AeroConnect.</p>

    <form class="auth-form" method="POST" action="{{ route('login.submit') }}">
        @csrf

        <div class="auth-field">
            <label for="email">Adresse email</label>
            <input
                class="auth-input" type="email" id="email" name="email"
                value="{{ is_string(old('email')) ? old('email') : '' }}"
                autocomplete="username" maxlength="255" required
                aria-invalid="{{ $errors->has('email') ? 'true' : 'false' }}"
                @if ($errors->has('email')) aria-describedby="email-error" @endif
            >
            @error('email')
                <p id="email-error" class="auth-error" role="alert">{{ $message }}</p>
            @enderror
        </div>

        <div class="auth-field">
            <label for="password">Mot de passe</label>
            <input
                class="auth-input" type="password" id="password" name="password"
                autocomplete="current-password" required
                aria-invalid="{{ $errors->has('password') ? 'true' : 'false' }}"
                @if ($errors->has('password')) aria-describedby="password-error" @endif
            >
            @error('password')
                <p id="password-error" class="auth-error" role="alert">{{ $message }}</p>
            @enderror
        </div>

        <button class="auth-primary" type="submit">Se connecter</button>
    </form>

    <p class="auth-links"><a href="{{ route('password.request') }}">Mot de passe oublié ?</a></p>
    <p class="auth-links">Pas encore de compte ? <a href="{{ route('register') }}">S’inscrire</a></p>
@endsection
