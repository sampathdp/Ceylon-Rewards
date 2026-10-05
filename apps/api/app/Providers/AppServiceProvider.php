<?php

declare(strict_types=1);

namespace App\Providers;

use App\Modules\Membership\Events\MembershipActivated;
use App\Modules\Membership\Events\MembershipExpired;
use App\Modules\Membership\Events\MembershipRenewed;
use App\Modules\Membership\Events\MembershipSuspended;
use App\Modules\Membership\Listeners\NotifyCustomerOfMembershipChange;
use App\Shared\Security\ProductionGuard;
use App\Shared\Sms\LogSmsSender;
use App\Shared\Sms\SmsSender;
use App\Shared\Sms\TextLkSmsSender;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->singleton(SmsSender::class, static function (): SmsSender {
            $token = config('services.textlk.token');

            return is_string($token) && $token !== ''
                ? new TextLkSmsSender(
                    (string) config('services.textlk.base_url'),
                    $token,
                    (string) config('services.textlk.sender_id'),
                )
                : new LogSmsSender;
        });
    }

    public function boot(): void
    {
        // Catch lazy loading, silently discarded attributes and missing attributes
        // in development and tests; never change behavior in production.
        Model::shouldBeStrict(! $this->app->isProduction());

        // Domain events and who reacts to them, listed in one place (auto-discovery would hide the wiring).
        Event::listen(
            [MembershipActivated::class, MembershipRenewed::class, MembershipSuspended::class, MembershipExpired::class],
            NotifyCustomerOfMembershipChange::class,
        );

        if ($this->app->isProduction() && ! $this->app->runningInConsole()) {
            ProductionGuard::assertSafe();
        }
    }
}
