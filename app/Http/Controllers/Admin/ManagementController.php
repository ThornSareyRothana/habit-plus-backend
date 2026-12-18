<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Habit;
use App\Models\User;
use App\Services\Activity;
use App\Services\Community;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\View\View;

class ManagementController extends Controller
{
    public function users(Request $request, Community $community): View
    {
        $query = trim($request->string('q')->toString());
        $users = User::select('id', 'name', 'email', 'created_at', 'active')->withCount('habits')->when($query !== '', fn ($q) => $q->whereLike('name', "%$query%")->orWhereLike('email', "%$query%"))->latest('id')->paginate(8)->withQueryString();
        $total = User::count();
        $active = User::where('active', true)->count();
        $new = User::where('created_at', '>=', $community->today->startOfMonth()->utc())->count();

        return view('admin.users', compact('users', 'query', 'active', 'total', 'new'));
    }

    public function addUser(Request $request): RedirectResponse
    {
        $request->merge(['email' => Str::lower($request->string('email')->toString())]);
        $data = $request->validate(['name' => 'required|string|max:60', 'email' => 'required|email|max:255|unique:users', 'password' => 'required|string|min:8|max:72']);
        if (strlen($data['password']) > 72) {
            return back()->withErrors(['password' => 'Please use at most 72 bytes.']);
        }
        User::create($data);

        return to_route('admin.users')->with('notice', 'Member created. They can now sign in to Habit+.');
    }

    public function status(Request $request, User $user): RedirectResponse
    {
        $data = $request->validate(['active' => 'required|boolean']);
        DB::transaction(function () use ($user, $data) {
            $user->active = (bool) $data['active'];
            $user->save();
            if (! $user->active) {
                $user->tokens()->delete();
            }
            Activity::record('member', $user->name.($user->active ? ' reactivated' : ' deactivated'), $user->id);
        });

        return back()->with('notice', 'Member status updated.');
    }

    public function habits(Request $request, Community $community): View
    {
        $query = trim($request->string('q')->toString());
        $habits = Habit::join('users', 'users.id', '=', 'habits.user_id')->select('habits.*', 'users.name as member')->when($query !== '', fn ($q) => $q->whereLike('habits.name', "%$query%")->orWhereLike('users.name', "%$query%")->orWhereLike('habits.category', "%$query%"))->latest('habits.id')->paginate(8)->withQueryString();
        $members = User::orderBy('name')->get(['id', 'name', 'email']);
        $total = Habit::count();
        $stats = $community->overview();

        return view('admin.habits', compact('members', 'habits', 'query', 'total', 'stats'));
    }

    public function addHabit(Request $request, Community $community): RedirectResponse
    {
        $data = $request->validate(['user_id' => 'required|exists:users,id', 'name' => 'required|string|max:120', 'category' => 'required|string|max:80', 'schedule' => 'required|in:Daily,Weekdays,Weekend']);
        $days = match ($data['schedule']) {
            'Weekend' => [6, 7],'Weekdays' => [1, 2, 3, 4, 5],default => range(1, 7)
        };
        User::findOrFail($data['user_id'])->habits()->create(['name' => $data['name'], 'category' => $data['category'], 'days' => $days, 'created' => $community->today->toDateString(), 'color' => 0xFFE6BDE7]);

        return to_route('admin.habits')->with('notice', 'Habit added. The member can refresh their app to see it.');
    }

    public function toggleHabit(Request $request, Habit $habit): RedirectResponse
    {
        $habit->active = (bool) $request->validate(['active' => 'required|boolean'])['active'];
        $habit->save();

        return back()->with('notice','Habit status updated.');
    }
}
