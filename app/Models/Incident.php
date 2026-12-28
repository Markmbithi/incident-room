<?php

namespace App\Models;

use App\Enums\Fix;
use App\Enums\RootCause;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Attributes\Unguarded;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property string $slug
 * @property string $title
 * @property string $service
 * @property string $alert
 * @property Carbon $started_at
 * @property RootCause $expected_cause
 * @property Fix $expected_fix
 * @property string $key_evidence
 */
#[Unguarded]
#[Hidden(['expected_cause', 'expected_fix', 'key_evidence'])]
class Incident extends Model
{
    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'started_at' => 'datetime',
            'expected_cause' => RootCause::class,
            'expected_fix' => Fix::class,
        ];
    }

    /** @return HasMany<LogEntry, $this> */
    public function logEntries(): HasMany
    {
        return $this->hasMany(LogEntry::class);
    }

    /** @return HasMany<Change, $this> */
    public function changes(): HasMany
    {
        return $this->hasMany(Change::class);
    }

    /** @return HasMany<DatabaseFinding, $this> */
    public function databaseFindings(): HasMany
    {
        return $this->hasMany(DatabaseFinding::class);
    }

    /** @return HasMany<Investigation, $this> */
    public function investigations(): HasMany
    {
        return $this->hasMany(Investigation::class);
    }
}
