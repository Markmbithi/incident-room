<?php

namespace App\Ai\Tools;

use App\Models\DatabaseFinding;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Illuminate\Validation\Rule;
use Laravel\Ai\Tools\Request;

class InspectDatabase extends RoomTool
{
    private const KINDS = ['slow_query', 'lock', 'metric'];

    public function description(): string
    {
        return 'Shows slow queries, locks or metrics captured from the database during the incident. Read only.';
    }

    public function schema(JsonSchema $schema): array
    {
        return ['kind' => $schema->string()->enum(self::KINDS)->required()];
    }

    public function handle(Request $request): string
    {
        $kind = $request->validate(['kind' => ['required', Rule::in(self::KINDS)]])['kind'];
        $findings = $this->incident()->databaseFindings()->where('kind', $kind)->orderBy('id')->get();

        $this->case->see(...$findings->pluck('ref')->all());

        return $this->json([
            'findings' => $findings->map(fn (DatabaseFinding $finding): array => $finding->only('ref', 'title', 'detail'))->all(),
        ]);
    }
}
