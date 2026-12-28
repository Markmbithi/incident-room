<?php

namespace App\Ai\Agents;

use App\Ai\Tools\SearchLogs;
use Laravel\Ai\Attributes\MaxSteps;
use Laravel\Ai\Attributes\MaxTokens;
use Laravel\Ai\Attributes\Timeout;
use Laravel\Ai\Contracts\Tool;

#[MaxSteps(5)]
#[MaxTokens(1000)]
#[Timeout(60)]
class LogAnalyst extends Specialist
{
    public function description(): string
    {
        return 'Searches the application logs. Works alone and has not seen this conversation, so give it a complete question.';
    }

    protected function role(): string
    {
        return 'You read application logs. Find the errors that matter, when they began and how often they happened.';
    }

    /** @return list<Tool> */
    public function tools(): array
    {
        return [new SearchLogs($this->case)];
    }
}
