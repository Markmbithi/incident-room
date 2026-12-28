<?php

namespace App\Support;

use App\Ai\Agents\DatabaseAnalyst;
use App\Ai\Agents\DeployAnalyst;
use App\Ai\Agents\IncidentLead;
use App\Ai\Agents\LogAnalyst;
use App\Ai\Agents\RunbookAgent;
use App\Models\Incident;
use Closure;
use Illuminate\Support\Sleep;
use Laravel\Ai\Ai;
use Laravel\Ai\AiManager;
use Laravel\Ai\Responses\Data\ToolCall;
use RuntimeException;

/**
 * Stands in for the model with the script in the incident file. Everything the
 * model would call still runs: sub-agents, tools, checks and events.
 */
class DemoTeam
{
    private const AGENTS = [IncidentLead::class, LogAnalyst::class, DeployAnalyst::class, DatabaseAnalyst::class, RunbookAgent::class];

    public function __construct(private IncidentFiles $files) {}

    public function during(Incident $incident, Closure $investigation): void
    {
        $script = $this->files->find($incident->slug)['demo'];

        foreach (self::AGENTS as $agent) {
            Ai::fakeAgent($agent, $this->play(class_basename($agent), $script[class_basename($agent)] ?? []));
        }

        try {
            $investigation();
        } finally {
            // Queue workers are long-lived. Without this, the next investigation would inherit the script.
            app()->forgetInstance(AiManager::class);
            Ai::clearResolvedInstance(AiManager::class);
        }
    }

    /** @param list<string|array{string, array<string, mixed>}> $steps */
    private function play(string $agent, array $steps): Closure
    {
        $next = 0;

        return function () use ($agent, $steps, &$next): string|ToolCall {
            Sleep::for(config()->integer('room.demo_delay_ms'))->milliseconds();

            $step = $steps[$next] ?? throw new RuntimeException("The demo script for {$agent} is too short.");
            $next++;

            return is_string($step) ? $step : new ToolCall("demo-{$agent}-{$next}", $step[0], $step[1]);
        };
    }
}
