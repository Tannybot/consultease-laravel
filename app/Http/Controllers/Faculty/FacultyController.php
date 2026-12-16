<?php

namespace App\Http\Controllers\Faculty;

use App\Http\Controllers\Controller;
use App\Services\Scheduling;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use App\Models\Auth\WebUser;
use Illuminate\Support\Facades\Session;
use Illuminate\Support\Facades\DB;

class FacultyController extends Controller
{
    public function dashboard()
    {
        $faculty = $this->authenticatedFaculty();
        if (!$faculty) {
            return $this->redirectToLogin();
        }

        $today = date('Y-m-d');

        $nextweek = date("Y-m-d", strtotime("+1 week"));

        // Fetch Upcoming Sessions for this week
        $upcomingSessions = DB::table('schedule')
            ->join('faculty', 'schedule.facid', '=', 'faculty.facid')
            ->where('schedule.facid', $faculty->facid)
            ->where('schedule.scheduledate', '>=', $today)
            ->where('schedule.scheduledate', '<=', $nextweek)
            ->orderBy('schedule.scheduledate', 'desc')
            ->get();

        return view('faculty.dashboard', compact('faculty', 'today', 'upcomingSessions'));
    }

    public function appointment(Request $request)
    {
        $faculty = $this->authenticatedFaculty();
        if (!$faculty) {
            return $this->redirectToLogin();
        }

        $today = date('Y-m-d');

        // Limit the page payload to the month rendered by the calendar.
        $endOfMonth = date('Y-m-t');
        $schedules = [];
        $scheduleRecords = DB::table('schedule')
            ->where('facid', $faculty->facid)
            ->whereBetween('scheduledate', [$today, $endOfMonth])
            ->orderBy('scheduledate', 'asc')
            ->orderBy('scheduletime', 'asc')
            ->get();

        foreach ($scheduleRecords as $row) {
            $date = $row->scheduledate;
            if (!isset($schedules[$date])) {
                $schedules[$date] = [];
            }
            $schedules[$date][] = (array)$row;
        }

        // Fetch appointments grouped by date
        $appointments = [];
        $appointmentRecords = DB::table('schedule')
            ->join('appointment', 'schedule.scheduleid', '=', 'appointment.scheduleid')
            ->join('student', 'student.sid', '=', 'appointment.pid')
            ->where('schedule.facid', $faculty->facid)
            ->whereBetween('schedule.scheduledate', [$today, $endOfMonth])
            ->whereNotIn('appointment.status', ['done', 'canceled', 'expired'])
            ->select(
            'appointment.appoid', 'schedule.scheduleid', 'schedule.title',
            'student.sname', 'schedule.scheduledate', 'schedule.scheduletime',
            'appointment.apponum', 'appointment.appodate'
        )
            ->orderBy('schedule.scheduledate', 'asc')
            ->orderBy('schedule.scheduletime', 'asc')
            ->get();

        foreach ($appointmentRecords as $row) {
            $date = $row->scheduledate;
            if (!isset($appointments[$date])) {
                $appointments[$date] = [];
            }
            $appointments[$date][] = (array)$row;
        }

        $id = $request->query('id', '');
        $action = $request->query('action', '');
        $nameget = $request->query('name', '');
        $apponum = $request->query('apponum', '');

        return view('faculty.appointment', compact(
            'faculty', 'today', 'schedules', 'appointments', 'id', 'action', 'nameget', 'apponum'
        ));
    }

    private function assignedAppointment(int $id)
    {
        $faculty = $this->authenticatedFaculty();
        abort_unless($faculty, 403);

        return DB::table('appointment')->where('appoid', $id)
            ->whereIn('scheduleid', DB::table('schedule')->select('scheduleid')->where('facid', $faculty->facid));
    }

    public function deleteAppointment(Request $request)
    {
        $data = $request->validate(['appoid' => 'required|integer|min:1']);
        abort_unless($this->assignedAppointment($data['appoid'])->delete(), 404);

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
        $booking->update(['status' => 'done']);

        return redirect()->route('faculty.appointment');
    }

    public function submitReview(Request $request)
    {
        // Simple mock review functionality.
        return redirect()->route('faculty.appointment')->with('review', 'success');
    }

    public function schedule(Request $request)
    {
        $faculty = $this->authenticatedFaculty();
        if (!$faculty) {
            return $this->redirectToLogin();
        }

        $today = date('Y-m-d');

        $query = DB::table('schedule')
            ->join('faculty', 'schedule.facid', '=', 'faculty.facid')
            ->where('faculty.facid', $faculty->facid);

        if ($request->isMethod('post') && $request->has('sheduledate') && !empty($request->input('sheduledate'))) {
            $sheduledate = $request->input('sheduledate');
            $query->where('schedule.scheduledate', $sheduledate);
        }

        $schedules = $query->orderBy('schedule.scheduledate', 'asc')->get();

        $action = $request->query('action', '');
        $id = $request->query('id', '');
        $nameget = $request->query('name', '');

        $sessionDetails = null;
        $sessionStudents = [];

        if ($action === 'view') {
            $request->validate(['id' => 'required|integer|min:1']);
            $sessionDetails = DB::table('schedule')
                ->join('faculty', 'schedule.facid', '=', 'faculty.facid')
                ->where('schedule.facid', $faculty->facid)
                ->where('schedule.scheduleid', $id)
                ->select('schedule.*', 'faculty.facname')->first();
            abort_unless($sessionDetails, 404);

            $sessionStudents = DB::table('appointment')
                ->join('student', 'student.sid', '=', 'appointment.pid')
                ->where('appointment.scheduleid', $id)
                ->select('student.sid', 'student.sname', 'student.stel', 'appointment.apponum')
                ->get();
        }

        return view('faculty.schedule', compact(
            'faculty', 'today', 'schedules', 'action', 'id', 'nameget', 'sessionDetails', 'sessionStudents'
        ));
    }

