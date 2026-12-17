<?php

namespace App\Admission\Support;

use App\Models\Admission\AdmissionAttempt;
use App\Models\Admission\ApplicantOfficeInquiry;
use App\Models\Admission\ApplicantOfficeInquiryDemoActor;
use App\Models\Foundation\AcademicCycle;
use App\Models\User;
use Illuminate\Support\Collection;
use RuntimeException;

final class ApplicantOfficeInquiryHandlingSupport
{
    public function __construct(private readonly ApplicantOfficeInquiryAccess $access) {}

    /**
     * @return array{actor: User, attempt: ?AdmissionAttempt, inquiry: ApplicantOfficeInquiry}
     */
    public function lockForStaff(User $actor, int $inquiryId): array
    {
        if ($inquiryId <= 0) {
            throw new RuntimeException('office_inquiry_not_found');
        }

        User::query()->whereKey($actor->getKey())->lockForUpdate()->first();
        $freshActor = $this->access->actor($actor);
        if ($freshActor->getRelation('officeInquiryDemoActor')->actor_type !== ApplicantOfficeInquiryDemoActor::TYPE_STAFF) {
            throw new RuntimeException('office_inquiry_not_found');
        }

        $attemptId = ApplicantOfficeInquiry::query()->whereKey($inquiryId)->value('admission_attempt_id');
        $attempt = $attemptId === null
            ? null
            : AdmissionAttempt::query()->whereKey($attemptId)->lockForUpdate()->first();
        $inquiry = ApplicantOfficeInquiry::query()->whereKey($inquiryId)->lockForUpdate()->first();
        if ($inquiry === null
            || (string) $inquiry->admission_attempt_id !== (string) $attemptId
            || ($attemptId !== null && ($attempt === null || (string) $attempt->getKey() !== (string) $inquiry->admission_attempt_id))) {
            throw new RuntimeException('office_inquiry_not_found');
        }

        $this->access->assertRead($freshActor, $inquiry);

        return ['actor' => $freshActor, 'attempt' => $attempt, 'inquiry' => $inquiry];
    }

    /**
     * @return Collection<int, User>
     */
    public function eligibleHandlers(ApplicantOfficeInquiry $inquiry): Collection
    {
        if ($inquiry->admission_attempt_id !== null) {
            $attempt = AdmissionAttempt::query()->find($inquiry->admission_attempt_id);

            return $attempt === null
                ? collect()
                : $this->access->officeStaffFor($attempt, (string) $inquiry->office);
        }

        $cycle = AcademicCycle::query()->find($inquiry->academic_cycle_id);

        return $cycle === null
            ? collect()
            : $this->access->officeStaffForCycle((int) $inquiry->institution_id, $cycle, (string) $inquiry->office);
    }
}
