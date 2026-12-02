<?php

namespace Tests\Feature;

use App\Models\ReminderDelivery;
use App\Models\Schedule;
use App\Models\SchedulePayment;
use App\Models\User;
use Carbon\CarbonImmutable;
use Database\Seeders\SuperAdminSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class ScheduleTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(SuperAdminSeeder::class);
    }

    private function userWithSchedulePermissions(): User
    {
        $user = User::factory()->create();
        $user->assignRole('User');

        return $user;
    }

    public function test_authenticated_user_can_create_a_schedule(): void
    {
        $user = $this->userWithSchedulePermissions();
        $scheduledFor = now()->addDay()->format('Y-m-d\\TH:i');

        $response = $this->actingAs($user)->post(route('schedules.store'), [
            'title' => 'Kirim revisi proposal',
            'scheduled_for' => $scheduledFor,
            'reminder_minutes' => 4320,
            'whatsapp_numbers' => ['081234567890', '081298765432'],
        ]);

        $response->assertRedirect(route('schedules.index'));
        $this->assertDatabaseHas('schedules', [
            'user_id' => $user->id,
            'title' => 'Kirim revisi proposal',
            'reminder_minutes' => 4320,
        ]);
        $this->assertMatchesRegularExpression('/^[0-9a-f-]{36}$/', Schedule::query()->value('id'));
        $this->assertSame(['081234567890', '081298765432'], Schedule::query()->sole()->whatsapp_numbers);
    }

    public function test_schedule_requires_a_title_and_future_time_when_created(): void
    {
        $user = $this->userWithSchedulePermissions();

        $response = $this->actingAs($user)->from(route('schedules.create'))->post(route('schedules.store'), [
            'title' => '',
            'scheduled_for' => now()->subMinute()->format('Y-m-d\\TH:i'),
            'reminder_minutes' => 123,
        ]);

        $response->assertSessionHasErrors(['title', 'scheduled_for', 'reminder_minutes']);
        $this->assertDatabaseCount('schedules', 0);
    }

    public function test_schedule_requires_valid_whatsapp_numbers_when_created(): void
    {
        $user = $this->userWithSchedulePermissions();

        $response = $this->actingAs($user)->from(route('schedules.create'))->post(route('schedules.store'), [
            'title' => 'Perpanjangan domain',
            'scheduled_for' => now()->addDay()->format('Y-m-d\\TH:i'),
            'reminder_minutes' => 4320,
            'whatsapp_numbers' => ['nomor-tidak-valid'],
        ]);

        $response->assertRedirect(route('schedules.create'));
        $response->assertSessionHasErrors('whatsapp_numbers.0');
        $this->assertDatabaseCount('schedules', 0);
    }

    public function test_user_cannot_update_another_users_schedule(): void
    {
        $owner = $this->userWithSchedulePermissions();
        $schedule = Schedule::factory()->for($owner)->create();
        $user = $this->userWithSchedulePermissions();

        $response = $this->actingAs($user)->put(route('schedules.update', $schedule), [
            'title' => 'Jadwal tidak sah',
            'scheduled_for' => now()->addDay()->format('Y-m-d\\TH:i'),
            'reminder_minutes' => 4320,
        ]);

        $response->assertForbidden();
        $this->assertSame($schedule->title, $schedule->refresh()->title);
    }

    public function test_user_can_delete_their_schedule(): void
    {
        $user = $this->userWithSchedulePermissions();
        $schedule = Schedule::factory()->for($user)->create();

        $response = $this->actingAs($user)->delete(route('schedules.destroy', $schedule));

        $response->assertRedirect(route('schedules.index'));
        $this->assertModelMissing($schedule);
    }

    public function test_schedule_list_filters_by_due_date_or_month_and_paginates_results(): void
    {
        $this->travelTo(CarbonImmutable::parse('2026-01-01 09:00:00', 'Asia/Jakarta'));
        $user = $this->userWithSchedulePermissions();

        Schedule::factory()->count(11)->for($user)->sequence(fn ($sequence) => [
            'title' => 'Jadwal Januari '.($sequence->index + 1),
            'scheduled_for' => '2026-01-15 09:00:00',
        ])->create();
        Schedule::factory()->for($user)->create([
            'title' => 'Jadwal Februari',
            'scheduled_for' => '2026-02-15 09:00:00',
        ]);

        $this->actingAs($user)
            ->get(route('schedules.index', ['filter' => 'date', 'due_date' => '2026-01-15']))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Schedules/Index')
                ->has('schedules.data', 10)
                ->where('schedules.pagination.total', 11)
                ->where('schedules.pagination.last_page', 2)
                ->where('filters.due_date', '2026-01-15'));

        $this->actingAs($user)
            ->get(route('schedules.index', ['filter' => 'month', 'due_month' => '2026-02']))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->has('schedules.data', 1)
                ->where('schedules.data.0.title', 'Jadwal Februari')
                ->where('filters.due_month', '2026-02'));
    }

    public function test_user_can_manually_send_a_combined_filtered_schedule_summary(): void
    {
        $this->travelTo(CarbonImmutable::parse('2026-01-01 09:00:00', 'Asia/Jakarta'));
        config()->set('services.fonnte.token', 'fonnte-test-token');
        Http::preventStrayRequests();
        Http::fake(['https://api.fonnte.com/send' => Http::response(['status' => true])]);
        $user = $this->userWithSchedulePermissions();
        Schedule::factory()->for($user)->create([
            'title' => 'Domain',
            'scheduled_for' => '2026-01-15 09:00:00',
            'whatsapp_numbers' => ['081234567890', '081298765432'],
        ]);
        Schedule::factory()->for($user)->create([
            'title' => 'Server',
            'scheduled_for' => '2026-01-15 09:00:00',
            'whatsapp_numbers' => ['081298765432', '081211111111'],
        ]);

        $this->actingAs($user)
            ->post(route('schedules.send-filtered'), ['filter' => 'date', 'due_date' => '2026-01-15'])
            ->assertRedirect(route('schedules.index', ['filter' => 'date', 'due_date' => '2026-01-15']))
            ->assertSessionHas('status', 'Ringkasan 2 jadwal telah dikirim ke 3 nomor WhatsApp.');

        Http::assertSent(function (Request $request): bool {
            return $request['target'] === '081234567890,081298765432,081211111111'
                && str_contains($request['message'], '1. Domain (15/01/2026 09:00 WIB)')
                && str_contains($request['message'], '2. Server (15/01/2026 09:00 WIB)');
        });
        $this->assertDatabaseCount('reminder_deliveries', 0);
    }

    public function test_schedule_history_lists_past_due_dates_and_delivery_statuses(): void
    {
        $this->travelTo(CarbonImmutable::parse('2026-04-20 10:00:00', 'Asia/Jakarta'));
        $user = $this->userWithSchedulePermissions();
        $schedule = Schedule::factory()->for($user)->create([
            'title' => 'Pembayaran server',
            'scheduled_for' => '2026-01-15 09:00:00',
            'created_at' => '2026-01-01 09:00:00',
        ]);
        ReminderDelivery::query()->create([
            'schedule_id' => $schedule->id,
            'occurrence_at' => '2026-03-15 09:00:00',
            'reminder_at' => '2026-03-12 09:00:00',
            'sent_at' => '2026-03-12 09:00:00',
        ]);
        SchedulePayment::query()->create([
            'schedule_id' => $schedule->id,
            'occurrence_at' => '2026-03-15 09:00:00',
            'paid_at' => '2026-03-13 09:00:00',
        ]);

        $response = $this->actingAs($user)->get(route('schedules.history', $schedule));

        $response->assertOk()->assertInertia(fn (Assert $page) => $page
            ->component('Schedules/History')
            ->where('schedule.title', 'Pembayaran server')
            ->has('history.data', 5)
            ->where('history.pagination.current_page', 1)
            ->where('history.data.0.payment_status', 'unpaid')
            ->where('history.data.1.payment_status', 'late')
            ->where('history.data.2.status', 'sent')
            ->where('history.data.2.payment_status', 'paid')
            ->where('history.data.2.paid_at', '2026-03-13T09:00:00+07:00'));
    }

    public function test_user_can_mark_an_upcoming_schedule_payment_as_paid(): void
    {
        $this->travelTo(CarbonImmutable::parse('2026-01-10 10:00:00', 'Asia/Jakarta'));
        $user = $this->userWithSchedulePermissions();
        $schedule = Schedule::factory()->for($user)->create([
            'scheduled_for' => '2026-02-15 09:00:00',
        ]);

        $response = $this->actingAs($user)->post(route('schedules.payments.store', $schedule), [
            'occurrence_at' => '2026-02-15T02:00:00+00:00',
        ]);

        $response->assertRedirect(route('schedules.history', $schedule));
        $payment = SchedulePayment::query()->sole();
        $this->assertSame($schedule->id, $payment->schedule_id);
        $this->assertNotNull($payment->paid_at);
    }

    public function test_history_shows_the_next_bill_after_the_upcoming_bill_is_paid(): void
    {
        $this->travelTo(CarbonImmutable::parse('2026-01-10 10:00:00', 'Asia/Jakarta'));
        $user = $this->userWithSchedulePermissions();
        $schedule = Schedule::factory()->for($user)->create([
            'scheduled_for' => '2026-02-15 09:00:00',
        ]);
        SchedulePayment::query()->create([
            'schedule_id' => $schedule->id,
            'occurrence_at' => '2026-02-15 09:00:00',
            'paid_at' => '2026-01-10 10:00:00',
        ]);

        $response = $this->actingAs($user)->get(route('schedules.history', $schedule));

        $response->assertOk()->assertInertia(fn (Assert $page) => $page
            ->component('Schedules/History')
            ->has('history.data', 2)
            ->where('history.data.0.payment_status', 'unpaid')
            ->where('history.data.1.payment_status', 'paid'));
    }

    public function test_user_cannot_mark_another_users_schedule_payment_as_paid(): void
    {
        $schedule = Schedule::factory()->for($this->userWithSchedulePermissions())->create();
        $user = $this->userWithSchedulePermissions();

        $this->actingAs($user)
            ->post(route('schedules.payments.store', $schedule), [
                'occurrence_at' => $schedule->scheduled_for->toIso8601String(),
            ])
            ->assertForbidden();
    }

    public function test_user_cannot_view_another_users_schedule_history(): void
    {
        $schedule = Schedule::factory()->for($this->userWithSchedulePermissions())->create();
        $user = $this->userWithSchedulePermissions();

        $this->actingAs($user)
            ->get(route('schedules.history', $schedule))
            ->assertForbidden();
    }
}
