@extends('layouts.auth-form')

@section('title', 'Accueil — AeroConnect')

@section('content')
    <h1 class="auth-heading">Bienvenue, {{ auth('web')->user()->name }}</h1>
    <p class="auth-intro">Vous êtes connecté à votre espace AeroConnect.</p>
    <p class="auth-session"><span class="auth-badge">{{ ucfirst(auth('web')->user()->role->value) }}</span> Connexion vérifiée</p>

    <form class="auth-form" method="POST" action="{{ route('logout') }}">
        @csrf
        <button class="auth-secondary" type="submit">Se déconnecter</button>
    </form>
@endsection
