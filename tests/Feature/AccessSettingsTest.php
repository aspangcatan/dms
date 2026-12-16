<?php

namespace Tests\Feature;

use App\Enums\Setting;
use App\Models\DocumentCategory;
use App\Models\User;
use App\Services\SettingsService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class AccessSettingsTest extends TestCase
{
    use RefreshDatabase;

    private const URL = '/admin/access-settings';

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();
        $this->admin = User::factory()->admin()->create();
    }

    private function payload(array $changes = []): array
    {
        return $changes + [
            'duration_choices' => [1, 3, 5, 7, 15, 30], 'max_access_days' => 30, 'allow_custom_duration' => true, 'allow_extension' => true,
            'count_calendar_days' => true, 'sharing_enabled' => true, 'default_can_download' => false, 'default_can_share' => true, 'expiry_reminder_days' => 1,
        ];
    }

    private function setting(Setting $setting): mixed
    {
        return app(SettingsService::class)->get($setting);
    }

    public function test_an_administrator_changes_settings_and_only_changes_are_audited(): void
    {
        $this->actingAs($this->admin)->get(self::URL)->assertInertia(fn ($page) => $page
            ->component('Admin/AccessSettings')->where('settings', fn ($settings) => collect($settings)->all() == $this->payload()));

        $this->put(self::URL, $this->payload(['duration_choices' => ['14', '2', 2], 'max_access_days' => 60, 'allow_extension' => false]))
            ->assertSessionHasNoErrors()->assertSessionHas('success');

        $this->assertSame([2, 14], $this->setting(Setting::DurationChoices));
        $this->assertSame(60, $this->setting(Setting::MaxAccessDays));
        $this->assertFalse($this->setting(Setting::AllowExtension));
        $log = DB::table('audit_logs')->where('action', 'settings.updated')->sole();
        $this->assertSame($this->admin->id, $log->user_id);
        $this->assertSame(['duration_choices', 'max_access_days', 'allow_extension'], array_keys(json_decode($log->metadata, true)['after']));

        // Saving the same values again changes nothing, and turning one back on works.
        $this->put(self::URL, $this->payload(['duration_choices' => [2, 14], 'max_access_days' => 60, 'allow_extension' => false]));
        $this->assertSame(1, DB::table('audit_logs')->where('action', 'settings.updated')->count());
        $this->put(self::URL, $this->payload());
        $this->assertTrue($this->setting(Setting::AllowExtension));
    }

    public function test_settings_are_validated(): void
    {
        $this->actingAs($this->admin);

        foreach ([
            'max_access_days' => ['max_access_days' => 0],
            'duration_choices' => ['duration_choices' => []],
            'duration_choices.0' => ['duration_choices' => ['abc']],
            'duration_choices.1' => ['duration_choices' => [3, 31]],
            'allow_extension' => ['allow_extension' => null],
            'expiry_reminder_days' => ['expiry_reminder_days' => 31],
        ] as $field => $change) {
            $this->put(self::URL, $this->payload($change))->assertSessionHasErrors($field);
        }
        $this->put(self::URL, $this->payload(['max_access_days' => 366]))->assertSessionHasErrors('max_access_days');

        $this->assertDatabaseCount('system_settings', 0);
    }

    public function test_the_longest_access_cannot_be_shorter_than_a_category(): void
    {
        DocumentCategory::factory()->create(['name' => 'Imaging Results', 'access_days' => 20]);

        $this->actingAs($this->admin)->put(self::URL, $this->payload(['max_access_days' => 10, 'duration_choices' => [5]]))->assertSessionHas('error');
        $this->assertDatabaseCount('system_settings', 0);
        $this->put(self::URL, $this->payload(['max_access_days' => 20, 'duration_choices' => [5]]))->assertSessionHas('success');
    }

    public function test_only_administrators_can_use_the_page(): void
    {
        foreach ([User::factory()->doctor()->create(), User::factory()->medicalRecords()->create()] as $user) {
            $this->actingAs($user)->get(self::URL)->assertForbidden();
            $this->put(self::URL, $this->payload())->assertForbidden();
        }
    }
}
