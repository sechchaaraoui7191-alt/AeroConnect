@extends('layouts.dashboard')
@section('title', 'Supprimer le commentaire — AeroConnect')
@section('content')
<main class="db-main ps-page ps-confirm-page"><section class="ps-confirm"><span class="ps-confirm-icon"><x-dashboard.icon name="comment" /></span><h1>Supprimer ce commentaire ?</h1><p class="ps-body">{{ $comment->body }}</p><form method="POST" action="{{ route('posts.comments.destroy', $comment) }}">@csrf @method('DELETE')<div class="ps-editor-footer"><a class="ps-secondary" href="{{ $backUrl }}">Annuler</a><button class="ps-danger" type="submit">Confirmer la suppression</button></div></form></section></main>
@endsection
