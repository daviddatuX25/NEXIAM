<?php

declare(strict_types=1);

namespace App\Admission\Actions;

use App\Models\Admission\AdmissionAttempt;
use App\Models\Foundation\AcademicCycle;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;

final class PurgeTestApplicant
{
    /**
     * Preview what would be purged for a reference code, numeric attempt ID, or email.
     *
     * @return array{
     *   matched: bool,
     *   attempts: list<array<string, mixed>>,
     *   counts: array<string, int>,
     *   storage_paths: list<string>
     * }
     */
    public function preview(string $target, ?string $cycleCode = null): array
    {
        $attempts = $this->resolveAttempts($target, $cycleCode);

        if ($attempts === []) {
            return [
                'matched' => false,
                'attempts' => [],
                'counts' => [],
                'storage_paths' => [],
            ];
        }

        $scope = $this->collectScope($attempts);

        return [
            'matched' => true,
            'attempts' => array_map(static fn (AdmissionAttempt $attempt): array => [
                'id' => (int) $attempt->id,
                'reference_code' => (string) $attempt->reference_code,
                'cycle' => (string) ($attempt->academicCycle?->code ?? '—'),
                'status' => (string) $attempt->status,
                'name' => trim((string) ($attempt->identity?->fullName() ?? 'Applicant')),
                'email' => (string) ($attempt->contact_email ?: ($attempt->identity?->email ?? '—')),
            ], $attempts),
            'counts' => $this->countScopeRows($scope),
            'storage_paths' => $scope['storage_paths'],
        ];
    }

