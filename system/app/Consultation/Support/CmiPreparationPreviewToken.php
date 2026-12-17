<?php

namespace App\Consultation\Support;

use App\Models\Consultation\ConsultationSession;
use App\Models\User;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use JsonException;

final readonly class CmiPreparationPreviewToken
{
    private const VERSION = 'cmi-preparation-preview-v1';

    /**
     * @param  list<array{attempt_id:int,program_id:int,context_digest:string,assignment_id:int}>  $pairs
     */
    public function issue(User $actor, ConsultationSession $session, int $institutionId, int $cycleId, array $pairs): string
    {
        $payload = [
            'version' => self::VERSION,
            'actor_id' => (int) $actor->getKey(),
            'session_id' => (int) $session->getKey(),
            'institution_id' => $institutionId,
            'cycle_id' => $cycleId,
            'expires_at' => now()->addMinutes(5)->getTimestamp(),
            'nonce' => (string) Str::uuid(),
            'pairs' => $this->canonicalPairs($pairs, includeAssignment: true),
        ];
        $encoded = rtrim(strtr(base64_encode(json_encode($payload, JSON_THROW_ON_ERROR | JSON_UNESCAPED_SLASHES)), '+/', '-_'), '=');

        return $encoded.'.'.hash_hmac('sha256', $encoded, (string) config('app.key'));
    }

    /**
     * @param  list<array{attempt_id:int,program_id:int,context_digest:string,reviewed_new_attempt?:bool}>  $submittedPairs
     * @return list<array{attempt_id:int,program_id:int,context_digest:string,assignment_id:int,reviewed_new_attempt:bool}>
     */
    public function verify(
        string $token,
        User $actor,
        ConsultationSession $session,
        int $institutionId,
        int $cycleId,
        array $submittedPairs,
    ): array {
        if (count($submittedPairs) > 50 || $this->hasDuplicates($submittedPairs)) {
            throw ValidationException::withMessages(['pairs' => 'Select no more than 50 unique explicit student/course pairs.']);
        }
        $parts = explode('.', $token);
        if (count($parts) !== 2 || $parts[0] === '' || preg_match('/^[a-f0-9]{64}$/D', $parts[1]) !== 1
            || ! hash_equals(hash_hmac('sha256', $parts[0], (string) config('app.key')), $parts[1])) {
            throw ValidationException::withMessages(['preview_token' => 'The CMI preparation preview is invalid or expired. Review the exact pairs again.']);
        }

        $encoded = strtr($parts[0], '-_', '+/');
        $encoded .= str_repeat('=', (4 - strlen($encoded) % 4) % 4);
        $decoded = base64_decode($encoded, true);
        if (! is_string($decoded)) {
            throw ValidationException::withMessages(['preview_token' => 'The CMI preparation preview is invalid or expired. Review the exact pairs again.']);
        }
        try {
            $payload = json_decode($decoded, true, 512, JSON_THROW_ON_ERROR);
        } catch (JsonException) {
            throw ValidationException::withMessages(['preview_token' => 'The CMI preparation preview is invalid or expired. Review the exact pairs again.']);
        }
        if (! is_array($payload)
            || ($payload['version'] ?? null) !== self::VERSION
            || (int) ($payload['actor_id'] ?? 0) !== (int) $actor->getKey()
            || (int) ($payload['session_id'] ?? 0) !== (int) $session->getKey()
            || (int) ($payload['institution_id'] ?? 0) !== $institutionId
            || (int) ($payload['cycle_id'] ?? 0) !== $cycleId
            || ! is_int($payload['expires_at'] ?? null)
            || $payload['expires_at'] <= now()->getTimestamp()
            || ! is_string($payload['nonce'] ?? null)
            || ! Str::isUuid($payload['nonce'])
            || ! is_array($payload['pairs'] ?? null)) {
            throw ValidationException::withMessages(['preview_token' => 'The CMI preparation preview is invalid or expired. Review the exact pairs again.']);
        }

        $previewIdentities = $this->canonicalPairs($payload['pairs'], includeAssignment: true);
        $submittedIdentities = $this->canonicalPairs($submittedPairs, includeAssignment: false);
        $pinnedIdentities = array_map(static fn (array $pair): array => [
            'attempt_id' => $pair['attempt_id'],
            'program_id' => $pair['program_id'],
            'context_digest' => $pair['context_digest'],
            'reviewed_new_attempt' => $pair['reviewed_new_attempt'],
        ], $previewIdentities);
        if ($pinnedIdentities !== $submittedIdentities) {
            throw ValidationException::withMessages(['pairs' => 'The submitted pairs do not exactly match this preview. Review the exact pairs again.']);
        }

        return $previewIdentities;
    }

    /** @param list<array<string,mixed>> $pairs */
    private function hasDuplicates(array $pairs): bool
    {
        $identities = [];
        foreach ($pairs as $pair) {
            $identity = (int) ($pair['attempt_id'] ?? 0).':'.(int) ($pair['program_id'] ?? 0);
            if (isset($identities[$identity])) {
                return true;
            }
            $identities[$identity] = true;
        }

        return false;
    }

    /** @param list<array<string,mixed>> $pairs @return list<array<string,int|string|bool>> */
    private function canonicalPairs(array $pairs, bool $includeAssignment): array
    {
        $canonical = [];
        foreach ($pairs as $pair) {
            $reviewedNewAttempt = is_array($pair) ? ($pair['reviewed_new_attempt'] ?? false) : false;
            if (! is_array($pair)
                || ! is_int($pair['attempt_id'] ?? null)
                || ! is_int($pair['program_id'] ?? null)
                || ! is_string($pair['context_digest'] ?? null)
                || preg_match('/^[a-f0-9]{64}$/D', $pair['context_digest']) !== 1
                || ! is_bool($reviewedNewAttempt)
                || ($includeAssignment && (! is_int($pair['assignment_id'] ?? null) || $pair['assignment_id'] < 1))) {
                throw ValidationException::withMessages(['pairs' => 'The CMI preparation pair identities are malformed.']);
            }
            $identity = [
                'attempt_id' => $pair['attempt_id'],
                'program_id' => $pair['program_id'],
                'context_digest' => $pair['context_digest'],
                'reviewed_new_attempt' => $reviewedNewAttempt,
            ];
            if ($includeAssignment) {
                $identity['assignment_id'] = $pair['assignment_id'];
            }
            $canonical[] = $identity;
        }
        usort($canonical, static fn (array $left, array $right): int => [
            $left['attempt_id'], $left['program_id'], $left['context_digest'], $left['reviewed_new_attempt'],
        ] <=> [
            $right['attempt_id'], $right['program_id'], $right['context_digest'], $right['reviewed_new_attempt'],
        ]);

        return $canonical;
    }
}
