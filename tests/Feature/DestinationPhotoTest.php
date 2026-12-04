<?php

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Notification;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class DestinationPhotoTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        config([
            'database.default' => 'sqlite',
            'database.connections.sqlite' => [
                'driver' => 'sqlite', 'database' => ':memory:', 'prefix' => '', 'foreign_key_constraints' => true,
            ],
            'cache.default' => 'array',
            'session.driver' => 'array',
            'mail.default' => 'array',
            'auth.admin_registration_code' => 'NeverExposeAdminFixture!2026',
            'destination_photos.files' => ['Madrid' => 'Madrid ciudad.jpg'],
            'destination_photos.photos' => [],
        ]);
        DB::purge('sqlite');
        $this->assertSame(':memory:', DB::connection()->getConfig('database'));
        $databases = DB::connection()->select('PRAGMA database_list');
        $this->assertCount(1, $databases);
        $this->assertSame('', $databases[0]->file);
        $this->assertSame(0, Artisan::call('migrate', ['--force' => true]));

        $this->withoutVite();
        Notification::fake();
        Http::preventStrayRequests();
    }

    public function test_public_photo_credits_are_sanitized_and_cached_across_accounts_for_seven_days(): void
    {
        $this->fakePhoto();
        $user = $this->user();
        $response = $this->actingAs($user, 'web')->getJson($this->photoUrl());
        $response->assertOk()->assertExactJson([
            'city' => 'Paris',
            'photo' => [
                'url' => 'https://upload.wikimedia.org/wikipedia/commons/thumb/a/a1/Paris.jpg/960px-Paris.jpg',
                'alt' => 'Vue de Paris',
                'author' => 'Jane & Doe — Travail personnel',
                'license' => 'CC BY-SA 4.0',
                'license_url' => 'https://creativecommons.org/licenses/by-sa/4.0/',
                'source_url' => 'https://commons.wikimedia.org/wiki/File:Paris.jpg',
            ],
        ])->assertDontSee($user->email, false)
            ->assertDontSee($user->password, false)
            ->assertDontSee('NeverExposeAdminFixture!2026', false);
        $this->assertStringContainsString('no-store', $response->headers->get('Cache-Control'));
        $this->assertStringContainsString('private', $response->headers->get('Cache-Control'));
        Http::assertSentCount(2);

        $this->actingAs($this->user('fati@example.test'), 'web')->getJson($this->photoUrl())
            ->assertExactJson($response->json());
        $this->travel(6)->days();
        $this->getJson($this->photoUrl())->assertExactJson($response->json());
        Http::assertSentCount(2);
        $this->travel(2)->days();
        $this->getJson($this->photoUrl())->assertExactJson($response->json());
        Http::assertSentCount(4);

        $requests = Http::recorded()->pluck(0);
        foreach ($requests as $request) {
            $this->assertFalse($request->hasHeader('Authorization'));
            $this->assertStringContainsString('AeroConnect/1.0', implode(' ', $request->header('User-Agent')));
        }
        parse_str(parse_url($requests[0]->url(), PHP_URL_QUERY), $pageImages);
        $this->assertSame('Paris', $pageImages['titles']);
        $this->assertSame('free', $pageImages['pilicense']);
        $this->assertSame('960', $pageImages['pithumbsize']);
        parse_str(parse_url($requests[1]->url(), PHP_URL_QUERY), $imageInfo);
        $this->assertSame('File:Paris.jpg', $imageInfo['titles']);
        $this->assertStringContainsString('Attribution', $imageInfo['iiextmetadatafilter']);
        Notification::assertNothingSent();
    }

    public function test_custom_attribution_takes_precedence_over_artist_and_credit(): void
    {
        $info = $this->imageInfo();
        $info['extmetadata']['Attribution']['value'] = '<span>Crédit personnalisé &amp; collectif</span>';
        $this->fakePhoto($info);

        $this->actingAs($this->user(), 'web')->getJson($this->photoUrl())
            ->assertOk()->assertJsonPath('photo.author', 'Crédit personnalisé & collectif');
    }

    public function test_trusted_pageimages_thumbnail_is_used_when_commons_has_no_thumbnail(): void
    {
        $info = $this->imageInfo();
        unset($info['thumburl']);
        $this->fakePhoto($info);

        $this->actingAs($this->user(), 'web')->getJson($this->photoUrl())
            ->assertOk()->assertJsonPath('photo.url', 'https://thumb.wikimedia.org/wikipedia/commons/thumb/a/a1/Paris.jpg/960px-Paris.jpg');
    }

    public function test_an_old_creative_commons_license_link_is_upgraded_to_https(): void
    {
        $info = $this->imageInfo();
        $info['extmetadata']['LicenseShortName']['value'] = 'CC0';
        $info['extmetadata']['LicenseUrl']['value'] = 'http://creativecommons.org/publicdomain/zero/1.0/deed.en';
        $this->fakePhoto($info);

        $this->actingAs($this->user(), 'web')->getJson($this->photoUrl())
            ->assertOk()->assertJsonPath('photo.license_url', 'https://creativecommons.org/publicdomain/zero/1.0/deed.en');
    }

    public function test_madrid_uses_the_verified_city_photo_instead_of_the_wikipedia_flag(): void
    {
        $info = $this->imageInfo();
        $info['thumburl'] = 'https://thumb.wikimedia.org/wikipedia/commons/thumb/a/a1/Madrid_ciudad.jpg/960px-Madrid_ciudad.jpg';
        $info['descriptionurl'] = 'https://commons.wikimedia.org/wiki/File:Madrid_ciudad.jpg';
        $info['extmetadata']['Artist']['value'] = 'Photocommons';
        unset($info['extmetadata']['Credit']);
        Http::fake([
            'https://commons.wikimedia.org/w/api.php*' => Http::response([
                'query' => ['pages' => [['imageinfo' => [$info]]]],
            ]),
        ]);

        $this->actingAs($this->user(), 'web')->getJson(route('destinations.photo', ['destination' => 'Madrid']))
            ->assertOk()->assertJsonPath('city', 'Madrid')
            ->assertJsonPath('photo.author', 'Photocommons')
            ->assertJsonPath('photo.source_url', 'https://commons.wikimedia.org/wiki/File:Madrid_ciudad.jpg');
        Http::assertSentCount(1);
        parse_str(parse_url(Http::recorded()[0][0]->url(), PHP_URL_QUERY), $parameters);
        $this->assertSame('File:Madrid ciudad.jpg', $parameters['titles']);
    }

    public function test_a_new_curated_filename_refreshes_only_the_photo_cache(): void
    {
        config(['destination_photos.files' => ['Paris' => 'Paris monument A.jpg']]);
        Cache::put('login-code:cooldown:fixture', 1, 60);
        Http::fake([
            'https://commons.wikimedia.org/w/api.php*' => function ($request) {
                parse_str(parse_url($request->url(), PHP_URL_QUERY), $parameters);
                $info = $this->imageInfo();
                $info['extmetadata']['Artist']['value'] = $parameters['titles'] === 'File:Paris monument A.jpg'
                    ? 'Photographe A' : 'Photographe B';
                unset($info['extmetadata']['Credit']);

                return Http::response([
                    'query' => [
                        'pages' => [
                            ['imageinfo' => [$info]],
                        ],
                    ],
                ]);
            },
        ]);

        $this->actingAs($this->user(), 'web')->getJson($this->photoUrl())
            ->assertOk()->assertJsonPath('photo.author', 'Photographe A');
        $this->getJson($this->photoUrl())->assertJsonPath('photo.author', 'Photographe A');
        Http::assertSentCount(1);

        config(['destination_photos.files' => ['Paris' => 'Paris monument B.jpg']]);
        $this->getJson($this->photoUrl())->assertOk()->assertJsonPath('photo.author', 'Photographe B');
        Http::assertSentCount(2);
        $this->assertSame(1, Cache::get('login-code:cooldown:fixture'));
    }

    public function test_a_configured_local_photo_returns_its_credits_without_any_upstream_call(): void
    {
        $photo = [
            'url' => '/images/destinations/casablanca.jpg',
            'alt' => 'Mosquée Hassan II à Casablanca, au bord de l’océan.',
            'author' => 'Eka Maitri Viryani',
            'license' => 'Licence Unsplash',
            'license_url' => 'https://unsplash.com/license',
            'source_url' => 'https://unsplash.com/photos/qL3_NSPo9o8',
            'provider' => 'Unsplash',
        ];
        config(['destination_photos.photos' => ['Casablanca' => $photo]]);
        Http::fake();

        $this->actingAs($this->user(), 'web')->getJson(route('destinations.photo', ['destination' => 'Casablanca']))
            ->assertOk()->assertExactJson(['city' => 'Casablanca', 'photo' => $photo]);
        Http::assertNothingSent();
    }

    public function test_an_upstream_failure_returns_null_and_is_cached_only_for_five_minutes(): void
    {
        Http::fake(['https://fr.wikipedia.org/w/api.php*' => Http::response([], 503)]);
        $this->actingAs($this->user(), 'web');
        $this->getJson($this->photoUrl())->assertOk()->assertExactJson(['city' => 'Paris', 'photo' => null]);
        $this->getJson($this->photoUrl())->assertExactJson(['city' => 'Paris', 'photo' => null]);
        Http::assertSentCount(1);
        $this->travel(4)->minutes();
        $this->getJson($this->photoUrl())->assertExactJson(['city' => 'Paris', 'photo' => null]);
        Http::assertSentCount(1);
        $this->travel(61)->seconds();
        $this->getJson($this->photoUrl())->assertExactJson(['city' => 'Paris', 'photo' => null]);
        Http::assertSentCount(2);
    }

    public function test_a_connection_failure_does_not_break_the_dashboard_photo_endpoint(): void
    {
        Http::fake(static function () {
            throw new ConnectionException('Simulated upstream timeout.');
        });

        $this->actingAs($this->user(), 'web')->getJson($this->photoUrl())
            ->assertOk()->assertExactJson(['city' => 'Paris', 'photo' => null]);
    }

    #[DataProvider('unusablePhotos')]
    public function test_unsafe_or_unattributed_photos_are_not_published(string $case): void
    {
        $info = $this->imageInfo();
        switch ($case) {
            case 'missing_license':
                unset($info['extmetadata']['LicenseShortName']);
                break;
            case 'missing_author':
                unset($info['extmetadata']['Artist'], $info['extmetadata']['Credit']);
                break;
            case 'unsafe_image_host':
                $info['thumburl'] = 'https://upload.wikimedia.org.evil.test/photo.jpg';
                break;
            case 'image_http':
                $info['thumburl'] = 'http://upload.wikimedia.org/photo.jpg';
                break;
            case 'unsafe_source':
                $info['descriptionurl'] = 'https://commons.wikimedia.org.evil.test/wiki/File:Paris.jpg';
                break;
            case 'unsafe_license_url':
                $info['extmetadata']['LicenseUrl']['value'] = 'javascript:alert(1)';
                break;
            case 'unsupported_license':
                $info['extmetadata']['LicenseShortName']['value'] = 'CC BY-NC 4.0';
                break;
            case 'svg_not_photo':
                $info['mime'] = 'image/svg+xml';
                break;
        }
        $this->fakePhoto($info);

        $this->actingAs($this->user(), 'web')->getJson($this->photoUrl())
            ->assertOk()->assertExactJson(['city' => 'Paris', 'photo' => null]);
    }

    public static function unusablePhotos(): array
    {
        $cases = ['missing_license', 'missing_author', 'unsafe_image_host', 'image_http', 'unsafe_source', 'unsafe_license_url', 'unsupported_license', 'svg_not_photo'];

        return array_combine(
            $cases,
            array_map(static fn (string $case): array => [$case], $cases),
        );
    }

    public function test_invalid_destinations_do_not_trigger_any_upstream_request(): void
    {
        Http::fake();
        $this->actingAs($this->user(), 'web');
        foreach ([[], ['destination' => ['Paris']], ['destination' => 'Unknown city']] as $query) {
            $this->getJson(route('destinations.photo', $query))
                ->assertUnprocessable()->assertJsonValidationErrors('destination');
        }
        Http::assertNothingSent();
    }

    public function test_guests_and_invalid_roles_cannot_trigger_upstream_requests(): void
    {
        Http::fake();
        $this->getJson($this->photoUrl())->assertUnauthorized();
        $user = $this->user();
        DB::table('users')->where('id', $user->id)->update(['role' => 'unknown']);
        $user->refresh();
        $this->actingAs($user, 'web')->getJson($this->photoUrl())->assertForbidden();
        Http::assertNothingSent();
    }

    private function fakePhoto(?array $info = null): void
    {
        Http::fake([
            'https://fr.wikipedia.org/w/api.php*' => Http::response([
                'query' => ['pages' => [[
                    'pageimage' => 'Paris.jpg',
                    'thumbnail' => ['source' => 'https://thumb.wikimedia.org/wikipedia/commons/thumb/a/a1/Paris.jpg/960px-Paris.jpg'],
                ]]],
            ]),
            'https://commons.wikimedia.org/w/api.php*' => Http::response([
                'query' => [
                    'pages' => [
                        ['imageinfo' => [$info ?? $this->imageInfo()]],
                    ],
                ],
            ]),
        ]);
    }

    private function imageInfo(): array
    {
        return [
            'thumburl' => 'https://upload.wikimedia.org/wikipedia/commons/thumb/a/a1/Paris.jpg/960px-Paris.jpg',
            'descriptionurl' => 'https://commons.wikimedia.org/wiki/File:Paris.jpg',
            'mime' => 'image/jpeg',
            'extmetadata' => [
                'Artist' => ['value' => '<a href="https://example.test/artist">Jane &amp; Doe</a>'],
                'Credit' => ['value' => '<span>Travail personnel</span>'],
                'LicenseShortName' => ['value' => 'CC BY-SA 4.0'],
                'LicenseUrl' => ['value' => 'https://creativecommons.org/licenses/by-sa/4.0/'],
                'AttributionRequired' => ['value' => 'true'],
            ],
        ];
    }

    private function photoUrl(): string
    {
        return route('destinations.photo', ['destination' => 'Paris']);
    }

    private function user(string $email = 'souad@example.test'): User
    {
        return User::create([
            'name' => 'Souad', 'email' => $email, 'password' => 'Voyageur!2026', 'role' => UserRole::Voyageur,
        ]);
    }
}
