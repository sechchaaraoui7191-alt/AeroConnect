<?php

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Models\Post;
use App\Models\PostComment;
use App\Models\User;
use Illuminate\Http\Testing\File;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class PostsTest extends TestCase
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
        Http::preventStrayRequests();
        Storage::fake('local');
    }

    public function test_every_community_action_requires_a_login(): void
    {
        $author = $this->user();
        $post = $this->postBy($author);
        $comment = $post->comments()->make(['body' => 'Bonjour']);
        $comment->author()->associate($author);
        $comment->save();
        foreach (['posts.index', 'posts.create'] as $route) {
            $this->get(route($route))->assertRedirect(route('login'));
        }
        foreach (['posts.show', 'posts.edit', 'posts.confirm-delete', 'posts.image'] as $route) {
            $this->get(route($route, $post))->assertRedirect(route('login'));
        }
        $this->post(route('posts.store'), ['body' => 'Intrusion'] + $this->itemData())->assertRedirect(route('login'));
        $this->put(route('posts.update', $post), ['body' => 'Intrusion'] + $this->itemData())->assertRedirect(route('login'));
        $this->delete(route('posts.destroy', $post))->assertRedirect(route('login'));
        $this->post(route('posts.like', $post))->assertRedirect(route('login'));
        $this->delete(route('posts.unlike', $post))->assertRedirect(route('login'));
        $this->post(route('posts.comments.store', $post), ['body' => 'Intrusion'])->assertRedirect(route('login'));
        foreach (['posts.comments.edit', 'posts.comments.confirm-delete'] as $route) {
            $this->get(route($route, $comment))->assertRedirect(route('login'));
        }
        $this->put(route('posts.comments.update', $comment), ['body' => 'Intrusion'])->assertRedirect(route('login'));
        $this->delete(route('posts.comments.destroy', $comment))->assertRedirect(route('login'));
        $this->assertDatabaseHas('posts', ['id' => $post->id, 'body' => 'Un conseil de voyage.']);
    }

    public function test_feed_empty_state_and_post_creation_work_with_real_author_and_escaped_text(): void
    {
        $user = $this->user();
        $other = $this->user();
        $this->actingAs($user)->get(route('posts.index'))->assertOk()->assertSee('Aucun signalement pour le moment.');
        $this->get(route('posts.create'))->assertOk()->assertSee('Publier mon post');
        $this->post(route('posts.store'), [
            'title' => '</title><script>alert(1)</script>', 'body' => '<img src=x onerror=alert(1)>',
            'author_id' => $other->id, 'image_path' => 'injected.php',
        ] + $this->itemData())->assertRedirect();
        $post = Post::firstOrFail();
        $this->assertSame($user->id, $post->author_id);
        $this->assertNull($post->image_path);
        $this->get(route('posts.show', $post))->assertOk()->assertSee('&lt;script&gt;', false)->assertDontSee('<script>alert(1)</script>', false)->assertDontSee('<img src=x', false);
        $this->get(route('posts.index'))->assertOk()->assertSee($user->name)->assertDontSee('ps-sidebar', false)->assertDontSee('ps-hero', false);
    }

    public function test_post_permissions_and_confirmation_preserve_other_authors(): void
    {
        $author = $this->user();
        $other = $this->user();
        $admin = $this->user(UserRole::Administrateur);
        $post = $this->postBy($author);
        $this->actingAs($other)->get(route('posts.edit', $post))->assertForbidden();
        $this->put(route('posts.update', $post), ['body' => 'Intrusion'] + $this->itemData())->assertForbidden();
        $this->get(route('posts.confirm-delete', $post))->assertForbidden();
        $this->delete(route('posts.destroy', $post))->assertForbidden();
        $this->actingAs($author)->get(route('posts.edit', $post))->assertOk();
        $this->put(route('posts.update', $post), ['body' => 'Texte modifié', 'author_id' => $other->id] + $this->itemData())->assertRedirect(route('posts.show', $post));
        $this->assertSame($author->id, $post->fresh()->author_id);
        $this->get(route('posts.confirm-delete', $post))->assertOk()->assertSee('Confirmer la suppression');
        $this->assertDatabaseCount('posts', 1);
        $this->actingAs($admin)->get(route('posts.edit', $post))->assertOk();
        $this->put(route('posts.update', $post), ['body' => 'Modération'] + $this->itemData())->assertRedirect();
        $this->assertSame($author->id, $post->fresh()->author_id);
        $this->delete(route('posts.destroy', $post))->assertRedirect(route('posts.index'));
        $this->assertDatabaseCount('posts', 0);
    }

    public function test_likes_are_idempotent_and_an_unlike_never_removes_another_users_like(): void
    {
        $first = $this->user();
        $second = $this->user();
        $post = $this->postBy($first);
        $this->actingAs($first)->post(route('posts.like', $post))->assertRedirect();
        $this->post(route('posts.like', $post))->assertRedirect();
        $this->assertDatabaseCount('post_likes', 1);
        $this->actingAs($second)->post(route('posts.like', $post), ['user_id' => $first->id])->assertRedirect();
        $this->assertDatabaseCount('post_likes', 2);
        $this->delete(route('posts.unlike', $post), ['user_id' => $first->id])->assertRedirect();
        $this->delete(route('posts.unlike', $post))->assertRedirect();
        $this->assertDatabaseHas('post_likes', ['post_id' => $post->id, 'user_id' => $first->id]);
        $this->assertDatabaseCount('post_likes', 1);
        $this->get(route('posts.show', $post))->assertOk()->assertSee('J’aime')->assertSee('ps-post-window', false);
        $this->actingAs($first)->get(route('posts.show', $post))->assertOk()->assertSee('Retirer mon like');
        $this->post(route('posts.like', $post), ['context' => 'feed', 'page' => 2, 'mine' => 1])->assertRedirect(route('posts.index', ['page' => 2, 'mine' => 1]).'#post-'.$post->id);
    }

    public function test_comment_creation_editing_moderation_and_deletion_are_authorized(): void
    {
        $author = $this->user();
        $other = $this->user();
        $admin = $this->user(UserRole::Administrateur);
        $post = $this->postBy($other);
        $this->actingAs($author)->post(route('posts.comments.store', $post), ['body' => '<script>test</script>', 'author_id' => $other->id, 'post_id' => 900])->assertRedirect();
        $comment = PostComment::firstOrFail();
        $this->assertSame($author->id, $comment->author_id);
        $this->assertSame($post->id, $comment->post_id);
        $this->get(route('posts.show', $post))->assertOk()->assertSee('&lt;script&gt;test&lt;/script&gt;', false)->assertDontSee('<script>test</script>', false);
        $this->actingAs($other)->get(route('posts.comments.edit', $comment))->assertForbidden();
        $this->put(route('posts.comments.update', $comment), ['body' => 'Intrusion'])->assertForbidden();
        $this->get(route('posts.comments.confirm-delete', $comment))->assertForbidden();
        $this->delete(route('posts.comments.destroy', $comment))->assertForbidden();
        $this->actingAs($author)->get(route('posts.comments.edit', $comment))->assertOk();
        $this->put(route('posts.comments.update', $comment), ['body' => 'Merci pour le conseil.', 'author_id' => $admin->id])->assertRedirect();
        $this->assertSame($author->id, $comment->fresh()->author_id);
        $this->get(route('posts.comments.confirm-delete', $comment))->assertOk();
        $this->assertDatabaseCount('post_comments', 1);
        $this->actingAs($admin)->put(route('posts.comments.update', $comment), ['body' => 'Commentaire modéré.'])->assertRedirect();
        $this->delete(route('posts.comments.destroy', $comment))->assertRedirect();
        $this->assertDatabaseCount('post_comments', 0);
    }

    public function test_invalid_fields_invalid_images_and_blank_comments_are_rejected(): void
    {
        $this->actingAs($user = $this->user());
        $this->post(route('posts.store'), ['body' => ' ', 'title' => str_repeat('t', 151)] + $this->itemData())->assertSessionHasErrors(['body', 'title']);
        $this->post(route('posts.store'), ['body' => str_repeat('t', 5001)] + $this->itemData())->assertSessionHasErrors('body');
        $this->post(route('posts.store'), ['body' => 'Texte', 'image' => UploadedFile::fake()->createWithContent('fake.png', '<?php echo 1;')] + $this->itemData())->assertSessionHasErrors('image');
        $post = $this->postBy($user);
        $this->post(route('posts.comments.store', $post), ['body' => ' '])->assertSessionHasErrors('body');
        $this->post(route('posts.comments.store', $post), ['body' => str_repeat('t', 1001)])->assertSessionHasErrors('body');
        $this->assertDatabaseCount('posts', 1);
        $this->assertDatabaseCount('post_comments', 0);
    }

    public function test_photos_are_private_replaceable_and_removed_with_the_post(): void
    {
        $user = $this->user();
        $this->actingAs($user)->post(route('posts.store'), ['body' => 'Une photo de voyage.', 'image' => $this->image()] + $this->itemData())->assertRedirect();
        $post = Post::firstOrFail();
        $old = $post->image_path;
        Storage::disk('local')->assertExists($old);
        $this->get(route('posts.image', $post))->assertOk()->assertHeader('X-Content-Type-Options', 'nosniff');
        $this->put(route('posts.update', $post), ['body' => 'Nouvelle photo.', 'image' => $this->image()] + $this->itemData())->assertRedirect();
        Storage::disk('local')->assertMissing($old);
        $path = $post->fresh()->image_path;
        Storage::disk('local')->assertExists($path);
        $this->put(route('posts.update', $post), ['body' => 'Sans photo.', 'remove_image' => 1] + $this->itemData())->assertRedirect();
        Storage::disk('local')->assertMissing($path);
        $this->assertNull($post->fresh()->image_path);
        $this->get(route('posts.image', $post))->assertNotFound();
        $this->put(route('posts.update', $post), ['body' => 'Encore une photo.', 'image' => $this->image()] + $this->itemData())->assertRedirect();
        $path = $post->fresh()->image_path;
        $this->post(route('posts.like', $post))->assertRedirect();
        $this->post(route('posts.comments.store', $post), ['body' => 'Super !'])->assertRedirect();
        $this->delete(route('posts.destroy', $post))->assertRedirect();
        Storage::disk('local')->assertMissing($path);
        $this->assertDatabaseCount('post_comments', 0);
        $this->assertDatabaseCount('post_likes', 0);
    }

    public function test_feed_and_comments_are_paginated_and_mine_filter_is_private_to_current_user(): void
    {
        $author = $this->user();
        $other = $this->user();
        for ($i = 0; $i < 10; $i++) {
            $this->postBy($author, 'Voyage '.$i);
        }
        $foreign = $this->postBy($other, 'Autre auteur');
        $this->actingAs($author)->get(route('posts.index'))->assertOk()->assertViewHas('posts', fn ($posts) => $posts->count() === 8 && $posts->hasMorePages());
        $this->get(route('posts.index', ['mine' => 1]))->assertOk()->assertDontSee('Autre auteur')->assertViewHas('posts', fn ($posts) => $posts->every(fn ($post) => $post->author_id === $author->id));
        for ($i = 0; $i < 16; $i++) {
            $c = $foreign->comments()->make(['body' => 'Commentaire '.$i]);
            $c->author()->associate($author);
            $c->save();
        }
        $this->get(route('posts.show', $foreign))->assertOk()->assertViewHas('comments', fn ($comments) => $comments->count() === 15 && $comments->hasMorePages());
        $this->get(route('posts.show', ['post' => $foreign, 'page' => 2]))->assertOk()->assertSee('Commentaire 15');
        $last = PostComment::latest('id')->firstOrFail();
        $this->get(route('posts.comments.edit', $last))->assertOk()->assertSee(route('posts.show', ['post' => $foreign, 'page' => 2]).'#comment-'.$last->id, false);
        $this->put(route('posts.comments.update', $last), ['body' => 'Commentaire corrigé'])->assertRedirect(route('posts.show', ['post' => $foreign, 'page' => 2]).'#comment-'.$last->id);
    }

    public function test_unknown_roles_are_blocked_before_community_actions(): void
    {
        $user = $this->user();
        DB::table('users')->where('id', $user->id)->update(['role' => 'superuser']);
        $this->actingAs($user->fresh())->get(route('posts.index'))->assertForbidden();
        $this->post(route('posts.store'), ['body' => 'Intrusion'] + $this->itemData())->assertForbidden();
        $this->assertDatabaseCount('posts', 0);
    }

    private function user(UserRole $role = UserRole::Voyageur): User
    {
        return User::create(['name' => 'Voyageur '.uniqid(), 'email' => uniqid().'@example.test', 'password' => 'Voyage!2026X', 'role' => $role]);
    }

    private function postBy(User $author, string $title = 'Une escale à découvrir'): Post
    {
        $post = new Post(['title' => $title, 'body' => 'Un conseil de voyage.'] + $this->itemData());
        $post->author()->associate($author);
        $post->save();

        return $post;
    }

    public function test_lost_and_found_details_are_required_and_validated(): void
    {
        $this->actingAs($this->user())->post(route('posts.store'), ['body' => 'Description'])->assertSessionHasErrors(['title', 'kind', 'location', 'occurred_on', 'status']);
        $this->post(route('posts.store'), array_replace($this->itemData(), [
            'body' => 'Description', 'kind' => 'other', 'status' => 'closed',
            'location' => str_repeat('a', 181), 'occurred_on' => now()->addDay()->toDateString(),
        ]))->assertSessionHasErrors(['kind', 'status', 'location', 'occurred_on']);
        $this->assertDatabaseCount('posts', 0);
    }

    public function test_lost_and_found_filters_combine_with_ownership_and_likes_preserve_them(): void
    {
        $user = $this->user();
        $other = $this->user();
        $lost = $this->postBy($user, 'Clés perdues');
        $found = $this->postBy($user, 'Portefeuille trouvé');
        $found->update(['kind' => 'found', 'status' => 'resolved']);
        $foreign = $this->postBy($other, 'Autre objet perdu');
        $this->actingAs($user)->get(route('posts.index', ['kind' => 'found', 'state' => 'resolved']))->assertOk()
            ->assertSee('Portefeuille trouvé')->assertDontSee('Clés perdues')->assertDontSee('Autre objet perdu')->assertSee('Résolu');
        $this->get(route('posts.index', ['kind' => 'lost', 'state' => 'open', 'mine' => 1]))->assertOk()
            ->assertSee('Clés perdues')->assertDontSee('Autre objet perdu')->assertDontSee('Portefeuille trouvé');
        $this->post(route('posts.like', $found), ['context' => 'feed', 'kind' => 'found', 'state' => 'resolved'])
            ->assertRedirect(route('posts.index', ['page' => 1, 'kind' => 'found', 'state' => 'resolved']).'#post-'.$found->id);
    }

    public function test_only_author_or_admin_can_mark_an_item_resolved(): void
    {
        $user = $this->user();
        $post = $this->postBy($user, 'Téléphone perdu');
        $data = array_replace($this->itemData(), ['title' => 'Téléphone perdu', 'body' => 'Téléphone noir', 'status' => 'resolved']);
        $this->actingAs($this->user())->put(route('posts.update', $post), $data)->assertForbidden();
        $this->assertSame('open', $post->fresh()->status);
        $this->actingAs($user)->put(route('posts.update', $post), $data)->assertRedirect();
        $this->assertSame('resolved', $post->fresh()->status);
        $this->get(route('posts.show', $post))->assertOk()->assertSee('Résolu')->assertSee('Terminal 1');
        $this->actingAs($this->user(UserRole::Administrateur))->put(route('posts.update', $post), array_replace($data, ['status' => 'open']))->assertRedirect();
        $this->assertSame('open', $post->fresh()->status);
    }

    private function itemData(): array
    {
        return ['title' => 'Sac bleu', 'kind' => 'lost', 'location' => 'Terminal 1', 'occurred_on' => now()->toDateString(), 'status' => 'open'];
    }

    public function test_five_photos_are_private_and_can_be_replaced_individually(): void
    {
        $user = $this->user();
        $data = ['body' => 'Mon sac', 'images' => array_map(fn () => $this->image(), range(1, 5))] + $this->itemData();
        $this->actingAs($user)->post(route('posts.store'), $data)->assertRedirect();
        $post = Post::firstOrFail();
        $paths = $post->photoPaths();
        $this->assertCount(5, $paths);
        foreach ($paths as $index => $path) {
            Storage::disk('local')->assertExists($path);
            $this->get(route('posts.photo', [$post, $index]))->assertOk();
        }
        $this->get(route('posts.photo', [$post, 5]))->assertNotFound();
        $this->put(route('posts.update', $post), ['body' => 'Mon sac', 'images' => [$this->image()]] + $this->itemData())->assertSessionHasErrors('images');
        $this->assertSame($paths, $post->fresh()->photoPaths());
        $this->put(route('posts.update', $post), ['body' => 'Mon sac', 'remove_photos' => [0], 'images' => [$this->image()]] + $this->itemData())->assertRedirect()->assertSessionHasNoErrors();
        Storage::disk('local')->assertMissing($paths[0]);
        $newPaths = $post->fresh()->photoPaths();
        $this->assertCount(5, $newPaths);
        $this->assertSame($paths[1], $newPaths[0]);
        $this->actingAs($this->user())->put(route('posts.update', $post), ['body' => 'Intrusion', 'remove_photos' => [1]] + $this->itemData())->assertForbidden();
        $this->actingAs($user)->delete(route('posts.destroy', $post))->assertRedirect();
        foreach ($newPaths as $path) {
            Storage::disk('local')->assertMissing($path);
        }
        $this->assertDatabaseCount('posts', 0);
    }

    public function test_gallery_validation_and_legacy_photo_retention(): void
    {
        $this->actingAs($this->user());
        $this->post(route('posts.store'), ['body' => 'Sac', 'images' => array_map(fn () => $this->image(), range(1, 6))] + $this->itemData())->assertSessionHasErrors('images');
        $this->post(route('posts.store'), ['body' => 'Sac', 'images' => ['incorrect']] + $this->itemData())->assertSessionHasErrors('images.0');
        $this->assertDatabaseCount('posts', 0);
        $this->post(route('posts.store'), ['body' => 'Sac', 'image' => $this->image()] + $this->itemData())->assertRedirect();
        $post = Post::firstOrFail();
        $legacy = $post->image_path;
        $post->image_paths = null;
        $post->save();
        $this->assertSame([$legacy], $post->fresh()->photoPaths());
        $this->put(route('posts.update', $post), ['body' => 'Sac', 'images' => [$this->image(), $this->image()]] + $this->itemData())->assertSessionHasNoErrors()->assertRedirect();
        $this->assertCount(3, $post->fresh()->photoPaths());
        $this->assertSame($legacy, $post->fresh()->photoPaths()[0]);
        $this->put(route('posts.update', $post), ['body' => 'Sac', 'remove_photos' => [99]] + $this->itemData())->assertSessionHasErrors('remove_photos.0');
        $this->get(route('posts.show', $post))->assertOk()->assertSee('Photo suivante')->assertSee('Voir la photo 3')->assertDontSee('ps-gallery-count', false);
        $this->post(route('posts.comments.store', $post), ['body' => 'Commentaire témoin'])->assertRedirect();
        $this->get(route('posts.show', $post))->assertOk()->assertSeeInOrder(['Commentaire témoin', 'Ajouter un commentaire']);
        $this->app['auth']->forgetGuards();
        $this->get(route('posts.photo', [$post, 0]))->assertRedirect(route('login'));
    }

    public function test_post_navigation_follows_grid_order_and_handles_the_ends(): void
    {
        $user = $this->user();
        $oldest = $this->postBy($user);
        $middle = $this->postBy($user);
        $newest = $this->postBy($user);
        $this->actingAs($user)->get(route('posts.show', $middle))->assertOk()
            ->assertViewHas('previousPost', $newest->id)->assertViewHas('nextPost', $oldest->id)
            ->assertSee('Post précédent')->assertSee('Post suivant');
        $this->get(route('posts.show', $newest))->assertOk()->assertViewHas('previousPost', null)->assertViewHas('nextPost', $middle->id);
        $oldest->delete();
        $this->get(route('posts.show', $middle))->assertOk()->assertViewHas('nextPost', null)->assertDontSee('aria-label="Post suivant"', false);
    }

    private function image(): File
    {
        return UploadedFile::fake()->createWithContent('voyage.png', base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mP8/x8AAwMCAO+j7XQAAAAASUVORK5CYII='));
    }
}
