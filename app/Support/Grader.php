<?php

namespace App\Support;

use App\Models\Investigation;

/** Marks a finished investigation against the answer key. */
class Grader
{
    /** @return array{cause: bool, fix: bool, evidence: bool, solved: bool} */
    public function grade(Investigation $investigation): array
    {
        $incident = $investigation->incident;

        $marks = [
            'cause' => $investigation->root_cause === $incident->expected_cause,
            'fix' => $investigation->fix === $incident->expected_fix,
            'evidence' => in_array($incident->key_evidence, $investigation->evidence ?? [], true),
        ];

        return $marks + ['solved' => ! in_array(false, $marks, true)];
    }
}
