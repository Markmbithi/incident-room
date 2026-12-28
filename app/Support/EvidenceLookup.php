<?php

namespace App\Support;

use App\Models\Change;
use App\Models\DatabaseFinding;
use App\Models\Investigation;
use App\Models\LogEntry;
use App\Models\Runbook;

/** Loads the full text behind the references a report cites. */
class EvidenceLookup
{
    /** @return list<array{ref: string, title: string, body: string}> */
    public function for(Investigation $investigation): array
    {
        $refs = $investigation->evidence ?? [];
        $incident = $investigation->incident;

        $found = collect()
            ->concat($incident->logEntries()->whereIn('ref', $refs)->get()->map(fn (LogEntry $log): array => [
                'ref' => $log->ref,
                'title' => "{$log->service} log, {$log->logged_at->format('j M H:i:s')}",
                'body' => $log->message.($log->occurrences > 1 ? ' ('.number_format($log->occurrences).' times)' : ''),
            ]))
            ->concat($incident->changes()->whereIn('ref', $refs)->get()->map(fn (Change $change): array => [
                'ref' => $change->ref,
                'title' => "{$change->title}, {$change->happened_at->format('j M H:i')}",
                'body' => $change->diff,
            ]))
            ->concat($incident->databaseFindings()->whereIn('ref', $refs)->get()->map(fn (DatabaseFinding $finding): array => [
                'ref' => $finding->ref,
                'title' => $finding->title,
                'body' => $finding->detail,
            ]))
            ->concat(Runbook::query()->whereIn('ref', $refs)->get()->map(fn (Runbook $runbook): array => [
                'ref' => $runbook->ref,
                'title' => $runbook->title,
                'body' => $runbook->body,
            ]))
            ->keyBy('ref');

        // Keep the order the lead chose.
        return array_values(array_filter(array_map(fn (string $ref) => $found->get($ref), $refs)));
    }
}
