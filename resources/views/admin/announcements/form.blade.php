@extends('layouts.dashboard')
@section('title', 'Gérer une annonce — AeroConnect')
@section('content')
<main class="db-main db-admin-main">
    <a class="db-text-button" href="{{ route('admin.announcements.index') }}">← Toutes les annonces</a>
    <header class="db-admin-heading"><div><p class="db-admin-eyebrow">Administration</p><h1>{{ $announcement->exists ? 'Modifier l’annonce' : 'Créer une annonce' }}</h1></div></header>
    <form class="db-panel db-admin-form" method="POST" enctype="multipart/form-data" action="{{ $announcement->exists ? route('admin.announcements.update', $announcement) : route('admin.announcements.store') }}">
        @csrf
        @if ($announcement->exists) @method('PUT') @endif
        @if ($errors->any())
            <div class="db-admin-errors" role="alert"><p>Vérifiez les informations suivantes :</p><ul>@foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div>
        @endif
        <label for="title">Titre</label>
        <input id="title" name="title" value="{{ old('title', $announcement->title) }}" maxlength="150" required>
        <label for="content">Texte (facultatif si vous ajoutez une image)</label>
        <textarea id="content" name="content" rows="8" maxlength="5000">{{ old('content', $announcement->content) }}</textarea>
        <label for="image">Image de l’annonce</label>
        <input type="file" id="image" name="image" accept="image/jpeg,image/png,image/webp" aria-describedby="announcement-image-help">
        <p id="announcement-image-help" class="db-demo-note">JPG, PNG ou WebP, 2 Mo maximum. Vous pouvez utiliser une image seule ou l’accompagner d’un texte. Après une erreur de formulaire, sélectionnez à nouveau votre fichier.</p>
        @if ($announcement->image_path)
            <img class="db-announcement-image" src="{{ route('announcements.image', $announcement) }}" alt="{{ $announcement->title }}">
            <label class="db-admin-image-remove"><input type="checkbox" name="remove_image" value="1" @checked(old('remove_image'))> Retirer l’image actuelle</label>
            <p class="db-demo-note">Choisir une nouvelle image remplace l’ancienne. Pour retirer une image sans la remplacer, conservez un texte.</p>
        @endif
        <div class="db-admin-fields">
            <div><label for="category">Catégorie</label><select id="category" name="category" required>
                @foreach (['information' => 'Information', 'services' => 'Services', 'travaux' => 'Travaux'] as $value => $label)
                    <option value="{{ $value }}" @selected(old('category', $announcement->category) === $value)>{{ $label }}</option>
                @endforeach
            </select></div>
            <div><label for="status">État</label><select id="status" name="status" required>
                <option value="draft" @selected(old('status', $announcement->status) === 'draft')>Brouillon</option>
                <option value="published" @selected(old('status', $announcement->status) === 'published')>Publiée</option>
            </select></div>
            <div><label for="published_at">Date de publication</label><input id="published_at" type="datetime-local" name="published_at" value="{{ old('published_at', $announcement->published_at?->format('Y-m-d\TH:i')) }}"></div>
            <div><label for="expires_at">Date d’expiration (facultative)</label><input id="expires_at" type="datetime-local" name="expires_at" value="{{ old('expires_at', $announcement->expires_at?->format('Y-m-d\TH:i')) }}"></div>
        </div>
        <p class="db-demo-note">Dates dans le fuseau {{ config('app.timezone') }}. Si vous choisissez « Publiée » sans date, la publication est immédiate. Une date future programme la publication.</p>
        <div class="db-admin-actions"><button class="db-primary db-admin-action" type="submit">Enregistrer l’annonce</button><a class="db-admin-secondary" href="{{ route('admin.announcements.index') }}">Annuler</a></div>
    </form>
</main>
@endsection
