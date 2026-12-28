<?php

namespace Tests;

use App\Actions\StartInvestigation;
use App\Ai\CaseFile;
use App\Enums\Mode;
use App\Jobs\Investigate;
use App\Models\Incident;
use App\Models\Investigation;
use App\Models\User;
use Database\Seeders\IncidentSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Foundation\Testing\TestCase as BaseTestCase;
use Illuminate\Support\Facades\Http;
use Laravel\Ai\Contracts\Tool;
use Laravel\Ai\Tools\Request;

abstract class TestCase extends BaseTestCase
{
    use RefreshDatabase;

    /** @var list<array<string, mixed>> Replies the fake model still has to give. */
    private array $modelReplies = [];

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();
        $this->seed(IncidentSeeder::class);

        // Outside demo mode, everything but the network is real: the SDK builds
        // the requests and reads the replies.
        Http::preventStrayRequests();
        Http::fake(['api.anthropic.com/*' => function () {
            $this->assertNotEmpty($this->modelReplies, 'The model was called more often than expected.');

            return Http::response(array_shift($this->modelReplies));
        }]);
    }

    /**
     * Script the model for the whole team, in the order the calls are made.
     * An array is a tool call and a string is an answer.
     *
     * @param  array{string, array<string, mixed>}|string  ...$steps
     */
    protected function modelWill(array|string ...$steps): void
    {
        config(['room.demo' => false]);

        foreach ($steps as $index => $step) {
            $this->modelReplies[] = [
                'id' => "msg_{$index}",
                'type' => 'message',
                'role' => 'assistant',
                'model' => 'fake-model',
                'content' => [is_string($step)
                    ? ['type' => 'text', 'text' => $step]
                    : ['type' => 'tool_use', 'id' => "toolu_{$index}", 'name' => $step[0], 'input' => (object) $step[1]]],
                'stop_reason' => is_string($step) ? 'end_turn' : 'tool_use',
                'usage' => ['input_tokens' => 100, 'output_tokens' => 20],
            ];
        }
    }

    protected function incident(string $slug = 'checkout-errors'): Incident
    {
        return Incident::query()->where('slug', $slug)->sole();
    }

    protected function investigation(string $slug = 'checkout-errors', Mode $mode = Mode::Team): Investigation
    {
        return app(StartInvestigation::class)($this->incident($slug), mode: $mode);
    }

    protected function investigated(string $slug = 'checkout-errors', Mode $mode = Mode::Team): Investigation
    {
        $investigation = $this->investigation($slug, $mode);
        Investigate::dispatchSync($investigation);

        return $investigation->fresh(['incident']);
    }

    protected function caseFile(string $slug = 'checkout-errors'): CaseFile
    {
        return new CaseFile($this->investigation($slug));
    }

    /**
     * @param  array<string, mixed>  $arguments
     * @return array<string, mixed>
     */
    protected function useTool(Tool $tool, array $arguments = []): array
    {
        return json_decode((string) $tool->handle(new Request($arguments)), true);
    }

    protected function engineer(): User
    {
        return User::factory()->create();
    }

    protected function manager(): User
    {
        return tap(User::factory()->create(), fn (User $user) => $user->forceFill(['can_approve_fixes' => true])->save());
    }
}
