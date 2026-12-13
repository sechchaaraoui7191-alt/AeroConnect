<?php

namespace App\Services;

use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Support\Facades\DB;

class UserStatistics
{
    public function forAdmin(User $user): array
    {
        abort_unless($user->role === UserRole::Administrateur, 403);
        $today = now()->startOfDay();
        $start = $today->copy()->subDays(6);
        $activity = DB::table('daily_user_activity')->join('users', 'users.id', '=', 'daily_user_activity.user_id')
            ->whereIn('users.role', [UserRole::Voyageur->value, UserRole::Administrateur->value])
            ->whereBetween('activity_date', [$start->toDateString(), $today->toDateString()]);
        $counts = (clone $activity)->select('activity_date')->selectRaw('COUNT(*) AS total')->groupBy('activity_date')->pluck('total', 'activity_date');
        $days = [];
        for ($i = 0; $i < 7; $i++) {
            $day = $start->copy()->addDays($i);
            $days[] = ['date' => $day->format('d/m'), 'label' => $day->locale('fr')->translatedFormat('l d F'), 'count' => (int) ($counts[$day->toDateString()] ?? 0)];
        }

        return [
            'total' => User::whereIn('role', [UserRole::Voyageur->value, UserRole::Administrateur->value])->count(),
            'active' => (clone $activity)->distinct()->count('daily_user_activity.user_id'),
            'days' => $days,
            'max' => max(1, ...array_column($days, 'count')),
        ];
    }
}
