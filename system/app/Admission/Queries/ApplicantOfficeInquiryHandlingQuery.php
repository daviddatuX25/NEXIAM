<?php

namespace App\Admission\Queries;

use App\Admission\Support\ApplicantOfficeInquiryAccess;
use App\Admission\Support\ApplicantOfficeInquiryHandlingSupport;
use App\Models\Admission\ApplicantOfficeInquiry;
use App\Models\Admission\ApplicantOfficeInquiryDemoActor;
use App\Models\User;
use RuntimeException;

final class ApplicantOfficeInquiryHandlingQuery
{
    public function __construct(
        private readonly ApplicantOfficeInquiryAccess $access,
        private readonly ApplicantOfficeInquiryHandlingSupport $support,
    ) {}

    /**
     * @return array{
     *     inquiry_id: string,
     *     status: string,
     *     predecessor_inquiry_id: ?string,
     *     handler_id: ?string,
     *     handler_version: string,
     *     handler_active: bool,
     *     handler_recoverable: bool,
     *     handler: ?array{id: string, name: ?string, claimed_at: ?string},
     *     last_released_at: ?string,
     *     can_claim: bool,
     *     can_release: bool
     * }
     */
    public function forInquiry(User $actor, int $inquiryId): array
    {
        $freshActor = $this->access->actor($actor);
        if ($freshActor->getRelation('officeInquiryDemoActor')->actor_type !== ApplicantOfficeInquiryDemoActor::TYPE_STAFF) {
            throw new RuntimeException('office_inquiry_not_found');
        }

        $inquiry = ApplicantOfficeInquiry::query()->whereKey($inquiryId)->first();
        if ($inquiry === null) {
            throw new RuntimeException('office_inquiry_not_found');
        }
        $this->access->assertRead($freshActor, $inquiry);

        $handlerId = $inquiry->handler_user_id === null ? null : (string) $inquiry->handler_user_id;
        $activeHandler = $handlerId === null
            ? null
            : $this->support->eligibleHandlers($inquiry)->firstWhere('id', $inquiry->handler_user_id);
        $handlerActive = $activeHandler !== null;
        $isCurrentHandler = $handlerId !== null && $handlerId === (string) $freshActor->getKey();
        $isOpen = $inquiry->status === ApplicantOfficeInquiry::STATUS_OPEN;

        return [
            'inquiry_id' => (string) $inquiry->getKey(),
            'status' => (string) $inquiry->status,
            'predecessor_inquiry_id' => $inquiry->predecessor_inquiry_id === null ? null : (string) $inquiry->predecessor_inquiry_id,
            'handler_id' => $handlerId,
            'handler_version' => (string) $inquiry->handler_version,
            'handler_active' => $handlerActive,
            'handler_recoverable' => $handlerId !== null && ! $handlerActive,
            'handler' => $handlerId === null ? null : [
                'id' => $handlerId,
                'name' => $activeHandler?->name,
                'claimed_at' => $inquiry->handler_claimed_at?->toISOString(),
            ],
            'last_released_at' => $inquiry->handler_released_at?->toISOString(),
            'can_claim' => $isOpen && ($handlerId === null || $isCurrentHandler || ! $handlerActive),
            'can_release' => $isOpen && $isCurrentHandler,
        ];
    }
}
