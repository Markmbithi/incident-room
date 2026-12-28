<?php

namespace App\Ai\Tools;

use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Ai\Tools\Request;

class ReadChange extends RoomTool
{
    public function description(): string
    {
        return 'Shows the author and diff of one change, using a ref from ListChanges. Read only.';
    }

    public function schema(JsonSchema $schema): array
    {
        return ['ref' => $schema->string()->description('For example CHG-1.')->required()];
    }

    public function handle(Request $request): string
    {
        $ref = $request->validate(['ref' => ['required', 'string', 'max:20']])['ref'];
        $change = $this->incident()->changes()->where('ref', $ref)->first();

        if ($change === null) {
            return $this->error("There is no change {$ref}. Use a ref from ListChanges.");
        }

        $this->case->see($change->ref);

        return $this->json([
            'ref' => $change->ref,
            'time' => $change->happened_at->format('Y-m-d H:i'),
            'service' => $change->service,
            'title' => $change->title,
            'author' => $change->author,
            'diff' => $change->diff,
        ]);
    }
}
