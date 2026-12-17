<?php

namespace Database\Seeders;

use App\Admission\Actions\AcceptAdmissionAttempt;
use App\Admission\Actions\IssueApplicantAccessChallenge;
use App\Admission\Actions\SubmitAdmissionAttempt;
use App\Admission\Data\AdmissionIntakeData;
use App\Admission\Support\ApplicantAccessKey;
use App\Authorization\CapabilityAuthorizer;
use App\Authorization\CapabilityCatalog;
use App\Foundation\Actions\SaveApplicationSuggestionList;
use App\Ingestion\Actions\StageImportBatch;
use App\Models\Admission\AdmissionAttempt;
use App\Models\Communications\PublicPolicy;
use App\Models\Examination\ExamAssignment;
use App\Models\Examination\ExamSession;
use App\Models\Foundation\AcademicCycle;
use App\Models\Foundation\ApplicationSuggestionList;
use App\Models\Foundation\ApplicationWindow;
use App\Models\Foundation\Institution;
use App\Models\Foundation\Room;
use App\Models\Ingestion\ImportBatch;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use RuntimeException;

final class IcatFormDemoSeeder extends Seeder
{
    public function run(): void
    {
        $dbName = (string) config('database.connections.'.config('database.default').'.database');
        if (! str_contains($dbName, 'icat-proof') && ! str_contains($dbName, 'document_submission_demo')) {
            throw new RuntimeException('ICAT fixtures require a disposable icat-proof or document_submission_demo database; shared runtimes are refused.');
        }
        if (! Institution::query()->exists()) {
            (new DatabaseSeeder)->run([
                ReferenceCatalogSeeder::class, InstitutionProfileSeeder::class,
                CapabilityCatalogSeeder::class, StaffIdentitySeeder::class,
                DepartmentSeeder::class, PublicIntakeConsentDemoSeeder::class,
                IntakeRequirementSeeder::class, ApplicationSuggestionListSeeder::class,
            ]);
        }
        $institution = Institution::current();
        $cycle = AcademicCycle::query()->where('code', 'SYN-CYCLE-2026')->firstOrFail();
        $window = ApplicationWindow::query()->where('code', 'SYN-WINDOW-2026-A')->firstOrFail();
        $policy = PublicPolicy::designatedIntake((int) $institution->id)
            ?? throw new RuntimeException('A designated intake policy is required.');
        $revision = $policy->publishedRevision;
        $registrar = User::query()->where('email', 'registrar.clerk@nexiam.test')->firstOrFail();
        $schoolList = ApplicationSuggestionList::query()
            ->where('institution_id', $institution->id)->where('category', 'schools')->first();
        $entries = $schoolList?->entries ?? [];
        if (! collect($entries)->contains(fn (array $entry): bool => mb_strtolower($entry['label']) === 'icat synthetic address school')) {
            $entries[] = [
                'label' => 'ICAT Synthetic Address School', 'aliases' => ['ICAT Demo School'],
                'address' => '1 Synthetic School Road',
            ];
            app(SaveApplicationSuggestionList::class)->handle([
                'category' => 'schools', 'expected_revision' => (int) ($schoolList?->revision ?? 0), 'entries' => $entries,
            ], User::query()->where('email', 'registrar.admin@nexiam.test')->firstOrFail());
        }

        foreach (config('seed.icat_form.applicants') as $index => $fixture) {
            $fixtureKey = $fixture['fixture_key'] ?? $fixture['state'];
            $applicantType = $fixture['applicant_type'] ?? 'new';
            $shsStatus = $fixture['shs_completion_status'] ?? 'graduated';
            $email = 'icat.'.$fixtureKey.'@example.test';
            $attempt = AdmissionAttempt::query()->where('contact_email', $email)->first();
            if ($attempt !== null) {
                $this->command?->line($fixtureKey.' → '.$attempt->reference_code.' (existing, unchanged)');

                continue;
            }
            $attempt = DB::transaction(function () use ($institution, $cycle, $window, $policy, $revision, $registrar, $fixture, $fixtureKey, $applicantType, $shsStatus, $index, $email): AdmissionAttempt {
            $result = app(SubmitAdmissionAttempt::class)->handle(
                $institution, $cycle, $window,
                new AdmissionIntakeData(
                    firstName: 'María', lastName: 'Dela Cruz '.$fixtureKey,
                    birthdate: '2008-02-29', sex: 'female', contactEmail: $email,
                    applicantType: $applicantType, programPreferenceCodes: ['BSIT', 'BA-Psych'],
                    middleName: 'Santos', suffix: 'Jr.',
                    lastSchoolEnrolled: $applicantType === 'als' ? null : ($applicantType === 'transferee' ? 'Ilocos Sur Polytechnic State College' : 'Tagudin National High School'),
                    strand: $applicantType === 'als' ? null : ($applicantType === 'transferee' ? 'Bachelor of Science in Information Technology' : 'STEM'),
                    addressLine: 'Quirino', city: 'Tagudin', province: 'Ilocos Sur',
                    termsAccepted: true, publicPolicyId: (int) $policy->id,
                    publicPolicyRevisionId: (int) $revision->id,
                    publicPolicyRevisionDigest: $revision->contentDigest(),
                    indigenousPeoplesStatus: 'prefer_not_to_disclose', pwdStatus: 'no',
                    soloParentStatus: 'no', fourPsStatus: 'no', lrn: (string) ($fixture['lrn'] ?? '01234567890'.$index),
                    placeOfBirth: 'Tagudin, Ilocos Sur', citizenship: 'Filipino',
                    campusPreference2: 'Sta. Maria',
                    shsCompletionStatus: $applicantType === 'new' ? $shsStatus : null,
                    shsSchoolAddress: $applicantType === 'new' ? 'Quirino, Tagudin, Ilocos Sur' : null,
                    shsCompletionMonth: $applicantType === 'new' ? 5 : null,
                    shsCompletionYear: $applicantType === 'new' ? ($shsStatus === 'currently_enrolled' ? 2027 : 2026) : null,
                    priorSchoolAddress: $applicantType === 'transferee' ? 'Quirino, Tagudin, Ilocos Sur' : null,
                    priorAttendedMonth: $applicantType === 'transferee' ? 5 : null,
                    priorAttendedYear: $applicantType === 'transferee' ? 2026 : null,
                    alsProviderName: $applicantType === 'als' ? 'Tagudin Community Learning Center' : null,
                    alsProviderAddress: $applicantType === 'als' ? 'Tagudin, Ilocos Sur' : null,
                    alsCompletionMonth: $applicantType === 'als' ? 6 : null,
                    alsCompletionYear: $applicantType === 'als' ? 2026 : null,
                ),
                'icat-form-demo',
            );
            $attempt = $result['attempt'];
            app(IssueApplicantAccessChallenge::class)->handle(
                $attempt->identity, $attempt, ApplicantAccessKey::hash($fixture['access_key']),
                'access_key', 'icat-form-demo-'.$attempt->id,
            );
            if ($fixture['state'] !== 'pending') {
                app(AcceptAdmissionAttempt::class)->handle($attempt, $registrar, (int) $attempt->version);
                $attempt->refresh();
            }
            if (in_array($fixture['state'], ['published', 'nonstandard'], true)) {
                $start = now('Asia/Manila')->addDays(3)->startOfDay()
                    ->setTime($fixture['state'] === 'published' ? 8 : 9, 0)->utc();
                $session = ExamSession::query()->create([
                    'academic_cycle_id' => $cycle->id,
                    'room_id' => Room::query()->where('code', 'ITBR-104')->value('id'),
                    'code' => 'EX-ICAT-DEMO-'.strtoupper($fixture['state']),
                    'status' => ExamSession::STATUS_PUBLISHED,
                    'starts_at' => $start, 'effective_end_at' => $start->copy()->addHours(3),
                    'published_at' => now(), 'version' => 1,
                ]);
                ExamAssignment::query()->create([
                    'exam_session_id' => $session->id, 'admission_attempt_id' => $attempt->id,
                    'status' => ExamAssignment::STATUS_ASSIGNED,
                    'source' => ExamAssignment::SOURCE_STAFF_ASSIGNED,
                ]);
            }

                return $attempt;
            });
            $this->command?->line($fixtureKey.' → '.$attempt->reference_code.' · key '.$fixture['access_key'].' · DOB 02-29-2008');
        }
        $this->stageRegistrarApprovalDemoBatch($institution, $cycle);
    }