    /**
     * Permanently purge matched applicant attempts, dependent child records, matching audit trails,
     * notification deliveries, orphaned applicant-only accounts, and stored private files.
     *
     * @return array{
     *   matched: bool,
     *   attempts: list<array<string, mixed>>,
     *   deleted: array<string, int>,
     *   files_removed: int
     * }
     */
    public function purge(string $target, ?string $cycleCode = null): array
    {
        $attempts = $this->resolveAttempts($target, $cycleCode);

        if ($attempts === []) {
            return [
                'matched' => false,
                'attempts' => [],
                'deleted' => [],
                'files_removed' => 0,
            ];
        }

        $attemptSummaries = array_map(static fn (AdmissionAttempt $attempt): array => [
            'id' => (int) $attempt->id,
            'reference_code' => (string) $attempt->reference_code,
            'cycle' => (string) ($attempt->academicCycle?->code ?? '—'),
            'status' => (string) $attempt->status,
            'name' => trim((string) ($attempt->identity?->fullName() ?? 'Applicant')),
            'email' => (string) ($attempt->contact_email ?: ($attempt->identity?->email ?? '—')),
        ], $attempts);

        $scope = $this->collectScope($attempts);
        $deleted = [];

        DB::transaction(function () use ($scope, &$deleted): void {
            $attemptIds = $scope['attempt_ids'];
            $identityIds = $scope['identity_ids'];
            $examAssignmentIds = $scope['exam_assignment_ids'];
            $consultationAssignmentIds = $scope['consultation_assignment_ids'];
            $resultDocumentIds = $scope['result_document_ids'];
            $inquiryIds = $scope['inquiry_ids'];
            $recordThreadIds = $scope['record_thread_ids'];
            $coordinationConversationIds = $scope['coordination_conversation_ids'];
            $requirementSetIds = $scope['requirement_set_ids'];
            $correctionRequestIds = $scope['correction_request_ids'];
            $submissionRevisionIds = $scope['submission_revision_ids'];
            $managedAssetIds = $scope['managed_asset_ids'];
            $draftIds = $scope['draft_ids'];
            $deliveryIds = $scope['delivery_ids'];
            $auditEventIds = $scope['audit_event_ids'];

            // 1. Notifications & audit logs
            $this->recordDelete($deleted, 'notification_delivery_attempt_artifacts', function () use ($deliveryIds): int {
                if ($deliveryIds === [] || ! Schema::hasTable('notification_delivery_attempt_artifacts')) {
                    return 0;
                }

                return DB::table('notification_delivery_attempt_artifacts')->whereIn('delivery_id', $deliveryIds)->delete();
            });
            $this->recordDelete($deleted, 'notification_deliveries', function () use ($deliveryIds): int {
                if ($deliveryIds === [] || ! Schema::hasTable('notification_deliveries')) {
                    return 0;
                }

                return DB::table('notification_deliveries')->whereIn('id', $deliveryIds)->delete();
            });
            $this->recordDelete($deleted, 'audit_event_scope_associations', function () use ($auditEventIds): int {
                if ($auditEventIds === [] || ! Schema::hasTable('audit_event_scope_associations')) {
                    return 0;
                }

                return DB::table('audit_event_scope_associations')->whereIn('audit_event_id', $auditEventIds)->delete();
            });
            $this->recordDelete($deleted, 'audit_events', function () use ($auditEventIds): int {
                if ($auditEventIds === [] || ! Schema::hasTable('audit_events')) {
                    return 0;
                }

                return DB::table('audit_events')->whereIn('id', $auditEventIds)->delete();
            });

            // 2. Office coordination, record threads, & applicant office inquiries
            $this->recordDelete($deleted, 'office_coordination_reads', fn (): int => $this->deleteWhereIn('office_coordination_reads', 'conversation_id', $coordinationConversationIds));
            $this->recordDelete($deleted, 'office_coordination_messages', fn (): int => $this->deleteWhereIn('office_coordination_messages', 'conversation_id', $coordinationConversationIds));
            $this->recordDelete($deleted, 'office_coordination_command_receipts', fn (): int => $this->deleteWhereIn('office_coordination_command_receipts', 'conversation_id', $coordinationConversationIds));
            $this->recordDelete($deleted, 'office_coordination_conversations', fn (): int => $this->deleteWhereIn('office_coordination_conversations', 'id', $coordinationConversationIds));

            $this->recordDelete($deleted, 'record_thread_reads', fn (): int => $this->deleteWhereIn('record_thread_reads', 'record_thread_id', $recordThreadIds));
            $this->recordDelete($deleted, 'record_thread_messages', fn (): int => $this->deleteWhereIn('record_thread_messages', 'record_thread_id', $recordThreadIds));
            $this->recordDelete($deleted, 'record_threads', fn (): int => $this->deleteWhereIn('record_threads', 'id', $recordThreadIds));

            $this->recordDelete($deleted, 'applicant_office_inquiry_reads', fn (): int => $this->deleteWhereIn('applicant_office_inquiry_reads', 'applicant_office_inquiry_id', $inquiryIds));
            $this->recordDelete($deleted, 'applicant_office_inquiry_messages', fn (): int => $this->deleteWhereIn('applicant_office_inquiry_messages', 'applicant_office_inquiry_id', $inquiryIds));
            $this->recordDelete($deleted, 'applicant_office_inquiries', fn (): int => $this->deleteWhereIn('applicant_office_inquiries', 'id', $inquiryIds));

            // 3. Consultation, CMI, and result documents/prints
            $this->recordDelete($deleted, 'cmi_applicant_preparation_commands', function () use ($attemptIds): int {
                if (! Schema::hasTable('cmi_applicant_preparation_commands')) {
                    return 0;
                }

                $count = DB::table('cmi_applicant_preparation_commands')->whereIn('admission_attempt_id', $attemptIds)->delete();
                if (Schema::hasTable('cmi_applicant_preparations')) {
                    $prepIds = DB::table('cmi_applicant_preparations')->whereIn('admission_attempt_id', $attemptIds)->pluck('id')->all();
                    if ($prepIds !== [] && Schema::hasColumn('cmi_applicant_preparation_commands', 'preparation_id')) {
                        $count += DB::table('cmi_applicant_preparation_commands')->whereIn('preparation_id', $prepIds)->delete();
                    }
                }

                return $count;
            });
            $this->recordDelete($deleted, 'cmi_applicant_preparations', fn (): int => $this->deleteWhereIn('cmi_applicant_preparations', 'admission_attempt_id', $attemptIds));
            $this->recordDelete($deleted, 'cmi_pair_works', fn (): int => $this->deleteWhereIn('cmi_pair_works', 'admission_attempt_id', $attemptIds));

            $this->recordDelete($deleted, 'consultation_encounters', function () use ($attemptIds, $consultationAssignmentIds, $resultDocumentIds): int {
                if (! Schema::hasTable('consultation_encounters')) {
                    return 0;
                }

                return DB::table('consultation_encounters')
                    ->whereIn('admission_attempt_id', $attemptIds)
                    ->when($consultationAssignmentIds !== [], fn ($q) => $q->orWhereIn('consultation_assignment_id', $consultationAssignmentIds))
                    ->when($resultDocumentIds !== [], fn ($q) => $q->orWhereIn('result_document_id', $resultDocumentIds))
                    ->delete();
            });
            $this->recordDelete($deleted, 'consultation_assignments', fn (): int => $this->deleteWhereIn('consultation_assignments', 'admission_attempt_id', $attemptIds));
            $this->recordDelete($deleted, 'consultation_decisions', fn (): int => $this->deleteWhereIn('consultation_decisions', 'admission_attempt_id', $attemptIds));

            $this->recordDelete($deleted, 'result_document_print_receipts', fn (): int => $this->deleteWhereIn('result_document_print_receipts', 'admission_attempt_id', $attemptIds));
            $this->recordDelete($deleted, 'print_job_items', fn (): int => $this->deleteWhereIn('print_job_items', 'admission_attempt_id', $attemptIds));
            $this->recordDelete($deleted, 'result_releases', fn (): int => $this->deleteWhereIn('result_releases', 'admission_attempt_id', $attemptIds));
            $this->recordDelete($deleted, 'result_documents', fn (): int => $this->deleteWhereIn('result_documents', 'admission_attempt_id', $attemptIds));

            // 4. Examination, attendance, assessment & OMR bindings
            $this->recordDelete($deleted, 'score_record_revisions', fn (): int => $this->deleteWhereIn('score_record_revisions', 'admission_attempt_id', $attemptIds));
            $this->recordDelete($deleted, 'score_records', fn (): int => $this->deleteWhereIn('score_records', 'admission_attempt_id', $attemptIds));

            if (Schema::hasTable('omr_pending_captures') && Schema::hasColumn('omr_pending_captures', 'admission_attempt_id')) {
                DB::table('omr_pending_captures')
                    ->whereIn('admission_attempt_id', $attemptIds)
                    ->update(['admission_attempt_id' => null]);
            }
            $this->recordDelete($deleted, 'omr_capture_sheets', fn (): int => $this->deleteWhereIn('omr_capture_sheets', 'admission_attempt_id', $attemptIds));

            $this->recordDelete($deleted, 'assessment_raw_result_revisions', function () use ($attemptIds): int {
                if (! Schema::hasTable('assessment_raw_result_revisions') || ! Schema::hasColumn('assessment_raw_result_revisions', 'admission_attempt_id')) {
                    return 0;
                }

                return DB::table('assessment_raw_result_revisions')->whereIn('admission_attempt_id', $attemptIds)->delete();
            });
            $this->recordDelete($deleted, 'assessment_administrations', function () use ($attemptIds, $examAssignmentIds): int {
                if (! Schema::hasTable('assessment_administrations')) {
                    return 0;
                }

                return DB::table('assessment_administrations')
                    ->whereIn('admission_attempt_id', $attemptIds)
                    ->when($examAssignmentIds !== [], fn ($q) => $q->orWhereIn('exam_assignment_id', $examAssignmentIds))
                    ->delete();
            });

            $this->recordDelete($deleted, 'exam_submission_records', fn (): int => $this->deleteWhereIn('exam_submission_records', 'exam_assignment_id', $examAssignmentIds));
            $this->recordDelete($deleted, 'exam_attendance_records', fn (): int => $this->deleteWhereIn('exam_attendance_records', 'exam_assignment_id', $examAssignmentIds));
            $this->recordDelete($deleted, 'exam_assignment_logistics_seat_allocations', fn (): int => $this->deleteWhereIn('exam_assignment_logistics_seat_allocations', 'exam_assignment_id', $examAssignmentIds));
            $this->recordDelete($deleted, 'exam_assignment_seat_allocations', fn (): int => $this->deleteWhereIn('exam_assignment_seat_allocations', 'exam_assignment_id', $examAssignmentIds));
            $this->recordDelete($deleted, 'exam_assignments', fn (): int => $this->deleteWhereIn('exam_assignments', 'admission_attempt_id', $attemptIds));

            // 5. Admission documents & requirement ledgers
            $this->recordDelete($deleted, 'admission_document_photo_preview_receipts', fn (): int => $this->deleteWhereIn('admission_document_photo_preview_receipts', 'admission_attempt_id', $attemptIds));
            $this->recordDelete($deleted, 'admission_document_photo_selection_receipts', fn (): int => $this->deleteWhereIn('admission_document_photo_selection_receipts', 'admission_attempt_id', $attemptIds));
            $this->recordDelete($deleted, 'admission_photo_purpose_acceptance_receipts', fn (): int => $this->deleteWhereIn('admission_photo_purpose_acceptance_receipts', 'admission_attempt_id', $attemptIds));
            $this->recordDelete($deleted, 'admission_document_correction_request_items', fn (): int => $this->deleteWhereIn('admission_document_correction_request_items', 'correction_request_id', $correctionRequestIds));
            $this->recordDelete($deleted, 'admission_document_correction_requests', fn (): int => $this->deleteWhereIn('admission_document_correction_requests', 'admission_attempt_id', $attemptIds));
            $this->recordDelete($deleted, 'admission_document_copy_reviews', fn (): int => $this->deleteWhereIn('admission_document_copy_reviews', 'admission_attempt_id', $attemptIds));
            $this->recordDelete($deleted, 'admission_document_submission_preview_derivatives', fn (): int => $this->deleteWhereIn('admission_document_submission_preview_derivatives', 'submission_revision_id', $submissionRevisionIds));
            $this->recordDelete($deleted, 'admission_document_submission_heads', fn (): int => $this->deleteWhereIn('admission_document_submission_heads', 'admission_attempt_id', $attemptIds));
            $this->recordDelete($deleted, 'admission_document_submission_revisions', fn (): int => $this->deleteWhereIn('admission_document_submission_revisions', 'admission_attempt_id', $attemptIds));
            $this->recordDelete($deleted, 'admission_document_portal_stage_receipts', fn (): int => $this->deleteWhereIn('admission_document_portal_stage_receipts', 'admission_attempt_id', $attemptIds));
            $this->recordDelete($deleted, 'admission_document_application_receipts', fn (): int => $this->deleteWhereIn('admission_document_application_receipts', 'admission_attempt_id', $attemptIds));

            // Clean orphaned upload drafts no longer referenced by any remaining application receipt
            if ($draftIds !== [] && Schema::hasTable('admission_document_drafts')) {
                $stillReferencedDrafts = Schema::hasTable('admission_document_application_receipts')
                    ? DB::table('admission_document_application_receipts')->whereIn('draft_id', $draftIds)->pluck('draft_id')->all()
                    : [];
                $orphanDraftIds = array_values(array_diff($draftIds, $stillReferencedDrafts));
                if ($orphanDraftIds !== []) {
                    $this->recordDelete($deleted, 'admission_document_stage_receipts', fn (): int => $this->deleteWhereIn('admission_document_stage_receipts', 'draft_id', $orphanDraftIds));
                    $this->recordDelete($deleted, 'admission_document_drafts', fn (): int => $this->deleteWhereIn('admission_document_drafts', 'id', $orphanDraftIds));
                }
            }

            if ($managedAssetIds !== [] && Schema::hasTable('managed_asset_revisions')) {
                $this->recordDelete($deleted, 'managed_asset_revisions', fn (): int => $this->deleteWhereIn('managed_asset_revisions', 'asset_id', $managedAssetIds));
            }

            $this->recordDelete($deleted, 'admission_attempt_requirement_internal_notes', fn (): int => $this->deleteWhereIn('admission_attempt_requirement_internal_notes', 'admission_attempt_id', $attemptIds));
            $this->recordDelete($deleted, 'admission_attempt_requirement_item_provenance', fn (): int => $this->deleteWhereIn('admission_attempt_requirement_item_provenance', 'admission_attempt_id', $attemptIds));
            $this->recordDelete($deleted, 'admission_attempt_document_verifications', fn (): int => $this->deleteWhereIn('admission_attempt_document_verifications', 'admission_attempt_id', $attemptIds));
            $this->recordDelete($deleted, 'admission_attempt_requirement_items', fn (): int => $this->deleteWhereIn('admission_attempt_requirement_items', 'requirement_set_id', $requirementSetIds));
            $this->recordDelete($deleted, 'admission_attempt_requirement_set_transitions', fn (): int => $this->deleteWhereIn('admission_attempt_requirement_set_transitions', 'admission_attempt_id', $attemptIds));
            $this->recordDelete($deleted, 'admission_attempt_requirement_sets', fn (): int => $this->deleteWhereIn('admission_attempt_requirement_sets', 'admission_attempt_id', $attemptIds));

            // 6. Program selections, clearance, support snapshots & access challenges
            foreach ([
                'admission_attempt_enrollment_stamps',
                'admission_attempt_grade_values',
                'admission_attempt_program_declines',
                'admission_attempt_program_follow_ups',
                'admission_attempt_program_pools',
                'admission_attempt_program_selections',
                'admission_clearance_receipts',
                'admission_support_snapshots',
                'enrollment_sheet_handoff_receipts',
                'program_advising_note_usages',
                'applicant_access_challenges',
            ] as $table) {
                $this->recordDelete($deleted, $table, fn (): int => $this->deleteWhereIn($table, 'admission_attempt_id', $attemptIds));
            }

            if (Schema::hasTable('import_batch_rows') && Schema::hasColumn('import_batch_rows', 'admission_attempt_id')) {
                DB::table('import_batch_rows')->whereIn('admission_attempt_id', $attemptIds)->update(['admission_attempt_id' => null]);
            }

            // 7. Attempt root
            $this->recordDelete($deleted, 'admission_attempts', fn (): int => $this->deleteWhereIn('admission_attempts', 'id', $attemptIds));

            // 8. Delete orphaned identities & applicant-only user accounts (never touch staff accounts!)
            if ($identityIds !== []) {
                $identitiesWithRemainingAttempts = DB::table('admission_attempts')
                    ->whereIn('applicant_identity_id', $identityIds)
                    ->pluck('applicant_identity_id')
                    ->all();
                $orphanIdentityIds = array_values(array_diff($identityIds, $identitiesWithRemainingAttempts));

                if ($orphanIdentityIds !== []) {
                    $this->recordDelete($deleted, 'applicant_access_challenges', fn (): int => $this->deleteWhereIn('applicant_access_challenges', 'applicant_identity_id', $orphanIdentityIds));

                    $applicantUserIds = Schema::hasTable('applicant_accounts')
                        ? DB::table('applicant_accounts')->whereIn('applicant_identity_id', $orphanIdentityIds)->pluck('user_id')->all()
                        : [];

                    $this->recordDelete($deleted, 'applicant_accounts', fn (): int => $this->deleteWhereIn('applicant_accounts', 'applicant_identity_id', $orphanIdentityIds));
                    $this->recordDelete($deleted, 'applicant_identities', fn (): int => $this->deleteWhereIn('applicant_identities', 'id', $orphanIdentityIds));

                    $safeUserIds = $this->filterSafeApplicantOnlyUserIds($applicantUserIds);
                    if ($safeUserIds !== []) {
                        $this->recordDelete($deleted, 'push_subscriptions', fn (): int => $this->deleteWhereIn('push_subscriptions', 'user_id', $safeUserIds));
                        if (Schema::hasTable('sessions')) {
                            $this->deleteWhereIn('sessions', 'user_id', $safeUserIds);
                        }
                        $this->recordDelete($deleted, 'users', fn (): int => $this->deleteWhereIn('users', 'id', $safeUserIds));
                    }
                }
            }
        });

        $filesRemoved = 0;
        $localDisk = Storage::disk('local');
        foreach ($scope['storage_paths'] as $path) {
            if ($localDisk->exists($path) && $localDisk->delete($path)) {
                $filesRemoved++;
            }
        }

        return [
            'matched' => true,
            'attempts' => $attemptSummaries,
            'deleted' => array_filter($deleted, static fn (int $count): bool => $count > 0),
            'files_removed' => $filesRemoved,
        ];
    }

