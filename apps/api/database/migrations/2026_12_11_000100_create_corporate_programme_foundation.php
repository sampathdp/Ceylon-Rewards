<?php

declare(strict_types=1);

use App\Shared\Database\Check;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('corporate_organizations', function (Blueprint $table): void {
            $table->comment('Corporate owners of one or more membership programmes; never hard-deleted.');
            $table->id();
            $table->char('public_id', 26)->unique('uq_corporate_organizations_public_id');
            $table->string('slug', 80)->unique('uq_corporate_organizations_slug');
            $table->string('name', 150);
            $table->string('description', 1000)->nullable();
            $table->string('status', 20)->default('active');
            $table->timestamps();
        });
        Check::in('corporate_organizations', 'status', ['active', 'suspended', 'inactive']);

        Schema::create('membership_programmes', function (Blueprint $table): void {
            $table->comment('Brand, eligibility and membership policy for a programme. General Ceylon Rewards is a programme without a corporate owner.');
            $table->id();
            $table->char('public_id', 26)->unique('uq_membership_programmes_public_id');
            $table->foreignId('corporate_organization_id')->nullable()->constrained('corporate_organizations')->restrictOnDelete();
            $table->string('slug', 80)->unique('uq_membership_programmes_slug');
            $table->string('code', 20)->unique('uq_membership_programmes_code');
            $table->string('name', 150);
            $table->string('description', 1000)->nullable();
            $table->string('status', 20)->default('inactive');
            $table->boolean('registration_enabled')->default(false);
            $table->foreignId('logo_media_file_id')->nullable()->constrained('media_files')->nullOnDelete();
            $table->char('primary_color', 7)->default('#DFB74A');
            $table->char('secondary_color', 7)->default('#060608');
            $table->json('landing_content')->nullable();
            $table->json('eligibility_fields')->nullable()->comment('Validated field definitions; no arbitrary code or expressions.');
            $table->string('number_prefix', 12)->unique('uq_membership_programmes_prefix');
            $table->unsignedTinyInteger('number_padding')->default(4);
            $table->unsignedBigInteger('next_number')->default(1)->comment('Locked and incremented when allocating a new printable membership number.');
            $table->unsignedSmallInteger('validity_months')->default(12);
            $table->unsignedSmallInteger('approval_sla_working_hours')->default(48);
            $table->timestamps();
            $table->index(['corporate_organization_id', 'status'], 'idx_membership_programmes_owner_status');
        });
        Check::in('membership_programmes', 'status', ['active', 'suspended', 'inactive']);
        Check::add('membership_programmes', 'padding', '`number_padding` BETWEEN 3 AND 8');
        Check::add('membership_programmes', 'validity', '`validity_months` BETWEEN 1 AND 120');

        $generalId = DB::table('membership_programmes')->insertGetId([
            'public_id' => (string) Str::ulid(), 'slug' => 'ceylon-rewards', 'code' => 'CR',
            'name' => 'Ceylon Rewards', 'status' => 'active', 'registration_enabled' => true,
            'number_prefix' => 'CRM-', 'number_padding' => 8, 'next_number' => 1,
            'validity_months' => 12, 'approval_sla_working_hours' => 48,
            'primary_color' => '#DFB74A', 'secondary_color' => '#060608',
            'created_at' => now(), 'updated_at' => now(),
        ]);

        Schema::table('customer_profiles', function (Blueprint $table): void {
            $table->foreignId('membership_programme_id')->nullable()->constrained('membership_programmes')->restrictOnDelete();
            $table->index('membership_programme_id', 'idx_customer_profiles_programme');
        });
        Schema::table('membership_plans', function (Blueprint $table): void {
            $table->foreignId('membership_programme_id')->nullable()->constrained('membership_programmes')->restrictOnDelete();
            $table->index(['membership_programme_id', 'is_active'], 'idx_membership_plans_programme_active');
        });
        Schema::table('memberships', function (Blueprint $table): void {
            $table->foreignId('membership_programme_id')->nullable()->constrained('membership_programmes')->restrictOnDelete();
            $table->index(['membership_programme_id', 'status', 'expires_at'], 'idx_memberships_programme_status_expiry');
        });
        DB::table('customer_profiles')->update(['membership_programme_id' => $generalId]);
        DB::table('membership_plans')->update(['membership_programme_id' => $generalId]);
        DB::table('memberships')->update(['membership_programme_id' => $generalId]);

        Schema::create('programme_user_assignments', function (Blueprint $table): void {
            $table->comment('Programme-scoped admin/HR assignments; global permissions still come from roles and abilities.');
            $table->id();
            $table->foreignId('membership_programme_id')->constrained('membership_programmes')->restrictOnDelete();
            $table->unsignedBigInteger('admin_user_id');
            $table->foreign('admin_user_id')->references('user_id')->on('admin_profiles')->restrictOnDelete();
            $table->string('role', 20);
            $table->foreignId('assigned_by_user_id')->constrained('users')->restrictOnDelete();
            $table->timestamps();
            $table->unique(['membership_programme_id', 'admin_user_id'], 'uq_programme_user_assignment');
            $table->index(['admin_user_id', 'role'], 'idx_programme_user_assignment_scope');
        });
        Check::in('programme_user_assignments', 'role', ['corporate_admin', 'hr']);

        Schema::create('programme_partner_assignments', function (Blueprint $table): void {
            $table->comment('Partners visible to members of a programme.');
            $table->id();
            $table->foreignId('membership_programme_id')->constrained('membership_programmes')->restrictOnDelete();
            $table->foreignId('partner_id')->constrained('partners')->restrictOnDelete();
            $table->timestamps();
            $table->unique(['membership_programme_id', 'partner_id'], 'uq_programme_partner_assignment');
        });
        Schema::create('programme_offer_assignments', function (Blueprint $table): void {
            $table->comment('Partner offers visible to members of a programme.');
            $table->id();
            $table->foreignId('membership_programme_id')->constrained('membership_programmes')->restrictOnDelete();
            $table->foreignId('partner_offer_id')->constrained('partner_offers')->restrictOnDelete();
            $table->timestamps();
            $table->unique(['membership_programme_id', 'partner_offer_id'], 'uq_programme_offer_assignment');
        });

        Schema::create('membership_applications', function (Blueprint $table): void {
            $table->comment('Programme-specific application and review state, separate from the membership entitlement.');
            $table->id();
            $table->char('public_id', 26)->unique('uq_membership_applications_public_id');
            $table->string('reference', 32)->unique('uq_membership_applications_reference');
            $table->foreignId('membership_programme_id')->constrained('membership_programmes')->restrictOnDelete();
            $table->unsignedBigInteger('customer_id');
            $table->foreign('customer_id')->references('user_id')->on('customer_profiles')->restrictOnDelete();
            $table->foreignId('membership_id')->nullable()->constrained('memberships')->restrictOnDelete();
            $table->string('status', 35)->default('draft');
            $table->text('answers')->nullable()->comment('Encrypted application-specific data.');
            $table->string('reason', 500)->nullable();
            $table->dateTime('submitted_at')->nullable();
            $table->dateTime('reviewed_at')->nullable();
            $table->timestamps();
            $table->index(['membership_programme_id', 'status', 'submitted_at'], 'idx_membership_applications_queue');
            $table->index(['customer_id', 'created_at'], 'idx_membership_applications_customer');
        });
        Check::in('membership_applications', 'status', ['draft', 'submitted', 'pending_review', 'additional_information_required', 'approved', 'rejected']);

        Schema::create('membership_application_events', function (Blueprint $table): void {
            $table->comment('Append-only application and eligibility review trail.');
            $table->id();
            $table->foreignId('membership_application_id')->constrained('membership_applications')->restrictOnDelete();
            $table->string('event', 40);
            $table->string('from_status', 35)->nullable();
            $table->string('to_status', 35)->nullable();
            $table->string('note', 1000)->nullable();
            $table->foreignId('actor_user_id')->nullable()->constrained('users')->restrictOnDelete();
            $table->dateTime('created_at');
            $table->index(['membership_application_id', 'created_at'], 'idx_membership_application_events_history');
        });

        Schema::create('application_documents', function (Blueprint $table): void {
            $table->comment('Private evidence linked to an application; replaced files remain in history.');
            $table->id();
            $table->char('public_id', 26)->unique('uq_application_documents_public_id');
            $table->foreignId('membership_application_id')->constrained('membership_applications')->restrictOnDelete();
            $table->foreignId('media_file_id')->constrained('media_files')->restrictOnDelete();
            $table->string('kind', 40);
            $table->string('status', 20)->default('pending');
            $table->foreignId('replaces_document_id')->nullable()->constrained('application_documents')->restrictOnDelete();
            $table->foreignId('reviewed_by_user_id')->nullable()->constrained('users')->restrictOnDelete();
            $table->string('review_note', 500)->nullable();
            $table->dateTime('reviewed_at')->nullable();
            $table->timestamps();
            $table->index(['membership_application_id', 'kind'], 'idx_application_documents_kind');
        });
        Check::in('application_documents', 'status', ['pending', 'accepted', 'rejected', 'replaced']);

        Schema::create('programme_vehicle_records', function (Blueprint $table): void {
            $table->comment('Historical vehicle ownership evidence; changes require manual review.');
            $table->id();
            $table->foreignId('membership_application_id')->constrained('membership_applications')->restrictOnDelete();
            $table->string('registration_number', 30);
            $table->string('status', 20)->default('pending');
            $table->dateTime('valid_from')->nullable();
            $table->dateTime('valid_until')->nullable();
            $table->foreignId('verified_by_user_id')->nullable()->constrained('users')->restrictOnDelete();
            $table->timestamps();
            $table->index(['registration_number', 'status'], 'idx_programme_vehicle_registration_status');
        });
        Check::in('programme_vehicle_records', 'status', ['pending', 'verified', 'disputed', 'superseded']);

        Schema::create('programme_employee_records', function (Blueprint $table): void {
            $table->comment('Employee eligibility evidence and termination history for a programme.');
            $table->id();
            $table->foreignId('membership_programme_id')->constrained('membership_programmes')->restrictOnDelete();
            $table->unsignedBigInteger('customer_id');
            $table->foreign('customer_id')->references('user_id')->on('customer_profiles')->restrictOnDelete();
            $table->string('employee_number', 80);
            $table->string('status', 20)->default('pending');
            $table->foreignId('verified_by_user_id')->nullable()->constrained('users')->restrictOnDelete();
            $table->dateTime('verified_at')->nullable();
            $table->dateTime('terminated_at')->nullable();
            $table->timestamps();
            $table->unique(['membership_programme_id', 'employee_number'], 'uq_programme_employee_number');
            $table->index(['membership_programme_id', 'status'], 'idx_programme_employee_status');
        });
        Check::in('programme_employee_records', 'status', ['pending', 'verified', 'terminated', 'rejected']);

        Schema::create('programme_imports', function (Blueprint $table): void {
            $table->comment('CSV employee import preview and commit history; imports never activate memberships.');
            $table->id();
            $table->char('public_id', 26)->unique('uq_programme_imports_public_id');
            $table->foreignId('membership_programme_id')->constrained('membership_programmes')->restrictOnDelete();
            $table->foreignId('uploaded_by_user_id')->constrained('users')->restrictOnDelete();
            $table->string('status', 20)->default('preview');
            $table->unsignedInteger('success_count')->default(0);
            $table->unsignedInteger('skipped_count')->default(0);
            $table->unsignedInteger('failed_count')->default(0);
            $table->timestamps();
            $table->index(['membership_programme_id', 'created_at'], 'idx_programme_imports_history');
        });
        Check::in('programme_imports', 'status', ['preview', 'committed']);
        Schema::create('programme_import_rows', function (Blueprint $table): void {
            $table->comment('Validated import preview rows and final outcomes; no password or identity document data.');
            $table->id();
            $table->foreignId('programme_import_id')->constrained('programme_imports')->restrictOnDelete();
            $table->unsignedInteger('row_number');
            $table->string('employee_number', 80)->nullable();
            $table->text('email')->nullable()->comment('Encrypted by the model cast.');
            $table->string('status', 20);
            $table->string('error_code', 80)->nullable();
            $table->timestamps();
            $table->unique(['programme_import_id', 'row_number'], 'uq_programme_import_row');
        });
        Check::in('programme_import_rows', 'status', ['valid', 'skipped', 'failed', 'imported']);
    }

    public function down(): void
    {
        Schema::dropIfExists('programme_import_rows');
        Schema::dropIfExists('programme_imports');
        Schema::dropIfExists('programme_employee_records');
        Schema::dropIfExists('programme_vehicle_records');
        Schema::dropIfExists('application_documents');
        Schema::dropIfExists('membership_application_events');
        Schema::dropIfExists('membership_applications');
        Schema::dropIfExists('programme_offer_assignments');
        Schema::dropIfExists('programme_partner_assignments');
        Schema::dropIfExists('programme_user_assignments');
        Schema::table('memberships', function (Blueprint $table): void {
            $table->dropForeign(['membership_programme_id']);
            $table->dropIndex('idx_memberships_programme_status_expiry');
            $table->dropColumn('membership_programme_id');
        });
        Schema::table('membership_plans', function (Blueprint $table): void {
            $table->dropForeign(['membership_programme_id']);
            $table->dropIndex('idx_membership_plans_programme_active');
            $table->dropColumn('membership_programme_id');
        });
        Schema::table('customer_profiles', function (Blueprint $table): void {
            $table->dropForeign(['membership_programme_id']);
            $table->dropIndex('idx_customer_profiles_programme');
            $table->dropColumn('membership_programme_id');
        });
        Schema::dropIfExists('membership_programmes');
        Schema::dropIfExists('corporate_organizations');
    }
};
