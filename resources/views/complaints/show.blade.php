@extends('layouts.dashboard')
@section('title', 'Réclamation — AeroConnect')
@section('content')
<main class="nt-page nt-complaint"><h1>Réclamation #{{ $complaint->id }}</h1>
    @if(session('success'))<p class="pf-success" role="status">{{ session('success') }}</p>@endif
    <article class="nt-card"><header class="nt-author"><span class="nt-avatar"><x-user-avatar :user="$complaint->author" /></span><div><strong>{{ $complaint->author->name }}</strong><time datetime="{{ $complaint->created_at->toIso8601String() }}">{{ $complaint->created_at->format('d/m/Y à H:i') }}</time></div></header><h2>{{ $complaint->subject }}</h2><p class="nt-message">{{ $complaint->body }}</p></article>
    <a class="nt-back" href="{{ route('notifications.index') }}">← Mes notifications</a>
</main>
@endsection
