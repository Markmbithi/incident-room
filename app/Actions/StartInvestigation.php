<?php

namespace App\Actions;

use App\Enums\Mode;
use App\Models\Incident;
use App\Models\Investigation;
use App\Models\User;

class StartInvestigation
{
    public function __invoke(Incident $incident, ?User $user = null, Mode $mode = Mode::Team): Investigation
    {
        return $incident->investigations()->create([
            'user_id' => $user?->id,
            'mode' => $mode,
            'is_demo' => config()->boolean('room.demo'),
        ]);
    }
}
