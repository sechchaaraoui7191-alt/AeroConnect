@extends('layouts.dashboard')
@section('title', e(($post->title ?: 'Discussion').' — Posts AeroConnect'))
@section('content')
<main class="db-main ps-page ps-discussion">
    <a class="ps-back" href="{{ route('posts.index') }}">← Retour aux posts</a>
    @include('posts.feedback')
    @include('posts.card', ['inFeed' => false])
    <section class="ps-comments" id="comments" aria-label="Commentaires">

        <div class="ps-comment-list">
            @foreach ($comments as $comment)
                <article class="ps-comment" id="comment-{{ $comment->id }}"><span class="ps-avatar">{{ \Illuminate\Support\Str::upper(\Illuminate\Support\Str::substr(trim($comment->author->name), 0, 1)) }}</span><div class="ps-comment-copy"><header><strong>{{ $comment->author->name }}</strong><time datetime="{{ $comment->created_at->toIso8601String() }}">{{ $comment->created_at->locale('fr')->translatedFormat('j M · H:i') }}</time></header><p class="ps-body">{{ $comment->body }}</p><div class="ps-comment-actions">@can('update', $comment)<a href="{{ route('posts.comments.edit', $comment) }}">Modifier</a>@endcan @can('delete', $comment)<a class="ps-delete-link" href="{{ route('posts.comments.confirm-delete', $comment) }}">Supprimer</a>@endcan</div></div></article>
            @endforeach
        </div>
        @include('posts.pagination', ['paginator' => $comments])
        <form class="ps-comment-compose" action="{{ route('posts.comments.store', $post) }}" method="POST">
            @csrf
            <label class="ps-sr-only" for="comment-body">Ajouter un commentaire</label>
            <details class="ps-emoji-picker" data-emoji-picker hidden>
                <summary aria-label="Choisir un émoji" title="Choisir un émoji">☺</summary>
                <div class="ps-emoji-palette" role="group" aria-label="Émojis">
                    @foreach (['😀', '😊', '😂', '😍', '🥰', '😎', '🤔', '😢', '😮', '🎉', '❤️', '💙', '👍', '👎', '🙏', '👏', '👋', '✅', '📍', '✈️', '🎒', '🔑', '📱', '👜'] as $emoji)
                        <button type="button" data-emoji="{{ $emoji }}" aria-label="Insérer {{ $emoji }}">{{ $emoji }}</button>
                    @endforeach
                </div>
            </details>
            <textarea id="comment-body" name="body" rows="1" maxlength="1000" required placeholder="Ajouter un commentaire…">{{ old('body') }}</textarea>
            <button class="ps-primary" type="submit">Publier</button>
        </form>
    </section>
</main>
@endsection
