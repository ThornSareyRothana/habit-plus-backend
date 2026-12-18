<?php

namespace Tests\Feature;

use App\Models\Administrator;
use App\Models\Habit;
use App\Models\HabitCompletion;
use App\Models\User;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

class AdminWorkspaceTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_session_is_separate_from_mobile_credentials(): void
    {
        $user = User::factory()->create();
        $admin = Administrator::factory()->create();
        $this->get('/admin')->assertRedirect('/');
        $this->post('/admin/login', ['email' => $user->email, 'password' => 'password'])->assertSessionHasErrors('email');
        $this->assertGuest('admin');
        $this->post('/admin/login', ['email' => $admin->email, 'password' => 'test-password', 'remember' => 'on'])->assertRedirect('/admin');
        $this->assertAuthenticatedAs($admin, 'admin');
        $this->getJson('/api/v1/me')->assertUnauthorized();
        $this->post('/admin/logout')->assertRedirect('/');
        $this->assertGuest('admin');
    }

    public function test_empty_workspace_and_explicit_preview_render_without_creating_members(): void
    {
        $this->actingAs(Administrator::factory()->create(['owner' => true]), 'admin');
        foreach (['', '/analytics', '/users', '/habits', '/reports', '/settings', '/logs'] as $path) {
            $this->get('/admin'.$path)->assertOk()->assertSee('Sign out');
        }
        $this->get('/admin?preview=1')->assertOk()->assertSee('1,284')->assertSee('Onin R.')->assertSee('Exit preview');
        $this->get('/admin')->assertDontSee('1,284')->assertSee('Preview sample data');
        $this->assertDatabaseCount('users', 0);
    }

    public function test_habit_checkins_drive_the_dashboard_and_reports(): void
    {
        $this->travelTo('2026-01-09 08:00:00');
        $this->actingAs(Administrator::factory()->create(['owner' => true]), 'admin');
        $this->post('/admin/users', ['name' => 'Dara', 'email' => 'Dara@example.com', 'password' => 'a-long-password'])->assertRedirect('/admin/users');
        $user = User::sole();
        $this->assertTrue(Hash::check('a-long-password', $user->password));
        $this->post('/admin/habits', ['name' => 'Jog', 'user_id' => $user->id, 'category' => 'Fitness', 'schedule' => 'Daily'])->assertRedirect('/admin/habits');
        $habit = Habit::sole();
        HabitCompletion::factory()->create(['habit_id' => $habit->id, 'completed_on' => '2026-01-09']);
        $this->get('/admin')->assertOk()->assertSee('Dara')->assertSee('Fitness')->assertViewHas('stats', fn ($s) => $s['users'] === 1 && $s['habits'] === 1 && $s['completed'] === 1 && $s['rate'] == 100 && $s['average'] == 1 && array_sum($s['weeks']) === 1);
        $this->get('/admin/analytics')->assertOk()->assertSee('Fitness');
        $this->get('/admin/users?q=dara')->assertOk()->assertSee('dara@example.com');
        $this->get('/admin/users?q=unrelated')->assertDontSee('dara@example.com');
        $this->get('/admin/habits?q=jog')->assertOk()->assertSee('Fitness');
        $this->post('/admin/reports', ['name' => 'Weekly', 'format' => 'CSV', 'period' => 7])->assertRedirect('/admin/reports');
        $this->get('/admin/reports')->assertOk()->assertSee('Your report is ready');
        $report = DB::table('reports')->first();
        $response = $this->get('/admin/reports/'.$report->id)->assertOk()->assertDownload();
        $this->assertStringContainsString('2026-01-09,1,1,100', $response->streamedContent());
        $this->post('/admin/reports', ['name' => 'JSON summary', 'format' => 'JSON', 'period' => 30])->assertSessionHas('report');
        $this->get('/admin/reports/'.DB::table('reports')->max('id'))->assertJsonCount(30);
        $this->get('/admin/logs')->assertOk()->assertSee('community report');
        $this->delete('/admin/logs')->assertRedirect('/admin/logs');
        $this->assertDatabaseCount('activity_log', 0);
    }

    public function test_average_streak_includes_only_active_members_even_without_habits(): void
    {
        $this->travelTo('2026-01-09 08:00:00');
        $this->actingAs(Administrator::factory()->create(), 'admin');
        User::factory()->create();
        foreach ([true, false] as $active) {
            $member = User::factory()->create(['active' => $active]);
            $habit = Habit::factory()->create(['user_id' => $member->id]);
            HabitCompletion::factory()->create(['habit_id' => $habit->id, 'completed_on' => '2026-01-09']);
        }
        $this->get('/admin')->assertViewHas('stats', fn ($s) => $s['users'] === 3 && $s['average'] === 0.5);
        User::query()->update(['active' => false]);
        $this->get('/admin')->assertViewHas('stats', fn ($s) => $s['users'] === 3 && $s['average'] === 0);
    }

    public function test_admin_status_controls_mobile_sign_in_and_habit_visibility(): void
    {
        $user = User::factory()->create();
        $habit = Habit::factory()->create(['user_id' => $user->id]);
        $token = $user->createToken('phone')->plainTextToken;
        $this->actingAs(Administrator::factory()->create(['owner' => true]), 'admin');
        $this->patch('/admin/habits/'.$habit->id, ['active' => 0])->assertRedirect();
        $this->withToken($token)->getJson('/api/v1/habits')->assertExactJson(['data' => []]);
        $this->patch('/admin/habits/'.$habit->id, ['active' => 1])->assertRedirect();
        $this->getJson('/api/v1/habits')->assertJsonPath('data.0.id', $habit->id);
        $this->patch('/admin/users/'.$user->id, ['active' => 0])->assertRedirect();
        $this->assertDatabaseCount('personal_access_tokens', 0);
        $this->postJson('/api/v1/login', ['email' => $user->email, 'password' => 'password'])->assertUnprocessable();
        $this->patch('/admin/users/'.$user->id, ['active' => 1])->assertRedirect();
        $this->postJson('/api/v1/login', ['email' => $user->email, 'password' => 'password'])->assertOk();
        $this->delete('/admin/sessions')->assertRedirect();
        $this->assertDatabaseCount('personal_access_tokens', 0);
    }

    public function test_only_owners_can_invite_clear_or_reset_sessions(): void
    {
        $this->actingAs(Administrator::factory()->create(), 'admin');
        $this->post('/admin/invite')->assertForbidden();
        $this->delete('/admin/logs')->assertForbidden();
        $this->delete('/admin/sessions')->assertForbidden();
        $this->patch('/admin/settings', ['name' => 'Tester', 'workspace' => 'Community', 'timezone' => 'Asia/Phnom_Penh', 'events' => ['habit']])->assertSessionHas('notice');
        $this->get('/admin/settings')->assertOk()->assertSee('Community')->assertDontSee('Add administrator');
        $this->assertSame(['habit'], Administrator::sole()->preferences['events']);
    }

    public function test_invitations_are_single_use_and_password_recovery_uses_the_admin_broker(): void
    {
        Notification::fake();
        $owner = Administrator::factory()->create(['owner' => true]);
        $this->actingAs($owner, 'admin');
        $this->post('/admin/invite', ['name' => 'Manager', 'email' => 'manager@example.com'])->assertSessionHas('invitation');
        $link = session('invitation');
        $this->post('/admin/logout');
        $this->get($link)->assertOk()->assertSee('Set your password');
        $data = ['email' => 'manager@example.com', 'token' => basename(parse_url($link, PHP_URL_PATH)), 'password' => 'New-password-135', 'password_confirmation' => 'New-password-135'];
        $this->post('/admin/reset', $data)->assertRedirect('/')->assertSessionHas('notice');
        $this->post('/admin/reset', $data)->assertSessionHasErrors('email');
        $this->post('/admin/forgot', ['email' => $owner->email])->assertRedirect('/');
        Notification::assertSentTo($owner, ResetPassword::class);
        $this->post('/admin/login', $data)->assertRedirect('/admin');
        $this->assertFalse(auth('admin')->user()->owner);
    }
}
