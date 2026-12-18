<?php

namespace App\Http\Middleware;

use App\Enums\UserRole;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Symfony\Component\HttpFoundation\Response;

class RecordDailyUserActivity
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user('web');
                                                                                
        if ($user && in_array($user->getRawOriginal('role'), [UserRole::Voyageur->value, UserRole::Administrateur->value], true)
            && ! $request->routeIs('notifications.feed', 'logout', 'profile.avatar', 'posts.image', 'posts.photo', 'reviews.photo', 'announcements.image', 'announcements.photo')) {
            DB::table('daily_user_activity')->insertOrIgnore([
                'user_id' => $user->id, 'activity_date' => now()->toDateString(),
            ]);
        }

        return $next($request);
    }
}
