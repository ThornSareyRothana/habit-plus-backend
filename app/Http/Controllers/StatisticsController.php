<?php

namespace App\Http\Controllers;

use Carbon\CarbonImmutable;
use Illuminate\Http\Request;

class StatisticsController extends Controller
{
    public function __invoke(Request $request): array
    {
        $data = $request->validate(['today' => 'sometimes|date_format:Y-m-d']);
        $today = CarbonImmutable::parse($data['today'] ?? now('Asia/Phnom_Penh')->toDateString());
        $week = [];
        foreach (range(6, 0) as $offset) {
            $date = $today->subDays($offset)->toDateString();
            $week[$date] = ['date' => $date, 'due' => 0, 'done' => 0];
        }
        $streaks = [];
        foreach ($request->user()->habits()->with('completions')->get() as $habit) {
            $dates = $habit->completions->keyBy('completed_on');
            foreach (array_keys($week) as $date) {
                if ($dates->has($date) || $habit->due(CarbonImmutable::parse($date))) {
                    $week[$date]['due']++;
                    $week[$date]['done'] += (int) $dates->has($date);
                }
            }
            $streaks[] = ['habit_id' => $habit->id, 'streak' => $habit->streak($today, $dates)];
        }

        return ['week' => array_values($week), 'streaks' => $streaks];
    }
}
