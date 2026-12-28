<?php

namespace App\Ai\Agents;

use App\Ai\Tools\ListChanges;
use App\Ai\Tools\ReadChange;
use Laravel\Ai\Attributes\MaxSteps;
use Laravel\Ai\Attributes\MaxTokens;
use Laravel\Ai\Attributes\Timeout;
use Laravel\Ai\Contracts\Tool;

#[MaxSteps(5)]
#[MaxTokens(1000)]
#[Timeout(60)]
class DeployAnalyst extends Specialist
{
    public function description(): string
    {
        return 'Checks recent deployments, configuration and scaling changes, and reads their diffs. Works alone and has not seen this conversation, so give it a complete question.';
    }

    protected function role(): string
    {
        return 'You review recent changes. Compare the time of each change with the start of the incident, and read the diff before you blame or clear it.';
    }

    /** @return list<Tool> */
    public function tools(): array
    {
        return [new ListChanges($this->case), new ReadChange($this->case)];
    }
}
