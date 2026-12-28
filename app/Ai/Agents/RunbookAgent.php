<?php

namespace App\Ai\Agents;

use App\Ai\Tools\SearchRunbooks;
use Laravel\Ai\Attributes\MaxSteps;
use Laravel\Ai\Attributes\MaxTokens;
use Laravel\Ai\Attributes\Timeout;
use Laravel\Ai\Contracts\Tool;

#[MaxSteps(5)]
#[MaxTokens(1000)]
#[Timeout(60)]
class RunbookAgent extends Specialist
{
    public function description(): string
    {
        return 'Finds the documented fix for a suspected cause. Ask it once you have a theory. Works alone and has not seen this conversation, so give it a complete question.';
    }

    protected function role(): string
    {
        return 'You know the runbooks. Find the one that matches the problem described, and give its fix and its warnings.';
    }

    /** @return list<Tool> */
    public function tools(): array
    {
        return [new SearchRunbooks($this->case)];
    }
}
