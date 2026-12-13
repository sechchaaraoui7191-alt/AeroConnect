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
        $demoDates = (clone $activity)->whereNotNull('users.demo_batch')->distinct()->pluck('activity_date')->flip();
        $members = User::whereIn('role', [UserRole::Voyageur->value, UserRole::Administrateur->value]);
        $registered = (clone $members)->where('created_at', '<', $start)->count();
        $registrations = (clone $members)->whereBetween('created_at', [$start, $today->copy()->endOfDay()])
            ->selectRaw('DATE(created_at) AS registration_date, COUNT(*) AS total')->groupByRaw('DATE(created_at)')->pluck('total', 'registration_date');
        $trackingStart = '2026-12-13';
        $days = [];
        for ($i = 0; $i < 7; $i++) {
            $day = $start->copy()->addDays($i);
            $date = $day->toDateString();
            $registered += (int) ($registrations[$date] ?? 0);
            $active = (int) ($counts[$date] ?? 0);
            $hasHistory = $date >= $trackingStart || $demoDates->has($date);
            $days[] = [
                'date' => $day->format('d/m'), 'weekday' => $day->locale('fr')->translatedFormat('D'),
                'label' => $day->translatedFormat('l d F'), 'count' => $active,
                'total' => $registered, 'active' => $hasHistory ? $active : null,
                'inactive' => $hasHistory ? max(0, $registered - $active) : null,
            ];
        }

        return [
            'total' => (clone $members)->count(),
            'active' => (clone $activity)->distinct()->count('daily_user_activity.user_id'),
            'hasDemoData' => (clone $members)->whereNotNull('demo_batch')->exists(),
            'days' => $days,
            'max' => max(1, ...array_column($days, 'total'), ...array_column($days, 'count')),
        ];
    }
}
