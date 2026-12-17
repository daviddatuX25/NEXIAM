<?php

use App\Models\Admission\AdmissionAttempt;
use App\Models\Admission\ApplicantIdentity;
use App\Models\Examination\ExamAssignment;
use App\Models\Examination\ExamSession;
use App\Models\Foundation\AcademicCycle;
use App\Models\Foundation\Room;
use App\Models\Reports\ReportTemplate;
use App\Reports\Services\IcatApplicationFormContext;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Validation\ValidationException;

it('keeps handwriting-only receipt and testing staff fields outside the scalar context', function (): void {
    [$attempt, $template] = makeIcatContextFixture();
    $fields = (new IcatApplicationFormContext)->forAttempt($attempt, $template)['fields'];

    expect($fields)->not->toHaveKeys(['received_by', 'received_date', 'testing_personnel']);
});

it('projects education facts only from the attempt and formats month/year without a day', function (string $type, array $values, array $expected): void {
    [$attempt, $template] = makeIcatContextFixture();
    $attempt->applicant_type = $type;
    foreach ($values as $field => $value) {
        $attempt->{$field} = $value;
    }
    $fields = (new IcatApplicationFormContext)->forAttempt($attempt, $template)['fields'];
    foreach ($expected as $field => $value) {
        expect($fields[$field])->toBe($value);
    }
})->with([
    'current SHS' => ['new', ['shs_school_address' => 'Attempt campus', 'shs_completion_status' => 'currently_enrolled', 'shs_completion_month' => 6, 'shs_completion_year' => 2027], ['shs_school_address' => 'Attempt campus', 'shs_completion_month_year' => '06/2027', 'prior_school_address' => '', 'prior_attended_month_year' => '']],
    'graduate SHS' => ['new', ['shs_school_address' => 'Graduate campus', 'shs_completion_status' => 'graduated', 'shs_completion_month' => 4, 'shs_completion_year' => 2024], ['shs_school_address' => 'Graduate campus', 'shs_completion_month_year' => '04/2024', 'prior_school_address' => '']],
    'transferee' => ['transferee', ['prior_school_address' => 'Prior campus', 'prior_attended_month' => 9, 'prior_attended_year' => 2023], ['shs_school_address' => '', 'shs_completion_month_year' => '', 'prior_school_address' => 'Prior campus', 'prior_attended_month_year' => '09/2023']],
    'ALS' => ['als', ['shs_school_address' => 'must not leak', 'prior_school_address' => 'must not leak', 'als_provider_name' => 'Provider'], ['shs_school_address' => '', 'shs_completion_month_year' => '', 'prior_school_address' => '', 'prior_attended_month_year' => '']],
]);
function makeIcatContextFixture(int $version = 1): array
{
    $cycle = new AcademicCycle;
    $cycle->setRawAttributes(['id' => 1, 'institution_id' => 1, 'opens_on' => '2026-10-27', 'school_year' => '2026-2027', 'code' => 'AY26'], true);

    $identity = new ApplicantIdentity;
    $identity->setRawAttributes([
        'first_name' => 'Amara',
        'middle_name' => 'Reyes',
        'last_name' => 'Santos',
        'suffix' => 'Jr.',
        'sex' => 'female',
        'birthdate' => '2008-05-14',
        'email' => 'applicant@example.test',
    ], true);

    $attempt = new AdmissionAttempt;
    $attempt->setRawAttributes([
        'id' => 11,
        'institution_id' => 1,
        'academic_cycle_id' => 1,
        'reference_code' => 'AY26-00001',
        'status' => AdmissionAttempt::STATUS_PENDING,
        'version' => $version,
        'created_at' => '2026-10-27 00:00:00',
        'applicant_type' => 'new',
        'last_school_enrolled' => 'Tagudin National High School',
        'lrn' => '001234567890',
        'place_of_birth' => 'Tagudin, Ilocos Sur',
        'citizenship' => 'Filipino',
        'contact_email' => 'applicant@example.test',
        'contact_phone' => '09171234567',
        'address_line' => 'Sample Street',
        'city' => 'Tagudin',
        'province' => 'Ilocos Sur',
        'campus_preference_2' => 'Candon',
        'program_preference_1_code' => 'BSIT',
        'program_preference_2_code' => 'BSED',
    ], true);
    $attempt->setRelation('identity', $identity);
    $attempt->setRelation('academicCycle', $cycle);
    $attempt->setRelation('examAssignments', new Collection);

    $template = new ReportTemplate;
    $template->setRawAttributes([
        'surface_key' => IcatApplicationFormContext::SURFACE_KEY,
        'mode' => ReportTemplate::MODE_DOCX,
        'source_kind' => ReportTemplate::SOURCE_DOCX,
        'document_checksum' => str_repeat('a', 64),
        'paper_size' => 'letter',
        'orientation' => 'portrait',
        'builder_json' => '{}',
    ], true);

    return [$attempt, $template];
}

