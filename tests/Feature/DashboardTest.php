<?php

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

class DashboardTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        config([
            'database.default' => 'sqlite',
            'database.connections.sqlite' => [
                'driver' => 'sqlite',
                'database' => ':memory:',
                'prefix' => '',
                'foreign_key_constraints' => true,
            ],
            'cache.default' => 'array',
            'session.driver' => 'array',
            'mail.default' => 'array',
            'auth.admin_registration_code' => 'NeverExposeAdminFixture!2026',
        ]);
        DB::purge('sqlite');
        $this->assertSame(':memory:', DB::connection()->getConfig('database'));
        $databases = DB::connection()->select('PRAGMA database_list');
        $this->assertCount(1, $databases);
        $this->assertSame('', $databases[0]->file);
        $this->assertSame(0, Artisan::call('migrate', ['--force' => true]));

        $this->withoutVite();
        Notification::fake();
    }

    public function test_guests_are_redirected_to_login(): void
    {
        $this->get(route('dashboard'))->assertRedirect(route('login'));
    }

    public function test_dashboard_greets_the_user_and_supplies_demo_flights_without_secrets(): void
    {
        $user = $this->user();
        $response = $this->actingAs($user, 'web')->get(route('dashboard'));

        $response->assertOk()
            ->assertViewIs('dashboard')
            ->assertSee('Souad')
            ->assertViewHas('flights', fn (array $flights): bool => count($flights) === 5)
            ->assertViewHas('allFlights', fn (array $flights): bool => count($flights) === 5)
            ->assertViewHas('trackedFlight', fn (array $flight): bool => $flight['number'] === 'AE102')
            ->assertViewHas('demoDate', now()->format('Y-m-d'))
            ->assertViewHas('searchApplied', false)
            ->assertDontSee($user->password, false)
            ->assertDontSee('NeverExposeAdminFixture!2026', false);
        $this->assertStringContainsString('no-store', $response->headers->get('Cache-Control'));
        $this->assertStringContainsString('private', $response->headers->get('Cache-Control'));
        Notification::assertNothingSent();
    }

    public function test_submitted_search_filters_flights_and_keeps_the_tracked_flight(): void
    {
        $this->actingAs($this->user(), 'web')->get(route('dashboard', [
            'search' => '1',
            'origin' => 'Marrakech',
            'destination' => 'Madrid',
            'date' => now()->format('Y-m-d'),
        ]))->assertOk()
            ->assertViewHas('searchApplied', true)
            ->assertViewHas('flights', fn (array $flights): bool => array_column($flights, 'number') === ['AE204'])
            ->assertViewHas('trackedFlight', fn (array $flight): bool => $flight['number'] === 'AE102');
    }

    public function test_blank_cities_mean_all_flights_and_a_different_date_has_no_demo_results(): void
    {
        $this->actingAs($this->user(), 'web');
        $this->get(route('dashboard', [
            'search' => '1', 'origin' => '', 'destination' => '', 'date' => now()->format('Y-m-d'),
        ]))->assertOk()
            ->assertViewHas('origin', '')
            ->assertViewHas('destination', '')
            ->assertViewHas('flights', fn (array $flights): bool => count($flights) === 5);

        $this->get(route('dashboard', [
            'search' => '1', 'origin' => '', 'destination' => '', 'date' => now()->addDay()->format('Y-m-d'),
        ]))->assertOk()
            ->assertViewHas('flights', [])
            ->assertViewHas('trackedFlight', fn (array $flight): bool => $flight['number'] === 'AE102');
    }

    public function test_query_defaults_do_not_filter_before_a_search_is_submitted(): void
    {
        $this->actingAs($this->user(), 'web')->get(route('dashboard', ['destination' => 'Madrid']))
            ->assertOk()
            ->assertViewHas('destination', 'Madrid')
            ->assertViewHas('searchApplied', false)
            ->assertViewHas('flights', fn (array $flights): bool => count($flights) === 5);
    }

    public function test_invalid_search_values_are_rejected_without_a_server_error(): void
    {
        $this->actingAs($this->user(), 'web');
        foreach ([
            ['origin' => ['Marrakech']],
            ['destination' => ['Paris']],
            ['date' => ['2026-12-02']],
            ['origin' => 'Unknown city'],
            ['date' => '2026-99-99'],
        ] as $query) {
            $field = array_key_first($query);
            $this->from(route('dashboard'))->get(route('dashboard', $query))
                ->assertRedirect(route('dashboard'))
                ->assertSessionHasErrors($field);
        }
    }

    public function test_an_invalid_stored_role_is_denied_even_with_a_privileged_role_in_the_query(): void
    {
        $user = $this->user();
        DB::table('users')->where('id', $user->id)->update(['role' => '["administrateur"]']);
        $user->refresh();

        $this->actingAs($user, 'web')->get(route('dashboard', ['role' => ['administrateur']]))
            ->assertForbidden();
    }

    private function user(): User
    {
        return User::create([
            'name' => 'Souad',
            'email' => 'souad@example.test',
            'password' => 'Voyageur!2026',
            'role' => UserRole::Voyageur,
        ]);
    }
}
