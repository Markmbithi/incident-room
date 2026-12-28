<?php

namespace Tests\Feature;

use App\Ai\CaseFile;
use App\Ai\Tools\InspectDatabase;
use App\Ai\Tools\ListChanges;
use App\Ai\Tools\ReadChange;
use App\Ai\Tools\SearchLogs;
use App\Ai\Tools\SearchRunbooks;
use App\Ai\Tools\SubmitReport;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class ToolsTest extends TestCase
{
    /** @param array<string, mixed> $changes */
    private function submit(CaseFile $case, array $changes = []): array
    {
        return $this->useTool(new SubmitReport($case), $changes + [
            'root_cause' => 'missing_config',
            'fix' => 'roll_back_change',
            'summary' => 'A setting is missing.',
            'evidence' => ['LOG-3', 'LOG-4'],
        ]);
    }

    public function test_a_report_can_only_cite_evidence_someone_looked_up(): void
    {
        $case = $this->caseFile();

        $this->assertStringContainsString('LOG-3, LOG-4', $this->submit($case)['error']);
        $this->assertFalse($case->hasReport());

        $this->useTool(new SearchLogs($case), ['words' => 'checkout']);

        $this->assertSame(['submitted' => true], $this->submit($case));
    }

    public function test_seeing_a_change_in_the_list_is_not_the_same_as_reading_it(): void
    {
        $case = $this->caseFile();

        $this->useTool(new ListChanges($case));
        $this->assertSame(['CHG-2'], $case->neverSeen(['CHG-2']));

        $this->useTool(new ReadChange($case), ['ref' => 'CHG-2']);
        $this->assertSame([], $case->neverSeen(['CHG-2']));
    }

    public function test_a_report_needs_two_different_references(): void
    {
        $case = $this->caseFile();
        $case->see('LOG-3');

        $this->assertStringContainsString('at least 2', $this->submit($case, ['evidence' => ['LOG-3', 'LOG-3']])['error']);
    }

    public function test_only_one_report_can_be_submitted(): void
    {
        $case = $this->caseFile();
        $case->see('LOG-3', 'LOG-4');
        $this->submit($case);

        $this->assertStringContainsString('already', $this->submit($case, ['fix' => 'restart_service'])['error']);
        $this->assertSame('roll_back_change', $case->investigation->fresh()->fix->value);
    }

    public function test_a_fix_outside_the_list_is_refused(): void
    {
        $case = $this->caseFile();
        $case->see('LOG-3', 'LOG-4');

        $this->expectException(ValidationException::class);
        $this->submit($case, ['fix' => 'drop_database']);
    }

    public function test_tools_only_read_their_own_incident(): void
    {
        $case = $this->caseFile('delivery-quotes-missing');

        $messages = json_encode($this->useTool(new SearchLogs($case)));
        $findings = json_encode($this->useTool(new InspectDatabase($case), ['kind' => 'metric']));

        $this->assertStringContainsString('rates.internal', $messages);
        $this->assertStringNotContainsString('PaymentClient', $messages);
        $this->assertStringContainsString('33 of 200', $findings);
        $this->assertStringNotContainsString('41 of 200', $findings);
    }

    public function test_an_unknown_change_gives_an_error_the_model_can_act_on(): void
    {
        $this->assertStringContainsString('ListChanges', $this->useTool(new ReadChange($this->caseFile()), ['ref' => 'CHG-99'])['error']);
    }

    public function test_the_runbook_search_puts_the_best_match_first(): void
    {
        $tool = new SearchRunbooks($this->caseFile());

        $this->assertSame('RUN-5', $this->useTool($tool, ['problem' => 'the TLS certificate expired'])['runbooks'][0]['ref']);
        $this->assertSame('RUN-6', $this->useTool($tool, ['problem' => 'disk space'])['runbooks'][0]['ref']);
        $this->assertSame([], $this->useTool($tool, ['problem' => 'zzzz'])['runbooks']);
    }
}
