<?php

namespace App\Http\Controllers;

use App\Models\DailyClosing;
use App\Services\DailyClosingService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class InternalScheduleController extends Controller
{
    public function dailyClose(Request $request, DailyClosingService $closingService): JsonResponse
    {
        $expectedSecret = (string) config('maresia.schedule_secret');
        $providedSecret = (string) $request->header('X-Maresia-Schedule-Secret', '');

        if ($expectedSecret === '' || ! hash_equals($expectedSecret, $providedSecret)) {
            return response()->json(['message' => 'Unauthorized'], 401);
        }

        $executionId = $request->header('X-Vercel-Schedule-Execution-Id')
            ?: $request->string('executionId')->toString()
            ?: null;

        $closing = $closingService->closeShift(
            triggerType: DailyClosing::TRIGGER_AUTO,
            includeOpenTabs: true,
            executionId: $executionId,
        );

        return response()->json([
            'ok' => true,
            'closed' => $closing !== null,
            'closing_id' => $closing?->id,
            'pdf_filename' => $closing?->pdf_filename,
        ]);
    }
}
