@extends('layouts.dashboard')
@section('title', 'Supprimer le post — AeroConnect')
@section('content')
<main class="db-main ps-page ps-confirm-page"><section class="ps-confirm"><span class="ps-confirm-icon"><x-dashboard.icon name="trash" /></span><p class="ps-eyebrow">Une dernière vérification</p><h1>Supprimer ce post ?</h1><p>{{ $post->title ?: \Illuminate\Support\Str::limit($post->body, 120) }}</p><p class="ps-muted">Le post, ses likes et ses commentaires seront supprimés définitivement.</p><form method="POST" action="{{ route('posts.destroy', $post) }}">@csrf @method('DELETE')<div class="ps-editor-footer"><a class="ps-secondary" href="{{ route('posts.show', $post) }}">Garder le post</a><button class="ps-danger" type="submit">Confirmer la suppression</button></div></form></section></main>
@endsection
