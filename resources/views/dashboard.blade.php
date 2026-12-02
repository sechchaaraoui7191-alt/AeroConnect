@extends('layouts.auth-form')

@section('title', 'Accueil — AeroConnect')

@section('content')
    <h1>Bienvenue, {{ auth('web')->user()->name }}</h1>
    <p>Vous êtes connecté à AeroConnect.</p>
    <p>Profil : {{ ucfirst(auth('web')->user()->role->value) }}</p>

    <form method="POST" action="{{ route('logout') }}">
        @csrf
        <button type="submit">Se déconnecter</button>
    </form>
@endsection
