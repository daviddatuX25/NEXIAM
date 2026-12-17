<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\AdmissionEngine\Support\BenchmarkSuccessorDraftProtocol;
use App\AdmissionEngine\Support\BenchmarkSuccessorSourceFingerprint;
use App\Ai\Knowledge\PublicationDigest;
use App\Assessment\Actions\Omr\ImportAnswerSheetBundle;
use App\Assessment\Omr\OmrQrMode;
use App\Assessment\Omr\OmrRegistrationMode;
use App\Assessment\Support\KitCompositionContext;
use App\Assessment\Support\TestInstrumentProfileValidator;
use App\Assessment\Support\TestKitManifestBuilder;
use App\Foundation\Actions\RecordAuditEvent;
use App\Models\Admission\AdmissionBenchmarkActivation;
use App\Models\Admission\AdmissionBenchmarkDraft;
use App\Models\Admission\AdmissionBenchmarkRevision;
use App\Models\Admission\AdmissionBenchmarkSet;
use App\Models\Ai\KnowledgeCitationFixture;
use App\Models\Ai\KnowledgeSource;
use App\Models\Ai\KnowledgeSourceVersion;
use App\Models\Assessment\AssessmentNormPackage;
use App\Models\Assessment\AssessmentNormPackageVersion;
use App\Models\Assessment\AssessmentNormTable;
use App\Models\Assessment\OmrAnswerSheetTemplate;
use App\Models\Assessment\OmrBookletItem;
use App\Models\Assessment\OmrBookletSection;
use App\Models\Assessment\OmrBookletSet;
use App\Models\Assessment\OmrBookletSetItem;
use App\Models\Assessment\OmrQuestionBooklet;
use App\Models\Assessment\OmrQuestionBookletVersion;
use App\Models\Assessment\OmrTemplateAuthoringDraft;
use App\Models\Assessment\TestInstrument;
use App\Models\Assessment\TestInstrumentItem;
use App\Models\Assessment\TestInstrumentMetric;
use App\Models\Assessment\TestInstrumentMetricInput;
use App\Models\Assessment\TestInstrumentSubtest;
use App\Models\Assessment\TestInstrumentVersion;
use App\Models\Assessment\TestKit;
use App\Models\Assessment\TestKitPreparation;
use App\Models\Assessment\TestKitPreparationCompositionRevision;
use App\Models\Assessment\TestKitVersion;
use App\Models\Communications\PublicPolicy;
use App\Models\Communications\PublicPolicyRevision;
use App\Models\Foundation\AcademicCycle;
use App\Models\Foundation\AptitudeArea;
use App\Models\Foundation\Institution;
use App\Models\Foundation\Program;
use App\Models\Foundation\ProgramQuota;
use App\Models\User;
use App\Notifications\Policies\AdmissionNotificationPolicy;
use App\Notifications\Policies\ExamNotificationPolicy;
use App\Setup\Services\IntakeFieldPolicyRegistry;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use RuntimeException;

/**
 * Repeatable, idempotent Ground-Zero institutional production scaffolder.
 *
 * Scaffolds institutional baseline configuration onto a fresh bootstrapped HR
 * production database (programs, quotas, intake requirements/policies,
 * official Word/PDF report & result templates, 21 comms templates, privacy
 * notice & institutional policies, public/staff FAQs, education catalog,
 * OASIS-3 instrument & norms, TK-ICAT-2026 kit, ICAT-BOOKLET-2026, optional
 * recovered ICAT-AS-2026 answer sheet, and reviewed 13-program CMI successor set)
 * with zero @nexiam.test staff, zero applicants, zero exam/consultation schedules.
 */
final class GroundZeroProductionSeeder extends Seeder
{
    private const INSTRUMENT_CODE = 'OASIS-3-ICAT';

    private const NORM_CODE = 'OASIS3-NORMS-2026';

    private const KIT_CODE = 'TK-ICAT-2026';

    /** @var array<string, int> */
    private const BASELINE_PROGRAM_QUOTAS = [
        'BSEd' => 40,
        'BSEd-Eng' => 45,
        'BSEd-Math' => 50,
        'BEEd' => 60,
        'BPEd' => 40,
        'BSBA' => 45,
        'BSEntrep' => 50,
        'BPA' => 60,
        'BSMath' => 40,
        'BA-EL' => 45,
        'BA-Psych' => 50,
        'BASS' => 60,
        'BSIT' => 40,
    ];

    /** @var array<string, array{label: string, maximum: int, construct: string, subtest: ?string}> */
    private const INSTRUMENT_METRICS = [
        'VOCABULARY_RAW' => ['label' => 'Vocabulary Raw Score', 'maximum' => 40, 'construct' => 'VERBAL', 'subtest' => 'VOCABULARY'],
        'COMPUTATION_RAW' => ['label' => 'Computation Raw Score', 'maximum' => 30, 'construct' => 'QUANT', 'subtest' => 'COMPUTATION'],
        'SPATIAL_RAW' => ['label' => 'Spatial Raw Score', 'maximum' => 20, 'construct' => 'SPATIAL', 'subtest' => 'SPATIAL'],
        'WORD_COMP_RAW' => ['label' => 'Word Comparison Raw Score', 'maximum' => 100, 'construct' => 'MEMORY', 'subtest' => 'WORD_COMP'],
        'GENERAL_ABILITY_RAW' => ['label' => 'General Ability Raw Score', 'maximum' => 70, 'construct' => 'LOGIC', 'subtest' => null],
        'MANUAL_DEXTERITY_RAW' => ['label' => 'Manual Dexterity Raw Score', 'maximum' => 120, 'construct' => 'LANGUAGE', 'subtest' => null],
    ];

    /** @var array<string, array{label: string, count: int, options: list<string>}> */
    private const INSTRUMENT_SUBTESTS = [
        'VOCABULARY' => ['label' => 'Vocabulary', 'count' => 40, 'options' => ['A-B', 'A-C', 'A-D', 'B-C', 'B-D', 'C-D']],
        'COMPUTATION' => ['label' => 'Computation', 'count' => 30, 'options' => ['A', 'B', 'C', 'D', 'E']],
        'SPATIAL' => ['label' => 'Spatial', 'count' => 20, 'options' => ['A', 'B', 'C', 'D']],
        'WORD_COMP' => ['label' => 'Word Comparison', 'count' => 100, 'options' => ['S', 'D']],
    ];

    public function run(): void
    {
        $this->runWithOptions();
    }

    /** @return array<string, mixed> */
    public function runWithOptions(bool $includeCmi = true, bool $includeOmrIfPresent = true): array
    {
        $institution = Institution::query()->where('code', 'SYN-INST-001')->first()
            ?? Institution::query()->orderBy('id')->first();
        if ($institution === null) {
            throw new RuntimeException('Ground-zero scaffolding requires a bootstrapped Institution before running.');
        }

        $actor = User::query()->orderBy('id')->first();
        if ($actor === null) {
            throw new RuntimeException('Ground-zero scaffolding requires at least one bootstrapped HR/Admin user for audit attribution.');
        }

        $cycle = AcademicCycle::query()->where('institution_id', $institution->id)->where('is_active', true)->first()
            ?? AcademicCycle::query()->firstOrCreate(
                ['code' => 'SYN-CYCLE-2026'],
                [
                    'institution_id' => $institution->id,
                    'name' => '2025-2026 1st Semester',
                    'school_year' => '2025-2026',
                    'semester' => '1',
                    'opens_on' => '2026-08-01',
                    'closes_on' => '2026-12-31',
                    'is_active' => true,
                ],
            );
        if (! $cycle->is_active) {
            $cycle->forceFill(['is_active' => true])->save();
        }
        $this->seedCostSavingNotificationDefaults($cycle);

        // Phase 1: Safe foundation, campus catalog, departments/13 programs, templates, field policies.
        $this->call([
            ReferenceCatalogSeeder::class,
            InstitutionProfileSeeder::class,
            RoomSeatingProfileSeeder::class,
            CapabilityCatalogSeeder::class,
            DepartmentSeeder::class,
            DepartmentOfficeLocationSeeder::class,
            ProgramPublicProfileSeeder::class,
            IntakeRequirementSeeder::class,
            ApplicationSuggestionListSeeder::class,
            PublicHomepageSeeder::class,
            ReportTemplateSeeder::class,
            ResultSheetTemplateSeeder::class,
            CommunicationTemplateSeeder::class,
            XiamModelTariffSeeder::class,
        ]);

        $institution->refresh();
        $cycle = AcademicCycle::query()
            ->where('institution_id', $institution->id)
            ->where('is_active', true)
            ->first()
            ?? AcademicCycle::query()
                ->where('institution_id', $institution->id)
                ->orderBy('id')
                ->firstOrFail();

        app(IntakeFieldPolicyRegistry::class)->getOrSeedForCycle($institution, $cycle);

        // Phase 2-7: Institutional baseline data without @nexiam.test staff or demo applicants.
        $this->seedBaselineProgramQuotas($institution, $cycle);
        $this->seedInstitutionalPublicPolicies($institution, $actor);
        $this->seedInstitutionalKnowledgeSources($institution, $actor);
        $catalogStats = $this->seedEducationCatalog($institution);

        $omrImported = false;
        DB::transaction(function () use ($institution, $actor, $includeCmi, $cycle): void {
            $normVersion = $this->seedNormPackage($institution, $actor);
            $instrumentVersion = $this->seedInstrument($institution, $actor);
            $this->seedTestKit($institution, $instrumentVersion, $normVersion, $actor);
            $this->seedIcatBooklet($institution, $actor);

            if ($includeCmi) {
                $this->seedReviewedCmiBenchmarkSet($institution, $cycle, $actor);
            }
        }, attempts: 3);

        if ($includeOmrIfPresent) {
            $omrImported = $this->seedRecoveredIcatAnswerSheetIfPresent($institution, $actor);
        }

        app(RecordAuditEvent::class)->handle('foundation.ground_zero_scaffold_applied', [
            'institution_code' => $institution->code,
            'cycle_code' => $cycle->code,
            'include_cmi' => $includeCmi,
            'omr_imported' => $omrImported,
            'catalog_inserted' => $catalogStats['inserted'],
        ], (string) $actor->getKey());

        return [
            'institution_id' => (int) $institution->id,
            'cycle_id' => (int) $cycle->id,
            'programs_count' => Program::query()->where('institution_id', $institution->id)->where('is_active', true)->count(),
            'quotas_count' => ProgramQuota::query()->where('academic_cycle_id', $cycle->id)->count(),
            'omr_imported' => $omrImported,
            'cmi_active_set_id' => AdmissionBenchmarkActivation::currentForCycle((int) $cycle->id)?->benchmark_set_id,
            'catalog_entries_count' => DB::table('education_catalog_entries')->where('institution_id', $institution->id)->count(),
        ];
    }

