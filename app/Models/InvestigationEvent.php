<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Unguarded;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;
use LogicException;

/**
 * The record of who did what. The app only ever adds to it.
 *
 * @property int $id
 * @property string $actor
 * @property string $type
 * @property array<string, mixed> $data
 * @property Carbon $created_at
 */
#[Unguarded]
class InvestigationEvent extends Model
{
    const UPDATED_AT = null;

    protected static function booted(): void
    {
        $refuse = fn () => throw new LogicException('Investigation events cannot be changed.');

        static::updating($refuse);
        static::deleting($refuse);
    }

    /** @return array<string, string> */
    protected function casts(): array
    {
        return ['data' => 'array'];
    }
}
