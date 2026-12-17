<?php

namespace App\Admission\Enums;

enum ApplicantStatusDeclarationResponse: string
{
    case Yes = 'yes';
    case No = 'no';
    case PreferNotToDisclose = 'prefer_not_to_disclose';

    /**
     * @return list<string>
     */
    public static function values(): array
    {
        return array_column(self::cases(), 'value');
    }
    public static function normalizeCulturalMinorityGroup(mixed $status, mixed $group): ?string
    {
        $response = $status instanceof self ? $status : (is_string($status) ? self::tryFrom($status) : null);
        if ($response !== self::Yes || ! is_string($group)) {
            return null;
        }

        $group = trim($group);

        return $group === '' ? null : $group;
    }


    public function label(): string
    {
        return match ($this) {
            self::Yes => 'Yes',
            self::No => 'No',
            self::PreferNotToDisclose => 'Prefer not to disclose',
        };
    }
}
