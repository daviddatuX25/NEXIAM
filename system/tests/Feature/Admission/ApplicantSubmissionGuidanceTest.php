<?php

use App\Models\Admission\AdmissionAttempt;
use App\Models\Communications\PublicPolicy;
use App\Models\Foundation\AcademicCycle;
use App\Models\Foundation\ApplicationWindow;
use App\Models\Foundation\Institution;
use App\Models\Foundation\IntakeRequirement;
use Database\Seeders\PublicIntakeConsentDemoSeeder;
use Illuminate\Support\Str;

function applicantSubmissionGuidancePayload(string $email, string $applicantType): array
{
    $cycle = AcademicCycle::query()->where('code', 'SYN-CYCLE-2026')->firstOrFail();
    $window = ApplicationWindow::query()->where('code', 'SYN-WINDOW-2026-A')->firstOrFail();
    (new PublicIntakeConsentDemoSeeder)->run();
    $policy = PublicPolicy::designatedIntake((int) Institution::current()->getKey())
        ?? throw new RuntimeException('A designated public intake policy is required.');
    $revision = $policy->publishedRevision
        ?? throw new RuntimeException('The designated policy must have a published revision.');

    return [
        'academic_cycle_id' => $cycle->id,
        'application_window_id' => $window->id,
        'public_policy_id' => $policy->id,
        'public_policy_revision_id' => $revision->id,
        'public_policy_revision_digest' => $revision->contentDigest(),
        'first_name' => $applicantType === 'new' ? 'Freshman' : 'Transferee',
        'last_name' => 'Applicant',
        'email' => $email,
        'birthdate' => $applicantType === 'new' ? '2001-01-01' : '2002-02-02',
        'sex' => 'female',
        'applicant_type' => $applicantType,
        'program_preference_1' => 'BSIT',
        'program_preference_2' => 'BA-Psych',
        'terms_accepted' => true,
        'citizenship' => 'Filipino',
        'place_of_birth' => 'Tagudin, Ilocos Sur',
        'indigenous_peoples_status' => 'no',
        'pwd_status' => 'no',
        'solo_parent_status' => 'no',
        'four_ps_status' => 'no',
        'last_school_enrolled' => 'Sample Senior High School',
        'strand' => 'STEM',
        ...($applicantType === 'new'
            ? [
                'shs_completion_status' => 'graduated',
                'shs_school_address' => 'Tagudin, Ilocos Sur',
                'shs_completion_month' => 5,
                'shs_completion_year' => 2020,
            ]
            : [
                'prior_school_address' => 'Candon, Ilocos Sur',
                'prior_attended_month' => 5,
                'prior_attended_year' => 2024,
            ]),
        'grades' => ['GWA' => '1.50', 'ENG' => '88', 'FIL' => '90', 'MATH' => '85', 'SCI' => '87'],
        'city' => 'Tagudin',
    ];
}

test('confirmation projects institution-scoped track requirements in catalog order', function (): void {
    seedE2Foundation();

    $institution = Institution::current();
    IntakeRequirement::query()
        ->where('institution_id', $institution->id)
        ->update(['is_active' => false]);
    foreach ([
        ['synthetic_common', 'Synthetic common paper', IntakeRequirement::TRACK_ALL, 10, true],
        ['synthetic_freshman', 'Synthetic freshman paper', IntakeRequirement::TRACK_FRESHMAN, 20, true],
        ['synthetic_transferee', 'Synthetic transferee paper', IntakeRequirement::TRACK_TRANSFEREE, 20, true],
        ['synthetic_optional', 'Synthetic optional paper', IntakeRequirement::TRACK_ALL, 30, false],
    ] as [$code, $label, $track, $order, $mandatory]) {
        IntakeRequirement::query()->create([
            'institution_id' => $institution->id,
            'code' => $code,
            'label' => $label,
            'applicant_track' => $track,
            'item_kind' => IntakeRequirement::KIND_DOCUMENT,
            'is_mandatory' => $mandatory,
            'is_active' => true,
            'sort_order' => $order,
        ]);
    }

    $otherInstitution = Institution::query()->create([
        'code' => 'SYN-OTHER-001',
        'name' => 'Other Institution',
    ]);
    IntakeRequirement::query()->create([
        'institution_id' => $otherInstitution->id,
        'code' => 'foreign_requirement',
        'label' => 'Foreign institution requirement',
        'applicant_track' => IntakeRequirement::TRACK_ALL,
        'item_kind' => IntakeRequirement::KIND_DOCUMENT,
        'is_mandatory' => true,
        'is_active' => true,
        'sort_order' => 1,
    ]);

    $expectedByApplicantType = [
        'new' => ['Synthetic common paper', 'Synthetic freshman paper', 'Synthetic optional paper'],
        'transferee' => ['Synthetic common paper', 'Synthetic transferee paper', 'Synthetic optional paper'],
    ];

    foreach ($expectedByApplicantType as $applicantType => $expectedLabels) {
        $this->post(route('apply.submit'), applicantSubmissionGuidancePayload(
            "{$applicantType}@example.test",
            $applicantType,
        ))->assertRedirect(route('apply.confirmation'));

        $this->get(route('apply.confirmation'))
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->component('Admission/Confirmation')
                ->where('intake_requirements', function ($requirements) use ($expectedLabels): bool {
                    return $requirements->pluck('label')->all() === $expectedLabels
                        && $requirements->every(
                            fn (array $requirement): bool => array_keys($requirement) === ['label', 'item_kind', 'is_mandatory'],
                        );
                })
                ->where(
                    'intake_requirements.2.is_mandatory',
                    false,
                )
            );
    }
});

