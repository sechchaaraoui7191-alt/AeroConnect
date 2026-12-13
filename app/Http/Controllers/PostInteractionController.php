<?php

namespace App\Http\Controllers;

use App\Models\ActivityNotification;
use App\Models\Post;
use App\Models\PostComment;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;

class PostInteractionController extends Controller
{
    public function like(Request $request, Post $post): RedirectResponse
    {
        DB::transaction(function () use ($request, $post) {
            $like = $post->likes()->firstOrCreate(['user_id' => $request->user('web')->id]);
            if ($like->wasRecentlyCreated && $post->author_id !== $like->user_id) {
                ActivityNotification::firstOrCreate(['recipient_id' => $post->author_id, 'event_key' => 'like:'.$post->id.':'.$like->user_id], [
                    'actor_id' => $like->user_id, 'kind' => 'like', 'post_id' => $post->id,
                ]);
            }
        });

        return $this->afterLike($request, $post);
    }

    public function unlike(Request $request, Post $post): RedirectResponse
    {
        DB::transaction(function () use ($request, $post) {
            $post->likes()->where('user_id', $request->user('web')->id)->delete();
            ActivityNotification::where('recipient_id', $post->author_id)->where('event_key', 'like:'.$post->id.':'.$request->user('web')->id)->delete();
        });

        return $this->afterLike($request, $post);
    }

    public function storeComment(Request $request, Post $post): RedirectResponse
    {
        $data = $this->commentData($request);
        $comment = $post->comments()->make($data);
        $comment->author()->associate($request->user('web'));
        DB::transaction(function () use ($comment, $post) {
            $comment->save();
            if ($post->author_id !== $comment->author_id) {
                ActivityNotification::create([
                    'recipient_id' => $post->author_id, 'actor_id' => $comment->author_id,
                    'kind' => 'comment', 'event_key' => 'comment:'.$comment->id,
                    'post_id' => $post->id, 'comment_id' => $comment->id,
                ]);
            }
        });
        $page = (int) ceil($post->comments()->where('id', '<=', $comment->id)->count() / 15);

        return redirect()->route('posts.show', ['post' => $post, 'page' => $page])->withFragment('comment-'.$comment->id)->with('success', 'Votre commentaire est publié.');
    }

    public function editComment(Request $request, PostComment $comment): View
    {
        Gate::authorize('update', $comment);

        return view('posts.comment-form', ['user' => $request->user('web'), 'comment' => $comment, 'backUrl' => $this->commentUrl($comment)]);
    }

    public function updateComment(Request $request, PostComment $comment): RedirectResponse
    {
        Gate::authorize('update', $comment);
        $comment->update($this->commentData($request));

        return redirect()->to($this->commentUrl($comment))->with('success', 'Commentaire modifié.');
    }

    public function confirmDeleteComment(Request $request, PostComment $comment): View
    {
        Gate::authorize('delete', $comment);

        return view('posts.comment-delete', ['user' => $request->user('web'), 'comment' => $comment, 'backUrl' => $this->commentUrl($comment)]);
    }

    public function destroyComment(PostComment $comment): RedirectResponse
    {
        Gate::authorize('delete', $comment);
        $postId = $comment->post_id;
        $comment->delete();

        return redirect()->route('posts.show', $postId)->withFragment('comments')->with('success', 'Commentaire supprimé.');
    }

    private function commentData(Request $request): array
    {
        return $request->validate(['body' => ['required', 'string', 'max:1000']], [
            'body.required' => 'Écrivez votre commentaire.', 'body.string' => 'Le commentaire doit être un texte.',
            'body.max' => 'Le commentaire ne doit pas dépasser 1 000 caractères.',
        ]);
    }

    private function commentUrl(PostComment $comment): string
    {
        $position = PostComment::where('post_id', $comment->post_id)->where('id', '<=', $comment->id)->count();
        $page = max(1, (int) ceil($position / 15));

        return route('posts.show', ['post' => $comment->post_id, 'page' => $page]).'#comment-'.$comment->id;
    }

    private function afterLike(Request $request, Post $post): RedirectResponse
    {
        if ($request->input('context') === 'feed') {
            $page = max(1, min(100000, (int) $request->input('page', 1)));

            return redirect()->route('posts.index', ['page' => $page, 'mine' => $request->boolean('mine') ? 1 : null,
                'kind' => in_array($request->input('kind'), ['lost', 'found'], true) ? $request->input('kind') : null,
                'state' => in_array($request->input('state'), ['open', 'resolved'], true) ? $request->input('state') : null,
            ])->withFragment('post-'.$post->id);
        }

        return redirect()->route('posts.show', $post)->withFragment('post-'.$post->id);
    }
}
