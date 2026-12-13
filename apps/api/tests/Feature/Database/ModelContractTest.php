<?php

declare(strict_types=1);

namespace Tests\Feature\Database;

use App\Shared\Models\Concerns\AppendOnly;
use App\Shared\Models\Concerns\HasPublicId;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Schema;
use ReflectionClass;
use Tests\TestCase;

/**
 * Mass-assignment and mapping contract for every Eloquent model, so that a column
 * rename or a careless `$guarded = []` is caught immediately.
 */
class ModelContractTest extends TestCase
{
    use RefreshDatabase;

    /** @return list<class-string<Model>> */
    private function models(): array
    {
        $classes = [];
        foreach (glob(app_path('Modules/*/Models/*.php')) ?: [] as $file) {
            $class = 'App\\Modules\\'.basename(dirname($file, 2)).'\\Models\\'.basename($file, '.php');
            if (is_subclass_of($class, Model::class)) {
                $classes[] = $class;
            }
        }

        return $classes;
    }

    public function test_there_is_a_model_for_every_domain_table(): void
    {
        $tables = array_map(fn (string $class) => (new $class)->getTable(), $this->models());

        $this->assertCount(53, $tables);
        foreach ($tables as $table) {
            $this->assertTrue(Schema::hasTable($table), "{$table} does not exist");
        }
        $this->assertSame(count($tables), count(array_unique($tables)), 'two models share a table');
    }

    public function test_fillable_is_explicit_and_only_names_real_columns(): void
    {
        foreach ($this->models() as $class) {
            $model = new $class;
            $columns = Schema::getColumnListing($model->getTable());

            $this->assertNotSame([], $model->getFillable(), "{$class} must declare \$fillable explicitly");
            $this->assertNotSame([], $model->getGuarded(), "{$class} must not unguard everything");
            $this->assertSame([], array_values(array_diff($model->getFillable(), $columns)), "{$class} fillable names unknown columns");
        }
    }

    public function test_security_sensitive_columns_are_never_mass_assignable(): void
    {
        $forbidden = ['id', 'public_id', 'status', 'password', 'remember_token', 'credential_hash', 'created_at', 'updated_at', 'deleted_at', 'user_type', 'mfa_secret', 'mfa_recovery_codes', 'is_system'];
        $allowedExceptions = [
            // Written only by the actions that own them (card issuing, registration, role seeding).
            'App\\Modules\\Cards\\Models\\MembershipCard' => ['credential_hash'],
            'App\\Modules\\Identity\\Models\\User' => ['password'], // always hashed via the `hashed` cast
            'App\\Modules\\Access\\Models\\Role' => ['is_system'],
        ];

        foreach ($this->models() as $class) {
            $exceptions = $allowedExceptions[$class] ?? [];
            $risky = array_values(array_diff(array_intersect((new $class)->getFillable(), $forbidden), $exceptions));

            $this->assertSame([], $risky, "{$class} exposes sensitive columns to mass assignment");
        }
    }

    public function test_public_id_models_use_the_trait_and_route_by_public_id(): void
    {
        foreach ($this->models() as $class) {
            $model = new $class;
            $hasColumn = Schema::hasColumn($model->getTable(), 'public_id');
            $usesTrait = in_array(HasPublicId::class, class_uses_recursive($class), true);

            $this->assertSame($hasColumn, $usesTrait, "{$class}: public_id column and HasPublicId trait must go together");
            if ($hasColumn) {
                $this->assertSame('public_id', $model->getRouteKeyName());
            }
        }
    }

    public function test_append_only_models_match_append_only_tables(): void
    {
        $appendOnly = [
            'MembershipStatusHistory', 'MembershipRenewal', 'MembershipCardEvent', 'PartnerAgreementEvent',
            'VerificationLog', 'AuditLog', 'AuthenticationEvent', 'ApplicationEvent',
        ];

        foreach ($this->models() as $class) {
            $short = (new ReflectionClass($class))->getShortName();
            $isAppendOnly = in_array(AppendOnly::class, class_uses_recursive($class), true);

            $this->assertSame(in_array($short, $appendOnly, true), $isAppendOnly, "{$short} append-only mismatch");
            if ($isAppendOnly) {
                $this->assertFalse(Schema::hasColumn((new $class)->getTable(), 'updated_at'), "{$short} table must not have updated_at");
            }
        }
    }
}
