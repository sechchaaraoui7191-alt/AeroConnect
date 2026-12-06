@extends('layouts.dashboard')
@section('title', 'Supprimer une annonce — AeroConnect')
@section('content')
<main class="db-main db-admin-main">
    <section class="db-panel db-admin-panel db-admin-confirm">
        <p class="db-admin-eyebrow">Administration</p><h1>Supprimer cette annonce ?</h1>
        <h2>{{ $announcement->title }}</h2>
        <p>Cette suppression est définitive. L’annonce ne sera plus visible par les voyageurs.</p>
        <form method="POST" action="{{ route('admin.announcements.destroy', $announcement) }}">
            @csrf @method('DELETE')
            <div class="db-admin-actions"><button class="db-admin-danger" type="submit">Confirmer la suppression</button><a class="db-admin-secondary" href="{{ route('admin.announcements.index') }}">Annuler</a></div>
        </form>
    </section>
</main>
@endsection
