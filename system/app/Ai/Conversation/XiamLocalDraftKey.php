<?php

declare(strict_types=1);

namespace App\Ai\Conversation;

use App\Ai\Surface\SurfaceProfileKey;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Str;
use RuntimeException;
use Throwable;

final class XiamLocalDraftKey
{
    private const TTL_MINUTES = 15;

    private const LOCK_SECONDS = 15;

    private const LOCK_WAIT_SECONDS = 5;

    /**
     * @param  array{actor_id: string, actor_type: 'staff', institution_id: int, surface: string, session_id: string}  $scope
     * @return array{version: 1, id: string, key: string, expires_at: string}
     */
    public function forRequest(Request $request, array $scope): array
    {
        $fingerprint = $this->scopeFingerprint($request, $scope);
        $cacheKey = 'xiam:local-draft-key:'.hash('sha256', $fingerprint);

        try {
            return Cache::lock($cacheKey.':lock', self::LOCK_SECONDS)
                ->block(self::LOCK_WAIT_SECONDS, function () use ($cacheKey): array {
                    $encrypted = Cache::get($cacheKey);
                    if ($encrypted !== null) {
                        if (! is_string($encrypted) || $encrypted === '') {
                            throw new RuntimeException('mode_session_unavailable');
                        }

                        return $this->decode($encrypted);
                    }

                    $key = base64_encode(random_bytes(32));
                    $expiresAt = CarbonImmutable::now()->addMinutes(self::TTL_MINUTES);
                    $payload = [
                        'version' => 1,
                        'id' => (string) Str::uuid(),
                        'key' => $key,
                        'expires_at' => $expiresAt->toIso8601String(),
                    ];
                    $ciphertext = Crypt::encryptString(json_encode($payload, JSON_THROW_ON_ERROR));

                    if (! Cache::put($cacheKey, $ciphertext, $expiresAt)) {
                        throw new RuntimeException('mode_session_unavailable');
                    }

                    return $payload;
                });
        } catch (RuntimeException $exception) {
            if ($exception->getMessage() === 'mode_session_unavailable') {
                throw $exception;
            }

            throw new RuntimeException('mode_session_unavailable');
        } catch (Throwable) {
            throw new RuntimeException('mode_session_unavailable');
        }
    }

    /**
     * @param  array{actor_id: string, actor_type: 'staff', institution_id: int, surface: string, session_id: string}  $scope
     */
    private function scopeFingerprint(Request $request, array $scope): string
    {
        $actor = $request->user();
        $profile = $actor instanceof User ? $actor->staffProfile()->first() : null;
        $institutionId = $actor instanceof User ? $actor->actorScope()->institutionId : null;

        if (! $request->hasSession()
            || ! $actor instanceof User
            || (string) $actor->getAuthIdentifier() !== $scope['actor_id']
            || $scope['actor_type'] !== 'staff'
            || $scope['surface'] !== SurfaceProfileKey::Staff->value
            || $scope['session_id'] === ''
            || $scope['session_id'] !== $request->session()->getId()
            || $profile === null
            || ! $profile->isActive()
            || $scope['institution_id'] < 1
            || (int) $institutionId !== $scope['institution_id']) {
            throw new RuntimeException('surface_denied');
        }

        return implode("\0", [
            $scope['session_id'],
            $scope['actor_id'],
            $scope['actor_type'],
            (string) $scope['institution_id'],
            $scope['surface'],
        ]);
    }

    /** @return array{version: 1, id: string, key: string, expires_at: string} */
    private function decode(string $ciphertext): array
    {
        try {
            $payload = json_decode(Crypt::decryptString($ciphertext), true, flags: JSON_THROW_ON_ERROR);
            $key = is_array($payload) ? ($payload['key'] ?? null) : null;
            $decodedKey = is_string($key) ? base64_decode($key, true) : false;
            $expiresAtValue = is_array($payload) ? ($payload['expires_at'] ?? null) : null;

            if (! is_array($payload)
                || ($payload['version'] ?? null) !== 1
                || ! is_string($payload['id'] ?? null)
                || ! Str::isUuid($payload['id'])
                || ! is_string($decodedKey)
                || strlen($decodedKey) !== 32
                || ! is_string($expiresAtValue)) {
                throw new RuntimeException('mode_session_unavailable');
            }

            $expiresAt = CarbonImmutable::parse($expiresAtValue);
            if ($expiresAt->lessThanOrEqualTo(CarbonImmutable::now())) {
                throw new RuntimeException('mode_session_unavailable');
            }

            return [
                'version' => 1,
                'id' => $payload['id'],
                'key' => $key,
                'expires_at' => $expiresAt->toIso8601String(),
            ];
        } catch (Throwable) {
            throw new RuntimeException('mode_session_unavailable');
        }
    }
}
