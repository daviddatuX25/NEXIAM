<?php

declare(strict_types=1);

use App\Admission\Actions\AcceptAdmissionAttempt;
use App\Admission\Actions\SubmitAdmissionAttempt;
use App\Admission\Data\AdmissionIntakeData;
use App\AdmissionEngine\Support\UnreviewedCmiDefaults;
use App\Assessment\Actions\ActivateTestKitVersion;
use App\Assessment\Actions\FinalizeGradingSession;
use App\Assessment\Actions\RecordScores;
use App\Authorization\CapabilityCatalog;
use App\Examination\Actions\CreateDirectAssessmentCohort;
use App\Foundation\Actions\SaveEducationCatalogEntry;
use App\Foundation\Actions\SetEducationCatalogLifecycle;
use App\Models\Admission\AdmissionAttempt;
use App\Models\Admission\AdmissionBenchmarkDraft;
use App\Models\Admission\AdmissionBenchmarkRevision;
use App\Models\Assessment\GradingSession;
use App\Models\Assessment\ScoreRecord;
use App\Models\Assessment\TestInstrumentVersion;
use App\Models\Assessment\TestKitVersion;
use App\Models\Communications\PublicPolicy;
use App\Models\Examination\ExamSession;
use App\Models\Foundation\AcademicCycle;
use App\Models\Foundation\ApplicationWindow;
use App\Models\Foundation\EducationCatalogEntry;
use App\Models\Foundation\Institution;
use App\Models\Foundation\Program;
use App\Models\User;
use App\Release\Actions\PrepareResultDocument;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Spatie\Permission\Models\Permission;
use Symfony\Component\Process\Process;

/**
 * Record fictional reports through ordinary Kit activation, scoring and finalization.
 * The guarded test profile exercises institutional policy shape, not genuine material qualification or administration.
 *
 * @return array{profile:TestInstrumentVersion,kit_version:TestKitVersion,assessment:array{session:ExamSession,grading_session:GradingSession,assignment_count:int},records:list<ScoreRecord>,grading_session:GradingSession}
 */
function recordFictionalCmiFinalAptitudes(
    AdmissionAttempt $attempt,
    AcademicCycle $cycle,
    User $actor,
): array {
    $capabilities = [
        CapabilityCatalog::GUIDANCE_ASSESSMENT_CATALOG,
        CapabilityCatalog::GUIDANCE_EXAM_SCHEDULE,
        CapabilityCatalog::GUIDANCE_SCORING_MANUAL,
    ];
    foreach ($capabilities as $capability) {
        Permission::findOrCreate($capability, 'web');
    }
    $actor->givePermissionTo($capabilities);

    $profile = createExternalFinalTestProfile(
        $actor,
        externalFinalConstructIds(),
        'FICTIONAL-CMI-'.$attempt->getKey(),
        isDemo: false,
    );
    $kit = testKitSetupOnlyFixture($actor, $profile);
    $kitVersion = app(ActivateTestKitVersion::class)->handle(
        $actor,
        (int) $kit['kit']->getKey(),
        (int) $kit['version']->getKey(),
        [
            'expected_revision' => (int) $kit['version']->revision,
            'idempotency_key' => 'fictional-cmi-kit-'.$attempt->getKey(),
            'academic_cycle_id' => (int) $cycle->getKey(),
        ],
    );
    $assessment = app(CreateDirectAssessmentCohort::class)->handle(
        cycle: $cycle,
        attemptIds: [(int) $attempt->getKey()],
        actor: $actor,
        label: 'Fictional software-only final-input fixture '.$attempt->getKey(),
        kitVersion: $kitVersion,
    );
    $records = app(RecordScores::class)->handle(
        gradingSession: $assessment['grading_session'],
        attempt: $attempt,
        scores: externalFinalScoreEntries($profile),
        actor: $actor,
        idempotencyKey: 'fictional-cmi-final-scores-'.$attempt->getKey(),
        scoringMode: 'manual_converted',
        testKitVersionId: (int) $kitVersion->getKey(),
    );
    $gradingSession = app(FinalizeGradingSession::class)->handle(
        $assessment['grading_session'],
        $actor,
    );
    app(PrepareResultDocument::class)->handle($attempt, $actor);

    return [
        'profile' => $profile,
        'kit_version' => $kitVersion,
        'assessment' => $assessment,
        'records' => $records,
        'grading_session' => $gradingSession,
    ];
}

