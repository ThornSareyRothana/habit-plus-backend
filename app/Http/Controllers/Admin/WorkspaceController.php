<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Habit;
use App\Models\User;
use App\Services\Community;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class WorkspaceController extends Controller
{
    public function dashboard(Request $request, Community $community): View
    {
        $stats = $community->overview();
        $preview = $request->boolean('preview');
        $recent = DB::table('activity_log')->latest('id')->limit(4)->get();
        if ($preview) {
            $stats = array_replace($stats, [
                'users' => 1284, 'habits' => 8472, 'average' => 9.4, 'rate' => 73, 'completed' => 531,
                'counts' => ['Mon' => 68, 'Tue' => 82, 'Wed' => 74, 'Thu' => 91, 'Fri' => 78, 'Sat' => 55, 'Sun' => 83],
                'leaders' => [['Onin R.', 21], ['Srey K.', 18], ['Dara V.', 15], ['Lina M.', 12]],
                'weeks' => [32, 41, 38, 55], 'categories' => ['Fitness' => 34, 'Health' => 28, 'Learning' => 21, 'Sleep' => 17],
            ]);
            $recent = collect([['check', 'Onin R. completed habit “Morning run”'], ['member', 'New user Maly R. registered'], ['habit', 'Admin changed “Gym workout” to inactive'], ['security', 'Failed login attempt from 192.168.1.45']])->map(fn (array $item) => (object) ['event' => $item[0], 'message' => $item[1]]);
        }

        return view('admin.dashboard', compact('stats', 'recent', 'preview'));
    }

    public function analytics(Community $community): View
    {
        $upcoming = [];
        $habits = Habit::where('active', true)->whereIn('user_id', User::select('id')->where('active', true))->get(['days', 'created']);
        foreach (range(1, 7) as $offset) {
            $day = $community->today->addDays($offset);
            $upcoming[$day->toDateString()] = $habits->filter(fn ($habit) => $habit->due($day))->count();
        }

        return view('admin.analytics', ['stats' => $community->overview(), 'upcoming' => $upcoming]);
    }

    public function logs(Request $request): View
    {
        $level = $request->validate(['level' => 'nullable|in:Info,Warning,Error'])['level'] ?? null;
        $totals = DB::table('activity_log')->selectRaw('level, count(*) as total')->groupBy('level')->pluck('total', 'level');
        $logs = DB::table('activity_log')->when($level, fn ($q) => $q->where('level', $level))->latest('id')->paginate(12)->withQueryString();

        return view('admin.logs', compact('totals', 'logs', 'level'));
    }

    public function clear(Request $request): RedirectResponse
    {
        abort_unless($request->user()->owner, 403);
        DB::table('activity_log')->delete();

        return to_route('admin.logs')->with('notice','Activity log cleared.');
    }
}