    /**
     * Persist Plunk-conserving notification defaults onto fresh institutional cycles
     * without overwriting policies that staff have already customized.
     */
    private function seedCostSavingNotificationDefaults(AcademicCycle $cycle): void
    {
        $updates = [];

        if ($cycle->communication_master_controls === null) {
            $updates['communication_master_controls'] = AcademicCycle::DEFAULT_COMMUNICATION_MASTER_CONTROLS;
        }
        if ($cycle->admission_notification_policy === null) {
            $updates['admission_notification_policy'] = AdmissionNotificationPolicy::productionDefaults()->toArray();
        }
        if ($cycle->exam_notification_policy === null) {
            $updates['exam_notification_policy'] = ExamNotificationPolicy::productionDefaults()->toArray();
        }

        if ($updates !== []) {
            $cycle->forceFill($updates)->save();
        }
    }

    private function seedBaselineProgramQuotas(Institution $institution, AcademicCycle $cycle): void
    {
        $programs = Program::query()
            ->where('institution_id', $institution->id)
            ->whereIn('code', array_keys(self::BASELINE_PROGRAM_QUOTAS))
            ->get();

        foreach ($programs as $program) {
            ProgramQuota::query()->firstOrCreate(
                [
                    'program_id' => $program->id,
                    'academic_cycle_id' => $cycle->id,
                ],
                [
                    'slots' => self::BASELINE_PROGRAM_QUOTAS[$program->code],
                    'last_notice' => 'Baseline institutional cycle quota allocation.',
                    'last_mutated_by_user_id' => null,
                ],
            );
        }
    }

    private function seedInstitutionalPublicPolicies(Institution $institution, User $actor): void
    {
        $institutionId = (int) $institution->getKey();

        DB::transaction(function () use ($institutionId, $actor): void {
            if (PublicPolicy::currentIntakeSelection($institutionId) === null) {
                $this->createPublishedPublicPolicy(
                    institutionId: $institutionId,
                    actor: $actor,
                    publisherKey: 'office:registrar',
                    publisherLabel: 'Registrar Office',
                    programId: null,
                    kind: 'privacy',
                    title: PublicIntakeConsentDemoSeeder::TITLE,
                    content: PublicIntakeConsentDemoSeeder::CONTENT,
                    isDesignatedIntake: true,
                );
            }

            $navPrivacyContent = "Zero Server-Side Tracking Guarantee\n\nCampus navigation processes your device location and orientation only in your browser. These readings are not transmitted to NEXIAM servers, logged, or stored. The server provides only the published room locations and related static information.\n\nStatic Target Geometry\n\nThe map targets are fixed room entrance coordinates published by the institution. They describe the venue entrance and do not track a person or change based on an applicant's movement.\n\nVoluntary Participation & Manual Fallback\n\nUsing geolocation is optional. You may decline or stop location access at any time and browse manually using the building name, floor, entrance photo, and written directions. Choosing manual browsing does not affect your application status, examination schedule, or admission results.\n\nNo Cross-Campus or External Location Linkage\n\nLocation readings are never combined with your applicant identity, examination attempt, or external analytics services. When you leave the campus navigation screen, all local sensor readings stop immediately.";

            $policies = [
                [
                    'publisher_key' => 'office:guidance',
                    'publisher_label' => 'Guidance Office',
                    'program_id' => null,
                    'kind' => 'policy',
                    'title' => PublicPoliciesDemoSeeder::TITLE_GUIDANCE_ETHICS,
                    'content' => PublicPoliciesDemoSeeder::CONTENT_GUIDANCE_ETHICS,
                ],
                [
                    'publisher_key' => 'office:guidance',
                    'publisher_label' => 'Guidance Office',
                    'program_id' => null,
                    'kind' => 'policy',
                    'title' => 'ISPSC College Admission Test (ICAT) Examination Protocols & Code of Conduct',
                    'content' => "All examinees sitting for the Ilocos Sur Polytechnic State College Admission Test (ICAT) must abide by standard testing room protocols:\n\n1. PUNCTUALITY & PERMIT PRESENTATION\nExaminees must arrive at their assigned testing venue at least 30 minutes prior to session start with their printed or digital QR Test Pass and a valid photo ID.\n\n2. PROHIBITED ELECTRONIC DEVICES\nCalculators, smartwatches, phones, cameras, and recording devices are strictly forbidden on desks during active testing.\n\n3. SINGLE ATTEMPT POLICY\nApplicants are permitted one official ICAT sitting per academic cycle. Duplicate attempts invalidate admissions consideration.",
                ],
                [
                    'publisher_key' => 'office:registrar',
                    'publisher_label' => 'Registrar Office',
                    'program_id' => null,
                    'kind' => 'policy',
                    'title' => PublicPoliciesDemoSeeder::TITLE_REGISTRAR_CREDENTIALS,
                    'content' => PublicPoliciesDemoSeeder::CONTENT_REGISTRAR_CREDENTIALS,
                ],
                [
                    'publisher_key' => 'office:registrar',
                    'publisher_label' => 'Registrar Office',
                    'program_id' => null,
                    'kind' => 'privacy',
                    'title' => 'Campus Navigation & Geolocation Privacy Notice',
                    'content' => $navPrivacyContent,
                ],
            ];

            $bsit = Program::query()
                ->where('institution_id', $institutionId)
                ->where('code', 'BSIT')
                ->where('is_active', true)
                ->first();
            if ($bsit !== null) {
                $policies[] = [
                    'publisher_key' => 'program:BSIT',
                    'publisher_label' => (string) $bsit->name,
                    'program_id' => (int) $bsit->id,
                    'kind' => 'policy',
                    'title' => PublicPoliciesDemoSeeder::TITLE_BSIT_LABORATORY,
                    'content' => PublicPoliciesDemoSeeder::CONTENT_BSIT_LABORATORY,
                ];
            }

            foreach ($policies as $item) {
                $exists = PublicPolicy::query()
                    ->where('institution_id', $institutionId)
                    ->where('publisher_key', $item['publisher_key'])
                    ->where('title', $item['title'])
                    ->exists();
                if ($exists) {
                    continue;
                }

                $this->createPublishedPublicPolicy(
                    institutionId: $institutionId,
                    actor: $actor,
                    publisherKey: $item['publisher_key'],
                    publisherLabel: $item['publisher_label'],
                    programId: $item['program_id'],
                    kind: $item['kind'],
                    title: $item['title'],
                    content: $item['content'],
                    isDesignatedIntake: false,
                );
            }
        });
    }

