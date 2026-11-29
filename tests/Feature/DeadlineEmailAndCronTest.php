<?php

namespace Tests\Feature;

use App\Mail\DeadlineReminderMail;
use App\Models\HistoryEvent;
use App\Models\Subject;
use App\Models\Task;
use App\Models\User;
use App\Models\Workgroup;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class DeadlineEmailAndCronTest extends TestCase
{
    use RefreshDatabase;

    private const TOKEN = 'test-cron-token-0123456789-abcdefghij';

    private User $member;

    private Workgroup $workgroup;

    protected function setUp(): void
    {
        parent::setUp();

        $this->member = User::factory()->create(['role' => 'team_member', 'name' => 'Bala', 'email' => 'bala@example.test']);
        $this->workgroup = Workgroup::create([
            'subject_id' => Subject::create(['code' => 'WAD201', 'name' => 'Web Apps'])->id,
            'name' => 'Alpha Team',
        ]);
        $this->workgroup->members()->sync([$this->member->id]);
    }

    private function task(string $title, $dueDate, array $attributes = []): Task
    {
        return Task::create($attributes + [
            'workgroup_id' => $this->workgroup->id,
            'assigned_to' => $this->member->id,
            'title' => $title,
            'status' => 'in_progress',
            'due_date' => $dueDate,
        ]);
    }

    private function reminders(): \Illuminate\Support\Collection
    {
        return HistoryEvent::query()->where('user_id', $this->member->id)->where('title', 'Deadline reminder')->get();
    }

    public function test_reminders_start_three_days_before_the_deadline(): void
    {
        $this->task('Three days', now()->addDays(3)->setTime(17, 0));
        $this->task('Two days', now()->addDays(2)->setTime(17, 0));
        $this->task('Tomorrow', now()->addDay()->setTime(17, 0));
        $this->task('Four days', now()->addDays(4)->setTime(17, 0));
        $this->task('Today', now()->setTime(23, 0));
        $this->task('Finished', now()->addDays(2), ['status' => 'completed']);

        $this->artisan('history:deadline-reminders')->assertSuccessful();

        $this->assertEqualsCanonicalizing(
            ['WAD201 is due in 3 days.', 'WAD201 is due in 2 days.', 'WAD201 is due tomorrow.'],
            $this->reminders()->pluck('message')->all(),
        );
    }

    public function test_the_same_task_is_reminded_every_day_for_three_days(): void
    {
        $start = now()->startOfDay();
        $this->task('Report', $start->copy()->addDays(3)->setTime(12, 0));

        foreach (['WAD201 is due in 3 days.', 'WAD201 is due in 2 days.', 'WAD201 is due tomorrow.'] as $day => $message) {
            $this->travelTo($start->copy()->addDays($day)->setTime(9, 0));
            $this->artisan('history:deadline-reminders')->assertSuccessful();
            $this->assertSame($message, $this->reminders()->sortByDesc('id')->first()->message);
        }

        $this->assertCount(3, $this->reminders());
    }

    public function test_email_alerts_are_off_for_new_users(): void
    {
        $this->assertFalse(User::factory()->create()->fresh()->email_alerts);
    }

    public function test_reminder_is_emailed_only_when_email_notifications_is_on(): void
    {
        Mail::fake();
        $this->task('Database design', now()->addDays(2)->setTime(17, 0));

        $this->artisan('history:deadline-reminders')->assertSuccessful();
        Mail::assertNothingSent();

        $this->member->update(['email_alerts' => true]);
        HistoryEvent::query()->delete();
        $this->artisan('history:deadline-reminders')->assertSuccessful();

        Mail::assertSent(DeadlineReminderMail::class, fn (DeadlineReminderMail $mail): bool => $mail->hasTo('bala@example.test')
            && $mail->heading === 'Deadline reminder'
            && $mail->taskTitle === 'Database design'
            && $mail->alertText === 'WAD201 is due in 2 days.');
    }

    public function test_no_email_when_deadline_alerts_are_switched_off(): void
    {
        Mail::fake();
        $this->member->update(['email_alerts' => true, 'notify_deadlines' => false]);
        $this->task('Database design', now()->addDay()->setTime(17, 0));

        $this->artisan('history:deadline-reminders')->assertSuccessful();

        Mail::assertNothingSent();
        $this->assertCount(0, $this->reminders());
    }

    public function test_overdue_notice_is_emailed_too(): void
    {
        Mail::fake();
        $this->member->update(['email_alerts' => true]);
        $this->task('Testing chapter', now()->subDay()->setTime(17, 0));

        $this->artisan('history:deadline-reminders')->assertSuccessful();

        Mail::assertSent(DeadlineReminderMail::class, fn (DeadlineReminderMail $mail): bool => $mail->heading === 'Task overdue');
    }

    public function test_settings_switch_saves_email_notifications(): void
    {
        $this->actingAs($this->member)
            ->put(route('settings.alerts.update'), ['email_alerts' => '1'])
            ->assertSessionHas('status', 'Notification preferences updated.');
        $this->assertTrue($this->member->fresh()->email_alerts);

        $this->actingAs($this->member->fresh())
            ->get(route('settings'))
            ->assertSee('name="email_alerts" value="1" checked', false)
            ->assertSee('bala@example.test');
    }

    public function test_daily_alerts_address_needs_the_secret_token(): void
    {
        // Not set up: the address does not exist.
        config(['services.cron.token' => null]);
        $this->get('/cron/daily-alerts/'.self::TOKEN)->assertNotFound();

        // Too short to be safe: refused as well.
        config(['services.cron.token' => 'short']);
        $this->get('/cron/daily-alerts/short')->assertNotFound();

        config(['services.cron.token' => self::TOKEN]);
        $this->get('/cron/daily-alerts/wrong-token-0123456789-abcdefghijkl')->assertNotFound();
    }

    public function test_daily_alerts_address_runs_the_reminders_once_a_day(): void
    {
        config(['services.cron.token' => self::TOKEN]);
        $this->task('Report', now()->addDay()->setTime(17, 0));

        $this->get('/cron/daily-alerts/'.self::TOKEN)
            ->assertOk()
            ->assertJson(['status' => 'done']);
        $this->assertCount(1, $this->reminders());

        // Opened again the same day: nothing is sent twice.
        $this->get('/cron/daily-alerts/'.self::TOKEN)
            ->assertOk()
            ->assertJson(['status' => 'already ran today']);
        $this->assertCount(1, $this->reminders());
    }
}
