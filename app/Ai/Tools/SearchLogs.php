<?php

namespace App\Ai\Tools;

use App\Models\LogEntry;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Illuminate\Validation\Rule;
use Laravel\Ai\Tools\Request;

class SearchLogs extends RoomTool
{
    private const LIMIT = 12;

    private const LEVELS = ['info', 'warning', 'error', 'critical'];

    public function description(): string
    {
        return 'Searches this incident\'s logs, oldest first. Leave every filter out to see all of them. Read only.';
    }

    public function schema(JsonSchema $schema): array
    {
        return [
            'words' => $schema->string()->description('Words to look for. An entry matches if it has any of them.'),
            'level' => $schema->string()->enum(self::LEVELS),
        ];
    }

    public function handle(Request $request): string
    {
        $filters = $request->validate([
            'words' => ['nullable', 'string', 'max:200'],
            'level' => ['nullable', Rule::in(self::LEVELS)],
        ]);
        $terms = $this->terms($filters['words'] ?? '');

        $entries = $this->incident()->logEntries()
            ->when($filters['level'] ?? null, fn ($query, string $level) => $query->where('level', $level))
            ->orderBy('logged_at')->orderBy('id')
            ->get()
            ->filter(fn (LogEntry $entry): bool => $terms === [] || str($entry->service.' '.$entry->message)->lower()->contains($terms));

        $shown = $entries->take(self::LIMIT);
        $this->case->see(...$shown->pluck('ref')->all());

        return $this->json([
            'entries' => $shown->map(fn (LogEntry $entry): array => [
                'ref' => $entry->ref,
                'time' => $entry->logged_at->format('Y-m-d H:i:s'),
                'service' => $entry->service,
                'level' => $entry->level,
                'message' => $entry->message,
                'occurrences' => $entry->occurrences,
            ])->values()->all(),
            'not_shown' => $entries->count() - $shown->count(),
        ]);
    }
}