    private function createPublishedPublicPolicy(
        int $institutionId,
        User $actor,
        string $publisherKey,
        string $publisherLabel,
        ?int $programId,
        string $kind,
        string $title,
        string $content,
        bool $isDesignatedIntake,
    ): void {
        $now = now();
        $policy = PublicPolicy::query()->create([
            'institution_id' => $institutionId,
            'publisher_key' => $publisherKey,
            'publisher_label' => $publisherLabel,
            'program_id' => $programId,
            'kind' => $kind,
            'title' => $title,
            'content' => $content,
            'revision' => 2,
            'published_revision_id' => null,
            'status' => 'published',
            'is_designated_intake' => $isDesignatedIntake,
            'created_by' => (int) $actor->getKey(),
            'published_by' => (int) $actor->getKey(),
            'published_at' => $now,
        ]);

        PublicPolicyRevision::query()->create([
            'public_policy_id' => $policy->id,
            'revision' => 1,
            'institution_id' => $institutionId,
            'publisher_key' => $publisherKey,
            'publisher_label' => $publisherLabel,
            'program_id' => $programId,
            'kind' => $kind,
            'title' => $title,
            'content' => $content,
            'state' => 'draft',
            'actor_id' => (int) $actor->getKey(),
            'actor_name' => (string) $actor->name,
            'reason' => null,
            'created_at' => $now,
        ]);

        $publishedRevision = PublicPolicyRevision::query()->create([
            'public_policy_id' => $policy->id,
            'revision' => 2,
            'institution_id' => $institutionId,
            'publisher_key' => $publisherKey,
            'publisher_label' => $publisherLabel,
            'program_id' => $programId,
            'kind' => $kind,
            'title' => $title,
            'content' => $content,
            'state' => 'published',
            'actor_id' => (int) $actor->getKey(),
            'actor_name' => (string) $actor->name,
            'reason' => null,
            'created_at' => $now,
        ]);

        $policy->forceFill(['published_revision_id' => $publishedRevision->id])->save();
    }

    private function seedInstitutionalKnowledgeSources(Institution $institution, User $actor): void
    {
        $institutionId = (int) $institution->getKey();
        $digestHelper = app(PublicationDigest::class);

        $entries = [
            [
                'key' => 'partner-school-waiver-and-testing-faq',
                'title' => 'Partner-school waiver and testing FAQ',
                'source_class' => KnowledgeSource::SOURCE_CLASS_PUBLIC_FAQ,
                'audience' => KnowledgeSource::AUDIENCE_STAFF_AND_APPLICANT_INQUIRY,
                'classification' => KnowledgeSource::CLASSIFICATION_PUBLIC_INSTITUTIONAL,
                'owning_office' => KnowledgeSource::OFFICE_REGISTRAR,
                'category' => KnowledgeSource::CATEGORY_ADMISSIONS,
                'question' => 'Can a partner-school applicant receive an entrance-test waiver?',
                'answer' => 'Waiver eligibility and testing arrangements must be confirmed with both the Registrar and Admin Offices. This FAQ does not grant an automatic waiver; contact the Registrar for review of your individual circumstances.',
                'consensus' => ['admin', 'registrar'],
            ],
            [
                'key' => 'faq-exam-day-essentials',
                'title' => 'Exam day essentials and required items FAQ',
                'source_class' => KnowledgeSource::SOURCE_CLASS_PUBLIC_FAQ,
                'audience' => KnowledgeSource::AUDIENCE_STAFF_AND_APPLICANT_INQUIRY,
                'classification' => KnowledgeSource::CLASSIFICATION_PUBLIC_INSTITUTIONAL,
                'owning_office' => KnowledgeSource::OFFICE_GUIDANCE,
                'category' => KnowledgeSource::CATEGORY_TESTING,
                'question' => 'What items must I bring on college entrance exam day?',
                'answer' => 'Always bring: 1. Your official NEXIAM QR Test Pass (printed copy or digital screenshot), 2. Two sharpened Mongol #2 pencils with erasers, 3. Valid school ID or government ID, 4. Drinking water. Arrive at least 30 minutes before your scheduled session time. Calculators, smartwatches, and mobile devices are strictly prohibited unless explicitly specified.',
                'consensus' => null,
            ],
            [
                'key' => 'faq-access-key-safety',
                'title' => 'Applicant access key safety and shared device FAQ',
                'source_class' => KnowledgeSource::SOURCE_CLASS_PUBLIC_FAQ,
                'audience' => KnowledgeSource::AUDIENCE_STAFF_AND_APPLICANT_INQUIRY,
                'classification' => KnowledgeSource::CLASSIFICATION_PUBLIC_INSTITUTIONAL,
                'owning_office' => KnowledgeSource::OFFICE_REGISTRAR,
                'category' => KnowledgeSource::CATEGORY_ADMISSIONS,
                'question' => 'How do I keep my 16-character applicant access key safe on shared computers?',
                'answer' => 'Your access key is your permanent digital credential for admissions. On private phones, click "Save on this device" for convenience. When accessing the portal at an internet cafe or school computer lab, NEVER save the key to the browser. Write the key in a private notebook or take a photo on your personal phone, and always log out before leaving.',
                'consensus' => null,
            ],
            [
                'key' => 'faq-course-compatibility-human-authority',
                'title' => 'Course compatibility index and human counselor authority FAQ',
                'source_class' => KnowledgeSource::SOURCE_CLASS_PUBLIC_FAQ,
                'audience' => KnowledgeSource::AUDIENCE_STAFF_AND_APPLICANT_INQUIRY,
                'classification' => KnowledgeSource::CLASSIFICATION_PUBLIC_INSTITUTIONAL,
                'owning_office' => KnowledgeSource::OFFICE_GUIDANCE,
                'category' => KnowledgeSource::CATEGORY_TESTING,
                'question' => 'Who decides my college course placement, and how does the AI compatibility index work?',
                'answer' => 'Guidance counselors and applicants retain 100% human decision-making authority over college admissions placement. The TabFM course match index is purely objective advisory evidence that evaluates your senior high school grades and entrance exam sub-test percentiles against historical degree exemplars to highlight your academic strengths. It has zero automated placement authority.',
                'consensus' => null,
            ],
            [
                'key' => 'faq-department-decline-readvising',
                'title' => 'Department qualification review and re-advising FAQ',
                'source_class' => KnowledgeSource::SOURCE_CLASS_PUBLIC_FAQ,
                'audience' => KnowledgeSource::AUDIENCE_STAFF_AND_APPLICANT_INQUIRY,
                'classification' => KnowledgeSource::CLASSIFICATION_PUBLIC_INSTITUTIONAL,
                'owning_office' => KnowledgeSource::OFFICE_GUIDANCE,
                'category' => KnowledgeSource::CATEGORY_TESTING,
                'question' => 'What happens if an academic department declines an applicant during qualification review?',
                'answer' => 'If a candidate does not meet specific department criteria (such as specialized physical fitness, audition, or interview requirements) or if the program quota is exhausted, the candidate is returned to the Guidance Consultation Hub with an explanatory note from the department head. Guidance counselors then conduct a re-advising session to help the student select an open alternative program.',
                'consensus' => null,
            ],
            [
                'key' => 'faq-exam-late-arrivals',
                'title' => 'Late arrivals and examination rescheduling FAQ',
                'source_class' => KnowledgeSource::SOURCE_CLASS_PUBLIC_FAQ,
                'audience' => KnowledgeSource::AUDIENCE_STAFF_AND_APPLICANT_INQUIRY,
                'classification' => KnowledgeSource::CLASSIFICATION_PUBLIC_INSTITUTIONAL,
                'owning_office' => KnowledgeSource::OFFICE_GUIDANCE,
                'category' => KnowledgeSource::CATEGORY_TESTING,
                'question' => 'What happens if I arrive late or miss my scheduled exam session?',
                'answer' => 'Testing rooms close promptly at the designated session start time. Examinees who arrive after booklet distribution begins cannot enter the testing room. Report immediately to the Guidance Office Consultation Desk to request reassignment to a later standby or makeup session.',
                'consensus' => null,
            ],
            [
                'key' => 'faq-exam-single-attempt-policy',
                'title' => 'Single examination attempt policy per academic cycle FAQ',
                'source_class' => KnowledgeSource::SOURCE_CLASS_PUBLIC_FAQ,
                'audience' => KnowledgeSource::AUDIENCE_STAFF_AND_APPLICANT_INQUIRY,
                'classification' => KnowledgeSource::CLASSIFICATION_PUBLIC_INSTITUTIONAL,
                'owning_office' => KnowledgeSource::OFFICE_GUIDANCE,
                'category' => KnowledgeSource::CATEGORY_TESTING,
                'question' => 'Can I retake the college entrance examination in the same academic cycle?',
                'answer' => 'No. Institutional testing policy permits only one (1) examination attempt per applicant per academic year. Duplicate applications or repeated test attempts within the same admission cycle are invalidated.',
                'consensus' => null,
            ],
            [
                'key' => 'faq-admissions-mandatory-documents',
                'title' => 'Mandatory freshman admission documents FAQ',
                'source_class' => KnowledgeSource::SOURCE_CLASS_PUBLIC_FAQ,
                'audience' => KnowledgeSource::AUDIENCE_STAFF_AND_APPLICANT_INQUIRY,
                'classification' => KnowledgeSource::CLASSIFICATION_PUBLIC_INSTITUTIONAL,
                'owning_office' => KnowledgeSource::OFFICE_REGISTRAR,
                'category' => KnowledgeSource::CATEGORY_ADMISSIONS,
                'question' => 'What documents are required for freshman admission intake?',
                'answer' => 'Freshman applicants must present: 1. Original Senior High School Report Card (Form 138 / SF9), 2. Original PSA Birth Certificate on Security Paper (SecPa), 3. Original Certificate of Good Moral Character, 4. Two (2) 2x2 passport-sized photos with white background and standard nametag, and 5. One (1) long brown envelope (plus three photocopies of each document).',
                'consensus' => null,
            ],
            [
                'key' => 'faq-admissions-strand-alignment',
                'title' => 'Senior High School strand alignment FAQ',
                'source_class' => KnowledgeSource::SOURCE_CLASS_PUBLIC_FAQ,
                'audience' => KnowledgeSource::AUDIENCE_STAFF_AND_APPLICANT_INQUIRY,
                'classification' => KnowledgeSource::CLASSIFICATION_PUBLIC_INSTITUTIONAL,
                'owning_office' => KnowledgeSource::OFFICE_REGISTRAR,
                'category' => KnowledgeSource::CATEGORY_ADMISSIONS,
                'question' => 'Can I apply for a degree program outside my Senior High School strand?',
                'answer' => 'Yes. Qualified graduates from any Senior High School track or strand (STEM, HUMSS, ABM, GAS, TVL) may apply. Non-STEM students enrolling in STEM-aligned degrees (such as BSIT or BSEd-Math) may be assigned prerequisite bridging subjects during their first academic year.',
                'consensus' => null,
            ],
            [
                'key' => 'faq-admissions-clearance-enrollment-slip',
                'title' => 'Admission clearance and official enrollment slip FAQ',
                'source_class' => KnowledgeSource::SOURCE_CLASS_PUBLIC_FAQ,
                'audience' => KnowledgeSource::AUDIENCE_STAFF_AND_APPLICANT_INQUIRY,
                'classification' => KnowledgeSource::CLASSIFICATION_PUBLIC_INSTITUTIONAL,
                'owning_office' => KnowledgeSource::OFFICE_REGISTRAR,
                'category' => KnowledgeSource::CATEGORY_ADMISSIONS,
                'question' => 'When and where do I receive my official Enrollment Slip?',
                'answer' => 'After completing Release Day advising and confirming your degree choice, proceed to Admission Clearance at the Registrar Office (Registrar Window 1). Once your physical Form 138 and PSA birth certificate are verified, the Registrar confirms clearance and issues your official Enrollment Slip.',
                'consensus' => null,
            ],
            [
                'key' => 'faq-campus-free-higher-education',
                'title' => 'Free higher education and entrance exam fee policy FAQ',
                'source_class' => KnowledgeSource::SOURCE_CLASS_PUBLIC_FAQ,
                'audience' => KnowledgeSource::AUDIENCE_STAFF_AND_APPLICANT_INQUIRY,
                'classification' => KnowledgeSource::CLASSIFICATION_PUBLIC_INSTITUTIONAL,
                'owning_office' => KnowledgeSource::OFFICE_REGISTRAR,
                'category' => KnowledgeSource::CATEGORY_CAMPUS,
                'question' => 'Is there a tuition fee or entrance examination fee at ISPSC?',
                'answer' => 'No. Under Republic Act 10931 (Universal Access to Quality Tertiary Education Act), qualified undergraduate students in State Universities and Colleges are exempt from tuition and miscellaneous fees. The college entrance examination is completely free.',
                'consensus' => ['admin', 'registrar'],
            ],
            [
                'key' => 'policy-omr-density-and-fiducials',
                'title' => 'OMR optical scanner density and fiducial geometry policy',
                'source_class' => KnowledgeSource::SOURCE_CLASS_POLICY,
                'audience' => KnowledgeSource::AUDIENCE_STAFF_ONLY,
                'classification' => KnowledgeSource::CLASSIFICATION_OFFICE_INTERNAL,
                'owning_office' => KnowledgeSource::OFFICE_GUIDANCE,
                'category' => KnowledgeSource::CATEGORY_TESTING,
                'question' => null,
                'answer' => null,
                'body_text' => 'OMR intake utilizes four corner black fiducial squares to establish an affine transformation matrix for deskewing and rotation calibration. Bubble darkness is measured via density thresholding against background paper tone; marks below the 25% darkness threshold are filtered out as eraser smudges. A physical sheet with an unreadable QR code may be recovered using the printed 8-digit Display Code under manual proctor verification, but tampered or invalid QR codes cannot be bypassed.',
                'consensus' => null,
            ],
        ];

        DB::transaction(function () use ($entries, $institutionId, $actor, $digestHelper): void {
            $now = now();
            foreach ($entries as $entry) {
                if (KnowledgeSource::query()->where('institution_id', $institutionId)->where('key', $entry['key'])->exists()) {
                    continue;
                }

                $body = $entry['source_class'] === KnowledgeSource::SOURCE_CLASS_PUBLIC_FAQ
                    ? $entry['question']."\n".$entry['answer']
                    : (string) $entry['body_text'];
                $checksum = hash('sha256', $body);
                $sourceId = (string) Str::uuid();
                $path = 'knowledge/quarantine/'.$sourceId.'/v1.txt';
                Storage::disk('local')->put($path, $body);

                $source = KnowledgeSource::query()->create([
                    'id' => $sourceId,
                    'key' => $entry['key'],
                    'title' => $entry['title'],
                    'source_class' => $entry['source_class'],
                    'audience' => $entry['audience'],
                    'purpose' => 'policy_inquiry',
                    'category' => $entry['category'],
                    'classification' => $entry['classification'],
                    'institution_id' => $institutionId,
                    'owning_office' => $entry['owning_office'],
                    'owner_user_id' => (string) $actor->getKey(),
                ]);

                $version = KnowledgeSourceVersion::query()->create([
                    'id' => (string) Str::uuid(),
                    'knowledge_source_id' => $source->id,
                    'version' => 1,
                    'status' => KnowledgeSourceVersion::STATUS_ACTIVE,
                    'title' => $entry['title'],
                    'body_text' => $body,
                    'question' => $entry['question'],
                    'answer' => $entry['answer'],
                    'content_checksum' => $checksum,
                    'quarantine_path' => $path,
                    'extraction_text' => $body,
                    'extraction_digest' => hash('sha256', $body),
                    'consensus_required_offices' => $entry['consensus'],
                    'created_by' => (string) $actor->getKey(),
                    'approved_by' => (string) $actor->getKey(),
                    'approved_at' => $now,
                    'published_at' => $now,
                ]);

                KnowledgeCitationFixture::query()->create([
                    'id' => (string) Str::uuid(),
                    'knowledge_source_version_id' => $version->id,
                    'kind' => 'citation',
                    'query_text' => $entry['question'] ?? 'policy',
                    'expected_excerpt' => mb_substr($entry['answer'] ?? $body, 0, 80),
                    'expected_outcome' => 'cite',
                ]);
                KnowledgeCitationFixture::query()->create([
                    'id' => (string) Str::uuid(),
                    'knowledge_source_version_id' => $version->id,
                    'kind' => 'refusal',
                    'query_text' => 'unrelated personal grades',
                    'expected_excerpt' => null,
                    'expected_outcome' => 'refuse',
                ]);

                $version->forceFill([
                    'publication_digest' => $digestHelper->forVersion($version->fresh(['fixtures', 'source'])),
                ])->save();
            }
        });
    }