it('projects only approved scalar bindings and keeps pending permit fields invalid and unscheduled', function (): void {
    [$attempt, $template] = makeIcatContextFixture();

    $result = (new IcatApplicationFormContext)->forAttempt($attempt, $template);

    expect($result['fields'])
        ->toHaveKeys(['application_number', 'applicant_name', 'permit_statement', 'campus_tagudin', 'campus_candon', 'contact_email_top'])
        ->and($result['fields']['permit_statement'])->toBe(IcatApplicationFormContext::NOT_VALID_STATEMENT)
        ->and($result['fields']['campus_tagudin'])->toBe('1')
        ->and($result['fields']['campus_candon'])->toBe('2')
        ->and($result['fields']['contact_email_top'])->toBe('applicant@example.test')
        ->and($result['fields']['contact_email'])->toBe('applicant@example.test')
        ->and($result['fields']['exam_room'])->toBe('')
        ->and($result['fields']['exam_date'])->toBe('')
        ->and($result['fields']['exam_interval'])->toBe('')
        ->and($result['fields']['lrn'])->toBe('001234567890')
        ->and($result['fields']['last_name'])->toBe('Santos Jr.')
        ->and($result['fields']['age'])->toBe('18')
        ->and($result['fields']['shs_school_name'])->toBe('Tagudin National High School')
        ->and(array_key_exists('access_key', $result['fields']))->toBeFalse();
    expect($result['fields'])->not->toHaveKeys(['passport_photo_form_1a', 'passport_photo_form_1b']);
});
it('formats recognized application numbers with a four-digit minimum without truncation', function (string $referenceCode, string $expectedNumber): void {
    [$attempt, $template] = makeIcatContextFixture();
    $attempt->reference_code = $referenceCode;

    $result = (new IcatApplicationFormContext)->forAttempt($attempt, $template);

    expect($result['fields']['application_number'])->toBe($expectedNumber);
})->with([
    'canonical reference' => ['AY26-00001', 'ICAT-TC2026-0001'],
    'legacy application reference' => ['APP-2026-00001', 'ICAT-TC2026-0001'],
    'legacy notice reference' => ['NOA-2026-00001', 'ICAT-TC2026-0001'],
    'sequence beyond five digits' => ['AY26-100000', 'ICAT-TC2026-100000'],
    'unrecognized historical reference stays blank' => ['legacy-unknown', ''],
]);

it('projects a permit only from an accepted attempt with a complete published assignment', function (): void {
    [$attempt, $template] = makeIcatContextFixture();
    $session = new ExamSession([
        'id' => 1,
        'academic_cycle_id' => 1,
        'version' => 1,
        'status' => ExamSession::STATUS_PUBLISHED,
        'starts_at' => '2026-10-28 00:00:00',
        'effective_end_at' => '2026-10-28 03:00:00',
        'published_at' => '2026-10-27 00:00:00',
    ]);
    $session->forceFill(['id' => 1]);
    $session->setRelation('academicCycle', $attempt->academicCycle);
    $session->setRelation('room', new Room(['name' => 'ITBR 104', 'institution_id' => 1]));
    $assignment = new ExamAssignment(['status' => 'assigned']);
    $assignment->setRelation('examSession', $session);
    $attempt->setRelation('examAssignments', new Collection([$assignment]));

    $pending = (new IcatApplicationFormContext)->forAttempt($attempt, $template);
    expect($pending['fields']['permit_statement'])->toBe(IcatApplicationFormContext::NOT_VALID_STATEMENT);

    $attempt->status = AdmissionAttempt::STATUS_ACCEPTED;
    $published = (new IcatApplicationFormContext)->forAttempt($attempt, $template);
    expect($published['fields']['permit_statement'])->toBe('Your application to take the ISPSC COLLEGE ADMISSION TEST has been APPROVED.')
        ->and($published['fields']['exam_room'])->toBe('ITBR 104');

    $session->effective_end_at = null;
    $incomplete = (new IcatApplicationFormContext)->forAttempt($attempt, $template);
    expect($incomplete['fields']['permit_statement'])->toBe(IcatApplicationFormContext::INTERVAL_UNAVAILABLE_STATEMENT)
        ->and($incomplete['fields']['exam_room'])->toBe('');
});

