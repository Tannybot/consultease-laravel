<?php

namespace App\Http\Controllers;

use App\Services\Activity;
use App\Services\Appointments;
use App\Services\College;
use Carbon\CarbonImmutable;
use Illuminate\Database\Query\Builder;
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
            'Confirmed' => $status->only(Appointments::CONFIRMED)->sum(),
            'Rescheduling' => $status->get('reschedule_requested',0),
            'Completed' => $status->only(Appointments::COMPLETED)->sum(),
            'No-show' => $status->get('no_show',0),
            'Declined' => $status->get('declined',0),
            'Cancelled' => $status->only(Appointments::CANCELLED)->sum(),
            'Expired' => $status->get('expired',0),
        ];
        $trends = [];
        $responses = collect();
        if (College::supportEnabled()) {
            $trends = $this->intakeMonths(clone $cases, $from, $until);
            $summary['Concerns received'] = array_sum(array_column($trends, 'total'));
            $summary['Resolved or closed'] = array_sum(array_column($trends, 'resolved'));
            if (!$personal) {
                $summary['Escalated'] = array_sum(array_column($trends, 'escalated'));
                $summary['Confidential'] = array_sum(array_column($trends, 'confidential'));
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

    /** Group the already scoped period by Manila month and keep empty months in the export. */
    private function intakeMonths(Builder $cases, CarbonImmutable $from, CarbonImmutable $until): array
    {
        $labels = $boundaries = $conditions = [];
        for ($month = $from; $month < $until; $month = $month->addMonth()) {
            $conditions[] = 'when c.created_at < ? then '.count($labels);
            $boundaries[] = $month->addMonth();
            $labels[] = $month->format('M Y');
        }

        $cases->select('c.status', 'c.confidential', 'c.dean_ref')
            ->selectRaw('case '.implode(' ', $conditions).' end as intake_month', $boundaries);
        $rows = DB::query()->fromSub($cases, 'intake')
            ->selectRaw('intake_month, count(*) as total')
            ->selectRaw("count(case when status in ('resolved', 'closed') then 1 end) as resolved")
            ->selectRaw('count(case when dean_ref is not null and not confidential then 1 end) as escalated')
            ->selectRaw('count(case when confidential then 1 end) as confidential')
            ->groupBy('intake_month')->get()->keyBy('intake_month');

        $trends = [];
        foreach ($labels as $index => $label) {
            $trends[$label] = $rows->get($index) ?? (object) [
                'total' => 0, 'resolved' => 0, 'escalated' => 0, 'confidential' => 0,
            ];
        }

        return $trends;
    }
}
