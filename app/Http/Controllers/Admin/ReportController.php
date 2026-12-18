<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Services\Activity;
use App\Services\Community;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\Response;

class ReportController extends Controller
{
    public function index(Community $community): View
    {
        $reports = DB::table('reports')->join('administrators', 'administrator_id', '=', 'administrators.id')->select('reports.*', 'administrators.name as author')->latest('reports.id')->paginate(8);

        return view('admin.reports', ['stats' => $community->overview(), 'reports' => $reports]);
    }

    public function generate(Request $request, Community $community): RedirectResponse
    {
        $data = $request->validate(['period' => 'required|in:7,30,90', 'format' => 'required|in:CSV,JSON', 'name' => 'required|string|max:70']);
        $stats = $community->overview((int) $data['period']);
        $summary = [];
        foreach ($stats['counts'] as $date => $count) {
            $due = $stats['due'][$date];
            $summary[] = ['date' => $date, 'scheduled' => $due, 'completed' => $count, 'completion_percent' => $due ? round($count * 100 / $due, 1) : 0];
        }
        $id = DB::table('reports')->insertGetId($data + ['summary' => json_encode($summary), 'created_at' => now(), 'administrator_id' => $request->user()->id]);
        Activity::record('report', 'A community report was generated');

        return to_route('admin.reports')->with('report', $id);
    }

    public function download(int $id): Response
    {
        $report = DB::table('reports')->find($id);
        abort_unless($report, 404);
        $rows = json_decode($report->summary, true);
        if ($report->format === 'JSON') {
            return response()->json($rows, 200, ['Content-Disposition' => 'attachment; filename="habit-report-'.$id.'.json"']);
        }

        return response()->streamDownload(function () use ($rows) {
            $file = fopen('php://output', 'w');
            fputcsv($file, array_keys($rows[0]), ',', '"', '');
            foreach ($rows as $row) {
                fputcsv($file, $row, ',', '"', '');
            }
            fclose($file);
        }, 'habit-report-'.$id.'.csv', ['Content-Type' => 'text/csv']);
    }
}