/**
 * @param  array{institution_id:int,cycle_id:int,guidance_id:int}  $fixture
 * @return array{actor:User,attempt:AdmissionAttempt,program:Program,revision:AdmissionBenchmarkRevision,aptitudes:array,education_proposal:array<string,mixed>,education_entry:EducationCatalogEntry}
 */
function createFictionalCmiAcceptedApplicant(array $fixture): array
{
    $institution = Institution::query()->findOrFail($fixture['institution_id']);
    $cycle = AcademicCycle::query()->findOrFail($fixture['cycle_id']);
    $actor = User::query()->findOrFail($fixture['guidance_id']);
    $program = Program::query()->where('institution_id', $institution->id)->where('code', 'BSIT')->firstOrFail();
    $window = ApplicationWindow::query()->where('academic_cycle_id', $cycle->id)->where('code', 'SYN-WINDOW-2026-A')->firstOrFail();
    $policy = PublicPolicy::designatedIntake((int) $institution->id)
        ?? throw new RuntimeException('The fictional CMI command requires a designated intake policy.');
    $policyRevision = $policy->publishedRevision
        ?? throw new RuntimeException('The fictional CMI command requires a published intake policy revision.');

    $default = app(UnreviewedCmiDefaults::class)->forProgram('BSIT');
    $educationProposal = collect($default['education_relationship_proposals'])->first(static fn (array $proposal): bool => ($proposal['pathway'] ?? null) === 'new'
        && ($proposal['source_namespace'] ?? null) === 'application-suggestions.json#shs'
        && ($proposal['status'] ?? null) === 'unreviewed'
        && ($proposal['source_key'] ?? null) === 'legacy-strand-stem'
        && ($proposal['category'] ?? null) !== null,
    );
    if (! is_array($educationProposal)) {
        throw new RuntimeException('The fictional CMI command requires an existing unreviewed SHS source proposal.');
    }
    $entryId = DB::table('education_catalog_source_crosswalks')
        ->where('institution_id', $institution->id)
        ->where('source_namespace', $educationProposal['source_namespace'])
        ->where('source_key', $educationProposal['source_key'])
        ->value('education_catalog_entry_id');
    $entry = EducationCatalogEntry::query()->where('institution_id', $institution->id)->findOrFail($entryId);
    if (! $entry->is_active) {
        $admin = User::query()->where('email', config('seed.admin.email'))->firstOrFail();
        if ($entry->acronym === null || trim($entry->acronym) === '') {
            $entry = app(SaveEducationCatalogEntry::class)->handle([
                'id' => (int) $entry->id, 'expected_version' => (int) $entry->version,
                'category' => 'strands', 'name' => $entry->name, 'acronym' => 'QA-ICT',
                'classification' => $entry->classification,
                'aliases' => [...($entry->aliases ?? []), 'Fictional software fixture acronym; not an official source acronym'],
                'idempotency_key' => (string) Str::uuid(),
            ], $admin, $institution);
        }
        app(SetEducationCatalogLifecycle::class)->handle(
            $admin, $institution, 'strands', [(int) $entry->id], [(int) $entry->id => (int) $entry->version], true, (string) Str::uuid(),
        );
        $entry->refresh();
    }
    $suffix = strtolower(substr(str_replace('-', '', (string) Str::uuid()), 0, 10));
    $phone = '0917'.random_int(1_000_000, 9_999_999);

    $submission = app(SubmitAdmissionAttempt::class)->handle(
        $institution,
        $cycle,
        $window,
        new AdmissionIntakeData(
            firstName: 'Fictional',
            lastName: 'CMI Command '.$suffix,
            birthdate: '2008-04-12',
            sex: 'female',
            contactEmail: 'fictional-cmi-command-'.$suffix.'@example.test',
            applicantType: 'new',
            programPreferenceCodes: ['BSIT', 'BA-Psych'],
            contactPhone: $phone,
            lastSchoolEnrolled: 'Fictional Practice Senior High School',
            strand: $entry->name,
            addressLine: '1 Fictional Test Lane',
            city: 'Tagudin',
            province: 'Ilocos Sur',
            zipCode: '2714',
            termsAccepted: true,
            publicPolicyId: (int) $policy->id,
            publicPolicyRevisionId: (int) $policyRevision->id,
            publicPolicyRevisionDigest: $policyRevision->contentDigest(),
            gwa: 86.25,
            gwaScale: 'percentage_100',
            indigenousPeoplesStatus: 'no',
            pwdStatus: 'no',
            soloParentStatus: 'no',
            fourPsStatus: 'no',
            citizenship: 'Filipino',
            placeOfBirth: 'Tagudin, Ilocos Sur',
            shsCompletionStatus: 'graduated',
            shsSchoolAddress: 'Tagudin, Ilocos Sur',
            shsCompletionMonth: 5,
            shsCompletionYear: 2026,
            educationCatalogEntryId: (int) $entry->id,
            educationCatalogEntryVersion: (int) $entry->version,
            educationCatalogChoice: 'listed',
        ),
        'public',
    );
    $submitted = $submission['attempt'];
    $submitted->forceFill(['payload' => [...$submitted->payload, 'cmi_data_kind' => 'fictional']])->save();
    $registrar = User::query()->where('email', 'registrar.clerk@nexiam.test')->firstOrFail();
    $attempt = app(AcceptAdmissionAttempt::class)->handle($submitted, $registrar, 1);
    $aptitudes = recordFictionalCmiFinalAptitudes($attempt, $cycle, $actor);

    $draft = AdmissionBenchmarkDraft::query()->where('institution_id', $institution->id)
        ->where('program_id', $program->id)->where('academic_cycle_id', $cycle->id)->firstOrFail();
    $revision = AdmissionBenchmarkRevision::query()->where('draft_id', $draft->id)
        ->where('version', $draft->current_version)->firstOrFail();

    return [
        'actor' => $actor,
        'attempt' => $attempt,
        'program' => $program,
        'revision' => $revision,
        'aptitudes' => $aptitudes,
        'education_proposal' => $educationProposal,
        'education_entry' => $entry,
    ];
}

