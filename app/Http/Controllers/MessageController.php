<?php

namespace App\Http\Controllers;

use App\Services\Activity;
use App\Services\College;
use App\Services\RoleSession;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;

class MessageController extends Controller
{
    private function participants($actor)
    {
        if ($actor->getTable() === 'student') {
            return DB::table('faculty')->join('webuser', 'email', '=', 'facemail')
                ->where('usertype', 'f')->where('suspended', false)->select('facid as id', 'facname as name', 'profile_pic');
        }
        // A faculty member can initiate a thread only with an assigned student,
        // or reply to a student who contacted them first.
        $faculty = $actor->facid;
        return DB::table('student')->join('webuser', 'email', '=', 'semail')
            ->where('usertype', 's')->where('suspended', false)->select('sid as id', 'sname as name', 'profile_pic')
            ->where(function ($query) use ($faculty) {
                $query->whereIn('sid', DB::table('messages')->where('facid', $faculty)->select('sid'))
                    ->orWhereIn('sid', DB::table('appointment as a')->join('schedule as s', 'a.scheduleid', '=', 's.scheduleid')
                        ->where('s.facid', $faculty)->whereNotIn('a.status', ['declined','cancelled','canceled'])->select('pid'))
                    ->orWhereIn('sid', DB::table('concerns')->where('facid', $faculty)->whereNull('dean_ref')
                        ->where('confidential', false)->select('sid'));
            });
    }

    public function index(Request $request)
    {
        abort_unless(config('college.support'), 403);
        $actor = $request->attributes->get('role_profile');
        $role = $actor->getTable();
        $popup = $request->header('X-Chat') === 'popup';
        $updates = $request->header('X-Chat') === 'updates';
        // An open tab must stop reading if another tab signs into a different account.
        if ($popup || $updates) {
            abort_unless(hash_equals($request->session()->token(), (string) $request->header('X-CSRF-TOKEN')), 419);
        }
        $data = $request->validate([
            'with' => ($updates ? 'required' : 'nullable').'|integer|min:1',
            'after' => ($updates ? 'required' : 'nullable').'|integer|min:0',
            'page' => 'nullable|integer|min:1',
        ]);
        $own = $role === 'student' ? 'sid' : 'facid';
        $other = $role === 'student' ? 'facid' : 'sid';
        $threads = DB::table('messages')->where($own, $actor->getKey());
        $contacts = null;
        if ($updates || ($popup && $request->filled('with'))) {
            // Do not load the whole directory on each open conversation refresh.
            $contact = $this->participants($actor)->where($other, $data['with'])->first();
        } else {
            if ($popup && isset($data['after']) && !(clone $threads)->where('id', '>', $data['after'])->exists()) {
                return response()->noContent();
            }
            $latest = (clone $threads)->select($other)->selectRaw('max(id) as last_id')->groupBy($other);
            $contacts = DB::query()->fromSub($this->participants($actor), 'contacts')
                ->leftJoinSub($latest, 'recent', 'contacts.id', '=', 'recent.'.$other)
                ->leftJoin('messages as last_message', 'last_message.id', '=', 'recent.last_id')
                ->select('contacts.*', 'recent.last_id', 'last_message.created_at as last_time')
                ->orderByRaw('case when last_id is null then 1 else 0 end')->orderByDesc('last_id')->orderBy('name')->get();
            $contact = $contacts->firstWhere('id', $data['with'] ?? null);
        }
        abort_if($request->filled('with') && !$contact, 404);
        $enabled = College::enabled('messaging');
        $items = null;
        if ($contact) {
            $thread = $threads->where($other, $contact->id);
            if ($updates) {
                $entries = $thread->where('id', '>', $data['after'])->orderBy('id')->limit(20)->get();
                if ($entries->isNotEmpty()) {
                    Activity::audit($actor, 'messages.view');
                }

                return response()->json([
                    'enabled' => $enabled,
                    'html' => view('shared.chat.entries', compact('entries', 'role', 'contact'))->render(),
                ]);
            }
            $items = $thread->orderByDesc('id')->simplePaginate(20)->withQueryString();
            Activity::audit($actor, 'messages.view');
        }
        $view = $popup ? ($contact ? 'shared.chat.thread' : 'shared.chat.contacts') : 'shared.messages';

        return view($view,
            compact('items', 'role', 'contact', 'contacts', 'enabled', 'popup') + [$role => $actor]);
    }

    public function send(Request $request)
    {
        $data = $request->validate(['with' => 'required|integer|min:1', 'body' => 'required|string|max:3000']);
        abort_unless(config('college.support'), 403);
        $actor = $request->attributes->get('role_profile');
        $role = $actor->getTable();
        DB::transaction(function () use ($actor, $role, $data) {
            abort_unless(College::enabled('messaging'), 403);
            $student = $role === 'student';
            $peer = $this->participants($actor)->where($student ? 'facid' : 'sid', $data['with'])->lockForUpdate()->first();
            abort_unless($peer && RoleSession::current(false, true), 404);
            $id = DB::table('messages')->insertGetId([
                'sid' => $student ? $actor->sid : $peer->id, 'facid' => $student ? $peer->id : $actor->facid,
                'sender' => $role, 'body' => Crypt::encryptString($data['body']), 'created_at' => now(),
            ]);
            Activity::notify($student ? 'faculty' : 'student', $peer->id, 'New message',
                'Open Messages to read your private conversation.', 'message.'.$id);
        }, 3);
        if ($request->expectsJson()) {
            return response()->json(['sent' => true], 201);
        }
        return redirect()->route($role.'.messages', ['with' => $data['with']])->with('success', 'Message sent.');
    }
}
