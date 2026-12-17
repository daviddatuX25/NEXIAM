<?php

namespace App\Examination\Support;

use App\Models\Examination\ExamSession;
use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;
use InvalidArgumentException;
use RuntimeException;

/** Keeps published appointment times separate from mutable conduct deadlines. */
final class PublishedExamInterval
{
    public const UNAVAILABLE_GUIDANCE = 'The published examination interval cannot be confirmed. Contact Guidance before copying any permit date or time.';

    /** @return array<string,int|string> */
    public static function capture(ExamSession $session, CarbonInterface $publishedAt, int $publicationVersion, int $scheduleVersion): array
    {
        $start = $session->starts_at;
        $end = $session->effective_end_at;
        if ((int) $session->getKey() < 1 || (int) $session->academic_cycle_id < 1
            || (int) $session->academicCycle?->institution_id < 1
            || $start === null || $end === null || ! $end->gt($start)
            || $publicationVersion < 1 || $scheduleVersion < $publicationVersion) {
            throw new RuntimeException('The published examination interval is unavailable.');
        }

        return [
            'schema_version' => 1,
            'session_id' => (int) $session->getKey(),
            'academic_cycle_id' => (int) $session->academic_cycle_id,
            'institution_id' => (int) $session->academicCycle->institution_id,
            'publication_version' => $publicationVersion,
            'schedule_version' => $scheduleVersion,
            'published_at' => $publishedAt->toIso8601String(),
            'starts_at' => $start->toIso8601String(),
            'ends_at' => $end->toIso8601String(),
        ];
    }

    /** @return array<string,int|string|null>|null */
    public static function captureBeforeConduct(ExamSession $session, CarbonInterface $capturedAt): ?array
    {
        if ($session->published_schedule_snapshot !== null || self::resolve($session) === null) {
            return null;
        }
        $publicationVersion = $session->notification_policy_snapshot['session_version'] ?? null;

        return [
            'schema_version' => 1,
            'source' => 'pre_conduct_current_interval',
            'session_id' => (int) $session->getKey(),
            'academic_cycle_id' => (int) $session->academic_cycle_id,
            'institution_id' => (int) $session->academicCycle->institution_id,
            'published_at' => $session->published_at->toIso8601String(),
            'publication_version' => is_int($publicationVersion) && $publicationVersion > 0 ? $publicationVersion : null,
            'capture_version' => $session->version + 1,
            'captured_at' => $capturedAt->toIso8601String(),
            'schedule_version' => $session->version + 1,
            'starts_at' => $session->starts_at->toIso8601String(),
            'ends_at' => $session->effective_end_at->toIso8601String(),
        ];
    }

