<?php

namespace App\Communications\OfficeCoordination\Support;

use App\Authorization\CapabilityAuthorizer;
use App\Authorization\CapabilityCatalog;
use App\Models\Auth\StaffAuthenticationState;
use App\Models\Communications\OfficeCoordinationConversation;
use App\Models\Communications\OfficeCoordinationMessage;
use App\Models\Foundation\AcademicCycle;
use App\Models\StaffProfile;
use App\Models\User;
use App\Notifications\NotificationDelivery;
use App\Notifications\NotificationIntent;
use App\Notifications\NotificationIntentDispatcher;
use App\Testing\PracticeFixtureSet;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use RuntimeException;

final class OfficeCoordinationNotice
{
    private const EVENT = 'communications.office_coordination_message.v1';

    private const TEMPLATE = 'communications.office_coordination_message';

    public function __construct(
        private readonly CapabilityAuthorizer $capabilities,
        private readonly NotificationIntentDispatcher $dispatcher,
    ) {}

    public function dispatchMessage(
        OfficeCoordinationConversation $conversation,
        OfficeCoordinationMessage $message,
        User $sender,
    ): void {
        if (DB::transactionLevel() < 1) {
            throw new RuntimeException('office_coordination_transaction_required');
        }
        if ((string) $message->conversation_id !== (string) $conversation->getKey()
            || (string) $message->sender_user_id !== (string) $sender->getKey()
            || (int) $message->sequence < 1
            || (int) $message->sequence > (int) $conversation->latest_sequence) {
            throw new RuntimeException('office_coordination_message_not_found');
        }

        $recipientOffice = $this->receivingOffice($conversation, $message);
        if ($recipientOffice === null) {
            throw new RuntimeException('office_coordination_sender_office_invalid');
        }
        $recipients = $this->eligibleRecipients($conversation, $recipientOffice, $sender->getKey());
        if ($recipients->isEmpty()) {
            return;
        }

        $intent = NotificationIntent::v1(self::EVENT, self::TEMPLATE, [
            'conversation_id' => (string) $conversation->getKey(),
            'message_id' => (string) $message->getKey(),
            'institution_id' => (string) $conversation->academicCycle?->institution_id,
            'academic_cycle_id' => (string) $conversation->academic_cycle_id,
            'practice_fixture_set_id' => $conversation->practice_fixture_set_id === null
                ? null
                : (string) $conversation->practice_fixture_set_id,
            'origin_office' => (string) $conversation->origin_office,
            'recipient_office' => (string) $conversation->recipient_office,
            'sequence' => (string) $message->sequence,
            'subject' => 'New office coordination message',
            'body' => 'A new message is available in office coordination.',
            'action_label' => 'View Messages',
            'action_url' => route('communications.messages.index', ['group' => 'coordination', 'conversation_id' => $conversation->getKey()], false),
        ], [NotificationDelivery::CHANNEL_IN_APP]);
        $deliveries = $this->dispatcher->dispatch($intent, $this->eventId($conversation, $message), $recipients, [NotificationDelivery::CHANNEL_IN_APP]);
        NotificationIntentDispatcher::enqueueAfterCommit($deliveries);
    }

    public function isCurrent(NotificationDelivery $delivery): bool
    {
        if ($delivery->event_type !== self::EVENT
            || $delivery->template_key !== self::TEMPLATE
            || (int) $delivery->event_version !== 1
            || $delivery->channel !== NotificationDelivery::CHANNEL_IN_APP
            || $delivery->recipient_type !== User::class) {
            return false;
        }

        if (! is_array($delivery->payload)) {
            return false;
        }
        $payload = $delivery->payload;
        if (($payload['subject'] ?? null) !== 'New office coordination message'
            || ($payload['body'] ?? null) !== 'A new message is available in office coordination.'
            || ($payload['action_label'] ?? null) !== 'View Messages') {
            return false;
        }
        foreach (['institution_id', 'academic_cycle_id', 'sequence'] as $key) {
            $value = $payload[$key] ?? null;
            if ((! is_string($value) && ! is_int($value)) || ! $this->validId((string) $value)) {
                return false;
            }
        }
        if (! is_string($payload['conversation_id'] ?? null)
            || ! Str::isUuid($payload['conversation_id'])
            || ! is_string($payload['message_id'] ?? null)
            || ! Str::isUuid($payload['message_id'])
            || ! in_array($payload['origin_office'] ?? null, ['registrar', 'guidance'], true)
            || ! in_array($payload['recipient_office'] ?? null, ['registrar', 'guidance'], true)
            || $payload['origin_office'] === $payload['recipient_office']
            || ! $this->validId((string) $delivery->recipient_id)) {
            return false;
        }

        $practiceSetId = $payload['practice_fixture_set_id'] ?? null;
        if ($practiceSetId !== null && (! is_string($practiceSetId) || $practiceSetId === '')) {
            return false;
        }

        $conversation = OfficeCoordinationConversation::query()
            ->whereKey($payload['conversation_id'])
            ->where('academic_cycle_id', $payload['academic_cycle_id'])
            ->where('origin_office', $payload['origin_office'])
            ->where('recipient_office', $payload['recipient_office'])
            ->where('practice_fixture_set_id', $practiceSetId)
            ->first();
        if ($conversation === null) {
            return false;
        }

        $message = OfficeCoordinationMessage::query()
            ->whereKey($payload['message_id'])
            ->where('conversation_id', $conversation->getKey())
            ->where('sequence', $payload['sequence'])
            ->where('sequence', '<=', $conversation->latest_sequence)
            ->first();
        if ($message === null || (string) $message->sender_user_id === (string) $delivery->recipient_id
            || ! hash_equals($this->eventId($conversation, $message), (string) $delivery->event_id)) {
            return false;
        }

        $cycle = AcademicCycle::query()
            ->whereKey($conversation->academic_cycle_id)
            ->where('institution_id', $payload['institution_id'])
            ->where('is_active', true)
            ->first();
        if ($cycle === null) {
            return false;
        }

        $recipient = User::query()->find($delivery->recipient_id);

        $recipientOffice = $this->receivingOffice($conversation, $message);

        return $recipient !== null && $recipientOffice !== null
            && $this->isEligible($recipient, $cycle, $recipientOffice, $practiceSetId);
    }