    /** @return array{inserted: int, skipped: int} */
    private function seedEducationCatalog(Institution $institution): array
    {
        $assetPath = database_path('seed-assets/ground-zero/education-catalog-baseline.json.gz');
        if (! is_file($assetPath)) {
            throw new RuntimeException('Missing ground-zero education catalog asset: '.$assetPath);
        }

        $raw = @file_get_contents($assetPath);
        $decodedJson = is_string($raw) ? @gzdecode($raw) : false;
        $payload = is_string($decodedJson) ? json_decode($decodedJson, true, 512, JSON_THROW_ON_ERROR) : null;
        if (! is_array($payload) || ($payload['schema'] ?? null) !== 'ground-zero-education-catalog-v1' || ! is_array($payload['entries'] ?? null)) {
            throw new RuntimeException('Malformed ground-zero education catalog asset.');
        }

        $institutionId = (int) $institution->getKey();
        $inserted = 0;
        $skipped = 0;

        DB::transaction(function () use ($payload, $institutionId, &$inserted, &$skipped): void {
            $existingCrosswalks = DB::table('education_catalog_source_crosswalks')
                ->where('institution_id', $institutionId)
                ->get(['source_namespace', 'source_key', 'education_catalog_entry_id'])
                ->mapWithKeys(static fn (object $row): array => [$row->source_namespace."\0".$row->source_key => (int) $row->education_catalog_entry_id])
                ->all();

            $existingEntries = DB::table('education_catalog_entries')
                ->where('institution_id', $institutionId)
                ->get(['category', 'name', 'id'])
                ->mapWithKeys(static fn (object $row): array => [$row->category."\0".mb_strtolower((string) $row->name) => (int) $row->id])
                ->all();

            $now = now()->toDateTimeString();
            $crosswalkBatch = [];

            foreach ($payload['entries'] as $item) {
                $entry = $item['entry'];
                $matchedEntryId = null;
                foreach ($item['crosswalks'] as $cw) {
                    $cwTuple = $cw['source_namespace']."\0".$cw['source_key'];
                    if (isset($existingCrosswalks[$cwTuple])) {
                        $matchedEntryId = $existingCrosswalks[$cwTuple];
                        break;
                    }
                }
                $entryTuple = $entry['category']."\0".mb_strtolower((string) $entry['name']);
                if ($matchedEntryId === null && $item['crosswalks'] === []) {
                    $matchedEntryId = $existingEntries[$entryTuple] ?? null;
                }

                if ($matchedEntryId !== null) {
                    $entryId = $matchedEntryId;
                    $skipped++;
                } else {
                    $entry['institution_id'] = $institutionId;
                    $entry['created_at'] = $entry['created_at'] ?? $now;
                    $entry['updated_at'] = $entry['updated_at'] ?? $now;
                    $entryId = (int) DB::table('education_catalog_entries')->insertGetId($entry);
                    $existingEntries[$entryTuple] = $entryId;
                    $inserted++;
                }

                foreach ($item['crosswalks'] as $cw) {
                    $cwTuple = $cw['source_namespace']."\0".$cw['source_key'];
                    if (isset($existingCrosswalks[$cwTuple])) {
                        continue;
                    }
                    $cw['institution_id'] = $institutionId;
                    $cw['education_catalog_entry_id'] = $entryId;
                    $cw['created_at'] = $cw['created_at'] ?? $now;
                    $cw['updated_at'] = $cw['updated_at'] ?? $now;
                    $crosswalkBatch[] = $cw;
                    $existingCrosswalks[$cwTuple] = $entryId;

                    if (count($crosswalkBatch) >= 500) {
                        DB::table('education_catalog_source_crosswalks')->insert($crosswalkBatch);
                        $crosswalkBatch = [];
                    }
                }
            }

            if ($crosswalkBatch !== []) {
                DB::table('education_catalog_source_crosswalks')->insert($crosswalkBatch);
            }
        });

        return ['inserted' => $inserted, 'skipped' => $skipped];
    }

