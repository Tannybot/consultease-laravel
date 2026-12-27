<?php

namespace App\Http\Controllers;

use App\Services\Appointments;
use App\Services\College;
use App\Services\Scheduling;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class AppointmentController extends Controller
{
    public function index(Request $request)
    {
        $actor = $request->attributes->get('role_profile');
        $role = $actor->getTable();
        $filters = $request->validate([
            'status' => ['nullable', Rule::in(Appointments::FILTERS)],
            'id' => 'nullable|integer|min:1',
            'sid' => 'nullable|integer|min:1',
        ]);
        $query = DB::table('appointment as a')->join('schedule as s', 'a.scheduleid', '=', 's.scheduleid')
            ->join('faculty as f', 's.facid', '=', 'f.facid')->join('student as p', 'a.pid', '=', 'p.sid')
            ->leftJoin('schedule as t', 'a.proposed_schedule', '=', 't.scheduleid')
            ->where($role === 'faculty' ? 's.facid' : 'p.sid', $actor->getKey())
            ->select('a.*', 's.title', 's.scheduledate', 's.scheduletime', 's.facid', 'p.sname', 'f.facname',
                't.scheduledate as new_date', 't.scheduletime as new_time');
        if ($role === 'student' && College::supportEnabled()) {
            $query->leftJoin('webuser as w', fn ($join) => $join->on('w.email', '=', 'f.facemail')
                ->where('w.usertype', 'f')->where('w.suspended', false))
                ->addSelect('w.usertype as available_contact');
        }
        if ($filters['status'] ?? null) {
            $query->whereIn('a.status', match ($filters['status']) {
                'confirmed' => Appointments::CONFIRMED,
                'completed' => Appointments::COMPLETED,
                'cancelled' => Appointments::CANCELLED,
                default => [$filters['status']],
            });
        }
        if ($filters['id'] ?? null) {
            $query->where('a.appoid', $filters['id']);
        }
        if ($role === 'faculty' && !empty($filters['sid'])) {
            $query->where('a.pid', $filters['sid']);
        }
        $records = $query->orderByRaw("case when a.status in ('pending','reschedule_requested') then 0 when a.status in ('confirmed','active','booked') then 1 else 2 end")
            ->orderByDesc('a.appoid')->simplePaginate(12)->withQueryString();
        $completed = $records->whereIn('status', Appointments::COMPLETED)->pluck('appoid');
        $feedback = $completed->isEmpty() ? collect() : DB::table('feedback')->whereIn('appoid', $completed)
            ->get(['appoid', 'author', 'rating', 'comments'])->groupBy('appoid');
        $events = $records->isEmpty() ? collect() : DB::table('appointment_events')->whereIn('appoid', $records->pluck('appoid'))
            ->orderBy('id')->get(['appoid', 'created_at', 'actor', 'state', 'note'])->groupBy('appoid');
        $facultyIds = $records->whereIn('status', Appointments::MOVABLE)->pluck('facid')->unique();
        $slots = $facultyIds->isEmpty() ? collect() : DB::table('schedule')->whereIn('facid', $facultyIds)
            ->where(fn ($q) => $q->where('scheduledate', '>', date('Y-m-d'))
                ->orWhere(fn ($q) => $q->where('scheduledate', date('Y-m-d'))->whereTime('scheduletime', '>', date('H:i:s'))))
            ->addWhereExistsQuery(Appointments::hours())
            ->where('nop', '>', fn ($q) => $q->from('appointment as booked')->selectRaw('count(*)')
                ->whereColumn('booked.scheduleid', 'schedule.scheduleid')->whereNotIn('booked.status', Appointments::RELEASED))
            ->orderBy('scheduledate')->orderBy('scheduletime')
            ->get(['facid', 'scheduleid', 'scheduledate', 'scheduletime', 'title'])->groupBy('facid');

        return view('shared.consultations', compact('role', 'records', 'slots', 'events', 'feedback') + [$role => $actor]);
    }

    public function update(Request $request)
    {
        $data = $request->validate([
            'appoid' => 'required|integer|min:1', 'decision' => 'required|in:confirm,decline,complete,no_show,accept,propose,cancel',
            'scheduleid' => 'required_if:decision,propose,accept|nullable|integer|min:1',
            'reason' => 'required_if:decision,decline,propose|nullable|string|max:1000',
            'outcome' => 'required_if:decision,complete|nullable|string|max:2000',
            'follow_up' => 'nullable|string|max:1000',
        ]);
        Appointments::change($request->attributes->get('role_profile'), $data['appoid'], $data['decision'], $data);

        return back()->with('success', 'Appointment updated.');
    }

    public function availability()
    {
        $faculty = $this->authenticatedFaculty();
        $blocks = DB::table('blocked_dates')->where('facid', $faculty->facid)
            ->where('day', '>=', date('Y-m-d'))->orderBy('day')->get();

        return view('faculty.availability', compact('faculty', 'blocks'));
    }

    public function publish(Request $request, Scheduling $scheduling)
    {
        $faculty = $this->authenticatedFaculty();
        $data = $request->validate([
            'date' => 'required|date_format:Y-m-d|after_or_equal:today',
            'action' => 'required|in:publish,block,unblock',
            'title' => 'required_if:action,publish|nullable|string|max:255',
            'time' => 'required_if:action,publish|nullable|date_format:H:i',
            'nop' => 'required_if:action,publish|nullable|integer|between:1,2147483647',
        ]);
        $data['docid'] = $faculty->facid;
        if ($data['action'] === 'publish') {
            if (!$scheduling->create($faculty, $data)) {
                return back()->withErrors(['time' => 'Choose an unused future time during your weekly hours.']);
            }
        } else {
            DB::transaction(function () use ($data, $faculty) {
                DB::table('faculty')->where('facid', $faculty->facid)->lockForUpdate()->first();
                $key = ['facid' => $faculty->facid, 'day' => $data['date']];
                if ($data['action'] === 'unblock') {
                    DB::table('blocked_dates')->where($key)->delete();
                    return;
                }
                $reserved = DB::table('schedule as s')->join('appointment as a', 's.scheduleid', '=', 'a.scheduleid')
                    ->where('facid', $faculty->facid)->where('scheduledate', $data['date'])
                    ->whereIn('a.status', Appointments::OPEN)->exists();
                abort_if($reserved, 409, 'Reschedule or cancel existing appointments before blocking the date.');
                DB::table('blocked_dates')->updateOrInsert($key, $key);
            });
        }

        return back()->with('success', 'Availability updated.');
    }
}
