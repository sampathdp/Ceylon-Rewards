<?php

declare(strict_types=1);

namespace App\Modules\Organizations\Http\Controllers\Admin;

use App\Modules\Access\Enums\Ability;
use App\Modules\Audit\Services\AuditLogger;
use App\Modules\Identity\Models\User;
use App\Modules\Organizations\Models\Organization;
use App\Modules\Organizations\Models\OrganizationEmployeeImport;
use App\Modules\Organizations\Models\OrganizationEmployeeImportRow;
use App\Modules\Organizations\Services\OrganizationAccess;
use App\Shared\Http\Problems\ProblemException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/** CSV employee import: preview, then commit pending employee evidence. Never creates accounts or memberships. */
final class EmployeeImportController
{
    public function __construct(private readonly OrganizationAccess $access) {}

    public function index(Request $request, Organization $organization): JsonResponse
    {
        $this->authorize($request, $organization);
        $imports = OrganizationEmployeeImport::query()->where('organization_id', $organization->id)->orderByDesc('id')->paginate(25);

        return response()->json(['data' => $imports->getCollection()->map(self::view(...)), 'meta' => ['total' => $imports->total()]]);
    }

    public function show(Request $request, Organization $organization, string $import): JsonResponse
    {
        $this->authorize($request, $organization);

        return response()->json(['data' => $this->detail($this->find($organization, $import))]);
    }

    public function preview(Request $request, Organization $organization, AuditLogger $audit): JsonResponse
    {
        $actor = $this->authorize($request, $organization);
        $request->validate(['file' => ['required', 'file', 'mimes:csv,txt', 'max:1024']]);
        if (! in_array('employee_number', $organization->settings()->firstOrFail()->eligibilityKeys(), true)) {
            throw ProblemException::conflict('not_employee_organization', 'This organization has no employee eligibility field.');
        }
        $stream = fopen($request->file('file')->getRealPath(), 'rb');
        if ($stream === false) {
            throw ValidationException::withMessages(['file' => 'The CSV file could not be read.']);
        }
        try {
            $header = fgetcsv($stream, 4096, ',', '"', '');
            if ($header !== ['email', 'employee_number']) {
                throw ValidationException::withMessages(['file' => 'Use the CSV header: email,employee_number']);
            }
            $rows = [];
            $seen = [];
            while (($values = fgetcsv($stream, 4096, ',', '"', '')) !== false) {
                if (count($rows) >= 1000) {
                    throw ValidationException::withMessages(['file' => 'A CSV import is limited to 1000 employee rows.']);
                }
                $email = isset($values[0]) ? mb_strtolower(trim((string) $values[0])) : '';
                $number = isset($values[1]) ? trim((string) $values[1]) : '';
                $status = 'valid';
                $error = null;
                if (count($values) !== 2 || filter_var($email, FILTER_VALIDATE_EMAIL) === false || ! preg_match('/^[A-Za-z0-9_-]{1,80}$/', $number)) {
                    $status = 'failed';
                    $error = 'invalid_row';
                } elseif (isset($seen[$email]) || isset($seen['number:'.$number])) {
                    $status = 'skipped';
                    $error = 'duplicate_in_file';
                } else {
                    $seen[$email] = true;
                    $seen['number:'.$number] = true;
                    $customer = User::query()->customers()->where('email', $email)->first();
                    if ($customer === null || (int) $customer->customerProfile?->organization_id !== $organization->id) {
                        $status = 'failed';
                        $error = 'account_unavailable';
                    } elseif (DB::table('organization_employee_records')->where('organization_id', $organization->id)
                        ->where('employee_number', $number)->exists()) {
                        $status = 'skipped';
                        $error = 'employee_number_exists';
                    }
                }
                $rows[] = ['row_number' => count($rows) + 2, 'email' => $email, 'employee_number' => $number, 'status' => $status, 'error_code' => $error];
            }
        } finally {
            fclose($stream);
        }
        $import = DB::transaction(function () use ($organization, $actor, $rows, $audit): OrganizationEmployeeImport {
            $import = OrganizationEmployeeImport::query()->create([
                'organization_id' => $organization->id, 'uploaded_by_user_id' => $actor->id,
                'failed_count' => count(array_filter($rows, static fn ($r): bool => $r['status'] === 'failed')),
                'skipped_count' => count(array_filter($rows, static fn ($r): bool => $r['status'] === 'skipped')),
            ]);
            foreach ($rows as $row) {
                $state = $row['status'];
                unset($row['status']);
                $importRow = new OrganizationEmployeeImportRow(['programme_import_id' => $import->id, ...$row]);
                $importRow->forceFill(['status' => $state])->save();
            }
            $audit->record('organization_import.previewed', $organization, null, ['import' => $import->public_id, 'rows' => count($rows)], $actor);

            return $import;
        });

        return response()->json(['data' => $this->detail($import->fresh())]);
    }

