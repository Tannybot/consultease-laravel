<?php

namespace App\Http\Controllers;

use App\Models\Auth\WebNotification;
use App\Services\Activity;
use App\Services\College;
use App\Services\RoleSession;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class AdministrationController extends Controller
{
    public function accounts(Request $request)
    {
        $request->validate(['search' => 'nullable|string|max:120', 'edit' => 'nullable|integer|min:1']);
        $admin = $this->authenticatedAdmin();
        $query = DB::table('webuser as w')
            ->leftJoin('student as s', fn ($join) => $join->on('s.semail', '=', 'w.email')->where('w.usertype', 's'))
            ->leftJoin('faculty as f', fn ($join) => $join->on('f.facemail', '=', 'w.email')->where('w.usertype', 'f'))
            ->whereIn('w.usertype', ['s','f'])->where(fn ($q) => $q->whereNotNull('sid')->orWhereNotNull('facid'))
            ->select('w.email', 'w.suspended', 'w.usertype', 's.sid', 'f.facid', 's.sname', 'f.facname');
        if ($request->filled('search')) {
            $term = '%'.$request->input('search').'%';
            $query->where(fn ($q) => $q->where('s.sname','like',$term)->orWhere('f.facname','like',$term)->orWhere('w.email','like',$term));
        }
        $items = $query->orderBy('w.email')->simplePaginate(20)->withQueryString();
        $courses = DB::table('courses')->orderBy('name')->get();
        $entry = null;
        if ($request->filled('edit')) {
            $entry = DB::table('student')->where('sid', $request->input('edit'))
                ->first(['sid','semail','sname','course_id','stel','saddress','sdob']);
            abort_unless($entry, 404);
            Activity::audit($admin, 'student.view', $entry->sid);
        }
        return view('admin.accounts', compact('items','admin','entry','courses'));
    }

    public function student(Request $request)
    {
        $data = $request->validate([
            'id' => 'nullable|integer|min:1', 'name' => 'required|string|max:200',
            'email' => 'required|email|max:255', 'Tele' => 'nullable|regex:/^\d{11}$/',
            'address' => 'nullable|string|max:255', 'dob' => 'nullable|date_format:Y-m-d|before_or_equal:today',
            'course_id' => 'nullable|integer|exists:courses,id',
        ]);
        if (empty($data['id'])) {
            $data += $request->validate([
                'password' => $this->newPasswordRules(), 'cpassword' => 'required|same:password',
                'email' => 'unique:webuser,email|unique:student,semail|unique:faculty,facemail|unique:admin,aemail',
            ]);
        }
        DB::transaction(function () use ($data) {
            $email = $data['email'];
            $values = [
                'sname' => $data['name'], 'stel' => $data['Tele'] ?? null, 'sdob' => $data['dob'] ?? null,
                'saddress' => $data['address'] ?? null, 'course_id' => $data['course_id'] ?? null,
            ];
            if ($id = $data['id'] ?? null) {
                $row = DB::table('student')->where('sid', $id)->lockForUpdate()->first(['semail']);
                abort_unless($row && $row->semail === $email, 409);
                DB::table('student')->where('sid', $id)->update($values);
                $event = 'student.edit';
            } else {
                DB::table('webuser')->insert(['email' => $email, 'usertype' => 's']);
                WebNotification::retire('student', $email);
                $id = DB::table('student')->insertGetId($values + [
                    'semail' => $email, 'spassword' => $this->hashPassword($data['password']),
                ], 'sid');
                $event = 'student.create';
            }
            Activity::audit($this->authenticatedAdmin(), $event, $id);
        });

        return redirect()->route('admin.accounts')->with('success', 'Student saved.');
    }

    public function access(Request $request)
    {
        $data = $request->validate(['id' => 'required|integer|min:1', 'type' => 'required|in:s,f', 'suspend' => 'required|boolean']);
        DB::transaction(function () use ($data) {
            [$table,$pk,$column] = $data['type'] === 's' ? ['student','sid','semail'] : ['faculty','facid','facemail'];
            $email = DB::table($table)->where($pk, $data['id'])->lockForUpdate()->value($column);
            abort_unless($email && DB::table($table)->where($column, $email)->count() === 1, 404);
            $updated = DB::table('webuser')->where('email', $email)->where('usertype', $data['type'])
                ->where('suspended', !(bool) $data['suspend'])->increment('session_version', 1, ['suspended' => (bool) $data['suspend']]);
            abort_unless($updated, 409);
            Activity::audit($this->authenticatedAdmin(), $table.($data['suspend'] ? '.suspend' : '.restore'), $data['id']);
        });

        return back()->with('success', 'Account access updated.');
    }

    public function settings(Request $request)
    {
        $data = $request->validate([
            'setting' => ['required', 'string', Rule::in(['support', ...array_keys(College::OPTIONS)])],
            'enabled' => 'required|boolean',
        ]);
        if ($data['setting'] === 'support') {
            abort_unless(config('college.support') === 'managed', 403);
            if ($data['enabled']) {
                $request->validate(['approval' => 'accepted']);
            }
        }
        DB::transaction(function () use ($data) {
            if ($data['setting'] === 'support') {
                $actor = RoleSession::current(false, true);
                abort_unless($actor && $actor->is(College::dean(true)), 403);
            }
            DB::table('college_settings')->updateOrInsert(['setting' => $data['setting']], ['enabled' => (bool) $data['enabled']]);
            Activity::audit($this->authenticatedAdmin(), $data['setting'].($data['enabled'] ? '.enabled' : '.disabled'));
        });
        return back()->with('success', 'Permission saved.');
    }

    public function audit(Request $request)
    {
        $request->validate(['event' => 'nullable|string|max:64', 'day' => 'nullable|date_format:Y-m-d']);
        $admin = $this->authenticatedAdmin();
        $query = DB::table('audit_events')->orderByDesc('id');
        if ($request->filled('event')) {
            $query->where('event', 'like', '%'.$request->input('event').'%');
        }
        if ($request->filled('day')) {
            $query->whereDate('created_at', $request->input('day'));
        }
        $items = $query->simplePaginate(25)->withQueryString();

        return view('admin.audit', compact('admin','items'));
    }
}
