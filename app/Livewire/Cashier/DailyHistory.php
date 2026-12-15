<?php

namespace App\Livewire\Cashier;

use App\Models\DailyClosing;
use App\Services\DailyClosingService;
use DomainException;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Title('Caixa & Histórico Diário')]
class DailyHistory extends Component
{
    public string $statusFilter = 'all'; // all | closed | open

    public bool $showCloseShiftModal = false;

    public function openCloseShiftModal(): void
    {
        $this->showCloseShiftModal = true;
    }

    public function executeShiftClosing(bool $includeOpenTabs, DailyClosingService $closingService): void
    {
        try {
            $closing = $closingService->closeShift(
                triggerType: DailyClosing::TRIGGER_MANUAL,
                includeOpenTabs: $includeOpenTabs,
                userId: auth()->id(),
            );

            $this->showCloseShiftModal = false;

            if ($closing !== null) {
                $this->dispatch('notify', message: 'PDF de conferência gerado e histórico diário limpo com sucesso!');
                $this->dispatch('trigger-pdf-download', url: route('closings.pdf', $closing));
            }
        } catch (DomainException $e) {
            $this->showCloseShiftModal = false;
            $this->dispatch('notify', message: $e->getMessage(), type: 'error');
        }
    }

    public function render(DailyClosingService $closingService)
    {
        $overview = $closingService->getShiftOverview();

        $tabsToDisplay = match ($this->statusFilter) {
            'closed' => $overview['closed_tabs'],
            'open' => $overview['open_tabs'],
            default => $overview['closed_tabs']->concat($overview['open_tabs'])->sortByDesc('opened_at')->values(),
        };

        $recentClosings = DailyClosing::query()
            ->with('closedByUser')
            ->orderByDesc('closed_at')
            ->limit(15)
            ->get();

        return view('livewire.cashier.daily-history', [
            'overview' => $overview,
            'tabs' => $tabsToDisplay,
            'recentClosings' => $recentClosings,
        ]);
    }
}
