<?php

namespace App\Communications\OfficeCoordination\Access;

use App\Admission\Queries\ApplicantActionMenuQuery;
use App\Admission\Support\ApplicantOfficeInquiryAccess;
use App\Authorization\CapabilityAuthorizer;
use App\Authorization\CapabilityCatalog;
use App\Communications\OfficeCoordination\Exceptions\OfficeCoordinationConflict;
use App\Communications\OfficeCoordination\Support\OfficeCoordinationActor;
use App\Models\Admission\AdmissionAttempt;
use App\Models\Admission\ApplicantOfficeInquiry;
use App\Models\Auth\StaffAuthenticationState;
use App\Models\Communications\OfficeCoordinationConversation;
use App\Models\Consultation\ConsultationSession;
use App\Models\Foundation\AcademicCycle;
use App\Models\StaffProfile;
use App\Models\User;
use App\Testing\PracticeFixtureSet;
use App\Testing\PracticeWorkspace;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Validation\ValidationException;
use RuntimeException;

final class OfficeCoordinationAccess
{
    public function __construct(
        private readonly CapabilityAuthorizer $capabilities,
        private readonly ApplicantActionMenuQuery $applicantVisibility,
        private readonly ApplicantOfficeInquiryAccess $officeInquiryAccess,
        private readonly PracticeWorkspace $practiceWorkspace,
    ) {}

    /**
     * @param  string|list<string>  $capabilities
     */
    public function requireActor(User $candidate, string|array $capabilities): OfficeCoordinationActor
    {
        $freshActor = User::query()->find($candidate->getKey());
        $profile = StaffProfile::query()->where('user_id', $candidate->getKey())->first();
        $state = StaffAuthenticationState::query()->where('user_id', $candidate->getKey())->first();
        $session = request()->hasSession() ? request()->session() : null;

        if ($freshActor === null || (int) auth()->id() !== (int) $freshActor->getKey()
            || $profile === null || ! $profile->isActive()
            || $profile->deactivated_at !== null || ! in_array($profile->office, ['registrar', 'guidance'], true)
            || $profile->institution_id === null || $profile->active_cycle_code === null
            || $state === null || ! $state->isOnboarded() || $state->must_change_password
            || ($state->mfa_required && ! $state->mfa_exempt && ! $state->hasConfirmedTwoFactor())
            || $session === null || ! $session->isStarted()
            || $session->get('auth.surface') !== 'staff'
            || $session->get('auth.session_version') === null
            || (int) $session->get('auth.session_version') !== (int) $state->session_version) {
            throw new AuthorizationException('Office coordination requires a current, active staff session.');
        }

        $currentCycle = AcademicCycle::query()
            ->where('institution_id', $profile->institution_id)
            ->where('code', $profile->active_cycle_code)
            ->where('is_active', true)
            ->first();

        if ($currentCycle === null) {
            throw new AuthorizationException('Office coordination requires an active scoped academic cycle.');
        }

        $practiceSet = $this->practiceWorkspace->current();

        if ($practiceSet !== null) {
            $freshSet = PracticeFixtureSet::query()->whereKey($practiceSet->getKey())->where('status', 'active')->first();
            if (! app()->environment(['local', 'testing'])
                || $freshSet === null
                || (int) $freshSet->institution_id !== (int) $profile->institution_id
                || (int) $freshSet->academic_cycle_id !== (int) $currentCycle->id
                || ! $freshSet->allowsActor($freshActor)
                || (string) $session->get('practice_fixture_set_id') !== (string) $freshSet->getKey()
                || (int) $session->get('practice_fixture_set_actor_id') !== (int) $freshActor->getKey()) {
                throw new AuthorizationException('Office coordination practice scope is no longer active.');
            }

            $practiceSet = $freshSet;
        }

        $requiredCapabilities = is_array($capabilities) ? $capabilities : [$capabilities];
        if ($requiredCapabilities === []) {
            throw new AuthorizationException('Office coordination requires an explicit capability.');
        }

        foreach ($requiredCapabilities as $capability) {
            if (! $this->capabilities->decideFresh($freshActor, $capability, [
                'institution_id' => (int) $profile->institution_id,
                'office' => (string) $profile->office,
            ])->allowed) {
                throw new AuthorizationException('Office coordination capability is not granted.');
            }
        }

        $freshActor->setRelation('staffProfile', $profile);

        return new OfficeCoordinationActor(
            user: $freshActor,
            profile: $profile,
            currentCycle: $currentCycle,
            practiceFixtureSetId: $practiceSet?->getKey(),
        );
    }

    public function requireConversation(
        OfficeCoordinationActor $actor,
        string $conversationId,
        bool $write = false,
    ): OfficeCoordinationConversation {
        $conversation = OfficeCoordinationConversation::query()
            ->with('academicCycle')
            ->whereKey($conversationId)
            ->first();

        if ($conversation === null
            || $conversation->academicCycle === null
            || (int) $conversation->academicCycle->institution_id !== (int) $actor->profile->institution_id
            || ! in_array($actor->profile->office, [$conversation->origin_office, $conversation->recipient_office], true)
            || $conversation->practice_fixture_set_id !== $actor->practiceFixtureSetId
            || ! $this->isPartnerPair($conversation->origin_office, $conversation->recipient_office)) {
            throw (new ModelNotFoundException)->setModel(OfficeCoordinationConversation::class, [$conversationId]);
        }

        if ($conversation->practice_fixture_set_id !== null
            && ! PracticeFixtureSet::query()
                ->whereKey($conversation->practice_fixture_set_id)
                ->where('status', 'active')
                ->where('academic_cycle_id', $conversation->academic_cycle_id)
                ->where('institution_id', $actor->profile->institution_id)
                ->exists()) {
            throw (new ModelNotFoundException)->setModel(OfficeCoordinationConversation::class, [$conversationId]);
        }

        if ($write && (int) $conversation->academic_cycle_id !== (int) $actor->currentCycle->id) {
            throw new OfficeCoordinationConflict('Historical office coordination conversations are read-only.');
        }

        return $conversation;
    }

