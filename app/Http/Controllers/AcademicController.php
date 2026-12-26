<?php

namespace App\Http\Controllers;

use App\Services\Activity;
use App\Services\College;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class AcademicController extends Controller
{
    public function index(Request $request)
    {
        $actor = $request->attributes->get('role_profile');
        $role = $actor->getTable();
        $request->validate(['facid' => 'nullable|integer|min:1', 'search' => 'nullable|string|max:150']);
        $members = $role === 'admin' ? DB::table('faculty')->orderBy('facname')->get(['facid','facname','subject']) : collect([$actor]);
        $member = $role === 'admin' ? $members->firstWhere('facid', $request->input('facid')) : $actor;
        if ($role === 'admin' && $request->filled('facid')) {
            abort_unless($member, 404);
        }
        $assigned = $member ? DB::table('faculty_subjects')->where('facid', $member->facid)->pluck('subject_id') : collect();
        $courses = DB::table('courses')->orderBy('name')->get();
        $subjects = DB::table('subject')->orderBy('sname')->get();
        $canAssign = $role === 'admin' || College::enabled('faculty_subjects');
        $catalog = $subjects->filter(fn ($s) => !$request->filled('search')
            || mb_stripos($s->sname, $request->input('search')) !== false);

        return view('shared.academics', compact('role','members','member','assigned','courses','subjects','catalog','canAssign') + [$role => $actor]);
    }

    public function assign(Request $request)
    {
        $actor = $request->attributes->get('role_profile');
        $self = $actor->getTable() === 'faculty';
        $data = $request->validate([
            'facid' => $self ? 'exclude' : 'required|integer|min:1',
            'primary' => 'required|integer|min:1|exists:subject,id',
            'subjects' => 'nullable|array|max:200', 'subjects.*' => 'integer|min:1|distinct|exists:subject,id',
        ]);
        $id = $self ? $actor->facid : $data['facid'];
        DB::transaction(function () use ($id, $actor, $data, $self) {
            abort_if($self && !College::enabled('faculty_subjects'), 403);
            abort_unless(DB::table('faculty')->where('facid', $id)->lockForUpdate()->first(), 404);
            abort_unless(DB::table('subject')->where('id', $data['primary'])->lockForUpdate()->first(), 409);
            DB::table('faculty')->where('facid', $id)->update(['subject' => $data['primary']]);
            DB::table('faculty_subjects')->where('facid', $id)->delete();
            $extra = collect($data['subjects'] ?? [])->reject(fn ($sid) => $sid == $data['primary'])
                ->map(fn ($sid) => ['facid' => $id, 'subject_id' => $sid])->values()->all();
            if ($extra) {
                DB::table('faculty_subjects')->insert($extra);
            }
            Activity::audit($actor, 'subjects.assigned', $id);
        });

        return back()->with('success', 'Assignments saved.');
    }

    public function catalog(Request $request)
    {
        $data = $request->validate([
            'entity' => 'required|in:course,subject', 'action' => 'required|in:create,edit,remove',
            'id' => 'required_unless:action,create|nullable|integer|min:1',
            'name' => 'required_unless:action,remove|nullable|string|max:150',
            'course_id' => 'nullable|integer|min:1|exists:courses,id',
        ]);
        $subject = $data['entity'] === 'subject';
        $table = $subject ? 'subject' : 'courses';
        $name = $subject ? 'sname' : 'name';
        $id = $data['action'] === 'create' ? null : $data['id'];
        if ($data['action'] !== 'remove') {
            $request->validate(['name' => [Rule::unique($table, $name)->ignore((int) $id)]]);
        }
        DB::transaction(function () use ($id, $subject, $table, $name, $data) {
            if ($id) {
                abort_unless(DB::table($table)->lockForUpdate()->find($id), 404);
            }
            if ($data['action'] === 'remove') {
                $used = $subject
                    ? DB::table('faculty')->where('subject', $id)->exists() || DB::table('faculty_subjects')->where('subject_id', $id)->exists()
                    : DB::table('student')->where('course_id', $id)->exists() || DB::table('subject')->where('course_id', $id)->exists();
                abort_if($used, 409);
                DB::table($table)->where('id', $id)->delete();
            } else {
                $values = [$name => $data['name']];
                if ($subject) {
                    $values['course_id'] = $data['course_id'] ?? null;
                }
                if ($id) {
                    DB::table($table)->where('id', $id)->update($values);
                } else {
                    $id = DB::table($table)->insertGetId($values);
                }
            }
            Activity::audit($this->authenticatedAdmin(), $data['entity'].'.'.$data['action'], $id);
        });

        return back()->with('success', 'Academic records updated.');
    }
}
