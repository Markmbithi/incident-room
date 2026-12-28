<?php

namespace App\Jobs;

use App\Ai\Agents\IncidentLead;
use App\Ai\Agents\SoloInvestigator;
use App\Ai\CaseFile;
use App\Enums\InvestigationStatus;
use App\Enums\Mode;
use App\Models\Investigation;
use App\Support\DemoTeam;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Throwable;

class Investigate implements ShouldQueue
{
    use Queueable;

    /** One try only: a second run would mix two investigations in one timeline. */
    public int $tries = 1;

    /** Keep this below retry_after in config/queue.php. */
    public int $timeout = 300;

    public bool $failOnTimeout = true;

    public function __construct(public Investigation $investigation) {}

    public function handle(DemoTeam $demo): void
    {
        $this->investigation->update(['status' => InvestigationStatus::Investigating, 'started_at' => now()]);

        $case = new CaseFile($this->investigation);
        $agent = $this->investigation->mode === Mode::Solo ? new SoloInvestigator($case) : new IncidentLead($case);
        $investigate = fn () => $agent->prompt($this->briefing());

        $this->investigation->is_demo
            ? $demo->during($this->investigation->incident, $investigate)
            : $investigate();

        $this->finish($case);
    }

    public function failed(?Throwable $exception): void
    {
        $this->investigation->update([
            'status' => InvestigationStatus::Failed,
            'stop_reason' => 'The investigation stopped with an error ('.($exception ? class_basename($exception) : 'unknown').'). The log has the details.',
            'finished_at' => now(),
        ]);
    }

    private function finish(CaseFile $case): void
    {
        $this->investigation->update([
            'status' => $case->hasReport() ? InvestigationStatus::AwaitingApproval : InvestigationStatus::Inconclusive,
            'stop_reason' => match (true) {
                $case->hasReport() => null,
                $case->overBudget() => 'The team used up its token budget before it could submit a report.',
                default => 'The team stopped without submitting a report.',
            },
            'finished_at' => now(),
        ]);
    }

    private function briefing(): string
    {
        $incident = $this->investigation->incident;

        return "Alert: {$incident->alert}\nService: {$incident->service}\nStarted: {$incident->started_at->format('Y-m-d H:i')}";
    }
}