    /**
     * @return list<AdmissionAttempt>
     */
    private function resolveAttempts(string $target, ?string $cycleCode = null): array
    {
        $needle = trim($target);
        if ($needle === '') {
            return [];
        }

        $cycleId = null;
        if ($cycleCode !== null && trim($cycleCode) !== '') {
            $cycleId = AcademicCycle::query()->where('code', trim($cycleCode))->value('id');
            if ($cycleId === null) {
                return [];
            }
        }

        $lower = strtolower($needle);

        return AdmissionAttempt::query()
            ->withoutGlobalScopes()
            ->with(['identity', 'academicCycle'])
            ->when($cycleId !== null, fn ($q) => $q->where('academic_cycle_id', $cycleId))
            ->where(function ($q) use ($needle, $lower): void {
                if (ctype_digit($needle)) {
                    $q->orWhere('id', (int) $needle);
                }

                $q->orWhereRaw('lower(reference_code) = ?', [$lower])
                    ->orWhereRaw('lower(contact_email) = ?', [$lower])
                    ->orWhereHas('identity', function ($iq) use ($lower): void {
                        $iq->whereRaw('lower(email) = ?', [$lower])
                            ->orWhereHas('applicantAccount.user', fn ($uq) => $uq->whereRaw('lower(email) = ?', [$lower]));
                    });
            })
            ->orderBy('id')
            ->get()
            ->all();
    }

