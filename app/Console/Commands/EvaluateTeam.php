<?php

namespace App\Console\Commands;

use App\Actions\StartInvestigation;
use App\Enums\Mode;
use App\Jobs\Investigate;
use App\Models\Incident;
use App\Models\Investigation;
use App\Support\Grader;
use Illuminate\Console\Command;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\File;
use Throwable;

class EvaluateTeam extends Command
{
    protected $signature = 'room:evaluate
        {--runs=1 : How many times each incident is investigated in each mode}
        {--write : Save the results to docs/EVALUATION.md}';

    protected $description = 'Investigates every incident with a real model, as a team and as one agent, and marks the reports';

    public function handle(StartInvestigation $start, Grader $grader): int
    {
        if (config()->boolean('room.demo')) {
            $this->error('Demo mode follows a script, so a score would mean nothing. Set DEMO_MODE=false and add an API key.');

            return self::FAILURE;
        }

        $runs = max(1, (int) $this->option('runs'));
        $results = collect();

        foreach (Incident::query()->orderBy('id')->get() as $incident) {
            foreach (Mode::cases() as $mode) {
                for ($run = 1; $run <= $runs; $run++) {
                    $this->line("{$incident->title}: {$mode->value}, run {$run}");
                    $results->push($this->investigate($start($incident, mode: $mode), $grader));
                }
            }
        }

        $summary = $this->summarise($results);
        $this->table(['Mode', 'Solved', 'Right cause', 'Right fix', 'Key evidence cited', 'Average tokens', 'Average seconds'], $summary);

        if ($this->option('write')) {
            File::ensureDirectoryExists(base_path('docs'));
            File::put(base_path('docs/EVALUATION.md'), $this->markdown($results, $summary));
            $this->info('Saved to docs/EVALUATION.md');
        }

        return self::SUCCESS;
    }

    /** @return array<string, mixed> */
    private function investigate(Investigation $investigation, Grader $grader): array
    {
        $startedAt = hrtime(true);

        try {
            Investigate::dispatchSync($investigation);
        } catch (Throwable $exception) {
            // A crash counts as a failed run, not a reason to lose the others.
            $this->warn('  Stopped: '.$exception->getMessage());
        }

        $investigation = $investigation->fresh(['incident']) ?? $investigation;

        return $grader->grade($investigation) + [
            'incident' => $investigation->incident->title,
            'mode' => $investigation->mode->value,
            'tokens' => $investigation->input_tokens + $investigation->output_tokens,
            'seconds' => (hrtime(true) - $startedAt) / 1e9,
        ];
    }

    /**
     * @param  Collection<int, array<string, mixed>>  $results
     * @return list<list<string>>
     */
    private function summarise(Collection $results): array
    {
        return $results->groupBy('mode')->map(function (Collection $group, string $mode): array {
            $score = fn (string $mark): string => $group->where($mark, true)->count().'/'.$group->count();

            return [
                $mode, $score('solved'), $score('cause'), $score('fix'), $score('evidence'),
                number_format((float) $group->avg('tokens')), number_format((float) $group->avg('seconds'), 1),
            ];
        })->values()->all();
    }

    /**
     * @param  Collection<int, array<string, mixed>>  $results
     * @param  list<list<string>>  $summary
     */
    private function markdown(Collection $results, array $summary): string
    {
        $row = fn (array $cells): string => '| '.implode(' | ', $cells).' |';
        $mark = fn (bool $passed): string => $passed ? 'yes' : 'no';
        $model = fn (string $key): string => config("room.ai.{$key}") ?: 'provider default';

        return implode("\n", [
            '# Evaluation',
            '',
            'Written by `php artisan room:evaluate --write` on '.now()->format('j F Y').'.',
            'Provider: '.config()->string('room.ai.provider').'. Lead model: '.$model('lead_model').'. Specialist model: '.$model('specialist_model').'.',
            '',
            'A run is solved when the cause and fix match the answer key and the report cites the key evidence.',
            '',
            $row(['Mode', 'Solved', 'Right cause', 'Right fix', 'Key evidence cited', 'Average tokens', 'Average seconds']),
            $row(array_fill(0, 7, '---')),
            ...array_map($row, $summary),
            '',
            '## Every run',
            '',
            $row(['Incident', 'Mode', 'Cause', 'Fix', 'Evidence', 'Tokens', 'Seconds']),
            $row(array_fill(0, 7, '---')),
            ...$results->map(fn (array $result): string => $row([
                $result['incident'], $result['mode'], $mark($result['cause']), $mark($result['fix']), $mark($result['evidence']),
                number_format($result['tokens']), number_format($result['seconds'], 1),
            ])),
            '',
        ]);
    }
}
