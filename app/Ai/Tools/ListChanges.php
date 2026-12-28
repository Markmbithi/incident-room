<?php

namespace App\Ai\Tools;

use App\Models\Change;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Ai\Tools\Request;

class ListChanges extends RoomTool
{
    public function description(): string
    {
        return 'Lists deployments, configuration and scaling changes made around the incident. Read a change to see its diff. Read only.';
    }

    public function schema(JsonSchema $schema): array
    {
        return [];
    }

    public function handle(Request $request): string
    {
        // Titles alone prove nothing, so a change counts as seen only once ReadChange returns its diff.
        return $this->json([
            'changes' => $this->incident()->changes()->orderBy('happened_at')->get()->map(fn (Change $change): array => [
                'ref' => $change->ref,
                'time' => $change->happened_at->format('Y-m-d H:i'),
                'kind' => $change->kind,
                'service' => $change->service,
                'title' => $change->title,
            ])->all(),
        ]);
    }
}
