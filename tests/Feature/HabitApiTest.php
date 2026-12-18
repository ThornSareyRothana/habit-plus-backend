<?php

namespace Tests\Feature;

use App\Models\Administrator;
use App\Models\Habit;
use App\Models\HabitCompletion;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class HabitApiTest extends TestCase
{
    use RefreshDatabase;

    public function test_guests_cannot_access_personal_data(): void
    {
        foreach (['me', 'habits', 'statistics'] as $path) {
            $this->getJson('/api/v1/'.$path)->assertUnauthorized();
        }
    }

    public function test_registration_and_logout_revoke_the_issued_token(): void
    {
        $credentials = ['email' => 'Sok@example.com', 'password' => 'testPass123'];
        $response = $this->postJson('/api/v1/register', $credentials + ['password_confirmation' => 'testPass123'])->assertCreated();
        $user = User::where('email', 'sok@example.com')->sole();
        $this->assertTrue(Hash::check('testPass123', $user->password));
        $this->withToken($response->json('token'))->getJson('/api/v1/me')->assertOk()->assertJsonPath('name', 'sok')->assertJsonMissingPath('password');
        $this->postJson('/api/v1/logout')->assertNoContent();
        $this->assertDatabaseCount('personal_access_tokens', 0);
        $this->app['auth']->forgetGuards();
        $this->getJson('/api/v1/me')->assertUnauthorized();
        $this->postJson('/api/v1/login', $credentials)->assertOk()->assertJsonStructure(['token']);
    }

    public function test_bad_credentials_and_invalid_registration_are_rejected(): void
    {
        $user = User::factory()->create();
        $this->postJson('/api/v1/login', ['email' => $user->email, 'password' => 'wrong'])->assertUnprocessable()->assertJsonValidationErrors('email');
        $this->postJson('/api/v1/register', ['email' => strtoupper($user->email), 'password' => 'short'])->assertUnprocessable()->assertJsonValidationErrors(['email', 'password']);
        $this->assertDatabaseCount('personal_access_tokens', 0);
    }

    public function test_habits_and_checkins_are_private(): void
    {
        $habit = Habit::factory()->create();
        Sanctum::actingAs(User::factory()->create());
        $path = '/api/v1/habits/'.$habit->id;
        $this->getJson('/api/v1/habits')->assertExactJson(['data' => []]);
        $this->getJson($path)->assertNotFound();
        $this->patchJson($path, ['name' => 'Changed'])->assertNotFound();
        $this->deleteJson($path)->assertNotFound();
        $this->putJson($path.'/completions/2025-01-01')->assertNotFound();
        $this->deleteJson($path.'/completions/2025-01-01')->assertNotFound();
        $this->getJson('/api/v1/statistics')->assertJsonCount(0, 'streaks');
        $this->assertDatabaseHas('habits', ['id' => $habit->id, 'name' => $habit->name]);
    }

    public function test_scheduled_checkins_are_idempotent_and_count_streaks_across_rest_days(): void
    {
        $this->travelTo('2026-01-09 12:00:00');
        $user = User::factory()->create();
        Sanctum::actingAs($user);
        $id = $this->postJson('/api/v1/habits', [
            'name' => 'Read', 'created' => '2026-01-05', 'days' => [1, 3, 5], 'color' => 4294967295, 'user_id' => 9999,
        ])->assertCreated()->assertJsonPath('data.reminder', 480)->json('data.id');
        $this->assertDatabaseHas('habits', ['id' => $id, 'user_id' => $user->id]);
        $path = '/api/v1/habits/'.$id;
        $this->patchJson($path, ['note' => 'Read a chapter', 'icon' => 0])->assertOk()->assertJsonPath('data.note', 'Read a chapter');
        $this->getJson($path)->assertJsonPath('data.icon', 0);
        foreach (['2026-01-05', '2026-01-07', '2026-01-07'] as $date) {
            $this->putJson($path.'/completions/'.$date)->assertNoContent();
        }
        $this->assertDatabaseCount('habit_completions', 2);
        foreach (['2026-01-02', '2026-01-08', '2026-01-12', 'bad'] as $date) {
            $this->putJson($path.'/completions/'.$date)->assertUnprocessable()->assertJsonValidationErrors('date');
        }
        $this->getJson('/api/v1/statistics?today=2026-01-09')->assertOk()->assertJsonPath('streaks.0.streak', 2)
            ->assertJsonPath('week.4.done', 1)->assertJsonPath('week.5.due', 0)->assertJsonPath('week.6.due', 1);
        $this->deleteJson($path.'/completions/2026-01-07')->assertNoContent();
        $this->getJson('/api/v1/statistics?today=2026-01-09')->assertJsonPath('streaks.0.streak', 0);
        $this->getJson('/api/v1/habits')->assertJsonPath('data.0.dates', ['2026-01-05']);
        $this->deleteJson($path)->assertNoContent();
        $this->assertDatabaseCount('habit_completions', 0);
    }

    public function test_schedule_changes_keep_previous_due_days_and_completed_streaks(): void
    {
        $this->travelTo('2026-01-09 10:00:00');
        $user = User::factory()->create();
        Sanctum::actingAs($user);
        $habit = Habit::factory()->create(['user_id' => $user->id, 'created' => '2026-01-05', 'days' => [1, 3, 5]]);
        $path = '/api/v1/habits/'.$habit->id;
        foreach (['2026-01-05', '2026-01-07', '2026-01-09'] as $date) {
            $this->putJson($path.'/completions/'.$date)->assertNoContent();
        }

        $this->patchJson($path, ['days' => [6, 7], 'utc_offset' => 900])->assertUnprocessable()->assertJsonValidationErrors('utc_offset');
        $this->patchJson($path, ['days' => [6, 7]])->assertOk();
        $this->patchJson($path, ['days' => [7], 'schedule_history' => []])->assertOk()
            ->assertJsonPath('data.schedule_history', [['until' => '2026-01-09', 'days' => [1, 3, 5]]]);
        $this->putJson($path.'/completions/2026-01-06')->assertUnprocessable();
        $this->putJson($path.'/completions/2026-01-09')->assertNoContent();

        $this->travelTo('2026-01-12 10:00:00');
        $this->patchJson($path, ['days' => [1, 2, 3, 4, 5, 6, 7]])->assertOk();
        $this->getJson('/api/v1/statistics?today=2026-01-12')->assertOk()
            ->assertJsonPath('week.0.due', 0)->assertJsonPath('week.1.done', 1)
            ->assertJsonPath('week.3.done', 1)->assertJsonPath('week.4.due', 0)
            ->assertJsonPath('week.5.due', 1)->assertJsonPath('streaks.0.streak', 0);
        $this->putJson($path.'/completions/2026-01-11')->assertNoContent();
        $this->getJson('/api/v1/statistics?today=2026-01-12')->assertJsonPath('streaks.0.streak', 4);
        $this->actingAs(Administrator::factory()->create(), 'admin');
        $this->get('/admin')->assertOk()->assertViewHas('stats', fn ($stats) => $stats['scheduled'] === 4 && $stats['completed'] === 3 && $stats['average'] == 4);
    }

    public function test_invalid_habits_and_settings_return_422(): void
    {
        Sanctum::actingAs(User::factory()->create());
        $this->postJson('/api/v1/habits', ['days' => [0, 2, 2], 'color' => -1, 'reminder' => 1440, 'icon' => 12])
            ->assertUnprocessable()->assertJsonValidationErrors(['name', 'days.0', 'days.1', 'color', 'created', 'reminder', 'icon']);
        $this->patchJson('/api/v1/me', ['settings' => ['unit' => 3, 'language' => 5, 'hide' => 'yes'], 'photo' => 'invalid'])
            ->assertUnprocessable()->assertJsonValidationErrors(['settings.unit', 'settings.language', 'settings.hide']);
        $this->patchJson('/api/v1/me', ['photo' => 'invalid'])->assertUnprocessable()->assertJsonValidationErrors('photo');
        $this->assertDatabaseCount('habits', 0);
    }

    public function test_account_changes_persist_and_account_deletion_removes_all_owned_data(): void
    {
        $user = User::factory()->create();
        $habit = Habit::factory()->create(['user_id' => $user->id]);
        HabitCompletion::factory()->create(['habit_id' => $habit->id]);
        $user->createToken('second device');
        $this->withToken($user->createToken('phone')->plainTextToken);
        $this->patchJson('/api/v1/me', ['name' => 'Sok', 'settings' => ['unit' => 2, 'hide' => true], 'email' => 'other@example.com'])->assertOk();
        $this->patchJson('/api/v1/me', ['settings' => ['language' => 1]])->assertOk();
        $this->getJson('/api/v1/me')->assertJsonPath('name', 'Sok')->assertJsonPath('email', $user->email)
            ->assertJsonPath('settings.unit', 2)->assertJsonPath('settings.hide', true)->assertJsonPath('settings.language', 1);
        $this->deleteJson('/api/v1/me')->assertNoContent();
        foreach (['users', 'personal_access_tokens', 'habits', 'habit_completions'] as $table) {
            $this->assertDatabaseCount($table, 0);
        }
    }
}
