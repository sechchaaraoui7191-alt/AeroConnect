<?php

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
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
            'services.ignav.base_url' => 'https://ignav.com/api',
            'services.ignav.api_key' => 'IgnavTestKey',
        ]);

        DB::purge('sqlite');

        $this->assertSame(':memory:', DB::connection()->getConfig('database'));

        $databases = DB::connection()->select('PRAGMA database_list');

        $this->assertCount(1, $databases);
        $this->assertSame('', $databases[0]->file);

        $this->assertSame(0, Artisan::call('migrate', ['--force' => true]));

        $this->withoutVite();

        Http::preventStrayRequests();

        Notification::fake();
    }

    public function test_guests_are_redirected_to_login(): void
    {
        $this->get(route('dashboard'))
            ->assertRedirect(route('login'));
    }

    public function test_dashboard_opens_without_fake_flights_or_secrets(): void
    {
        $user = $this->user();

        $response = $this->actingAs($user, 'web')
            ->get(route('dashboard'));

        $response->assertOk()
            ->assertViewIs('dashboard')
            ->assertSee('Souad')
            ->assertViewHas('flights', [])
            ->assertViewHas('allFlights', [])
            ->assertViewHas('trackedFlight', null)
            ->assertViewHas('searchApplied', false)
            ->assertDontSee('AE102')
            ->assertDontSee('AE204')
            ->assertDontSee($user->password, false)
            ->assertDontSee('NeverExposeAdminFixture!2026', false);

        $this->assertStringContainsString(
            'no-store',
            $response->headers->get('Cache-Control')
        );

        $this->assertStringContainsString(
            'private',
            $response->headers->get('Cache-Control')
        );

        Http::assertNothingSent();

        Notification::assertNothingSent();
    }

    public function test_submitted_search_displays_flights_received_from_ignav(): void
    {
        $user = $this->user();
        $date = now()->format('Y-m-d');

        $this->fakeIgnav([
            $this->itinerary($date),
        ]);

        $response = $this->actingAs($user, 'web')
            ->get(route('dashboard', $this->searchParams($date)));

        $response->assertOk()
            ->assertViewIs('dashboard')
            ->assertViewHas('searchApplied', true)
            ->assertViewHas('flights', function (array $flights): bool {
                return count($flights) === 1
                    && $flights[0]['number'] === 'AT 123'
                    && $flights[0]['origin'] === 'Casablanca Mohammed V'
                    && $flights[0]['destination'] === 'Madrid Barajas'
                    && $flights[0]['price'] === 769.0
                    && $flights[0]['currency'] === 'MAD';
            })
            ->assertViewHas('trackedFlight', null);

        Http::assertSent(function ($request) use ($date): bool {
            return $request->url() === 'https://ignav.com/api/fares/one-way'
                && $request->method() === 'POST'
                && $request['origin'] === 'CMN'
                && $request['destination'] === 'MAD'
                && $request['departure_date'] === $date
                && $request['adults'] === 1
                && $request['market'] === 'MA'
                && $request->hasHeader('X-Api-Key', 'IgnavTestKey');
        });
    }

    public function test_search_with_no_ignav_results_displays_an_empty_list(): void
    {
        $this->actingAs($this->user(), 'web');

        $date = now()->format('Y-m-d');

        $this->fakeIgnav([]);

        $this->get(route('dashboard', $this->searchParams($date)))
            ->assertOk()
            ->assertViewHas('searchApplied', true)
            ->assertViewHas('flights', [])
            ->assertViewHas('allFlights', [])
            ->assertViewHas('trackedFlight', null);
    }

    public function test_query_defaults_do_not_display_flights_before_a_search(): void
    {
        $this->actingAs($this->user(), 'web')
            ->get(route('dashboard'))
            ->assertOk()
            ->assertViewHas('origin', '')
            ->assertViewHas('destination', '')
            ->assertViewHas('searchApplied', false)
            ->assertViewHas('flights', [])
            ->assertViewHas('allFlights', []);

        Http::assertNothingSent();
    }

    public function test_invalid_search_values_are_rejected(): void
    {
        $this->actingAs($this->user(), 'web');

        $validParams = $this->searchParams(now()->format('Y-m-d'));

        $invalidQueries = [
            ['origin' => ['CMN']],
            ['destination' => ['MAD']],
            ['origin' => 'Unknown city'],
            ['destination' => 'Unknown city'],
            ['origin_label' => ['Casablanca']],
            ['date' => ['2026-12-02']],
            ['date' => '2026-99-99'],
        ];

        foreach ($invalidQueries as $query) {
            $field = array_key_first($query);

            $this->from(route('dashboard'))
                ->get(route('dashboard', array_merge($validParams, $query)))
                ->assertRedirect(route('dashboard'))
                ->assertSessionHasErrors($field);
        }

        Http::assertNothingSent();
    }

    public function test_an_invalid_stored_role_is_denied_even_with_a_privileged_role_in_the_query(): void
    {
        $user = $this->user();

        DB::table('users')
            ->where('id', $user->id)
            ->update(['role' => '["administrateur"]']);

        $user->refresh();

        $this->actingAs($user, 'web')
            ->get(route('dashboard', ['role' => ['administrateur']]))
            ->assertForbidden();
    }

    public function test_json_search_requires_authentication_and_a_valid_stored_role(): void
    {
        $this->getJson(route('dashboard', ['search' => '1']))
            ->assertUnauthorized();

        $user = $this->user();

        DB::table('users')
            ->where('id', $user->id)
            ->update(['role' => '["administrateur"]']);

        $user->refresh();

        $this->actingAs($user, 'web')
            ->getJson(route('dashboard', ['search' => '1']))
            ->assertForbidden();

        Http::assertNothingSent();
    }

    public function test_json_search_returns_ignav_flights_without_private_information(): void
    {
        $user = $this->user();

        config([
            'mail.mailers.smtp.password' => 'NeverExposeSmtpFixture!2026',
        ]);

        $date = now()->format('Y-m-d');

        $this->fakeIgnav([
            $this->itinerary($date),
        ]);

        $response = $this->actingAs($user, 'web')
            ->getJson(route('dashboard', $this->searchParams($date)));

        $response->assertOk()
            ->assertJsonCount(1, 'flights')
            ->assertJsonPath('flights.0.number', 'AT 123')
            ->assertJsonPath('flights.0.origin', 'Casablanca Mohammed V')
            ->assertJsonPath('flights.0.destination', 'Madrid Barajas')
            ->assertJsonPath('flights.0.price', 769)
            ->assertJsonPath('flights.0.currency', 'MAD')
            ->assertJsonPath('date', $date)
            ->assertJsonMissingPath('demo')
            ->assertJsonMissingPath('announcements');

        $this->assertSame(
            ['flights', 'date'],
            array_keys($response->json())
        );

        foreach ([
            $user->email,
            $user->password,
            'NeverExposeAdminFixture!2026',
            'NeverExposeSmtpFixture!2026',
        ] as $privateValue) {
            $response->assertDontSee($privateValue, false);
        }

        $this->assertStringContainsString(
            'no-store',
            $response->headers->get('Cache-Control')
        );

        $this->assertStringContainsString(
            'private',
            $response->headers->get('Cache-Control')
        );

        Notification::assertNothingSent();
    }

    public function test_json_search_returns_no_results_when_ignav_returns_no_itineraries(): void
    {
        $this->actingAs($this->user(), 'web');

        $date = now()->format('Y-m-d');

        $this->fakeIgnav([]);

        $this->getJson(route('dashboard', $this->searchParams($date)))
            ->assertOk()
            ->assertExactJson([
                'flights' => [],
                'date' => $date,
            ]);
    }

    public function test_json_search_rejects_invalid_airport_codes_and_dates(): void
    {
        $this->actingAs($this->user(), 'web');

        $validParams = $this->searchParams(now()->format('Y-m-d'));

        $invalidQueries = [
            ['origin' => ['CMN']],
            ['destination' => ['MAD']],
            ['origin' => 'Unknown city'],
            ['destination' => 'Unknown city'],
            ['date' => ['2026-12-03']],
            ['date' => '2026-99-99'],
        ];

        foreach ($invalidQueries as $query) {
            $field = array_key_first($query);

            $this->getJson(route(
                'dashboard',
                array_merge($validParams, $query)
            ))
                ->assertUnprocessable()
                ->assertJsonValidationErrors($field);
        }

        Http::assertNothingSent();
    }

    public function test_ignav_failure_does_not_fall_back_to_fake_flights(): void
    {
        $this->actingAs($this->user(), 'web');

        Http::fake([
            'https://ignav.com/api/fares/one-way' => Http::response(
                ['message' => 'Service unavailable'],
                503
            ),
        ]);

        $this->getJson(route(
            'dashboard',
            $this->searchParams(now()->format('Y-m-d'))
        ))
            ->assertStatus(502)
            ->assertJsonStructure(['message'])
            ->assertJsonMissingPath('demo')
            ->assertJsonMissingPath('flights');
    }

    private function fakeIgnav(array $itineraries): void
    {
        Http::fake([
            'https://ignav.com/api/fares/one-way' => Http::response([
                'itineraries' => $itineraries,
            ]),
        ]);
    }

    private function itinerary(string $date): array
    {
        return [
            'ignav_id' => 'ignav-offer-123',
            'outbound' => [
                'duration_minutes' => 175,
                'segments' => [
                    [
                        'departure_time_local' => $date . 'T08:00:00',
                        'arrival_time_local' => $date . 'T10:55:00',
                        'marketing_carrier_code' => 'AT',
                        'flight_number' => '123',
                    ],
                ],
            ],
            'price' => [
                'amount' => 769,
                'currency' => 'MAD',
            ],
        ];
    }

    private function searchParams(string $date): array
    {
        return [
            'search' => '1',
            'origin' => 'CMN',
            'destination' => 'MAD',
            'origin_label' => 'Casablanca Mohammed V',
            'destination_label' => 'Madrid Barajas',
            'date' => $date,
        ];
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