    public function commit(Request $request, Organization $organization, string $import, AuditLogger $audit): JsonResponse
    {
        $actor = $this->authorize($request, $organization);
        $model = $this->find($organization, $import);
        DB::transaction(function () use ($organization, $model, $actor, $audit): void {
            $import = OrganizationEmployeeImport::query()->whereKey($model->id)->lockForUpdate()->firstOrFail();
            if ($import->status !== 'preview') {
                throw ProblemException::conflict('import_already_committed', 'This import was already committed.');
            }
            foreach ($import->rows()->where('status', 'valid')->orderBy('id')->get() as $row) {
                $customer = User::query()->customers()->where('email', $row->email)->first();
                if ($customer === null || (int) $customer->customerProfile?->organization_id !== $organization->id) {
                    $row->fill(['error_code' => 'account_changed'])->forceFill(['status' => 'failed'])->save();
                    $import->failed_count++;

                    continue;
                }
                $inserted = DB::table('organization_employee_records')->insertOrIgnore([
                    'organization_id' => $organization->id, 'customer_id' => $customer->id,
                    'employee_number' => $row->employee_number, 'status' => 'pending',
                    'created_at' => now(), 'updated_at' => now(),
                ]);
                if ($inserted === 0) {
                    $row->fill(['error_code' => 'employee_number_exists'])->forceFill(['status' => 'skipped'])->save();
                    $import->skipped_count++;
                } else {
                    $row->forceFill(['status' => 'imported'])->save();
                    $import->success_count++;
                }
            }
            $import->forceFill(['status' => 'committed'])->save();
            $audit->record('organization_import.committed', $organization, null, [
                'import' => $import->public_id, 'success' => $import->success_count,
                'skipped' => $import->skipped_count, 'failed' => $import->failed_count,
            ], $actor);
        });

        return response()->json(['data' => $this->detail($model->fresh())]);
    }

    private function authorize(Request $request, Organization $organization): User
    {
        /** @var User $actor */
        $actor = $request->user();
        $this->access->require($actor, $organization, Ability::EmployeeImportsManage);

        return $actor;
    }

    private function find(Organization $organization, string $import): OrganizationEmployeeImport
    {
        return OrganizationEmployeeImport::query()->where('organization_id', $organization->id)->where('public_id', $import)->firstOrFail();
    }

    /** @return array<string, mixed> */
    private function detail(OrganizationEmployeeImport $import): array
    {
        return [...self::view($import), 'rows' => $import->rows()->orderBy('row_number')->get()
            ->map(static fn (OrganizationEmployeeImportRow $row): array => [
                'row' => $row->row_number, 'email' => $row->email, 'employee_number' => $row->employee_number,
                'status' => $row->status, 'error_code' => $row->error_code,
            ])->all()];
    }

    /** @return array<string, mixed> */
    private static function view(OrganizationEmployeeImport $import): array
    {
        return [
            'id' => $import->public_id, 'status' => $import->status,
            'success_count' => $import->success_count, 'skipped_count' => $import->skipped_count,
            'failed_count' => $import->failed_count, 'created_at' => $import->created_at->toIso8601ZuluString(),
        ];
    }
}
