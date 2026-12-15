<?php

namespace App\Http\Middleware;

use App\Models\DailyClosing;
use App\Models\Tab;
use App\Services\DailyClosingService;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsurePreviousShiftClosed
{
    public function __construct(
        private readonly DailyClosingService $closingService
    ) {}

    public function handle(Request $request, Closure $next): Response
    {
        $cutoffHour = max(0, min(23, (int) config('maresia.shift_cutoff_hour', 6)));
        $now = now();

        $cutoff = $now->copy()->startOfDay()->addHours($cutoffHour);
        if ($now->lt($cutoff)) {
            $cutoff->subDay();
        }

        if (Tab::query()->where('opened_at', '<', $cutoff)->exists()) {
            $closing = $this->closingService->closeShift(
                triggerType: DailyClosing::TRIGGER_AUTO,
                includeOpenTabs: true,
                userId: $request->user()?->id,
                beforeCutoff: $cutoff,
            );

            if ($closing !== null && $request->hasSession()) {
                $request->session()->flash(
                    'shift_auto_closed_id',
                    $closing->id
                );
            }
        }

        return $next($request);
    }
}