    /** @return Collection<int, User> */
    private function eligibleRecipients(OfficeCoordinationConversation $conversation, string $recipientOffice, int|string $senderId): Collection
    {
        $cycle = AcademicCycle::query()->whereKey($conversation->academic_cycle_id)->where('is_active', true)->first();
        if ($cycle === null) {
            return collect();
        }

        $staff = StaffProfile::query()
            ->where('institution_id', $cycle->institution_id)
            ->where('office', $recipientOffice)
            ->where('active_cycle_code', $cycle->code)
            ->where('status', 'active')
            ->whereNull('deactivated_at')
            ->orderBy('user_id')
            ->get();

        return $staff->map(fn (StaffProfile $profile): ?User => User::query()->find($profile->user_id))
            ->filter(fn (?User $recipient): bool => $recipient !== null
                && (string) $recipient->getKey() !== (string) $senderId
                && $this->isEligible($recipient, $cycle, $recipientOffice, $conversation->practice_fixture_set_id))
            ->values();
    }

    private function isEligible(User $recipient, AcademicCycle $cycle, string $office, ?string $practiceSetId): bool
    {
        $recipient = User::query()->find($recipient->getKey());
        $profile = StaffProfile::query()->where('user_id', $recipient?->getKey())->first();
        $state = StaffAuthenticationState::query()->where('user_id', $recipient?->getKey())->first();
        if ($recipient === null || $recipient->applicantAccount()->exists()
            || $profile === null || ! $profile->isActive() || $profile->deactivated_at !== null
            || $profile->status !== 'active' || $profile->office !== $office
            || (int) $profile->institution_id !== (int) $cycle->institution_id
            || $profile->active_cycle_code !== $cycle->code
            || $state === null || ! $state->isOnboarded() || $state->must_change_password
            || ($state->mfa_required && ! $state->mfa_exempt && ! $state->hasConfirmedTwoFactor())
            || ! AcademicCycle::query()->whereKey($cycle->getKey())->where('institution_id', $profile->institution_id)->where('is_active', true)->exists()
            || ! $this->capabilities->decideFresh($recipient, CapabilityCatalog::OFFICE_COORDINATION_VIEW, [
                'institution_id' => (int) $profile->institution_id,
                'office' => $office,
            ])->allowed) {
            return false;
        }

        if ($practiceSetId === null) {
            return true;
        }
        if (! app()->environment(['local', 'testing'])) {
            return false;
        }
        $practiceSet = PracticeFixtureSet::query()
            ->whereKey($practiceSetId)
            ->where('institution_id', $cycle->institution_id)
            ->where('academic_cycle_id', $cycle->getKey())
            ->where('status', 'active')
            ->first();

        return $practiceSet !== null && $practiceSet->allowsActor($recipient);
    }

    private function receivingOffice(OfficeCoordinationConversation $conversation, OfficeCoordinationMessage $message): ?string
    {
        return match ($message->sender_office) {
            $conversation->origin_office => $conversation->recipient_office,
            $conversation->recipient_office => $conversation->origin_office,
            default => null,
        };
    }

    private function eventId(OfficeCoordinationConversation $conversation, OfficeCoordinationMessage $message): string
    {
        return hash('sha256', self::EVENT.':'.$conversation->getKey().':'.$message->getKey().':'.$message->sequence);
    }

    private function validId(string $id): bool
    {
        return preg_match('/^[1-9][0-9]*$/D', $id) === 1
            && strlen($id) <= strlen((string) PHP_INT_MAX)
            && (strlen($id) < strlen((string) PHP_INT_MAX) || strcmp($id, (string) PHP_INT_MAX) <= 0);
    }
}
