<?php

namespace App\Models;

use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Collection;

#[Fillable(['name', 'category', 'note', 'color', 'icon', 'days', 'created', 'reminder'])]
class Habit extends Model
{
    use HasFactory;

    protected function casts(): array
    {
        return ['schedule_history' => 'array', 'days' => 'array', 'icon' => 'integer', 'color' => 'integer', 'reminder' => 'integer'];
    }

    public function completions(): HasMany
    {
        return $this->hasMany(HabitCompletion::class)->orderBy('completed_on');
    }

    /** Keep the previous schedule up to, but excluding, the effective date. */
    public function changeSchedule(array $days, string $effective): void
    {
        sort($days);
        $previous = $this->days;
        sort($previous);
        if ($previous === $days) {
            return;
        }

        $history = $this->schedule_history ?? [];
        $last = $history === [] ? null : $history[array_key_last($history)]['until'];
        if ($effective > $this->created && ($last === null || $effective > $last)) {
            $history[] = ['until' => $effective, 'days' => $previous];
        }
        $this->schedule_history = $history;
        $this->days = $days;
    }

    /** Count only scheduled dates. An unfinished day today does not break yesterday's streak. */
    public function streak(CarbonImmutable $today, Collection $dates): int
    {
        $count = 0;
        for ($day = $today; $day->toDateString() >= $this->created; $day = $day->subDay()) {
            if ($dates->has($day->toDateString())) {
                $count++;
            } elseif (! $day->isSameDay($today) && $this->due($day)) {
                break;
            }
        }

        return $count;
    }

    public function due(CarbonImmutable $day): bool
    {
        $date = $day->toDateString();
        if ($date < $this->created) {
            return false;
        }
        foreach ($this->schedule_history ?? [] as $period) {
            if ($date < $period['until']) {
                return in_array($day->isoWeekday(), $period['days'], true);
            }
        }

        return in_array($day->isoWeekday(), $this->days, true);
    }
}
