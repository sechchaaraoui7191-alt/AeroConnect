<?php

namespace App\Http\Controllers;

use App\Models\Announcement;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

class AnnouncementImageController extends Controller
{
    public function __invoke(Request $request, Announcement $announcement): StreamedResponse
    {
        $canManage = Gate::allows('update', $announcement);
        abort_unless($canManage || Announcement::active()->whereKey($announcement->id)->exists(), 404);
        abort_unless($announcement->image_path && Storage::disk('local')->exists($announcement->image_path), 404);

        return Storage::disk('local')->response($announcement->image_path, null, [
            'Cache-Control' => 'private, no-store',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }
}
