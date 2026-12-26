<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Services\Profiles;
use App\Services\Appointments;
use App\Services\Scheduling;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class AdminController extends Controller
{
    public function dashboard()
    {
        $admin = $this->authenticatedAdmin();

        $today = date('Y-m-d');
        $nextweek = date("Y-m-d", strtotime("+1 week"));

        // Get counts
        $facultyCount = DB::table('faculty')->count();
        $studentCount = DB::table('student')->count();
        $appointmentCount = DB::table('appointment')->where('appodate', $today)->count();
        $scheduleCount = DB::table('schedule')->where('scheduledate', $today)->count();

        // Get upcoming appointments
        $upcomingAppointments = DB::table('schedule')
            ->join('appointment', 'schedule.scheduleid', '=', 'appointment.scheduleid')
            ->join('student', 'student.sid', '=', 'appointment.pid')
            ->join('faculty', 'schedule.facid', '=', 'faculty.facid')
            ->select('appointment.appoid', 'appointment.status', 'schedule.scheduleid', 'schedule.title', 'faculty.facname', 'student.sname', 'schedule.scheduledate', 'schedule.scheduletime', 'appointment.apponum', 'appointment.appodate')
            ->whereIn('appointment.status', Appointments::OPEN)
            ->where('schedule.scheduledate', '>=', $today)
            ->where('schedule.scheduledate', '<=', $nextweek)
            ->orderBy('schedule.scheduledate')
            ->orderBy('schedule.scheduletime')
            ->get();

        // Get upcoming sessions
        $upcomingSessions = DB::table('schedule')
            ->join('faculty', 'schedule.facid', '=', 'faculty.facid')
            ->select('schedule.scheduleid', 'schedule.title', 'faculty.facname', 'schedule.scheduledate', 'schedule.scheduletime', 'schedule.nop')
            ->where('schedule.scheduledate', '>=', $today)
            ->where('schedule.scheduledate', '<=', $nextweek)
            ->orderBy('schedule.scheduledate')
            ->orderBy('schedule.scheduletime')
            ->get();

        $pending = DB::table('appointment')->where('status','pending')->count();
        $trend = DB::table('concerns')->where('created_at', '>=', now()->startOfMonth())
            ->where(fn ($q) => $q->whereNull('dean_ref')->orWhere('dean_ref', \App\Services\Activity::ref($admin)))
            ->selectRaw("count(*) as total, count(case when status in ('resolved', 'closed') then 1 end) as resolved")->first();

        return view('admin.dashboard', compact('pending', 'trend',
            'admin', 'today', 'nextweek', 'facultyCount', 'studentCount', 'appointmentCount', 'scheduleCount', 'upcomingAppointments', 'upcomingSessions'
        ));
    }

    public function faculty(Request $request)
    {
        $admin = $this->authenticatedAdmin();
        $directory = $this->facultyDirectory($request) + ['role' => 'admin', 'admin' => $admin];
        if ($directory['onlyDialog']) {
            return view('shared.faculty-hours', $directory);
        }

        $action = $directory['action'];
        if ($action === 'drop') {
            abort_unless($directory['selectedFaculty'], 404);
        }

        return view('admin.faculty', $directory + [
            'error_1' => $request->query('error', '0'),
            'subjects' => in_array($action, ['add', 'edit'], true) ? $this->subjectOptions() : [],
            'facultyList' => $request->isMethod('post') && $request->filled('search')
                ? DB::table('faculty')->get(['facname', 'facemail']) : $directory['faculties'],
        ]);
    }

    public function addFaculty(Request $request, Profiles $profiles)
    {
        $created = $profiles->addFaculty($this->profileData($request, false, true));

        $response = redirect('/admin/faculty?action=add&id=none&error='.($created ? '4' : '1'));

        return $created ? $response : $response->withInput($request->only('name', 'email', 'Tele', 'spec'));
    }

    public function editFaculty(Request $request, Profiles $profiles)
    {
        $data = $this->profileData($request, false, true);
        $updated = $profiles->edit($data, $data['id00']);

        $response = redirect('/admin/faculty?action=edit&id='.$data['id00'].'&error='.($updated ? '4' : '1'));

        return $updated ? $response : $response->withInput($request->only('name', 'email', 'Tele', 'spec'));
    }

    public function deleteFaculty(Request $request, Profiles $profiles)
    {
        $id = $request->validate(['id' => 'required|integer|min:1'])['id'];
        $profiles->delete($id);

        return redirect('/admin/faculty');
    }

    private function filteredRecords(Request $request, \Illuminate\Database\Query\Builder $query)
    {
        if (!$request->isMethod('post')) {
            return $query->orderByDesc('schedule.scheduledate')->get();
        }
        if ($request->filled('sheduledate')) {
            $query->where('schedule.scheduledate', $request->input('sheduledate'));
        }
        if ($request->filled('docid')) {
            $query->where('faculty.facid', $request->input('docid'));
        }

        return $query->get();
    }

    public function schedule(Request $request)
    {
        $this->validateList($request);
        $admin = $this->authenticatedAdmin();

        $today = date('Y-m-d');
        $action = $request->query('action', '');
        $id = $request->query('id', '');
        $nameget = '';

        $facultyList = DB::table('faculty')->orderBy('facname')->get(['facid', 'facname']);

        $query = DB::table('schedule')
            ->join('faculty', 'schedule.facid', '=', 'faculty.facid')
            ->select('schedule.scheduleid', 'schedule.title', 'faculty.facname', 'schedule.scheduledate', 'schedule.scheduletime', 'schedule.nop');

        $schedules = $this->filteredRecords($request, $query);

        $sessionDetails = $schedules->firstWhere('scheduleid', $id);
        $appointments = [];
        if ($action === 'drop') {
            abort_unless($sessionDetails, 404);
            $nameget = $sessionDetails->title;
        }
        if ($action === 'view' && $sessionDetails) {
            $appointments = $this->roster($sessionDetails->scheduleid);
        }

        return view('admin.schedule', compact(
            'admin', 'today', 'action', 'id', 'nameget', 'facultyList', 'schedules', 'sessionDetails', 'appointments'
        ));
    }

    public function deleteSession(Request $request, Scheduling $scheduling)
    {
        $actor = $this->authenticatedAdmin();

        $data = $request->validate(['id' => 'required|integer|min:1']);
        $scheduling->deleteSession($actor, $data['id']);

        return redirect('/admin/schedule');
    }

    public function appointment(Request $request)
    {
        $this->validateList($request);
        $admin = $this->authenticatedAdmin();

        $today = date('Y-m-d');
        $action = $request->query('action', '');
        $id = $request->query('id', '');
        $nameget = '';
        $session = $apponum = '';

        $facultyList = DB::table('faculty')->orderBy('facname')->get(['facid', 'facname']);

        $query = DB::table('appointment')
            ->join('schedule', 'schedule.scheduleid', '=', 'appointment.scheduleid')
            ->join('student', 'student.sid', '=', 'appointment.pid')
            ->join('faculty', 'schedule.facid', '=', 'faculty.facid')
            ->select('appointment.appoid', 'appointment.status', 'schedule.scheduleid', 'schedule.title', 'faculty.facname', 'student.sname', 'schedule.scheduledate', 'schedule.scheduletime', 'appointment.apponum', 'appointment.appodate')
            ->whereNotIn('appointment.status', ['expired']);

        $appointments = $this->filteredRecords($request, $query);

        if ($action === 'drop') {
            $record = $appointments->firstWhere('appoid', $id);
            abort_unless($record, 404);
            $nameget = $record->sname;
            $session = $record->title;
            $apponum = $record->apponum;
        }

        return view('admin.appointment', compact(
            'admin', 'today', 'action', 'id', 'nameget', 'session', 'apponum', 'facultyList', 'appointments'
        ));
    }

    public function deleteAppointment(Request $request)
    {
        $id = $request->validate(['id' => 'required|integer|min:1'])['id'];
        Appointments::change($this->authenticatedAdmin(), $id, 'cancel');
        return redirect('/admin/appointment');
    }

    public function student(Request $request)
    {
        $this->validateList($request);
        $admin = $this->authenticatedAdmin();

        $today = date('Y-m-d');
        $action = $request->query('action', '');
        $id = $request->query('id', '');

        $query = DB::table('student')->select('sid', 'sname', 'semail', 'stel', 'profile_pic');
        $searching = $request->isMethod('post') && $request->filled('search');
        if ($searching) {
            $keyword = $request->input('search');
            $query->where('semail', $keyword)->orWhere('sname', 'like', "%$keyword%");
        } else {
            $query->orderByDesc('sid');
        }
        $students = $query->get();
        $studentDataList = $searching ? DB::table('student')->get(['sname', 'semail']) : $students;
        $studentDetails = $action === 'view' && $id
            ? DB::table('student')->where('sid', $id)->first(['sid', 'sname', 'semail', 'stel', 'profile_pic', 'sdob', 'saddress'])
            : null;

        if ($studentDetails) {
            \App\Services\Activity::audit($admin, 'student.view', $studentDetails->sid);
        }

        return view('admin.student', compact(
            'admin', 'today', 'action', 'id', 'students', 'studentDetails', 'studentDataList'
        ));
    }

    public function settings(Request $request)
    {
        $this->validateList($request);
        $admin = $this->authenticatedAdmin();
        $today = date('Y-m-d');

        return view('admin.settings', compact('admin', 'today'));
    }
}
