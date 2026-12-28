<?php

namespace Tests\Feature;

use App\Ai\Agents\IncidentLead;
use App\Enums\InvestigationStatus;
use App\Support\Grader;
use App\Support\IncidentFiles;
use Illuminate\Support\Facades\Http;
use Laravel\Ai\Ai;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class DemoTest extends TestCase
{
    /** @return array<string, array{string}> */
    public static function incidents(): array
    {
        return [
            'missing setting' => ['checkout-errors'],
            'dropped index' => ['slow-order-history'],
            'blocking job' => ['stock-updates-stuck'],
            'too many workers' => ['shop-wide-errors'],
            'expired certificate' => ['delivery-quotes-missing'],
        ];
    }

    #[DataProvider('incidents')]
    public function test_the_demo_solves_the_incident_with_real_tools_and_no_network(string $slug): void
    {
        $investigation = $this->investigated($slug);

        $this->assertSame(InvestigationStatus::AwaitingApproval, $investigation->status);
        $this->assertTrue((new Grader)->grade($investigation)['solved']);
        $this->assertSame(0, $investigation->events()->whereIn('type', ['report_refused', 'tool_failed'])->count());
        Http::assertNothingSent();
    }

    public function test_every_reference_in_the_demo_scripts_exists(): void
    {
        $files = new IncidentFiles;
        $runbooks = array_column($files->runbooks(), 'ref');

        foreach ($files->all() as $file) {
            $known = [...$runbooks, ...array_column($file['logs'], 'ref'), ...array_column($file['changes'], 'ref'), ...array_column($file['database'], 'ref')];
            preg_match_all('/\b(?:LOG|CHG|DB|RUN)-\d+\b/', json_encode($file['demo']), $used);

            $this->assertSame([], array_values(array_diff(array_unique($used[0]), $known)), $file['slug']);
        }
    }

    public function test_the_script_does_not_leak_into_the_next_investigation(): void
    {
        $this->investigated();

        $this->assertFalse(Ai::hasFakeGatewayFor(IncidentLead::class));
    }
}
