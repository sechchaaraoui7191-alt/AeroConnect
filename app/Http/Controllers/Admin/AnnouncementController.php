<?php

namespace App\Http\Controllers\Admin;

use App\Enums\UserRole;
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
                ->when($request->user('web')->role !== UserRole::Administrateur,
                    fn ($query) => $query->where('author_id', $request->user('web')->id))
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
        $announcement = new Announcement($request->safe()->except(['image', 'remove_image']));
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
        $announcement->fill($request->safe()->except(['image', 'remove_image']));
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
        $path = $announcement->image_path;
        $announcement->delete();
        if ($path) {
            Storage::disk('local')->delete($path);
        }

        return redirect()->route('admin.announcements.index')->with('success', 'Annonce supprimée.');
    }

    private function saveWithImage(SaveAnnouncementRequest $request, Announcement $announcement): void
    {
        $oldPath = $announcement->image_path;
        $newPath = null;
        if ($request->hasFile('image')) {
            $newPath = $request->file('image')->store('announcement-images', 'local');
            abort_unless(is_string($newPath) && $newPath !== '', 500, 'Impossible d’enregistrer l’image.');
            $announcement->image_path = $newPath;
        } elseif ($request->boolean('remove_image')) {
            $announcement->image_path = null;
        }
        try {
            $announcement->save();
        } catch (Throwable $exception) {
            if ($newPath) {
                Storage::disk('local')->delete($newPath);
            }
            throw $exception;
        }
        if ($oldPath && $oldPath !== $announcement->image_path) {
            Storage::disk('local')->delete($oldPath);
        }
    }
}
