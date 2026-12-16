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
    public function create(Student $creator, array $data): bool
    {
        return DB::transaction(function () use ($creator, $data) {
            $faculty = DB::table('faculty')->where('facid', $data['docid'])->lockForUpdate()->first();
            if (!$faculty) {
                return false;
            }
            $time = date('H:i:s', strtotime($data['time']));
            $available = DB::table('faculty_availability')
                ->where('facid', $data['docid'])
                ->where('day_of_week', date('N', strtotime($data['date'])))
                ->whereTime('start_time', '<=', $time)
                ->whereTime('end_time', '>=', $time)
                ->lockForUpdate()->first();

            if (!$available) {
                return false;
            }

            $id = DB::table('schedule')->insertGetId([
                'facid' => $data['docid'], 'title' => $data['title'], 'nop' => $data['nop'],
                'scheduledate' => $data['date'], 'scheduletime' => $data['time'],
            ], 'scheduleid');
            DB::table('schedule_creators')->insert(['scheduleid' => $id, 'sid' => $creator->sid]);

            return true;
        });
    }

    // All competing bookings and whole-session deletions lock the schedule first.
    public function book(Student $student, int $id): ?string
    {
        return DB::transaction(function () use ($student, $id) {
            $schedule = DB::table('schedule')->where('scheduleid', $id)->lockForUpdate()->first();
            if (!$schedule || $schedule->scheduledate < date('Y-m-d')) {
                return 'This session is no longer available.';
            }

            $bookings = DB::table('appointment')->where('scheduleid', $id)
                ->selectRaw('count(*) as total, max(apponum) as last_number, count(case when pid = ? then 1 end) as mine', [$student->sid])
                ->first();
            if ($bookings->mine) {
                return 'You have already booked this session.';
            }
            if ($bookings->total >= $schedule->nop) {
                return 'This session is already full.';
            }

            DB::table('appointment')->insert([
                'pid' => $student->sid, 'scheduleid' => $id, 'status' => 'booked',
                'appodate' => date('Y-m-d'), 'apponum' => max($bookings->total, $bookings->last_number) + 1,
            ]);

            return null;
        });
    }

    public function cancel(Student $student, int $appointmentId): void
    {
        $booking = DB::table('appointment')->where('appoid', $appointmentId)->where('pid', $student->sid);
        $id = $booking->value('scheduleid');
        abort_unless($id, 404);

        DB::transaction(function () use ($booking, $id, $student) {
            $schedule = DB::table('schedule')->where('scheduleid', $id)->lockForUpdate()->first();
            abort_unless($schedule && $booking->where('scheduleid', $id)->delete(), 404);

            // Preserve last-booking cleanup only when the cancelling student created the session.
            if ($this->isCreator($student, $id) && !DB::table('appointment')->where('scheduleid', $id)->exists()) {
                DB::table('schedule')->where('scheduleid', $id)->delete();
            }
        });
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
                    ->where(function ($query) use ($actor) {
                        $query->whereNull('pid')->orWhere('pid', '<>', $actor->sid);
                    })->exists();
                abort_if($others, 403);
            } else {
                abort_unless($actor instanceof Admin, 403);
            }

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
