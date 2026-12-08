@extends('layouts.dashboard')
@section('title', ($post->exists ? 'Modifier mon post' : 'Créer un post').' — AeroConnect')
@section('content')
<main class="db-main ps-page ps-editor-page">
    <a class="ps-back" href="{{ $post->exists ? route('posts.show', $post) : route('posts.index') }}">← {{ $post->exists ? 'Retour au post' : 'Retour aux posts' }}</a>
    <header class="ps-editor-heading"><p class="ps-eyebrow">Votre carnet de voyage</p><h1>{{ $post->exists ? 'Une histoire à peaufiner.' : 'Et vous, quelle est votre histoire ?' }}</h1><p>{{ $post->exists ? 'Retrouvez votre texte et donnez-lui la touche finale.' : 'Un souvenir, une découverte ou un conseil : quelques mots suffisent.' }}</p></header>
    <form class="ps-editor" method="POST" enctype="multipart/form-data" action="{{ $post->exists ? route('posts.update', $post) : route('posts.store') }}">
        @csrf @if ($post->exists) @method('PUT') @endif
        @include('posts.feedback')
        <div class="ps-author ps-editor-author"><span class="ps-avatar">{{ \Illuminate\Support\Str::upper(\Illuminate\Support\Str::substr(trim($user->name), 0, 1)) }}</span><div><strong>{{ $user->name }}</strong><span>Visible par les membres d’AeroConnect</span></div></div>
        <label for="post-title">Un titre, si vous le souhaitez</label><input id="post-title" name="title" value="{{ old('title', $post->title) }}" maxlength="150" placeholder="Une escale qui vaut le détour…">
        <label for="post-body">Votre post</label><textarea id="post-body" name="body" rows="9" maxlength="5000" required placeholder="Racontez-nous…">{{ old('body', $post->body) }}</textarea>
        <div class="ps-upload"><label for="post-image"><x-dashboard.icon name="image" />Ajouter une photo <span>facultatif · JPG, PNG ou WebP</span></label><input id="post-image" name="image" type="file" accept="image/jpeg,image/png,image/webp"></div>
        @if ($post->image_path)<img class="ps-editor-image" src="{{ route('posts.image', $post) }}" alt="Photo actuelle du post"><label class="ps-checkbox"><input type="checkbox" name="remove_image" value="1" @checked(old('remove_image'))>Retirer la photo actuelle</label>@endif
        <footer class="ps-editor-footer"><a class="ps-secondary" href="{{ $post->exists ? route('posts.show', $post) : route('posts.index') }}">Annuler</a><button class="ps-primary" type="submit">{{ $post->exists ? 'Enregistrer les modifications' : 'Publier mon post' }}<x-dashboard.icon name="arrow" /></button></footer>
    </form>
</main>
@endsection
