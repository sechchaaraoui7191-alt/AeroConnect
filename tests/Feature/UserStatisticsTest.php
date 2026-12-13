<?php

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Models\User;
use App\Services\UserStatistics;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Symfony\Component\HttpKernel\Exception\HttpException;
use Tests\TestCase;

class UserStatisticsTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        config(['database.default' => 'sqlite', 'database.connections.sqlite' => ['driver' => 'sqlite', 'database' => ':memory:', 'prefix' => '', 'foreign_key_constraints' => true], 'cache.default' => 'array', 'session.driver' => 'array']);
        DB::purge('sqlite');
        $this->assertSame('', DB::connection()->select('PRAGMA database_list')[0]->file);
        $this->assertSame(0, Artisan::call('migrate', ['--force' => true]));
        $this->withoutVite();
        $this->travelTo(now()->setDate(2026, 12, 13)->startOfDay()->addHours(12));
    }

    public function test_only_admins_receive_statistics_and_activity_is_deduplicated_per_day(): void
    {
        $traveler = User::factory()->create(['role' => UserRole::Voyageur]);
        $admin = User::factory()->create(['role' => UserRole::Administrateur]);
        $this->actingAs($traveler)->get(route('dashboard'))->assertOk()->assertDontSee('Activité des utilisateurs')->assertViewMissing('userStatistics')->assertDontSee('Vos essentiels à l’aéroport');
        $this->get(route('profile.edit'))->assertOk();
        $this->assertDatabaseCount('daily_user_activity', 1);
        $response = $this->actingAs($admin)->get(route('dashboard'))->assertOk()->assertSee('Activité des utilisateurs')->assertDontSee('Vos essentiels à l’aéroport');
        $stats = $response->viewData('userStatistics');
        $this->assertSame(2, $stats['total']);
        $this->assertSame(2, $stats['active']);
        $this->assertSame(2, $stats['days'][6]['count']);
        $this->get(route('dashboard'))->assertOk();
        $this->assertDatabaseCount('daily_user_activity', 2);
        $this->travel(1)->days();
        $this->get(route('dashboard'))->assertOk();
        $this->assertDatabaseCount('daily_user_activity', 3);
    }

    public function test_graph_uses_a_seven_day_window_and_distinct_people(): void
    {
        $admin = User::factory()->create(['role' => UserRole::Administrateur]);
        $traveler = User::factory()->create(['role' => UserRole::Voyageur]);
        DB::table('daily_user_activity')->insert([
            ['user_id' => $traveler->id, 'activity_date' => '2026-12-06'],
            ['user_id' => $traveler->id, 'activity_date' => '2026-12-07'],
            ['user_id' => $traveler->id, 'activity_date' => '2026-12-12'],
        ]);
        $stats = app(UserStatistics::class)->forAdmin($admin);
        $this->assertCount(7, $stats['days']);
        $this->assertSame(1, $stats['active']);
        $this->assertSame([1, 0, 0, 0, 0, 1, 0], array_column($stats['days'], 'count'));
    }

    public function test_notification_polling_and_guests_do_not_inflate_activity(): void
    {
        $this->get(route('dashboard'))->assertRedirect(route('login'));
        $traveler = User::factory()->create(['role' => UserRole::Voyageur]);
        $this->actingAs($traveler)->getJson(route('notifications.feed'))->assertOk();
        $this->assertDatabaseCount('daily_user_activity', 0);
    }

    public function test_statistics_service_rejects_travelers(): void
    {
        $traveler = User::factory()->create(['role' => UserRole::Voyageur]);
        $this->expectException(HttpException::class);
        app(UserStatistics::class)->forAdmin($traveler);
    }

    public function test_three_series_follow_registration_dates_and_do_not_invent_missing_activity_history(): void
    {
        $this->travelTo(now()->setDate(2026, 12, 17)->startOfDay()->addHours(12));
        $admin = User::factory()->create(['role' => UserRole::Administrateur, 'created_at' => '2026-12-08 09:00:00']);
        $traveler = User::factory()->create(['role' => UserRole::Voyageur, 'created_at' => '2026-12-14 09:00:00']);
        User::factory()->create(['role' => UserRole::Voyageur, 'created_at' => '2026-12-17 09:00:00']);
        DB::table('daily_user_activity')->insert([
            ['user_id' => $admin->id, 'activity_date' => '2026-12-13'],
            ['user_id' => $admin->id, 'activity_date' => '2026-12-14'],
            ['user_id' => $traveler->id, 'activity_date' => '2026-12-14'],
            ['user_id' => $admin->id, 'activity_date' => '2026-12-17'],
        ]);
        $stats = app(UserStatistics::class)->forAdmin($admin);
        $this->assertSame([1, 1, 1, 2, 2, 2, 3], array_column($stats['days'], 'total'));
        $this->assertSame([null, null, 1, 2, 0, 0, 1], array_column($stats['days'], 'active'));
        $this->assertSame([null, null, 0, 0, 2, 2, 2], array_column($stats['days'], 'inactive'));
        foreach ($stats['days'] as $day) {
            if ($day['active'] !== null) {
                $this->assertSame($day['total'], $day['active'] + $day['inactive']);
            }
        }
        $this->actingAs($admin)->get(route('dashboard'))->assertOk()->assertSee('data-user-statistics', false)
            ->assertSee('Tous les utilisateurs')->assertSee('Utilisateurs inactifs')->assertSee('jeu.')->assertSee('pathLength="1"', false);
    }
}
