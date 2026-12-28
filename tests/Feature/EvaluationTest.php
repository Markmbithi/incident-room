<?php

namespace Tests\Feature;

use App\Models\Investigation;
use App\Support\Grader;
use Tests\TestCase;

class EvaluationTest extends TestCase
{
    public function test_it_refuses_to_score_demo_mode(): void
    {
        $this->artisan('room:evaluate')->assertFailed()->expectsOutputToContain('Demo mode');
        $this->assertSame(0, Investigation::query()->count());
    }

    public function test_it_runs_both_modes_on_every_incident(): void
    {
        // Ten runs where the model gives up at once.
        $this->modelWill(...array_fill(0, 10, 'I do not know.'));

        $this->artisan('room:evaluate')->assertSuccessful();

        $this->assertSame(5, Investigation::query()->where('mode', 'team')->count());
        $this->assertSame(5, Investigation::query()->where('mode', 'solo')->count());
    }

    public function test_a_right_answer_without_the_key_evidence_is_not_solved(): void
    {
        $investigation = $this->investigated();
        $this->assertTrue((new Grader)->grade($investigation)['solved']);

        $investigation->evidence = ['LOG-3', 'LOG-4'];

        $this->assertSame(['cause' => true, 'fix' => true, 'evidence' => false, 'solved' => false], (new Grader)->grade($investigation));
    }
}
