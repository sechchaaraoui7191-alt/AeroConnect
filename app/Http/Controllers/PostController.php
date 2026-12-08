<?php

namespace App\Http\Controllers;

use App\Http\Requests\SavePostRequest;
use App\Models\Post;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Symfony\Component\HttpFoundation\StreamedResponse;
use Throwable;

class PostController extends Controller
{
    public function index(Request $request): View
    {
        $filters = $request->validate([
            'kind' => ['nullable', Rule::in(['lost', 'found'])],
            'state' => ['nullable', Rule::in(['open', 'resolved'])],
        ], ['kind.in' => 'Choisissez perdu ou trouvé.', 'state.in' => 'Choisissez en cours ou résolu.']);
        $user = $request->user('web');
        $query = Post::with('author')->withCount(['likes', 'comments'])
            ->withExists(['likes as liked_by_me' => fn ($query) => $query->where('user_id', $user->id)]);
        if ($request->boolean('mine')) {
            $query->where('author_id', $user->id);
        }
        if (! empty($filters['kind'])) {
            $query->where('kind', $filters['kind']);
        }
        if (! empty($filters['state'])) {
            $query->where('status', $filters['state']);
        }

        return view('posts.index', [
            'user' => $user, 'posts' => $query->latest('id')->simplePaginate(8)->withQueryString(),
            'mine' => $request->boolean('mine'), 'myPostCount' => Post::where('author_id', $user->id)->count(),
            'kind' => $filters['kind'] ?? '', 'state' => $filters['state'] ?? '',
        ]);
    }

    public function show(Request $request, Post $post): View
    {
        $post->load('author')->loadCount(['likes', 'comments']);
        $post->loadExists(['likes as liked_by_me' => fn ($query) => $query->where('user_id', $request->user('web')->id)]);

        return view('posts.show', ['user' => $request->user('web'), 'post' => $post,
            'comments' => $post->comments()->with('author')->oldest('id')->simplePaginate(15)]);
    }

    public function create(Request $request): View
    {
        Gate::authorize('create', Post::class);

        return view('posts.form', ['user' => $request->user('web'), 'post' => new Post(['kind' => 'lost', 'status' => 'open'])]);
    }

    public function store(SavePostRequest $request): RedirectResponse
    {
        $post = new Post($request->safe()->only(['title', 'body', 'kind', 'location', 'occurred_on', 'status']));
        $post->author()->associate($request->user('web'));
        $this->saveWithImage($request, $post);

        return redirect()->route('posts.show', $post)->with('success', 'Votre post est publié.');
    }

    public function edit(Request $request, Post $post): View
    {
        Gate::authorize('update', $post);

        return view('posts.form', ['user' => $request->user('web'), 'post' => $post]);
    }

    public function update(SavePostRequest $request, Post $post): RedirectResponse
    {
        $post->fill($request->safe()->only(['title', 'body', 'kind', 'location', 'occurred_on', 'status']));
        $this->saveWithImage($request, $post);

        return redirect()->route('posts.show', $post)->with('success', 'Votre post a été modifié.');
    }

    public function confirmDelete(Request $request, Post $post): View
    {
        Gate::authorize('delete', $post);

        return view('posts.delete', ['user' => $request->user('web'), 'post' => $post]);
    }

    public function destroy(Post $post): RedirectResponse
    {
        Gate::authorize('delete', $post);
        $path = $post->image_path;
        $post->delete();
        if ($path) {
            Storage::disk('local')->delete($path);
        }

        return redirect()->route('posts.index')->with('success', 'Le post a été supprimé.');
    }

    public function image(Post $post): StreamedResponse
    {
        abort_unless($post->image_path && Storage::disk('local')->exists($post->image_path), 404);

        return Storage::disk('local')->response($post->image_path, null, ['Cache-Control' => 'private, no-store', 'X-Content-Type-Options' => 'nosniff']);
    }

    private function saveWithImage(SavePostRequest $request, Post $post): void
    {
        $oldPath = $post->image_path;
        $newPath = null;
        if ($request->hasFile('image')) {
            $newPath = $request->file('image')->store('post-images', 'local');
            abort_unless(is_string($newPath) && $newPath !== '', 500, 'Impossible d’enregistrer l’image.');
            $post->image_path = $newPath;
        } elseif ($request->boolean('remove_image')) {
            $post->image_path = null;
        }
        try {
            $post->save();
        } catch (Throwable $exception) {
            if ($newPath) {
                Storage::disk('local')->delete($newPath);
            }
            throw $exception;
        }
        if ($oldPath && $oldPath !== $post->image_path) {
            Storage::disk('local')->delete($oldPath);
        }
    }
}
