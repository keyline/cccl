<?php

namespace App\Providers;

use App\Events\DonationConfirmed;
use App\Listeners\AwardVotes;
use App\Models\Campaign;
use App\Models\Participant;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\Relation;
use Illuminate\Pagination\Paginator;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\ServiceProvider;
use Illuminate\Validation\Rules\Password;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        //
    }

    public function boot(): void
    {
        if ($this->app->isProduction() && (
            config('app.debug') ||
            ! config('session.secure') ||
            ! config('session.encrypt') ||
            config('services.paypal.demo_mode') ||
            ! config('services.paypal.client_id') ||
            ! config('services.paypal.secret') ||
            ! config('services.paypal.webhook_id') ||
            ! config('services.paypal.merchant_id') ||
            config('services.paypal.base_url') !== 'https://api-m.paypal.com'
        )) {
            throw new \RuntimeException('Production security configuration is incomplete.');
        }

        Model::shouldBeStrict(! $this->app->isProduction());

        // Short names in the activity log, so renaming a class later breaks nothing.
        Relation::morphMap([
            'dancer' => Participant::class,
            'staff' => User::class,
            'campaign' => Campaign::class,
        ]);

        Paginator::defaultView('components.pages');

        Password::defaults(fn () => Password::min(12));

        Gate::define('super-admin', fn (User $user) => $user->isSuperAdmin());

        Event::listen(DonationConfirmed::class, AwardVotes::class);
    }
}
