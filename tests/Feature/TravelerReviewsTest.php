<?php

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Models\ReviewDestination;
use App\Models\TravelerReview;
use App\Models\User;
use App\Services\ReviewDestinationService;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class TravelerReviewsTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        config(['database.default' => 'sqlite', 'database.connections.sqlite' => [
            'driver' => 'sqlite', 'database' => ':memory:', 'prefix' => '', 'foreign_key_constraints' => true,
        ], 'cache.default' => 'array', 'session.driver' => 'array', 'mail.default' => 'array']);
        DB::purge('sqlite');
        $this->assertSame('', DB::connection()->select('PRAGMA database_list')[0]->file);
        $this->assertSame(0, Artisan::call('migrate', ['--force' => true]));
        $this->withoutVite();
        Storage::fake('local');
        Http::preventStrayRequests();
    }

    private function user(): User
    {
        return User::factory()->create(['role' => UserRole::Voyageur]);
    }

    public function test_confirmation_city_links_filter_only_the_requested_city(): void
    {
        $author = $this->user();
        $this->publish($author, $this->place('Casablanca', 'Maroc', 'MA', 'R:11'), 4, 'Une belle découverte de Casablanca.');
        $this->publish($author, $this->place('Paris', 'France', 'FR', 'R:22'), 5, 'Une belle découverte de Paris.');
        $this->actingAs($author)->get(route('reviews.index', ['city' => 'casablanca']))->assertOk()
            ->assertViewHas('count', 1)->assertSee('Une belle découverte de Casablanca.')->assertDontSee('Une belle découverte de Paris.');
        $this->get(route('reviews.index', ['city' => 'Paris']))->assertOk()
            ->assertViewHas('count', 1)->assertSee('Une belle découverte de Paris.')->assertDontSee('Une belle découverte de Casablanca.');
        Http::assertNothingSent();
        Http::fake(['*' => Http::response(['features' => []])]);
        $this->get(route('reviews.index', ['city' => 'Ville inconnue']))->assertOk()->assertViewHas('count', 0)
            ->assertDontSee('Une belle découverte de Paris.')->assertDontSee('Une belle découverte de Casablanca.');
    }

    public function test_review_management_is_limited_to_author_and_admin_and_updates_photos(): void
    {
        $owner = $this->user();
        $other = $this->user();
        $admin = User::factory()->create(['role' => UserRole::Administrateur]);
        $review = $this->publish($owner, $this->place(), 4);
        $review->image_paths = ['review-images/old.jpg'];
        $review->save();
        Storage::disk('local')->put('review-images/old.jpg', 'old');
        $data = ['rating' => 5, 'body' => 'Une expérience modifiée et très agréable.'];
        $this->actingAs($other)->put(route('reviews.update', $review), $data)->assertForbidden();
        $this->delete(route('reviews.destroy', $review))->assertForbidden();
        $this->assertSame(4, $review->fresh()->rating);
        Storage::disk('local')->assertExists('review-images/old.jpg');
        $this->actingAs($owner)->put(route('reviews.update', $review), $data + [
            'remove_images' => [0], 'images' => [UploadedFile::fake()->createWithContent('new.png', base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mP8/x8AAwMCAO+j7XQAAAAASUVORK5CYII='))],
        ])->assertRedirect();
        $review->refresh();
        $this->assertSame(5, $review->rating);
        $this->assertCount(1, $review->image_paths);
        Storage::disk('local')->assertMissing('review-images/old.jpg');
        Storage::disk('local')->assertExists($review->image_paths[0]);
        $this->actingAs($admin)->put(route('reviews.update', $review), ['rating' => 3, 'body' => 'Avis corrigé par un administrateur.'])->assertRedirect();
        $this->assertSame(3, $review->fresh()->rating);
        $paths = $review->fresh()->image_paths;
        $this->delete(route('reviews.destroy', $review))->assertRedirect();
        $this->assertDatabaseMissing('traveler_reviews', ['id' => $review->id]);
        Storage::disk('local')->assertMissing($paths);
        $own = $this->publish($owner, $this->place(), 4);
        $this->actingAs($owner)->delete(route('reviews.destroy', $own))->assertRedirect();
        $this->assertDatabaseMissing('traveler_reviews', ['id' => $own->id]);
    }

    public function test_review_update_validates_photo_limit_without_changing_existing_data(): void
    {
        $owner = $this->user();
        $review = $this->publish($owner, $this->place(), 4);
        $review->image_paths = array_map(fn ($i) => "review-images/$i.jpg", range(1, 5));
        $review->save();
        $this->actingAs($owner)->put(route('reviews.update', $review), [
            'rating' => 5, 'body' => 'Ce texte ne doit pas être enregistré.',
            'images' => [UploadedFile::fake()->createWithContent('extra.png', base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mP8/x8AAwMCAO+j7XQAAAAASUVORK5CYII='))],
        ])->assertSessionHasErrors('images');
        $this->assertSame(4, $review->fresh()->rating);
        $this->assertCount(5, $review->fresh()->image_paths);
    }

    public function test_dashboard_shows_two_latest_real_reviews_and_places_announcements_under_destination_photo(): void
    {
        $author = $this->user();
        $this->publish($author, $this->place('Ancienne ville', 'Maroc', 'MA', 'R:1'), 3, 'Cet ancien avis ne figure pas dans le tableau de bord.');
        $second = $this->publish($author, $this->place('Lisbonne', 'Portugal', 'PT', 'R:2'), 5, 'Les rues de Lisbonne et ses points de vue sont magnifiques.');
        $second->image_paths = ['review-images/lisbon.jpg'];
        $second->save();
        $this->publish($author, $this->place('Essaouira', 'Maroc', 'MA', 'R:3'), 4, '<script>alert(1)</script> Une belle balade sur le port.');
        $this->actingAs($author)->get(route('dashboard'))->assertOk()
            ->assertSee('La communauté en escale')->assertSee('Une escale à Lisbonne')->assertSee('Une escale à Essaouira')
            ->assertDontSee('Une escale à Ancienne ville')->assertSee(route('reviews.photo', [$second, 0]))
            ->assertDontSee('<script>alert(1)</script>', false)->assertSee('&lt;script&gt;', false)
            ->assertSeeInOrder(['data-destination-photo', 'announcements-heading'], false);
    }

    private function place(string $name = 'Essaouira', string $country = 'Maroc', string $code = 'MA', string $key = 'R:123', string $kind = 'city'): array
    {
        return ['external_key' => $key, 'name' => $name, 'country' => $country, 'country_code' => $code, 'kind' => $kind, 'latitude' => 31.51, 'longitude' => -9.77];
    }

    private function token(array $place): string
    {
        return app(ReviewDestinationService::class)->present($place)['token'];
    }

    private function publish(User $author, array $place, int $rating, string $body = 'Une expérience de voyage inoubliable.'): TravelerReview
    {
        $destination = ReviewDestination::firstOrCreate(['external_key' => $place['external_key']], $place);
        $review = new TravelerReview(['rating' => $rating, 'body' => $body]);
        $review->author()->associate($author);
        $review->destination()->associate($destination);
        $review->save();

        return $review;
    }

    public function test_reviews_and_geocoding_require_login(): void
    {
        $this->get(route('reviews.index'))->assertRedirect(route('login'));
        $this->getJson(route('reviews.search', ['q' => 'Tokyo']))->assertUnauthorized();
        $this->post(route('reviews.store'), [])->assertRedirect(route('login'));
        $this->get(route('reviews.photo', [1, 0]))->assertRedirect(route('login'));
        Http::assertNothingSent();
    }

    public function test_empty_page_and_navigation_work_without_geocoding_request(): void
    {
        $this->actingAs($this->user())->get(route('reviews.index'))->assertOk()->assertSee('Avis voyageurs')
            ->assertSee('data-reviews', false)->assertSee('strict-origin-when-cross-origin', false)
            ->assertSee('Recherchez d’abord')->assertViewHas('count', 0);
        Http::assertNothingSent();
    }

    public function test_worldwide_search_uses_provider_caches_results_and_issues_verified_tokens(): void
    {
        Http::fake(['photon.komoot.io/*' => Http::response(['features' => [[
            'geometry' => ['coordinates' => [139.76, 35.68]],
            'properties' => ['osm_id' => 999, 'osm_type' => 'R', 'name' => 'Tokyo', 'country' => 'Japon', 'countrycode' => 'jp', 'type' => 'city'],
        ]]], 200)]);
        $this->actingAs($this->user());
        $response = $this->getJson(route('reviews.search', ['q' => 'Tokyo']))->assertOk()->assertJsonPath('places.0.name', 'Tokyo')->assertJsonPath('places.0.country_code', 'JP');
        $place = app(ReviewDestinationService::class)->decode($response->json('places.0.token'));
        $this->assertEquals(139.76, $place['longitude']);
        $this->getJson(route('reviews.search', ['q' => 'Tokyo']))->assertOk();
        Http::assertSentCount(1);
        $this->assertDatabaseCount('review_destinations', 0);
    }

    public function test_map_click_uses_reverse_geocoding_and_validation_prevents_invalid_coordinates(): void
    {
        Http::fake(['photon.komoot.io/reverse*' => Http::response(['features' => [[
            'geometry' => ['coordinates' => [-9.77, 31.51]], 'properties' => ['osm_id' => 123, 'osm_type' => 'R', 'name' => 'Essaouira', 'country' => 'Maroc', 'type' => 'city'],
        ]]], 200)]);
        $this->actingAs($this->user())->getJson(route('reviews.search', ['lat' => 31.51, 'lon' => -9.77]))->assertOk()->assertJsonPath('places.0.name', 'Essaouira');
        $this->getJson(route('reviews.search', ['lat' => 100, 'lon' => 0]))->assertUnprocessable()->assertJsonValidationErrors('lat');
        Http::assertSentCount(1);
    }

    public function test_selection_filters_reviews_and_averages_only_selected_destination(): void
    {
        $user = $this->user();
        $one = $this->publish($user, $this->place(), 5, 'Excellent séjour à Essaouira.');
        $this->publish($user, $this->place(), 3);
        $this->publish($user, $this->place('Tokyo', 'Japon', 'JP', 'R:999'), 1, 'Une expérience différente à Tokyo.');
        $response = $this->actingAs($user)->get(route('reviews.index', ['destination' => $one->review_destination_id]));
        $response->assertOk()->assertViewHas('count', 2)->assertViewHas('average', 4.0)->assertSee('Excellent séjour')
            ->assertDontSee('Une expérience différente à Tokyo.');
        $this->getJson(route('reviews.index', ['place' => $this->token($this->place())]))->assertOk()->assertJsonPath('place.name', 'Essaouira')->assertJsonStructure(['html', 'place']);
    }

    public function test_country_selection_includes_its_cities_and_excludes_other_countries(): void
    {
        $user = $this->user();
        $this->publish($user, $this->place(), 5);
        $this->publish($user, $this->place('Rabat', 'Maroc', 'MA', 'R:456'), 3);
        $this->publish($user, $this->place('Tokyo', 'Japon', 'JP', 'R:999'), 1);
        $this->actingAs($user)->get(route('reviews.index', ['place' => $this->token($this->place('Maroc', 'Maroc', 'MA', 'R:MA', 'country'))]))
            ->assertOk()->assertViewHas('count', 2)->assertViewHas('average', 4.0);
    }

    public function test_publication_assigns_current_author_and_automatic_date_and_safely_renders_body(): void
    {
        $user = $this->user();
        $other = $this->user();
        $this->actingAs($user)->post(route('reviews.store'), ['place' => $this->token($this->place()), 'rating' => 5, 'body' => '<script>alert("hello")</script> Beau voyage.', 'author_id' => $other->id, 'created_at' => '2000-01-01'])
            ->assertRedirect()->assertSessionHasNoErrors();
        $review = TravelerReview::sole();
        $this->assertSame($user->id, $review->author_id);
        $this->assertTrue($review->created_at->isToday());
        $this->get(route('reviews.index'))->assertOk()->assertSee('&lt;script&gt;', false)->assertDontSee('<script>alert(', false);
    }

    public function test_five_real_photos_are_private_and_invalid_photos_or_six_files_are_rejected(): void
    {
        $user = $this->user();
        $data = ['place' => $this->token($this->place()), 'rating' => 4, 'body' => 'Très belle expérience de voyage.'];
        $image = fn () => UploadedFile::fake()->createWithContent('vacances.png', base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mP8/x8AAwMCAO+j7XQAAAAASUVORK5CYII='));
        $this->actingAs($user)->post(route('reviews.store'), $data + ['images' => array_map(fn () => $image(), range(1, 6))])->assertSessionHasErrors('images');
        $this->post(route('reviews.store'), $data + ['images' => [UploadedFile::fake()->create('script.svg', 2, 'image/svg+xml')]])->assertSessionHasErrors('images.0');
        $this->assertDatabaseCount('traveler_reviews', 0);
        $this->post(route('reviews.store'), $data + ['images' => array_map(fn () => $image(), range(1, 5))])->assertRedirect()->assertSessionHasNoErrors();
        $review = TravelerReview::sole();
        $this->assertCount(5, $review->image_paths);
        $this->get(route('reviews.index', ['destination' => $review->review_destination_id]))->assertOk()
            ->assertSee('rv-city-cover', false)->assertSee('data-night-tiles', false)
            ->assertSee('data-world-outline', false)->assertSee('Ajouter mon avis');
        foreach ($review->image_paths as $path) {
            Storage::disk('local')->assertExists($path);
        }
        $this->get(route('reviews.photo', [$review, 0]))->assertOk()->assertHeader('X-Content-Type-Options', 'nosniff');
        $this->get(route('reviews.photo', [$review, 5]))->assertNotFound();
        $this->app['auth']->forgetGuards();
        $this->get(route('reviews.photo', [$review, 0]))->assertRedirect(route('login'));
    }

    public function test_invalid_and_expired_places_and_ratings_cannot_create_reviews(): void
    {
        $this->actingAs($this->user());
        $valid = ['place' => $this->token($this->place()), 'rating' => 5, 'body' => 'Un voyage vraiment très agréable.'];
        $this->postJson(route('reviews.store'), array_replace($valid, ['place' => 'forged-token']))->assertUnprocessable()->assertJsonValidationErrors('place');
        $this->postJson(route('reviews.store'), array_replace($valid, ['rating' => 6]))->assertUnprocessable()->assertJsonValidationErrors('rating');
        $this->travel(8)->days();
        $this->postJson(route('reviews.store'), $valid)->assertUnprocessable()->assertJsonValidationErrors('place');
        $this->assertDatabaseCount('traveler_reviews', 0);
        $this->assertDatabaseCount('review_destinations', 0);
    }

    public function test_provider_failure_returns_recoverable_error_and_existing_reviews_still_load(): void
    {
        Http::fake(['photon.komoot.io/*' => Http::response([], 503)]);
        $user = $this->user();
        $review = $this->publish($user, $this->place(), 5);
        $this->actingAs($user)->getJson(route('reviews.search', ['q' => 'Tokyo']))->assertStatus(503)->assertJsonStructure(['message']);
        $this->get(route('reviews.index', ['destination' => $review->review_destination_id]))->assertOk()->assertSee('Essaouira');
    }

    public function test_map_click_reuses_existing_city_even_when_osm_returns_a_different_identifier(): void
    {
        $user = $this->user();
        $review = $this->publish($user, $this->place(), 5, 'Mon expérience et mes découvertes à Essaouira.');
        Http::fake(['photon.komoot.io/reverse*' => Http::response(['features' => [[
            'geometry' => ['coordinates' => [-9.76, 31.52]],
            'properties' => ['osm_id' => 45678, 'osm_type' => 'N', 'name' => 'Essaouira', 'country' => 'Maroc', 'countrycode' => 'MA', 'type' => 'city'],
        ]]], 200)]);
        $response = $this->actingAs($user)->getJson(route('reviews.search', ['lat' => 31.52, 'lon' => -9.76]))->assertOk();
        Http::assertSent(fn ($request) => str_contains($request->url(), 'layer=city') && str_contains($request->url(), 'radius=100'));
        $this->getJson(route('reviews.index', ['place' => $response->json('places.0.token')]))
            ->assertOk()->assertJsonPath('place.external_key', 'R:123');
        $this->get(route('reviews.index', ['place' => $response->json('places.0.token')]))
            ->assertOk()->assertViewHas('count', 1)->assertSee($review->body);
        $this->assertDatabaseCount('review_destinations', 1);
    }

    public function test_reverse_geocoding_does_not_select_a_street_or_a_shop_as_a_destination(): void
    {
        Http::fake(['photon.komoot.io/reverse*' => Http::response(['features' => [[
            'geometry' => ['coordinates' => [-9.76, 31.52]],
            'properties' => ['osm_id' => 12345, 'osm_type' => 'W', 'name' => 'Rue du port', 'type' => 'street'],
        ]]], 200)]);
        $this->actingAs($this->user())->getJson(route('reviews.search', ['lat' => 31.52, 'lon' => -9.76]))->assertOk()->assertJsonCount(0, 'places');
    }

    public function test_selected_city_renders_experiences_and_photo_composer_inside_the_map_panel(): void
    {
        $user = $this->user();
        $review = $this->publish($user, $this->place(), 4);
        $this->actingAs($user)->get(route('reviews.index', ['destination' => $review->review_destination_id]))
            ->assertOk()->assertSee('rv-immersive rv-panel-open', false)->assertSee('data-destination-panel', false)
            ->assertSee('data-review-tab="experiences"', false)->assertSee('data-review-tab="compose"', false)
            ->assertSee('data-review-photo-dialog', false)->assertSee('data-upload-preview', false)
            ->assertSee('name="images[]"', false)->assertSee('Publier mon avis');
    }
}