    private function seedNormPackage(Institution $institution, User $actor): AssessmentNormPackageVersion
    {
        $package = AssessmentNormPackage::query()->firstOrNew([
            'institution_id' => $institution->id,
            'code' => self::NORM_CODE,
        ]);
        if (! $package->exists) {
            $package->forceFill([
                'institution_id' => $institution->id,
                'code' => self::NORM_CODE,
                'is_synthetic' => true,
            ])->save();
        }
        if (! $package->is_synthetic) {
            throw new RuntimeException('OASIS3-NORMS-2026 is already owned by a non-synthetic norm package.');
        }

        $existing = $package->versions()->orderByDesc('version_number')->first();
        if ($existing !== null) {
            return $existing;
        }

        $now = now();
        $version = new AssessmentNormPackageVersion([
            'norm_package_id' => $package->id,
            'version_number' => 1,
            'status' => AssessmentNormPackageVersion::STATUS_DRAFT,
            'display_name' => 'OASIS-3 Norm Package · Synthetic software fixture',
            'publisher_name' => 'Synthetic fixture',
            'form_code' => 'OASIS3_DEMO',
            'edition' => '2026 software fixture',
            'language' => 'English',
            'applicable_population' => 'Synthetic software testing only',
            'source_reference' => 'demo://oasis-3-icat/norms-2026',
            'permitted_use_reference' => 'Synthetic software fixture only; not official norms or for operational decisions.',
            'lock_version' => 1,
            'created_by_user_id' => $actor->id,
        ]);
        $version->save();

        foreach (self::INSTRUMENT_METRICS as $code => $metric) {
            $intervals = [];
            for ($score = 0; $score <= $metric['maximum']; $score++) {
                $percentile = 5 + (int) round(($score / $metric['maximum']) * 94);
                $intervals[] = [
                    'min_score' => $score,
                    'max_score' => $score,
                    'output_value' => (string) $percentile,
                ];
            }
            AssessmentNormTable::query()->create([
                'norm_package_version_id' => $version->id,
                'metric_code' => $code,
                'output_scale' => AssessmentNormTable::SCALE_PERCENTILE_RANK,
                'intervals_json' => $intervals,
            ]);
        }

        $tables = $version->tables()->get()->toArray();
        $digest = hash('sha256', json_encode([
            'display_name' => $version->display_name,
            'publisher_name' => $version->publisher_name,
            'form_code' => $version->form_code,
            'edition' => $version->edition,
            'language' => $version->language,
            'applicable_population' => $version->applicable_population,
            'source_reference' => $version->source_reference,
            'permitted_use_reference' => $version->permitted_use_reference,
            'tables' => $tables,
        ], JSON_THROW_ON_ERROR));

        $version->forceFill([
            'status' => AssessmentNormPackageVersion::STATUS_APPROVED,
            'source_reviewed_by_user_id' => $actor->id,
            'source_reviewed_at' => $now,
            'approved_by_user_id' => $actor->id,
            'approved_at' => $now,
            'lock_version' => 2,
            'content_sha256' => $digest,
        ])->save();

        $package->forceFill(['current_approved_version_id' => $version->id])->save();

        return $version->fresh(['package', 'tables']) ?? $version;
    }

    private function seedInstrument(Institution $institution, User $actor): TestInstrumentVersion
    {
        $instrument = TestInstrument::query()->firstOrNew([
            'institution_id' => $institution->id,
            'code' => self::INSTRUMENT_CODE,
        ]);
        if (! $instrument->exists) {
            $instrument->forceFill([
                'institution_id' => $institution->id,
                'code' => self::INSTRUMENT_CODE,
                'is_synthetic' => true,
            ])->save();
        }
        if (! $instrument->is_synthetic) {
            throw new RuntimeException('OASIS-3-ICAT is already owned by a non-synthetic instrument.');
        }

        $latestVersion = TestInstrumentVersion::query()
            ->where('test_instrument_id', $instrument->id)
            ->orderByDesc('version_number')
            ->first();
        if ($latestVersion !== null) {
            return $latestVersion;
        }

        $version = new TestInstrumentVersion;
        $version->forceFill([
            'test_instrument_id' => $instrument->id,
            'version_number' => 1,
            'status' => TestInstrumentVersion::STATUS_DRAFT,
            'display_name' => 'OASIS-3 College Entrance Test',
            'publisher_name' => 'Synthetic fixture',
            'form_code' => 'OASIS3_DEMO',
            'edition' => '2026 software fixture',
            'language' => 'English',
            'source_reference' => 'demo://oasis-3-icat/instrument-v1',
            'permitted_use_reference' => 'Synthetic software fixture only; not an official test form or licensed scoring key.',
            'material_requirement' => TestInstrumentVersion::MATERIAL_REQUIREMENT_NO_PAPER,
            'administration_procedure_reference' => 'Synthetic direct-manual cohort fixture; administer only as software test data.',
            'lock_version' => 1,
            'created_by_user_id' => $actor->id,
        ])->save();

        $areas = AptitudeArea::query()
            ->whereIn('code', ['VERBAL', 'QUANT', 'SPATIAL', 'MEMORY', 'LOGIC', 'LANGUAGE'])
            ->get()
            ->keyBy('code');

        $subtests = [];
        foreach (self::INSTRUMENT_SUBTESTS as $code => $definition) {
            $subtest = TestInstrumentSubtest::query()->create([
                'test_instrument_version_id' => $version->id,
                'code' => $code,
                'name' => $definition['label'],
                'display_order' => count($subtests) + 1,
                'response_mode' => 'keyed_items',
                'item_order_policy' => 'fixed',
            ]);
            $subtests[$code] = $subtest;

            for ($number = 1; $number <= $definition['count']; $number++) {
                TestInstrumentItem::query()->create([
                    'test_instrument_version_id' => $version->id,
                    'test_instrument_subtest_id' => $subtest->id,
                    'item_code' => $code.'_Q_'.$number,
                    'local_number' => (string) $number,
                    'display_order' => $number,
                    'is_scored' => true,
                    'option_tokens' => $definition['options'],
                ]);
            }
        }

        $metrics = [];
        foreach (self::INSTRUMENT_METRICS as $code => $definition) {
            $subtest = $definition['subtest'] === null ? null : $subtests[$definition['subtest']];
            $metrics[$code] = TestInstrumentMetric::query()->create([
                'test_instrument_version_id' => $version->id,
                'code' => $code,
                'name' => $definition['label'],
                'rule_kind' => $definition['subtest'] === null
                    ? TestInstrumentMetric::RULE_SUM_RAW_METRICS
                    : TestInstrumentMetric::RULE_CORRECT_ITEM_COUNT,
                'test_instrument_subtest_id' => $subtest?->id,
                'unit' => 'count',
                'min_raw_value' => 0,
                'max_raw_value' => $definition['maximum'],
                'precision_scale' => 0,
                'is_required' => true,
                'required_output_scales' => ['percentile_rank'],
                'procedure_reference' => null,
                'construct_aptitude_area_id' => $areas[$definition['construct']]->id,
                'input_contract_json' => [
                    'allowed_sources' => ['import', 'manual'],
                    'required_resources' => [],
                    'source_requirements' => [
                        'manual' => ['unit' => 'count', 'identity_requirements' => ['administration', 'metric']],
                        'import' => ['unit' => 'count', 'identity_requirements' => ['administration', 'metric']],
                    ],
                ],
            ]);
        }

        foreach ([
            'GENERAL_ABILITY_RAW' => ['VOCABULARY_RAW', 'COMPUTATION_RAW'],
            'MANUAL_DEXTERITY_RAW' => ['SPATIAL_RAW', 'WORD_COMP_RAW'],
        ] as $compositeCode => $inputCodes) {
            foreach ($inputCodes as $position => $inputCode) {
                TestInstrumentMetricInput::query()->create([
                    'test_instrument_version_id' => $version->id,
                    'metric_id' => $metrics[$compositeCode]->id,
                    'input_metric_id' => $metrics[$inputCode]->id,
                    'position' => $position + 1,
                ]);
            }
        }

        $validator = app(TestInstrumentProfileValidator::class);
        $normalized = $validator->normalizeVersion($version->fresh());
        $validator->assertMetricInputContractsApprovable($normalized, $normalized['profile']);
        $contentDigest = $validator->digest($normalized);

        $now = now();
        $version->forceFill([
            'source_reviewed_by_user_id' => $actor->id,
            'source_reviewed_at' => $now,
            'approved_by_user_id' => $actor->id,
            'approved_at' => $now,
            'status' => TestInstrumentVersion::STATUS_APPROVED,
            'lock_version' => 2,
            'content_sha256' => $contentDigest,
        ])->save();

        $instrument->forceFill(['current_approved_version_id' => $version->id])->save();

        return $version->fresh(['instrument', 'subtests.items', 'metrics.inputs']) ?? $version;
    }

