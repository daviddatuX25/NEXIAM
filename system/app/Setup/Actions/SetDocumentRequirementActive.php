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

final class SetDocumentRequirementActive
{
    public function __construct(
        private readonly CapabilityAuthorizer $authorizer,
        private readonly RecordAuditEvent $recordAuditEvent,
    ) {}

    public function handle(
        User $actor,
        IntakeRequirement $requirement,
        bool $isActive,
        ?int $expectedVersion = null,
    ): IntakeRequirement {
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

        return DB::transaction(function () use ($actor, $requirement, $isActive, $expectedVersion, $institutionId, $scope, $registrarScope): IntakeRequirement {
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

            if ($expectedVersion === null || (int) $locked->version !== $expectedVersion) {
                throw ValidationException::withMessages([
                    'expected_version' => 'This document requirement was updated by another staff member. Reload and review the latest changes.',
                ]);
            }

            IntakeRequirementPolicy::assertPublishable(
                (bool) $locked->is_mandatory,
                $isActive,
                $locked->currentPolicy?->conditions ?? [],
            );
            if ($locked->is_active === $isActive) {
                return $locked;
            }

            $oldIsActive = $locked->is_active;
            $locked->is_active = $isActive;
            $locked->version = (int) $locked->version + 1;

            if ($locked->currentPolicy !== null) {
                $currPolicy = $locked->currentPolicy;
                $nextRevision = $currPolicy->revision + 1;
                $newPolicy = $locked->policies()->create([
                    'revision' => $nextRevision,
                    'predecessor_policy_id' => $currPolicy->id,
                    'root_version' => $locked->version,
                    'label' => $locked->label,
                    'details_plain_text' => $locked->details_plain_text,
                    'applicant_track' => $locked->applicant_track,
                    'item_kind' => $locked->item_kind,
                    'is_mandatory' => (bool) $locked->is_mandatory,
                    'is_active' => $isActive,
                    'sort_order' => (int) $locked->sort_order,
                    'online_submission_enabled' => (bool) $currPolicy->online_submission_enabled,
                    'show_optional_upload_on_apply' => (bool) $currPolicy->show_optional_upload_on_apply,
                    'include_photo_on_official_form' => (bool) $currPolicy->include_photo_on_official_form,
                    'condition_mode' => $currPolicy->condition_mode,
                    'sample_revision_id' => $currPolicy->sample_revision_id,
                    'created_by_user_id' => $actor->id,
                    'created_at' => now(),
                ]);

                foreach ($currPolicy->conditions as $cond) {
                    $newPolicy->conditions()->create([
                        'field_key' => $cond->field_key,
                        'equals_value' => $cond->equals_value,
                    ]);
                }

                $locked->current_policy_id = $newPolicy->id;
            }

            $locked->save();

            $this->recordAuditEvent->handle('setup.intake_requirement_upserted', [
                'requirement_id' => $locked->id,
                'institution_id' => (int) $institutionId,
                'code' => $locked->code,
                'old_is_active' => $oldIsActive,
                'is_active' => $locked->is_active,
                'version' => $locked->version,
            ], (string) $actor->id);

            return $locked;
        });
    }
}
