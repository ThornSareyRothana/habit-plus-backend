<?php

namespace App\Services;

use App\Models\Habit;
use App\Models\User;
use Carbon\CarbonImmutable;

class Community
{
    public readonly CarbonImmutable $today;

    public function __construct()
    {
        $this->today = CarbonImmutable::today(auth('admin')->user()?->timezone() ?? 'Asia/Phnom_Penh');
    }

    public function overview(int $length = 7): array
    {
        $today = $this->today;
        $start = $today->subDays($length - 1);
        $days = collect(range(0, $length - 1))->map(fn (int $i) => $start->addDays($i));
        $counts = $days->mapWithKeys(fn (CarbonImmutable $d) => [$d->toDateString() => 0])->all();
        $due = $counts;
        $people = [];
        $categories = [];
        $habits = 0;
        $newHabits = 0;
        $active = [];
        $categoryStats = [];
        foreach (Habit::where('active', true)->whereIn('user_id', User::select('id')->where('active', true))->with('completions:id,habit_id,completed_on')->lazyById(250) as $habit) {
            $habits++;
            $newHabits += (int) ($habit->created >= $start->toDateString());
            $category = $habit->category ?: 'Other';
            $categories[$category] = ($categories[$category] ?? 0) + 1;
            $categoryStats[$category] ??= ['due' => 0, 'done' => 0];
            $dates = $habit->completions->keyBy('completed_on');
            $people[$habit->user_id] = max($people[$habit->user_id] ?? 0, $habit->streak($today, $dates));
            foreach ($days as $day) {
                $date = $day->toDateString();
                if (! $dates->has($date) && ! $habit->due($day)) {
                    continue;
                }
                $due[$date]++;
                $categoryStats[$category]['due']++;
                if ($dates->has($date)) {
                    $counts[$date]++;
                    $categoryStats[$category]['done']++;
                    $active[$habit->user_id] = true;
                }
            }
        }
        $users = User::count();
        $completed = array_sum($counts);
        $scheduled = array_sum($due);
        $rate = $scheduled ? round(100 * $completed / $scheduled) : 0;
        $activeUsers = User::where('active', true)->count();
        $average = $activeUsers ? round(array_sum($people) / $activeUsers, 1) : 0;
        arsort($categories);
        arsort($people);
        $top = array_slice(array_filter($people), 0, 4, true);
        $names = User::whereIn('id', array_keys($top))->pluck('name', 'id');
        $leaders = [];
        foreach ($top as $id => $streak) {
            $leaders[] = [$names[$id] ?? 'Member', $streak];
        }
        $weeks = [0, 0, 0, 0];
        $month = $today->startOfMonth();
        foreach (User::where('created_at', '>=', $month->utc())->pluck('created_at') as $created) {
            $weeks[min(3, intdiv($created->setTimezone($today->timezone)->day - 1, 7))]++;
        }
        $newUsers = User::where('created_at', '>=', $start->utc())->count();
        $engaged = count($active);

        return compact('users', 'habits', 'completed', 'scheduled', 'rate', 'average', 'categories', 'categoryStats', 'leaders', 'weeks', 'counts', 'due', 'newUsers', 'newHabits', 'engaged');
    }
}
