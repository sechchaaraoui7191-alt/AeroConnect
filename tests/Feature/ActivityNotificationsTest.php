<?php

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Models\ActivityNotification;
use App\Models\Complaint;
use App\Models\Post;
use App\Models\User;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class ActivityNotificationsTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        config(['database.default' => 'sqlite', 'database.connections.sqlite' => ['driver' => 'sqlite', 'database' => ':memory:', 'prefix' => '', 'foreign_key_constraints' => true], 'cache.default' => 'array', 'session.driver' => 'array']);
        DB::purge('sqlite');
        $this->assertSame('', DB::connection()->select('PRAGMA database_list')[0]->file);
        $this->assertSame(0, Artisan::call('migrate', ['--force' => true]));
        $this->withoutVite();
    }

    private function postBy(User $author): Post
    {
        $post = new Post(['body' => 'Un sac trouvé au terminal.', 'title' => 'Sac retrouvé']);
        $post->author()->associate($author);
        $post->save();

        return $post;
    }

    public function test_likes_notify_only_the_owner_once_and_unlike_removes_the_notification(): void
    {
        $owner = User::factory()->state(['role' => UserRole::Voyageur])->create();
        $actor = User::factory()->state(['role' => UserRole::Voyageur])->create(['name' => 'Kawtar', 'avatar_path' => 'avatars/actor.jpg']);
        $post = $this->postBy($owner);
        $this->actingAs($actor)->post(route('posts.like', $post))->assertRedirect();
        $this->post(route('posts.like', $post))->assertRedirect();
        $this->assertDatabaseCount('activity_notifications', 1);
        $item = ActivityNotification::firstOrFail();
        $this->assertSame($owner->id, $item->recipient_id);
        $this->actingAs($owner)->getJson(route('notifications.feed'))->assertOk()->assertJsonPath('unread', 1)->assertSee('Kawtar')->assertJsonPath('html', fn ($html) => str_contains($html, 'a aimé votre post.'))->assertSee('user-avatar-image');
        $this->get(route('notifications.index'))->assertOk()->assertSee('Kawtar');
        $this->actingAs($actor)->getJson(route('notifications.feed'))->assertJsonPath('unread', 0)->assertDontSee('Kawtar');
        $this->delete(route('posts.unlike', $post))->assertRedirect();
        $this->assertDatabaseCount('activity_notifications', 0);
        $this->actingAs($owner)->post(route('posts.like', $post))->assertRedirect();
        $this->assertDatabaseCount('activity_notifications', 0);
    }

    public function test_comments_are_escaped_and_open_the_right_page_and_cannot_be_read_by_others(): void
    {
        $owner = User::factory()->state(['role' => UserRole::Voyageur])->create();
        $actor = User::factory()->state(['role' => UserRole::Voyageur])->create();
        $post = $this->postBy($owner);
        for ($i = 0; $i < 15; $i++) {
            $comment = $post->comments()->make(['body' => 'Ancien commentaire']);
            $comment->author()->associate($owner);
            $comment->save();
        }
        $this->actingAs($actor)->post(route('posts.comments.store', $post), ['body' => '<script>alert(1)</script>'])->assertRedirect();
        $item = ActivityNotification::firstOrFail();
        $this->post(route('notifications.open', $item))->assertNotFound();
        $this->actingAs($owner)->get(route('notifications.index'))->assertOk()->assertDontSee('<script>alert(1)</script>', false)->assertSee('&lt;script&gt;', false);
        $this->post(route('notifications.open', $item))->assertRedirect(route('posts.show', ['post' => $post, 'page' => 2]).'#comment-'.$item->comment_id);
        $this->assertNotNull($item->fresh()->read_at);
        $this->actingAs($actor)->delete(route('posts.comments.destroy', $item->comment_id))->assertRedirect();
        $this->assertDatabaseCount('activity_notifications', 0);
    }

    public function test_read_all_only_changes_the_current_users_notifications(): void
    {
        $a = User::factory()->state(['role' => UserRole::Voyageur])->create();
        $b = User::factory()->state(['role' => UserRole::Voyageur])->create();
        $actor = User::factory()->state(['role' => UserRole::Voyageur])->create();
        $this->actingAs($actor)->post(route('posts.like', $this->postBy($a)));
        $this->post(route('posts.like', $this->postBy($b)));
        $this->actingAs($a)->post(route('notifications.read-all'))->assertRedirect();
        $this->assertDatabaseHas('activity_notifications', ['recipient_id' => $b->id, 'read_at' => null]);
        $this->assertNotNull(ActivityNotification::where('recipient_id', $a->id)->first()->read_at);
    }

    public function test_complaints_notify_all_admins_and_are_private(): void
    {
        $author = User::factory()->state(['role' => UserRole::Voyageur])->create(['name' => 'Fati']);
        $other = User::factory()->state(['role' => UserRole::Voyageur])->create();
        $admins = User::factory()->count(2)->create(['role' => UserRole::Administrateur]);
        $this->actingAs($author)->get(route('complaints.create'))->assertOk();
        $this->post(route('complaints.store'), ['subject' => 'Problème de recherche', 'body' => 'Je ne trouve pas ma destination.', 'user_id' => $other->id])->assertRedirect();
        $complaint = Complaint::firstOrFail();
        $this->assertSame($author->id, $complaint->user_id);
        $this->assertDatabaseCount('activity_notifications', 2);
        $this->get(route('complaints.show', $complaint))->assertOk();
        $this->actingAs($other)->get(route('complaints.show', $complaint))->assertForbidden();
        foreach ($admins as $admin) {
            $this->actingAs($admin)->getJson(route('notifications.feed'))->assertOk()->assertJsonPath('unread', 1)->assertSee('Fati')->assertJsonPath('html', fn ($html) => str_contains($html, 'Problème de recherche'));
            $item = ActivityNotification::where('recipient_id', $admin->id)->firstOrFail();
            $this->post(route('notifications.open', $item))->assertRedirect(route('complaints.show', $complaint));
            $this->get(route('complaints.show', $complaint))->assertOk()->assertSee('Je ne trouve pas ma destination.');
        }
    }

    public function test_authentication_validation_and_deleted_posts(): void
    {
        $this->getJson(route('notifications.feed'))->assertUnauthorized();
        $this->post(route('complaints.store'), [])->assertRedirect(route('login'));
        $owner = User::factory()->state(['role' => UserRole::Voyageur])->create();
        $actor = User::factory()->state(['role' => UserRole::Voyageur])->create();
        $this->actingAs($actor)->post(route('complaints.store'), ['subject' => str_repeat('x', 151), 'body' => ''])->assertSessionHasErrors(['subject', 'body']);
        $this->assertDatabaseCount('complaints', 0);
        $post = $this->postBy($owner);
        $this->post(route('posts.like', $post));
        $post->delete();
        $this->assertDatabaseCount('activity_notifications', 0);
    }
}
