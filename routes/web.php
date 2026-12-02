<?php

use App\Actions\MonthlyScheduleOccurrence;
use App\Http\Controllers\AccessRoleController;
use App\Http\Controllers\InAppNotificationController;
use App\Http\Controllers\NoteAttachmentController;
use App\Http\Controllers\NoteController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\PusherBeamsAuthController;
use App\Http\Controllers\ScheduleController;
use App\Models\Schedule;
use Illuminate\Support\Facades\Route;
use Inertia\Inertia;

Route::redirect('/', '/login');

Route::middleware('auth')->group(function () {
    Route::get('/dashboard', function (MonthlyScheduleOccurrence $occurrences) {
        return Inertia::render('Dashboard', [
            'schedules' => request()->user()->schedules()
                ->get()
                ->map(function (Schedule $schedule) use ($occurrences): array {
                    $nextDueAt = $occurrences->nextAfter($schedule, now()->toImmutable());

                    return [
                        'id' => $schedule->id,
                        'title' => $schedule->title,
                        'scheduled_for' => $nextDueAt->toIso8601String(),
                    ];
                })
                ->sortBy('scheduled_for')
                ->take(5)
                ->values(),
        ]);
    })->name('dashboard');
    Route::get('access/roles', [AccessRoleController::class, 'index'])->name('access.roles.index');
    Route::post('access/roles', [AccessRoleController::class, 'store'])->name('access.roles.store');
    Route::put('access/roles/{role}/permissions', [AccessRoleController::class, 'updatePermissions'])->name('access.roles.permissions.update');
    Route::get('schedules/{schedule}/history', [ScheduleController::class, 'history'])->name('schedules.history');
    Route::post('schedules/{schedule}/payments', [ScheduleController::class, 'markPaid'])->name('schedules.payments.store');
    Route::post('schedules/send-filtered', [ScheduleController::class, 'sendFiltered'])->name('schedules.send-filtered');
    Route::resource('schedules', ScheduleController::class)->except('show');
    Route::get('/notifications/summary', [InAppNotificationController::class, 'summary'])->name('notifications.summary');
    Route::post('/notifications/mark-read', [InAppNotificationController::class, 'markRead'])->name('notifications.mark-read');
    Route::get('/notifications/beams-auth', PusherBeamsAuthController::class)->name('notifications.beams-auth');
    Route::resource('notes', NoteController::class)->only(['index', 'create', 'store', 'edit', 'update', 'destroy']);
    Route::scopeBindings()->group(function (): void {
        Route::get('notes/{note}/attachments/{attachment}', [NoteAttachmentController::class, 'show'])->name('notes.attachments.show');
        Route::delete('notes/{note}/attachments/{attachment}', [NoteAttachmentController::class, 'destroy'])->name('notes.attachments.destroy');
    });
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');
});

require __DIR__.'/auth.php';
