<?php

namespace App\Http\Controllers;

use App\Actions\StartInvestigation;
use App\Jobs\Investigate;
use App\Models\Incident;
use App\Models\Investigation;
use App\Models\InvestigationEvent;
use App\Support\EvidenceLookup;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class InvestigationController extends Controller
{
    public function store(Request $request, Incident $incident, StartInvestigation $start): RedirectResponse
    {
        $investigation = $start($incident, $request->user());

        Investigate::dispatch($investigation);

        return redirect()->route('investigations.show', $investigation);
    }

    public function show(Investigation $investigation, EvidenceLookup $evidence): Response
    {
        $investigation->load('incident', 'decider');

        return Inertia::render('Investigations/Show', [
            'incident' => $investigation->incident->only('title', 'service', 'alert'),
            'investigation' => [
                'id' => $investigation->id,
                'mode' => $investigation->mode->value,
                'is_demo' => $investigation->is_demo,
                'status' => $investigation->status->value,
                'running' => $investigation->status->isRunning(),
                'stop_reason' => $investigation->stop_reason,
                'tokens' => $investigation->input_tokens + $investigation->output_tokens,
                // Shown only once the run is over, so nobody reads a report that is still being checked.
                'report' => $investigation->status->isRunning() || $investigation->root_cause === null ? null : [
                    'root_cause' => $investigation->root_cause->label(),
                    'fix' => $investigation->fix?->label(),
                    'summary' => $investigation->summary,
                    'evidence' => $evidence->for($investigation),
                ],
                'decided_by' => $investigation->decider?->name,
                'recovered' => $investigation->recovered,
            ],
            'events' => $investigation->events()->orderBy('id')->get()->map(fn (InvestigationEvent $event): array => [
                'id' => $event->id,
                'actor' => $event->actor,
                'type' => $event->type,
                'data' => $event->data,
                'time' => $event->created_at->toIso8601String(),
            ]),
        ]);
    }
}
