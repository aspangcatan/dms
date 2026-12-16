<?php

namespace Tests\Feature\Access;

use App\DataTransferObjects\Access\ExtendAccessData;
use App\DataTransferObjects\Access\GrantAccessData;
use App\Models\DocumentAccessGrant;
use App\Models\RequestDocument;
use App\Models\SystemSetting;
use App\Models\User;
use App\Services\DocumentAccessService;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AccessReminderTest extends TestCase
{
    use RefreshDatabase;

    private User $doctor;

    private User $records;

    protected function setUp(): void
    {
        parent::setUp();

        $this->travelTo('2026-12-16 09:00:00');
        $this->doctor = User::factory()->doctor()->create();
        $this->records = User::factory()->medicalRecords()->create();
    }

    private function grant(int $days): DocumentAccessGrant
    {
        return app(DocumentAccessService::class)->grantOriginalAccess(
            new GrantAccessData(RequestDocument::factory()->requestedBy($this->doctor)->create(), $this->records, $days, true, true),
        );
    }

    private function assertRemindersAfterRun(int $count): void
    {
        $this->artisan('access:remind')->assertSuccessful();
        $this->assertSame($count, $this->doctor->notifications()->where('data', 'like', '%Access ends soon%')->count());
    }

    public function test_a_doctor_is_reminded_once_one_day_before(): void
    {
        $grant = $this->grant(7); // ends 2026-12-23 23:59:59

        $this->travelTo('2026-12-22 23:59:58');
        $this->assertRemindersAfterRun(0);
        $this->travelTo('2026-12-22 23:59:59');
        $this->assertRemindersAfterRun(1);
        $this->assertRemindersAfterRun(1);

        $data = $this->doctor->notifications()->sole()->data;
        $this->assertSame('Your access to a document ends on Dec 23, 2026 11:59 PM.', $data['message']);
        $this->assertSame($grant->document->request->reference_number, $data['reference_number']);
        $this->assertStringNotContainsString($grant->document->title, json_encode($data));
    }

    public function test_extended_access_is_announced_again(): void
    {
        $grant = $this->grant(3);
        $this->travelTo('2026-12-19 10:00:00');
        $this->assertRemindersAfterRun(1);

        app(DocumentAccessService::class)->extendAccess(new ExtendAccessData($grant, $this->records, 5, 'Follow-up'));
        $this->assertRemindersAfterRun(1);
        $this->travelTo('2026-12-24 10:00:00');
        $this->assertRemindersAfterRun(2);
    }

    public function test_no_reminder_for_access_that_is_short_ended_or_cannot_be_used(): void
    {
        SystemSetting::create(['setting_key' => 'expiry_reminder_days', 'setting_value' => 3]);
        $this->grant(1); // shorter than the reminder period
        app(DocumentAccessService::class)->revokeGrant($this->grant(5), $this->records, 'Wrong scan');
        $this->grant(5)->document->forceFill(['restricted_at' => now()])->save();

        $this->assertRemindersAfterRun(0);
        $this->travelTo('2026-12-20 10:00:00');
        $this->assertRemindersAfterRun(0);
        $this->travelTo('2026-12-30 10:00:00');
        $this->assertRemindersAfterRun(0);
    }

    public function test_reminders_can_be_turned_off(): void
    {
        SystemSetting::create(['setting_key' => 'expiry_reminder_days', 'setting_value' => 0]);
        $this->grant(3);
        $this->travelTo('2026-12-19 10:00:00');
        $this->assertRemindersAfterRun(0);
    }

    public function test_it_is_scheduled(): void
    {
        $event = collect(app(Schedule::class)->events())->first(fn ($event) => str_contains((string) $event->command, 'access:remind'));

        $this->assertSame('*/10 * * * *', $event?->expression);
    }
}