it('prints the cultural minority answer and optional self-description only when Yes is explicit', function (): void {
    foreach ([
        ['yes', 'Kankanaey', 'X', '', 'Kankanaey'],
        ['no', 'Kankanaey', '', 'X', ''],
        ['prefer_not_to_disclose', 'Kankanaey', '', '', ''],
        [null, 'Kankanaey', '', '', ''],
    ] as [$status, $group, $expectedYes, $expectedNo, $expectedGroup]) {
        [$attempt, $template] = makeIcatContextFixture();
        $attempt->forceFill([
            'indigenous_peoples_status' => $status,
            'cultural_minority_group' => $group,
        ]);

        $fields = (new IcatApplicationFormContext)->forAttempt($attempt, $template)['fields'];

        expect($fields['cultural_minority_yes'])->toBe($expectedYes)
            ->and($fields['cultural_minority_no'])->toBe($expectedNo)
            ->and($fields['cultural_minority_specify'])->toBe($expectedGroup);
    }
});

it('changes the request fingerprint when the admission attempt version changes', function (): void {
    [$attempt, $template] = makeIcatContextFixture();
    $first = (new IcatApplicationFormContext)->forAttempt($attempt, $template);

    [$changedAttempt] = makeIcatContextFixture(version: 2);
    $changed = (new IcatApplicationFormContext)->forAttempt($changedAttempt, $template);

    expect($first['fingerprint'])->not->toBe($changed['fingerprint']);
});

it('withholds tentative schedule facts and maps only exact published intervals', function (string $status, string $start, string $end, bool $valid, string $am, string $pm): void {
    [$attempt, $template] = makeIcatContextFixture();
    $attempt->status = AdmissionAttempt::STATUS_ACCEPTED;
    $room = new Room(['name' => 'ITBR 104', 'institution_id' => 1]);
    $session = new ExamSession([
        'id' => 1, 'academic_cycle_id' => 1, 'version' => 1,
        'status' => $status, 'starts_at' => $start, 'effective_end_at' => $end,
        'published_at' => $status === 'draft' ? null : '2026-10-27 00:00:00',
    ]);
    $session->setAttribute('id', 1);
    $session->setRelation('academicCycle', $attempt->academicCycle);
    $session->setRelation('room', $room);
    $assignment = new ExamAssignment(['status' => 'assigned']);
    $assignment->setRelation('examSession', $session);
    $attempt->setRelation('examAssignments', new Collection([$assignment]));
    $fields = (new IcatApplicationFormContext)->forAttempt($attempt, $template)['fields'];

    expect($fields['exam_am'])->toBe($am)
        ->and($fields['exam_pm'])->toBe($pm)
        ->and($fields['exam_room'])->toBe($valid ? 'ITBR 104' : '')
        ->and($fields['permit_statement'])->toBe($valid
            ? 'Your application to take the ISPSC COLLEGE ADMISSION TEST has been APPROVED.'
            : IcatApplicationFormContext::NOT_VALID_STATEMENT);
    if ($valid) {
        expect($fields['exam_interval'])->toContain('Call time:');
    } else {
        expect($fields['exam_interval'])->toBe('')->and($fields['exam_date'])->toBe('');
    }
})->with([
    'tentative' => ['draft', '2026-10-28 00:00:00', '2026-10-28 03:00:00', false, '', ''],
    'standard AM' => ['published', '2026-10-28 00:00:00', '2026-10-28 03:00:00', true, 'X', ''],
    'standard PM' => ['published', '2026-10-28 05:00:00', '2026-10-28 08:00:00', true, '', 'X'],
    'nonstandard morning' => ['published', '2026-10-28 01:00:00', '2026-10-28 04:00:00', true, '', ''],
    'seconds differ' => ['published', '2026-10-28 00:00:01', '2026-10-28 03:00:00', true, '', ''],
    'next day' => ['published', '2026-10-28 00:00:00', '2026-10-29 03:00:00', true, '', ''],
]);

it('rejects overlong official fields without mutating saved facts or shrinking text', function (): void {
    [$attempt, $template] = makeIcatContextFixture();
    $attempt->last_school_enrolled = str_repeat('W', 100);
    expect(fn () => (new IcatApplicationFormContext)->forAttempt($attempt, $template))
        ->toThrow(ValidationException::class);
    expect($attempt->last_school_enrolled)->toBe(str_repeat('W', 100))
        ->and($attempt->status)->toBe(AdmissionAttempt::STATUS_PENDING);
});

