<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

class ExpireAppointments extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'appointments:expire';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Mark appointments as expired when their schedule date has passed';

    /**
     * Execute the console command.
     *
     * @return int
     */
    public function handle()
    {
        $today = date('Y-m-d');

        $expired = DB::table('appointment')
            ->whereIn('scheduleid', DB::table('schedule')->select('scheduleid')->where('scheduledate', '<', $today))
            ->whereIn('status', ['active', 'booked', 'pending'])
            ->update(['status' => 'expired']);

        $this->info("Expired {$expired} past-date appointment(s).");

        return Command::SUCCESS;
    }
}
