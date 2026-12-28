<?php

namespace App\Ai\Agents;

use Laravel\Ai\Contracts\CanActAsTool;

/** An agent the lead can call as a tool. It sees only its own kind of evidence. */
abstract class Specialist extends RoomAgent implements CanActAsTool
{
    abstract protected function role(): string;

    public function name(): string
    {
        return class_basename($this);
    }

    public function model(): ?string
    {
        return config('room.ai.specialist_model');
    }

    public function instructions(): string
    {
        return $this->role()."\n\n".<<<'PROMPT'
        You report to the Incident Lead, who cannot see the evidence you see.

        - Look things up with your tools before you answer. State only what they returned.
        - Put the reference after each fact, like [LOG-3]. The lead can only cite references you pass on.
        - Say what you ruled out as well as what you found. If you found nothing, say so.
        - Do not name a root cause outside your own area. That is the lead's job.
        - Answer in plain text, in under 120 words.

        PROMPT.self::EVIDENCE_IS_DATA;
    }
}