    /**
     * @param  list<AdmissionAttempt>  $attempts
     * @return array<string, mixed>
     */
    private function collectScope(array $attempts): array
    {
        $attemptIds = array_values(array_unique(array_map(static fn (AdmissionAttempt $a): int => (int) $a->id, $attempts)));
        $identityIds = array_values(array_unique(array_filter(array_map(static fn (AdmissionAttempt $a): int => (int) $a->applicant_identity_id, $attempts))));
        $referenceCodes = array_values(array_unique(array_filter(array_map(static fn (AdmissionAttempt $a): string => (string) $a->reference_code, $attempts))));
        $emails = array_values(array_unique(array_filter(array_merge(
            array_map(static fn (AdmissionAttempt $a): string => strtolower((string) $a->contact_email), $attempts),
            array_map(static fn (AdmissionAttempt $a): string => strtolower((string) ($a->identity?->email ?? '')), $attempts),
        ))));

        $examAssignmentIds = Schema::hasTable('exam_assignments')
            ? DB::table('exam_assignments')->whereIn('admission_attempt_id', $attemptIds)->pluck('id')->map(fn ($v): int => (int) $v)->all()
            : [];
        $consultationAssignmentIds = Schema::hasTable('consultation_assignments')
            ? DB::table('consultation_assignments')->whereIn('admission_attempt_id', $attemptIds)->pluck('id')->map(fn ($v): int => (int) $v)->all()
            : [];
        $resultDocumentRows = Schema::hasTable('result_documents')
            ? DB::table('result_documents')->whereIn('admission_attempt_id', $attemptIds)->get(['id', 'storage_path', 'preview_path'])
            : collect();
        $resultDocumentIds = $resultDocumentRows->pluck('id')->map(fn ($v): int => (int) $v)->all();

        $inquiryIds = Schema::hasTable('applicant_office_inquiries')
            ? DB::table('applicant_office_inquiries')->whereIn('admission_attempt_id', $attemptIds)->pluck('id')->map(fn ($v): int => (int) $v)->all()
            : [];
        $recordThreadIds = Schema::hasTable('record_threads')
            ? DB::table('record_threads')->whereIn('admission_attempt_id', $attemptIds)->pluck('id')->map(fn ($v): int => (int) $v)->all()
            : [];
        $coordinationConversationIds = Schema::hasTable('office_coordination_conversations')
            ? DB::table('office_coordination_conversations')
                ->whereIn('admission_attempt_id', $attemptIds)
                ->when($inquiryIds !== [], fn ($q) => $q->orWhereIn('applicant_office_inquiry_id', $inquiryIds))
                ->pluck('id')
                ->all()
            : [];

        $requirementSetIds = Schema::hasTable('admission_attempt_requirement_sets')
            ? DB::table('admission_attempt_requirement_sets')->whereIn('admission_attempt_id', $attemptIds)->pluck('id')->map(fn ($v): int => (int) $v)->all()
            : [];
        $correctionRequestIds = Schema::hasTable('admission_document_correction_requests')
            ? DB::table('admission_document_correction_requests')->whereIn('admission_attempt_id', $attemptIds)->pluck('id')->map(fn ($v): int => (int) $v)->all()
            : [];
        $submissionRevisionIds = Schema::hasTable('admission_document_submission_revisions')
            ? DB::table('admission_document_submission_revisions')->whereIn('admission_attempt_id', $attemptIds)->pluck('id')->map(fn ($v): int => (int) $v)->all()
            : [];

        $managedAssetIds = [];
        foreach ([
            'admission_document_submission_revisions',
            'admission_document_submission_preview_derivatives',
            'admission_document_portal_stage_receipts',
            'admission_document_photo_preview_receipts',
            'admission_document_photo_selection_receipts',
        ] as $assetTable) {
            if (! Schema::hasTable($assetTable) || ! Schema::hasColumn($assetTable, 'managed_asset_id')) {
                continue;
            }
            $col = $assetTable === 'admission_document_submission_preview_derivatives' ? 'submission_revision_id' : 'admission_attempt_id';
            $keys = $assetTable === 'admission_document_submission_preview_derivatives' ? $submissionRevisionIds : $attemptIds;
            if ($keys === []) {
                continue;
            }
            $managedAssetIds = array_merge($managedAssetIds, DB::table($assetTable)->whereIn($col, $keys)->pluck('managed_asset_id')->all());
        }
        $managedAssetIds = array_values(array_unique(array_filter($managedAssetIds)));

        $draftIds = Schema::hasTable('admission_document_application_receipts')
            ? DB::table('admission_document_application_receipts')->whereIn('admission_attempt_id', $attemptIds)->pluck('draft_id')->unique()->values()->all()
            : [];

        $storagePaths = [];
        foreach ($resultDocumentRows as $docRow) {
            foreach (['storage_path', 'preview_path'] as $col) {
                if (is_string($docRow->{$col} ?? null) && $docRow->{$col} !== '') {
                    $storagePaths[] = $docRow->{$col};
                }
            }
        }
        if ($managedAssetIds !== [] && Schema::hasTable('managed_asset_revisions')) {
            $storagePaths = array_merge(
                $storagePaths,
                DB::table('managed_asset_revisions')->whereIn('asset_id', $managedAssetIds)->pluck('object_path')->all(),
            );
        }
        $storagePaths = array_values(array_unique(array_filter($storagePaths)));

        $applicantUserIds = Schema::hasTable('applicant_accounts') && $identityIds !== []
            ? DB::table('applicant_accounts')->whereIn('applicant_identity_id', $identityIds)->pluck('user_id')->map(fn ($v): int => (int) $v)->all()
            : [];

        $payloadTextExpr = 'CAST(payload AS TEXT)';

        $deliveryIds = Schema::hasTable('notification_deliveries')
            ? DB::table('notification_deliveries')
                ->where(function ($q) use ($attemptIds, $referenceCodes, $emails, $applicantUserIds, $payloadTextExpr): void {
                    foreach ($attemptIds as $id) {
                        $q->orWhere('event_id', 'like', '%'.$id.'%')
                            ->orWhereRaw("{$payloadTextExpr} like ?", ['%"admission_attempt_id":'.$id.'%'])
                            ->orWhereRaw("{$payloadTextExpr} like ?", ['%"attempt_id":'.$id.'%']);
                    }
                    foreach ($referenceCodes as $ref) {
                        $q->orWhereRaw("{$payloadTextExpr} like ?", ['%'.$ref.'%']);
                    }
                    foreach ($emails as $email) {
                        $q->orWhereRaw("lower({$payloadTextExpr}) like ?", ['%'.$email.'%']);
                    }
                    if ($applicantUserIds !== []) {
                        $q->orWhere(fn ($uq) => $uq->where('recipient_type', 'applicant')->whereIn('recipient_id', $applicantUserIds));
                    }
                })
                ->pluck('id')
                ->all()
            : [];

        $auditEventIds = Schema::hasTable('audit_events')
            ? DB::table('audit_events')
                ->where(function ($q) use ($attemptIds, $identityIds, $referenceCodes, $emails, $payloadTextExpr): void {
                    foreach ($attemptIds as $id) {
                        $q->orWhereRaw("{$payloadTextExpr} like ?", ['%"admission_attempt_id":'.$id.'%'])
                            ->orWhereRaw("{$payloadTextExpr} like ?", ['%"attempt_id":'.$id.'%']);
                    }
                    foreach ($identityIds as $identityId) {
                        $q->orWhereRaw("{$payloadTextExpr} like ?", ['%"applicant_identity_id":'.$identityId.'%']);
                    }
                    foreach ($referenceCodes as $ref) {
                        $q->orWhereRaw("{$payloadTextExpr} like ?", ['%'.$ref.'%']);
                    }
                    foreach ($emails as $email) {
                        $q->orWhereRaw('lower(actor) = ?', [$email])
                            ->orWhereRaw("lower({$payloadTextExpr}) like ?", ['%'.$email.'%']);
                    }
                })
                ->pluck('id')
                ->all()
            : [];

        return [
            'attempt_ids' => $attemptIds,
            'identity_ids' => $identityIds,
            'exam_assignment_ids' => $examAssignmentIds,
            'consultation_assignment_ids' => $consultationAssignmentIds,
            'result_document_ids' => $resultDocumentIds,
            'inquiry_ids' => $inquiryIds,
            'record_thread_ids' => $recordThreadIds,
            'coordination_conversation_ids' => $coordinationConversationIds,
            'requirement_set_ids' => $requirementSetIds,
            'correction_request_ids' => $correctionRequestIds,
            'submission_revision_ids' => $submissionRevisionIds,
            'managed_asset_ids' => $managedAssetIds,
            'draft_ids' => $draftIds,
            'delivery_ids' => $deliveryIds,
            'audit_event_ids' => $auditEventIds,
            'storage_paths' => $storagePaths,
        ];
    }

