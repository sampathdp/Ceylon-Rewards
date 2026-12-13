<?php

declare(strict_types=1);

namespace App\Modules\Access\Enums;

use App\Shared\Enums\Concerns\HasValues;

/**
 * The single source of truth for admin permissions, named <resource>.<action>.
 * Code checks these (Gate / `can:` middleware), never role names (ADR-0006).
 * The seeder, the gates and the admin app's permissions.ts are all derived from
 * or checked against this list.
 */
enum Ability: string
{
    use HasValues;

    case DashboardView = 'dashboard.view';

    case CustomersView = 'customers.view';
    case CustomersCreate = 'customers.create';
    case CustomersUpdate = 'customers.update';
    case CustomersSuspend = 'customers.suspend';

    case PartnersView = 'partners.view';
    case PartnersCreate = 'partners.create';
    case PartnersUpdate = 'partners.update';
    case PartnersDelete = 'partners.delete';

    case MembershipsView = 'memberships.view';
    case MembershipsCreate = 'memberships.create';
    case MembershipsRenew = 'memberships.renew';
    case MembershipsSuspend = 'memberships.suspend';

    case OrganizationsView = 'organizations.view';
    case OrganizationsCreate = 'organizations.create';
    case OrganizationsUpdate = 'organizations.update';
    case OrganizationsSuspend = 'organizations.suspend';
    /** Central scope: every organization, its membership settings, plans and assignments. */
    case OrganizationsManage = 'organizations.manage';

    case OrganizationWebsitesView = 'organization-websites.view';
    case OrganizationWebsitesManage = 'organization-websites.manage';
    case OrganizationWebsitesPublish = 'organization-websites.publish';
    case OrganizationBrandingView = 'organization-branding.view';
    case OrganizationBrandingManage = 'organization-branding.manage';
    case OrganizationPagesView = 'organization-pages.view';
    case OrganizationPagesCreate = 'organization-pages.create';
    case OrganizationPagesUpdate = 'organization-pages.update';
    case OrganizationPagesPublish = 'organization-pages.publish';
    case OrganizationPagesDelete = 'organization-pages.delete';
    case OrganizationNavigationView = 'organization-navigation.view';
    case OrganizationNavigationManage = 'organization-navigation.manage';
    case OrganizationMediaView = 'organization-media.view';
    case OrganizationMediaManage = 'organization-media.manage';

    case ApplicationsView = 'applications.view';
    case ApplicationsReview = 'applications.review';
    case EligibilityVerify = 'eligibility.verify';
    case EmployeeImportsManage = 'employee-imports.manage';
    case OrganizationReportsView = 'organization-reports.view';
    case OrganizationMembershipsView = 'organization-memberships.view';

    case CardsView = 'cards.view';
    case CardsBlock = 'cards.block';
    case CardsReplace = 'cards.replace';
    case CardsAssign = 'cards.assign';
    case CardsBatch = 'cards.batch';
    case CardsExport = 'cards.export';

    case OffersView = 'offers.view';
    case OffersCreate = 'offers.create';
    case OffersUpdate = 'offers.update';
    case OffersDelete = 'offers.delete';

    case AgreementsView = 'agreements.view';
    case AgreementsManage = 'agreements.manage';

    case ContentView = 'content.view';
    case ContentUpdate = 'content.update';
    case MediaManage = 'media.manage';

    case ReportsView = 'reports.view';
    case VerificationLogsView = 'verification-logs.view';
    case AuditLogsView = 'audit-logs.view';

    case SettingsView = 'settings.view';
    case SettingsUpdate = 'settings.update';

    case UsersView = 'users.view';
    case UsersManage = 'users.manage';
    case RolesManage = 'roles.manage';

    /** Resource group, used by the role editor and stored in permissions.group. */
    public function group(): string
    {
        return explode('.', $this->value)[0];
    }

    /** Abilities that change who may do what; only Super Admin holds them by default. */
    public function isPrivileged(): bool
    {
        return in_array($this, [
            self::UsersManage, self::RolesManage, self::SettingsUpdate,
            self::OrganizationsCreate, self::OrganizationsManage, self::OrganizationsSuspend,
        ], true);
    }
}
