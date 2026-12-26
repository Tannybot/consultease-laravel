<?php

namespace App\Http\Controllers;

use App\Services\Activity;
use Carbon\CarbonImmutable;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class ReportController extends Controller
{
    public function index(Request $request)
    {
        $request->validate([
            'month' => 'nullable|date_format:Y-m', 'period' => 'nullable|in:month,semester', 'export' => 'nullable|in:csv',
        ]);
        $actor = $request->attributes->get('role_profile');
        $role = $actor->getTable();
        $personal = $role === 'faculty';
        $from = CarbonImmutable::createFromFormat('!Y-m', $request->input('month') ?: date('Y-m'));
        $until = $from->addMonths($request->input('period') === 'semester' ? 6 : 1);
        $appointments = DB::table('appointment as a')->join('schedule as s', 'a.scheduleid', '=', 's.scheduleid')
            ->where('s.scheduledate', '>=', $from->toDateString())->where('s.scheduledate', '<', $until->toDateString());
        $cases = DB::table('concerns as c')->where('c.created_at', '>=', $from)->where('c.created_at', '<', $until);
        if ($personal) {
            $appointments->where('s.facid', $actor->facid);
            $cases->where('c.facid', $actor->facid)->whereNull('c.dean_ref')->where('c.confidential', false);
        } else {
            // Only this Dean's confidential assignments contribute to their reports.
            $cases->where(fn ($q) => $q->whereNull('c.dean_ref')->orWhere('c.dean_ref', Activity::ref($actor)));
        }
        $status = (clone $appointments)->groupBy('a.status')->selectRaw('a.status, count(*) as total')->pluck('total', 'status');
        $ratings = (clone $appointments)->join('feedback as r', 'r.appoid', '=', 'a.appoid')
            ->where('r.author','student')->selectRaw('avg(r.rating) as score, count(*) as total')->first();
        $summary = [
            'Appointments' => $status->sum(),
            'Pending' => $status->get('pending',0),
            'Confirmed' => $status->only(['confirmed','booked','active'])->sum(),
            'Rescheduling' => $status->get('reschedule_requested',0),
            'Completed' => $status->only(['completed','done'])->sum(),
            'No-show' => $status->get('no_show',0),
            'Declined' => $status->get('declined',0),
            'Cancelled' => $status->only(['cancelled','canceled'])->sum(),
            'Expired' => $status->get('expired',0),
        ];
        $trends = [];
        $responses = collect();
        if (config('college.support')) {
            $summary['Concerns received'] = (clone $cases)->count();
            $summary['Resolved or closed'] = (clone $cases)->whereIn('c.status', ['resolved','closed'])->count();
            if (!$personal) {
                $summary['Escalated'] = (clone $cases)->whereNotNull('c.dean_ref')->where('confidential', false)->count();
                $summary['Confidential'] = (clone $cases)->where('confidential', true)->count();
            }
            for ($month = $from; $month < $until; $month = $month->addMonth()) {
                $row = (clone $cases)->where('c.created_at','>=',$month)->where('c.created_at','<',$month->addMonth())
                    ->selectRaw("count(*) as total, count(case when c.status in ('resolved','closed') then 1 end) as resolved")->first();
                $trends[$month->format('M Y')] = $row;
            }
            $answered = DB::table('concern_updates')->where('actor', 'faculty')->distinct()->select('concern_id');
            $responses = (clone $cases)->where('c.confidential', false)
                ->join('faculty as f', 'c.facid', '=', 'f.facid')
                ->leftJoinSub($answered, 'answer', 'c.id', '=', 'answer.concern_id')
                ->groupBy('f.facid', 'f.facname')->orderBy('f.facname')
                ->selectRaw('f.facid, f.facname, count(*) as total, count(answer.concern_id) as answered')->get();
        }
        if ($request->input('export') === 'csv') {
            Activity::audit($actor, 'report.export');
            return response()->streamDownload(function () use ($from, $until, $summary, $trends, $ratings, $responses) {
                $file = fopen('php://output', 'w');
                fputcsv($file, ['Start', $from->toDateString(), 'End inclusive', $until->subDay()->toDateString()]);
                foreach ($summary as $key => $value) {
                    fputcsv($file, [$key,$value]);
                }
                fputcsv($file, ['Feedback count', $ratings->total, 'Mean rating', $ratings->score]);
                fputcsv($file, ['Intake month','Resolved or closed','Total']);
                foreach ($trends as $label => $row) {
                    fputcsv($file, [$label, $row->resolved, $row->total]);
                }
                fputcsv($file, ['Anonymous row','Responded','Assigned']);
                foreach ($responses as $index => $item) {
                    fputcsv($file, [$index+1,$item->answered,$item->total]);
                }
                fclose($file);
            }, 'consultations-'.$from->format('Y-m').'.csv', ['Content-Type'=>'text/csv']);
        }
        return view('shared.reports', compact('role','from','until','summary','trends','ratings','responses') + [$role => $actor]);
    }
}
