<?php

namespace Tests\Feature;

use App\Models\User;
use App\Notifications\RequestNotification;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class NotificationPageTest extends TestCase
{
    use RefreshDatabase;

    public function test_it_lists_all_of_your_own_notifications(): void
    {
        [$doctor, $other] = User::factory()->doctor()->count(2)->create();
        foreach (range(1, 21) as $number) {
            $doctor->notify(new RequestNotification('MRR-2026-000001', "Notice {$number}", 'Text.'));
        }

        $this->actingAs($doctor)->get('/notifications')->assertInertia(fn ($page) => $page
            ->component('Notifications/Index')->has('inbox.data', 20)->where('inbox.total', 21)->where('inbox.data.0.url', '/requests/MRR-2026-000001'));
        $this->actingAs($other)->get('/notifications')->assertInertia(fn ($page) => $page->where('inbox.total', 0));
    }
}
