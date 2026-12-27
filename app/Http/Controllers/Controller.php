<?php

namespace App\Http\Controllers;

use App\Models\Admin\Admin;
use App\Models\Auth\WebNotification;
use App\Models\Faculty\Faculty;
use App\Models\Student\Student;
use App\Services\Appointments;
use App\Services\College;
use App\Services\Concerns;
use App\Services\Profiles;
use App\Services\RoleSession;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Query\Builder;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Foundation\Bus\DispatchesJobs;
use Illuminate\Foundation\Validation\ValidatesRequests;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller as BaseController;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

class Controller extends BaseController
{
    use AuthorizesRequests, DispatchesJobs, ValidatesRequests;

    protected function redirectToLogin(): RedirectResponse
    {
        return redirect()->route('login');
    }

    protected function authenticatedStudent(): Student
    {
        return request()->attributes->get('role_profile');
    }

    protected function authenticatedFaculty(): Faculty
    {
        return request()->attributes->get('role_profile');
    }

    protected function authenticatedAdmin(): Admin
    {
        return request()->attributes->get('role_profile');
    }

    protected function dashboardActivity(Model $owner): array
    {
        $latest = WebNotification::inbox($owner)->where('is_read', false)
            ->orderByDesc('id')->first(['title', 'created_at']);
        $support = null;
        if (College::supportEnabled()) {
            $query = Concerns::visible($owner)->whereNotIn('status', ['resolved', 'closed'])
                ->selectRaw('count(*) as total');
            if ($owner instanceof Admin) {
                $query->selectRaw('count(case when confidential then 1 end) as confidential')
                    ->selectRaw('count(case when not confidential then 1 end) as escalated');
            }
            $support = $query->first();
        }

        return ['role' => $owner->getTable(), 'latest' => $latest, 'support' => $support];
    }

    /** Values used by legacy list filters and modal links, including the original field spelling. */
    protected function validateList(Request $request): void
    {
        $rules = [
            'action' => 'nullable|string|max:40',
            'error' => 'nullable|string|max:40',
            'search' => 'nullable|string|max:255',
            'sheduledate' => 'nullable|date_format:Y-m-d',
            'docid' => 'nullable|integer|min:1',
            'title' => 'nullable|string|max:255',
        ];
        if ($request->query('id') !== 'none' || !in_array($request->query('action'), ['add-session', 'add'], true)
            || $request->routeIs('student.appointment*')) {
            $rules['id'] = 'nullable|integer|min:1';
        }
        // A POST field must not mask a malformed query parameter used by a dialog.
        validator($request->query(), $rules)->validate();
        if ($request->isMethod('post')) {
            $request->validate($rules);
        }
    }

    protected function facultyDirectory(Request $request): array
    {
        $this->validateList($request);
        $weekdays = [1 => 'Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday', 'Saturday', 'Sunday'];
        $action = $request->query('action');
        $id = $request->query('id');
        $showHours = in_array($action, ['availability', 'view'], true);
        $onlyDialog = $showHours && $request->ajax();

        $query = Faculty::leftJoin('subject as subjects', 'subjects.id', '=', 'faculty.subject')
            ->leftJoin('courses as main_course', 'main_course.id', '=', 'subjects.course_id')
            ->leftJoin('faculty_subjects as fs', 'fs.facid', '=', 'faculty.facid')
            ->leftJoin('subject as extra', 'extra.id', '=', 'fs.subject_id')
            ->leftJoin('courses as extra_course', 'extra_course.id', '=', 'extra.course_id')
            ->select('faculty.facid', 'facname', 'facemail', 'factel', 'profile_pic', 'faculty.subject',
                'subjects.sname as subject_name', 'main_course.name as program', 'extra.sname as extra_name',
                'extra_course.name as extra_program');
        if ($request->routeIs('student.*')) {
            $query->whereNotIn('faculty.facemail', DB::table('webuser')->where('suspended', true)->select('email'));
        }
        if ($onlyDialog) {
            $query->where('faculty.facid', $id);
        }
        if ($request->isMethod('post') && $request->filled('search')) {
            $keyword = $request->input('search');
            $query->where(function ($q) use ($keyword) {
                $q->where('facemail', $keyword)->orWhere('facname', 'LIKE', "%{$keyword}%")
                    ->orWhere('subjects.sname', 'LIKE', "%{$keyword}%")->orWhere('main_course.name','LIKE',"%{$keyword}%")
                    ->orWhereIn('faculty.facid', DB::table('faculty_subjects as links')
                        ->join('subject as sub', 'sub.id', '=', 'links.subject_id')
                        ->leftJoin('courses as c', 'c.id', '=', 'sub.course_id')
                        ->where('sub.sname','LIKE',"%{$keyword}%")->orWhere('c.name','LIKE',"%{$keyword}%")->select('links.facid'));
            });
        }
        $faculties = $query->orderByDesc('faculty.facid')->orderBy('extra.sname')->get()->groupBy('facid')
            ->map(function ($group) {
                $person = $group->first();
                $person->offerings = $group->pluck('extra_name')->prepend($person->subject_name)->filter()->unique()->implode(', ');
                $person->programs = $group->pluck('extra_program')->prepend($person->program)->filter()->unique()->implode(', ');
                return $person;
            })->values();
        $selectedFaculty = $id ? $faculties->firstWhere('facid', $id) : null;
        if ($showHours) {
            abort_unless($selectedFaculty, 404);
        }

        $availability = DB::table('faculty_availability')
            ->whereIntegerInRaw('facid', $faculties->pluck('facid'))
            ->whereBetween('day_of_week', [1, 7])
            ->orderBy('day_of_week');
        // Cards only need the weekdays. Load the intervals when opening a profile.
        $slots = $showHours
            ? $availability->orderBy('start_time')->get(['facid', 'day_of_week', 'start_time', 'end_time'])
            : $availability->distinct()->get(['facid', 'day_of_week']);
        $hours = $slots->groupBy(['facid', 'day_of_week']);

        return compact('action', 'id', 'faculties', 'selectedFaculty', 'showHours', 'onlyDialog', 'hours', 'weekdays');
    }

