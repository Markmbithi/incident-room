<?php

namespace Database\Seeders;

use App\Models\Incident;
use App\Models\Runbook;
use App\Support\IncidentFiles;
use Illuminate\Database\Seeder;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;

class IncidentSeeder extends Seeder
{
    /** Safe to run again. It refreshes the evidence and keeps past investigations. */
    public function run(IncidentFiles $files): void
    {
        DB::transaction(function () use ($files): void {
            foreach ($files->all() as $file) {
                $this->seed($file);
            }

            foreach ($files->runbooks() as $runbook) {
                Runbook::query()->updateOrCreate(['ref' => $runbook['ref']], $runbook);
            }
        });
    }

    /** @param array<string, mixed> $file */
    private function seed(array $file): void
    {
        $incident = Incident::query()->updateOrCreate(
            ['slug' => $file['slug']],
            Arr::only($file, ['title', 'service', 'alert', 'started_at', 'expected_cause', 'expected_fix', 'key_evidence']),
        );

        foreach ($file['logs'] as $log) {
            // A time without a date belongs to the day of the incident.
            $loggedAt = strlen($log['time']) > 8 ? $log['time'] : substr($file['started_at'], 0, 10).' '.$log['time'];

            $incident->logEntries()->updateOrCreate(['ref' => $log['ref']], Arr::except($log, 'time') + ['logged_at' => $loggedAt]);
        }

        foreach ($file['changes'] as $change) {
            $incident->changes()->updateOrCreate(['ref' => $change['ref']], Arr::except($change, 'time') + ['happened_at' => $change['time']]);
        }

        foreach ($file['database'] as $finding) {
            $incident->databaseFindings()->updateOrCreate(['ref' => $finding['ref']], $finding);
        }
    }
}
