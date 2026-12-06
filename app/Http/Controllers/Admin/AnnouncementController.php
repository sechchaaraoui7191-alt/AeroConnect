<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\SaveAnnouncementRequest;
use App\Models\Announcement;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

class AnnouncementController extends Controller
{
    public function index(Request $request): View
    {
        Gate::authorize('viewAny', Announcement::class);

        return view('admin.announcements.index', [
            'user' => $request->user('web'),
            'announcements' => Announcement::with('author')->latest('id')->simplePaginate(10),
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
        $announcement = new Announcement($request->validated());
        $announcement->author()->associate($request->user('web'));
        $announcement->save();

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
        $announcement->update($request->validated());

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
        $announcement->delete();

        return redirect()->route('admin.announcements.index')->with('success', 'Annonce supprimée.');
    }
}
