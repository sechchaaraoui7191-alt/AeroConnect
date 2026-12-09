@extends('layouts.dashboard')
@section('title', ($post->exists ? 'Modifier mon post' : 'Créer un post').' — AeroConnect')
@section('content')
<main class="db-main ps-page ps-editor-page">
    <a class="ps-back" href="{{ $post->exists ? route('posts.show', $post) : route('posts.index') }}">← {{ $post->exists ? 'Retour au post' : 'Retour aux posts' }}</a>
    <header class="ps-editor-heading"><p class="ps-eyebrow">Objets perdus & trouvés</p><h1>{{ $post->exists ? 'Modifier le signalement.' : 'Signaler un objet.' }}</h1><p>Décrivez l’objet et précisez où et quand il a été perdu ou trouvé.</p></header>
    <form class="ps-editor" method="POST" enctype="multipart/form-data" action="{{ $post->exists ? route('posts.update', $post) : route('posts.store') }}">
        @csrf @if ($post->exists) @method('PUT') @endif
        @include('posts.feedback')
        <div class="ps-author ps-editor-author"><span class="ps-avatar">{{ \Illuminate\Support\Str::upper(\Illuminate\Support\Str::substr(trim($user->name), 0, 1)) }}</span><div><strong>{{ $user->name }}</strong><span>Visible par les membres d’AeroConnect</span></div></div>
        <div class="ps-item-fields">
            <label for="post-kind">Type<select id="post-kind" name="kind" required><option value="">Choisir</option><option value="lost" @selected(old('kind', $post->kind) === 'lost')>J’ai perdu un objet</option><option value="found" @selected(old('kind', $post->kind) === 'found')>J’ai trouvé un objet</option></select></label>
            <label for="post-status">État<select id="post-status" name="status" required><option value="open" @selected(old('status', $post->status ?? 'open') === 'open')>En cours</option><option value="resolved" @selected(old('status', $post->status) === 'resolved')>Résolu : objet retrouvé ou rendu</option></select></label>
        </div>
        <label for="post-title">Objet</label><input id="post-title" name="title" value="{{ old('title', $post->title) }}" maxlength="150" required placeholder="Sac à dos, clés, téléphone…">
        <div class="ps-item-fields">
            <label for="post-location">Lieu<input id="post-location" name="location" value="{{ old('location', $post->location) }}" maxlength="180" required placeholder="Terminal, porte, salle d’attente…"></label>
            <label for="post-date">Date de perte ou de découverte<input id="post-date" name="occurred_on" type="date" value="{{ old('occurred_on', $post->occurred_on?->format('Y-m-d')) }}" max="{{ now()->format('Y-m-d') }}" required></label>
        </div>
        <label for="post-body">Description</label><textarea id="post-body" name="body" rows="7" maxlength="5000" required placeholder="Couleur, caractéristiques, circonstances…">{{ old('body', $post->body) }}</textarea>
        <div class="ps-upload"><label for="post-images"><x-dashboard.icon name="image" />Ajouter des photos <span>jusqu’à 5 photos au total · JPG, PNG ou WebP</span></label><input id="post-images" name="images[]" type="file" multiple accept="image/jpeg,image/png,image/webp"></div>
        @if ($post->photoPaths())
            <div class="ps-photo-editor">
                @foreach ($post->photoPaths() as $index => $path)
                    <label><img src="{{ route('posts.photo', [$post, $index]) }}" alt="Photo {{ $index + 1 }} du post"><span><input type="checkbox" name="remove_photos[]" value="{{ $index }}" @checked(in_array((string) $index, old('remove_photos', [])))>Retirer cette photo</span></label>
                @endforeach
            </div>
        @endif
        <footer class="ps-editor-footer"><a class="ps-secondary" href="{{ $post->exists ? route('posts.show', $post) : route('posts.index') }}">Annuler</a><button class="ps-primary" type="submit">{{ $post->exists ? 'Enregistrer les modifications' : 'Publier mon post' }}<x-dashboard.icon name="arrow" /></button></footer>
    </form>
</main>
@endsection
