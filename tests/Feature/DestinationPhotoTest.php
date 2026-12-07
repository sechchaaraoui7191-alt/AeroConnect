<?php

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Models\User;
use App\Services\DestinationPhotoService;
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
            'cache.default' => 'array', 'session.driver' => 'array', 'mail.default' => 'array',
        ]);
        DB::purge('sqlite');
        $this->assertSame(':memory:', DB::connection()->getConfig('database'));
        $this->assertSame('', DB::connection()->select('PRAGMA database_list')[0]->file);
        $this->assertSame(0, Artisan::call('migrate', ['--force' => true]));
        $this->withoutVite();
        Notification::fake();
        Http::preventStrayRequests();
    }

    public function test_photos_are_discovered_by_location_without_a_file_mapping_or_visible_urls(): void
    {
        $this->fakeSearch([$this->candidate()]);
        $user = $this->user();
        $response = $this->actingAs($user)->getJson($this->url());
        $response->assertOk()->assertJsonPath('city', 'Paris')
            ->assertJsonPath('photo.author', 'Jane & Doe')
            ->assertJsonPath('photo.width', 3600)
            ->assertJsonPath('photo.height', 2400)
            ->assertJsonPath('photo.license', 'CC BY-SA 4.0')
            ->assertDontSee($user->email, false)
            ->assertDontSee($user->password, false);
        $this->assertStringContainsString('no-store', $response->headers->get('Cache-Control'));
        Http::assertSentCount(3);
        $requests = Http::recorded()->pluck(0);
        parse_str(parse_url($requests[0]->url(), PHP_URL_QUERY), $article);
        $this->assertSame('Paris', $article['titles']);
        $this->assertStringContainsString('coordinates', $article['prop']);
        parse_str(parse_url($requests[1]->url(), PHP_URL_QUERY), $search);
        $this->assertStringContainsString('nearcoord:12km,48.8566,2.3522', $search['gsrsearch']);
        $this->assertSame('1600', $search['iiurlwidth']);
        $this->assertArrayNotHasKey('titles', $search);
        foreach ($requests as $request) $this->assertFalse($request->hasHeader('Authorization'));
        Notification::assertNothingSent();
    }

    public function test_metadata_is_shared_and_cached_for_seven_days_without_resetting_login_limits(): void
    {
        $this->fakeSearch([$this->candidate()]);
        Cache::put('login-code:cooldown:fixture', 1, 300);
        $this->actingAs($this->user())->getJson($this->url())->assertOk();
        $this->actingAs($this->user('fati@example.test'))->getJson($this->url())->assertOk();
        Http::assertSentCount(3);
        $this->assertSame(1, Cache::get('login-code:cooldown:fixture'));
        $this->travel(6)->days();
        $this->getJson($this->url())->assertOk();
        Http::assertSentCount(3);
        $this->travel(2)->days();
        $this->getJson($this->url())->assertOk();
        Http::assertSentCount(6);
    }

    #[DataProvider('unsuitablePhotos')]
    public function test_non_photos_and_unsuitable_images_are_skipped(string $case): void
    {
        $bad = $this->candidate('Bad.jpg');
        switch ($case) {
            case 'map': $bad['title'] = 'File:Map of Paris.jpg'; break;
            case 'collage': $bad['title'] = 'File:Paris montage.jpg'; break;
            case 'portrait': $bad['imageinfo'][0]['width'] = 1700; $bad['imageinfo'][0]['height'] = 3000; break;
            case 'small': $bad['imageinfo'][0]['width'] = 1000; break;
            case 'svg': $bad['imageinfo'][0]['mime'] = 'image/svg+xml'; break;
            case 'night': $bad['title'] = 'File:Paris at night.jpg'; break;
            case 'drawing': $bad['title'] = 'File:Painting of Paris.jpg'; break;
            case 'livestock': $bad['title'] = 'File:Sheep in Paris street.jpg'; break;
            case 'monochrome': $bad['imageinfo'][0]['extmetadata']['ImageDescription']['value'] = 'Black and white photograph of Paris'; break;
            case 'unsafe_host': $bad['imageinfo'][0]['thumburl'] = 'https://upload.wikimedia.org.evil.test/photo.jpg'; break;
            case 'missing_credit': unset($bad['imageinfo'][0]['extmetadata']['Artist']); break;
            case 'restricted_license': $bad['imageinfo'][0]['extmetadata']['LicenseShortName']['value'] = 'CC BY-NC 4.0'; break;
        }
        $good = $this->candidate('Good.jpg');
        $this->fakeSearch([$bad, $good]);
        $this->actingAs($this->user())->getJson($this->url())
            ->assertOk()->assertJsonPath('photo.source_url', 'https://commons.wikimedia.org/wiki/File:Good.jpg');
    }

    public static function unsuitablePhotos(): array
    {
        $cases = ['map', 'collage', 'portrait', 'small', 'svg', 'night', 'drawing', 'livestock', 'monochrome', 'unsafe_host', 'missing_credit', 'restricted_license'];
        return array_combine($cases, array_map(fn ($case) => [$case], $cases));
    }

    public function test_selection_ranks_usable_photos_instead_of_taking_the_first_result(): void
    {
        $first = $this->candidate('Street.jpg');
        $best = $this->candidate('Paris skyline panorama.jpg');
        $best['imageinfo'][0]['extmetadata']['Assessments']['value'] = 'quality|featured';
        $this->fakeSearch([$first, $best]);
        $this->actingAs($this->user())->getJson($this->url())
            ->assertOk()->assertJsonPath('photo.source_url', 'https://commons.wikimedia.org/wiki/File:Paris_skyline_panorama.jpg');
    }

    public function test_fallback_remains_in_the_same_city_instead_of_using_an_ambiguous_name(): void
    {
        Http::fake([
            'https://fr.wikipedia.org/w/api.php*' => Http::response($this->article()),
            'https://commons.wikimedia.org/w/api.php*' => Http::sequence()
                ->push(['query' => ['pages' => []]])
                ->push(['query' => ['pages' => [$this->candidate()]]]),
        ]);
        $this->actingAs($this->user())->getJson($this->url())->assertOk()->assertJsonPath('photo.author', 'Jane & Doe');
        Http::assertSentCount(3);
        foreach (array_slice(Http::recorded()->pluck(0)->all(), 1) as $request) {
            parse_str(parse_url($request->url(), PHP_URL_QUERY), $parameters);
            $this->assertStringContainsString('nearcoord:12km,48.8566,2.3522', $parameters['gsrsearch']);
        }
    }

    public function test_a_new_city_uses_the_same_discovery_without_manual_photo_configuration(): void
    {
        $article = $this->article();
        $article['query']['pages'][0]['pageprops']['wikibase_item'] = 'Q1490';
        $article['query']['pages'][0]['coordinates'][0] = ['lat' => 35.6762, 'lon' => 139.6503];
        $this->fakeSearch([$this->candidate('Tokyo skyline.jpg')], $article);
        $photo = app(DestinationPhotoService::class)->forCity('Tokyo');
        $this->assertSame('Vue de Tokyo', $photo['alt']);
        $this->assertStringContainsString('Tokyo_skyline', $photo['source_url']);
        Http::assertSentCount(3);
    }

    public function test_disambiguation_pages_are_not_used_for_destination_photos(): void
    {
        $article = $this->article();
        $article['query']['pages'][0]['pageprops']['disambiguation'] = '';
        $this->fakeSearch([$this->candidate()], $article);
        $this->actingAs($this->user())->getJson($this->url())->assertExactJson(['city' => 'Paris', 'photo' => null]);
        Http::assertSentCount(1);
    }

    public function test_entity_matching_is_used_when_a_city_has_no_coordinates(): void
    {
        $article = $this->article();
        unset($article['query']['pages'][0]['coordinates']);
        $this->fakeSearch([$this->candidate()], $article);
        $this->actingAs($this->user())->getJson($this->url())->assertJsonPath('photo.author', 'Jane & Doe');
        parse_str(parse_url(Http::recorded()[1][0]->url(), PHP_URL_QUERY), $parameters);
        $this->assertStringContainsString('haswbstatement:P180=Q90', $parameters['gsrsearch']);
    }

    public function test_failure_is_cached_briefly_and_does_not_break_the_dashboard(): void
    {
        Http::fake(['*' => Http::response([], 503)]);
        $this->actingAs($this->user())->getJson($this->url())->assertExactJson(['city' => 'Paris', 'photo' => null]);
        $this->getJson($this->url())->assertOk();
        Http::assertSentCount(1);
        $this->travel(301)->seconds();
        $this->getJson($this->url())->assertOk();
        Http::assertSentCount(2);
    }

    public function test_legacy_manual_photo_configuration_is_not_used(): void
    {
        config(['destination_photos.photos.Paris' => ['url' => '/images/manual.jpg']]);
        $this->fakeSearch([$this->candidate()]);
        $this->actingAs($this->user())->getJson($this->url())
            ->assertOk()->assertJsonPath('photo.author', 'Jane & Doe');
        Http::assertSentCount(3);
    }

    public function test_authentication_and_destination_validation_still_protect_the_endpoint(): void
    {
        Http::fake();
        $this->getJson($this->url())->assertUnauthorized();
        $user = $this->user();
        $this->actingAs($user)->getJson(route('destinations.photo', ['destination' => ['Paris']]))->assertUnprocessable();
        $this->getJson(route('destinations.photo', ['destination' => 'Unknown city']))
           ->assertOk()
           ->assertJsonPath('city', 'Unknown city')
           ->assertJsonPath('photo', null);

        DB::table('users')->where('id', $user->id)->update(['role' => 'unknown']);
        $user->refresh();

        $this->getJson($this->url())->assertForbidden();

        Http::assertSentCount(1);
     }

    public function test_restored_photo_markup_never_prints_a_raw_photo_url(): void
    {
        Http::fake();
        $this->actingAs($this->user())->get(route('dashboard'))->assertOk()
            ->assertSee('data-destination-photo', false)
            ->assertSee('data-photo-image', false)
            ->assertDontSee('upload.wikimedia.org', false)
            ->assertDontSee('unsplash.com', false);
        Http::assertNothingSent();
    }

    private function article(): array
    {
        return ['query' => ['pages' => [[
            'title' => 'Paris', 'pageprops' => ['wikibase_item' => 'Q90'],
            'coordinates' => [['lat' => 48.8566, 'lon' => 2.3522]],
        ]]]];
    }

    private function candidate(string $file = 'Paris panorama.jpg'): array
    {
        return ['title' => 'File:'.$file, 'imageinfo' => [[
            'width' => 3600, 'height' => 2400, 'mime' => 'image/jpeg',
            'thumburl' => 'https://thumb.wikimedia.org/wikipedia/commons/test/1600px-'.str_replace(' ', '_', $file),
            'descriptionurl' => 'https://commons.wikimedia.org/wiki/File:'.str_replace(' ', '_', $file),
            'extmetadata' => [
                'Artist' => ['value' => '<a href="https://example.test">Jane &amp; Doe</a> https://example.test/profile'],
                'LicenseShortName' => ['value' => 'CC BY-SA 4.0'],
                'LicenseUrl' => ['value' => 'https://creativecommons.org/licenses/by-sa/4.0/'],
                'ImageDescription' => ['value' => 'City buildings in daylight under a blue sky.'],
                'Assessments' => ['value' => ''],
            ],
        ]]];
    }

    private function fakeSearch(array $pages, ?array $article = null): void
    {
        Http::fake([
            'https://fr.wikipedia.org/w/api.php*' => Http::response($article ?? $this->article()),
            'https://commons.wikimedia.org/w/api.php*' => Http::response(['query' => ['pages' => $pages]]),
        ]);
    }

    private function url(): string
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
