<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Unguarded;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property string $ref
 * @property Carbon $happened_at
 * @property string $kind
 * @property string $service
 * @property string $title
 * @property string $author
 * @property string $diff
 */
#[Unguarded]
class Change extends Model
{
    public $timestamps = false;

    /** @return array<string, string> */
    protected function casts(): array
    {
        return ['happened_at' => 'datetime'];
    }
}