    protected function staffSchedules(Admin|Faculty $actor): Builder
    {
        $query = DB::table('schedule')
            ->join('faculty', 'schedule.facid', '=', 'faculty.facid')
            ->select('schedule.scheduleid', 'schedule.title', 'faculty.facname',
                'schedule.scheduledate', 'schedule.scheduletime', 'schedule.nop');
        if ($actor instanceof Faculty) {
            $query->where('schedule.facid', $actor->facid);
        }

        return $query;
    }

    /** Resolve dialogs only from the records visible in the current filtered list. */
    protected function staffRecords(Request $request, Admin|Faculty $actor, Collection $records, bool $bookings = false)
    {
        $role = $actor->getTable();
        $action = $request->query('action', '');
        $id = $request->query('id', '');
        $selected = null;
        $attendees = [];
        if ($action === 'drop') {
            $selected = $records->firstWhere($bookings ? 'appoid' : 'scheduleid', $id);
            abort_unless($selected, 404);
        } elseif (!$bookings && $action === 'view') {
            $selected = $records->firstWhere('scheduleid', $id);
            if ($actor instanceof Faculty) {
                $request->validate(['id' => 'required|integer|min:1']);
                abort_unless($selected, 404);
            }
            if ($selected) {
                $attendees = $this->roster($selected->scheduleid);
            }
        }

        return view('shared.staff-records', compact('role', 'bookings', 'action', 'id', 'selected', 'attendees') + [
            $role => $actor,
            ($bookings ? 'appointments' : 'schedules') => $records,
            'facultyList' => $actor instanceof Admin ? DB::table('faculty')->orderBy('facname')->get(['facid', 'facname']) : [],
        ]);
    }

    private function roster(int $scheduleId)
    {
        return DB::table('appointment')
            ->join('student', 'student.sid', '=', 'appointment.pid')
            ->where('appointment.scheduleid', $scheduleId)
            ->whereNotIn('appointment.status', Appointments::RELEASED)
            ->get(['student.sid', 'student.sname', 'student.stel', 'appointment.apponum']);
    }

    protected function subjectOptions()
    {
        return DB::table('subject')->orderBy('sname')->get();
    }

    protected function profileData(Request $request, bool $student = false, bool $admin = false): array
    {
        $rules = [
            'name' => 'required|string|max:255',
            'email' => 'required|string|email|max:255',
            'Tele' => 'required|regex:/^\d{11}$/',
            ($student ? 'address' : 'spec') => 'required|string|max:255',
        ];
        if (!$admin) {
            $rules['profile_pic'] = 'bail|nullable|image|mimes:jpg,jpeg,png,webp|max:2048|dimensions:min_width=1,min_height=1';
        } elseif ($request->routeIs('admin.faculty.add')) {
            $rules['password'] = $this->newPasswordRules();
            $rules['cpassword'] = 'required|same:password';
        } elseif ($request->routeIs('admin.faculty.edit')) {
            $rules['id00'] = 'required|integer|min:1';
            $rules['oldemail'] = 'sometimes|required|string|email|max:255';
        }

        return $request->validate($rules);
    }

    protected function editOwnProfile(Request $request, Profiles $profiles): RedirectResponse
    {
        $actor = $request->attributes->get('role_profile');
        $data = $this->profileData($request, $actor instanceof Student);
        $updated = $profiles->edit($data);
        if ($updated) {
            RoleSession::start($updated, $request->session()->get('usertype'));
        }

        $response = redirect()->route($actor->getTable().'.settings', [
            'action' => 'edit', 'id' => $actor->getKey(), 'error' => $updated ? '4' : '1',
        ]);

        return $updated ? $response : $response->withInput($request->only(
            'name', 'email', 'Tele', $actor instanceof Student ? 'address' : 'spec'
        ));
    }

    protected function deleteOwnProfile(Request $request, Profiles $profiles): RedirectResponse
    {
        $profiles->delete();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return $this->redirectToLogin();
    }

    protected function newPasswordRules(): array
    {
        return ['bail', 'required', 'string', 'min:8', 'not_regex:/\x00/', function ($attribute, $value, $fail) {
            if (config('hashing.driver') === 'bcrypt' && strlen($value) > 72) {
                $fail('The password must be at most 72 bytes.');
            }
        }];
    }

    protected function hashPassword(string $plainPassword): string
    {
        return Hash::make($plainPassword);
    }

    protected function passwordIsHashed(?string $storedPassword): bool
    {
        if (!$storedPassword) {
            return false;
        }

        return !empty(password_get_info($storedPassword)['algo']);
    }

    protected function verifyPassword(string $plainPassword, ?string $storedPassword): bool
    {
        if (!$storedPassword) {
            return false;
        }

        if ($this->passwordIsHashed($storedPassword)) {
            return Hash::check($plainPassword, $storedPassword);
        }

        // Do not treat unsupported or damaged modular password hashes as plaintext.
        return $storedPassword[0] !== '$' && hash_equals($storedPassword, $plainPassword);
    }
}