    public function assertContextVisible(
        OfficeCoordinationActor $actor,
        int $cycleId,
        ?string $contextType,
        ?int $contextId,
    ): void {
        if ($contextType === null && $contextId === null) {
            return;
        }

        if ($contextType === null || $contextId === null) {
            throw ValidationException::withMessages(['context_id' => 'A typed context reference must include its numeric identity.']);
        }

        $visible = match ($contextType) {
            'admission_attempt' => $this->visibleAttempt($actor, $cycleId, $contextId),
            'consultation_session' => $this->visibleConsultationSession($actor, $cycleId, $contextId),
            'office_inquiry' => $this->visibleOfficeInquiry($actor, $cycleId, $contextId),
            default => false,
        };

        if (! $visible) {
            throw ValidationException::withMessages(['context_id' => 'The selected reference is unavailable in this office scope.']);
        }
    }

    public function canOpenContext(
        OfficeCoordinationActor $actor,
        OfficeCoordinationConversation $conversation,
    ): bool {
        $contexts = [
            'admission_attempt' => $conversation->admission_attempt_id,
            'consultation_session' => $conversation->consultation_session_id,
            'office_inquiry' => $conversation->applicant_office_inquiry_id,
        ];
        $contextType = null;
        $contextId = null;

        foreach ($contexts as $type => $id) {
            if ($id === null) {
                continue;
            }
            if ($contextType !== null) {
                return false;
            }
            $contextType = $type;
            $contextId = (int) $id;
        }

        if ($contextType === null || $contextId === null) {
            return false;
        }

        return match ($contextType) {
            'admission_attempt' => $this->visibleAttempt($actor, (int) $conversation->academic_cycle_id, $contextId),
            'consultation_session' => $this->visibleConsultationSession($actor, (int) $conversation->academic_cycle_id, $contextId),
            'office_inquiry' => $this->visibleOfficeInquiry($actor, (int) $conversation->academic_cycle_id, $contextId),
            default => false,
        };
    }

    private function visibleAttempt(
        OfficeCoordinationActor $actor,
        int $cycleId,
        int $attemptId,
    ): bool {
        $attempt = AdmissionAttempt::query()
            ->whereKey($attemptId)
            ->where('academic_cycle_id', $cycleId)
            ->where('institution_id', $actor->profile->institution_id)
            ->first();
        $freshActor = User::query()->find($actor->user->getKey());

        return $attempt !== null
            && $freshActor !== null
            && $this->applicantVisibility->visibleAttempts($freshActor)->whereKey($attemptId)->exists();

    }

    private function visibleOfficeInquiry(
        OfficeCoordinationActor $actor,
        int $cycleId,
        int $inquiryId,
    ): bool {
        $inquiry = ApplicantOfficeInquiry::query()
            ->with('attempt')
            ->whereKey($inquiryId)
            ->where('academic_cycle_id', $cycleId)
            ->where('institution_id', $actor->profile->institution_id)
            ->first();

        if ($inquiry === null
            || $inquiry->office !== $actor->profile->office
            || $inquiry->attempt?->practice_fixture_set_id !== $actor->practiceFixtureSetId) {
            return false;
        }

        try {
            $this->officeInquiryAccess->assertRead($actor->user, $inquiry);

            return true;
        } catch (RuntimeException) {
            return false;
        }
    }

    private function visibleConsultationSession(
        OfficeCoordinationActor $actor,
        int $cycleId,
        int $sessionId,
    ): bool {
        if ($actor->practiceFixtureSetId !== null || $actor->profile->office !== 'guidance') {
            return false;
        }

        $scope = [
            'institution_id' => (int) $actor->profile->institution_id,
            'office' => 'guidance',
        ];
        $canSeeSessions = $this->capabilities->decideFresh(
            $actor->user,
            CapabilityCatalog::GUIDANCE_CONSULTATION_PLAN,
            $scope,
        )->allowed || $this->capabilities->decideFresh(
            $actor->user,
            CapabilityCatalog::GUIDANCE_CONSULTATION_DECIDE,
            $scope,
        )->allowed;

        if (! $canSeeSessions) {
            return false;
        }

        return ConsultationSession::query()
            ->whereKey($sessionId)
            ->where('academic_cycle_id', $cycleId)
            ->whereHas('academicCycle', fn ($cycle) => $cycle
                ->where('institution_id', $actor->profile->institution_id))
            ->exists();
    }

    private function isPartnerPair(string $originOffice, string $recipientOffice): bool
    {
        return in_array($originOffice, ['registrar', 'guidance'], true)
            && in_array($recipientOffice, ['registrar', 'guidance'], true)
            && $originOffice !== $recipientOffice;
    }
}
