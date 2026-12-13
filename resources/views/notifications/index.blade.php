@extends('layouts.dashboard')
@section('title', 'Notifications — AeroConnect')
@section('content')
<main class="nt-page"><header class="nt-page-heading"><div><h1>Mes notifications</h1><p>Les dernières interactions sur vos posts.</p></div><form method="POST" action="{{ route('notifications.read-all') }}">@csrf<button class="nt-primary" type="submit">Tout marquer comme lu</button></form></header><section class="nt-card nt-history">@include('notifications.items')<div class="nt-pagination">{{ $items->links() }}</div></section><a class="nt-back" href="{{ route('complaints.create') }}">Envoyer une réclamation →</a></main>
@endsection
