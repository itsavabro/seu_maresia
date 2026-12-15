<?php

namespace App\Console\Commands;

use App\Models\DailyClosing;
use App\Services\DailyClosingService;
use Illuminate\Console\Command;

class CloseDailyShiftCommand extends Command
{
    protected $signature = 'maresia:close-day
                            {--auto : Executa em modo automatico de seguranca sem falhar caso vazio}
                            {--include-open : Fecha tambem comandas que ainda estiverem abertas}';

    protected $description = 'Gera o PDF de conferencia do expediente, salva o backup e limpa o historico diario.';

    public function handle(DailyClosingService $closingService): int
    {
        $isAuto = (bool) $this->option('auto');
        $includeOpen = (bool) $this->option('include-open') || $isAuto;

        $trigger = $isAuto ? DailyClosing::TRIGGER_AUTO : DailyClosing::TRIGGER_MANUAL;

        $closing = $closingService->closeShift(
            triggerType: $trigger,
            includeOpenTabs: $includeOpen,
        );

        if ($closing === null) {
            $this->info('Nenhuma movimentacao pendente para encerrar.');

            return self::SUCCESS;
        }

        $this->info(sprintf(
            'Expediente encerrado com sucesso! PDF [%s] gerado (Total: R$ %s).',
            $closing->pdf_filename,
            number_format((float) $closing->total_revenue, 2, ',', '.')
        ));

        return self::SUCCESS;
    }
}
