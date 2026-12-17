<?php

namespace App\Consultation\Actions;

use App\AdmissionEngine\Exceptions\BenchmarkDraftConflict;
use App\AdmissionEngine\Queries\CmiCourseStatusProjection;
use App\AdmissionEngine\Support\CmiContextBuilder;
use App\Consultation\Support\CmiPreparationPreviewToken;
use App\Consultation\Support\CmiPreparationSessionAccess;
use App\Consultation\Support\ConsultationSessionPresenter;
use App\Models\Admission\AdmissionAttempt;
use App\Models\Consultation\ConsultationAssignment;
use App\Models\Consultation\ConsultationSession;
use App\Models\Foundation\Program;
use App\Models\User;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Validation\ValidationException;

final readonly class PreviewCmiPreparationPairs
{
    public function __construct(
        private CmiPreparationSessionAccess $sessionAccess,
        private CmiPreparationPreviewToken $tokens,
        private CmiContextBuilder $context,
        private CmiCourseStatusProjection $statuses,
        private ConsultationSessionPresenter $presenter,
    ) {}

    /** @param list<array{attempt_id:int,program_id:int,context_digest:string,reviewed_new_attempt?:bool}> $pairs @return array<string,mixed> */
    public function handle(User $actor, ConsultationSession $session, array $pairs): array
    {
        if (count($pairs) < 1 || count($pairs) > 50 || $this->hasDuplicates($pairs)) {
            throw ValidationException::withMessages(['pairs' => 'Select 1–50 unique explicit student/course pairs.']);
        }
        $scope = $this->sessionAccess->authorize($actor, $session);
        $freshSession = $scope['session'];
        $cycle = $scope['cycle'];
        $institutionId = $scope['institution_id'];
        $previewPairs = [];
        $responsePairs = [];

        foreach ($pairs as $pair) {
            $attempt = AdmissionAttempt::query()
                ->whereKey($pair['attempt_id'])
                ->where('institution_id', $institutionId)
                ->where('academic_cycle_id', $cycle->getKey())
                ->forWorkspace()
                ->firstOrFail();
            $assignment = ConsultationAssignment::query()
                ->active()
                ->where('consultation_session_id', $freshSession->getKey())
                ->where('admission_attempt_id', $attempt->getKey())
                ->first();
            if ($assignment === null) {
                throw new BenchmarkDraftConflict('cmi_assignment_stale', 'The selected student is no longer actively assigned to this Release Day session.');
            }
            $program = Program::query()
                ->whereKey($pair['program_id'])
                ->where('institution_id', $institutionId)
                ->firstOrFail();
            $projected = $this->context->captureComparison(
                $actor,
                $attempt,
                $program,
                onFresh: fn (array $freshCapture): array => [
                    'capture' => $freshCapture,
                    'course' => $this->statuses->projectCapture($actor, $attempt, $program, $freshCapture),
                ],
            );
            $course = $projected['course'];
            if (! is_string($course['context_digest'] ?? null)
                || ! hash_equals((string) $pair['context_digest'], $course['context_digest'])) {
                throw new BenchmarkDraftConflict('cmi_pair_context_stale', 'The selected course context changed. Review the current course status and preview again.');
            }
            if (($course['eligibility']['status'] ?? null) !== 'eligible') {
                throw new BenchmarkDraftConflict('cmi_pair_unavailable', 'Only currently eligible student/course pairs can be prepared.');
            }
            $reviewedNewAttempt = ($pair['reviewed_new_attempt'] ?? false) === true;
            $isUncertain = ($course['latest_attempt']['state'] ?? null) === 'uncertain';
            if ($isUncertain && ! $reviewedNewAttempt) {
                throw new BenchmarkDraftConflict('cmi_review_required', 'This pair has an uncertain execution. Its original actor must explicitly review a new attempt.');
            }
            if ($reviewedNewAttempt && ! $isUncertain && $course['current_result'] === null) {
                throw new BenchmarkDraftConflict('cmi_reviewed_attempt_stale', 'The selected pair is no longer uncertain. Review its current state before preparing again.');
            }
            if ($reviewedNewAttempt && $isUncertain && ($course['review_retry_allowed'] ?? false) !== true) {
                throw new AuthorizationException('Only the original execution actor may start this reviewed new attempt.');
            }

            $identity = [
                'attempt_id' => (int) $attempt->getKey(),
                'program_id' => (int) $program->getKey(),
                'context_digest' => $course['context_digest'],
                'assignment_id' => (int) $assignment->getKey(),
                'reviewed_new_attempt' => $reviewedNewAttempt,
            ];
            $previewPairs[] = $identity;
            $responsePairs[] = [
                'attempt_id' => (int) $attempt->getKey(),
                'program_id' => (int) $program->getKey(),
                'application_no' => (string) $attempt->reference_code,
                'applicant_name' => $this->presenter->attemptName($attempt),
                'program_code' => (string) $program->code,
                'program_name' => (string) $program->name,
                'context_digest' => $course['context_digest'],
                'reviewed_new_attempt' => $reviewedNewAttempt,
            ];
        }

        return [
            'preview_token' => $this->tokens->issue($actor, $freshSession, $institutionId, (int) $cycle->getKey(), $previewPairs),
            'pair_count' => count($responsePairs),
            'pairs' => $responsePairs,
        ];
    }

    /** @param list<array{attempt_id:int,program_id:int,context_digest:string}> $pairs */
    private function hasDuplicates(array $pairs): bool
    {
        $seen = [];
        foreach ($pairs as $pair) {
            $identity = (int) $pair['attempt_id'].':'.(int) $pair['program_id'];
            if (isset($seen[$identity])) {
                return true;
            }
            $seen[$identity] = true;
        }

        return false;
    }
}