it('aggregates independent overwide field labels without exposing saved values', function (): void {
    [$attempt, $template] = makeIcatContextFixture();
    $attempt->identity->last_name = str_repeat('SensitiveLastName', 12);
    $attempt->shs_school_address = str_repeat('SensitiveSchoolAddress', 30);
    $attempt->contact_email = str_repeat('SensitiveEmail', 40);

    try {
        (new IcatApplicationFormContext)->forAttempt($attempt, $template);
        test()->fail('Expected all overwide fields to hold printing.');
    } catch (ValidationException $exception) {
        $errors = implode(' ', $exception->errors()['document']);
        expect($errors)
            ->toContain('Last name', 'Senior high school address', 'Email address')
            ->not->toContain('SensitiveLastName', 'SensitiveSchoolAddress', 'SensitiveEmail');
    }

    expect($attempt->identity->last_name)->toBe(str_repeat('SensitiveLastName', 12))
        ->and($attempt->shs_school_address)->toBe(str_repeat('SensitiveSchoolAddress', 30))
        ->and($attempt->contact_email)->toBe(str_repeat('SensitiveEmail', 40));
});

it('measures ordinary saved fields successfully without changing their contents', function (): void {
    [$attempt, $template] = makeIcatContextFixture();
    $attempt->last_school_enrolled = 'St. Augustine School';
    $attempt->shs_school_address = '100 Synthetic School Road, Tagudin';

    $result = (new IcatApplicationFormContext)->forAttempt($attempt, $template);

    expect($result['fields']['shs_school_name'])->toBe('St. Augustine School')
        ->and($result['fields']['shs_school_address'])->toBe('100 Synthetic School Road, Tagudin')
        ->and($result['email_typography']['shs_school_name']['font_pt'])->toBeGreaterThanOrEqual(6.0);
});


it('holds text that exceeds the measured writing rule rather than the former oversized box', function (string $field, int $length): void {
    [$attempt, $template] = makeIcatContextFixture();
    $attempt->{$field} = str_repeat('W', $length);
    if ($field === 'address_line') {
        $attempt->city = null;
        $attempt->province = null;
    }

    expect(fn () => (new IcatApplicationFormContext)->forAttempt($attempt, $template))
        ->toThrow(ValidationException::class);
    expect($attempt->{$field})->toBe(str_repeat('W', $length));
})->with([
    'school writing rule' => ['last_school_enrolled', 100],
    'address writing rule' => ['address_line', 44],
]);
it('fits SHS and transferee school fields at the six-point floor and rejects wider text without mutation', function (): void {
    [$attempt, $template] = makeIcatContextFixture();
    $font = '/usr/share/fonts/truetype/dejavu/DejaVuSans.ttf';
    $textAtSixPointBoundary = static function (float $width, string $prefix) use ($font): string {
        $prefix = rtrim($prefix).' ';
        for ($length = 1; $length <= 255 - mb_strlen($prefix); $length++) {
            $candidate = $prefix.str_repeat('W', $length);
            $atSix = imagettfbbox(6.0, 0, $font, $candidate);
            $atSixAndAHalf = imagettfbbox(6.5, 0, $font, $candidate);
            if (! is_array($atSix) || ! is_array($atSixAndAHalf)) {
                throw new RuntimeException('Could not measure the synthetic official-form boundary text.');
            }
            $widthAtSix = abs($atSix[2] - $atSix[0]) * (72 / 96);
            $widthAtSixAndAHalf = abs($atSixAndAHalf[2] - $atSixAndAHalf[0]) * (72 / 96);
            if ($widthAtSix <= $width && $widthAtSixAndAHalf > $width) {
                return $candidate;
            }
        }

        throw new RuntimeException('Could not create a school string at the six-point fit boundary.');
    };

    $schoolName = $textAtSixPointBoundary(242.54, 'St. Augustine School');
    $schoolAddress = $textAtSixPointBoundary(199.34, '100 Synthetic School Road');
    $attempt->last_school_enrolled = $schoolName;
    $attempt->shs_school_address = $schoolAddress;
    $shs = (new IcatApplicationFormContext)->forAttempt($attempt, $template);
    expect($shs['email_typography']['shs_school_name']['font_pt'])->toBe(6.0)
        ->and($shs['email_typography']['shs_school_address']['font_pt'])->toBe(6.0)
        ->and($shs['fields']['shs_school_name'])->toBe($schoolName)
        ->and($shs['fields']['shs_school_address'])->toBe($schoolAddress);

    $attempt->applicant_type = 'transferee';
    $transfereeName = $textAtSixPointBoundary(184.94, 'International School of Technology');
    $transfereeAddress = $textAtSixPointBoundary(184.94, 'College Road, Tagudin');
    $attempt->last_school_enrolled = $transfereeName;
    $attempt->prior_school_address = $transfereeAddress;
    $transferee = (new IcatApplicationFormContext)->forAttempt($attempt, $template);
    expect($transferee['email_typography']['prior_school_name']['font_pt'])->toBe(6.0)
        ->and($transferee['email_typography']['prior_school_address']['font_pt'])->toBe(6.0)
        ->and($transferee['fields']['prior_school_name'])->toBe($transfereeName)
        ->and($transferee['fields']['prior_school_address'])->toBe($transfereeAddress);

    $attempt->applicant_type = 'new';
    $attempt->last_school_enrolled = 'St. Augustine School';
    $overwideAddress = str_repeat('W', 500);
    $attempt->shs_school_address = $overwideAddress;
    expect(fn () => (new IcatApplicationFormContext)->forAttempt($attempt, $template))
        ->toThrow(ValidationException::class, 'even at 6 pt');
    expect($attempt->shs_school_address)->toBe($overwideAddress);
    $correctedAddress = '100 Synthetic School Road, Tagudin';
    $attempt->shs_school_address = $correctedAddress;
    $recovered = (new IcatApplicationFormContext)->forAttempt($attempt, $template);
    expect($recovered['fields']['shs_school_address'])->toBe($correctedAddress);
});

