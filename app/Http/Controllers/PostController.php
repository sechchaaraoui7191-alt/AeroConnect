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
            'mine' => $request->boolean('mine'),
            'kind' => $filters['kind'] ?? '', 'state' => $filters['state'] ?? '',
        ]);
    }

    public function show(Request $request, Post $post): View
    {
        $post->load('author')->loadCount(['likes', 'comments']);
        $post->loadExists(['likes as liked_by_me' => fn ($query) => $query->where('user_id', $request->user('web')->id)]);

        return view('posts.show', ['user' => $request->user('web'), 'post' => $post,
            'previousPost' => Post::where('id', '>', $post->id)->orderBy('id')->value('id'),
            'nextPost' => Post::where('id', '<', $post->id)->orderByDesc('id')->value('id'),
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
        $paths = $post->photoPaths();
        $post->delete();
        if ($paths) {
            Storage::disk('local')->delete($paths);
        }

        return redirect()->route('posts.index')->with('success', 'Le post a été supprimé.');
    }

    public function image(Post $post, string $photo = '0'): StreamedResponse
    {
        $path = $post->photoPaths()[(int) $photo] ?? null;
        abort_unless($path && Storage::disk('local')->exists($path), 404);

        return Storage::disk('local')->response($path, null, ['Cache-Control' => 'private, no-store', 'X-Content-Type-Options' => 'nosniff']);
    }

    private function saveWithImage(SavePostRequest $request, Post $post): void
    {
        $oldPaths = $post->photoPaths();
        $removed = array_map('intval', $request->input('remove_photos', []) ?? []);
        $paths = $request->boolean('remove_image') || $request->hasFile('image') ? [] : array_values(array_filter($oldPaths, fn ($path, $index) => ! in_array($index, $removed, true), ARRAY_FILTER_USE_BOTH));
        $newPaths = [];
        try {
            $files = $request->hasFile('image') ? [$request->file('image')] : ($request->file('images', []) ?? []);
            foreach ($files as $file) {
                $path = $file->store('post-images', 'local');
                abort_unless(is_string($path) && $path !== '', 500, 'Impossible d’enregistrer une photo.');
                $newPaths[] = $path;
                $paths[] = $path;
            }
            $post->image_paths = $paths ?: null;
            $post->image_path = $paths[0] ?? null;
            $post->save();
        } catch (Throwable $exception) {
            if ($newPaths) {
                Storage::disk('local')->delete($newPaths);
            }
            throw $exception;
        }
        $obsolete = array_values(array_diff($oldPaths, $paths));
        if ($obsolete) {
            Storage::disk('local')->delete($obsolete);
        }
    }
}
