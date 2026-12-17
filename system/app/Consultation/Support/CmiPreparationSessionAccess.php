<?php

namespace App\Consultation\Support;

use App\Authorization\CapabilityAuthorizer;
use App\Authorization\CapabilityCatalog;
use App\Models\Consultation\ConsultationSession;
use App\Models\Foundation\AcademicCycle;
use App\Models\User;
use Illuminate\Auth\Access\AuthorizationException;

final readonly class CmiPreparationSessionAccess
{
    public function __construct(private CapabilityAuthorizer $capabilities) {}

    /** @return array{session:ConsultationSession,cycle:AcademicCycle,institution_id:int} */
    public function authorize(User $actor, ConsultationSession $session): array
    {
        $freshSession = ConsultationSession::query()
            ->with('academicCycle')
            ->whereKey($session->getKey())
            ->firstOrFail();
        $cycle = $freshSession->academicCycle;
        if (! $cycle instanceof AcademicCycle
            || ! $cycle->is_active
            || in_array($freshSession->status, [ConsultationSession::STATUS_COMPLETED, ConsultationSession::STATUS_CANCELLED], true)) {
            throw new AuthorizationException('CMI preparation requires a current non-terminal Release Day session.');
        }

        $institutionId = (int) $cycle->institution_id;
        $scope = ['institution_id' => $institutionId, 'office' => 'guidance'];
        $actorScope = $actor->actorScope();
        if (! $this->capabilities->decideFresh($actor, CapabilityCatalog::GUIDANCE_CONSULTATION_PLAN, $scope)->allowed
            || (int) ($actorScope->institutionId ?? 0) !== $institutionId
            || (! $actor->isInstitutionalSuperadmin() && $actorScope->activeCycleCode !== $cycle->code)) {
            throw new AuthorizationException('Current Guidance session-planning authority is required for CMI preparation.');
        }

        return ['session' => $freshSession, 'cycle' => $cycle, 'institution_id' => $institutionId];
    }
}
