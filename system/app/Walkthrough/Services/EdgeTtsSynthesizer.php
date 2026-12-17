<?php

declare(strict_types=1);

namespace App\Walkthrough\Services;

use Illuminate\Support\Facades\File;
use Symfony\Component\Process\Process;

class EdgeTtsSynthesizer
{
    public const MAX_TEXT_LENGTH = 900;

    public static function normalizeText(string $raw): string
    {
        $clean = str_replace('▍', '', $raw);
        $collapsed = preg_replace('/\s+/u', ' ', trim($clean));

        return is_string($collapsed) ? trim($collapsed) : trim($clean);
    }

    public static function cacheKey(string $locale, string $normalizedText): string
    {
        $lang = self::normalizeLocale($locale);

        return substr(hash('sha256', "{$lang}|{$normalizedText}"), 0, 16);
    }

    public static function normalizeLocale(string $locale): string
    {
        $parts = explode('-', strtolower(trim($locale)));

        return $parts[0] !== '' ? $parts[0] : 'en';
    }

    public function voiceForLocale(string $locale): string
    {
        $lang = self::normalizeLocale($locale);
        $voices = config('walkthrough.voices', []);

        if (is_array($voices) && isset($voices[$lang]) && is_string($voices[$lang]) && $voices[$lang] !== '') {
            return $voices[$lang];
        }

        if ($lang === 'fil') {
            return 'fil-PH-AngeloNeural';
        }

        $defaultVoice = config('walkthrough.voice_id', 'en-US-AndrewNeural');

        return is_string($defaultVoice) && $defaultVoice !== '' ? $defaultVoice : 'en-US-AndrewNeural';
    }

    /**
     * Resolve or synthesize an MP3 audio clip via Edge TTS (`en-US-AndrewNeural` for EN, `fil-PH-AngeloNeural` for FIL).
     */
    public function synthesize(string $rawText, string $locale = 'en'): ?string
    {
        $normalized = self::normalizeText($rawText);
        if ($normalized === '' || mb_strlen($normalized, 'UTF-8') > self::MAX_TEXT_LENGTH) {
            return null;
        }

        $lang = self::normalizeLocale($locale);
        $hash = self::cacheKey($lang, $normalized);

        $staticPath = public_path("audio/xiam/{$lang}/{$hash}.mp3");
        if ($this->isValidAudioFile($staticPath)) {
            return $staticPath;
        }

        $voice = $this->voiceForLocale($lang);
        $voiceSlug = preg_replace('/[^A-Za-z0-9._-]+/', '-', $voice) ?: 'default';
        $cacheDir = storage_path("app/xiam-voice-cache/{$lang}/{$voiceSlug}");
        $cachedPath = "{$cacheDir}/{$hash}.mp3";
        if ($this->isValidAudioFile($cachedPath)) {
            return $cachedPath;
        }

        $binary = $this->resolveBinary();
        if ($binary === null) {
            return null;
        }

        File::ensureDirectoryExists($cacheDir);
        $tmpPath = "{$cachedPath}.tmp.".getmypid();

        try {
            $process = new Process([
                $binary,
                '--voice',
                $voice,
                '--text',
                $normalized,
                '--write-media',
                $tmpPath,
            ]);
            $process->setTimeout(20);
            $process->run();

            if (! $process->isSuccessful() || ! $this->isValidAudioFile($tmpPath)) {
                @unlink($tmpPath);

                return null;
            }

            if (! @rename($tmpPath, $cachedPath)) {
                if (! $this->isValidAudioFile($cachedPath)) {
                    @unlink($tmpPath);

                    return null;
                }
                @unlink($tmpPath);
            }

            return $this->isValidAudioFile($cachedPath) ? $cachedPath : null;
        } catch (\Throwable) {
            @unlink($tmpPath);

            return null;
        }
    }

    public function resolveBinary(): ?string
    {
        $configured = config('walkthrough.edge_tts_bin');
        $candidates = array_filter([
            is_string($configured) && $configured !== '' ? $configured : null,
            '/opt/edge-tts/bin/edge-tts',
            '/tmp/.nexiam-edge-tts-venv/bin/edge-tts',
            '/usr/local/bin/edge-tts',
            '/usr/bin/edge-tts',
        ]);

        foreach ($candidates as $candidate) {
            if (is_file($candidate) && is_executable($candidate)) {
                return $candidate;
            }
        }

        return null;
    }

    private function isValidAudioFile(string $path): bool
    {
        return is_file($path) && (@filesize($path) ?: 0) >= 128;
    }
}
