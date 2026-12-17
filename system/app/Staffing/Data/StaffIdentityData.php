<?php

declare(strict_types=1);

namespace App\Staffing\Data;

final readonly class StaffIdentityData
{
    public function __construct(
        public string $firstName,
        public ?string $middleName,
        public string $lastName,
        public ?string $suffix,
        public ?string $credentials,
    ) {
        if (trim($this->firstName) === '' || trim($this->lastName) === '') {
            throw new \InvalidArgumentException('Structured staff identity requires non-empty first and last names.');
        }
    }

    /** @param array{first_name: string, middle_name?: ?string, last_name: string, suffix?: ?string, credentials?: ?string} $data */
    public static function fromArray(array $data): self
    {
        return new self(
            firstName: $data['first_name'],
            middleName: $data['middle_name'] ?? null,
            lastName: $data['last_name'],
            suffix: $data['suffix'] ?? null,
            credentials: $data['credentials'] ?? null,
        );
    }

    public function fullName(): string
    {
        $parts = array_filter(
            [$this->firstName, $this->middleName, $this->lastName, $this->suffix],
            static fn (?string $part): bool => $part !== null && trim($part) !== '',
        );

        return implode(' ', array_map(static fn (string $part): string => trim($part), $parts));
    }

    /** @return array{first_name: string, middle_name: ?string, last_name: string, suffix: ?string, credentials: ?string} */
    public function profileAttributes(): array
    {
        return [
            'first_name' => trim($this->firstName),
            'middle_name' => $this->normalizeOptional($this->middleName),
            'last_name' => trim($this->lastName),
            'suffix' => $this->normalizeOptional($this->suffix),
            'credentials' => $this->normalizeOptional($this->credentials),
        ];
    }

    /** @return array{first_name: string, middle_name: ?string, last_name: string, suffix: ?string} */
    public function nameAttributes(): array
    {
        return [
            'first_name' => trim($this->firstName),
            'middle_name' => $this->normalizeOptional($this->middleName),
            'last_name' => trim($this->lastName),
            'suffix' => $this->normalizeOptional($this->suffix),
        ];
    }

    private function normalizeOptional(?string $value): ?string
    {
        $normalized = trim((string) $value);

        return $normalized === '' ? null : $normalized;
    }
}
