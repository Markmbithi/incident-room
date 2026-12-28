<?php

namespace Tests\Feature;

use App\Jobs\Investigate;
use App\Models\Investigation;
use App\Models\User;
use Illuminate\Support\Facades\Queue;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class PagesTest extends TestCase
{
    public function test_guests_are_sent_to_the_login_page(): void
    {
        $investigation = $this->investigation();

        $this->get('/incidents')->assertRedirect('/login');
        $this->get("/investigations/{$investigation->id}")->assertRedirect('/login');
        $this->post("/incidents/{$investigation->incident_id}/investigations")->assertRedirect('/login');
    }

    public function test_a_user_can_sign_in(): void
    {
        User::factory()->create(['email' => 'manager@example.com', 'password' => 'right-password']);

        $this->post('/login', ['email' => 'manager@example.com', 'password' => 'wrong'])->assertSessionHasErrors('email');
        $this->post('/login', ['email' => 'manager@example.com', 'password' => 'right-password'])->assertRedirect('/incidents');
    }

    public function test_starting_an_investigation_queues_it(): void
    {
        Queue::fake();

        $response = $this->actingAs($this->engineer())->post("/incidents/{$this->incident()->id}/investigations");

        $investigation = Investigation::query()->sole();
        $response->assertRedirect("/investigations/{$investigation->id}");
        Queue::assertPushed(Investigate::class, 1);
    }

    public function test_the_incident_page_does_not_give_away_the_answers(): void
    {
        $this->actingAs($this->engineer())->get('/incidents')
            ->assertInertia(fn (Assert $page) => $page
                ->component('Incidents/Index', false)
                ->has('incidents', 5)
                ->missing('incidents.0.expected_cause')
                ->missing('incidents.0.expected_fix')
                ->missing('incidents.0.key_evidence'));
    }

    public function test_the_investigation_page_shows_the_report_and_its_evidence(): void
    {
        $investigation = $this->investigated();

        $this->actingAs($this->engineer())->get("/investigations/{$investigation->id}")
            ->assertInertia(fn (Assert $page) => $page
                ->component('Investigations/Show', false)
                ->where('investigation.report.root_cause', 'Missing config')
                ->has('investigation.report.evidence', 5)
                ->where('investigation.report.evidence.2.ref', 'CHG-2')
                ->has('events', 15)
                ->missing('incident.expected_fix'));
    }

    public function test_a_report_is_hidden_until_the_run_is_over(): void
    {
        $investigation = $this->investigated();
        $investigation->update(['status' => 'investigating']);

        $this->actingAs($this->engineer())->get("/investigations/{$investigation->id}")
            ->assertInertia(fn (Assert $page) => $page->where('investigation.report', null));
    }
}
