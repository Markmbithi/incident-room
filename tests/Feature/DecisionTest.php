<?php

namespace Tests\Feature;

use App\Enums\Fix;
use App\Enums\InvestigationStatus;
use App\Models\InvestigationEvent;
use LogicException;
use Tests\TestCase;

class DecisionTest extends TestCase
{
    public function test_approving_the_right_fix_brings_the_shop_back(): void
    {
        $investigation = $this->investigated();
        $manager = $this->manager();

        $this->actingAs($manager)->post("/investigations/{$investigation->id}/approve")->assertRedirect();

        $investigation->refresh();
        $this->assertSame(InvestigationStatus::Approved, $investigation->status);
        $this->assertTrue($investigation->recovered);
        $this->assertTrue($investigation->decider->is($manager));
    }

    public function test_approving_the_wrong_fix_leaves_the_shop_down(): void
    {
        $investigation = $this->investigated();
        $investigation->update(['fix' => Fix::AddServers]);

        $this->actingAs($this->manager())->post("/investigations/{$investigation->id}/approve");

        $this->assertFalse($investigation->fresh()->recovered);
    }

    public function test_the_first_decision_stands(): void
    {
        $investigation = $this->investigated();
        $this->actingAs($this->manager());

        $this->post("/investigations/{$investigation->id}/reject");
        $this->post("/investigations/{$investigation->id}/approve");

        $this->assertSame(InvestigationStatus::Rejected, $investigation->fresh()->status);
        $this->assertNull($investigation->fresh()->recovered);
        $this->assertSame(0, $investigation->events()->where('type', 'approved')->count());
    }

    public function test_only_a_manager_can_decide(): void
    {
        $investigation = $this->investigated();

        $this->actingAs($this->engineer())->post("/investigations/{$investigation->id}/approve")->assertForbidden();
        $this->assertSame(InvestigationStatus::AwaitingApproval, $investigation->fresh()->status);
    }

    public function test_an_unfinished_investigation_cannot_be_approved(): void
    {
        $investigation = $this->investigation();

        $this->actingAs($this->manager())->post("/investigations/{$investigation->id}/approve");

        $this->assertSame(InvestigationStatus::Queued, $investigation->fresh()->status);
    }

    public function test_the_timeline_cannot_be_edited(): void
    {
        $this->investigated();

        $this->expectException(LogicException::class);
        InvestigationEvent::query()->firstOrFail()->update(['actor' => 'Someone else']);
    }
}
