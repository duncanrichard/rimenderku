<?php

namespace Tests\Feature;

use App\Models\ReminderDelivery;
use App\Models\Schedule;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class InAppNotificationTest extends TestCase
{
    use RefreshDatabase;

    public function test_user_sees_only_their_unread_schedule_notifications(): void
    {
        $user = User::factory()->create();
        $schedule = Schedule::factory()->for($user)->create(['title' => 'Pembayaran server']);
        $delivery = ReminderDelivery::query()->create([
            'schedule_id' => $schedule->id,
            'occurrence_at' => '2026-12-01 09:00:00',
            'reminder_at' => '2026-11-28 09:00:00',
            'sent_at' => '2026-11-28 09:00:00',
        ]);
        $readDelivery = ReminderDelivery::query()->create([
            'schedule_id' => $schedule->id,
            'occurrence_at' => '2027-01-01 09:00:00',
            'reminder_at' => '2026-12-29 09:00:00',
            'sent_at' => '2026-12-29 09:00:00',
            'read_at' => '2026-12-29 09:01:00',
        ]);
        $otherSchedule = Schedule::factory()->for(User::factory())->create();
        ReminderDelivery::query()->create([
            'schedule_id' => $otherSchedule->id,
            'occurrence_at' => '2026-12-02 09:00:00',
            'reminder_at' => '2026-11-29 09:00:00',
            'sent_at' => '2026-11-29 09:00:00',
        ]);

        $this->actingAs($user)
            ->getJson(route('notifications.summary'))
            ->assertOk()
            ->assertJsonPath('total_count', 1)
            ->assertJsonCount(1, 'notifications')
            ->assertJsonPath('notifications.0.id', $delivery->id)
            ->assertJsonPath('notifications.0.message', 'Pembayaran server jatuh tempo 01/12/26');

        $this->assertNotNull($readDelivery->read_at);
    }

    public function test_user_can_mark_only_their_own_notification_as_read(): void
    {
        $owner = User::factory()->create();
        $schedule = Schedule::factory()->for($owner)->create();
        $delivery = ReminderDelivery::query()->create([
            'schedule_id' => $schedule->id,
            'occurrence_at' => '2026-12-01 09:00:00',
            'reminder_at' => '2026-11-28 09:00:00',
            'sent_at' => '2026-11-28 09:00:00',
        ]);

        $this->actingAs($owner)
            ->postJson(route('notifications.mark-read'), ['id' => $delivery->id])
            ->assertOk()
            ->assertJsonPath('total_count', 0);

        $this->assertNotNull($delivery->refresh()->read_at);

        $otherUser = User::factory()->create();
        $otherDelivery = ReminderDelivery::query()->create([
            'schedule_id' => Schedule::factory()->for($otherUser)->create()->id,
            'occurrence_at' => '2027-01-01 09:00:00',
            'reminder_at' => '2026-12-29 09:00:00',
            'sent_at' => '2026-12-29 09:00:00',
        ]);

        $this->actingAs($owner)
            ->postJson(route('notifications.mark-read'), ['id' => $otherDelivery->id])
            ->assertNotFound();
    }
}
