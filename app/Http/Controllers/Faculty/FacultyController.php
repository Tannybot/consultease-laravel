<?php

namespace App\Http\Controllers\Faculty;

use App\Http\Controllers\Controller;
use App\Services\Profiles;
use App\Services\Appointments;
use App\Services\Scheduling;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class FacultyController extends Controller
{
    public function dashboard()
    {
        $faculty = $this->authenticatedFaculty();

        $today = date('Y-m-d');

        $nextweek = date("Y-m-d", strtotime("+1 week"));

        // Fetch Upcoming Sessions for this week
        $upcomingSessions = DB::table('schedule')
            ->select('scheduleid', 'title', 'scheduledate', 'scheduletime', 'nop')
            ->where('schedule.facid', $faculty->facid)
            ->where('schedule.scheduledate', '>=', $today)
            ->where('schedule.scheduledate', '<=', $nextweek)
            ->orderBy('schedule.scheduledate')
            ->orderBy('schedule.scheduletime')
            ->get();

        $weekBookings = DB::table('appointment')
            ->whereIntegerInRaw('scheduleid', $upcomingSessions->pluck('scheduleid'))
            ->whereIn('status', Appointments::OPEN)
            ->selectRaw('count(*) as bookings, count(distinct pid) as students')
            ->first();

        $pendingCount = DB::table('appointment')->join('schedule', 'schedule.scheduleid', '=', 'appointment.scheduleid')
            ->where('facid', $faculty->facid)->whereIn('status', ['pending', 'reschedule_requested'])->count();

        return view('faculty.dashboard', compact('faculty', 'today', 'upcomingSessions', 'weekBookings', 'pendingCount'));
    }

    public function appointment(Request $request)
    {
        $this->validateList($request);
        $faculty = $this->authenticatedFaculty();

        $today = date('Y-m-d');

        // Limit the page payload to the month rendered by the calendar.
        $endOfMonth = date('Y-m-t');
        $schedules = DB::table('schedule')
            ->where('facid', $faculty->facid)
            ->whereBetween('scheduledate', [$today, $endOfMonth])
            ->orderBy('scheduledate', 'asc')
            ->orderBy('scheduletime', 'asc')
            ->get(['scheduledate', 'scheduletime', 'title'])
            ->map(fn ($record) => (array) $record)->groupBy('scheduledate')->toArray();

        if ($request->query('action') === 'review') {
            $id = $request->validate(['id' => 'required|integer|min:1'])['id'];
            abort_unless($this->assignedAppointment($id)->exists(), 404);
            return redirect()->route('faculty.consultations', ['id' => $id]);
        }
        $appointmentRecords = DB::table('schedule')
            ->join('appointment', 'schedule.scheduleid', '=', 'appointment.scheduleid')
            ->join('student', 'student.sid', '=', 'appointment.pid')
            ->where('schedule.facid', $faculty->facid)
            ->whereBetween('schedule.scheduledate', [$today, $endOfMonth])
            ->whereIn('appointment.status', Appointments::OPEN)
            ->select('appointment.appoid', 'appointment.status', 'schedule.title', 'student.sname',
                'schedule.scheduledate', 'schedule.scheduletime', 'appointment.apponum')
            ->orderBy('schedule.scheduledate', 'asc')
            ->orderBy('schedule.scheduletime', 'asc')
            ->get();

        $appointments = $appointmentRecords->map(fn ($record) => (array) $record)
            ->groupBy('scheduledate')->toArray();

        $id = $request->query('id', '');
        $action = $request->query('action', '');
        $nameget = $apponum = '';
        if ($action === 'drop') {
            $record = $appointmentRecords->firstWhere('appoid', $id);
            abort_unless($record, 404);
            $nameget = $record->sname;
            $apponum = $record->apponum;
        }

        return view('faculty.appointment', compact(
            'faculty', 'today', 'schedules', 'appointments', 'id', 'action', 'nameget', 'apponum'
        ));
    }

    private function assignedAppointment(int $id)
    {
        $faculty = $this->authenticatedFaculty();

        return DB::table('appointment')->where('appoid', $id)
            ->whereIn('scheduleid', DB::table('schedule')->select('scheduleid')->where('facid', $faculty->facid));
    }

    public function deleteAppointment(Request $request)
    {
        $data = $request->validate(['appoid' => 'required|integer|min:1']);
        Appointments::change($this->authenticatedFaculty(), $data['appoid'], 'cancel');

        return redirect()->route('faculty.appointment');
    }

    public function markDone(Request $request)
    {
        $data = $request->validate(['id' => 'required|integer|min:1']);
        $booking = $this->assignedAppointment($data['id']);
        $scheduleId = $booking->value('scheduleid');
        abort_unless($scheduleId, 404);
        if (!$request->isMethod('post')) {
            $session = DB::table('schedule')->where('scheduleid', $scheduleId)->first();
            abort_unless($session, 404);

            return view('shared.confirm-appointment', [
                'session' => $session,
                'action' => route('faculty.appointment.done', ['id' => $data['id']]),
                'back' => route('faculty.appointment'),
                'label' => 'Mark as done',
            ]);
        }
        $notes = $request->validate([
            'outcome' => 'nullable|string|max:2000',
            'follow_up' => 'nullable|string|max:1000',
        ]);
        Appointments::change($this->authenticatedFaculty(), $data['id'], 'complete', $notes);

        return redirect()->route('faculty.appointment');
    }

    public function schedule(Request $request)
    {
        $this->validateList($request);
        $faculty = $this->authenticatedFaculty();

        $today = date('Y-m-d');

        $query = DB::table('schedule')
            ->join('faculty', 'schedule.facid', '=', 'faculty.facid')
            ->where('faculty.facid', $faculty->facid)
            ->select('schedule.*', 'faculty.facname');

        if ($request->isMethod('post') && $request->has('sheduledate') && !empty($request->input('sheduledate'))) {
            $sheduledate = $request->input('sheduledate');
            $query->where('schedule.scheduledate', $sheduledate);
        }

        if ($request->filled('search')) {
            $query->where('schedule.title', 'like', '%' . $request->input('search') . '%');
        }

        $schedules = $query->orderBy('schedule.scheduledate')->orderBy('schedule.scheduletime')->get();

        $action = $request->query('action', '');
        $id = $request->query('id', '');
        $nameget = '';
        if ($action === 'drop') {
            $record = $schedules->firstWhere('scheduleid', $id);
            abort_unless($record, 404);
            $nameget = $record->title;
        }

        $sessionDetails = null;
        $sessionStudents = [];

        if ($action === 'view') {
            $request->validate(['id' => 'required|integer|min:1']);
            $sessionDetails = $schedules->firstWhere('scheduleid', $id);
            abort_unless($sessionDetails, 404);
            $sessionStudents = $this->roster($sessionDetails->scheduleid);
        }

        return view('faculty.schedule', compact(
            'faculty', 'today', 'schedules', 'action', 'id', 'nameget', 'sessionDetails', 'sessionStudents'
        ));
    }

    public function deleteSession(Request $request, Scheduling $scheduling)
    {
        $actor = $this->authenticatedFaculty();

        $data = $request->validate(['id' => 'required|integer|min:1']);
        $scheduling->deleteSession($actor, $data['id']);

        return redirect()->route('faculty.schedule');
    }

    public function student()
    {
        $faculty = $this->authenticatedFaculty();

        $today = date('Y-m-d');
        $message = 'Student records are managed by the administration. Faculty members can continue using appointments and schedules from the dashboard.';

        return view('faculty.student', compact('faculty', 'today', 'message'));
    }

    public function settings(Request $request)
    {
        $this->validateList($request);
        $faculty = $this->authenticatedFaculty();

        $today = date('Y-m-d');
        $action = $request->query('action', $request->input('action', ''));
        $id = (string) $faculty->facid;
        $error_1 = $request->query('error', '0');
        $request->validate([
            'from_date' => 'nullable|date_format:Y-m-d',
            'to_date' => 'nullable|date_format:Y-m-d',
            'subject' => 'nullable|integer|min:1',
        ]);

        $availabilities = [];
        $bookings = [];

        if ($action == 'availability' && !empty($id)) {
            $availRecords = DB::table('faculty_availability')
                ->where('facid', $id)
                ->orderBy('day_of_week')->orderBy('start_time')
                ->get();
            foreach ($availRecords as $row) {
                $availabilities[$row->day_of_week][] = (array)$row;
            }
        }
        elseif ($action == 'history' && !empty($id)) {
            $query = DB::table('appointment')
                ->join('schedule', 'appointment.scheduleid', '=', 'schedule.scheduleid')
                ->join('faculty', 'schedule.facid', '=', 'faculty.facid')
                ->join('subject', 'faculty.subject', '=', 'subject.id')
                ->select('appointment.appoid', 'appointment.appodate', 'schedule.scheduletime', 'schedule.title', 'subject.sname as subject_name', 'appointment.status')
                ->where('schedule.facid', $id)
                ->whereIn('appointment.status', ['done', 'completed', 'no_show', 'expired']);

            if ($request->has('from_date') && !empty($request->input('from_date'))) {
                $query->where('appointment.appodate', '>=', $request->input('from_date'));
            }
            if ($request->has('to_date') && !empty($request->input('to_date'))) {
                $query->where('appointment.appodate', '<=', $request->input('to_date'));
            }
            if ($request->has('subject') && !empty($request->input('subject'))) {
                $query->where('faculty.subject', $request->input('subject'));
            }

            $bookings = $query->orderBy('appointment.appodate', 'desc')
                ->orderBy('schedule.scheduletime', 'desc')
                ->get();
        }

        $needsOptions = in_array($action, ['edit', 'history'], true);
        $subjects = $needsOptions ? $this->subjectOptions() : collect();
        $faculty->subject_name = $needsOptions
            ? optional($subjects->firstWhere('id', $faculty->subject))->sname
            : DB::table('subject')->where('id', $faculty->subject)->value('sname');

        $webuser = $faculty;

        return view('faculty.settings', compact(
            'faculty', 'today', 'action', 'id', 'error_1', 'availabilities', 'bookings', 'subjects', 'request', 'webuser'
        ));
    }

    public function editFaculty(Request $request, Profiles $profiles)
    {
        $faculty = $this->authenticatedFaculty();

        if ($request->input('action') === 'update_availability') {
            $data = $request->validate([
                'start_time' => 'required|array:1,2,3,4,5,6,7',
                'end_time' => 'required|array:1,2,3,4,5,6,7',
                'start_time.*' => 'required|array',
                'end_time.*' => 'required|array',
                'start_time.*.*' => 'nullable|date_format:H:i,H:i:s',
                'end_time.*.*' => 'nullable|date_format:H:i,H:i:s',
            ]);
            $slots = [];
            foreach (array_keys($data['start_time'] + $data['end_time']) as $day) {
                $starts = $data['start_time'][$day] ?? [];
                $ends = $data['end_time'][$day] ?? [];
                foreach (array_keys($starts + $ends) as $index) {
                    $start = $starts[$index] ?? null;
                    $end = $ends[$index] ?? null;
                    if (!$start && !$end) {
                        continue;
                    }
                    if (!$start || !$end || strtotime($start) >= strtotime($end)) {
                        throw ValidationException::withMessages([
                            'start_time' => 'Enter both times with the end after the start, or clear both to remove the slot.',
                        ]);
                    }
                    foreach ($slots as $other) {
                        if ($day == $other['day_of_week'] && strtotime($start) < strtotime($other['end_time'])
                            && strtotime($end) > strtotime($other['start_time'])) {
                            throw ValidationException::withMessages(['start_time' => 'Weekly intervals cannot overlap.']);
                        }
                    }
                    $slots[] = [
                        'facid' => $faculty->facid, 'day_of_week' => $day,
                        'start_time' => $start, 'end_time' => $end,
                    ];
                }
            }

            DB::transaction(function () use ($faculty, $slots) {
                abort_unless(DB::table('faculty')->where('facid', $faculty->facid)->lockForUpdate()->first(), 404);
                $stored = DB::table('schedule as s')->join('appointment as a', 'a.scheduleid', '=', 's.scheduleid')
                    ->where('facid', $faculty->facid)->whereIn('a.status', Appointments::OPEN)
                    ->where('scheduledate', '>=', date('Y-m-d'))->distinct()->get(['scheduledate','scheduletime']);
                foreach ($stored as $reservation) {
                    $day = date('N', strtotime($reservation->scheduledate));
                    $time = strtotime($reservation->scheduletime);
                    if (!collect($slots)->contains(fn ($slot) => $slot['day_of_week'] == $day
                        && strtotime($slot['start_time']) <= $time && strtotime($slot['end_time']) >= $time)) {
                        throw ValidationException::withMessages(['start_time' => 'Resolve bookings outside these hours first.']);
                    }
                }
                DB::table('faculty_availability')->where('facid', $faculty->facid)->delete();
                if ($slots) {
                    DB::table('faculty_availability')->insert($slots);
                }
            });

            return redirect()->route('faculty.settings')->with('success', 'Availability updated');
        }

        return $this->editOwnProfile($request, $profiles);
    }

    public function deleteAccount(Request $request, Profiles $profiles)
    {
        return $this->deleteOwnProfile($request, $profiles);
    }
}
