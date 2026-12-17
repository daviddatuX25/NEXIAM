<?php

declare(strict_types=1);

use App\Staffing\Data\StaffIdentityData;

function staffIdentityDataFromFixtureLabel(string $label): StaffIdentityData
{
    $normalized = trim((string) preg_replace('/\s+/u', ' ', $label));
    $separator = mb_strpos($normalized, ' ');

    if ($separator === false) {
        return new StaffIdentityData($normalized, null, 'Fixture', null, null);
    }

    return new StaffIdentityData(
        firstName: mb_substr($normalized, 0, $separator),
        middleName: null,
        lastName: mb_substr($normalized, $separator + 1),
        suffix: null,
        credentials: null,
    );
}

/** @return array{first_name: string, middle_name: ?string, last_name: string, suffix: ?string} */
function staffNameFieldsFromFixtureLabel(string $label): array
{
    $identity = staffIdentityDataFromFixtureLabel($label);

    return [
        'first_name' => $identity->firstName,
        'middle_name' => $identity->middleName,
        'last_name' => $identity->lastName,
        'suffix' => $identity->suffix,
    ];
}
