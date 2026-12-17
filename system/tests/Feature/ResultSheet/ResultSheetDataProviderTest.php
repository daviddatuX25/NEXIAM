<?php

use App\Assessment\Actions\AssembleTestKitPreparation;
use App\Assessment\Actions\FinalizeGradingSession;
use App\Assessment\Actions\RecordScores;
use App\Examination\Actions\CreateDirectAssessmentCohort;
use App\Models\Admission\AdmissionAttempt;
use App\Models\Assessment\GradingSession;
use App\Models\Assessment\ScoreRecord;
use App\Models\Assessment\TestKit;
use App\Models\Assessment\TestKitVersion;
use App\Models\Foundation\AcademicCycle;
use App\Models\Foundation\AptitudeArea;
use App\Models\User;
use App\ResultSheet\Data\ResultSheetDataProvider;
use App\ResultSheet\Support\ResultSheetPlaceholderService;
use Database\Seeders\FoundationalScoringSeeder;
use Illuminate\Support\Str;
use Tests\TestCase;

test('result sheet provider normalizes scalar GWA and displays only mapped new-applicant SHS history canonically', function (): void {
    $fixture = finalizedScoredFixture($this);
    $attempt = $fixture['attempts'][0];
    $attempt->forceFill([
        'gwa' => '94.17',
        'payload' => [
            'gwa_meta' => [
                'normalized' => 94.17,
                'raw_value' => 3.5,
                'scale' => 'gpa_4_highest',
            ],
        ],
        'applicant_type' => 'new',
        'strand' => 'Science, Technology, Engineering, and Mathematics (STEM) (Strengthened SHS elective cluster)',
    ])->save();

    $data = app(ResultSheetDataProvider::class)->forAttempt($attempt->fresh());

    expect($data['gwa'])->toBe('94.17')
        ->and($data['gwa_original'])->toBe('3.50')
        ->and($data['gwa_scale'])->toBe('4.00 best')
        ->and($data['gwa_display'])->toBe('94.17 (3.50 · 4.00 best)')
        ->and($data['strand'])->toBe('STEM')
        ->and($data['strand_or_prev_course'])->toBe('Science, Technology, Engineering, and Mathematics (STEM) (Strengthened SHS elective cluster)');

    $attempt->forceFill(['applicant_type' => 'transferee'])->save();
    $transfereeData = app(ResultSheetDataProvider::class)->forAttempt($attempt->fresh());
    expect($transfereeData['strand'])->toBe('Science, Technology, Engineering, and Mathematics (STEM) (Strengthened SHS elective cluster)');
});

test('live history aliases render canonically only for new applicants without rewriting saved history or GWA', function (): void {
    $fixture = finalizedScoredFixture($this);
    $attempt = $fixture['attempts'][0];
    $provider = app(ResultSheetDataProvider::class);
    $placeholders = app(ResultSheetPlaceholderService::class);
    $histories = [
        ['General Academic Strand (legacy SHS strand)', 'GAS', true],
        ['Academic Track (legacy K–12)', 'ACADEMIC', true],
        ['Academic Track (Strengthened SHS)', 'ACADEMIC', true],
        ['Technical Professional Track (TechPro)', 'TECHPRO', true],
        ['TechPro Track', 'TECHPRO', true],
        ['Technical-Vocational-Livelihood Track (legacy K–12)', 'TVL', true],
        ['Technical Vocational Livelihood', 'TVL', true],
        ['Information and Communications Technology', 'TVL-ICT', true],
        ['Bachelor of Science in Computer Engineering', 'BSCpE', true],
        ['Unlisted historical study program', 'UHSP', false],
        ['ict', 'ICT', false],
    ];
    $payload = ['gwa_meta' => ['normalized' => 94.17, 'raw_value' => 3.5, 'scale' => 'gpa_4_highest']];

    foreach ($histories as [$raw, $short, $mapped]) {
        foreach (['new', 'transferee'] as $type) {
            $attempt->forceFill([
                'applicant_type' => $type,
                'strand' => $raw,
                'gwa' => '94.17',
                'payload' => $payload,
            ])->save();
            $data = $provider->forAttempt($attempt->fresh());
            $display = $type === 'new' && $mapped ? $short : $raw;

            expect($data['strand'])->toBe($display)
                ->and($data['strand_or_prev_course'])->toBe($raw)
                ->and($data['strand_or_prev_course_short'])->toBe($short)
                ->and($data['history_short'])->toBe($short)
                ->and($data['gwa'])->toBe('94.17')
                ->and($data['gwa_original'])->toBe('3.50')
                ->and($data['gwa_scale'])->toBe('4.00 best')
                ->and($data['gwa_display'])->toBe('94.17 (3.50 · 4.00 best)');

            $html = $placeholders->renderRaw(
                '<p>{{strand}} / {{strand_or_prev_course}} / {{gwa}}</p>',
                $placeholders->buildReplacements([$data]),
            );
            expect($html)->toBe('<p>'.$display.' / '.$raw.' / 94.17</p>')
                ->and($attempt->fresh()->strand)->toBe($raw)
                ->and($attempt->fresh()->payload)->toBe($payload);
        }
    }
});
test('result sheets use only an exactly attributable recorded SHS acronym', function (): void {
    $fixture = finalizedScoredFixture($this);
    $attempt = $fixture['attempts'][0];
    $originalText = 'Distinct catalog strand label';
    $attempt->forceFill([
        'applicant_type' => 'new',
        'strand' => $originalText,
        'education_catalog_entry_id' => 501,
        'education_catalog_entry_version' => 4,
        'education_catalog_choice' => 'listed',
        'education_catalog_snapshot' => [
            'id' => 501,
            'version' => 4,
            'label' => $originalText,
            'acronym' => 'TVL-ICT',
            'category' => 'strands',
        ],
    ])->save();

    $data = app(ResultSheetDataProvider::class)->forAttempt($attempt->fresh());
    $replacements = app(ResultSheetPlaceholderService::class)->buildReplacements([$data]);

    expect($data['strand'])->toBe('TVL-ICT')
        ->and($data['strand_or_prev_course'])->toBe($originalText)
        ->and($data['strand_or_prev_course_short'])->toBe('TVL-ICT')
        ->and($data['history_short'])->toBe('TVL-ICT')
        ->and($replacements['strand_or_prev_course_short'])->toBe('TVL-ICT')
        ->and($replacements['history_short'])->toBe('TVL-ICT')
        ->and($attempt->fresh()->strand)->toBe($originalText);
});

