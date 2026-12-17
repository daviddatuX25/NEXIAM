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

final class CreateDocumentRequirement
{
    public function __construct(
        private readonly CapabilityAuthorizer $authorizer,
        private readonly RecordAuditEvent $recordAuditEvent,
    ) {}

    /**
     * @param  array{code: string, label: string, applicant_track: string, item_kind: string, is_mandatory?: bool, is_active?: bool, sort_order?: int, include_photo_on_official_form?: bool}  $attributes
     */
    public function handle(User $actor, array $attributes): IntakeRequirement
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

        return DB::transaction(function () use ($actor, $attributes, $institutionId, $scope, $registrarScope): IntakeRequirement {
            abort_unless(
                $this->authorizer->decideFresh($actor, CapabilityCatalog::REGISTRAR_REQUIREMENTS_MANAGE, $registrarScope)->allowed
                    || $this->authorizer->decideFresh($actor, CapabilityCatalog::SETUP_INSTITUTION_MANAGE, $scope)->allowed,
                403,
            );
            abort_unless($institutionId !== null, 403);
            $policyFields = [
                'online_submission_enabled' => (bool) ($attributes['online_submission_enabled'] ?? false),
                'show_optional_upload_on_apply' => (bool) ($attributes['show_optional_upload_on_apply'] ?? false),
                'include_photo_on_official_form' => (bool) ($attributes['include_photo_on_official_form'] ?? false),
                'condition_mode' => strtoupper((string) ($attributes['condition_mode'] ?? 'ALL')) === 'ANY' ? 'ANY' : 'ALL',
                'conditions' => $attributes['conditions'] ?? [],
            ];
            if ($policyFields['include_photo_on_official_form'] && ($attributes['code'] ?? null) !== 'passport_photos') {
                throw ValidationException::withMessages([
                    'include_photo_on_official_form' => 'Only the passport-photos requirement can authorize a photo on the official ICAT form.',
                ]);
            }
            IntakeRequirementPolicy::assertPublishable(
                (bool) ($attributes['is_mandatory'] ?? true),
                (bool) ($attributes['is_active'] ?? true),
                $policyFields['conditions'],
            );

            $rootAttributes = array_diff_key($attributes, [
                'online_submission_enabled' => true,
                'show_optional_upload_on_apply' => true,
                'include_photo_on_official_form' => true,
                'condition_mode' => true,
                'conditions' => true,
            ]);

            /** @var IntakeRequirement $requirement */
            $requirement = IntakeRequirement::query()->create([
                ...$rootAttributes,
                'institution_id' => (int) $institutionId,
                'details_plain_text' => $attributes['details_plain_text'] ?? null,
                'sort_order' => $attributes['sort_order'] ?? 100,
                'is_mandatory' => $attributes['is_mandatory'] ?? true,
                'is_active' => $attributes['is_active'] ?? true,
                'version' => 1,
            ]);

            $policy = $requirement->policies()->create([
                'revision' => 1,
                'predecessor_policy_id' => null,
                'root_version' => 1,
                'label' => $requirement->label,
                'details_plain_text' => $requirement->details_plain_text,
                'applicant_track' => $requirement->applicant_track,
                'item_kind' => $requirement->item_kind,
                'is_mandatory' => $requirement->is_mandatory,
                'is_active' => $requirement->is_active,
                'sort_order' => $requirement->sort_order,
                'online_submission_enabled' => $policyFields['online_submission_enabled'],
                'show_optional_upload_on_apply' => $policyFields['show_optional_upload_on_apply'],
                'include_photo_on_official_form' => $policyFields['include_photo_on_official_form'],
                'condition_mode' => $policyFields['condition_mode'],
                'created_by_user_id' => $actor->id,
                'created_at' => now(),
            ]);

            foreach ($policyFields['conditions'] as $cond) {
                if (isset($cond['field_key'], $cond['equals_value'])) {
                    $policy->conditions()->create([
                        'field_key' => $cond['field_key'],
                        'equals_value' => strtolower((string) $cond['equals_value']),
                    ]);
                }
            }

            $requirement->current_policy_id = $policy->id;
            $requirement->save();

            $this->recordAuditEvent->handle('setup.intake_requirement_upserted', [
                'requirement_id' => $requirement->id,
                'institution_id' => (int) $institutionId,
                'code' => $requirement->code,
                'is_active' => $requirement->is_active,
                'policy_id' => $policy->id,
                'policy_revision' => 1,
            ], (string) $actor->id);

            return $requirement->fresh(['currentPolicy.conditions']);
        });
    }
}
