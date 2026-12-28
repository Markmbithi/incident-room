<?php

namespace App\Listeners;

use App\Ai\Agents\RoomAgent;
use App\Ai\Tools\SubmitReport;
use Illuminate\Events\Dispatcher;
use Laravel\Ai\Events\InvokingTool;
use Laravel\Ai\Events\StepCompleted;
use Laravel\Ai\Events\ToolFailed;
use Laravel\Ai\Events\ToolInvoked;
use Laravel\Ai\Tools\AgentTool;

/** Turns the SDK's events into the timeline, so agents cannot skip or edit it. */
class RecordTeamActivity
{
    /** @return array<class-string, string> */
    public function subscribe(Dispatcher $events): array
    {
        return [
            InvokingTool::class => 'starting',
            ToolInvoked::class => 'finished',
            ToolFailed::class => 'failed',
            StepCompleted::class => 'spent',
        ];
    }

    public function starting(InvokingTool $event): void
    {
        if ($event->agent instanceof RoomAgent && $event->tool instanceof AgentTool) {
            $this->record($event->agent, 'delegated', [
                'to' => $event->tool->name(),
                'task' => $event->arguments['task'] ?? '',
            ]);
        }
    }

    public function finished(ToolInvoked $event): void
    {
        if (! $event->agent instanceof RoomAgent) {
            return;
        }

        $result = (string) $event->result;

        if ($event->tool instanceof AgentTool) {
            $event->agent->case->investigation->record($event->tool->name(), 'answered', [
                'text' => $result,
                'ms' => (int) round($event->time),
            ]);

            return;
        }

        $decoded = json_decode($result, true);
        $error = $decoded['error'] ?? null;

        if ($event->tool instanceof SubmitReport) {
            $this->record($event->agent, $error ? 'report_refused' : 'report_submitted', array_filter(['error' => $error]));

            return;
        }

        preg_match_all('/"ref":"([A-Z]+-\d+)"/', $result, $refs);

        $this->record($event->agent, 'looked_up', array_filter([
            'tool' => class_basename($event->tool),
            'arguments' => $event->arguments,
            'refs' => $refs[1],
            'error' => $error,
        ]));
    }

    public function failed(ToolFailed $event): void
    {
        if ($event->agent instanceof RoomAgent) {
            $this->record($event->agent, 'tool_failed', [
                'tool' => $event->tool instanceof AgentTool ? $event->tool->name() : class_basename($event->tool),
                'error' => class_basename($event->exception),
            ]);
        }
    }

    public function spent(StepCompleted $event): void
    {
        if ($event->agent instanceof RoomAgent) {
            $event->agent->case->spend($event->response->usage->inputTokens, $event->response->usage->outputTokens);
        }
    }

    /** @param array<string, mixed> $data */
    private function record(RoomAgent $agent, string $type, array $data = []): void
    {
        $agent->case->investigation->record(class_basename($agent), $type, $data);
    }
}
