<?php

namespace App\Ai;

use App\Models\Investigation;

/**
 * What one investigation has seen and spent. The whole team shares one copy.
 */
class CaseFile
{
    /** @var array<string, true> */
    private array $seen = [];

    private int $tokens = 0;

    public function __construct(public readonly Investigation $investigation) {}

    /** Remember evidence that a tool really returned. */
    public function see(string ...$refs): void
    {
        foreach ($refs as $ref) {
            $this->seen[$ref] = true;
        }
    }

    /**
     * @param  list<string>  $refs
     * @return list<string>
     */
    public function neverSeen(array $refs): array
    {
        return array_values(array_filter($refs, fn (string $ref): bool => ! isset($this->seen[$ref])));
    }

    public function spend(int $input, int $output): void
    {
        $this->tokens += $input + $output;

        $this->investigation->newQuery()->whereKey($this->investigation->id)->incrementEach([
            'input_tokens' => $input,
            'output_tokens' => $output,
        ]);
    }

    public function overBudget(): bool
    {
        return $this->tokens >= config()->integer('room.token_budget');
    }

    public function hasReport(): bool
    {
        return $this->investigation->root_cause !== null;
    }
}
