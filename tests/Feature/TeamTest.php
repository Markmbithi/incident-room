<?php

namespace Tests\Feature;

use App\Enums\InvestigationStatus;
use App\Enums\Mode;
use App\Jobs\Investigate;
use Illuminate\Http\Client\Factory;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;
use Throwable;

class TeamTest extends TestCase
{
    private const REPORT = [
        'root_cause' => 'missing_config',
        'fix' => 'roll_back_change',
        'summary' => 'Release 88 reads a setting that does not exist.',
        'evidence' => ['LOG-4', 'CHG-2'],
    ];

    public function test_the_lead_delegates_and_submits_a_report(): void
    {
        $this->modelWill(
            ['LogAnalyst', ['task' => 'Find the errors.']],
            ['SearchLogs', ['words' => 'payment']],
            'The payment key is empty [LOG-4].',
            ['DeployAnalyst', ['task' => 'Check the payment change.']],
            ['ReadChange', ['ref' => 'CHG-2']],
            'Release 88 renamed the key [CHG-2].',
            ['SubmitReport', self::REPORT],
        );

        $investigation = $this->investigated();

        $this->assertSame(InvestigationStatus::AwaitingApproval, $investigation->status);
        $this->assertSame(['LOG-4', 'CHG-2'], $investigation->evidence);
        $this->assertSame(
            ['delegated', 'looked_up', 'answered', 'delegated', 'looked_up', 'answered', 'report_submitted'],
            $investigation->events()->orderBy('id')->pluck('type')->all(),
        );

        // Seven calls. The run ends with the report, so the lead is not asked for a closing remark.
        $this->assertSame(700, $investigation->input_tokens);
        $this->assertSame(140, $investigation->output_tokens);
    }

    public function test_the_lead_cannot_look_at_evidence_itself(): void
    {
        $this->modelWill('I have nothing to report.');
        $this->investigated();

        Http::assertSent(function (Request $request): bool {
            $tools = array_column($request['tools'], 'name');
            sort($tools);

            return $tools === ['DatabaseAnalyst', 'DeployAnalyst', 'LogAnalyst', 'RunbookAgent', 'SubmitReport'];
        });
    }

    public function test_the_answer_key_never_reaches_the_model(): void
    {
        $this->modelWill(['LogAnalyst', ['task' => 'Look.']], ['SearchLogs', []], 'Nothing.', 'Done.');
        $this->investigated();

        foreach (Http::recorded() as [$request]) {
            $this->assertStringNotContainsString('expected_', $request->body());
            $this->assertStringNotContainsString('key_evidence', $request->body());
        }
    }

    public function test_it_is_inconclusive_when_no_report_is_submitted(): void
    {
        $this->modelWill('I am not sure.');

        $investigation = $this->investigated();

        $this->assertSame(InvestigationStatus::Inconclusive, $investigation->status);
        $this->assertStringContainsString('without submitting', $investigation->stop_reason);
    }

    public function test_the_whole_team_shares_one_token_budget(): void
    {
        config(['room.token_budget' => 240]);
        // Two calls of 120 tokens: one by the lead, one by the analyst. There is no third.
        $this->modelWill(['LogAnalyst', ['task' => 'Look.']], ['SearchLogs', []]);

        $investigation = $this->investigated();

        $this->assertSame(InvestigationStatus::Inconclusive, $investigation->status);
        $this->assertStringContainsString('token budget', $investigation->stop_reason);
        Http::assertSentCount(2);
    }

    public function test_the_solo_baseline_uses_the_same_checks(): void
    {
        $this->modelWill(['SearchLogs', ['words' => 'payment']], ['SubmitReport', self::REPORT], ['ReadChange', ['ref' => 'CHG-2']], ['SubmitReport', self::REPORT]);

        $investigation = $this->investigated(mode: Mode::Solo);

        $this->assertSame(InvestigationStatus::AwaitingApproval, $investigation->status);
        $this->assertSame(['looked_up', 'report_refused', 'looked_up', 'report_submitted'], $investigation->events()->orderBy('id')->pluck('type')->all());
    }

    public function test_a_provider_error_is_recorded_without_its_details(): void
    {
        config(['room.demo' => false]);
        Http::swap(new Factory);
        Http::fake(['*' => Http::response(['error' => ['message' => 'secret detail']], 500)]);
        $investigation = $this->investigation();

        try {
            Investigate::dispatchSync($investigation);
            $this->fail('The job should have failed.');
        } catch (Throwable) {
            $this->assertSame(InvestigationStatus::Failed, $investigation->fresh()->status);
            $this->assertStringNotContainsString('secret detail', $investigation->fresh()->stop_reason);
        }
    }
}
