<?php

declare(strict_types=1);

namespace App\Ai\Support;

/**
 * Extracts and strips Xiam mood markup from assistant responses, including malformed closings (`/>`, `>`).
 */
final class XiamMoodTag
{
    private const PATTERN = '/(?:<!--|<)\s*xiam:mood\s*=\s*(?:(["\'])([a-zA-Z0-9_-]+)\1|([a-zA-Z0-9_-]+))\s*(?:-->|\/>|>)/i';

    private const LEADING_PATTERN = '/\A(?:[ \t]*(?:<!--|<)\s*xiam:mood\s*=\s*(?:(["\'])[a-zA-Z0-9_-]+\1|[a-zA-Z0-9_-]+)\s*(?:-->|\/>|>)[ \t]*(?:\R)?)+/i';

    /**
     * @return array{content: string, mood: ?string}
     */
    public static function extractAndStrip(string $content, ?string $existingMood = null): array
    {
        $mood = is_string($existingMood) && trim($existingMood) !== ''
            ? strtolower(trim($existingMood))
            : null;

        if ($mood === null && preg_match(self::PATTERN, $content, $matches) === 1) {
            $rawMood = $matches[2] !== '' ? $matches[2] : ($matches[3] ?? '');
            if ($rawMood !== '') {
                $mood = strtolower($rawMood);
            }
        }

        $stripped = preg_replace(self::LEADING_PATTERN, '', $content) ?? $content;
        $stripped = preg_replace(self::PATTERN, '', $stripped) ?? $stripped;

        return [
            'content' => trim($stripped),
            'mood' => $mood,
        ];
    }
}