    private function seedTestKit(
        Institution $institution,
        TestInstrumentVersion $instrumentVersion,
        AssessmentNormPackageVersion $normVersion,
        User $actor,
    ): void {
        $kit = TestKit::query()->firstOrNew([
            'institution_id' => $institution->id,
            'code' => self::KIT_CODE,
        ]);
        if (! $kit->exists) {
            $kit->forceFill([
                'public_id' => (string) Str::uuid(),
                'institution_id' => $institution->id,
                'code' => self::KIT_CODE,
                'name' => 'College Admission Test Kit (OASIS-3 Edition)',
                'is_synthetic' => true,
                'created_by_user_id' => $actor->id,
            ])->save();
        }
        if ($kit->versions()->exists()) {
            return;
        }

        $now = now();
        $preparation = $kit->preparations()->where('state', TestKitPreparation::STATE_PREPARING)->first();
        if ($preparation === null) {
            $preparation = TestKitPreparation::query()->create([
                'test_kit_id' => $kit->id,
                'state' => TestKitPreparation::STATE_PREPARING,
                'revision' => 2,
                'composition_revision' => 1,
                'test_instrument_version_id' => $instrumentVersion->id,
                'norm_package_version_id' => $normVersion->id,
                'created_by_user_id' => $actor->id,
                'updated_by_user_id' => $actor->id,
            ]);
        }

        $componentVector = [
            'test_kit_id' => (int) $kit->id,
            'institution_id' => (int) $institution->id,
            'is_synthetic' => (bool) $kit->is_synthetic,
            'template_version_id' => null,
            'booklet_version_id' => null,
            'booklet_set_id' => null,
            'test_instrument_version_id' => (int) $instrumentVersion->id,
            'sheet' => null,
            'booklet' => null,
            'profile' => [
                'instrument_id' => (int) $instrumentVersion->test_instrument_id,
                'version_number' => (int) $instrumentVersion->version_number,
                'content_sha256' => (string) $instrumentVersion->content_sha256,
            ],
        ];
        $compositionContext = app(KitCompositionContext::class);
        $vectorSha256 = $compositionContext->componentVectorSha256($componentVector);

        if (! TestKitPreparationCompositionRevision::query()
            ->where('test_kit_preparation_id', $preparation->id)
            ->exists()) {
            TestKitPreparationCompositionRevision::query()->create([
                'test_kit_preparation_id' => $preparation->id,
                'test_kit_id' => $kit->id,
                'composition_revision' => 1,
                'template_version_id' => null,
                'booklet_version_id' => null,
                'booklet_set_id' => null,
                'test_instrument_version_id' => $instrumentVersion->id,
                'component_vector_json' => $componentVector,
                'component_vector_sha256' => $vectorSha256,
                'created_at' => $now,
            ]);
        }

        $manifest = app(TestKitManifestBuilder::class)->build(
            null,
            null,
            null,
            $instrumentVersion,
            (int) $institution->id,
            [
                'test_kit_id' => (int) $kit->id,
                'public_id' => (string) $kit->public_id,
                'version_number' => 1,
                'provenance_class' => $kit->is_synthetic ? 'synthetic' : 'institutional',
            ],
            null,
            $componentVector,
            0,
        );

        $resolvedComposition = $compositionContext->resolvePreparation($preparation->fresh());

        $kitVersion = TestKitVersion::query()->create([
            'test_kit_id' => (int) $kit->id,
            'institution_id' => (int) $institution->id,
            'is_synthetic' => (bool) $kit->is_synthetic,
            'version_number' => 1,
            'predecessor_version_id' => null,
            'template_id' => null,
            'template_version_id' => null,
            'booklet_id' => null,
            'booklet_version_id' => null,
            'booklet_set_id' => null,
            'test_instrument_id' => (int) $instrumentVersion->test_instrument_id,
            'test_instrument_version_id' => (int) $instrumentVersion->id,
            'manifest_schema_version' => TestKitManifestBuilder::MANIFEST_SCHEMA_VERSION,
            'canonicalizer_version' => TestKitManifestBuilder::CANONICALIZER_VERSION,
            'manifest_json' => $manifest['manifest'],
            'manifest_sha256' => $manifest['sha256'],
            'source_preparation_id' => (int) $preparation->id,
            'source_preparation_revision' => (int) $preparation->revision,
            'composition_revision' => null,
            'composition_sha256' => null,
            'composition_rows_sealed_at' => null,
            'status' => TestKitVersion::STATUS_ACTIVE,
            'revision' => 2,
            'created_by_user_id' => (int) $actor->id,
            'activated_at' => $now,
            'activated_by_user_id' => (int) $actor->id,
        ]);

        $normTables = $normVersion->tables()->get()->map(static fn ($table): array => [
            'metric_code' => (string) $table->metric_code,
            'output_scale' => (string) $table->output_scale,
            'intervals' => $table->intervals_json,
        ])->all();
        $sortedTables = $this->sortAssociativeKeys($normTables);
        $tablesDigest = hash('sha256', json_encode($sortedTables, JSON_THROW_ON_ERROR | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE));
        $normVersion->loadMissing('package');

        $assemblyContext = [
            'preparation_id' => (int) $preparation->id,
            'preparation_revision' => (int) $preparation->revision,
            'composition' => [
                'revision' => (int) $preparation->composition_revision,
                'component_vector_sha256' => (string) $resolvedComposition['component_vector_sha256'],
                'composition_sha256' => $resolvedComposition['composition_sha256'],
                'matched' => (int) ($resolvedComposition['matched'] ?? 0),
                'expected' => (int) ($resolvedComposition['expected'] ?? 0),
                'omr_applicable' => $resolvedComposition['omr_applicable'],
                'applicable_resources' => $resolvedComposition['applicable_resources'],
                'map_complete' => $resolvedComposition['map_complete'],
            ],
            'selection' => [
                'test_instrument_version_id' => (int) $instrumentVersion->id,
                'norm_package_version_id' => (int) $normVersion->id,
                'answer_sheet_draft_id' => null,
                'template_version_id' => null,
                'booklet_version_id' => null,
                'booklet_set_id' => null,
            ],
            'profile' => [
                'id' => (int) $instrumentVersion->id,
                'lock_version' => (int) $instrumentVersion->lock_version,
                'status' => (string) $instrumentVersion->status,
                'content_sha256' => $instrumentVersion->content_sha256,
                'display_name' => (string) $instrumentVersion->display_name,
                'publisher_name' => (string) $instrumentVersion->publisher_name,
                'form_code' => (string) $instrumentVersion->form_code,
                'edition' => (string) $instrumentVersion->edition,
                'language' => (string) $instrumentVersion->language,
                'source_reference' => $instrumentVersion->source_reference,
                'permitted_use_reference' => $instrumentVersion->permitted_use_reference,
                'source_reviewed_by_user_id' => $instrumentVersion->source_reviewed_by_user_id === null ? null : (int) $instrumentVersion->source_reviewed_by_user_id,
                'source_reviewed_at' => $instrumentVersion->source_reviewed_at?->toISOString(),
                'approved_by_user_id' => $instrumentVersion->approved_by_user_id === null ? null : (int) $instrumentVersion->approved_by_user_id,
                'approved_at' => $instrumentVersion->approved_at?->toISOString(),
            ],
            'norm' => [
                'id' => (int) $normVersion->id,
                'package_id' => (int) $normVersion->norm_package_id,
                'lock_version' => (int) $normVersion->lock_version,
                'content_sha256' => $normVersion->content_sha256,
                'tables_sha256' => $tablesDigest,
                'status' => (string) $normVersion->status,
                'metadata' => [
                    'code' => (string) $normVersion->package->code,
                    'display_name' => $normVersion->display_name,
                    'publisher_name' => $normVersion->publisher_name,
                    'form_code' => $normVersion->form_code,
                    'edition' => $normVersion->edition,
                    'language' => $normVersion->language,
                    'applicable_population' => $normVersion->applicable_population,
                    'source_reference' => $normVersion->source_reference,
                    'permitted_use_reference' => $normVersion->permitted_use_reference,
                    'source_reviewed_by_user_id' => $normVersion->source_reviewed_by_user_id === null ? null : (int) $normVersion->source_reviewed_by_user_id,
                    'approved_by_user_id' => $normVersion->approved_by_user_id === null ? null : (int) $normVersion->approved_by_user_id,
                ],
                'source_reviewed_at' => $normVersion->source_reviewed_at?->toISOString(),
                'approved_at' => $normVersion->approved_at?->toISOString(),
                'tables' => $sortedTables,
            ],
        ];
        $assemblyContextSha = hash('sha256', json_encode($assemblyContext, JSON_THROW_ON_ERROR | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE));

        $preparation->forceFill([
            'state' => TestKitPreparation::STATE_ASSEMBLED,
            'assembled_test_kit_version_id' => $kitVersion->id,
            'assembly_context_json' => $assemblyContext,
            'assembly_context_sha256' => $assemblyContextSha,
        ])->save();
    }

