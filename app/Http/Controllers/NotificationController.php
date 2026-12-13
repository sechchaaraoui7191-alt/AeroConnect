<?php

namespace App\Http\Controllers;

use App\Enums\UserRole;
use App\Models\ActivityNotification;
use App\Models\PostComment;
use Illuminate\Http\Request;

class NotificationController extends Controller
{
    public static function forUser(Request $request)
    {
        return ActivityNotification::where('recipient_id', $request->user('web')->id)
            ->when($request->user('web')->role !== UserRole::Administrateur, fn ($query) => $query->where('kind', '!=', 'complaint'));
    }

    public function index(Request $request)
    {
        return view('notifications.index', [
            'user' => $request->user('web'),
            'items' => self::forUser($request)->with(['actor', 'post', 'comment', 'complaint'])->latest('id')->paginate(20),
        ]);
    }

    public function feed(Request $request)
    {
        $query = self::forUser($request);

        return response()->json([
            'unread' => (clone $query)->whereNull('read_at')->count(),
            'html' => view('notifications.items', ['items' => $query->with(['actor', 'post', 'comment', 'complaint'])->latest('id')->limit(8)->get()])->render(),
        ]);
    }

    public function readAll(Request $request)
    {
        self::forUser($request)->whereNull('read_at')->update(['read_at' => now()]);

        return back();
    }

    public function open(Request $request, int $notification)
    {
        $item = self::forUser($request)->findOrFail($notification);
        if (! $item->read_at) {
            $item->update(['read_at' => now()]);
        }
        if ($item->kind === 'complaint') {
            return redirect()->route('complaints.show', $item->complaint_id);
        }
        if ($item->comment_id) {
            $position = PostComment::where('post_id', $item->post_id)->where('id', '<=', $item->comment_id)->count();

            return redirect()->route('posts.show', ['post' => $item->post_id, 'page' => max(1, (int) ceil($position / 15))])->withFragment('comment-'.$item->comment_id);
        }

        return redirect()->route('posts.show', $item->post_id)->withFragment('post-'.$item->post_id);
    }
}