test('confirmation does not fall back to static requirements when the active catalog is empty', function (): void {
    seedE2Foundation();

    IntakeRequirement::query()
        ->where('institution_id', Institution::current()->id)
        ->update(['is_active' => false]);

    $this->post(route('apply.submit'), applicantSubmissionGuidancePayload('empty-catalog@example.test', 'new'))
        ->assertRedirect(route('apply.confirmation'));

    $this->get(route('apply.confirmation'))
        ->assertOk()
        ->assertInertia(fn ($page) => $page
            ->component('Admission/Confirmation')
            ->where('intake_requirements', [])
        );
});

test('custom schools and transferee academic history remain accepted outside the suggestion catalog', function (): void {
    seedE2Foundation();

    $cases = [
        [
            'email' => 'legacy-new-'.Str::uuid().'@example.test',
            'applicant_type' => 'new',
            'first_name' => 'LegacyNew'.Str::uuid(),
            'last_school_enrolled' => 'Regional Science High School',
            'strand' => 'STEM',
        ],
        [
            'email' => 'custom-transfer-'.Str::uuid().'@example.test',
            'applicant_type' => 'transferee',
            'first_name' => 'CustomTransfer'.Str::uuid(),
            'last_school_enrolled' => 'Independent College of Example',
            'strand' => 'Bachelor of Architecture (Sustainable Design major)',
        ],
    ];

    foreach ($cases as $case) {
        $payload = applicantSubmissionGuidancePayload(
            $case['email'],
            $case['applicant_type'],
        );
        $payload['last_school_enrolled'] = $case['last_school_enrolled'];
        $payload['first_name'] = $case['first_name'];
        $payload['strand'] = $case['strand'];

        $this->post(route('apply.submit'), $payload)
            ->assertRedirect(route('apply.confirmation'));

        $attempt = AdmissionAttempt::query()
            ->where('contact_email', $case['email'])
            ->firstOrFail();

        expect($attempt->last_school_enrolled)->toBe($case['last_school_enrolled'])
            ->and($attempt->strand)->toBe($case['strand']);
    }
});

test('public new applicants are limited to canonical current SHS values', function (): void {
    seedE2Foundation();

    $values = [
        'STEM', 'TVL-ICT', 'ACADEMIC', 'TECHPRO',
    ];

    foreach ($values as $index => $strand) {
        $email = 'canonical-shs-'.$index.'-'.Str::uuid().'@example.test';
        $payload = applicantSubmissionGuidancePayload($email, 'new');
        $payload['last_name'] = 'Canonical '.chr(65 + $index);
        $payload['strand'] = $strand;

        $this->post(route('apply.submit'), $payload)
            ->assertRedirect(route('apply.confirmation'));

        expect(AdmissionAttempt::query()->where('contact_email', $email)->value('strand'))->toBe($strand);
    }

    $invalid = applicantSubmissionGuidancePayload('unlisted-shs-'.Str::uuid().'@example.test', 'new');
    $invalid['strand'] = 'Elective Cluster (unmapped)';
    $this->post(route('apply.submit'), $invalid)->assertSessionHasErrors('strand');
});
