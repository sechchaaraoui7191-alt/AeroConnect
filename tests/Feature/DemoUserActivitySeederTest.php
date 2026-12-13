<?php

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Models\User;
use App\Services\UserStatistics;
use Database\Seeders\DemoUserActivitySeeder;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use RuntimeException;
use Tests\TestCase;

class DemoUserActivitySeederTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        config(['database.default' => 'sqlite', 'database.connections.sqlite' => ['driver' => 'sqlite', 'database' => ':memory:', 'prefix' => '', 'foreign_key_constraints' => true], 'cache.default' => 'array', 'session.driver' => 'array', 'mail.default' => 'array']);
        DB::purge('sqlite');
        $this->assertSame('', DB::connection()->select('PRAGMA database_list')[0]->file);
        $this->assertSame(0, Artisan::call('migrate', ['--force' => true]));
        $this->withoutVite();
        $this->travelTo(now()->setDate(2026, 12, 13)->startOfDay()->addHours(12));
        Notification::fake();
    }

    public function test_seeding_populates_dynamic_statistics_without_changing_existing_data_and_is_repeatable(): void
    {
        $admin = User::factory()->create(['role' => UserRole::Administrateur, 'created_at' => now()->subDays(40)]);
        DB::table('daily_user_activity')->insert(['user_id' => $admin->id, 'activity_date' => now()->toDateString()]);
        $originalUser = DB::table('users')->where('id', $admin->id)->first();
        $originalActivity = DB::table('daily_user_activity')->where('user_id', $admin->id)->get()->toJson();
        $this->seed(DemoUserActivitySeeder::class);
        $this->assertDatabaseCount('users', 76);
        $this->assertEquals($originalUser, DB::table('users')->where('id', $admin->id)->first());
        $this->assertSame($originalActivity, DB::table('daily_user_activity')->where('user_id', $admin->id)->get()->toJson());

        $demo = DB::table('users')->where('demo_batch', DemoUserActivitySeeder::BATCH)->get();
        $this->assertCount(75, $demo);
        $this->assertCount(30, $demo->map(fn ($user) => substr($user->created_at, 0, 10))->unique());
        foreach ($demo as $user) {
            $this->assertStringStartsWith('[DEMO] ', $user->name);
            $this->assertStringEndsWith('@aeroconnect.invalid', $user->email);
            $this->assertSame('', $user->password);
            $this->assertFalse(Hash::check('password', $user->password));
            $this->assertNull($user->remember_token);
            $this->assertSame(UserRole::Voyageur->value, $user->role);
            $this->assertGreaterThanOrEqual(now()->subDays(29)->startOfDay()->toDateTimeString(), $user->created_at);
            $this->assertLessThanOrEqual(now()->toDateTimeString(), $user->created_at);
        }
        $invalidActivity = DB::table('daily_user_activity')->join('users', 'users.id', '=', 'daily_user_activity.user_id')->whereNotNull('users.demo_batch')
            ->whereRaw('activity_date < DATE(users.created_at)')->count();
        $this->assertSame(0, $invalidActivity);
        $stats = app(UserStatistics::class)->forAdmin($admin);
        $this->assertSame(76, $stats['total']);
        $this->assertTrue($stats['hasDemoData']);
        $this->assertCount(7, array_unique(array_column($stats['days'], 'active')));
        foreach ($stats['days'] as $day) {
            $this->assertGreaterThan(0, $day['active']);
            $this->assertGreaterThan(0, $day['inactive']);
            $this->assertSame($day['total'], $day['active'] + $day['inactive']);
        }
        $usersBefore = DB::table('users')->orderBy('id')->get()->toJson();
        $activityBefore = DB::table('daily_user_activity')->orderBy('id')->get()->toJson();
        $this->seed(DemoUserActivitySeeder::class);
        $this->assertSame($usersBefore, DB::table('users')->orderBy('id')->get()->toJson());
        $this->assertSame($activityBefore, DB::table('daily_user_activity')->orderBy('id')->get()->toJson());
        $this->actingAs($admin)->get(route('dashboard'))->assertOk()->assertDontSee('Données de démonstration incluses');
        Notification::assertNothingSent();
    }

    public function test_demo_records_cannot_log_in_and_seeding_creates_no_authentication_records(): void
    {
        $this->seed(DemoUserActivitySeeder::class);
        $user = User::where('demo_batch', DemoUserActivitySeeder::BATCH)->firstOrFail();
        $this->post(route('login.submit'), ['email' => $user->email, 'password' => 'DemoPassword!2026'])->assertSessionHasErrors('email');
        $this->assertGuest('web');
        $this->assertDatabaseCount('login_challenges', 0);
        $this->assertDatabaseCount('password_reset_tokens', 0);
        $this->assertDatabaseCount('sessions', 0);
        Notification::assertNothingSent();
    }

    public function test_email_collision_aborts_without_modifying_the_existing_account(): void
    {
        $user = User::factory()->create(['role' => UserRole::Voyageur, 'email' => 'activity-demo-010@aeroconnect.invalid']);
        $before = DB::table('users')->where('id', $user->id)->first();
        try {
            $this->seed(DemoUserActivitySeeder::class);
            $this->fail('Expected demo email collision to abort.');
        } catch (RuntimeException $exception) {
            $this->assertStringContainsString('Demo email collision', $exception->getMessage());
        }
        $this->assertDatabaseCount('users', 1);
        $this->assertDatabaseCount('daily_user_activity', 0);
        $this->assertEquals($before, DB::table('users')->where('id', $user->id)->first());
    }
}