    /** @return array{starts_at:CarbonImmutable,ends_at:CarbonImmutable,identity:string}|null */
    public static function resolve(ExamSession $session): ?array
    {
        if (! in_array($session->status, [ExamSession::STATUS_PUBLISHED, ExamSession::STATUS_IN_PROGRESS, ExamSession::STATUS_COMPLETED], true)
            || $session->published_at === null || (int) $session->getKey() < 1
            || (int) $session->academic_cycle_id < 1 || (int) $session->academicCycle?->institution_id < 1) {
            return null;
        }
        $snapshot = $session->notification_policy_snapshot ?? [];
        $isLegacy = $session->published_schedule_snapshot === null;
        $capturedAt = null;
        $unstarted = $session->status === ExamSession::STATUS_PUBLISHED
            && $session->started_at === null && $session->closed_at === null;
        if ($isLegacy) {
            if (! $unstarted || $session->starts_at === null || $session->effective_end_at === null
                || ! $session->effective_end_at->gt($session->starts_at)) {
                return null;
            }
            $interval = [
                'source' => 'unstarted_legacy',
                'session_id' => (int) $session->getKey(),
                'academic_cycle_id' => (int) $session->academic_cycle_id,
                'institution_id' => (int) $session->academicCycle->institution_id,
                'published_at' => $session->published_at->toIso8601String(),
                'session_version' => (int) $session->version,
                'starts_at' => $session->starts_at->toIso8601String(),
                'ends_at' => $session->effective_end_at->toIso8601String(),
            ];
        } else {
            $interval = $session->published_schedule_snapshot;
            if (! is_array($interval) || ($interval['schema_version'] ?? null) !== 1
                || ($interval['state'] ?? 'published') !== 'published'
                || ($interval['session_id'] ?? null) !== (int) $session->getKey()
                || ($interval['academic_cycle_id'] ?? null) !== (int) $session->academic_cycle_id
                || ($interval['institution_id'] ?? null) !== (int) $session->academicCycle->institution_id
                || ! is_int($interval['schedule_version'] ?? null) || $interval['schedule_version'] < 1
                || $interval['schedule_version'] > (int) $session->version
                || ($interval['published_at'] ?? null) !== $session->published_at->toIso8601String()) {
                return null;
            }
            if (($interval['source'] ?? null) === 'pre_conduct_current_interval') {
                $capturedAt = self::instant($interval['captured_at'] ?? null);
                $publicationVersion = $interval['publication_version'] ?? null;
                if (! is_int($interval['capture_version'] ?? null) || $interval['capture_version'] < 1
                    || $interval['capture_version'] > $interval['schedule_version']
                    || $publicationVersion !== ($snapshot['session_version'] ?? null)
                    || ($publicationVersion !== null && (! is_int($publicationVersion) || $publicationVersion < 1 || $publicationVersion > $interval['capture_version']))
                    || $capturedAt === null || $capturedAt->lt($session->published_at)
                    || ($session->started_at !== null && $capturedAt->gt($session->started_at))) {
                    return null;
                }
            } elseif (isset($interval['source'])
                || ! is_int($interval['publication_version'] ?? null) || $interval['publication_version'] < 1
                || $interval['publication_version'] !== ($snapshot['session_version'] ?? null)
                || $interval['schedule_version'] < $interval['publication_version']) {
                return null;
            }
        }
        $start = self::instant($interval['starts_at'] ?? null);
        $end = self::instant($interval['ends_at'] ?? null);
        if ($start === null || $end === null || ! $end->gt($start)
            || $session->starts_at === null || ! $start->equalTo($session->starts_at)
            || ($unstarted && ($session->effective_end_at === null || ! $end->equalTo($session->effective_end_at)))) {
            return null;
        }

        $identityFields = [
            'schema_version' => 1,
            'state' => 'published',
            'source' => $isLegacy ? 'unstarted_legacy' : ($capturedAt === null ? 'publication' : 'pre_conduct_current_interval'),
            'session_id' => (int) $session->getKey(),
            'academic_cycle_id' => (int) $session->academic_cycle_id,
            'institution_id' => (int) $session->academicCycle->institution_id,
            'published_at' => CarbonImmutable::instance($session->published_at)->setTimezone('UTC')->toIso8601String(),
            'publication_version' => $isLegacy ? null : ($interval['publication_version'] ?? null),
            'schedule_version' => $isLegacy ? (int) $session->version : $interval['schedule_version'],
            'capture_version' => $capturedAt === null ? null : $interval['capture_version'],
            'captured_at' => $capturedAt?->setTimezone('UTC')->toIso8601String(),
            'starts_at' => $start->setTimezone('UTC')->toIso8601String(),
            'ends_at' => $end->setTimezone('UTC')->toIso8601String(),
        ];

        return [
            'starts_at' => $start,
            'ends_at' => $end,
            'identity' => hash('sha256', json_encode($identityFields, JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR)),
        ];
    }

    private static function instant(mixed $value): ?CarbonImmutable
    {
        if (! is_string($value) || preg_match('/\A[0-9]{4}-[0-9]{2}-[0-9]{2}T[0-9]{2}:[0-9]{2}:[0-9]{2}[+-][0-9]{2}:[0-9]{2}\z/', $value) !== 1) {
            return null;
        }
        try {
            $instant = CarbonImmutable::createFromFormat('!Y-m-d\TH:i:sP', $value);

            return $instant !== null && $instant->format('Y-m-d\TH:i:sP') === $value ? $instant : null;
        } catch (InvalidArgumentException) {
            return null;
        }
    }
}
