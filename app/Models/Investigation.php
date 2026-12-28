<?php

namespace App\Models;

use App\Enums\Fix;
use App\Enums\InvestigationStatus;
use App\Enums\Mode;
use App\Enums\RootCause;
use Illuminate\Database\Eloquent\Attributes\Unguarded;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property int $incident_id
 * @property int|null $user_id
 * @property Mode $mode
 * @property bool $is_demo
 * @property InvestigationStatus $status
 * @property RootCause|null $root_cause
 * @property Fix|null $fix
 * @property string|null $summary
 * @property list<string>|null $evidence
 * @property int $input_tokens
 * @property int $output_tokens
 * @property string|null $stop_reason
 * @property Carbon|null $started_at
 * @property Carbon|null $finished_at
 * @property Carbon|null $decided_at
 * @property bool|null $recovered
 * @property Carbon $created_at
 * @property-read Incident $incident
 * @property-read User|null $decider
 */
#[Unguarded]
class Investigation extends Model
{
    /** @var array<string, mixed> */
    protected $attributes = [
        'status' => 'queued',
        'mode' => 'team',
        'input_tokens' => 0,
        'output_tokens' => 0,
    ];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'mode' => Mode::class,
            'is_demo' => 'boolean',
            'status' => InvestigationStatus::class,
            'root_cause' => RootCause::class,
            'fix' => Fix::class,
            'evidence' => 'array',
            'started_at' => 'datetime',
            'finished_at' => 'datetime',
            'decided_at' => 'datetime',
            'recovered' => 'boolean',
        ];
    }

    /** @return BelongsTo<Incident, $this> */
    public function incident(): BelongsTo
    {
        return $this->belongsTo(Incident::class);
    }

    /** @return BelongsTo<User, $this> */
    public function decider(): BelongsTo
    {
        return $this->belongsTo(User::class, 'decided_by');
    }

    /** @return HasMany<InvestigationEvent, $this> */
    public function events(): HasMany
    {
        return $this->hasMany(InvestigationEvent::class);
    }

    /** @param array<string, mixed> $data */
    public function record(string $actor, string $type, array $data = []): void
    {
        $this->events()->create(['actor' => $actor, 'type' => $type, 'data' => $data]);
    }
}
