<?php

namespace App\Http\Controllers\Student;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\Student\Student;
use App\Models\Faculty\Faculty;
use App\Models\Auth\WebUser;
use Illuminate\Support\Facades\Session;
use Illuminate\Support\Facades\DB;
use App\Services\Scheduling;

class StudentController extends Controller
{
    public function dashboard()
    {
        $student = $this->authenticatedStudent();
        if (!$student) { return $this->redirectToLogin(); }

        $today = date('Y-m-d');
        $facultyCount = Faculty::count();
        $studentCount = Student::count();
        $appointmentCount = DB::table('appointment')->where('appodate', '>=', $today)->count();
        $scheduleCount = DB::table('schedule')->where('scheduledate', $today)->count();

        $upcomingBookings = DB::table('schedule')
            ->join('appointment', 'schedule.scheduleid', '=', 'appointment.scheduleid')
            ->join('student', 'student.sid', '=', 'appointment.pid')
            ->join('faculty', 'schedule.facid', '=', 'faculty.facid')
            ->where('student.sid', $student->sid)
            ->where('schedule.scheduledate', '>=', $today)
            ->orderBy('schedule.scheduledate', 'asc')
            ->get();

        return view('student.dashboard', compact(
            'student', 'today', 'facultyCount', 'studentCount', 'appointmentCount', 'scheduleCount', 'upcomingBookings'
        ));
    }

    public function faculty(Request $request)
    {
        $student = $this->authenticatedStudent();
        if (!$student) { return $this->redirectToLogin(); }

        $query = Faculty::query();
        if ($request->isMethod('post') && $request->has('search')) {
            $keyword = $request->input('search');
            $query->where(function ($q) use ($keyword) {
                $q->where('facemail', $keyword)->orWhere('facname', 'LIKE', "%{$keyword}%");
            });
        }
        $faculties = $query->orderBy('facid', 'desc')->get();
        $subjects = DB::table('subject')->get()->keyBy('id');

        $action = $request->query('action');
        $id = $request->query('id');
        $name = $request->query('name');
        $selectedFaculty = null;
        $availabilities = [];
        $spcil_name = 'Unknown';

        if ($action == 'view' && $id) {
            $selectedFaculty = Faculty::find($id);
            if ($selectedFaculty && isset($subjects[$selectedFaculty->subject])) {
                $spcil_name = $subjects[$selectedFaculty->subject]->sname;
            }
        } elseif ($action == 'availability' && $id) {
            $availabilityRecords = DB::table('faculty_availability')->where('facid', $id)->orderBy('day_of_week')->get();
            foreach ($availabilityRecords as $record) { $availabilities[$record->day_of_week][] = $record; }
        }

        return view('student.faculty', compact(
            'student', 'faculties', 'subjects', 'action', 'id', 'name', 'selectedFaculty', 'spcil_name', 'availabilities'
        ));
    }

    public function schedule(Request $request)
    {
        $student = $this->authenticatedStudent();
        if (!$student) { return $this->redirectToLogin(); }

        $today = date('Y-m-d');
        $query = DB::table('schedule')
            ->join('faculty', 'schedule.facid', '=', 'faculty.facid')
            ->leftJoin('schedule_creators', 'schedule.scheduleid', '=', 'schedule_creators.scheduleid')
            ->select('schedule.*', 'faculty.facname', 'schedule_creators.sid as creator')
            ->where('schedule.scheduledate', '>=', $today);
        $searchQuery = '';
        $searchType = "All";

        if ($request->isMethod('post') && $request->has('search')) {
            $keyword = $request->input('search');
            if (!empty($keyword)) {
                $query->where(function ($q) use ($keyword) {
                    $q->where('faculty.facname', 'LIKE', "%{$keyword}%")
                        ->orWhere('schedule.title', 'LIKE', "%{$keyword}%")
                        ->orWhereRaw('CAST(schedule.scheduledate AS CHAR(10)) LIKE ?', ["%{$keyword}%"]);
                });
                $searchQuery = $keyword;
                $searchType = "Search Result: ";
            }
        }

        $schedules = $query->orderBy('schedule.scheduledate', 'asc')->get();
        $allFaculties = Faculty::orderBy('facname', 'asc')->get(['facid', 'facname']);
        $allTitles = DB::table('schedule')->select('title')->distinct()->get();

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
        $docParam = $request->query('doc', '');

        return view('student.schedule', compact(
            'student', 'today', 'schedules', 'searchQuery', 'searchType', 'allFaculties', 'allTitles', 'action', 'error', 'id', 'titleParam', 'docParam'
        ));
    }

