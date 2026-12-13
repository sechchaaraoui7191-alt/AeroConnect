@extends('layouts.dashboard')
@section('title', 'Réclamation — AeroConnect')
@section('content')
<main class="nt-page nt-complaint"><h1>Envoyer une réclamation</h1><section class="nt-card">
    @if($errors->any())<ul class="pf-errors" role="alert">@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul>@endif
    <form method="POST" action="{{ route('complaints.store') }}">@csrf
        <label for="complaint-subject">Objet</label><input id="complaint-subject" name="subject" maxlength="150" value="{{ is_string(old('subject')) ? old('subject') : '' }}" required>
        <label for="complaint-body">Votre réclamation</label><textarea id="complaint-body" name="body" rows="7" maxlength="5000" required>{{ is_string(old('body')) ? old('body') : '' }}</textarea>
        <button class="nt-primary" type="submit">Envoyer aux administrateurs →</button>
    </form>
</section><a class="nt-back" href="{{ route('dashboard') }}">← Retour à mon espace</a></main>
@endsection
