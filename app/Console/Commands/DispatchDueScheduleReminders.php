<?php

namespace App\Console\Commands;

use App\Actions\MonthlyScheduleOccurrence;
use App\Models\ReminderDelivery;
use App\Models\Schedule;
use App\Services\Fonnte;
use Carbon\CarbonImmutable;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Throwable;

#[Signature('reminders:dispatch')]
#[Description('Kirim pengingat jadwal bulanan yang sudah jatuh pada waktunya')]
class DispatchDueScheduleReminders extends Command
{
    public function handle(MonthlyScheduleOccurrence $occurrences, Fonnte $fonnte): int
    {
        $now = CarbonImmutable::now(config('app.timezone'))->startOfMinute();
        $published = 0;

        Schedule::query()
            ->with('user')
            ->where('is_active', true)
            ->chunkById(100, function ($schedules) use ($now, $occurrences, $fonnte, &$published): void {
                foreach ($schedules as $schedule) {
                    $dueAt = $occurrences->nextAfter($schedule, $now);
                    $reminderAt = $dueAt->subMinutes($schedule->reminder_minutes);

                    if ($reminderAt->greaterThan($now)) {
                        continue;
                    }

                    $delivery = ReminderDelivery::query()->firstOrCreate(
                        ['schedule_id' => $schedule->id, 'occurrence_at' => $dueAt],
                        ['reminder_at' => $reminderAt],
                    );

                    if ($delivery->sent_at !== null) {
                        continue;
                    }

                    $delivery->update(['attempted_at' => $now]);

                    try {
                        $fonnte->sendReminder(
                            $schedule->whatsapp_numbers ?? [],
                            $this->messageFor($schedule, $dueAt),
                        );
                    } catch (Throwable $exception) {
                        $delivery->update(['last_error' => $exception->getMessage()]);

                        $this->error('WhatsApp untuk "'.$schedule->title.'" gagal dikirim: '.$exception->getMessage());

                        continue;
                    }

                    $delivery->update([
                        'sent_at' => $now,
                        'last_error' => null,
                    ]);
                    $published++;
                }
            });

        $this->info($published.' pengingat tersedia di aplikasi.');

        return self::SUCCESS;
    }

    private function messageFor(Schedule $schedule, CarbonImmutable $dueAt): string
    {
        return "🔔 Pengingat Rimender\n\n{$schedule->title} akan jatuh tempo pada ".$dueAt->format('d/m/Y H:i')." WIB.\n\nMohon lakukan pengecekan atau perpanjangan sebelum tanggal tersebut.\n\nCek invoice Anda.";
    }
}