    public function addSession(Request $request, Scheduling $scheduling)
    {
        $student = $this->authenticatedStudent();
        if (!$student) { return $this->redirectToLogin(); }

        $data = $request->validate([
            'title' => 'required|string|max:255',
            'docid' => 'required|integer|exists:faculty,facid',
            'nop' => 'required|integer|min:1|max:2147483647',
            'date' => 'required|date_format:Y-m-d|after_or_equal:today',
            'time' => ['required', 'date_format:H:i,H:i:s'],
        ]);
        if (!$scheduling->create($student, $data)) {
            return redirect()->route('student.schedule', ['action' => 'add-session', 'error' => 'availability']);
        }

        return redirect()->route('student.schedule', ['action' => 'session-added', 'title' => $data['title']]);
    }

    public function deleteSession(Request $request, Scheduling $scheduling)
    {
        $student = $this->authenticatedStudent();
        if (!$student) { return $this->redirectToLogin(); }

        $data = $request->validate(['scheduleid' => 'required|integer|min:1']);
        $scheduling->deleteSession($student, $data['scheduleid']);

        return redirect()->back()->with('success', 'Session completely deleted.');
    }

    public function deleteAppointment(Request $request, Scheduling $scheduling)
    {
        $student = $this->authenticatedStudent();
        if (!$student) { return $this->redirectToLogin(); }

        $data = $request->validate(['appoid' => 'required|integer|min:1']);
        $scheduling->cancel($student, $data['appoid']);

        return redirect()->back()->with('success', 'Appointment successfully cancelled.');
    }

    public function appointment(Request $request, Scheduling $scheduling)
    {
        $student = $this->authenticatedStudent();
        if (!$student) { return $this->redirectToLogin(); }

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
        $titleParam = $request->query('title', '');
        $docParam = $request->query('doc', '');

        return view('student.appointment', compact('student', 'today', 'appointments', 'booked', 'action', 'id', 'titleParam', 'docParam'));
    }

    public function settings(Request $request)
    {
        $student = $this->authenticatedStudent();
        if (!$student) { return $this->redirectToLogin(); }
        $useremail = $student->semail;

        $today = date('Y-m-d');
        $action = $request->query('action', '');
        $id = (string) $student->sid;
        $error = $request->query('error', '0');
        $nameget = $request->query('name', '');
        $viewStudent = null;
        if ($action == 'view' || $action == 'edit') { $viewStudent = $student; }
        $webuser = WebUser::where('email', $useremail)->first();

        return view('student.settings', compact('student', 'today', 'action', 'id', 'error', 'nameget', 'viewStudent', 'webuser'));
    }

    public function editStudent(Request $request)
    {
        $student = $this->authenticatedStudent();
        if (!$student) { return $this->redirectToLogin(); }

        $request->validate([
            'name' => 'required|string|max:255',
            'email' => 'required|email|max:255',
            'Tele' => 'required|regex:/^\d{11}$/',
            'address' => 'required|string|max:255',
            'password' => 'required|string|min:8',
            'cpassword' => 'required|same:password',
            'profile_pic' => 'nullable|image|mimes:jpg,jpeg,png,webp|max:2048',
        ]);

        $id = $student->sid;
        $name = $request->input('name');
        $oldemail = $student->semail;
        $email = $request->input('email');
        $tele = $request->input('Tele');
        $address = $request->input('address');
        $password = $request->input('password');
        $cpassword = $request->input('cpassword');

        $updateData = ['sname' => $name, 'spassword' => $this->hashPassword($password), 'stel' => $tele, 'saddress' => $address];
        if ($request->hasFile('profile_pic')) {
            $path = $request->file('profile_pic')->store('profile_pictures', 'public');
            $updateData['profile_pic'] = $path;
        }

        if ($password == $cpassword) {
            $error = '3';
            $existingUser = DB::table('webuser')->where('email', $email)->first();
            if ($existingUser && $oldemail != $email) {
                $error = '1';
            }
            else {
                $updateData['semail'] = $email;
                DB::table('student')->where('sid', $id)->update($updateData);
                DB::table('webuser')->where('email', $oldemail)->update(['email' => $email]);
                Session::put('user', $email);
                $error = '4';
            }
        } else { $error = '2'; }

        return redirect()->route('student.settings', ['action' => 'edit', 'error' => $error, 'id' => $id]);
    }

    public function deleteAccount(Request $request)
    {
        $student = $this->authenticatedStudent();
        if (!$student) { return $this->redirectToLogin(); }

        DB::table('student')->where('sid', $student->sid)->delete();
        DB::table('webuser')->where('email', $student->semail)->delete();
        Session::flush();
        $request->session()->invalidate();
        $request->session()->regenerateToken();
        return $this->redirectToLogin();
    }
}
