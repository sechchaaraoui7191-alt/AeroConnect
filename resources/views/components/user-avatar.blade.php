@props(['user'])
@if($user->avatarUrl())
    <img class="user-avatar-image" src="{{ $user->avatarUrl() }}" alt="" aria-hidden="true" loading="lazy" width="80" height="80">
@else
    {{ \Illuminate\Support\Str::upper(\Illuminate\Support\Str::substr(trim($user->name), 0, 1)) }}
@endif