test('catalog rollout does not infer acronyms from unattributed or mismatched history', function (): void {
    config(['education_catalogs.intake_enabled' => true]);
    $fixture = finalizedScoredFixture($this);
    $attempt = $fixture['attempts'][0];
    $text = 'Humanities and Social Sciences';
    $attempt->forceFill([
        'applicant_type' => 'new',
        'strand' => $text,
        'education_catalog_entry_id' => 501,
        'education_catalog_entry_version' => 4,
        'education_catalog_choice' => 'listed',
        'education_catalog_snapshot' => [
            'id' => 502,
            'version' => 4,
            'label' => $text,
            'acronym' => 'HUMSS',
            'category' => 'strands',
        ],
    ])->save();

    $data = app(ResultSheetDataProvider::class)->forAttempt($attempt->fresh());
    $replacements = app(ResultSheetPlaceholderService::class)->buildReplacements([$data]);

    expect($data['strand'])->toBe($text)
        ->and($data['strand_or_prev_course'])->toBe($text)
        ->and($data['strand_or_prev_course_short'])->toBe($text)
        ->and($data['history_short'])->toBe($text)
        ->and($replacements['strand_or_prev_course_short'])->toBe($text)
        ->and($replacements['history_short'])->toBe($text);
});
test('recorded SHS catalog acronyms never relabel transferee or ALS course text', function (): void {
    $fixture = finalizedScoredFixture($this);
    $attempt = $fixture['attempts'][0];
    $originalText = 'Synthetic previous-course text';
    foreach (['transferee', 'als'] as $applicantType) {
        $attempt->forceFill([
            'applicant_type' => $applicantType,
            'strand' => $originalText,
            'education_catalog_entry_id' => 501,
            'education_catalog_entry_version' => 4,
            'education_catalog_choice' => 'listed',
            'education_catalog_snapshot' => [
                'id' => 501,
                'version' => 4,
                'label' => $originalText,
                'acronym' => 'STEM',
                'category' => 'strands',
            ],
        ])->save();
        $data = app(ResultSheetDataProvider::class)->forAttempt($attempt->fresh());

        expect($data['strand'])->toBe($originalText)
            ->and($data['strand_or_prev_course'])->toBe($originalText)
            ->and($attempt->fresh()->strand)->toBe($originalText);
    }
});

test('result sheet provider keeps nullable historical GWA output blank', function (): void {
    $fixture = finalizedScoredFixture($this);
    $attempt = $fixture['attempts'][0];
    $attempt->forceFill(['gwa' => null, 'payload' => []])->save();

    $data = app(ResultSheetDataProvider::class)->forAttempt($attempt->fresh());

    expect($data['gwa'])->toBe('')
        ->and($data['gwa_original'])->toBe('')
        ->and($data['gwa_display'])->toBe('');
});

