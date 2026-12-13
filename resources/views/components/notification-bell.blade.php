@php
    $query = \App\Http\Controllers\NotificationController::forUser(request());
    $unread = (clone $query)->whereNull('read_at')->count();
@endphp
<a class="db-icon-button nt-menu" href="{{ route('notifications.index') }}" data-notifications data-feed-url="{{ route('notifications.feed') }}" aria-label="Notifications" title="Notifications" @if(request()->routeIs('notifications.index')) aria-current="page" @endif><x-dashboard.icon name="bell" /><span class="nt-count" data-unread-count @if(!$unread) hidden @endif>{{ $unread > 99 ? '99+' : $unread }}</span></a>
