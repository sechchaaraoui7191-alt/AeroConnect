@php
    $query = \App\Http\Controllers\NotificationController::forUser(request());
    $unread = (clone $query)->whereNull('read_at')->count();
    $items = $query->with(['actor', 'post', 'comment', 'complaint'])->latest('id')->limit(8)->get();
@endphp
<details class="db-menu-wrapper ps-header-menu nt-menu" data-notifications data-feed-url="{{ route('notifications.feed') }}">
    <summary class="db-icon-button" aria-label="Notifications" title="Notifications"><x-dashboard.icon name="bell" /><span class="nt-count" data-unread-count @if(!$unread) hidden @endif>{{ $unread > 99 ? '99+' : $unread }}</span></summary>
    <section class="db-popover nt-popover" aria-label="Notifications">
        <header class="nt-heading"><h2>Notifications</h2><form method="POST" action="{{ route('notifications.read-all') }}">@csrf<button type="submit">Tout marquer comme lu</button></form></header>
        <div class="nt-items" data-notification-items>@include('notifications.items')</div>
        <footer><a href="{{ route('notifications.index') }}">Toutes mes notifications <span aria-hidden="true">→</span></a><a href="{{ route('complaints.create') }}">Envoyer une réclamation</a></footer>
    </section>
</details>
