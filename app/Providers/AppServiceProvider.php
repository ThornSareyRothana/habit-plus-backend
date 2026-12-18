<?php

namespace App\Providers;

use App\Models\Habit;
use App\Models\HabitCompletion;
use App\Models\User;
use App\Services\Activity;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\ServiceProvider;
use Illuminate\View\View;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        \Illuminate\Support\Facades\View::composer(['admin.layout', 'admin.settings', 'admin.users', 'admin.reports', 'admin.logs'], function (View $view) {
            $admin = auth('admin')->user();
            $view->with(['admin' => $admin, 'workspace' => $admin->preferences['workspace'] ?? 'Workspace',
                'events' => $admin->preferences['events'] ?? ['member', 'habit', 'check', 'security']]);
        });
        \Illuminate\Support\Facades\View::composer('admin.layout', function (View $view) {
            $view->with('notifications', DB::table('activity_log')
                ->whereIn('event', $view->getData()['events'])->latest('id')->limit(5)->get());
        });
        User::created(fn (User $user) => Activity::record('member', "New user {$user->name} registered", $user->id));
        Habit::created(fn (Habit $habit) => Activity::record('habit', "Habit “{$habit->name}” created", $habit->user_id));
        Habit::updated(fn (Habit $habit) => Activity::record('habit', "Habit “{$habit->name}” updated", $habit->user_id));
        Habit::deleted(fn (Habit $habit) => Activity::record('habit', 'A habit was removed', $habit->user_id));
        HabitCompletion::created(function (HabitCompletion $completion) {
            $habit = Habit::findOrFail($completion->habit_id);
            $name = User::whereKey($habit->user_id)->value('name');
            Activity::record('check', "{$name} completed habit “{$habit->name}”", $habit->user_id);
        });
    }
}
