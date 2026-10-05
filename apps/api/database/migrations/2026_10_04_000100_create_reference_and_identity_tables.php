<?php

use App\Shared\Database\Check;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Geography reference data and the identity domain.
 *
 * `users` holds credentials for BOTH customers and admins, discriminated by the
 * immutable `type` column (ADR-0005 amended in Phase 2: one credential table,
 * but the type is enforced by the database). `customer_profiles` and
 * `admin_profiles` can only exist for a user of the matching type (composite FK
 * onto users(id, type) + CHECK), and every table that must belong to a customer
 * or an admin references the profile table, not `users`. A customer therefore
 * cannot hold a role and an admin cannot hold a membership, by construction.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('provinces', function (Blueprint $table) {
            $table->comment('Sri Lankan provinces. Seeded reference data.');
            $table->id();
            $table->string('name', 60)->unique('uq_provinces_name');
        });

        Schema::create('districts', function (Blueprint $table) {
            $table->comment('Sri Lankan districts. Seeded reference data; partner locations and customers point here instead of repeating names.');
            $table->id();
            $table->foreignId('province_id')->constrained('provinces')->restrictOnDelete();
            $table->string('name', 60)->unique('uq_districts_name');
            $table->string('slug', 60)->unique('uq_districts_slug');
        });

        Schema::create('users', function (Blueprint $table) {
            $table->comment('Login identities for customers and admins. Credentials only; personal details live in the profile tables. Never hard-deleted (anonymized instead).');
            $table->id();
            $table->char('public_id', 26)->unique('uq_users_public_id')->comment('ULID exposed in APIs; the bigint id never leaves the backend');
            $table->string('type', 10)->comment('customer | admin. Immutable after creation.');
            $table->string('email')->unique('uq_users_email')->comment('Stored lowercase; collation is case-insensitive');
            $table->dateTime('email_verified_at')->nullable();
            $table->string('phone', 20)->nullable()->unique('uq_users_phone')->comment('E.164');
            $table->string('password')->comment('argon2id hash');
            $table->string('status', 20)->default('active')->comment('active | suspended | anonymized');
            $table->rememberToken();
            $table->dateTime('last_login_at')->nullable();
            $table->timestamps();

            $table->unique(['id', 'type'], 'uq_users_id_type');
            $table->index(['type', 'status'], 'idx_users_type_status');
        });
        Check::in('users', 'type', ['customer', 'admin']);
        Check::in('users', 'status', ['active', 'suspended', 'anonymized']);

        Schema::create('media_files', function (Blueprint $table) {
            $table->comment('Metadata for uploaded files. The bytes live on a filesystem disk / object storage, never in MySQL.');
            $table->id();
            $table->char('public_id', 26)->unique('uq_media_files_public_id');
            $table->string('disk', 30)->comment('public_media | private_media (see config/filesystems.php)');
            $table->string('path')->comment('Server-generated object key; never a user filename');
            $table->string('original_name')->nullable();
            $table->string('mime_type', 100);
            $table->string('extension', 10);
            $table->unsignedBigInteger('size_bytes');
            $table->char('sha256', 64)->comment('Content hash for de-duplication and integrity checks');
            $table->unsignedInteger('width')->nullable();
            $table->unsignedInteger('height')->nullable();
            $table->string('alt_text')->nullable();
            $table->string('visibility', 10)->default('public')->comment('public | private');
            $table->foreignId('uploaded_by_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->unique(['disk', 'path'], 'uq_media_files_disk_path');
            $table->index('sha256', 'idx_media_files_sha256');
        });
        Check::in('media_files', 'visibility', ['public', 'private']);

        Schema::create('customer_profiles', function (Blueprint $table) {
            $table->comment('Personal details of a customer account. The only place a customer name is stored.');
            $table->unsignedBigInteger('user_id')->primary();
            $table->string('user_type', 10)->default('customer')->comment('Constant "customer"; makes the composite FK reject non-customer users');
            $table->string('first_name', 100);
            $table->string('last_name', 100);
            $table->date('date_of_birth')->nullable();
            $table->string('address_line')->nullable();
            $table->foreignId('district_id')->nullable()->constrained('districts')->restrictOnDelete();
            $table->foreignId('photo_media_file_id')->nullable()->constrained('media_files')->nullOnDelete();
            $table->boolean('marketing_opt_in')->default(false);
            $table->string('consent_version', 20)->nullable();
            $table->dateTime('consented_at')->nullable();
            $table->timestamps();

            $table->foreign(['user_id', 'user_type'], 'customer_profiles_user_fk')
                ->references(['id', 'type'])->on('users')->restrictOnDelete()->restrictOnUpdate();
            $table->index(['last_name', 'first_name'], 'idx_customer_profiles_name');
        });
        Check::add('customer_profiles', 'user_type', "`user_type` = 'customer'");

        Schema::create('admin_profiles', function (Blueprint $table) {
            $table->comment('Staff details and MFA material of an admin account.');
            $table->unsignedBigInteger('user_id')->primary();
            $table->string('user_type', 10)->default('admin')->comment('Constant "admin"; makes the composite FK reject non-admin users');
            $table->string('display_name', 150);
            $table->string('job_title', 100)->nullable();
            $table->string('phone', 20)->nullable();
            $table->text('mfa_secret')->nullable()->comment('Encrypted (Crypt)');
            $table->text('mfa_recovery_codes')->nullable()->comment('Encrypted (Crypt)');
            $table->dateTime('mfa_confirmed_at')->nullable();
            $table->timestamps();

            $table->foreign(['user_id', 'user_type'], 'admin_profiles_user_fk')
                ->references(['id', 'type'])->on('users')->restrictOnDelete()->restrictOnUpdate();
        });
        Check::add('admin_profiles', 'user_type', "`user_type` = 'admin'");
    }

    public function down(): void
    {
        Schema::dropIfExists('admin_profiles');
        Schema::dropIfExists('customer_profiles');
        Schema::dropIfExists('media_files');
        Schema::dropIfExists('users');
        Schema::dropIfExists('districts');
        Schema::dropIfExists('provinces');
    }
};