    private function stageRegistrarApprovalDemoBatch(Institution $institution, AcademicCycle $cycle): void
    {
        $fileName = 'icat-school-review-demo.csv';
        $existingBatch = ImportBatch::query()
            ->where('institution_id', $institution->id)
            ->where('academic_cycle_id', $cycle->id)
            ->where('file_name', $fileName)
            ->first();

        if ($existingBatch !== null) {
            $this->command?->line('Registrar approval demo batch #'.$existingBatch->id.' already exists; leaving it unchanged.');

            return;
        }

        $guidance = User::query()->where('email', 'guidance.counselor@nexiam.test')->firstOrFail();
        $authorizer = app(CapabilityAuthorizer::class);
        if (! $authorizer->allows($guidance, CapabilityCatalog::GUIDANCE_EXAM_SCHEDULE)
            || ! $authorizer->allows($guidance, CapabilityCatalog::GUIDANCE_SCORING_IMPORT)
            || $authorizer->allows($guidance, CapabilityCatalog::REGISTRAR_APPLICATIONS_IMPORT)) {
            throw new RuntimeException('The seeded Guidance actor does not have the expected multi-session import authority.');
        }

        $session = ExamSession::query()
            ->where('academic_cycle_id', $cycle->id)
            ->where('code', 'EX-ICAT-DEMO-PUBLISHED')
            ->where('status', ExamSession::STATUS_PUBLISHED)
            ->whereNull('test_kit_version_id')
            ->firstOrFail();

        $headers = [
            'first_name', 'last_name', 'birthdate', 'sex', 'course_preference_1', 'course_preference_2',
            'strand', 'contact_email', 'last_school_enrolled', 'citizenship', 'place_of_birth', 'applicant_type',
            'shs_completion_status', 'shs_school_address', 'shs_completion_month', 'shs_completion_year',
            'prior_school_address', 'prior_attended_month', 'prior_attended_year', 'als_provider_name',
            'als_provider_address', 'als_completion_month', 'als_completion_year', 'indigenous_peoples_status',
            'pwd_status', 'solo_parent_status', 'four_ps_status',
        ];
        $rows = [
            [
                'first_name' => 'SyntheticSHS',
                'last_name' => 'Enrolled',
                'birthdate' => '2008-02-29',
                'sex' => 'female',
                'course_preference_1' => 'BSIT',
                'course_preference_2' => 'BA-Psych',
                'strand' => 'STEM',
                'contact_email' => 'synthetic.shs.enrolled@example.test',
                'last_school_enrolled' => 'ICAT Synthetic Senior High School',
                'citizenship' => 'Filipino',
                'place_of_birth' => 'Synthetic Town, Sample Province',
                'applicant_type' => 'new',
                'shs_completion_status' => 'currently_enrolled',
                'shs_school_address' => '100 Synthetic School Road, Synthetic Town, Sample Province',
                'shs_completion_month' => '3',
                'shs_completion_year' => '2027',
                'indigenous_peoples_status' => 'no',
                'pwd_status' => 'no',
                'solo_parent_status' => 'no',
                'four_ps_status' => 'no',
            ],
            [
                'first_name' => 'SyntheticTransfer',
                'last_name' => 'Applicant',
                'birthdate' => '2007-11-14',
                'sex' => 'male',
                'course_preference_1' => 'BA-Psych',
                'course_preference_2' => 'BSIT',
                'strand' => 'Bachelor of Synthetic Studies',
                'last_school_enrolled' => 'Synthetic North College',
                'citizenship' => 'Filipino',
                'place_of_birth' => 'Synthetic Town, Sample Province',
                'applicant_type' => 'transferee',
                'prior_school_address' => '200 Transfer Avenue, Synthetic Town, Sample Province',
                'prior_attended_month' => '4',
                'prior_attended_year' => '2025',
                'indigenous_peoples_status' => 'prefer_not_to_disclose',
                'pwd_status' => 'no',
                'solo_parent_status' => 'no',
                'four_ps_status' => 'no',
            ],
            [
                'first_name' => 'SyntheticALS',
                'last_name' => 'Learner',
                'birthdate' => '2008-05-23',
                'sex' => 'female',
                'course_preference_1' => 'BSIT',
                'course_preference_2' => 'BA-Psych',
                'citizenship' => 'Filipino',
                'place_of_birth' => 'Synthetic Town, Sample Province',
                'applicant_type' => 'als',
                'als_provider_name' => 'Sample ALS Learning Center',
                'als_provider_address' => '300 ALS Road, Synthetic Town, Sample Province',
                'als_completion_month' => '6',
                'als_completion_year' => '2026',
                'indigenous_peoples_status' => 'no',
                'pwd_status' => 'yes',
                'solo_parent_status' => 'no',
                'four_ps_status' => 'prefer_not_to_disclose',
            ],
        ];

        $stream = fopen('php://temp', 'r+');
        if ($stream === false) {
            throw new RuntimeException('Could not prepare the synthetic ICAT approval CSV.');
        }

        fputcsv($stream, $headers, ',', '"', '');
        foreach ($rows as $row) {
            fputcsv($stream, array_map(fn (string $header): string => (string) ($row[$header] ?? ''), $headers), ',', '"', '');
        }
        rewind($stream);
        $csv = stream_get_contents($stream);
        fclose($stream);

        if (! is_string($csv)) {
            throw new RuntimeException('Could not read the synthetic ICAT approval CSV.');
        }

        $sourcePath = 'temp/'.$fileName;
        $disk = Storage::disk('local');
        if (! $disk->put($sourcePath, $csv)) {
            throw new RuntimeException('Could not store the private synthetic ICAT approval CSV.');
        }

        $batch = DB::transaction(function () use ($disk, $sourcePath, $fileName, $institution, $cycle, $guidance, $session): ImportBatch {
            $batch = app(StageImportBatch::class)->handle(
                file: new UploadedFile($disk->path($sourcePath), $fileName, 'text/csv', null, true),
                institution: $institution,
                cycle: $cycle,
                importType: ImportBatch::TYPE_MULTI_SESSION,
                actor: $guidance,
                sheetToSessionMap: ['Worksheet' => $session->id],
            );

            if ($batch->file_name !== $fileName
                || $batch->status !== ImportBatch::STATUS_PENDING_APPROVAL
                || $batch->total_rows !== 3
                || $batch->valid_rows !== 3
                || $batch->invalid_rows !== 0) {
                throw new RuntimeException('The synthetic ICAT approval batch did not stage as three valid rows awaiting Registrar consent.');
            }

            return $batch;
        });

        $this->command?->info('Registrar approval demo batch #'.$batch->id.' staged: 3 valid, 0 invalid; source storage/app/private/'.$sourcePath.'.');
    }
}
