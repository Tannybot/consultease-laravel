<?php

namespace App\Http\Controllers\Student;

use App\Http\Controllers\Controller;
use App\Models\Faculty\Faculty;
use App\Services\Profiles;
use App\Services\Scheduling;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class StudentController extends Controller
{
    public function dashboard()
    {
        $student = $this->authenticatedStudent();

        $today = date('Y-m-d');
        $facultyCount = Faculty::count();
        $scheduleCount = DB::table('schedule')->where('scheduledate', $today)->count();

        $upcomingBookings = DB::table('schedule')
            ->join('appointment', 'schedule.scheduleid', '=', 'appointment.scheduleid')
            ->join('faculty', 'schedule.facid', '=', 'faculty.facid')
            ->whereNotIn('appointment.status', ['done', 'canceled', 'expired'])
            ->select('appointment.apponum', 'schedule.title', 'faculty.facname', 'schedule.scheduledate', 'schedule.scheduletime')
            ->where('appointment.pid', $student->sid)
            ->where('schedule.scheduledate', '>=', $today)
            ->orderBy('schedule.scheduledate')
            ->orderBy('schedule.scheduletime')
            ->get();

        return view('student.dashboard', compact(
            'student', 'today', 'facultyCount', 'scheduleCount', 'upcomingBookings'
        ));
    }

    public function faculty(Request $request)
    {
        $this->validateList($request);
        $student = $this->authenticatedStudent();
        $weekdays = [1 => 'Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday', 'Saturday', 'Sunday'];
        $action = $request->query('action');
        $id = $request->query('id');
        $showHours = in_array($action, ['availability', 'view'], true);
        $onlyDialog = $showHours && $request->ajax();

        $query = Faculty::leftJoin('subject as subjects', 'subjects.id', '=', 'faculty.subject')
            ->select('facid', 'facname', 'facemail', 'factel', 'profile_pic', 'faculty.subject', 'subjects.sname as subject_name');
        if ($onlyDialog) {
            $query->where('facid', $id);
        }
        if ($request->isMethod('post') && $request->filled('search')) {
            $keyword = $request->input('search');
            $query->where(function ($q) use ($keyword) {
                $q->where('facemail', $keyword)->orWhere('facname', 'LIKE', "%{$keyword}%")
                    ->orWhere('subjects.sname', 'LIKE', "%{$keyword}%");
            });
        }
        $faculties = $query->orderBy('facid', 'desc')->get();
        $selectedFaculty = $id ? $faculties->firstWhere('facid', $id) : null;
        if ($showHours || $action === 'book') {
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

        if ($onlyDialog) {
            return view('student.faculty-hours', compact('selectedFaculty', 'hours', 'weekdays'));
        }

        return view('student.faculty', compact(
            'student', 'faculties', 'action', 'showHours', 'selectedFaculty', 'hours', 'weekdays'
        ));
    }

    public function schedule(Request $request)
    {
        $this->validateList($request);
        $student = $this->authenticatedStudent();

        $today = date('Y-m-d');
        $query = DB::table('schedule')
            ->join('faculty', 'schedule.facid', '=', 'faculty.facid')
            ->leftJoin('schedule_creators', 'schedule.scheduleid', '=', 'schedule_creators.scheduleid')
            ->select('schedule.*', 'faculty.facname', 'schedule_creators.sid as creator')
            ->where('schedule.scheduledate', '>=', $today);
        $searchQuery = '';

        if ($request->isMethod('post') && $request->filled('docid')) {
            // A directory selection targets one faculty member even if names match.
            $query->where('schedule.facid', $request->input('docid'));
            $searchQuery = $request->input('search', '');
        } elseif ($request->isMethod('post') && $request->has('search')) {
            $keyword = $request->input('search');
            if (!empty($keyword)) {
                $query->where(function ($q) use ($keyword) {
                    $q->where('faculty.facname', 'LIKE', "%{$keyword}%")
                        ->orWhere('schedule.title', 'LIKE', "%{$keyword}%")
                        ->orWhereRaw('CAST(schedule.scheduledate AS CHAR(10)) LIKE ?', ["%{$keyword}%"]);
                });
                $searchQuery = $keyword;
            }
        }

        $schedules = $query->orderBy('schedule.scheduledate', 'asc')->get();
        $allFaculties = Faculty::orderBy('facname', 'asc')->get(['facid', 'facname']);
        $allTitles = $searchQuery === ''
            ? $schedules->keyBy('title')
            : DB::table('schedule')->where('scheduledate', '>=', $today)->distinct()->get(['title']);

        $bookings = DB::table('appointment')
            ->whereIntegerInRaw('scheduleid', $schedules->pluck('scheduleid'))
            ->select('scheduleid')
            ->selectRaw('count(*) as total, count(case when pid = ? then 1 end) as mine', [$student->sid])
            ->selectRaw('max(case when pid = ? then appoid end) as booking_id', [$student->sid])
            ->groupBy('scheduleid')->get()->keyBy('scheduleid');

        foreach ($schedules as $session) {
            $summary = $bookings->get($session->scheduleid);
            $session->total = (int) ($summary->total ?? 0);
            $session->bookingId = $summary->booking_id ?? null;
            $session->canDelete = (int) $session->creator === $student->sid
                && $session->total === (int) ($summary->mine ?? 0);
        }

        $action = $request->query('action', '');
        $error = $request->query('error', '0');
        $id = $request->query('id', '');
        $titleParam = $request->query('title', '');
        $docParam = '';
        if (in_array($action, ['drop', 'delete-session'], true)) {
            $record = $schedules->firstWhere($action === 'drop' ? 'bookingId' : 'scheduleid', $id);
            if ($record) {
                $titleParam = $record->title;
                $docParam = $record->facname;
            } else {
                $action = '';
            }
        }

        return view('student.schedule', compact(
            'student', 'today', 'schedules', 'searchQuery', 'allFaculties', 'allTitles', 'action', 'error', 'id', 'titleParam', 'docParam'
        ));
    }

    public function addSession(Request $request, Scheduling $scheduling)
    {
        $student = $this->authenticatedStudent();

        $data = $request->validate([
            'title' => 'required|string|max:255',
            'purpose' => 'nullable|string|max:1000',
            'docid' => 'required|integer|exists:faculty,facid',
            'nop' => 'required|integer|min:1|max:2147483647',
            'date' => 'required|date_format:Y-m-d|after_or_equal:today',
            'time' => ['required', 'date_format:H:i,H:i:s'],
        ]);
        if (!$scheduling->create($student, $data)) {
            return redirect()->route('student.schedule', ['action' => 'add-session', 'error' => 'availability'])
                ->withInput($data);
        }

        return redirect()->route('student.schedule', ['action' => 'session-added', 'title' => $data['title']]);
    }

    public function deleteSession(Request $request, Scheduling $scheduling)
    {
        $student = $this->authenticatedStudent();

        $data = $request->validate(['scheduleid' => 'required|integer|min:1']);
        $scheduling->deleteSession($student, $data['scheduleid']);

        return redirect()->route('student.schedule')->with('success', 'Session completely deleted.');
    }

    public function deleteAppointment(Request $request, Scheduling $scheduling)
    {
        $student = $this->authenticatedStudent();

        $data = $request->validate(['appoid' => 'required|integer|min:1']);
        $scheduling->cancel($student, $data['appoid']);

        // A confirmation URL points at the booking that was just removed.
        $fromSchedule = parse_url(url()->previous(), PHP_URL_PATH) === parse_url(route('student.schedule'), PHP_URL_PATH);

        return redirect()->route($fromSchedule ? 'student.schedule' : 'student.appointment')
            ->with('success', 'Appointment successfully cancelled.');
    }

    public function appointment(Request $request, Scheduling $scheduling)
    {
        $this->validateList($request);
        $student = $this->authenticatedStudent();

        $action = $request->query('action', '');
        $id = $request->query('id', '');
        if ($action === 'add') {
            $id = $request->validate(['id' => 'required|integer|min:1'])['id'];
            if (!$request->isMethod('post')) {
                $session = DB::table('schedule')->where('scheduleid', $id)->first();
                abort_unless($session, 404);

                return view('shared.confirm-appointment', [
                    'session' => $session,
                    'action' => route('student.appointment.filter', ['action' => 'add', 'id' => $id]),
                    'back' => route('student.schedule'),
                    'label' => 'Book Now',
                ]);
            }
            $error = $scheduling->book($student, $id);

            return $error
                ? redirect()->route('student.schedule')->with('error', $error)
                : redirect()->route('student.appointment')->with('booked_schedule', $id)
                    ->with('success', 'Appointment booked successfully!');
        }

        $today = date('Y-m-d');
        $query = DB::table('schedule')
            ->join('appointment', 'schedule.scheduleid', '=', 'appointment.scheduleid')
            ->join('faculty', 'schedule.facid', '=', 'faculty.facid')
            ->select('appointment.*', 'schedule.title', 'schedule.scheduledate', 'schedule.scheduletime', 'faculty.facname', 'faculty.facemail')
            ->where('appointment.pid', $student->sid)
            ->whereNotIn('appointment.status', ['done', 'canceled', 'expired']);

        if ($request->isMethod('post') && $request->filled('sheduledate')) {
            $query->where('schedule.scheduledate', $request->input('sheduledate'));
        }
        $appointments = $query->orderBy('appointment.appodate', 'asc')->get();
        $booked = session()->has('booked_schedule')
            ? $appointments->firstWhere('scheduleid', session('booked_schedule'))
            : null;
        $titleParam = $docParam = '';
        if ($action === 'drop') {
            $record = $appointments->firstWhere('appoid', $id);
            abort_unless($record, 404);
            $titleParam = $record->title;
            $docParam = $record->facname;
        }

        return view('student.appointment', compact('student', 'today', 'appointments', 'booked', 'action', 'id', 'titleParam', 'docParam'));
    }

    public function settings(Request $request)
    {
        $this->validateList($request);
        $student = $this->authenticatedStudent();

        $today = date('Y-m-d');
        $action = $request->query('action', '');
        $id = (string) $student->sid;
        $error = $request->query('error', '0');
        $viewStudent = null;
        if ($action == 'view' || $action == 'edit') { $viewStudent = $student; }
        $webuser = $student;

        return view('student.settings', compact('student', 'today', 'action', 'id', 'error', 'viewStudent', 'webuser'));
    }

    public function editStudent(Request $request, Profiles $profiles)
    {
        return $this->editOwnProfile($request, $profiles);
    }

    public function deleteAccount(Request $request, Profiles $profiles)
    {
        return $this->deleteOwnProfile($request, $profiles);
    }
}
