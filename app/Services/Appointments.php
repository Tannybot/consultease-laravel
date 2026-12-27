<?php

namespace App\Services;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

final class Appointments
{
    public const CONFIRMED = ['confirmed', 'active', 'booked'];
    public const COMPLETED = ['completed', 'done'];
    public const CANCELLED = ['cancelled', 'canceled'];
    public const MOVABLE = ['pending', ...self::CONFIRMED];
    public const OPEN = [...self::MOVABLE, 'reschedule_requested'];
    public const RELEASED = ['declined', ...self::CANCELLED, 'expired'];
    // Legacy bookings can be removed with a session. New consultation records are retained.
    public const PREVENT_SESSION_DELETE = ['pending', 'confirmed', 'reschedule_requested', 'completed', 'no_show'];
    public const FILTERS = ['pending', 'confirmed', 'reschedule_requested', 'declined', 'cancelled', 'completed', 'no_show', 'expired'];
    public const CATEGORIES = ['Academic assistance', 'Grades and assessment', 'Attendance', 'Requirements',
        'Research and capstone', 'Enrollment', 'Internship/OJT', 'Personal academic support', 'Faculty-related concern', 'Other'];

    /** Correlate a list of schedules with current Manila hours without per-card lookups. */
    public static function hours(bool $excludeBlocked = true)
    {
        [$weekday, $time, $start, $end] = match (DB::connection()->getDriverName()) {
            'sqlite' => ["((cast(strftime('%w', schedule.scheduledate) as integer)+6)%7)+1",
                'time(schedule.scheduletime)', 'time(hours.start_time)', 'time(hours.end_time)'],
            'pgsql' => ['extract(isodow from schedule.scheduledate)', 'schedule.scheduletime', 'hours.start_time', 'hours.end_time'],
            default => ['weekday(schedule.scheduledate)+1', 'schedule.scheduletime', 'hours.start_time', 'hours.end_time'],
        };

        return DB::table('faculty_availability as hours')->selectRaw('1')->whereColumn('hours.facid', 'schedule.facid')
            ->whereRaw("hours.day_of_week = $weekday and $time between $start and $end")
            ->when($excludeBlocked, fn ($query) => $query->whereNotExists(fn ($q) => $q->from('blocked_dates as b')
                ->whereColumn('b.facid', 'schedule.facid')->whereColumn('b.day', 'schedule.scheduledate')))
            ->limit(1);
    }

    public static function available(int $faculty, string $date, string $time): bool
    {
        $time = date('H:i:s', strtotime($time));
        return "$date $time" > now()->toDateTimeString()
            && !DB::table('faculty')->join('webuser', 'facemail', '=', 'email')->where('facid', $faculty)->where('suspended', true)->exists()
            && !DB::table('blocked_dates')->where(['facid' => $faculty, 'day' => $date])->exists()
            && DB::table('faculty_availability')->where('facid', $faculty)
                ->where('day_of_week', date('N', strtotime($date)))
                ->whereTime('start_time', '<=', $time)->whereTime('end_time', '>=', $time)->exists();
    }

    // Call after locking the student, faculty and session. The schema represents
    // sessions as start times with capacity, with no implied duration.
    public static function seat($slot, int $sid, ?int $except = null): array
    {
        if (!$slot || !self::available($slot->facid, $slot->scheduledate, $slot->scheduletime)) {
            return ['This session is no longer available.', null];
        }
        $rows = DB::table('appointment')->where('scheduleid', $slot->scheduleid);
        $reserved = (clone $rows)->whereNotIn('status', self::RELEASED)
            ->selectRaw('count(*) as total, count(case when pid = ? then 1 end) as mine', [$sid])->first();
        if ($reserved->mine) {
            return ['You have already booked this session.', null];
        }
        if ($reserved->total >= $slot->nop) {
            return ['This session is already full.', null];
        }
        $conflict = DB::table('appointment as a')->join('schedule as s', 's.scheduleid', '=', 'a.scheduleid')
            ->whereIn('a.status', self::OPEN)
            ->where('s.scheduledate', $slot->scheduledate)->whereTime('s.scheduletime', date('H:i:s', strtotime($slot->scheduletime)));
        if ($except) {
            $conflict->where('a.appoid', '<>', $except);
        }
        if ((clone $conflict)->where('a.pid', $sid)->exists()) {
            return ['You have another appointment at this time.', null];
        }
        if ($conflict->where('s.facid', $slot->facid)->where('s.scheduleid', '<>', $slot->scheduleid)->exists()) {
            return ['This faculty member has another session at this time.', null];
        }

        return [null, max($reserved->total, $rows->max('apponum')) + 1];
    }

