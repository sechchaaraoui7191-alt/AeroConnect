<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\SaveAnnouncementRequest;
use App\Models\Announcement;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Throwable;

class AnnouncementController extends Controller
{
    public function index(Request $request): View
    {
        Gate::authorize('viewAny', Announcement::class);

        return view('admin.announcements.index', [
            'user' => $request->user('web'),
            'announcements' => Announcement::with('author')
                ->latest('id')->simplePaginate(10),
        ]);
    }

    public function create(Request $request): View
    {
        Gate::authorize('create', Announcement::class);

        return view('admin.announcements.form', ['user' => $request->user('web'), 'announcement' => new Announcement(['category' => 'information', 'status' => 'draft'])]);
    }

    public function store(SaveAnnouncementRequest $request): RedirectResponse
    {
        Gate::authorize('create', Announcement::class);
        $announcement = new Announcement($request->safe()->only(['title', 'content', 'category', 'status', 'published_at', 'expires_at']));
        $announcement->author()->associate($request->user('web'));
        $this->saveWithImage($request, $announcement);

        return redirect()->route('admin.announcements.index')->with('success', 'Annonce créée.');
    }

    public function edit(Request $request, Announcement $announcement): View
    {
        Gate::authorize('update', $announcement);

        return view('admin.announcements.form', ['user' => $request->user('web'), 'announcement' => $announcement]);
    }

    public function update(SaveAnnouncementRequest $request, Announcement $announcement): RedirectResponse
    {
        Gate::authorize('update', $announcement);
        $announcement->fill($request->safe()->only(['title', 'content', 'category', 'status', 'published_at', 'expires_at']));
        $this->saveWithImage($request, $announcement);

        return redirect()->route('admin.announcements.index')->with('success', 'Annonce modifiée.');
    }

    public function confirmDelete(Request $request, Announcement $announcement): View
    {
        Gate::authorize('delete', $announcement);

        return view('admin.announcements.delete', ['user' => $request->user('web'), 'announcement' => $announcement]);
    }

    public function destroy(Announcement $announcement): RedirectResponse
    {
        Gate::authorize('delete', $announcement);
        $paths = $announcement->photoPaths();
        $announcement->delete();
        if ($paths) {
            Storage::disk('local')->delete($paths);
        }

        return redirect()->route('admin.announcements.index')->with('success', 'Annonce supprimée.');
    }

    private function saveWithImage(SaveAnnouncementRequest $request, Announcement $announcement): void
    {
        $oldPaths = $announcement->photoPaths();
        $removed = array_map('intval', $request->input('remove_photos', []) ?? []);
        $paths = $request->boolean('remove_image') || $request->hasFile('image') ? [] : array_values(array_filter($oldPaths, fn ($path, $index) => ! in_array($index, $removed, true), ARRAY_FILTER_USE_BOTH));
        $newPaths = [];
        try {
            $files = $request->hasFile('image') ? [$request->file('image')] : ($request->file('images', []) ?? []);
            foreach ($files as $file) {
                $path = $file->store('announcement-images', 'local');
                abort_unless(is_string($path) && $path !== '', 500, 'Impossible d’enregistrer une photo.');
                $newPaths[] = $path;
                $paths[] = $path;
            }
            $announcement->image_paths = $paths ?: null;
            $announcement->image_path = $paths[0] ?? null;
            $announcement->save();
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
