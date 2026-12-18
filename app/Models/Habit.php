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
        return ['days' => 'array', 'icon' => 'integer', 'color' => 'integer', 'reminder' => 'integer'];
    }

    public function completions(): HasMany
    {
        return $this->hasMany(HabitCompletion::class)->orderBy('completed_on');
    }

    /** Count only scheduled dates. An unfinished day today does not break yesterday's streak. */
    public function streak(CarbonImmutable $today, Collection $dates): int
    {
        $count = 0;
        for ($day = $today; $day->toDateString() >= $this->created; $day = $day->subDay()) {
            if (! $this->due($day)) {
                continue;
            }
            if ($dates->has($day->toDateString())) {
                $count++;
            } elseif (! $day->isSameDay($today)) {
                break;
            }
        }

        return $count;
    }

    public function due(CarbonImmutable $day): bool
    {
        return $day->toDateString() >= $this->created && in_array($day->isoWeekday(), $this->days, true);
    }
}
