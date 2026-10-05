<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Role-based authorization for admins (ADR-0006). Code checks permission names,
 * never role names. Customers have no roles: user_roles references
 * admin_profiles, so only admin accounts can be assigned one.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('roles', function (Blueprint $table) {
            $table->comment('Named bundles of permissions (super_admin, admin, content_manager, ...).');
            $table->id();
            $table->string('name', 50)->unique('uq_roles_name')->comment('Stable machine key');
            $table->string('label', 100);
            $table->string('description')->nullable();
            $table->boolean('is_system')->default(false)->comment('System roles cannot be deleted or renamed');
            $table->timestamps();
        });

        Schema::create('permissions', function (Blueprint $table) {
            $table->comment('Atomic capabilities, named <resource>.<action>. Seeded; checked by code.');
            $table->id();
            $table->string('name', 80)->unique('uq_permissions_name');
            $table->string('group', 50)->comment('Resource group, for the role editor UI');
            $table->string('description')->nullable();
            $table->timestamps();

        });

        Schema::create('role_permissions', function (Blueprint $table) {
            $table->comment('Which permissions a role grants. Pure link table: removed with either side.');
            $table->foreignId('role_id')->constrained('roles')->cascadeOnDelete();
            $table->foreignId('permission_id')->constrained('permissions')->cascadeOnDelete();

            $table->primary(['role_id', 'permission_id']);
        });

        Schema::create('user_roles', function (Blueprint $table) {
            $table->comment('Role assignments. Only admin accounts (via admin_profiles). A role in use cannot be deleted.');
            $table->foreignId('user_id')->constrained('admin_profiles', 'user_id')->restrictOnDelete();
            $table->foreignId('role_id')->constrained('roles')->restrictOnDelete();
            $table->foreignId('assigned_by_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->dateTime('assigned_at')->useCurrent();

            $table->primary(['user_id', 'role_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('user_roles');
        Schema::dropIfExists('role_permissions');
        Schema::dropIfExists('permissions');
        Schema::dropIfExists('roles');
    }
};
