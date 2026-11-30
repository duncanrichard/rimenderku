<?php

namespace Tests\Feature;

use App\Models\Schedule;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class DispatchDueScheduleRemindersTest extends TestCase
{
    use RefreshDatabase;

    protected function tearDown(): void
    {
        CarbonImmutable::setTestNow();

        parent::tearDown();
    }

    public function test_due_monthly_reminder_is_published_once_in_the_application(): void
    {
        CarbonImmutable::setTestNow(CarbonImmutable::parse('2027-01-29 10:00:00', 'Asia/Jakarta'));

        $user = User::factory()->create();
        $schedule = Schedule::factory()->for($user)->create([
            'title' => 'Pembayaran server',
            'scheduled_for' => '2027-02-01 10:00:00',
            'reminder_minutes' => 4320,
        ]);

        $this->artisan('reminders:dispatch')->assertSuccessful();
        $this->artisan('reminders:dispatch')->assertSuccessful();

        $this->assertDatabaseHas('reminder_deliveries', [
            'schedule_id' => $schedule->id,
            'sent_at' => '2027-01-29 10:00:00',
        ]);
    }

    public function test_due_monthly_reminder_is_sent_to_all_configured_whatsapp_numbers(): void
    {
        CarbonImmutable::setTestNow(CarbonImmutable::parse('2027-01-29 10:00:00', 'Asia/Jakarta'));
        config()->set('services.fonnte.token', 'fonnte-test-token');
        Http::preventStrayRequests();
        Http::fake([
            'https://api.fonnte.com/send' => Http::response(['status' => true]),
        ]);
        $user = User::factory()->create();
        $schedule = Schedule::factory()->for($user)->create([
            'title' => 'Pembayaran server',
            'scheduled_for' => '2027-02-01 10:00:00',
            'reminder_minutes' => 4320,
            'whatsapp_numbers' => ['081234567890', '081298765432'],
        ]);

        $this->artisan('reminders:dispatch')->assertSuccessful();

        Http::assertSent(function (Request $request): bool {
            return $request->url() === 'https://api.fonnte.com/send'
                && $request->hasHeader('Authorization', 'fonnte-test-token')
                && $request['target'] === '081234567890,081298765432'
                && $request['message'] === "🔔 Pengingat Rimender\n\nPembayaran server akan jatuh tempo pada 01/02/2027 10:00 WIB.\n\nMohon lakukan pengecekan atau perpanjangan sebelum tanggal tersebut.\n\nCek invoice Anda.";
        });
        $this->assertDatabaseHas('reminder_deliveries', [
            'schedule_id' => $schedule->id,
            'sent_at' => '2027-01-29 10:00:00',
            'last_error' => null,
        ]);
    }

    public function test_failed_whatsapp_delivery_is_available_for_a_later_retry(): void
    {
        CarbonImmutable::setTestNow(CarbonImmutable::parse('2027-01-29 10:00:00', 'Asia/Jakarta'));
        config()->set('services.fonnte.token', 'fonnte-test-token');
        Http::preventStrayRequests();
        Http::fake([
            'https://api.fonnte.com/send' => Http::response(['status' => false]),
        ]);
        $user = User::factory()->create();
        $schedule = Schedule::factory()->for($user)->create([
            'scheduled_for' => '2027-02-01 10:00:00',
            'reminder_minutes' => 4320,
            'whatsapp_numbers' => ['081234567890'],
        ]);

        $this->artisan('reminders:dispatch')->assertSuccessful();

        $this->assertDatabaseHas('reminder_deliveries', [
            'schedule_id' => $schedule->id,
            'sent_at' => null,
            'last_error' => 'Fonnte menolak pengiriman WhatsApp.',
        ]);
    }
}
