<?php

namespace Database\Seeders;

use App\Assessment\Actions\StartTestKitPreparation;
use App\Assessment\Actions\SaveTestInstrumentDraft;
use App\Assessment\Actions\SaveTestKitPreparation;
use App\Assessment\Support\TestInstrumentAccess;
use App\Foundation\Actions\RecordAuditEvent;
use App\Foundation\Support\HandoffSeedTarget;
use App\Models\Assessment\TestInstrument;
use App\Models\Assessment\TestInstrumentMetric;
use App\Models\Assessment\TestInstrumentVersion;
use App\Models\Assessment\TestKit;
use App\Models\Foundation\AptitudeArea;
use App\Models\Foundation\Institution;
use App\Models\StaffProfile;
use App\Models\User;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use RuntimeException;

final class SixAptitudeComputationDefaultsSeeder extends Seeder
{
    private const INSTRUMENT_CODE = 'OASIS-3-ICAT';

    private const KIT_CODE = 'TK-ICAT-2026';

    /** @var array<string, array{name:string, maximum:int, construct:string, subtest:?string}> */
    private const METRICS = [
        'VOCABULARY_RAW' => ['name' => 'Vocabulary Raw Score', 'maximum' => 40, 'construct' => 'VERBAL', 'subtest' => 'VOCABULARY'],
        'COMPUTATION_RAW' => ['name' => 'Computation Raw Score', 'maximum' => 30, 'construct' => 'QUANT', 'subtest' => 'COMPUTATION'],
        'SPATIAL_RAW' => ['name' => 'Spatial Raw Score', 'maximum' => 20, 'construct' => 'SPATIAL', 'subtest' => 'SPATIAL'],
        'WORD_COMP_RAW' => ['name' => 'Word Comparison Raw Score', 'maximum' => 100, 'construct' => 'MEMORY', 'subtest' => 'WORD_COMP'],
        'GENERAL_ABILITY_RAW' => ['name' => 'General Ability Raw Score', 'maximum' => 70, 'construct' => 'LOGIC', 'subtest' => null],
        'MANUAL_DEXTERITY_RAW' => ['name' => 'Manual Dexterity Raw Score', 'maximum' => 120, 'construct' => 'LANGUAGE', 'subtest' => null],
    ];

    /** @var array<string, array{name:string, count:int, options:list<string>}> */
    private const SUBTESTS = [
        'VOCABULARY' => ['name' => 'Vocabulary', 'count' => 40, 'options' => ['A-B', 'A-C', 'A-D', 'B-C', 'B-D', 'C-D']],
        'COMPUTATION' => ['name' => 'Computation', 'count' => 30, 'options' => ['A', 'B', 'C', 'D', 'E']],
        'SPATIAL' => ['name' => 'Spatial', 'count' => 20, 'options' => ['A', 'B', 'C', 'D']],
        'WORD_COMP' => ['name' => 'Word Comparison', 'count' => 100, 'options' => ['S', 'D']],
    ];

    /** @var array<string, list<string>> */
    private const SUM_INPUTS = [
        'GENERAL_ABILITY_RAW' => ['VOCABULARY_RAW', 'COMPUTATION_RAW'],
        'MANUAL_DEXTERITY_RAW' => ['SPATIAL_RAW', 'WORD_COMP_RAW'],
    ];

    public function preflight(): void
    {
        HandoffSeedTarget::assertVerified();
        if (getenv('NEXIAM_ASSESSMENT_DEFAULTS') !== '1') {
            throw new RuntimeException('Six-aptitude defaults require explicit NEXIAM_ASSESSMENT_DEFAULTS=1.');
        }
        $actor = $this->actor();
        $institutionId = app(TestInstrumentAccess::class)->institutionId($actor);
        if (! Institution::query()->whereKey($institutionId)->where('code', HandoffSeedTarget::institutionCode())->exists()
            || ! $actor->staffProfile()->where('status', StaffProfile::STATUS_ACTIVE)->where('institution_id', $institutionId)->exists()) {
            throw new AuthorizationException('Current assessment authoring authority for the exact handoff institution is required.');
        }
        $required = array_column(self::METRICS, 'construct');
        if (AptitudeArea::query()->whereIn('code', $required)->where('is_active', true)->count() !== count($required)) {
            throw new RuntimeException('The six existing active aptitude constructs are required before assessment defaults.');
        }
    }

