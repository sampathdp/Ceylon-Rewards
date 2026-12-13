<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Modules\Access\Enums\Ability;
use App\Shared\Rules\PasswordPolicy;
use App\Shared\Security\IpHasher;
use Tests\TestCase;

class AbilityContractTest extends TestCase
{
    private const ADMIN = __DIR__.'/../../../web/src/admin';

    public function test_admin_app_permissions_match_the_backend_ability_enum_exactly(): void
    {
        $ts = (string) file_get_contents(self::ADMIN.'/lib/auth/permissions.ts');
        preg_match('/PERMISSIONS = \[(.*?)\] as const/s', $ts, $block);
        preg_match_all('/"([a-z-]+\.[a-z-]+)"/', $block[1] ?? '', $names);

        $frontend = $names[1];
        $backend = Ability::values();
        sort($frontend);
        sort($backend);

        $this->assertSame($backend, $frontend, 'apps/web admin permissions.ts must list exactly the Ability enum values');
    }

    public function test_every_navigation_item_uses_a_real_permission(): void
    {
        $nav = (string) file_get_contents(self::ADMIN.'/config/navigation.ts');
        preg_match_all('/permission: "([^"]+)"/', $nav, $m);

        $this->assertNotEmpty($m[1]);
        foreach (array_unique($m[1]) as $permission) {
            $this->assertNotNull(Ability::tryFrom($permission), "navigation.ts uses unknown permission {$permission}");
        }
    }

    public function test_abilities_are_well_formed_unique_and_grouped(): void
    {
        $values = Ability::values();

        $this->assertSame(count($values), count(array_unique($values)));
        foreach (Ability::cases() as $ability) {
            $this->assertMatchesRegularExpression('/^[a-z-]+\.[a-z-]+$/', $ability->value);
            $this->assertSame(explode('.', $ability->value)[0], $ability->group());
        }
        // The examples from the requirements exist.
        foreach (['customers.view', 'customers.create', 'customers.update', 'customers.suspend', 'partners.delete', 'memberships.renew', 'cards.block', 'cards.replace', 'offers.delete', 'settings.update', 'users.manage'] as $required) {
            $this->assertNotNull(Ability::tryFrom($required), $required);
        }
    }

    public function test_account_settings_and_organization_management_are_privileged(): void
    {
        $privileged = array_map(fn (Ability $a) => $a->value, array_filter(Ability::cases(), fn (Ability $a) => $a->isPrivileged()));
        sort($privileged);

        $this->assertSame(['organizations.create', 'organizations.manage', 'organizations.suspend', 'roles.manage', 'settings.update', 'users.manage'], $privileged);
    }

    public function test_ip_hasher_is_keyed_deterministic_and_irreversible_in_shape(): void
    {
        $a = IpHasher::ip('203.0.113.7');

        $this->assertSame($a, IpHasher::ip('203.0.113.7'));
        $this->assertNotSame($a, IpHasher::ip('203.0.113.8'));
        $this->assertMatchesRegularExpression('/^[a-f0-9]{64}$/', $a);
        $this->assertStringNotContainsString('203', $a);
        $this->assertSame(IpHasher::identifier('A@B.test'), IpHasher::identifier('  a@b.TEST '), 'identifier hashing normalises case and whitespace');
        $this->assertNull(IpHasher::userAgent(null));
        $this->assertNotSame(IpHasher::ip('x'), IpHasher::identifier('x'), 'different purposes never collide');
    }

    public function test_password_policy_caps_length_to_protect_the_hasher(): void
    {
        $this->assertSame(128, PasswordPolicy::MAX_LENGTH);
    }
}