    public static function record(Model $actor, $row, string $state, ?string $note = null): void
    {
        $id = DB::table('appointment_events')->insertGetId([
            'appoid' => $row->appoid, 'sid' => $row->pid, 'facid' => $row->facid,
            'scheduleid' => $row->scheduleid, 'state' => $state, 'actor' => $actor->getTable(),
            'note' => $note, 'created_at' => now(),
        ]);
        Activity::audit($actor, 'appointment.'.$state, $row->appoid);
        foreach (['student' => $row->pid, 'faculty' => $row->facid] as $role => $target) {
            Activity::notify($role, $target, 'Appointment '.str_replace('_', ' ', $state),
                "See appointment #$row->appoid for details.", 'booking.'.$id);
        }
    }

    public static function change(Model $actor, int $id, string $action, array $data = []): void
    {
        $role = $actor->getTable();
        $query = DB::table('appointment as a')->join('schedule as s', 'a.scheduleid', '=', 's.scheduleid')
            ->where('a.appoid', $id)->select('a.*', 's.facid', 's.scheduledate', 's.scheduletime');
        if ($role !== 'admin') {
            $query->where($role === 'student' ? 'a.pid' : 's.facid', $actor->getKey());
        }
        $ref = (clone $query)->first();
        abort_unless($ref, 404);
        DB::transaction(function () use ($ref, $query, $actor, $role, $id, $action, $data) {
            DB::table('student')->where('sid', $ref->pid)->lockForUpdate()->first();
            DB::table('faculty')->where('facid', $ref->facid)->lockForUpdate()->first();
            $row = $query->lockForUpdate()->first();
            abort_unless($row && $row->scheduleid == $ref->scheduleid, 409);
            $legacy = in_array($row->status, ['active', 'booked'], true);
            $status = $legacy ? 'confirmed' : $row->status;
            $allowed = match ($status) {
                'pending' => ['confirm', 'decline', 'propose', 'cancel'],
                'confirmed' => ['complete', 'no_show', 'propose', 'cancel'],
                'reschedule_requested' => ['accept', 'decline', 'cancel'],
                default => [],
            };
            abort_unless(in_array($action, $allowed, true), 409);
            if ($action === 'accept') {
                abort_unless($role === ($row->proposed_by === 'faculty' ? 'student' : 'faculty'), 403);
                abort_unless(($data['scheduleid'] ?? null) == $row->proposed_schedule, 409);
            } elseif ($action === 'propose') {
                abort_unless(in_array($role, ['faculty', 'student'], true), 403);
            } elseif ($action !== 'cancel') {
                abort_unless($role === 'faculty', 403);
                abort_if($action === 'decline' && $row->proposed_by === 'faculty', 409);
            }

            $state = [
                'confirm' => 'confirmed', 'accept' => 'confirmed', 'decline' => 'declined',
                'complete' => 'completed', 'cancel' => 'cancelled', 'no_show' => 'no_show',
                'propose' => 'reschedule_requested',
            ][$action];
            $fields = ['status' => $state, 'proposed_schedule' => null, 'proposed_by' => null];
            if ($action === 'confirm') {
                abort_unless(self::available($row->facid, $row->scheduledate, $row->scheduletime), 409);
            }
            if (in_array($action, ['accept', 'propose'], true)) {
                $target = DB::table('schedule')->where('facid', $row->facid)
                    ->where('scheduleid', $data['scheduleid'])->lockForUpdate()->first();
                abort_unless($target && $target->scheduleid != $row->scheduleid, 409);
                [$error, $number] = self::seat($target, $row->pid, $id);
                if ($error) {
                    throw ValidationException::withMessages(['scheduleid' => $error]);
                }
                if ($action === 'propose') {
                    $fields['proposed_schedule'] = $target->scheduleid;
                    $fields['proposed_by'] = $role;
                } else {
                    $fields['scheduleid'] = $row->scheduleid = $target->scheduleid;
                    $fields['apponum'] = $number;
                }
            }
            if ($action === 'complete') {
                abort_if(!$legacy && empty($data['outcome']), 409);
                $fields['status'] = $legacy ? 'done' : 'completed';
                $fields['outcome'] = $data['outcome'] ?? null;
                $fields['follow_up'] = $data['follow_up'] ?? null;
            }
            if ($action === 'no_show') {
                abort_if(strtotime($row->scheduledate.' '.$row->scheduletime) > time(), 409);
            }
            self::record($actor, $row, $state, $data['reason'] ?? null);
            $booking = DB::table('appointment')->where('appoid', $id);
            if ($legacy && $action === 'cancel') {
                $booking->delete();
                if ($role === 'student' && DB::table('schedule_creators')->where('sid', $row->pid)
                    ->where('scheduleid', $row->scheduleid)->exists()
                    && !DB::table('appointment')->where('scheduleid', $row->scheduleid)->exists()) {
                    DB::table('schedule')->where('scheduleid', $row->scheduleid)->delete();
                }
            } else {
                $booking->update($fields);
            }
        }, 3);
    }
}
