@extends('layouts.dashboard')
@section('title', e(($post->title ?: 'Discussion').' — Posts AeroConnect'))
@section('content')
<main class="db-main ps-page ps-discussion">
    <a class="ps-back" href="{{ route('posts.index') }}">← Retour aux posts</a>
    @include('posts.feedback')
    @include('posts.card', ['inFeed' => false])
    <section class="ps-comments" id="comments" aria-labelledby="comments-title">
        <header><h1 id="comments-title">La conversation<span>{{ $post->comments_count }}</span></h1><p>Un détail peut aider à retrouver un objet.</p></header>

        <div class="ps-comment-list">
            @forelse ($comments as $comment)
                <article class="ps-comment" id="comment-{{ $comment->id }}"><span class="ps-avatar">{{ \Illuminate\Support\Str::upper(\Illuminate\Support\Str::substr(trim($comment->author->name), 0, 1)) }}</span><div class="ps-comment-copy"><header><strong>{{ $comment->author->name }}</strong><time datetime="{{ $comment->created_at->toIso8601String() }}">{{ $comment->created_at->locale('fr')->translatedFormat('j M · H:i') }}</time></header><p class="ps-body">{{ $comment->body }}</p><div class="ps-comment-actions">@can('update', $comment)<a href="{{ route('posts.comments.edit', $comment) }}">Modifier</a>@endcan @can('delete', $comment)<a class="ps-delete-link" href="{{ route('posts.comments.confirm-delete', $comment) }}">Supprimer</a>@endcan</div></div></article>
            @empty
                <p class="ps-comments-empty">Pas encore de commentaire. Lancez la conversation.</p>
            @endforelse
        </div>
        @include('posts.pagination', ['paginator' => $comments])
        <form class="ps-comment-compose" action="{{ route('posts.comments.store', $post) }}" method="POST">
            @csrf
            <label class="ps-sr-only" for="comment-body">Ajouter un commentaire</label><span class="ps-compose-face" aria-hidden="true">☺</span>
            <textarea id="comment-body" name="body" rows="1" maxlength="1000" required placeholder="Ajouter un commentaire…">{{ old('body') }}</textarea>
            <button class="ps-primary" type="submit">Publier</button>
        </form>
    </section>
</main>
@endsection
