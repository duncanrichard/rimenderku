<?php

namespace App\Http\Controllers;

use App\Actions\MonthlyScheduleOccurrence;
use App\Http\Requests\MarkSchedulePaymentRequest;
use App\Http\Requests\StoreScheduleRequest;
use App\Http\Requests\UpdateScheduleRequest;
use App\Models\ReminderDelivery;
use App\Models\Schedule;
use App\Models\SchedulePayment;
use Carbon\CarbonImmutable;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;

class ScheduleController extends Controller
{
    public function __construct(private MonthlyScheduleOccurrence $occurrences) {}

    /**
     * Display a listing of the resource.
     */
    public function index(): Response
    {
        Gate::authorize('viewAny', Schedule::class);

        return Inertia::render('Schedules/Index', [
            'schedules' => request()->user()->schedules()
                ->get()
                ->map(fn (Schedule $schedule): array => $this->scheduleData($schedule))
                ->sortBy('next_due_at')
                ->values(),
            'status' => session('status'),
        ]);
    }

    /**
     * Show the form for creating a new resource.
     */
    public function create(): Response
    {
        Gate::authorize('create', Schedule::class);

        return Inertia::render('Schedules/Create');
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(StoreScheduleRequest $request): RedirectResponse
    {
        Gate::authorize('create', Schedule::class);

        $request->user()->schedules()->create($request->validated());

        return to_route('schedules.index')->with('status', 'Jadwal berhasil dibuat.');
    }

    /**
     * Display the specified resource.
     */
    public function show(Schedule $schedule): RedirectResponse
    {
        Gate::authorize('view', $schedule);

        return to_route('schedules.edit', $schedule);
    }

    /**
     * Show the form for editing the specified resource.
     */
    public function edit(Schedule $schedule): Response
    {
        Gate::authorize('update', $schedule);

        return Inertia::render('Schedules/Edit', [
            'schedule' => $this->scheduleData($schedule),
        ]);
    }

    public function history(Schedule $schedule): Response
    {
        Gate::authorize('view', $schedule);

        $now = now()->toImmutable();
        $deliveries = $schedule->reminderDeliveries()
            ->where('occurrence_at', '<=', $now)
            ->get()
            ->keyBy(fn (ReminderDelivery $delivery): string => $this->occurrenceKey(CarbonImmutable::instance($delivery->occurrence_at)));
        $payments = $schedule->payments()
            ->get()
            ->keyBy(fn (SchedulePayment $payment): string => $this->occurrenceKey(CarbonImmutable::instance($payment->occurrence_at)));
        $occurrences = collect($this->occurrences->historyBefore($schedule, $now));
        $nextOccurrence = $this->occurrences->nextAfter($schedule, $now);

        while ($payments->has($this->occurrenceKey($nextOccurrence))) {
            $occurrences->push($nextOccurrence);
            $nextOccurrence = $this->occurrences->inMonth($schedule, $nextOccurrence->addMonthNoOverflow());
        }

        $occurrences->push($nextOccurrence);
        $history = $occurrences
            ->reverse()
            ->map(function (CarbonImmutable $occurrence) use ($now, $schedule, $deliveries, $payments): array {
                $delivery = $deliveries->get($this->occurrenceKey($occurrence));
                $payment = $payments->get($this->occurrenceKey($occurrence));

                return [
                    'due_at' => $occurrence->toIso8601String(),
                    'reminder_at' => $occurrence->subMinutes($schedule->reminder_minutes)->toIso8601String(),
                    'status' => $delivery?->sent_at !== null
                        ? 'sent'
                        : ($delivery?->last_error !== null ? 'failed' : 'pending'),
                    'payment_status' => $payment?->paid_at !== null
                        ? 'paid'
                        : ($occurrence->lessThanOrEqualTo($now) ? 'late' : 'unpaid'),
                    'paid_at' => $payment?->paid_at?->toIso8601String(),
                ];
            })
            ->values();
        $perPage = 10;
        $lastPage = max((int) ceil($history->count() / $perPage), 1);
        $currentPage = min(max((int) request('page', 1), 1), $lastPage);

        return Inertia::render('Schedules/History', [
            'schedule' => [
                'id' => $schedule->id,
                'title' => $schedule->title,
            ],
            'history' => [
                'data' => $history->forPage($currentPage, $perPage)->values(),
                'pagination' => [
                    'current_page' => $currentPage,
                    'last_page' => $lastPage,
                    'total' => $history->count(),
                ],
            ],
        ]);
    }

    public function markPaid(MarkSchedulePaymentRequest $request, Schedule $schedule): RedirectResponse
    {
        Gate::authorize('update', $schedule);

        $occurrenceAt = CarbonImmutable::parse($request->validated('occurrence_at'));

        $schedule->payments()->updateOrCreate(
            ['occurrence_at' => $occurrenceAt],
            ['paid_at' => now()],
        );

        return to_route('schedules.history', $schedule)->with('status', 'Pembayaran berhasil ditandai lunas.');
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(UpdateScheduleRequest $request, Schedule $schedule): RedirectResponse
    {
        $schedule->update($request->validated());

        return to_route('schedules.index')->with('status', 'Jadwal berhasil diperbarui.');
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(Schedule $schedule): RedirectResponse
    {
        Gate::authorize('delete', $schedule);

        $schedule->delete();

        return to_route('schedules.index')->with('status', 'Jadwal berhasil dihapus.');
    }

    /** @return array{id: string, title: string, scheduled_for: string, reminder_minutes: int, whatsapp_numbers: array<int, string>, next_due_at: string, next_reminder_at: string} */
    private function scheduleData(Schedule $schedule): array
    {
        $nextDueAt = $this->occurrences->nextWithUpcomingReminder($schedule, now()->toImmutable());

        return [
            'id' => $schedule->id,
            'title' => $schedule->title,
            'scheduled_for' => $schedule->scheduled_for->format('Y-m-d\\TH:i'),
            'reminder_minutes' => $schedule->reminder_minutes,
            'whatsapp_numbers' => $schedule->whatsapp_numbers ?? [],
            'next_due_at' => $nextDueAt->toIso8601String(),
            'next_reminder_at' => $nextDueAt->subMinutes($schedule->reminder_minutes)->toIso8601String(),
        ];
    }

    private function occurrenceKey(CarbonImmutable $occurrence): string
    {
        return $occurrence->setTimezone(config('app.timezone'))->format('Y-m-d H:i:s');
    }
}
