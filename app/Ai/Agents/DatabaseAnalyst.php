<?php

namespace App\Ai\Agents;

use App\Ai\Tools\InspectDatabase;
use Laravel\Ai\Attributes\MaxSteps;
use Laravel\Ai\Attributes\MaxTokens;
use Laravel\Ai\Attributes\Timeout;
use Laravel\Ai\Contracts\Tool;

#[MaxSteps(5)]
#[MaxTokens(1000)]
#[Timeout(60)]
class DatabaseAnalyst extends Specialist
{
    public function description(): string
    {
        return 'Checks slow queries, locks and database metrics. Works alone and has not seen this conversation, so give it a complete question.';
    }

    protected function role(): string
    {
        return 'You check the health of the MySQL database: slow queries, locks, connections and load.';
    }

    /** @return list<Tool> */
    public function tools(): array
    {
        return [new InspectDatabase($this->case)];
    }
}
