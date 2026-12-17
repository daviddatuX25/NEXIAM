<?php

namespace App\Setup\Actions;

use App\Authorization\CapabilityAuthorizer;
use App\Authorization\CapabilityCatalog;
use App\Foundation\Actions\RecordAuditEvent;
use App\Models\Foundation\Institution;
use App\Models\Foundation\IntakeRequirement;
use App\Models\Foundation\IntakeRequirementPolicy;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

final class UpdateDocumentRequirement
{
    public function __construct(
        private readonly CapabilityAuthorizer $authorizer,
        private readonly RecordAuditEvent $recordAuditEvent,
    ) {}

    /**
     * @param  array{label: string, applicant_track: string, item_kind: string, is_mandatory: bool, is_active?: bool, sort_order: int, expected_version?: int}  $attributes
     */
    public function handle(User $actor, IntakeRequirement $requirement, array $attributes): IntakeRequirement
    {
        $institutionId = Institution::current()->id;
        $actorScope = $actor->actorScope();
        $scope = [];
        if ($actorScope->institutionId !== null && $institutionId !== null) {
            $scope['institution_id'] = (int) $institutionId;
        }

        $registrarScope = $scope;
        if ($actorScope->office !== null) {
            $registrarScope['office'] = 'registrar';
        }

        return DB::transaction(function () use ($actor, $requirement, $attributes, $institutionId, $scope, $registrarScope): IntakeRequirement {
            abort_unless(
                $this->authorizer->decideFresh($actor, CapabilityCatalog::REGISTRAR_REQUIREMENTS_MANAGE, $registrarScope)->allowed
                    || $this->authorizer->decideFresh($actor, CapabilityCatalog::SETUP_INSTITUTION_MANAGE, $scope)->allowed,
                403,
            );
            abort_unless($institutionId !== null, 403);
            $locked = IntakeRequirement::query()
                ->where('institution_id', $institutionId)
                ->whereKey($requirement->getKey())
                ->lockForUpdate()
                ->firstOrFail();

            if (! array_key_exists('expected_version', $attributes) || (int) $locked->version !== (int) $attributes['expected_version']) {
                throw ValidationException::withMessages([
                    'expected_version' => 'This document requirement was updated by another staff member. Reload and review the latest changes.',
                ]);
            }

            $currentRevision = $locked->currentPolicy?->revision;
            $expectedRevision = $attributes['expected_policy_revision'] ?? null;
            if (! array_key_exists('expected_policy_revision', $attributes)
                || ($currentRevision === null ? $expectedRevision !== null : (int) $currentRevision !== (int) $expectedRevision)) {
                throw ValidationException::withMessages([
                    'expected_policy_revision' => 'This document requirement policy changed. Reload and review its current revision.',
                ]);
            }

            $policyFields = [
                'online_submission_enabled' => isset($attributes['online_submission_enabled'])
                    ? (bool) $attributes['online_submission_enabled']
                    : (bool) ($locked->currentPolicy?->online_submission_enabled ?? false),
                'show_optional_upload_on_apply' => isset($attributes['show_optional_upload_on_apply'])
                    ? (bool) $attributes['show_optional_upload_on_apply']
                    : (bool) ($locked->currentPolicy?->show_optional_upload_on_apply ?? false),
                'include_photo_on_official_form' => isset($attributes['include_photo_on_official_form'])
                    ? (bool) $attributes['include_photo_on_official_form']
                    : (bool) ($locked->currentPolicy?->include_photo_on_official_form ?? false),
                'condition_mode' => isset($attributes['condition_mode'])
                    ? (strtoupper((string) $attributes['condition_mode']) === 'ANY' ? 'ANY' : 'ALL')
                    : ($locked->currentPolicy?->condition_mode ?? 'ALL'),
                'conditions' => array_key_exists('conditions', $attributes)
                    ? $attributes['conditions']
                    : ($locked->currentPolicy?->conditions->map(fn ($c) => [
                        'field_key' => $c->field_key,
                        'equals_value' => $c->equals_value,
                    ])->all() ?? []),
            ];
            if ($policyFields['include_photo_on_official_form'] && $locked->code !== 'passport_photos') {
                throw ValidationException::withMessages([
                    'include_photo_on_official_form' => 'Only the passport-photos requirement can authorize a photo on the official ICAT form.',
                ]);
            }

            $oldIsActive = $locked->is_active;
            $changes = array_diff_key($attributes, [
                'expected_version' => true,
                'expected_policy_revision' => true,
                'online_submission_enabled' => true,
                'show_optional_upload_on_apply' => true,
                'include_photo_on_official_form' => true,
                'condition_mode' => true,
                'conditions' => true,
            ]);

            $locked->fill($changes);
            IntakeRequirementPolicy::assertPublishable(
                (bool) $locked->is_mandatory,
                (bool) $locked->is_active,
                $policyFields['conditions'],
            );
            $locked->version = (int) $locked->version + 1;

            $nextRevision = $locked->currentPolicy ? $locked->currentPolicy->revision + 1 : 1;
            $newPolicy = $locked->policies()->create([
                'revision' => $nextRevision,
                'predecessor_policy_id' => $locked->current_policy_id,
                'root_version' => $locked->version,
                'label' => $locked->label,
                'details_plain_text' => $locked->details_plain_text,
                'applicant_track' => $locked->applicant_track,
                'item_kind' => $locked->item_kind,
                'is_mandatory' => (bool) $locked->is_mandatory,
                'is_active' => (bool) $locked->is_active,
                'sort_order' => (int) $locked->sort_order,
                'online_submission_enabled' => $policyFields['online_submission_enabled'],
                'show_optional_upload_on_apply' => $policyFields['show_optional_upload_on_apply'],
                'include_photo_on_official_form' => $policyFields['include_photo_on_official_form'],
                'condition_mode' => $policyFields['condition_mode'],
                'sample_revision_id' => $locked->currentPolicy?->sample_revision_id,
                'created_by_user_id' => $actor->id,
                'created_at' => now(),
            ]);

            if (is_array($policyFields['conditions'])) {
                foreach ($policyFields['conditions'] as $cond) {
                    if (isset($cond['field_key'], $cond['equals_value'])) {
                        $newPolicy->conditions()->create([
                            'field_key' => $cond['field_key'],
                            'equals_value' => strtolower((string) $cond['equals_value']),
                        ]);
                    }
                }
            }

            $locked->current_policy_id = $newPolicy->id;
            $locked->save();

            $this->recordAuditEvent->handle('setup.intake_requirement_upserted', [
                'requirement_id' => $locked->id,
                'institution_id' => (int) $institutionId,
                'code' => $locked->code,
                'old_is_active' => $oldIsActive,
                'is_active' => $locked->is_active,
                'version' => $locked->version,
                'policy_id' => $newPolicy->id,
                'policy_revision' => $nextRevision,
            ], (string) $actor->id);

            return $locked->fresh(['currentPolicy.conditions']);
        });
    }
}
