<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Unguarded;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property string $ref
 * @property Carbon $logged_at
 * @property string $service
 * @property string $level
 * @property string $message
 * @property int $occurrences
 */
#[Unguarded]
class LogEntry extends Model
{
    public $timestamps = false;

    /** @return array<string, string> */
    protected function casts(): array
    {
        return ['logged_at' => 'datetime'];
    }
}
