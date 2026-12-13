<?php

declare(strict_types=1);

namespace App\Modules\Corporate\Http\Controllers;

use App\Modules\Access\Enums\Ability;
use App\Modules\Audit\Services\AuditLogger;
use App\Modules\Corporate\Models\MembershipProgramme;
use App\Modules\Corporate\Models\ProgrammeImport;
use App\Modules\Corporate\Models\ProgrammeImportRow;
use App\Modules\Corporate\Services\ProgrammeAccess;
use App\Modules\Identity\Models\User;
use App\Shared\Http\Problems\ProblemException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

final class EmployeeImportController
{
    public function index(Request $request, MembershipProgramme $programme, ProgrammeAccess $access): JsonResponse
    {
        /** @var User $actor */
        $actor = $request->user();
        $access->require($actor, $programme, Ability::EmployeeImportsManage);
        $imports = ProgrammeImport::query()->where('membership_programme_id', $programme->id)->orderByDesc('id')->paginate(25);

        return response()->json(['data' => $imports->getCollection()->map(self::view(...)), 'meta' => ['total' => $imports->total()]]);
    }

    public function show(Request $request, MembershipProgramme $programme, ProgrammeImport $import, ProgrammeAccess $access): JsonResponse
    {
        /** @var User $actor */
        $actor = $request->user();
        $access->require($actor, $programme, Ability::EmployeeImportsManage);
        abort_unless($import->membership_programme_id === $programme->id, 404);

        return response()->json(['data' => [...self::view($import), 'rows' => $import->rows()->orderBy('row_number')->get()
            ->map(static fn (ProgrammeImportRow $row): array => [
                'row' => $row->row_number, 'email' => $row->email, 'employee_number' => $row->employee_number,
                'status' => $row->status, 'error_code' => $row->error_code,
            ])->all()]]);
    }

    public function preview(Request $request, MembershipProgramme $programme, ProgrammeAccess $access, AuditLogger $audit): JsonResponse
    {
        /** @var User $actor */
        $actor = $request->user();
        $access->require($actor, $programme, Ability::EmployeeImportsManage);
        $request->validate(['file' => ['required', 'file', 'mimes:csv,txt', 'max:1024']]);
        if (! collect($programme->eligibility_fields ?? [])->contains(fn ($f): bool => $f['key'] === 'employee_number')) {
            throw ProblemException::conflict('not_employee_programme', 'This programme has no employee eligibility field.');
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
                $email = isset($values[0]) ? mb_strtolower(trim($values[0])) : '';
                $number = isset($values[1]) ? trim($values[1]) : '';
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
                    if ($customer === null) {
                        $status = 'failed';
                        $error = 'account_unavailable';
                    } elseif ($customer->customerProfile?->membership_programme_id !== $programme->id) {
                        $status = 'failed';
                        $error = 'account_unavailable';
                    } elseif (DB::table('programme_employee_records')->where('membership_programme_id', $programme->id)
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
        $import = DB::transaction(function () use ($programme, $actor, $rows, $audit): ProgrammeImport {
            $import = ProgrammeImport::query()->create([
                'membership_programme_id' => $programme->id, 'uploaded_by_user_id' => $actor->id,
                'failed_count' => count(array_filter($rows, static fn ($r): bool => $r['status'] === 'failed')),
                'skipped_count' => count(array_filter($rows, static fn ($r): bool => $r['status'] === 'skipped')),
            ]);
            foreach ($rows as $row) {
                $state = $row['status'];
                unset($row['status']);
                $importRow = new ProgrammeImportRow(['programme_import_id' => $import->id, ...$row]);
                $importRow->forceFill(['status' => $state])->save();
            }
            $audit->record('programme_import.previewed', $import, null, ['rows' => count($rows)], $actor);

            return $import;
        });

        return $this->show($request, $programme, $import, $access);
    }

    public function commit(Request $request, MembershipProgramme $programme, ProgrammeImport $import, ProgrammeAccess $access, AuditLogger $audit): JsonResponse
    {
        /** @var User $actor */
        $actor = $request->user();
        $access->require($actor, $programme, Ability::EmployeeImportsManage);
        abort_unless($import->membership_programme_id === $programme->id, 404);
        DB::transaction(function () use ($programme, $import, $actor, $audit): void {
            $import = ProgrammeImport::query()->whereKey($import->id)->lockForUpdate()->firstOrFail();
            if ($import->status !== 'preview') {
                throw ProblemException::conflict('import_already_committed', 'This import was already committed.');
            }
            foreach ($import->rows()->where('status', 'valid')->orderBy('id')->get() as $row) {
                $customer = User::query()->customers()->where('email', $row->email)->first();
                if ($customer === null || $customer->customerProfile?->membership_programme_id !== $programme->id) {
                    $row->fill(['error_code' => 'account_changed'])->forceFill(['status' => 'failed'])->save();
                    $import->failed_count++;

                    continue;
                }
                $inserted = DB::table('programme_employee_records')->insertOrIgnore([
                    'membership_programme_id' => $programme->id, 'customer_id' => $customer->id,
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
            $import->status = 'committed';
            $import->save();
            $audit->record('programme_import.committed', $import, null, [
                'success' => $import->success_count, 'skipped' => $import->skipped_count, 'failed' => $import->failed_count,
            ], $actor);
        });

        return $this->show($request, $programme, $import->fresh(), $access);
    }

    /** @return array<string, mixed> */
    private static function view(ProgrammeImport $import): array
    {
        return [
            'id' => $import->public_id, 'status' => $import->status,
            'success_count' => $import->success_count, 'skipped_count' => $import->skipped_count,
            'failed_count' => $import->failed_count, 'created_at' => $import->created_at->toIso8601ZuluString(),
        ];
    }
}
