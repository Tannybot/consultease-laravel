<?php

namespace App\Http\Controllers;

use App\Services\Activity;
use App\Services\Appointments;
use App\Services\College;
use App\Services\Concerns;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class ConcernController extends Controller
{
    public function index(Request $request)
    {
        abort_unless(College::supportEnabled(), 403);
        $actor = $request->attributes->get('role_profile');
        $role = $actor->getTable();
        $request->validate([
            'id' => 'sometimes|integer|min:1', 'status' => ['nullable', Rule::in(Concerns::STATUS)],
            'queue' => 'nullable|in:confidential,escalated', 'new' => 'nullable|in:faculty,dean',
        ]);
        $data = ['role' => $role, $role => $actor];
        if ($request->filled('id')) {
            $case = Concerns::visible($actor)->find($request->id);
            abort_unless($case, 404);
            Activity::audit($actor, 'concern.view', $case->id);
            $entries = DB::table('concern_updates')->where('concern_id', $case->id)->orderBy('id')->get();
            $actions = Concerns::actions($role, $case);
            $attached = DB::table('concern_files')->where('concern_id', $case->id)->exists();
            $studentName = DB::table('student')->where('sid', $case->sid)->value('sname');
            $facultyName = $case->facid ? DB::table('faculty')->where('facid', $case->facid)->value('facname') : null;
            return view('support.detail', compact('case','entries','actions','attached','studentName','facultyName') + $data);
        }
        if ($request->filled('new')) {
            abort_unless($role === 'student', 403);
            $private = $request->new === 'dean';
            $selectedBooking = null;
            $members = $private ? [] : DB::table('faculty')->join('webuser', 'facemail', '=', 'email')
                ->where('usertype', 'f')->where('suspended', false)->orderBy('facname')->get(['facid','facname']);
            $bookings = $private ? [] : DB::table('appointment as a')->join('schedule as s','a.scheduleid','=','s.scheduleid')
                ->join('faculty as f','s.facid','=','f.facid')->where('a.pid', $actor->sid)->orderByDesc('a.appoid')
                ->get(['a.appoid','s.scheduledate','f.facid','f.facname']);
            if (!$private && $request->filled('appoid')) {
                $id = $request->validate(['appoid' => 'integer|min:1'])['appoid'];
                $selectedBooking = $bookings->firstWhere('appoid', $id);
                abort_unless($selectedBooking && $members->contains('facid', $selectedBooking->facid), 404);
            }
            return view('support.new', compact('private', 'members', 'bookings', 'selectedBooking') + $data);
        }
        $query = Concerns::visible($actor);
        if ($request->filled('queue')) {
            $query->whereNotNull('dean_ref')->where('confidential', $request->queue === 'confidential');
        }
        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }
        $items = $query->orderByDesc('updated_at')->orderByDesc('id')->simplePaginate(15)->withQueryString();
        return view('support.index', compact('items') + $data);
    }

    public function create(Request $request)
    {
        abort_unless(College::supportEnabled(), 403);
        $data = $request->validate([
            'channel' => 'required|in:dean,faculty', 'facid' => 'exclude_if:channel,dean|required|integer|min:1',
            'category' => ['required', Rule::in(Appointments::CATEGORIES)], 'body' => 'required|string|max:6000',
            'appoid' => 'exclude_if:channel,dean|nullable|integer|min:1',
            'attachment' => 'bail|nullable|file|max:1024|image|mimetypes:image/jpeg,image/png|dimensions:max_width=4096,max_height=4096',
        ]);
        $id = Concerns::submit($this->authenticatedStudent(), $data);

        return redirect()->route('student.concerns', ['id' => $id])->with('success', 'Concern submitted.');
    }

    public function update(Request $request)
    {
        abort_unless(College::supportEnabled(), 403);
        $actor = $request->attributes->get('role_profile');
        $data = $request->validate([
            'id' => 'required|integer|min:1', 'action' => 'required|string|max:24',
            'status' => ['required', Rule::in(Concerns::STATUS)], 'body' => 'required|string|max:6000',
        ]);
        Concerns::update($actor, $data);
        $params = $data['action'] === 'refer' ? [] : ['id' => $data['id']];

        return redirect()->route($actor->getTable().'.concerns', $params)->with('success', 'Update recorded.');
    }

    public function download(Request $request)
    {
        abort_unless(College::supportEnabled(), 403);
        $actor = $request->attributes->get('role_profile');
        $id = $request->validate(['id' => 'required|integer|min:1'])['id'];
        $file = DB::table('concern_files')->whereIn('concern_id', Concerns::visible($actor)->select('id'))
            ->where('concern_id', $id)->first();
        abort_unless($file, 404);
        Activity::audit($actor, 'concern.download', $id);
        $ext = $file->mime === 'image/png' ? 'png' : 'jpg';

        return response(base64_decode(Crypt::decryptString($file->payload)), 200, [
            'Content-Type' => 'application/octet-stream', 'Content-Disposition' => "attachment; filename=attachment.$ext",
        ]);
    }
}
