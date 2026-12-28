<?php

namespace App\Providers;

use App\Listeners\RecordTeamActivity;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function boot(): void
    {
        Model::shouldBeStrict(! $this->app->isProduction());

        Event::subscribe(RecordTeamActivity::class);

        Gate::define('decide-fixes', fn (User $user): bool => $user->can_approve_fixes);
    }
}
