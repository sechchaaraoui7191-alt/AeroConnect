@extends('layouts.dashboard')
@section('title', 'Modifier le commentaire — AeroConnect')
@section('content')
<main class="db-main ps-page ps-editor-page"><a class="ps-back" href="{{ $backUrl }}">← Retour à la conversation</a><header class="ps-editor-heading"><p class="ps-eyebrow">La conversation</p><h1>Modifier votre commentaire.</h1></header><form class="ps-editor" method="POST" action="{{ route('posts.comments.update', $comment) }}">@csrf @method('PUT') @include('posts.feedback')<label for="comment-body">Commentaire</label><textarea id="comment-body" name="body" rows="5" maxlength="1000" required>{{ old('body', $comment->body) }}</textarea><footer class="ps-editor-footer"><a class="ps-secondary" href="{{ $backUrl }}">Annuler</a><button class="ps-primary" type="submit">Enregistrer</button></footer></form></main>
@endsection
