<?php

use App\Modules\Organizations\Http\Controllers\Admin\AssignmentsController;
use App\Modules\Organizations\Http\Controllers\Admin\BrandingController;
use App\Modules\Organizations\Http\Controllers\Admin\EmployeeImportController;
use App\Modules\Organizations\Http\Controllers\Admin\InviteController;
use App\Modules\Organizations\Http\Controllers\Admin\MediaController;
use App\Modules\Organizations\Http\Controllers\Admin\MembershipSettingsController;
use App\Modules\Organizations\Http\Controllers\Admin\NavigationController;
use App\Modules\Organizations\Http\Controllers\Admin\OperationsController;
use App\Modules\Organizations\Http\Controllers\Admin\OrganizationController;
use App\Modules\Organizations\Http\Controllers\Admin\PageController;
use App\Modules\Organizations\Http\Controllers\Admin\WebsiteController;
use App\Modules\Organizations\Http\Controllers\Me\MyOrganizationController;
use App\Modules\Organizations\Http\Controllers\Public\RegistrationController;
use App\Modules\Organizations\Http\Controllers\Public\SiteController;
use App\Shared\Http\RouteGroups;
use Illuminate\Support\Facades\Route;

/*
 * Organization platform (docs/ORGANIZATION_WEBSITE_FEATURE_SPECIFICATION.md §7).
 * Admin routes: `can:` checks the ability; every controller also checks the organization scope
 * (OrganizationAccess) and answers 404 outside it.
 */

Route::prefix('public')->middleware(RouteGroups::PUBLIC)->group(function (): void {
    Route::get('organizations', [RegistrationController::class, 'index'])->name('public.organizations.index');
    Route::get('programmes', [RegistrationController::class, 'index'])->name('public.programmes.index'); // deprecated alias
    Route::post('invites/lookup', [RegistrationController::class, 'invite'])->middleware('throttle:auth-register')->name('public.invites.lookup');
    Route::get('sites', [SiteController::class, 'index'])->name('public.sites.index');
    Route::get('sites/{site}', [SiteController::class, 'show'])->name('public.sites.show');
    Route::get('sites/{site}/membership', [SiteController::class, 'membership'])->name('public.sites.membership');
    Route::get('sites/{site}/partners', [SiteController::class, 'partners'])->name('public.sites.partners');
    Route::get('sites/{site}/offers', [SiteController::class, 'offers'])->name('public.sites.offers');
    Route::get('sites/{site}/pages/{page}', [SiteController::class, 'page'])->name('public.sites.page');
});

Route::middleware(RouteGroups::CUSTOMER)->group(function (): void {
    Route::get('me/organizations', [MyOrganizationController::class, 'index'])->name('customer.organizations.index');
    foreach (['organization' => 'customer.organization', 'programme' => 'customer.programme'] as $path => $name) {
        Route::get("me/{$path}", [MyOrganizationController::class, 'show'])->name("{$name}.show");
        Route::get("me/{$path}/partners", [MyOrganizationController::class, 'partners'])->name("{$name}.partners");
        Route::get("me/{$path}/offers", [MyOrganizationController::class, 'offers'])->name("{$name}.offers");
    }
    // Detail views (organization path only; the `programme` alias is deprecated and gets no new routes).
    Route::get('me/organization/partners/{slug}', [MyOrganizationController::class, 'partner'])->where('slug', '[a-z0-9-]+')->name('customer.organization.partner');
    Route::get('me/organization/offers/{id}', [MyOrganizationController::class, 'offer'])->where('id', '[0-9A-Za-z]{26}')->name('customer.organization.offer');
});

