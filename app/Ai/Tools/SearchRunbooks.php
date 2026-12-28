<?php

namespace App\Ai\Tools;

use App\Models\Runbook;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Ai\Tools\Request;

class SearchRunbooks extends RoomTool
{
    private const LIMIT = 2;

    public function description(): string
    {
        return 'Finds the runbooks that best match a problem, with their fix. Read only.';
    }

    public function schema(JsonSchema $schema): array
    {
        return ['problem' => $schema->string()->description('The suspected cause and its symptoms.')->required()];
    }

    public function handle(Request $request): string
    {
        $terms = $this->terms($request->validate(['problem' => ['required', 'string', 'max:300']])['problem']);

        $found = Runbook::query()->orderBy('id')->get()
            ->map(fn (Runbook $runbook): array => ['runbook' => $runbook, 'score' => $this->score($runbook, $terms)])
            ->where('score', '>', 0)
            ->sortByDesc('score')
            ->take(self::LIMIT)
            ->pluck('runbook');

        $this->case->see(...$found->pluck('ref')->all());

        return $this->json(['runbooks' => $found->map(fn (Runbook $runbook): array => $runbook->only('ref', 'title', 'body'))->values()->all()]);
    }

    /** @param list<string> $terms */
    private function score(Runbook $runbook, array $terms): int
    {
        $title = mb_strtolower($runbook->title);
        $body = mb_strtolower($runbook->body);

        return array_sum(array_map(
            fn (string $term): int => (str_contains($title, $term) ? 3 : 0) + (str_contains($body, $term) ? 1 : 0),
            $terms,
        ));
    }
}
