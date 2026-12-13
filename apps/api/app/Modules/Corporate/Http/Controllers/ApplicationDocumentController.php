<?php

declare(strict_types=1);

namespace App\Modules\Corporate\Http\Controllers;

use App\Modules\Access\Enums\Ability;
use App\Modules\Audit\Services\AuditLogger;
use App\Modules\Corporate\Models\ApplicationDocument;
use App\Modules\Corporate\Models\ApplicationEvent;
use App\Modules\Corporate\Models\MembershipApplication;
use App\Modules\Identity\Models\User;
use App\Modules\Media\Enums\MediaVisibility;
use App\Modules\Media\Models\MediaFile;
use App\Modules\Organizations\Models\OrganizationMembershipSettings;
use App\Modules\Organizations\Services\OrganizationAccess;
use App\Shared\Http\Problems\ProblemException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpFoundation\StreamedResponse;
use Throwable;

final class ApplicationDocumentController
{
    public function upload(Request $request, MembershipApplication $application, AuditLogger $audit): JsonResponse
    {
        /** @var User $customer */
        $customer = $request->user();
        abort_unless($application->customer_id === $customer->id, 404);
        if (! in_array($application->status, ['submitted', 'additional_information_required'], true)) {
            throw ProblemException::conflict('document_upload_closed', 'Documents cannot be changed at this stage.');
        }
        $data = $request->validate([
            'kind' => ['required', 'string', 'max:40'],
            'file' => ['required', 'file', 'mimes:pdf,jpg,jpeg,png', 'max:5120'],
            'replaces' => ['nullable', 'string', 'size:26'],
        ]);
        $settings = OrganizationMembershipSettings::query()->where('organization_id', $application->organization_id)->first();
        $allowed = false;
        foreach ($settings->eligibility_fields ?? [] as $field) {
            $allowed = $allowed || ($field['type'] === 'document' && $field['key'] === $data['kind']);
        }
        if (! $allowed) {
            throw ValidationException::withMessages(['kind' => 'This document type is not configured for the organization.']);
        }
        $old = isset($data['replaces']) ? ApplicationDocument::query()->where('public_id', $data['replaces'])
            ->where('membership_application_id', $application->id)->firstOrFail() : null;
        if ($old !== null && ($old->kind !== $data['kind'] || ! in_array($old->status, ['rejected', 'accepted'], true))) {
            throw ProblemException::conflict('document_not_replaceable', 'This document cannot be replaced.');
        }
        $file = $request->file('file');
        $path = 'applications/'.$application->public_id.'/'.Str::ulid().'.'.$file->extension();
        Storage::disk('private_media')->putFileAs(dirname($path), $file, basename($path));
        try {
            $document = DB::transaction(function () use ($application, $customer, $data, $file, $path, $old, $audit): ApplicationDocument {
                $media = MediaFile::query()->create([
                    'disk' => 'private_media', 'path' => $path, 'original_name' => null,
                    'mime_type' => $file->getMimeType(), 'extension' => $file->extension(),
                    'size_bytes' => $file->getSize(), 'sha256' => hash_file('sha256', $file->getRealPath()),
                    'visibility' => MediaVisibility::Private, 'uploaded_by_user_id' => $customer->id,
                ]);
                if ($old !== null) {
                    $old->forceFill(['status' => 'replaced'])->save();
                }
                $document = ApplicationDocument::query()->create([
                    'membership_application_id' => $application->id, 'media_file_id' => $media->id,
                    'kind' => $data['kind'], 'replaces_document_id' => $old?->id,
                ]);
                ApplicationEvent::query()->create([
                    'membership_application_id' => $application->id, 'event' => 'document_uploaded',
                    'actor_user_id' => $customer->id,
                ]);
                $audit->record('membership_application.document_uploaded', $application, null, ['kind' => $data['kind']], $customer);

                return $document;
            });
        } catch (Throwable $e) {
            Storage::disk('private_media')->delete($path);
            throw $e;
        }

        return response()->json(['data' => ['id' => $document->public_id, 'kind' => $document->kind, 'status' => $document->status]], 201);
    }

    public function download(Request $request, MembershipApplication $application, ApplicationDocument $document, OrganizationAccess $access): StreamedResponse
    {
        abort_unless($document->membership_application_id === $application->id, 404);
        /** @var User $actor */
        $actor = $request->user();
        if ($actor->isAdmin()) {
            $access->require($actor, $application->organization_id, Ability::ApplicationsView);
        } else {
            abort_unless($application->customer_id === $actor->id, 404);
        }
        $media = $document->media;
        abort_unless($media?->visibility === MediaVisibility::Private && $media->disk === 'private_media', 404);

        return Storage::disk('private_media')->download($media->path, 'application-document.'.$media->extension, [
            'Cache-Control' => 'private, no-store', 'X-Content-Type-Options' => 'nosniff',
        ]);
    }

    public function review(Request $request, MembershipApplication $application, ApplicationDocument $document, OrganizationAccess $access, AuditLogger $audit): JsonResponse
    {
        /** @var User $actor */
        $actor = $request->user();
        $access->require($actor, $application->organization_id, Ability::EligibilityVerify);
        abort_unless($document->membership_application_id === $application->id, 404);
        $data = $request->validate([
            'status' => ['required', Rule::in(['accepted', 'rejected'])],
            'note' => ['required_if:status,rejected', 'nullable', 'string', 'max:500'],
        ]);
        DB::transaction(function () use ($document, $application, $actor, $data, $audit): void {
            $document = ApplicationDocument::query()->whereKey($document->id)->lockForUpdate()->firstOrFail();
            if ($document->status !== 'pending') {
                throw ProblemException::conflict('document_already_reviewed', 'This document has already been reviewed.');
            }
            $document->forceFill([
                'status' => $data['status'], 'review_note' => $data['note'] ?? null,
                'reviewed_by_user_id' => $actor->id, 'reviewed_at' => now(),
            ])->save();
            ApplicationEvent::query()->create([
                'membership_application_id' => $application->id, 'event' => 'document_'.$data['status'],
                'note' => $data['note'] ?? null, 'actor_user_id' => $actor->id,
            ]);
            $audit->record('membership_application.document_'.$data['status'], $application, null, ['kind' => $document->kind], $actor);
        });

        return response()->json(['data' => ['id' => $document->public_id, 'status' => $document->fresh()->status]]);
    }
}