    /**
     * @param  array<array-key, mixed>  $value
     * @return array<array-key, mixed>
     */
    private function sortAssociativeKeys(array $value): array
    {
        if (! array_is_list($value)) {
            ksort($value);
        }
        foreach ($value as $key => $item) {
            if (is_array($item)) {
                $value[$key] = $this->sortAssociativeKeys($item);
            }
        }

        return $value;
    }

    private function seedIcatBooklet(Institution $institution, User $actor): void
    {
        $assetPath = database_path('seed-assets/ground-zero/icat-booklet-baseline.json.gz');
        if (! is_file($assetPath)) {
            throw new RuntimeException('Missing ground-zero ICAT booklet asset: '.$assetPath);
        }

        $raw = @file_get_contents($assetPath);
        $decodedJson = is_string($raw) ? @gzdecode($raw) : false;
        $payload = is_string($decodedJson) ? json_decode($decodedJson, true, 512, JSON_THROW_ON_ERROR) : null;
        if (! is_array($payload) || ($payload['schema'] ?? null) !== 'ground-zero-icat-booklet-v1') {
            throw new RuntimeException('Malformed ground-zero ICAT booklet asset.');
        }

        $code = (string) ($payload['booklet']['code'] ?? 'ICAT-BOOKLET-2026');
        $booklet = OmrQuestionBooklet::query()->firstOrCreate(
            ['institution_id' => $institution->id, 'code' => $code],
            [
                'name' => (string) ($payload['booklet']['name'] ?? 'ICAT Question Booklet 2026'),
                'is_synthetic' => (bool) ($payload['booklet']['is_synthetic'] ?? true),
            ],
        );

        if (OmrQuestionBookletVersion::query()->where('booklet_id', $booklet->id)->exists()) {
            return;
        }

        $verMeta = $payload['version'];
        $now = now();
        $version = OmrQuestionBookletVersion::query()->create([
            'booklet_id' => $booklet->id,
            'version' => (int) ($verMeta['version'] ?? 1),
            'status' => OmrQuestionBookletVersion::STATUS_DRAFT,
            'answer_key_hash' => $verMeta['answer_key_hash'],
            'authoring_mode' => $verMeta['authoring_mode'] ?? 'answer_keys_only',
            'lock_version' => 1,
            'allow_multiple_sets' => (bool) ($verMeta['allow_multiple_sets'] ?? false),
        ]);

        $sectionsByUid = [];
        foreach ($payload['sections'] as $section) {
            $sectionRow = [
                'booklet_version_id' => $version->id,
                'booklet_section_uid' => $section['booklet_section_uid'],
                'name' => $section['name'],
                'display_order' => (int) $section['display_order'],
                'expected_count' => (int) $section['expected_count'],
                'option_tokens' => is_string($section['option_tokens'])
                    ? json_decode($section['option_tokens'], true, 512, JSON_THROW_ON_ERROR)
                    : $section['option_tokens'],
            ];
            $createdSection = OmrBookletSection::query()->create($sectionRow);
            $sectionsByUid[$section['booklet_section_uid']] = (int) $createdSection->id;
        }

        $itemsByUid = [];
        foreach ($payload['items'] as $item) {
            $sectionUid = $item['booklet_section_uid'];
            $createdItem = OmrBookletItem::query()->create([
                'booklet_version_id' => $version->id,
                'booklet_section_uid' => $sectionUid,
                'booklet_section_id' => $sectionsByUid[$sectionUid] ?? null,
                'booklet_item_uid' => $item['booklet_item_uid'],
                'authored_position' => (int) $item['authored_position'],
                'option_tokens' => $item['option_tokens'],
                'key_required' => (bool) ($item['key_required'] ?? true),
                'encrypted_content' => $item['encrypted_content'] ?? null,
                'correct_option_code' => $item['correct_option_code'],
                'content_hash' => $item['content_hash'] ?? null,
            ]);
            $itemsByUid[$item['booklet_item_uid']] = (int) $createdItem->id;
        }

        $setMeta = $payload['set'];
        $set = OmrBookletSet::query()->create([
            'booklet_version_id' => $version->id,
            'set_code' => $setMeta['set_code'],
            'status' => OmrBookletSet::STATUS_DRAFT,
            'generation_version' => $setMeta['generation_version'],
            'generation_seed' => $setMeta['generation_seed'] ?? null,
            'source_content_hash' => $setMeta['source_content_hash'] ?? null,
            'order_hash' => $setMeta['order_hash'],
            'answer_key_hash' => $setMeta['answer_key_hash'],
            'diagnostics_json' => is_string($setMeta['diagnostics_json'] ?? null)
                ? json_decode($setMeta['diagnostics_json'], true, 512, JSON_THROW_ON_ERROR)
                : ($setMeta['diagnostics_json'] ?? null),
        ]);

        foreach ($payload['set_items'] as $setItem) {
            $itemUid = $setItem['booklet_item_uid'];
            OmrBookletSetItem::query()->create([
                'booklet_set_id' => $set->id,
                'booklet_item_id' => $itemsByUid[$itemUid],
                'booklet_version_id' => $version->id,
                'booklet_item_uid' => $itemUid,
                'booklet_section_uid' => $setItem['booklet_section_uid'],
                'area_position' => (int) $setItem['area_position'],
                'global_position' => (int) $setItem['global_position'],
                'correct_option_code' => $setItem['correct_option_code'],
                'content_hash' => $setItem['content_hash'] ?? null,
            ]);
        }

        $set->forceFill([
            'status' => $setMeta['status'] ?? OmrBookletSet::STATUS_FINALIZED,
            'finalized_at' => $now,
        ])->save();

        $version->forceFill([
            'status' => OmrQuestionBookletVersion::STATUS_FINALIZED,
            'answer_key_hash' => $verMeta['answer_key_hash'],
            'content_hash' => $verMeta['content_hash'],
            'finalized_by_user_id' => $actor->id,
            'finalized_at' => $now,
        ])->save();
    }

