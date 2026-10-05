<?php

declare(strict_types=1);

namespace App\Providers;

use App\Modules\Access\Enums\Ability;
use App\Modules\Cards\Models\MembershipCard;
use App\Modules\Cards\Policies\CardPolicy;
use App\Modules\Communication\Models\Notification;
use App\Modules\Communication\Policies\NotificationPolicy;
use App\Modules\Identity\Auth\TypedUserProvider;
use App\Modules\Identity\Models\User;
use App\Modules\Identity\Policies\UserPolicy;
use App\Modules\Membership\Models\Membership;
use App\Modules\Membership\Policies\MembershipPolicy;
use App\Modules\Offers\Models\PartnerOffer;
use App\Modules\Offers\Policies\PartnerOfferPolicy;
use App\Modules\Partners\Models\Partner;
use App\Modules\Partners\Policies\PartnerPolicy;
use App\Shared\Http\RateLimiters;
use Illuminate\Contracts\Foundation\Application;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\ServiceProvider;

/**
 * Wires authentication, authorization, route binding and rate limits together.
 */
class SecurityServiceProvider extends ServiceProvider
{
    public function boot(): void
    {
        // Guards (config/auth.php) resolve users through a provider limited to one account type + active status.
        Auth::provider('typed', static fn (Application $app, array $config): TypedUserProvider => new TypedUserProvider(
            $app['hash'],
            $config['model'],
            $config['type'],
        ));

        // One gate per ability. Only active admins can hold abilities (User::abilities()).
        foreach (Ability::cases() as $ability) {
            Gate::define($ability->value, static fn (User $user): bool => $user->hasAbility($ability));
        }

        // Record-level rules.
        Gate::policy(User::class, UserPolicy::class);
        Gate::policy(Notification::class, NotificationPolicy::class);
        Gate::policy(Partner::class, PartnerPolicy::class);
        Gate::policy(PartnerOffer::class, PartnerOfferPolicy::class);
        Gate::policy(Membership::class, MembershipPolicy::class);
        Gate::policy(MembershipCard::class, CardPolicy::class);

        $this->routeBindings();
        RateLimiters::register();
    }

    /**
     * Public ULIDs only (never numeric ids), and every binding is scoped so a wrong
     * type or someone else's row is simply "not found".
     */
    private function routeBindings(): void
    {
        Route::bind('customer', static fn (string $value): User => User::query()->customers()->where('public_id', $value)->firstOrFail());
        Route::bind('adminUser', static fn (string $value): User => User::query()->admins()->where('public_id', $value)->firstOrFail());

        // Starts from the authenticated customer's own notifications: another user's id is a 404.
        Route::bind('notification', static function (string $value): Notification {
            $user = request()->user();

            abort_unless($user instanceof User, 404);

            return $user->inboxNotifications()->where('public_id', $value)->firstOrFail();
        });
    }
}