it('allows the permit cut when only fields outside that cut exceed their writing spans', function (): void {
    [$attempt, $combined] = makeIcatContextFixture();
    $attempt->contact_email = 'permit@example.test';
    $attempt->shs_school_address = str_repeat('W', 500);
    expect(fn () => (new IcatApplicationFormContext)->forAttempt($attempt, $combined))
        ->toThrow(ValidationException::class);

    $permit = clone $combined;
    $permit->document_checksum = IcatApplicationFormContext::PERMIT_TEMPLATE_CHECKSUM;
    $result = (new IcatApplicationFormContext)->forAttempt($attempt, $permit);
    expect($result['fields']['permit_statement'])->toBe(IcatApplicationFormContext::NOT_VALID_STATEMENT)
        ->and($attempt->contact_email)->toBe('permit@example.test')
        ->and($attempt->shs_school_address)->toBe(str_repeat('W', 500));
});

it('still rejects an oversized field that the permit cut actually prints', function (): void {
    [$attempt, $permit] = makeIcatContextFixture();
    $permit->document_checksum = IcatApplicationFormContext::PERMIT_TEMPLATE_CHECKSUM;
    $attempt->identity->first_name = str_repeat('W', 100);
    expect(fn () => (new IcatApplicationFormContext)->forAttempt($attempt, $permit))
        ->toThrow(ValidationException::class);
});

it('keeps upper email wrapping bounded to measured seven-point lines and never wraps the lower shape', function (): void {
    [$attempt, $template] = makeIcatContextFixture();
    $email = 'longlocalpart1234567890abcdef@example.test';
    $attempt->contact_email = $email;

    $result = (new IcatApplicationFormContext)->forAttempt($attempt, $template);

    expect($result['fields']['contact_email_top'])->toBe($email)
        ->and($result['fields']['contact_email'])->toBe($email)
        ->and($result['email_typography']['contact_email_top']['font_pt'])->toBe(7.0)
        ->and($result['email_typography']['contact_email_top']['line_count'])->toBe(2)
        ->and($result['email_typography']['contact_email_top']['height_pt'])->toBe(18.0)
        ->and($result['email_typography']['contact_email_top']['break_after_bytes'])->toBeGreaterThan(0)
        ->and($result['email_typography']['contact_email']['line_count'])->toBe(1)
        ->and($result['email_typography']['contact_email']['height_pt'])->toBe(8.5)
        ->and($result['email_typography']['identity'])->toMatch('/\\A[a-f0-9]{64}\\z/');
});

it('rejects unsupported email text and control characters with safe email-specific guidance', function (): void {
    foreach (["valid@example.test\nsecond-line@example.test", 'élise@example.test'] as $email) {
        [$attempt, $template] = makeIcatContextFixture();
        $attempt->contact_email = $email;

        expect(fn () => (new IcatApplicationFormContext)->forAttempt($attempt, $template))
            ->toThrow(ValidationException::class, IcatApplicationFormContext::EMAIL_DOES_NOT_FIT_MESSAGE);
    }
});
