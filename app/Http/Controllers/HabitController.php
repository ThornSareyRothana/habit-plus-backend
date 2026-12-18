<?php

namespace App\Http\Controllers;

use App\Http\Resources\HabitResource;
use App\Models\Habit;
use Carbon\CarbonImmutable;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class HabitController extends Controller
{
    private function owned(Request $request, int $habit): Habit
    {
        return $request->user()->habits()->findOrFail($habit);
    }

    private function fields(Request $request): array
    {
        $required = $request->isMethod('post') ? 'required' : 'sometimes|required';
        $rules = [
            'name' => $required.'|string|max:120',
            'category' => 'nullable|string|max:80',
            'note' => 'nullable|string|max:250',
            'color' => $required.'|integer:strict|between:0,4294967295',
            'icon' => 'nullable|integer:strict|between:0,11',
            'reminder' => 'sometimes|integer:strict|between:0,1439',
            'days' => $required.'|array|list|min:1|max:7',
            'days.*' => 'integer:strict|between:1,7|distinct',
        ];
        if ($request->isMethod('post')) {
            $rules['created'] = 'required|date_format:Y-m-d|after_or_equal:1900-01-01|before_or_equal:'.now('Pacific/Kiritimati')->toDateString();
        }

        return $request->validate($rules);
    }

    public function index(Request $request): AnonymousResourceCollection
    {
        return HabitResource::collection($request->user()->habits()->with('completions')->latest('id')->get());
    }

    public function show(Request $request, int $habit): HabitResource
    {
        return new HabitResource($this->owned($request, $habit));
    }

    public function store(Request $request): HabitResource
    {
        $habit = $request->user()->habits()->create($this->fields($request) + ['reminder' => 480]);

        return new HabitResource($habit);
    }

    public function update(Request $request, int $habit): HabitResource
    {
        return DB::transaction(function () use ($request, $habit) {
            $model = $request->user()->habits()->lockForUpdate()->findOrFail($habit);
            $fields = $this->fields($request);
            if (isset($fields['days'])) {
                $request->validate(['utc_offset' => 'sometimes|integer:strict|between:-720,840']);
                $today = now('UTC')->addMinutes($request->integer('utc_offset', 420))->toDateString();
                $model->changeSchedule($fields['days'], $today);
                unset($fields['days']);
            }
            $model->fill($fields)->save();

            return new HabitResource($model);
        });
    }

    public function destroy(Request $request, int $habit): Response
    {
        $this->owned($request, $habit)->delete();

        return response()->noContent();
    }

    public function completion(Request $request, int $habit, string $date): Response
    {
        $model = $this->owned($request, $habit);
        validator(['date' => $date], ['date' => 'date_format:Y-m-d|before_or_equal:'.now('Pacific/Kiritimati')->toDateString()])->validate();
        $attributes = ['completed_on' => $date];
        if ($request->isMethod('put')) {
            if (! $model->due(CarbonImmutable::parse($date)) && ! $model->completions()->where($attributes)->exists()) {
                throw ValidationException::withMessages(['date' => 'This habit is not scheduled for that day.']);
            }
            $model->completions()->firstOrCreate($attributes);
        } else {
            $model->completions()->where($attributes)->delete();
        }

        return response()->noContent();
    }
}
