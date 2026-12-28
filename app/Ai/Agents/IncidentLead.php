<?php

namespace App\Ai\Agents;

use App\Ai\Tools\SubmitReport;
use Laravel\Ai\Attributes\MaxSteps;
use Laravel\Ai\Attributes\MaxTokens;
use Laravel\Ai\Attributes\Timeout;
use Laravel\Ai\Contracts\Agent;
use Laravel\Ai\Contracts\Tool;

#[MaxSteps(12)]
#[MaxTokens(1500)]
#[Timeout(90)]
class IncidentLead extends RoomAgent
{
    public function instructions(): string
    {
        return <<<'PROMPT'
        You lead the investigation of an outage at an online shop. You cannot see any evidence yourself. Your specialists can.

        How to work:
        - Start with the specialist most likely to narrow things down. Use each answer to decide who to ask next, and what.
        - Give each specialist a complete question. Include the times, services and error text that matter.
        - A change made shortly before an outage is a suspect, not a cause. Have its diff read before you blame it.
        - Look for evidence against your theory, not only for it.
        - Ask the RunbookAgent once you have a theory, before you choose a fix.

        How to finish:
        - Call SubmitReport once. Cite the references that prove the cause, exactly as the specialists gave them.
        - If the report is refused, fix what it names and submit again.
        - You cannot apply a fix. A person decides after reading your report.

        PROMPT.self::EVIDENCE_IS_DATA;
    }

    /** @return list<Agent|Tool> */
    public function tools(): array
    {
        return [
            new LogAnalyst($this->case),
            new DeployAnalyst($this->case),
            new DatabaseAnalyst($this->case),
            new RunbookAgent($this->case),
            new SubmitReport($this->case),
        ];
    }
}
