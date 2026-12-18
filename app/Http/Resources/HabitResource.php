<?php

namespace App\Http\Resources;

use App\Models\Habit;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin Habit */
class HabitResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id, 'name' => $this->name,
            'color' => $this->color, 'icon' => $this->icon,
            'category' => $this->category ?? '', 'note' => $this->note ?? '',
            'reminder' => $this->reminder, 'days' => $this->days,
            'created' => $this->created,
            'schedule_history' => $this->schedule_history ?? [],
            'dates' => $this->completions->pluck('completed_on'),
        ];
    }
}