function createFictionalCmiOwnedTarget(): string
{
    $path = '/tmp/nexiam-cmi-fictional-'.bin2hex(random_bytes(12)).'.sqlite';
    $handle = fopen($path, 'x');
    if ($handle === false) {
        throw new RuntimeException('Could not exclusively create the fictional CMI SQLite target.');
    }
    fclose($handle);

    return $path;
}

/**
 * Prepare only the isolated software-test foundation and current benchmark fixture.
 * The returned database is always a new, zero-table SQLite file owned by this test.
 *
 * @return array{institution_id:int,cycle_id:int,guidance_id:int}
 */
function bootstrapFictionalCmiJourney(string $path, string $storageRoot): array
{
    $bootstrap = <<<'PHP'
require 'vendor/autoload.php';
$app = require 'bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();
\Carbon\Carbon::setTestNow('2026-11-01 12:00:00');
$path = getenv('NEXIAM_CMI_FICTIONAL_DATABASE');
$storage = getenv('NEXIAM_CMI_FICTIONAL_STORAGE');
config([
    'database.default' => 'sqlite',
    'database.connections.sqlite.database' => $path,
    'database.connections.sqlite.url' => null,
    'filesystems.disks.local.root' => $storage,
    'filesystems.disks.public.root' => $storage.'/public',
    'admission_engine.successor_authoring_enabled' => true,
    'admission_engine.profile_generation_enabled' => true,
    'admission_engine.cmi_enabled' => true,
]);
Illuminate\Support\Facades\DB::purge('sqlite');
Illuminate\Support\Facades\DB::setDefaultConnection('sqlite');
$connection = Illuminate\Support\Facades\DB::connection();
if (! app()->environment('testing') || ! app()->runningInConsole()
    || $connection->getDriverName() !== 'sqlite' || $connection->getDatabaseName() !== $path
    || ! in_array(config('database.connections.sqlite.url'), [null, ''], true)
    || ! in_array(getenv('DB_URL'), [false, ''], true)
    || ! is_file($path) || is_link($path) || realpath($path) !== $path
    || dirname($path) !== '/tmp' || ! str_starts_with(basename($path), 'nexiam-cmi-fictional-')
    || ! str_ends_with($path, '.sqlite')) {
    throw new RuntimeException('Refusing a target outside this isolated fictional CMI test.');
}
$tableCount = (int) $connection->scalar("SELECT count(*) FROM sqlite_master WHERE type='table' AND name NOT LIKE 'sqlite_%'");
if ($tableCount !== 0) {
    throw new RuntimeException('Fictional CMI bootstrap requires a newly created zero-table SQLite file.');
}
Illuminate\Support\Facades\Artisan::call('migrate', ['--database' => 'sqlite', '--force' => true]);
(new Database\Seeders\DatabaseSeeder)->run(Database\Seeders\DatabaseSeeder::testSeeders());
(new Database\Seeders\PublicIntakeConsentDemoSeeder)->run();
putenv('NEXIAM_CMI_BENCHMARK_DEFAULTS=1');
putenv('NEXIAM_CMI_BENCHMARK_DATABASE='.$path);
putenv('EDUCATION_CATALOG_REFERENCE_SEED_ENABLED=true');
putenv('EDUCATION_CATALOG_REFERENCE_SEED_DATABASE='.$path);
(new Database\Seeders\EducationCatalogReferenceSeeder)->run();
$connection = Illuminate\Support\Facades\DB::connection();
if (! app()->environment('testing') || ! app()->runningInConsole()
    || config('database.default') !== 'sqlite' || $connection->getDriverName() !== 'sqlite'
    || $connection->getDatabaseName() !== $path || ! is_file($path) || is_link($path)
    || realpath($path) !== $path || dirname($path) !== '/tmp'
    || ! str_starts_with(basename($path), 'nexiam-cmi-fictional-')
    || ! in_array(getenv('DB_URL'), [false, ''], true)) {
    throw new RuntimeException('Refusing source-qualified CMI fixture imports outside the exact owned fictional SQLite target.');
}
$sourcePackage = app(App\Foundation\Support\EducationCatalogSourcePackage::class)->loadAndValidate();
$institution = App\Models\Foundation\Institution::current();
$admin = App\Models\User::query()->where('email', config('seed.admin.email'))->firstOrFail();
foreach (array_chunk($sourcePackage['records'], 25) as $batchIndex => $batch) {
    $rows = array_map(static fn (array $record): array => [
        'category' => 'previous_courses',
        'name' => $record['title'],
        'aliases' => [],
        'qualification_level' => $record['qualification_level'],
        'discipline_code' => null,
        'discipline_name' => null,
        'classification_provenance' => $record['classification_provenance'],
        'expected_version' => 0,
    ], $batch);
    Illuminate\Support\Facades\DB::transaction(function () use ($batch, $batchIndex, $rows, $sourcePackage, $institution, $admin): void {
        foreach ($batch as $record) {
            $identityExists = Illuminate\Support\Facades\DB::table('education_catalog_source_crosswalks')
                ->where('institution_id', $institution->getKey())
                ->where('source_namespace', $record['source_namespace'])
                ->where('source_key', $record['source_key'])
                ->exists();
            if ($identityExists) {
                throw new RuntimeException('The isolated CMI fixture source identity already exists before verified import.');
            }
        }
        $entries = app(App\Foundation\Actions\ApplyEducationCatalogImport::class)->handleVerifiedSourceRows([
            'idempotency_key' => 'fictional-cmi-heida-bachelor:'.$sourcePackage['package_hash'].':'.$batchIndex,
            'rows' => $rows,
        ], $admin, $institution);
        if (count($entries) !== count($batch)) {
            throw new RuntimeException('The source-qualified CMI fixture import returned an incomplete batch.');
        }
        foreach ($batch as $index => $record) {
            $entry = $entries[$index];
            $expectedProvenance = [...$record['classification_provenance'], 'local_corrections' => []];
            if ((int) $entry->institution_id !== (int) $institution->getKey()
                || $entry->category !== 'previous_courses'
                || $entry->name !== $record['title']
                || $entry->qualification_level !== 'bachelor'
                || $entry->discipline_code !== null
                || $entry->discipline_name !== null
                || $entry->classification_provenance !== $expectedProvenance
                || $entry->is_active) {
                throw new RuntimeException('A fictional CMI source import did not preserve exact explicit-bachelor provenance or inactive lifecycle.');
            }
            Illuminate\Support\Facades\DB::table('education_catalog_source_crosswalks')->insert([
                'institution_id' => $institution->getKey(),
                'education_catalog_entry_id' => $entry->getKey(),
                'source_namespace' => $record['source_namespace'],
                'source_key' => $record['source_key'],
                'source_url' => $record['source_url'],
                'source_as_of' => $record['retrieved_at'].' (HEIDA directory filter accessed; publication date unavailable)',
                'source_version' => 'HEIDA public All Programs filter; captured 2026-11-06',
                'source_category' => 'bachelor-program-observation',
                'source_classification' => 'bachelor-by-explicit-title; discipline-unclassified',
                'source_status' => 'observed-reference',
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }
    });
}
$suggestions = json_decode((string) file_get_contents(base_path('database/data/application-suggestions.json')), true, 512, JSON_THROW_ON_ERROR);
$programSources = collect($suggestions['lists']['programs'] ?? [])->keyBy('key');
$starterKeys = [];
$defaults = app(App\AdmissionEngine\Support\UnreviewedCmiDefaults::class);
foreach (App\Models\Foundation\Program::query()->where('institution_id', $institution->getKey())
    ->where('is_active', true)->where('is_admission_offered', true)->get() as $program) {
    foreach ($defaults->forProgram((string) $program->code)['education_relationship_proposals'] as $proposal) {
        if (($proposal['pathway'] ?? null) === 'transferee'
            && ($proposal['source_namespace'] ?? null) === 'application-suggestions.json#programs') {
            $starterKeys[(string) $proposal['source_key']] = true;
        }
    }
}
if (count($starterKeys) !== 6) {
    throw new RuntimeException('The source-qualified CMI fixture requires exactly six approved starter-course identities.');
}
foreach (array_keys($starterKeys) as $sourceKey) {
    $source = $programSources->get($sourceKey);
    if (! is_array($source) || ($source['category'] ?? null) !== 'transferee-program'
        || ! is_string($source['label'] ?? null) || preg_match('/\ABachelor\s+(?:of|in)\b/i', $source['label']) !== 1
        || ! is_string($source['sourceUrl'] ?? null) || parse_url($source['sourceUrl'], PHP_URL_SCHEME) !== 'https') {
        throw new RuntimeException('A starter-course qualification correction lacks exact source metadata explicitly naming a bachelor degree.');
    }
    $crosswalk = Illuminate\Support\Facades\DB::table('education_catalog_source_crosswalks')
        ->where('institution_id', $institution->getKey())
        ->where('source_namespace', 'application-suggestions.json#programs')
        ->where('source_key', $sourceKey)->first();
    $entry = $crosswalk === null ? null : App\Models\Foundation\EducationCatalogEntry::query()
        ->where('institution_id', $institution->getKey())->find($crosswalk->education_catalog_entry_id);
    if ($entry === null || $entry->category !== 'previous_courses' || $entry->name !== $source['label']
        || $entry->qualification_level !== null || $crosswalk->source_url !== $source['sourceUrl']) {
        throw new RuntimeException('A starter-course source identity or catalog state changed before its exact qualification correction.');
    }
    $corrected = app(App\Foundation\Actions\SaveEducationCatalogEntry::class)->handle([
        'id' => (int) $entry->getKey(),
        'expected_version' => (int) $entry->version,
        'category' => 'previous_courses',
        'name' => $entry->name,
        'aliases' => $entry->aliases ?? [],
        'acronym' => $entry->acronym,
        'qualification_level' => 'bachelor',
        'discipline_code' => $entry->discipline_code,
        'discipline_name' => $entry->discipline_name,
        'idempotency_key' => 'fictional-cmi-starter-bachelor:'.hash('sha256', $sourceKey),
    ], $admin, $institution);
    if ($corrected->qualification_level !== 'bachelor' || $corrected->is_active) {
        throw new RuntimeException('A test-only qualification correction changed more than the source-proven level.');
    }
}
(new Database\Seeders\CmiBenchmarkDefaultsSeeder)->run();
$institution = App\Models\Foundation\Institution::current();
$proposal = app(App\AdmissionEngine\Support\UnreviewedCmiDefaults::class)->forProgram('BSIT');
$choice = collect($proposal['education_relationship_proposals'])->first(fn (array $row): bool => $row['pathway'] === 'new'
        && $row['source_key'] === 'legacy-strand-stem'
        && $row['category'] !== null);
$entryId = Illuminate\Support\Facades\DB::table('education_catalog_source_crosswalks')->where('institution_id', $institution->id)
    ->where('source_namespace', $choice['source_namespace'])->where('source_key', $choice['source_key'])->value('education_catalog_entry_id');
$entry = App\Models\Foundation\EducationCatalogEntry::query()->findOrFail($entryId);
$admin = App\Models\User::query()->where('email', config('seed.admin.email'))->firstOrFail();
if ($entry->acronym === null || trim($entry->acronym) === '') {
    $entry = app(App\Foundation\Actions\SaveEducationCatalogEntry::class)->handle([
        'id' => (int) $entry->id, 'expected_version' => (int) $entry->version,
        'category' => 'strands', 'name' => $entry->name, 'acronym' => 'QA-ICT',
        'classification' => $entry->classification, 'aliases' => [...($entry->aliases ?? []), 'Fictional software fixture acronym; not an official source acronym'],
        'idempotency_key' => (string) Illuminate\Support\Str::uuid(),
    ], $admin, $institution);
}
app(App\Foundation\Actions\SetEducationCatalogLifecycle::class)->handle(
    $admin, $institution, 'strands', [(int) $entry->id], [(int) $entry->id => (int) $entry->version], true, (string) Illuminate\Support\Str::uuid(),
);
$institution = App\Models\Foundation\Institution::query()->where('code', 'SYN-INST-001')->firstOrFail();
$cycle = App\Models\Foundation\AcademicCycle::query()->where('institution_id', $institution->id)->where('code', 'SYN-CYCLE-2026')->firstOrFail();
echo json_encode([
    'institution_id' => (int) $institution->id,
    'cycle_id' => (int) $cycle->id,
    'guidance_id' => (int) App\Models\User::query()->where('email', 'guidance.counselor@nexiam.test')->value('id'),
], JSON_THROW_ON_ERROR);
PHP;

    $process = new Process([PHP_BINARY, '-r', $bootstrap], dirname(__DIR__, 2), [
        'APP_ENV' => 'testing',
        'DB_CONNECTION' => 'sqlite',
        'DB_DATABASE' => $path,
        'DB_URL' => '',
        'NEXIAM_CMI_FICTIONAL_DATABASE' => $path,
        'NEXIAM_CMI_FICTIONAL_STORAGE' => $storageRoot,
        'EDUCATION_CATALOG_REFERENCE_SEED_ENABLED' => 'true',
        'EDUCATION_CATALOG_REFERENCE_SEED_DATABASE' => $path,
        'NEXIAM_CMI_BENCHMARK_DEFAULTS' => '1',
        'NEXIAM_CMI_BENCHMARK_DATABASE' => $path,
    ]);
    $process->setTimeout(300);
    $process->run();
    if (! $process->isSuccessful()) {
        throw new RuntimeException('Isolated fictional CMI bootstrap failed: '.$process->getErrorOutput().' '.$process->getOutput());
    }

    return json_decode($process->getOutput(), true, flags: JSON_THROW_ON_ERROR);
}
