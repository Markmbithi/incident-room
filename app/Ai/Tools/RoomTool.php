<?php

namespace App\Ai\Tools;

use App\Ai\CaseFile;
use App\Models\Incident;
use Laravel\Ai\Contracts\Tool;

abstract class RoomTool implements Tool
{
    public function __construct(protected CaseFile $case) {}

    /** Tools take no incident ID, so an agent cannot read another incident. */
    protected function incident(): Incident
    {
        return $this->case->investigation->incident;
    }

    /** @param array<string, mixed> $data */
    protected function json(array $data): string
    {
        return json_encode($data, JSON_THROW_ON_ERROR | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
    }

    protected function error(string $message): string
    {
        return $this->json(['error' => $message]);
    }

    /** @return list<string> */
    protected function terms(string $text): array
    {
        preg_match_all('/[\pL\pN_.-]{3,}/u', mb_strtolower($text), $matches);

        return array_slice(array_values(array_unique($matches[0])), 0, 12);
    }
}