    /**
     * @param  array<string, mixed>  $scope
     * @return array<string, int>
     */
    private function countScopeRows(array $scope): array
    {
        return array_filter([
            'admission_attempts' => count($scope['attempt_ids']),
            'exam_assignments' => count($scope['exam_assignment_ids']),
            'consultation_assignments' => count($scope['consultation_assignment_ids']),
            'result_documents' => count($scope['result_document_ids']),
            'applicant_office_inquiries' => count($scope['inquiry_ids']),
            'record_threads' => count($scope['record_thread_ids']),
            'office_coordination_conversations' => count($scope['coordination_conversation_ids']),
            'document_submission_revisions' => count($scope['submission_revision_ids']),
            'managed_assets' => count($scope['managed_asset_ids']),
            'notification_deliveries' => count($scope['delivery_ids']),
            'audit_events' => count($scope['audit_event_ids']),
            'storage_files' => count($scope['storage_paths']),
        ], static fn (int $count): bool => $count > 0);
    }

    /**
     * @param  list<int>  $candidateUserIds
     * @return list<int>
     */
    private function filterSafeApplicantOnlyUserIds(array $candidateUserIds): array
    {
        if ($candidateUserIds === []) {
            return [];
        }

        $safe = [];
        foreach ($candidateUserIds as $userId) {
            if (Schema::hasTable('staff_profiles') && DB::table('staff_profiles')->where('user_id', $userId)->exists()) {
                continue;
            }
            if (Schema::hasTable('model_has_roles') && DB::table('model_has_roles')->where('model_id', $userId)->exists()) {
                continue;
            }
            if (Schema::hasTable('model_has_permissions') && DB::table('model_has_permissions')->where('model_id', $userId)->exists()) {
                continue;
            }
            $safe[] = $userId;
        }

        return $safe;
    }

    /**
     * @param  list<int|string>  $values
     */
    private function deleteWhereIn(string $table, string $column, array $values): int
    {
        if ($values === [] || ! Schema::hasTable($table)) {
            return 0;
        }

        return DB::table($table)->whereIn($column, $values)->delete();
    }

    /**
     * @param  array<string, int>  $counts
     * @param  callable(): int  $callback
     */
    private function recordDelete(array &$counts, string $key, callable $callback): void
    {
        $deleted = $callback();
        if ($deleted > 0) {
            $counts[$key] = ($counts[$key] ?? 0) + $deleted;
        }
    }
}
