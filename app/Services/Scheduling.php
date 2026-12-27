<?php

namespace App\Services;

use App\Models\Admin\Admin;
use App\Models\Faculty\Faculty;
use App\Models\Student\Student;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class Scheduling
{
    public function create(Model $creator, array $data, ?int &$created = null): bool
    {
        return DB::transaction(function () use ($creator, $data, &$created) {
            $faculty = DB::table('faculty')->where('facid', $data['docid'])->lockForUpdate()->first(['facid']);
            if (!$faculty) {
                return false;
            }
            if (!Appointments::available($data['docid'], $data['date'], $data['time'])
                || DB::table('schedule')->where('facid', $data['docid'])->where('scheduledate', $data['date'])
                    ->whereTime('scheduletime', date('H:i:s', strtotime($data['time'])))->exists()) {
                return false;
            }

            $created = $id = DB::table('schedule')->insertGetId([
                'facid' => $data['docid'], 'title' => $data['title'], 'nop' => $data['nop'],
                'scheduledate' => $data['date'], 'scheduletime' => $data['time'],
            ], 'scheduleid');
            if ($creator instanceof Student) {
                DB::table('schedule_creators')->insert(['scheduleid' => $id, 'sid' => $creator->sid]);
            }

            return true;
        });
    }

    public function book(Student $student, int $id, array $details = []): ?string
    {
        $faculty = DB::table('schedule')->where('scheduleid', $id)->value('facid');

        return DB::transaction(function () use ($student, $faculty, $id, $details) {
            abort_unless(DB::table('student')->where('sid', $student->sid)->lockForUpdate()->first(['sid']), 404);
            if (!DB::table('faculty')->where('facid', $faculty)->lockForUpdate()->first(['facid'])) {
                return 'This session is no longer available.';
            }
            $slot = DB::table('schedule')->where('scheduleid', $id)->where('facid', $faculty)->lockForUpdate()->first();
            [$error, $number] = Appointments::seat($slot, $student->sid);
            if ($error) {
                return $error;
            }
            $values = [
                'pid' => $student->sid, 'scheduleid' => $id, 'status' => 'pending',
                'appodate' => date('Y-m-d'), 'apponum' => $number,
            ] + array_intersect_key($details, array_flip(['mode', 'category', 'purpose', 'accommodation']));
            $booking = DB::table('appointment')->insertGetId($values, 'appoid');
            Appointments::record($student, (object) ($values + ['appoid' => $booking, 'facid' => $faculty]), 'pending');

            return null;
        }, 3);
    }

    public function cancel(Student $student, int $appointmentId): void
    {
        Appointments::change($student, $appointmentId, 'cancel');
    }

    /** @param Student|Faculty|Admin $actor */
    public function deleteSession(Model $actor, int $id): void
    {
        DB::transaction(function () use ($actor, $id) {
            $schedule = DB::table('schedule')->where('scheduleid', $id)->lockForUpdate()->first();
            abort_unless($schedule, 404);

            if ($actor instanceof Faculty) {
                abort_unless((int) $schedule->facid === $actor->facid, 403);
            } elseif ($actor instanceof Student) {
                abort_unless($this->isCreator($actor, $id), 403);
                $others = DB::table('appointment')->where('scheduleid', $id)
                    ->whereNotIn('status', Appointments::RELEASED)
                    ->where(function ($query) use ($actor) {
                        $query->whereNull('pid')->orWhere('pid', '<>', $actor->sid);
                    })->exists();
                abort_if($others, 403);
            } else {
                abort_unless($actor instanceof Admin, 403);
            }

            $bookings = DB::table('appointment')->where('scheduleid', $id)->lockForUpdate()
                ->get(['appoid', 'scheduleid', 'status', 'pid']);
            abort_if(DB::table('feedback')->whereIn('appoid', $bookings->pluck('appoid'))->exists(), 409);
            foreach ($bookings as $booking) {
                abort_if(in_array($booking->status, Appointments::PREVENT_SESSION_DELETE, true), 409,
                    'This session has consultation records. Manage individual appointments instead.');
                if (in_array($booking->status, Appointments::OPEN)) {
                    $booking->facid = $schedule->facid;
                    Appointments::record($actor, $booking, 'cancelled');
                }
            }
            abort_if(DB::table('appointment')->where('proposed_schedule', $id)->exists(), 409);
            Activity::audit($actor, 'schedule.delete', $id);
            DB::table('appointment')->where('scheduleid', $id)->delete();
            DB::table('schedule')->where('scheduleid', $id)->delete();
        });

        Log::info('Consultation session deleted', ['scheduleid' => $id, 'role' => $actor->getTable()]);
    }

    private function isCreator(Student $student, int $id): bool
    {
        return DB::table('schedule_creators')->where('scheduleid', $id)->where('sid', $student->sid)->exists();
    }
}
