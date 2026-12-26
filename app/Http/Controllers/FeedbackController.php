<?php

namespace App\Http\Controllers;

use App\Services\Activity;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;

class FeedbackController extends Controller
{
    public function store(Request $request)
    {
        $actor = $request->attributes->get('role_profile');
        $role = $actor->getTable();
        $data = $request->validate([
            'appoid' => 'required|integer|min:1', 'rating' => 'required|integer|between:1,5',
            'comments' => 'nullable|string|max:1000',
        ]);
        DB::transaction(function () use ($data, $actor, $role) {
            $row = DB::table('appointment as a')->join('schedule as s', 'a.scheduleid', '=', 's.scheduleid')
                ->where('appoid', $data['appoid'])->where($role === 'student' ? 'pid' : 'facid', $actor->getKey())
                ->lockForUpdate()->first(['a.status','s.facid','a.pid','a.appoid']);
            abort_unless($row, 404);
            abort_unless(in_array($row->status, ['completed', 'done']), 409);
            $key = ['appoid' => $row->appoid, 'author' => $role];
            abort_if(DB::table('feedback')->where($key)->exists(), 409);
            $id = DB::table('feedback')->insertGetId($key + [
                'rating' => $data['rating'], 'created_at' => now(),
                'comments' => empty($data['comments']) ? null : Crypt::encryptString($data['comments']),
            ]);
            $student = $role === 'student';
            Activity::notify($student ? 'faculty' : 'student', $student ? $row->facid : $row->pid,
                'Consultation feedback', 'Review feedback in Consultations.', 'feedback.'.$id);
        });

        return redirect()->route($role.'.appointment')->with('success', 'Feedback saved.');
    }
}
