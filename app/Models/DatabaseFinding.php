<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Unguarded;
use Illuminate\Database\Eloquent\Model;

/**
 * @property int $id
 * @property string $ref
 * @property string $kind
 * @property string $title
 * @property string $detail
 */
#[Unguarded]
class DatabaseFinding extends Model
{
    public $timestamps = false;
}
