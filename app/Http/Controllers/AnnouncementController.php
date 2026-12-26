<?php

namespace App\Http\Controllers;

use App\Services\Activity;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class AnnouncementController extends Controller
{
    public function index(Request $request)
    {
        $actor = $request->attributes->get('role_profile');
        $role = $actor->getTable();
        $request->validate(['search' => 'nullable|string|max:120']);
        $query = DB::table('announcements');
        if ($role !== 'admin') {
            $query->whereIn('audience', ['all', $role]);
        }
        if ($request->filled('search')) {
            $term = '%'.$request->input('search').'%';
            $query->where(fn ($q) => $q->where('title', 'like', $term)->orWhere('body', 'like', $term));
        }
        $items = $query->orderByDesc('id')->simplePaginate(10)->withQueryString();

        return view('shared.announcements', compact('items','role') + [$role => $actor]);
    }

    public function edit(Request $request)
    {
        $data = $request->validate([
            'action' => 'required|in:publish,edit,remove',
            'id' => 'required_unless:action,publish|nullable|integer|min:1',
            'title' => 'required_unless:action,remove|nullable|string|max:150',
            'body' => 'required_unless:action,remove|nullable|string|max:4000',
            'audience' => 'required_unless:action,remove|nullable|in:student,faculty,all',
        ]);
        DB::transaction(function () use ($data) {
            $action = $data['action'];
            if ($action !== 'publish') {
                $id = $data['id'];
                abort_unless(DB::table('announcements')->lockForUpdate()->find($id), 404);
            }
            if ($action === 'remove') {
                DB::table('announcements')->where('id', $id)->delete();
            } else {
                $fields = ['title'=>$data['title'], 'body'=>$data['body'], 'audience'=>$data['audience'], 'updated_at'=>now()];
                if ($action === 'publish') {
                    $id = DB::table('announcements')->insertGetId($fields + ['created_at'=>now()]);
                    $this->announce($data['audience']);
                } else {
                    DB::table('announcements')->where('id', $id)->update($fields);
                }
            }
            Activity::audit($this->authenticatedAdmin(), 'announcement.'.$action, $id);
        }, 3);

        return redirect()->route('admin.announcements')->with('success', 'Announcements updated.');
    }

    private function announce(string $audience): void
    {
        // Batch generic in-app alerts for current accounts only. Editing a post
        // never rebroadcasts it or puts its text into notification previews.
        $roles = $audience === 'all' ? ['s','f'] : [$audience[0]];
        DB::table('webuser')->whereIn('usertype', $roles)->where('suspended', false)
            ->lockForUpdate()->chunkById(250, function ($users) {
                $now = now();
                DB::table('web_notifications')->insert($users->map(fn ($u) => [
                    'user_type' => $u->usertype === 's' ? 'student' : 'faculty',
                    'user_id' => \App\Models\Auth\WebNotification::ownerKey($u->email),
                    'title' => 'College announcement', 'message' => 'Open Announcements for the latest notice.',
                    'created_at' => $now, 'updated_at' => $now,
                ])->all());
            }, 'email');
    }
}
