<?php

namespace App\Http\Controllers;

use App\Actions\MonthlyScheduleOccurrence;
use App\Http\Requests\MarkSchedulePaymentRequest;
use App\Http\Requests\SendFilteredSchedulesRequest;
use App\Http\Requests\StoreScheduleRequest;
use App\Http\Requests\UpdateScheduleRequest;
use App\Models\ReminderDelivery;
use App\Models\Schedule;
use App\Models\SchedulePayment;
use App\Models\User;
use App\Services\Fonnte;
use Carbon\CarbonImmutable;
use Illuminate\Http\RedirectResponse;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;
use Throwable;

class ScheduleController extends Controller
{
    public function __construct(private MonthlyScheduleOccurrence $occurrences) {}

    /**
     * Display a listing of the resource.
     */
    public function index(): Response
    {
        Gate::authorize('viewAny', Schedule::class);

        $filters = request()->validate([
            'filter' => ['nullable', 'in:date,month'],
            'due_date' => ['nullable', 'date_format:Y-m-d', 'required_if:filter,date'],
            'due_month' => ['nullable', 'date_format:Y-m', 'required_if:filter,month'],
        ]);
        $filter = $filters['filter'] ?? null;
        $schedules = $this->filteredSchedules(
            request()->user(),
            $filter,
            $filters['due_date'] ?? null,
            $filters['due_month'] ?? null,
        );
        $perPage = 10;
        $currentPage = LengthAwarePaginator::resolveCurrentPage();
        $paginatedSchedules = new LengthAwarePaginator(
            $schedules->forPage($currentPage, $perPage)->values(),
            $schedules->count(),
            $perPage,
            $currentPage,
            ['path' => request()->url()],
        );

        return Inertia::render('Schedules/Index', [
            'schedules' => [
                'data' => $paginatedSchedules->items(),
                'pagination' => [
                    'current_page' => $paginatedSchedules->currentPage(),
                    'last_page' => $paginatedSchedules->lastPage(),
                    'total' => $paginatedSchedules->total(),
                ],
            ],
            'filters' => [
                'filter' => $filter,
                'due_date' => $filters['due_date'] ?? null,
                'due_month' => $filters['due_month'] ?? null,
            ],
            'manual_send' => [
                'schedule_count' => $schedules->count(),
                'recipient_count' => count($this->whatsappTargets($schedules)),
            ],
            'status' => session('status'),
        ]);
    }

    public function sendFiltered(SendFilteredSchedulesRequest $request, Fonnte $fonnte): RedirectResponse
    {
        $filters = $request->validated();
        $schedules = $this->filteredSchedules(
            $request->user(),
            $filters['filter'],
            $filters['due_date'] ?? null,
            $filters['due_month'] ?? null,
        );
        $targets = $this->whatsappTargets($schedules);

        if ($schedules->isEmpty()) {
            return back()->with('status', 'Tidak ada jadwal yang dapat dikirim untuk filter tersebut.');
        }

        if ($targets === []) {
            return back()->with('status', 'Jadwal yang dipilih belum memiliki nomor WhatsApp.');
        }

        try {
            $fonnte->sendReminder(
                $targets,
                $this->filteredSchedulesMessage($schedules, $filters['filter'], $filters['due_date'] ?? $filters['due_month']),
            );
        } catch (Throwable $exception) {
            return back()->with('status', 'Pengiriman WhatsApp gagal: '.$exception->getMessage());
        }

        return to_route('schedules.index', $filters)->with(
            'status',
            'Ringkasan '.$schedules->count().' jadwal telah dikirim ke '.count($targets).' nomor WhatsApp.',
        );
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

    /** @return Collection<int, array{id: string, title: string, scheduled_for: string, reminder_minutes: int, whatsapp_numbers: array<int, string>, next_due_at: string, next_reminder_at: string}> */
    private function filteredSchedules(User $user, ?string $filter, ?string $dueDate, ?string $dueMonth): Collection
    {
        return $user->schedules()
            ->get()
            ->map(fn (Schedule $schedule): array => $this->scheduleData($schedule))
            ->when($filter === 'date', fn (Collection $schedules) => $schedules->filter(
                fn (array $schedule): bool => CarbonImmutable::parse($schedule['next_due_at'])
                    ->setTimezone(config('app.timezone'))
                    ->toDateString() === $dueDate,
            ))
            ->when($filter === 'month', fn (Collection $schedules) => $schedules->filter(
                fn (array $schedule): bool => CarbonImmutable::parse($schedule['next_due_at'])
                    ->setTimezone(config('app.timezone'))
                    ->format('Y-m') === $dueMonth,
            ))
            ->sortBy('next_due_at')
            ->values();
    }

    /**
     * @param  Collection<int, array{whatsapp_numbers: array<int, string>}>  $schedules
     * @return array<int, string>
     */
    private function whatsappTargets(Collection $schedules): array
    {
        return $schedules
            ->flatMap(fn (array $schedule): array => $schedule['whatsapp_numbers'])
            ->filter(fn (mixed $number): bool => is_string($number) && $number !== '')
            ->unique()
            ->values()
            ->all();
    }

    /** @param Collection<int, array{title: string, next_due_at: string}> $schedules */
    private function filteredSchedulesMessage(Collection $schedules, string $filter, ?string $dueValue): string
    {
        $filterDescription = $filter === 'date'
            ? CarbonImmutable::createFromFormat('Y-m-d', (string) $dueValue, config('app.timezone'))->format('d/m/Y')
            : CarbonImmutable::createFromFormat('Y-m', (string) $dueValue, config('app.timezone'))->format('m/Y');
        $items = $schedules
            ->values()
            ->map(fn (array $schedule, int $index): string => ($index + 1).'. '.$schedule['title'].' ('.CarbonImmutable::parse($schedule['next_due_at'])->setTimezone(config('app.timezone'))->format('d/m/Y H:i').' WIB)')
            ->implode("\n");

        return "Ringkasan jadwal Rimender\n\nJadwal jatuh tempo untuk {$filterDescription}:\n\n{$items}\n\nMohon lakukan pengecekan atau perpanjangan sebelum jatuh tempo.";
    }

    private function occurrenceKey(CarbonImmutable $occurrence): string
    {
        return $occurrence->setTimezone(config('app.timezone'))->format('Y-m-d H:i:s');
    }
}