    public function deleteSession(Request $request, Scheduling $scheduling)
    {
        $actor = $this->authenticatedFaculty();
        if (!$actor) { return $this->redirectToLogin(); }

        $data = $request->validate(['id' => 'required|integer|min:1']);
        $scheduling->deleteSession($actor, $data['id']);

        return redirect()->route('faculty.schedule');
    }

    public function student()
    {
        $faculty = $this->authenticatedFaculty();
        if (!$faculty) {
            return $this->redirectToLogin();
        }

        $today = date('Y-m-d');
        $message = 'Student records are managed by the administration. Faculty members can continue using appointments and schedules from the dashboard.';

        return view('faculty.student', compact('faculty', 'today', 'message'));
    }

    public function settings(Request $request)
    {
        $faculty = $this->authenticatedFaculty();
        if (!$faculty) {
            return $this->redirectToLogin();
        }
        $useremail = $faculty->facemail;

        $today = date('Y-m-d');
        $action = $request->query('action', $request->input('action', ''));
        $id = (string) $faculty->facid;
        $error_1 = $request->query('error', '0');
        $nameget = $request->query('name', $request->input('name', ''));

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
                ->whereIn('appointment.status', ['done', 'expired']);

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

        $subjects = $this->subjectOptions();

        $webuser = WebUser::where('email', $useremail)->first();

        return view('faculty.settings', compact(
            'faculty', 'today', 'action', 'id', 'error_1', 'nameget', 'availabilities', 'bookings', 'subjects', 'request', 'webuser'
        ));
    }

    public function editFaculty(Request $request)
    {
        $faculty = $this->authenticatedFaculty();
        if (!$faculty) {
            return $this->redirectToLogin();
        }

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
                    $slots[] = [
                        'facid' => $faculty->facid, 'day_of_week' => $day,
                        'start_time' => $start, 'end_time' => $end,
                    ];
                }
            }

            DB::transaction(function () use ($faculty, $slots) {
                abort_unless(DB::table('faculty')->where('facid', $faculty->facid)->lockForUpdate()->first(), 404);
                DB::table('faculty_availability')->where('facid', $faculty->facid)->delete();
                if ($slots) {
                    DB::table('faculty_availability')->insert($slots);
                }
            });

            return redirect()->route('faculty.settings')->with('success', 'Availability updated');
        }
        else {
            $request->validate([
                'name' => 'required|string|max:255',
                'email' => 'required|email|max:255',
                'Tele' => 'required|regex:/^\d{11}$/',
                'spec' => 'required|string|max:255',
                'password' => 'required|string|min:8',
                'cpassword' => 'required|same:password',
                'profile_pic' => 'nullable|image|mimes:jpg,jpeg,png,webp|max:2048',
            ]);

            $id = $faculty->facid;
            $name = $request->input('name');
            $oldemail = $faculty->facemail;
            $email = $request->input('email');
            $tele = $request->input('Tele');
            $spec = $request->input('spec');
            $password = $request->input('password');
            $cpassword = $request->input('cpassword');
            $subjectId = $this->resolveSubjectId($spec);

            if (!$subjectId) {
                return redirect('/faculty/settings?action=edit&id=' . $id . '&error=3');
            }

            $updateData = [
                'facname' => $name,
                'facpassword' => $this->hashPassword($password),
                'factel' => $tele,
                'subject' => $subjectId
            ];

            if ($request->hasFile('profile_pic')) {
                $path = $request->file('profile_pic')->store('profile_pictures', 'public');
                $updateData['profile_pic'] = $path;
            }

            if ($password == $cpassword) {
                $existingUser = DB::table('webuser')->where('email', $email)->first();
                if ($existingUser == null || $email == $oldemail) {
                    DB::table('webuser')->where('email', $oldemail)->update(['email' => $email]);
                    $updateData['facemail'] = $email;
                    DB::table('faculty')->where('facid', $id)->update($updateData);
                    Session::put('user', $email);
                    return redirect('/faculty/settings?action=edit&id=' . $id . '&error=4');
                }
                else {
                    return redirect('/faculty/settings?action=edit&id=' . $id . '&error=1');
                }
            }
            else {
                return redirect('/faculty/settings?action=edit&id=' . $id . '&error=2');
            }
        }
    }

    public function deleteAccount(Request $request)
    {
        $faculty = $this->authenticatedFaculty();
        if ($faculty) {
            DB::table('webuser')->where('email', $faculty->facemail)->delete();
            $faculty->delete();
        }
        Session::flush();
        $request->session()->invalidate();
        $request->session()->regenerateToken();
        return $this->redirectToLogin();
    }
}
