<?php

namespace App\Actions;

use App\Enums\InvestigationStatus;
use App\Models\Investigation;
use App\Models\User;
use Closure;
use Illuminate\Support\Facades\DB;

class DecideFix
{
    /** Applies the proposed fix to the simulated shop, which recovers only if the fix was right. */
    public function approve(Investigation $investigation, User $user): Investigation
    {
        return $this->once($investigation, function (Investigation $investigation) use ($user): void {
            $recovered = $investigation->fix === $investigation->incident->expected_fix;

            $investigation->update($this->decision(InvestigationStatus::Approved, $user) + ['recovered' => $recovered]);
            $investigation->record($user->name, 'approved', ['fix' => $investigation->fix?->label()]);
            $investigation->record('Simulated shop', $recovered ? 'recovered' : 'still_down');
        });
    }

    public function reject(Investigation $investigation, User $user): Investigation
    {
        return $this->once($investigation, function (Investigation $investigation) use ($user): void {
            $investigation->update($this->decision(InvestigationStatus::Rejected, $user));
            $investigation->record($user->name, 'rejected', ['fix' => $investigation->fix?->label()]);
        });
    }

    /** The first decision stands. Two people clicking at once cannot both decide. */
    private function once(Investigation $investigation, Closure $decide): Investigation
    {
        return DB::transaction(function () use ($investigation, $decide): Investigation {
            $investigation = Investigation::query()->with('incident')->lockForUpdate()->findOrFail($investigation->id);

            if ($investigation->status === InvestigationStatus::AwaitingApproval) {
                $decide($investigation);
            }

            return $investigation;
        });
    }

    /** @return array<string, mixed> */
    private function decision(InvestigationStatus $status, User $user): array
    {
        return ['status' => $status, 'decided_by' => $user->id, 'decided_at' => now()];
    }
}
