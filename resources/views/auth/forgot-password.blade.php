@extends('layouts.auth-form')

@section('title', 'Mot de passe oublié — AeroConnect')

@section('content')
    <h1>Mot de passe oublié ?</h1>
    <p>Saisissez l’adresse email de votre compte pour demander un lien de réinitialisation.</p>

    <form method="POST" action="{{ route('password.email') }}">
        @csrf

        <label for="email">Adresse email</label>
        <input
            id="email" name="email" type="email"
            value="{{ is_string(old('email')) ? old('email') : '' }}"
            autocomplete="email" maxlength="255" required autofocus
            aria-invalid="{{ $errors->has('email') ? 'true' : 'false' }}"
            @if ($errors->has('email')) aria-describedby="email-error" @endif
        >

        @error('email')
            <p id="email-error" class="error" role="alert">{{ $message }}</p>
        @enderror

        <button type="submit">Recevoir le lien par email</button>
    </form>

    
    <p class="links"><a href="{{ url('/connexion') }}">Retour à la connexion</a></p>
@endsection