function finalizedScoredFixture(TestCase $test, int $count = 1): array
{
    $fixture = buildGradingFixture($test, applicantCount: $count);
    $guidance = $fixture['guidance'];
    $grading = $fixture['grading'];
    $attempts = $fixture['attempts'];

    foreach ($attempts as $attempt) {
        foreach (activeAreas() as $areaId) {
            $area = AptitudeArea::query()->findOrFail($areaId);
            ScoreRecord::query()->create([
                'grading_session_id' => $grading->id,
                'admission_attempt_id' => $attempt->id,
                'aptitude_area_id' => $areaId,
                'score' => number_format(min(20, (int) $area->max_items), 2, '.', ''),
                'converted_score' => 'Above Average',
                'source' => ScoreRecord::SOURCE_MANUAL,
                'recorded_by_user_id' => $guidance->id,
                'idempotency_key' => 'k-provider-'.$attempt->id.'-'.$areaId,
            ]);
        }
    }

    $grading->update(['status' => GradingSession::STATUS_FINALIZED]);

    return $fixture;
}

test('data provider maps a scored attempt to applicant data with frozen ratings', function (): void {
    $fixture = finalizedScoredFixture($this);
    $attempt = $fixture['attempts'][0];

    $data = app(ResultSheetDataProvider::class)->forAttempt($attempt);

    expect($data['reference'])->toBe($attempt->reference_code)
        ->and($data['name'])->not->toBe('')
        ->and($data['family_name'])->not->toBe('')
        ->and($data['scores'])->not->toBeEmpty()
        ->and($data['overall_pct'])->toBeNull();
});

test('data provider exposes raw school and computed short values without history fallback', function (): void {
    $fixture = finalizedScoredFixture($this);
    $attempt = $fixture['attempts'][0];
    $attempt->update([
        'last_school_enrolled' => 'Ilocos Sur College',
        'strand' => null,
        'applicant_type' => 'transferee',
    ]);

    $data = app(ResultSheetDataProvider::class)->forAttempt($attempt->fresh());

    expect($data['last_school_enrolled'])->toBe('Ilocos Sur College')
        ->and($data['last_school_short'])->toBe('ISC')
        ->and($data['strand_or_prev_course_short'])->toBe('')
        ->and($data['strand_or_prev_course'])->toBe('Ilocos Sur College');
});

test('scores carry the frozen converted rating and raw value', function (): void {
    $fixture = finalizedScoredFixture($this);
    $attempt = $fixture['attempts'][0];
    $area = AptitudeArea::query()->findOrFail(activeAreas()[0]);
    $rawScore = min(20, (int) $area->max_items);

    $data = app(ResultSheetDataProvider::class)->forAttempt($attempt);
    $score = $data['scores'][0];

    expect($score['converted'])->toBe('Above Average')
        ->and($score['rating'])->toBe('Above Average')
        ->and($score['raw'])->toBe(number_format($rawScore, 2, '.', ''))
        ->and($score['pct'])->toBe($area->max_items > 0 ? (int) round(($rawScore / $area->max_items) * 100) : 0);
});

test('placeholder service resolves legacy aliases and scores rows from real data', function (): void {
    $fixture = finalizedScoredFixture($this);
    $attempt = $fixture['attempts'][0];

    $data = app(ResultSheetDataProvider::class)->forAttempt($attempt);
    $replacements = app(ResultSheetPlaceholderService::class)->buildReplacements([$data]);

    $content = '<p>{{applicant_name}} {{applicant_reference}}</p>'
        .'<p>{{general_ability}} {{verbal_aptitude}} {{numerical_aptitude}} {{spatial_aptitude}} {{perceptual_aptitude}} {{manual_dexterity}}</p>'
        .'<p>{{verbal_aptitude_rating}} {{verbal_aptitude_raw}}</p>'
        .'<table><tbody class="scores-rows-placeholder"></tbody></table>'
        .'<p>{{overall_pct}}</p>';

    $html = app(ResultSheetPlaceholderService::class)->renderRaw($content, $replacements);

    expect($html)->toContain($data['name'])
        ->and($html)->toContain($attempt->reference_code)
        ->and($html)->toContain('Above Average')
        ->and($html)->toContain(number_format(min(20, (int) AptitudeArea::query()->findOrFail(activeAreas()[0])->max_items), 2, '.', ''))
        ->and($html)->not->toContain('{{applicant_name}}')
        ->and($html)->not->toContain('{{applicant_reference}}')
        ->and($html)->not->toContain('{{general_ability}}')
        ->and($html)->not->toContain('{{verbal_aptitude}}')
        ->and($html)->not->toContain('{{numerical_aptitude}}')
        ->and($html)->not->toContain('{{spatial_aptitude}}')
        ->and($html)->not->toContain('{{perceptual_aptitude}}')
        ->and($html)->not->toContain('{{manual_dexterity}}')
        ->and($html)->not->toContain('{{verbal_aptitude_raw}}')
        ->and($replacements['general_ability'])->not->toBe('')
        ->and($replacements['verbal_aptitude'])->not->toBe('')
        ->and($replacements['numerical_aptitude'])->not->toBe('')
        ->and($replacements['spatial_aptitude'])->not->toBe('')
        ->and($replacements['perceptual_aptitude'])->not->toBe('')
        ->and($replacements['manual_dexterity'])->not->toBe('');
});