    public function run(): void
    {
        $this->preflight();
        DB::transaction(function (): void {
            $actor = $this->actor();
            $institutionId = app(TestInstrumentAccess::class)->institutionId($actor);
            Institution::query()->lockForUpdate()->findOrFail($institutionId);
            $this->preflight();

            $instrument = TestInstrument::query()->where('institution_id', $institutionId)
                ->where('code', self::INSTRUMENT_CODE)->lockForUpdate()->first();
            $kit = TestKit::query()->where('institution_id', $institutionId)
                ->where('code', self::KIT_CODE)->lockForUpdate()->first();
            if ($instrument !== null || $kit !== null) {
                return;
            }

            $instrument = new TestInstrument;
            $instrument->forceFill([
                'institution_id' => $institutionId,
                'code' => self::INSTRUMENT_CODE,
                'is_synthetic' => true,
            ])->save();
            $draft = TestInstrumentVersion::query()->create([
                'test_instrument_id' => $instrument->id,
                'version_number' => 1,
                'status' => TestInstrumentVersion::STATUS_DRAFT,
                'display_name' => 'Six-aptitude computations · editable starting definition',
                'lock_version' => 1,
                'created_by_user_id' => $actor->id,
            ]);
            $draft = app(SaveTestInstrumentDraft::class)->handle(
                $actor, (int) $instrument->id, (int) $draft->id, (int) $draft->lock_version,
                (string) Str::uuid(), $this->definition(),
            );

            $newKit = TestKit::query()->create([
                'public_id' => (string) Str::uuid(),
                'institution_id' => $institutionId,
                'code' => self::KIT_CODE,
                'name' => 'Six-aptitude computation starting Kit · draft only',
                'is_synthetic' => true,
                'created_by_user_id' => $actor->id,
            ]);
            $preparation = app(StartTestKitPreparation::class)->handle($actor, (int) $newKit->id, [
                'expected_family_version' => 0,
                'idempotency_key' => (string) Str::uuid(),
            ]);
            app(SaveTestKitPreparation::class)->handle($actor, (int) $newKit->id, [
                'preparation_id' => (int) $preparation->id,
                'expected_revision' => (int) $preparation->revision,
                'idempotency_key' => (string) Str::uuid(),
                'test_instrument_version_id' => (int) $draft->id,
                'norm_package_version_id' => null,
                'answer_sheet_draft_id' => null,
                'template_version_id' => null,
                'booklet_version_id' => null,
                'booklet_set_id' => null,
            ]);
            app(RecordAuditEvent::class)->handle('foundation.handoff_assessment_defaults_seeded', [
                'instrument_id' => (int) $instrument->id,
                'version_id' => (int) $draft->id,
                'test_kit_id' => (int) $newKit->id,
                'preparation_id' => (int) $preparation->id,
                'state' => 'synthetic_draft_no_norm_or_activation',
            ], (string) $actor->id);
        }, attempts: 3);
    }

    private function actor(): User
    {
        $email = getenv('NEXIAM_ASSESSMENT_DEFAULTS_ACTOR_EMAIL');
        if (! is_string($email) || trim($email) === '') {
            throw new RuntimeException('An existing assessment-defaults actor email is required.');
        }

        return User::query()->where('email', trim($email))->firstOrFail();
    }

    /** @return array<string, mixed> */
    private function definition(): array
    {
        $areas = AptitudeArea::query()->whereIn('code', array_column(self::METRICS, 'construct'))->pluck('id', 'code');
        $subtests = [];
        foreach (self::SUBTESTS as $code => $definition) {
            $items = [];
            for ($number = 1; $number <= $definition['count']; $number++) {
                $items[] = [
                    'item_code' => $code.'_Q_'.$number,
                    'local_number' => (string) $number,
                    'display_order' => $number,
                    'is_scored' => true,
                    'option_tokens' => $definition['options'],
                ];
            }
            $subtests[] = [
                'code' => $code,
                'name' => $definition['name'],
                'display_order' => count($subtests) + 1,
                'response_mode' => 'keyed_items',
                'item_order_policy' => 'fixed',
                'items' => $items,
            ];
        }
        $contract = [
            'allowed_sources' => ['manual', 'import'],
            'required_resources' => [],
            'source_requirements' => [
                'manual' => ['unit' => 'count', 'identity_requirements' => ['administration', 'metric']],
                'import' => ['unit' => 'count', 'identity_requirements' => ['administration', 'metric']],
            ],
        ];
        $metrics = [];
        foreach (self::METRICS as $code => $definition) {
            $metrics[] = [
                'code' => $code,
                'name' => $definition['name'],
                'rule_kind' => $definition['subtest'] === null ? TestInstrumentMetric::RULE_SUM_RAW_METRICS : TestInstrumentMetric::RULE_CORRECT_ITEM_COUNT,
                'subtest_code' => $definition['subtest'],
                'unit' => 'count',
                'min_raw_value' => '0',
                'max_raw_value' => (string) $definition['maximum'],
                'precision_scale' => 0,
                'is_required' => true,
                'required_output_scales' => ['percentile_rank'],
                'construct_aptitude_area_id' => (int) $areas[$definition['construct']],
                'input_codes' => self::SUM_INPUTS[$code] ?? [],
                'input_contract_json' => $contract,
            ];
        }

        return [
            'profile' => [
                'code' => self::INSTRUMENT_CODE,
                'display_name' => 'Six-aptitude computations · editable starting definition',
                'publisher_name' => 'Repository starting definition; no publisher represented',
                'form_code' => 'OASIS3_DEMO',
                'edition' => 'Existing software starting definition',
                'language' => 'English',
                'source_reference' => 'demo://oasis-3-icat/existing-six-computation-starting-definition',
                'permitted_use_reference' => 'Editable software starting definition only; no official norms, answer key, licensed instrument or institutional scoring approval is supplied.',
                'material_requirement' => TestInstrumentVersion::MATERIAL_REQUIREMENT_NO_PAPER,
                'administration_procedure_reference' => 'Existing manual/import count and sum definition; review source and applicable norms before operational approval. No OMR or paper qualification supplied.',
            ],
            'subtests' => $subtests,
            'metrics' => $metrics,
        ];
    }
}