    private function seedRecoveredIcatAnswerSheetIfPresent(Institution $institution, User $actor): bool
    {
        $archivePath = (string) config('seed.icat_answer_sheet.archive_path');
        $ledgerPath = (string) config('seed.icat_answer_sheet.ledger_path');
        if ($archivePath === '' || $ledgerPath === '' || ! is_file($archivePath) || ! is_file($ledgerPath)) {
            return false;
        }

        $actualArchive = hash_file('sha256', $archivePath);
        $actualLedger = hash_file('sha256', $ledgerPath);
        if (! is_string($actualArchive) || ! hash_equals(IcatRealMaterialsSeeder::ARCHIVE_SHA256, $actualArchive)
            || ! is_string($actualLedger) || ! hash_equals(IcatRealMaterialsSeeder::LEDGER_SHA256, $actualLedger)) {
            throw new RuntimeException('Recovered ICAT answer sheet source files exist but failed SHA-256 verification.');
        }

        $alreadySeeded = OmrTemplateAuthoringDraft::query()
            ->where('institution_id', $institution->id)
            ->where('authoring_json->import_provenance->seed->tag', IcatRealMaterialsSeeder::SEED_TAG)
            ->exists();
        if ($alreadySeeded || OmrAnswerSheetTemplate::query()->where('institution_id', $institution->id)->where('code', IcatRealMaterialsSeeder::CODE)->exists()) {
            return false;
        }

        $importer = app(ImportAnswerSheetBundle::class);
        $inspection = $importer->inspect($archivePath);
        $summary = $inspection['summary'];
        $manifest = $inspection['manifest'];
        if (($summary['code'] ?? null) !== IcatRealMaterialsSeeder::CODE
            || ($summary['page_count'] ?? null) !== 2
            || ($summary['recognition_guide_count'] ?? null) !== 190
            || ($manifest['source_kind'] ?? null) !== OmrTemplateAuthoringDraft::SOURCE_IMAGE
            || ($manifest['registration_mode'] ?? null) !== OmrRegistrationMode::DocumentBound->value
            || ($manifest['qr_mode'] ?? null) !== OmrQrMode::Disabled->value) {
            throw new RuntimeException('Recovered ICAT archive inspection did not match expected 2-page 190-guide specification.');
        }

        $ledger = json_decode((string) file_get_contents($ledgerPath), true, 512, JSON_THROW_ON_ERROR);
        $draft = $importer->importForGroundZeroSeed($archivePath, (int) $institution->id, $actor);

        $authoring = (array) $draft->authoring_json;
        $authoring['import_provenance']['seed'] = [
            'tag' => IcatRealMaterialsSeeder::SEED_TAG,
            'archive_sha256' => IcatRealMaterialsSeeder::ARCHIVE_SHA256,
            'ledger_sha256' => IcatRealMaterialsSeeder::LEDGER_SHA256,
            'draft_id' => (int) $draft->id,
            'template_id' => (int) $draft->template_id,
            'institution_id' => (int) $institution->id,
            'owner_user_id' => (int) $actor->id,
        ];
        $authoring['import_provenance']['recovery_provenance'] = [
            'replacement_archive_sha256' => IcatRealMaterialsSeeder::ARCHIVE_SHA256,
            'recovery_ledger_sha256' => IcatRealMaterialsSeeder::LEDGER_SHA256,
            'original_unchanged' => $ledger['original_unchanged'] ?? true,
            'native_mirrors_and_uncorrupted_values_agree' => $ledger['native_mirrors_and_uncorrupted_values_agree'] ?? false,
        ];
        $draft->update(['authoring_json' => $authoring]);

        return true;
    }

    private function seedReviewedCmiBenchmarkSet(Institution $institution, AcademicCycle $cycle, User $actor): void
    {
        if (AdmissionBenchmarkActivation::currentForCycle((int) $cycle->id) !== null) {
            return;
        }

        $assetPath = database_path('seed-assets/ground-zero/cmi-benchmark-baseline.json.gz');
        if (! is_file($assetPath)) {
            throw new RuntimeException('Missing ground-zero CMI benchmark asset: '.$assetPath);
        }

        $raw = @file_get_contents($assetPath);
        $decodedJson = is_string($raw) ? @gzdecode($raw) : false;
        $payload = is_string($decodedJson) ? json_decode($decodedJson, true, 512, JSON_THROW_ON_ERROR) : null;
        if (! is_array($payload) || ($payload['schema'] ?? null) !== 'ground-zero-cmi-successor-v1' || ! is_array($payload['programs'] ?? null)) {
            throw new RuntimeException('Malformed ground-zero CMI benchmark asset.');
        }

        $programs = Program::query()
            ->where('institution_id', $institution->id)
            ->where('is_active', true)
            ->where('is_admission_offered', true)
            ->get()
            ->keyBy('code');

        $protocol = app(BenchmarkSuccessorDraftProtocol::class);
        $sourceFingerprint = app(BenchmarkSuccessorSourceFingerprint::class);
        $schemaDigest = $protocol->contentDigest([]);
        $now = now();

        $proposalLists = [];
        foreach ($payload['programs'] as $programCode => $entry) {
            if (! $programs->has($programCode)) {
                throw new RuntimeException("Missing active program {$programCode} for CMI benchmark scaffold.");
            }
            $proposalLists[$programCode] = $entry['content']['education_relationship_proposals'] ?? [];
        }
        $sourceDigestsByCode = $sourceFingerprint->digests((int) $institution->id, $proposalLists);

        $pins = [];
        foreach ($payload['programs'] as $programCode => $entry) {
            /** @var Program $program */
            $program = $programs->get($programCode);
            $content = $entry['content'];
            $contentDigest = $protocol->contentDigest($content);
            $draftIdentity = (string) Str::uuid();
            $revisionIdentity = (string) Str::uuid();

            $draft = AdmissionBenchmarkDraft::query()
                ->where('institution_id', $institution->id)
                ->where('program_id', $program->id)
                ->where('academic_cycle_id', $cycle->id)
                ->first();

            if ($draft === null) {
                $draft = AdmissionBenchmarkDraft::query()->create([
                    'institution_id' => $institution->id,
                    'program_id' => $program->id,
                    'academic_cycle_id' => $cycle->id,
                    'base_benchmark_set_id' => null,
                    'feature_schema_digest' => $schemaDigest,
                    'feature_schema_json' => [],
                    'current_version' => 1,
                    'draft_protocol' => 'incomplete_successor',
                    'draft_identity' => $draftIdentity,
                    'target_definition_identity' => BenchmarkSuccessorDraftProtocol::TARGET_DEFINITION_IDENTITY,
                ]);

                $revision = AdmissionBenchmarkRevision::query()->create([
                    'draft_id' => $draft->id,
                    'version' => 1,
                    'actor_id' => $actor->id,
                    'old_content' => null,
                    'content' => $content,
                    'reason' => 'Ground-zero reviewed CMI successor baseline for '.$programCode,
                    'predecessor_revision_id' => null,
                    'predecessor_sha256' => null,
                    'command_receipt' => (string) Str::uuid(),
                    'base_benchmark_set_id' => null,
                    'feature_schema_digest' => $schemaDigest,
                    'feature_schema_json' => [],
                    'revision_identity' => $revisionIdentity,
                    'content_sha256' => $contentDigest,
                    'authoring_version' => (string) ($entry['authoring_version'] ?? 'successor-json-v6'),
                    'digest_version' => 'canonical-json-sha256-v1',
                    'target_definition_identity' => BenchmarkSuccessorDraftProtocol::TARGET_DEFINITION_IDENTITY,
                ]);
            } else {
                $verified = $protocol->verifiedCurrentChain($draft);
                $revision = $verified['current'];
                if ($revision === null) {
                    throw new RuntimeException("Existing CMI draft for {$programCode} has no current revision.");
                }
            }

            $pins[(string) $program->id] = [
                'draft_identity' => (string) $draft->draft_identity,
                'revision_identity' => (string) $revision->revision_identity,
                'version' => (int) $revision->version,
                'content_sha256' => (string) $revision->content_sha256,
                'source_sha256' => $sourceDigestsByCode[$programCode],
                'excluded_relationships' => array_values($entry['excluded_relationships'] ?? []),
            ];
        }

        $manifest = [
            'protocol' => 'successor-cmi-v1',
            'institution_id' => (int) $institution->id,
            'academic_cycle_id' => (int) $cycle->id,
            'predecessor_id' => null,
            'programs' => $pins,
        ];

        $set = new AdmissionBenchmarkSet([
            'institution_id' => $institution->id,
            'version' => 1,
            'predecessor_id' => null,
            'status' => 'published',
            'name' => (string) ($payload['set']['name'] ?? 'CMI successor benchmark set'),
            'change_reason' => 'Ground-zero institutional CMI baseline from reviewed successor package.',
            'schema_sha256' => hash('sha256', json_encode([], JSON_THROW_ON_ERROR)),
            'content_sha256' => str_repeat('0', 64),
            'publication_manifest_json' => $manifest,
            'lock_version' => 0,
            'created_by_user_id' => $actor->id,
            'published_by_user_id' => $actor->id,
            'published_at' => $now,
            'idempotency_key' => 'ground-zero:benchmark.successor.publish:'.$institution->id.':v1',
            'import_payload_sha256' => hash('sha256', json_encode($pins, JSON_THROW_ON_ERROR | JSON_PRESERVE_ZERO_FRACTION)),
        ]);
        $set->content_sha256 = $set->computedContentDigest();
        $set->save();

        AdmissionBenchmarkActivation::query()->create([
            'institution_id' => $institution->id,
            'academic_cycle_id' => $cycle->id,
            'benchmark_set_id' => $set->id,
            'sequence' => 1,
            'activated_by_user_id' => $actor->id,
            'idempotency_key' => 'ground-zero:benchmark.activate:'.$cycle->id.':v1',
            'activated_at' => $now,
            'superseded_at' => null,
            'idempotency_payload_sha256' => $set->content_sha256,
            'expected_current_activation_id' => null,
        ]);
    }
}
