<?php

namespace App\Http\Controllers;

use App\Models\ReminderDelivery;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class InAppNotificationController extends Controller
{
    public function summary(Request $request): JsonResponse
    {
        $deliveries = $this->unreadDeliveriesFor($request)
            ->with('schedule:id,title')
            ->latest('sent_at')
            ->take(20)
            ->get();

        return response()->json([
            'total_count' => $this->unreadDeliveriesFor($request)->count(),
            'notifications' => $deliveries->map(function (ReminderDelivery $delivery): array {
                $dueAt = $delivery->occurrence_at->setTimezone(config('app.timezone'));

                return [
                    'id' => $delivery->id,
                    'title' => 'Pengingat jatuh tempo',
                    'message' => $delivery->schedule->title.' jatuh tempo '.$dueAt->format('d/m/y'),
                    'url' => route('schedules.history', $delivery->schedule),
                ];
            })->values(),
        ]);
    }

    public function markRead(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'id' => ['required', 'uuid'],
        ]);

        $delivery = $this->unreadDeliveriesFor($request)
            ->whereKey($validated['id'])
            ->firstOrFail();

        $delivery->update(['read_at' => now()]);

        return response()->json([
            'total_count' => $this->unreadDeliveriesFor($request)->count(),
        ]);
    }

    /** @return Builder<ReminderDelivery> */
    private function unreadDeliveriesFor(Request $request): Builder
    {
        return ReminderDelivery::query()
            ->whereNotNull('sent_at')
            ->whereNull('read_at')
            ->whereHas('schedule', fn (Builder $query): Builder => $query->whereBelongsTo($request->user()));
    }
}