test('course checkmark resolves for the recommended program', function (): void {
    $fixture = finalizedScoredFixture($this);
    $attempt = $fixture['attempts'][0];

    $data = app(ResultSheetDataProvider::class)->forAttempt($attempt);
    $data['recommended_course_code'] = 'BSN';

    $replacements = app(ResultSheetPlaceholderService::class)->buildReplacements([$data]);

    expect($replacements['BSN_check'])->toBe('✔');
});

test('OASIS 4-subtest manual scoring populates all 6 ICAT aptitude placeholders on the result sheet', function (): void {
    $this->seed(FoundationalScoringSeeder::class);
    $guidance = User::query()->where('email', 'guidance.counselor@nexiam.test')->firstOrFail();
    $kit = TestKit::query()->where('code', 'TK-ICAT-2026')->firstOrFail();
    $preparation = $kit->preparations()->where('state', 'preparing')->firstOrFail();
    $normId = (int) $preparation->norm_package_version_id;
    $version = app(AssembleTestKitPreparation::class)->handle($guidance, (int) $kit->id, [
        'preparation_id' => (int) $preparation->id,
        'expected_revision' => (int) $preparation->revision,
        'idempotency_key' => (string) Str::uuid(),
    ]);
    $version->forceFill([
        'status' => TestKitVersion::STATUS_ACTIVE,
        'activated_at' => now(),
        'activated_by_user_id' => $guidance->id,
        'revision' => (int) $version->revision + 1,
    ])->save();

    $cycle = AcademicCycle::query()->where('code', 'SYN-CYCLE-2026')->firstOrFail();
    $attempt = AdmissionAttempt::query()
        ->where('academic_cycle_id', $cycle->id)
        ->where('reference_code', 'APP-ICAT-2026-MIKA')
        ->firstOrFail();
    $created = app(CreateDirectAssessmentCohort::class)->handle(
        cycle: $cycle,
        attemptIds: [$attempt->id],
        actor: $guidance,
        label: 'ICAT 6-aptitude result sheet test',
        kitVersion: $version,
    );
    $session = $created['session'];
    $grading = $session->gradingSession;

    app(RecordScores::class)->handle(
        gradingSession: $grading,
        attempt: $attempt,
        scores: [
            ['metric_code' => 'VOCABULARY_RAW', 'score' => 34],
            ['metric_code' => 'COMPUTATION_RAW', 'score' => 28],
            ['metric_code' => 'SPATIAL_RAW', 'score' => 16],
            ['metric_code' => 'WORD_COMP_RAW', 'score' => 91],
        ],
        actor: $guidance,
        idempotencyKey: (string) Str::uuid(),
        scoringMode: 'manual_raw',
        testKitVersionId: (int) $version->id,
        normPackageVersionId: $normId,
    );

    app(FinalizeGradingSession::class)->handle(
        $grading->fresh(),
        $guidance,
        (int) $grading->fresh()->version,
        (string) Str::uuid(),
    );

    $data = app(ResultSheetDataProvider::class)->forAttempt($attempt->fresh());
    $replacements = app(ResultSheetPlaceholderService::class)->buildReplacements([$data]);

    expect($replacements['general_ability'])->not->toBe('')
        ->and($replacements['verbal_aptitude'])->not->toBe('')
        ->and($replacements['numerical_aptitude'])->not->toBe('')
        ->and($replacements['spatial_aptitude'])->not->toBe('')
        ->and($replacements['perceptual_aptitude'])->not->toBe('')
        ->and($replacements['manual_dexterity'])->not->toBe('')
        ->and($replacements['general_ability_raw'])->toBe('62.00')
        ->and($replacements['manual_dexterity_raw'])->toBe('107.00');
});
