<?php

namespace App\Http\Controllers;

use App\Enums\UserRole;
use App\Models\ActivityNotification;
use App\Models\Complaint;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class ComplaintController extends Controller
{
    public function create(Request $request)
    {
        return view('complaints.create', ['user' => $request->user('web')]);
    }

    public function store(Request $request)
    {
        $data = $request->validate(['subject' => ['required', 'string', 'max:150'], 'body' => ['required', 'string', 'max:5000']]);
        $complaint = DB::transaction(function () use ($request, $data) {
            $complaint = new Complaint($data);
            $complaint->author()->associate($request->user('web'));
            $complaint->save();
            User::where('role', UserRole::Administrateur->value)->eachById(function (User $admin) use ($complaint) {
                ActivityNotification::create([
                    'recipient_id' => $admin->id, 'actor_id' => $complaint->user_id,
                    'kind' => 'complaint', 'event_key' => 'complaint:'.$complaint->id, 'complaint_id' => $complaint->id,
                ]);
            });

            return $complaint;
        });

        return redirect()->route('complaints.show', $complaint)->with('success', 'Votre réclamation a été transmise aux administrateurs.');
    }

    public function show(Request $request, Complaint $complaint)
    {
        abort_unless($complaint->user_id === $request->user('web')->id || $request->user('web')->role === UserRole::Administrateur, 403);

        return view('complaints.show', ['user' => $request->user('web'), 'complaint' => $complaint->load('author')]);
    }
}
