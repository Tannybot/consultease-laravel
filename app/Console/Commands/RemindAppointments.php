<?php

namespace App\Console\Commands;

use App\Services\Activity;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

class RemindAppointments extends Command
{
    protected $signature = 'appointments:remind';
    protected $description = 'Notify both participants of confirmed consultations tomorrow';

    public function handle()
    {
        DB::table('appointment')->join('schedule as s', 's.scheduleid', '=', 'appointment.scheduleid')
            ->where('s.scheduledate', now()->addDay()->toDateString())
            ->whereIn('status', ['confirmed', 'booked', 'active'])
            ->select('appoid', 'appointment.scheduleid')->chunkById(100, function ($rows) {
                foreach ($rows as $row) {
                    DB::transaction(function () use ($row) {
                        $item = DB::table('appointment')->join('schedule as s', 's.scheduleid', '=', 'appointment.scheduleid')
                            ->where('appoid', $row->appoid)->where('s.scheduledate', now()->addDay()->toDateString())
                            ->whereIn('status', ['confirmed', 'booked', 'active'])->lockForUpdate()->first();
                        if ($item) {
                            foreach (['student' => $item->pid, 'faculty' => $item->facid] as $role => $id) {
                                Activity::notify($role, $id, 'Appointment reminder', 'Your consultation is tomorrow. Check your appointments.',
                                    "reminder.$item->appoid.$item->scheduleid");
                            }
                        }
                    }, 3);
                }
            }, 'appoid');

        return 0;
    }
}
