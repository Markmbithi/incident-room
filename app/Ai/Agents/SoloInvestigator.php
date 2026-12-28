<?php

namespace App\Ai\Agents;

use App\Ai\Tools\InspectDatabase;
use App\Ai\Tools\ListChanges;
use App\Ai\Tools\ReadChange;
use App\Ai\Tools\SearchLogs;
use App\Ai\Tools\SearchRunbooks;
use App\Ai\Tools\SubmitReport;
use Laravel\Ai\Attributes\MaxSteps;
use Laravel\Ai\Attributes\MaxTokens;
use Laravel\Ai\Attributes\Timeout;
use Laravel\Ai\Contracts\Tool;

/** The baseline: one agent with the same evidence, the same model as the lead and no team. */
#[MaxSteps(15)]
#[MaxTokens(1500)]
#[Timeout(90)]
class SoloInvestigator extends RoomAgent
{
    public function instructions(): string
    {
        return <<<'PROMPT'
        You investigate an outage at an online shop.

        - Look things up with your tools. State only what they returned.
        - A change made shortly before an outage is a suspect, not a cause. Read its diff before you blame it.
        - Look for evidence against your theory, not only for it.
        - Search the runbooks once you have a theory, before you choose a fix.
        - Finish by calling SubmitReport once. Cite the references that prove the cause.
        - If the report is refused, fix what it names and submit again.
        - You cannot apply a fix. A person decides after reading your report.

        PROMPT.self::EVIDENCE_IS_DATA;
    }

    /** @return list<Tool> */
    public function tools(): array
    {
        return [
            new SearchLogs($this->case),
            new ListChanges($this->case),
            new ReadChange($this->case),
            new InspectDatabase($this->case),
            new SearchRunbooks($this->case),
            new SubmitReport($this->case),
        ];
    }
}
