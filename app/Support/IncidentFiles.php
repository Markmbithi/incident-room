<?php

namespace App\Support;

use Illuminate\Support\Facades\File;
use InvalidArgumentException;

/** Reads the seeded incidents in /incidents. */
class IncidentFiles
{
    /** @return list<array<string, mixed>> */
    public function all(): array
    {
        return array_values(array_map(
            fn (string $path): array => File::json($path, JSON_THROW_ON_ERROR),
            File::glob(base_path('incidents/[0-9]*.json')),
        ));
    }

    /** @return array<string, mixed> */
    public function find(string $slug): array
    {
        return collect($this->all())->firstWhere('slug', $slug)
            ?? throw new InvalidArgumentException("There is no incident file for [{$slug}].");
    }

    /** @return list<array<string, string>> */
    public function runbooks(): array
    {
        return File::json(base_path('incidents/runbooks.json'), JSON_THROW_ON_ERROR);
    }
}
