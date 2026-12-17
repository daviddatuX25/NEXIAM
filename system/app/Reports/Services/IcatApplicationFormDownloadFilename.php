<?php

declare(strict_types=1);

namespace App\Reports\Services;

use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use RuntimeException;

final class IcatApplicationFormDownloadFilename
{
    public const DEFAULT_PATTERN = '{{application_number}} - ICAT Application Form';

    public const MAX_PATTERN_LENGTH = 160;

    public const MISSING_APPLICATION_NUMBER = 'icat_application_number_missing';

    private const MAX_FILENAME_STEM_LENGTH = 180;

    /**
     * @return list<array{name:string,label:string,optional:bool}>
     */
    public function editorTokens(): array
    {
        return [
            ['name' => 'application_number', 'label' => 'Application Number', 'optional' => false],
            ['name' => 'applicant_name', 'label' => 'Applicant Name', 'optional' => true],
        ];
    }

    public function validatePattern(?string $pattern): string
    {
        $pattern = trim($pattern ?? '');
        if ($pattern === '') {
            return self::DEFAULT_PATTERN;
        }

        if (strlen($pattern) > self::MAX_PATTERN_LENGTH
            || preg_match('/[\x00-\x1F\x7F]/', $pattern) === 1
            || preg_match('/[\/\\\\:]/', $pattern) === 1
            || str_contains($pattern, '..')
            || preg_match('~[^A-Za-z0-9 _.\-{}]~', $pattern) === 1
            || preg_match('/\.pdf$/i', $pattern) === 1) {
            $this->invalidPattern();
        }

        preg_match_all('/\{\{([A-Za-z][A-Za-z0-9_]*)\}\}/', $pattern, $matches);
        $literalText = preg_replace('/\{\{[A-Za-z][A-Za-z0-9_]*\}\}/', '', $pattern);
        $tokens = $matches[1] ?? [];

        if ($tokens === []
            || str_contains((string) $literalText, '{')
            || str_contains((string) $literalText, '}')
            || ! in_array('application_number', $tokens, true)) {
            $this->invalidPattern();
        }

        foreach ($tokens as $token) {
            if (! in_array($token, ['application_number', 'applicant_name'], true)) {
                $this->invalidPattern();
            }
        }

        return $pattern;
    }

    /**
     * @param  array<string, mixed>  $fields
     */
    public function resolve(?string $pattern, array $fields): string
    {
        $pattern = $this->validatePattern($pattern);
        $applicationNumber = $fields['application_number'] ?? null;

        if (! is_scalar($applicationNumber) || trim((string) $applicationNumber) === '') {
            throw new RuntimeException(self::MISSING_APPLICATION_NUMBER);
        }

        $sanitizedApplicationNumber = $this->sanitizeComponent((string) $applicationNumber);
        if ($sanitizedApplicationNumber === '' || preg_match('/[A-Za-z0-9]/', $sanitizedApplicationNumber) !== 1) {
            throw new RuntimeException(self::MISSING_APPLICATION_NUMBER);
        }

        $applicationNumberMarker = "\x01NEXIAM_APPLICATION_NUMBER\x02";
        $resolved = preg_replace_callback(
            '/\{\{(application_number|applicant_name)\}\}/',
            function (array $match) use ($fields, $applicationNumberMarker): string {
                if ($match[1] === 'application_number') {
                    return $applicationNumberMarker;
                }

                $value = $fields[$match[1]] ?? '';
                if (! is_scalar($value)) {
                    return '';
                }

                return trim($this->sanitizeComponent((string) $value), '-_');
            },
            $pattern,
        );

        if (! is_string($resolved)) {
            throw new RuntimeException(self::MISSING_APPLICATION_NUMBER);
        }

        $resolved = preg_replace('/(?:\s*[-_.]\s*){2,}/', ' - ', $resolved) ?? $resolved;
        $resolved = preg_replace('/\s+/', ' ', $resolved) ?? $resolved;
        $stem = trim($resolved, " ._-");
        $stem = str_replace($applicationNumberMarker, $sanitizedApplicationNumber, $stem);
        $stem = Str::ascii($stem);
        $stem = preg_replace('/[^A-Za-z0-9 _.-]+/', '-', $stem) ?? '';

        if ($stem === '' || strlen($stem) > self::MAX_FILENAME_STEM_LENGTH) {
            $this->invalidResolvedFilename();
        }

        $filename = $stem.'.pdf';
        if (! $this->isSafePdfFilename($filename)) {
            $this->invalidResolvedFilename();
        }

        return $filename;
    }

    public function genericTemplateFilename(?string $templateName): string
    {
        $stem = Str::ascii(trim((string) $templateName));
        $stem = preg_replace('/[^A-Za-z0-9_-]+/', '-', $stem) ?? '';
        $stem = trim(substr($stem, 0, 140), '-_');

        return ($stem !== '' ? $stem : 'document').'.pdf';
    }

    public function isSafePdfFilename(mixed $filename): bool
    {
        return is_string($filename)
            && strlen($filename) <= self::MAX_FILENAME_STEM_LENGTH + 4
            && preg_match('/^[A-Za-z0-9][A-Za-z0-9 _.-]*\.pdf$/D', $filename) === 1
            && ! str_contains($filename, '..');
    }

    private function sanitizeComponent(string $value): string
    {
        $value = Str::ascii(trim($value));

        return preg_replace('/[^A-Za-z0-9_-]+/', '-', $value) ?? '';
    }

    private function invalidResolvedFilename(): never
    {
        throw ValidationException::withMessages([
            'download_filename_template' => 'The resolved filename is too long or unsafe. Shorten its static text or remove the optional Applicant Name token; the Application Number will not be truncated.',
        ]);
    }

    private function invalidPattern(): never
    {
        throw ValidationException::withMessages([
            'download_filename_template' => 'Use the Application Number token and optional Applicant Name token with plain filename text only. Paths, unknown tokens, controls, and patterns over 160 characters are not allowed.',
        ]);
    }
}
