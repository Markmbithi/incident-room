<?php

namespace App\Ai\Tools;

use App\Enums\Fix;
use App\Enums\RootCause;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Illuminate\Validation\Rule;
use Laravel\Ai\Tools\Request;

/**
 * The only tool that writes. It saves a proposal for a person to decide on and
 * has no way to apply one.
 */
class SubmitReport extends RoomTool
{
    private const MIN_EVIDENCE = 2;

    public function description(): string
    {
        return 'Submits the finished report for a person to approve or reject. It does not apply the fix.';
    }

    public function schema(JsonSchema $schema): array
    {
        return [
            'root_cause' => $schema->string()->enum(RootCause::class)->required(),
            'fix' => $schema->string()->enum(Fix::class)->required(),
            'summary' => $schema->string()->description('What happened, why, and what was ruled out. Plain text, under 120 words.')->required(),
            'evidence' => $schema->array()->items($schema->string())->description('At least two refs that prove the cause, for example LOG-3.')->required(),
        ];
    }

    public function handle(Request $request): string
    {
        $report = $request->validate([
            'root_cause' => ['required', Rule::enum(RootCause::class)],
            'fix' => ['required', Rule::enum(Fix::class)],
            'summary' => ['required', 'string', 'max:2000'],
            'evidence' => ['required', 'array', 'max:12'],
            'evidence.*' => ['required', 'string', 'max:20'],
        ]);

        if ($this->case->hasReport()) {
            return $this->error('A report was already submitted.');
        }

        $evidence = array_values(array_unique($report['evidence']));

        if ($unknown = $this->case->neverSeen($evidence)) {
            return $this->error('Nobody looked these up in this investigation: '.implode(', ', $unknown).'. Cite only refs that were returned to you.');
        }

        if (count($evidence) < self::MIN_EVIDENCE) {
            return $this->error('Cite at least '.self::MIN_EVIDENCE.' different refs.');
        }

        $this->case->investigation->update([...$report, 'evidence' => $evidence]);

        return $this->json(['submitted' => true]);
    }
}
