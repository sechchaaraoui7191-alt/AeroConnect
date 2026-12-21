<?php

namespace Database\Seeders;

use App\Enums\UserRole;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use RuntimeException;

class DemoUserActivitySeeder extends Seeder
{
    public const BATCH = 'activity-chart-demo-v1';

    public const USER_COUNT = 75;

    public function run(): void
    {
        $now = now();
        $start = $now->copy()->startOfDay()->subDays(29);
        $firstNames = ['Amine', 'Sara', 'Youssef', 'Lina', 'Adam', 'Nora', 'Mehdi', 'Inès', 'Rayan', 'Salma', 'Omar', 'Maya', 'Sami', 'Leila', 'Anas'];
        $lastNames = ['Benali', 'Martin', 'El Amrani', 'Bernard', 'Idrissi'];
        DB::transaction(function () use ($now, $start, $firstNames, $lastNames) {
            $ids = [];
            for ($index = 0; $index < self::USER_COUNT; $index++) {
                $number = str_pad((string) ($index + 1), 3, '0', STR_PAD_LEFT);
                $email = 'activity-demo-'.$number.'@aeroconnect.invalid';
                $registeredAt = $start->copy()->addDays((int) floor($index * 30 / self::USER_COUNT));
                $seconds = $registeredAt->isSameDay($now) ? max(1, (int) $now->secondsSinceMidnight() + 1) : 86400;
                $registeredAt->addSeconds(hexdec(substr(hash('sha256', $email), 0, 6)) % $seconds);

                                                                               
                                                                              
                                                                                 
                DB::table('users')->insertOrIgnore([
                    'name' => '[DEMO] '.$firstNames[$index % count($firstNames)].' '.$lastNames[intdiv($index, count($firstNames))].' '.$number,
                    'email' => $email, 'password' => '', 'role' => UserRole::Voyageur->value,
                    'demo_batch' => self::BATCH, 'email_verified_at' => null, 'remember_token' => null,
                    'bio' => 'Compte de démonstration pour les statistiques AeroConnect. Connexion indisponible.',
                    'created_at' => $registeredAt, 'updated_at' => $registeredAt,
                ]);
                $user = DB::table('users')->where('email', $email)->first();
                if (! $user || $user->demo_batch !== self::BATCH || ! str_starts_with($user->name, '[DEMO] ')) {
                    throw new RuntimeException('Demo email collision: existing accounts have been preserved.');
                }
                $ids[] = $user->id;
            }

            $users = DB::table('users')->whereIn('id', $ids)->where('demo_batch', self::BATCH)->get();
                                                                                  
            $rates = [0.38, 0.53, 0.45, 0.66, 0.57, 0.74, 0.49];
            for ($offset = 0; $offset < 7; $offset++) {
                $day = $now->copy()->startOfDay()->subDays(6 - $offset);
                $eligible = $users->filter(fn ($user) => $user->created_at && $user->created_at <= $day->copy()->endOfDay()->toDateTimeString());
                $ranked = $eligible->sortBy(fn ($user) => hash('sha256', $day->toDateString().'|'.$user->email))->values();
                $activeCount = max(1, (int) round($ranked->count() * $rates[$offset]));
                $rows = $ranked->take($activeCount)->map(fn ($user) => ['user_id' => $user->id, 'activity_date' => $day->toDateString()])->all();
                if ($rows) {
                    DB::table('daily_user_activity')->insertOrIgnore($rows);
                }
            }
        });

        $this->command?->info('75 clearly marked demo users available. Existing users and activity were preserved; no login credentials created.');
    }
}