Route::prefix('admin')->middleware(RouteGroups::ADMIN)->group(function (): void {
    $write = static fn (string $ability): array => ["can:{$ability}", 'throttle:sensitive'];

    Route::get('organizations', [OrganizationController::class, 'index'])->middleware('can:organizations.view')->name('admin.organizations.index');
    Route::post('organizations', [OrganizationController::class, 'store'])->middleware($write('organizations.create'))->name('admin.organizations.store');
    Route::get('organization-websites', [WebsiteController::class, 'index'])->middleware('can:organization-websites.view')->name('admin.organization-websites.index');

    Route::prefix('organizations/{organization}')->group(function () use ($write): void {
        Route::get('/', [OrganizationController::class, 'show'])->middleware('can:organizations.view')->name('admin.organizations.show');
        Route::put('/', [OrganizationController::class, 'update'])->middleware($write('organizations.update'))->name('admin.organizations.update');

        Route::get('membership-settings', [MembershipSettingsController::class, 'show'])->middleware('can:organizations.view')->name('admin.organizations.settings.show');
        Route::put('membership-settings', [MembershipSettingsController::class, 'update'])->middleware($write('organizations.manage'))->name('admin.organizations.settings.update');
        Route::get('plans', [MembershipSettingsController::class, 'plans'])->middleware('can:organizations.view')->name('admin.organizations.plans.index');
        Route::post('plans', [MembershipSettingsController::class, 'storePlan'])->middleware($write('organizations.manage'))->name('admin.organizations.plans.store');
        Route::put('plans/{plan}', [MembershipSettingsController::class, 'updatePlan'])->middleware($write('organizations.manage'))->name('admin.organizations.plans.update');

        Route::get('assignments', [AssignmentsController::class, 'show'])->middleware('can:organizations.view')->name('admin.organizations.assignments.show');
        Route::put('assignments', [AssignmentsController::class, 'update'])->middleware($write('organizations.manage'))->name('admin.organizations.assignments.update');

        Route::get('memberships', [OperationsController::class, 'memberships'])->middleware('can:organization-memberships.view')->name('admin.organizations.memberships.index');
        Route::get('report', [OperationsController::class, 'report'])->middleware('can:organization-reports.view')->name('admin.organizations.report');
        Route::get('report.csv', [OperationsController::class, 'export'])->middleware('can:organization-reports.view')->name('admin.organizations.report.export');
        Route::get('activity', [OperationsController::class, 'activity'])->middleware('can:audit-logs.view')->name('admin.organizations.activity');

        Route::get('imports', [EmployeeImportController::class, 'index'])->middleware('can:employee-imports.manage')->name('admin.organizations.imports.index');
        Route::post('imports', [EmployeeImportController::class, 'preview'])->middleware($write('employee-imports.manage'))->name('admin.organizations.imports.preview');
        Route::get('imports/{import}', [EmployeeImportController::class, 'show'])->middleware('can:employee-imports.manage')->name('admin.organizations.imports.show');
        Route::post('imports/{import}/commit', [EmployeeImportController::class, 'commit'])->middleware($write('employee-imports.manage'))->name('admin.organizations.imports.commit');

        Route::get('invites', [InviteController::class, 'index'])->middleware('can:organizations.view')->name('admin.organizations.invites.index');
        Route::post('invites', [InviteController::class, 'store'])->middleware($write('organizations.manage'))->name('admin.organizations.invites.store');
        Route::post('invites/{invite}/revoke', [InviteController::class, 'revoke'])->middleware($write('organizations.manage'))->name('admin.organizations.invites.revoke');

        Route::get('website', [WebsiteController::class, 'show'])->middleware('can:organization-websites.view')->name('admin.organizations.website.show');
        Route::put('website', [WebsiteController::class, 'update'])->middleware($write('organization-websites.manage'))->name('admin.organizations.website.update');
        Route::post('website/publish', [WebsiteController::class, 'publish'])->middleware($write('organization-websites.publish'))->name('admin.organizations.website.publish');
        Route::post('website/unpublish', [WebsiteController::class, 'unpublish'])->middleware($write('organization-websites.publish'))->name('admin.organizations.website.unpublish');
        Route::post('website/status', [WebsiteController::class, 'status'])->middleware($write('organizations.suspend'))->name('admin.organizations.website.status');
        Route::get('website/preview', [WebsiteController::class, 'preview'])->middleware('can:organization-pages.view')->name('admin.organizations.website.preview');

        Route::get('branding', [BrandingController::class, 'show'])->middleware('can:organization-branding.view')->name('admin.organizations.branding.show');
        Route::put('branding', [BrandingController::class, 'update'])->middleware($write('organization-branding.manage'))->name('admin.organizations.branding.update');

        Route::get('pages', [PageController::class, 'index'])->middleware('can:organization-pages.view')->name('admin.organizations.pages.index');
        Route::post('pages', [PageController::class, 'store'])->middleware($write('organization-pages.create'))->name('admin.organizations.pages.store');
        Route::put('pages-order', [PageController::class, 'reorder'])->middleware($write('organization-pages.update'))->name('admin.organizations.pages.reorder');
        Route::get('pages/{page}', [PageController::class, 'show'])->middleware('can:organization-pages.view')->name('admin.organizations.pages.show');
        Route::put('pages/{page}', [PageController::class, 'update'])->middleware($write('organization-pages.update'))->name('admin.organizations.pages.update');
        Route::delete('pages/{page}', [PageController::class, 'destroy'])->middleware($write('organization-pages.delete'))->name('admin.organizations.pages.destroy');
        Route::post('pages/{page}/publish', [PageController::class, 'publish'])->middleware($write('organization-pages.publish'))->name('admin.organizations.pages.publish');
        Route::post('pages/{page}/unpublish', [PageController::class, 'unpublish'])->middleware($write('organization-pages.publish'))->name('admin.organizations.pages.unpublish');

        Route::get('navigation', [NavigationController::class, 'show'])->middleware('can:organization-navigation.view')->name('admin.organizations.navigation.show');
        Route::put('navigation', [NavigationController::class, 'update'])->middleware($write('organization-navigation.manage'))->name('admin.organizations.navigation.update');

        Route::get('media', [MediaController::class, 'index'])->middleware('can:organization-media.view')->name('admin.organizations.media.index');
        Route::post('media', [MediaController::class, 'store'])->middleware($write('organization-media.manage'))->name('admin.organizations.media.store');
        Route::put('media/{media}', [MediaController::class, 'update'])->middleware($write('organization-media.manage'))->name('admin.organizations.media.update');
        Route::delete('media/{media}', [MediaController::class, 'destroy'])->middleware($write('organization-media.manage'))->name('admin.organizations.media.destroy');
    });
});
