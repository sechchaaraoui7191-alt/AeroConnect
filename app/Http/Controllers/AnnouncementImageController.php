<?php

namespace App\Http\Controllers;

use App\Models\Announcement;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

class AnnouncementImageController extends Controller
{
    public function __invoke(Request $request, Announcement $announcement, string $photo = '0'): StreamedResponse
    {
        $canManage = Gate::allows('update', $announcement);
        abort_unless($canManage || Announcement::active()->whereKey($announcement->id)->exists(), 404);
        $path = $announcement->photoPaths()[(int) $photo] ?? null;
        abort_unless($path && Storage::disk('local')->exists($path), 404);

        return Storage::disk('local')->response($path, null, [
            'Cache-Control' => 'private, no-store',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }
}
