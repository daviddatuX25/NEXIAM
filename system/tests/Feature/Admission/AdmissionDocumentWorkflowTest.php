<?php

use App\Admission\Actions\ReconcileAttemptRequirementSet;
use App\Admission\Actions\SubmitAdmissionAttempt;
use App\Admission\Actions\VerifyAdmissionAttemptDocument;
use App\Admission\Data\AdmissionIntakeData;
use App\Admission\Support\AdmissionDocumentWorkflow;
use App\Authorization\CapabilityCatalog;
use App\Models\Admission\AdmissionAttempt;
use App\Models\Admission\AdmissionAttemptDocumentVerification;
use App\Models\Admission\AdmissionAttemptRequirementItem;
use App\Models\Admission\AdmissionAttemptRequirementProvenance;
use App\Models\Admission\AdmissionAttemptRequirementSet;
use App\Models\Admission\AdmissionAttemptRequirementSetTransition;
use App\Models\Admission\AdmissionDocumentCopyReview;
use App\Models\Admission\AdmissionDocumentDraft;
use App\Models\Admission\AdmissionDocumentStageReceipt;
use App\Models\Admission\AdmissionDocumentSubmissionRevision;
use App\Models\Admission\ApplicantAccount;
use App\Models\Communications\PublicPolicy;
use App\Models\Foundation\AcademicCycle;
use App\Models\Foundation\ApplicationWindow;
use App\Models\Foundation\Institution;
use App\Models\Foundation\IntakeRequirement;
use App\Models\Foundation\IntakeRequirementPolicy;
use App\Models\Foundation\IntakeRequirementPolicyCondition;
use App\Models\User;
use App\Setup\Actions\SetDocumentRequirementActive;
use App\Support\Media\ManagedAssetStore;
use Database\Seeders\PublicIntakeConsentDemoSeeder;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Symfony\Component\HttpKernel\Exception\ConflictHttpException;
use Tests\Support\FakeClamAvServer;

beforeEach(function (): void {
    Storage::fake('local');
    $this->clamAv = FakeClamAvServer::start();
    config([
        'document_storage.enabled' => true,
        'document_storage.synthetic_development_enabled' => true,
        'document_storage.physical_safety_reserve_bytes' => 0,
        'document_storage.application_ceiling_bytes' => 64 * 1024 * 1024,
        'document_storage.registrar_office_ceiling_bytes' => 64 * 1024 * 1024,
        'document_storage.clamav.host' => '127.0.0.1',
        'document_storage.clamav.port' => $this->clamAv->port,
    ]);
});

afterEach(function (): void {
    $this->clamAv?->stop();
});
test('Apply document requirements expose their code for requirement-specific applicant guidance', function (): void {
    [$attempt, , $expectedItem] = admissionDocumentWorkflowFixture(withCondition: false, onApply: true);

    $items = app(AdmissionDocumentWorkflow::class)->applicableApplyRequirements(
        (int) $attempt->institution_id,
        'new',
        [
            'indigenous_peoples_status' => 'no',
            'pwd_status' => 'no',
            'solo_parent_status' => 'no',
            'four_ps_status' => 'no',
        ],
    );

    $item = collect($items)->firstWhere('requirement_code', $expectedItem->code);
    expect($item)->not->toBeNull()
        ->and($item['requirement_id'])->toBe($expectedItem->intake_requirement_id)
        ->and($item['requirement_code'])->toBe($expectedItem->code);
});

test('anonymous Apply draft requires the existing Privacy Policy agreement', function (): void {
    seedE2Foundation();
    (new PublicIntakeConsentDemoSeeder)->run();

    $institution = Institution::current();
    $cycle = AcademicCycle::query()->where('code', 'SYN-CYCLE-2026')->firstOrFail();
    $window = ApplicationWindow::query()->where('code', 'SYN-WINDOW-2026-A')->firstOrFail();
    $privacyPolicy = PublicPolicy::designatedIntake((int) $institution->getKey());
    $revision = $privacyPolicy?->publishedRevision;

    expect($revision)->not->toBeNull();

    $policyFields = [
        'academic_cycle_id' => $cycle->getKey(),
        'application_window_id' => $window->getKey(),
        'public_policy_id' => $privacyPolicy->getKey(),
        'public_policy_revision_id' => $revision->getKey(),
        'public_policy_revision_digest' => $revision->contentDigest(),
        'assent' => true,
    ];

    $this->postJson(route('apply.documents.draft'), $policyFields)
        ->assertUnprocessable()
        ->assertJsonValidationErrors('terms_accepted');
    expect(AdmissionDocumentDraft::query()->count())->toBe(0);

    $this->postJson(route('apply.documents.draft'), [
        ...$policyFields,
        'terms_accepted' => true,
    ])->assertOk();

    expect(AdmissionDocumentDraft::query()->count())->toBe(1);
});
/** @return array{AdmissionAttempt,AdmissionAttemptRequirementSet,AdmissionAttemptRequirementItem,IntakeRequirementPolicy} */
function admissionDocumentWorkflowFixture(bool $withCondition = true, bool $onApply = false): array
{
    seedE2Foundation();
    $submission = submitSyntheticApplicant(null, 'Document workflow '.substr(Str::uuid()->toString(), 0, 8));
    $attempt = $submission['attempt'];
    $requirement = IntakeRequirement::query()->create([
        'institution_id' => $attempt->institution_id,
        'code' => 'DOC-'.strtoupper(substr(hash('sha256', (string) Str::uuid()), 0, 10)),
        'label' => 'Proof of status',
        'applicant_track' => IntakeRequirement::TRACK_FRESHMAN,
        'item_kind' => IntakeRequirement::KIND_DOCUMENT,
        'is_mandatory' => false,
        'is_active' => true,
        'sort_order' => 10,
        'version' => 1,
    ]);
    $policy = IntakeRequirementPolicy::query()->create([
        'intake_requirement_id' => $requirement->getKey(),
        'revision' => 1,
        'predecessor_policy_id' => null,
        'root_version' => 1,
        'label' => $requirement->label,
        'details_plain_text' => 'Bring the requested supporting document.',
        'applicant_track' => IntakeRequirement::TRACK_ALL,
        'item_kind' => IntakeRequirement::KIND_DOCUMENT,
        'is_mandatory' => false,
        'is_active' => true,
        'sort_order' => 10,
        'online_submission_enabled' => true,
        'show_optional_upload_on_apply' => $onApply,
        'condition_mode' => IntakeRequirementPolicy::MODE_ALL,
        'sample_revision_id' => null,
        'created_by_user_id' => null,
        'created_at' => now(),
    ]);
    if ($withCondition) {
        IntakeRequirementPolicyCondition::query()->create([
            'policy_id' => $policy->getKey(),
            'field_key' => 'pwd_status',
            'equals_value' => 'no',
        ]);
    }
    $requirement->forceFill(['current_policy_id' => $policy->getKey()])->save();
    AdmissionAttemptRequirementSet::query()->where('admission_attempt_id', $attempt->getKey())->update(['is_current' => false]);
    $nextRevision = ((int) AdmissionAttemptRequirementSet::query()->where('admission_attempt_id', $attempt->getKey())->max('catalog_version')) + 1;

    $set = AdmissionAttemptRequirementSet::query()->create([
        'admission_attempt_id' => $attempt->getKey(),
        'applicant_track' => IntakeRequirement::TRACK_FRESHMAN,
        'catalog_version' => $nextRevision,
        'is_current' => true,
        'initialized_by_user_id' => null,
        'initialized_at' => now(),
    ]);
    $item = AdmissionAttemptRequirementItem::query()->create([
        'requirement_set_id' => $set->getKey(),
        'intake_requirement_id' => $requirement->getKey(),
        'code' => $requirement->code,
        'label' => $policy->label,
        'item_kind' => $policy->item_kind,
        'is_mandatory' => $policy->is_mandatory,
        'sort_order' => $policy->sort_order,
    ]);

    return [$attempt, $set, $item, $policy];
}

test('frozen applicability stores only referenced facts and declaration changes append a stale transition', function (): void {
    [$attempt, $set, $item] = admissionDocumentWorkflowFixture();
    $workflow = app(AdmissionDocumentWorkflow::class);

    $workflow->freezeAttemptRequirementItems($attempt, $set, [$item], [
        'pwd_status' => ['source' => 'native_intake', 'attempt_version' => (int) $attempt->version],
    ]);

    $provenance = AdmissionAttemptRequirementProvenance::query()
        ->where('requirement_item_id', $item->getKey())
        ->firstOrFail();

    expect($provenance->applicability)->toBe('applicable')
        ->and($provenance->referenced_facts_encrypted)->toBe(['pwd_status' => 'no'])
        ->and(array_keys($provenance->correction_provenance_encrypted))->toBe(['pwd_status'])
        ->and($workflow->canUploadToItem($attempt, $item))->toBeTrue();

    $attempt->forceFill(['pwd_status' => 'yes', 'version' => (int) $attempt->version + 1])->save();
    $result = $workflow->invalidateReferencedFacts(
        $attempt,
        ['pwd_status' => 'no', 'four_ps_status' => 'no'],
        ['pwd_status' => 'yes', 'four_ps_status' => 'no'],
    );

    expect($result)->toBe([
        'stale_set_id' => (int) $set->getKey(),
        'changed_keys' => ['pwd_status'],
    ])
        ->and($set->fresh()->is_current)->toBeFalse()
        ->and($item->fresh())->not->toBeNull()
        ->and($provenance->fresh()->referenced_facts_encrypted)->toBe(['pwd_status' => 'no'])
        ->and(AdmissionAttemptRequirementSetTransition::query()
            ->where('predecessor_set_id', $set->getKey())
            ->where('status', 'stale')
            ->count())->toBe(1)
        ->and($workflow->canUploadToItem($attempt->fresh(), $item->fresh()))->toBeFalse();
});

test('track-only frozen applicability records no declaration values', function (): void {
    [$attempt, $set, $item] = admissionDocumentWorkflowFixture(withCondition: false);

    $workflow = app(AdmissionDocumentWorkflow::class);
    $workflow->freezeAttemptRequirementItems($attempt, $set, [$item]);

    $provenance = AdmissionAttemptRequirementProvenance::query()
        ->where('requirement_item_id', $item->getKey())
        ->firstOrFail();

    expect($provenance->applicability)->toBe('applicable')
        ->and($provenance->conditions_encrypted['conditions'])->toBe([])
        ->and($provenance->referenced_facts_encrypted)->toBe([])
        ->and($provenance->correction_provenance_encrypted)->toBeNull();
    $attempt->forceFill(['applicant_type' => 'transferee'])->save();
    $transition = $workflow->invalidateReferencedFacts($attempt->fresh(), [], []);
    expect($transition)->toBe([
        'stale_set_id' => (int) $set->getKey(),
        'changed_keys' => ['applicant_track'],
    ])->and($set->fresh()->is_current)->toBeFalse();
});

test('no-file application operation has an exact session receipt and changed payload conflicts', function (): void {
    seedE2Foundation();
    $submission = submitSyntheticApplicant(null, 'Receipt replay '.substr(Str::uuid()->toString(), 0, 8));
    $attempt = $submission['attempt'];
    $institution = Institution::query()->findOrFail($attempt->institution_id);
    $cycle = AcademicCycle::query()->findOrFail($attempt->academic_cycle_id);
    $privacyPolicy = PublicPolicy::designatedIntake((int) $institution->getKey());
    $privacyRevision = $privacyPolicy?->publishedRevision;

    expect($privacyPolicy)->not->toBeNull()->and($privacyRevision)->not->toBeNull();

    $request = Request::create('/apply', 'POST');
    $request->setLaravelSession(app('session')->driver());
    $request->session()->start();

    $workflow = app(AdmissionDocumentWorkflow::class);
    $operationId = (string) Str::uuid();
    $normalizedPayload = [
        'intake' => [
            'publicPolicyId' => (int) $privacyPolicy->getKey(),
            'publicPolicyRevisionId' => (int) $privacyRevision->getKey(),
            'publicPolicyRevisionDigest' => $privacyRevision->contentDigest(),
            'firstName' => 'Test',
            'lastName' => 'Receipt replay',
        ],
        'documents' => [],
    ];
    $typedFacts = [
        'applicant_type' => (string) $attempt->applicant_type,
        'indigenous_peoples_status' => $attempt->indigenous_peoples_status,
        'pwd_status' => $attempt->pwd_status,
        'solo_parent_status' => $attempt->solo_parent_status,
        'four_ps_status' => $attempt->four_ps_status,
    ];

    $claim = DB::transaction(function () use ($workflow, $request, $operationId, $normalizedPayload, $institution, $cycle, $attempt, $typedFacts): array {
        $claim = $workflow->claimApplicationReceiptInTransaction(
            $request,
            null,
            $operationId,
            $normalizedPayload,
            $institution,
            $cycle,
        );
        $workflow->bindApplicationDocumentsInTransaction(
            $request,
            $claim['receipt'],
            $attempt,
            null,
            [],
            $typedFacts,
        );

        return $claim;
    });

    $replay = DB::transaction(fn (): array => $workflow->claimApplicationReceiptInTransaction(
        $request,
        null,
        $operationId,
        $normalizedPayload,
        $institution,
        $cycle,
    ));
    $changedPayload = $normalizedPayload;
    $changedPayload['intake']['lastName'] = 'Changed receipt replay';

    expect($claim['replayed'])->toBeFalse()
        ->and($claim['receipt']->fresh()->status)->toBe('committed')
        ->and($replay['replayed'])->toBeTrue()
        ->and($replay['receipt']->admission_attempt_id)->toBe($attempt->getKey())
        ->and($replay['receipt']->toArray())->not->toHaveKey('selected_handles_encrypted')
        ->and(fn () => DB::transaction(fn (): array => $workflow->claimApplicationReceiptInTransaction(
            $request,
            null,
            $operationId,
            $changedPayload,
            $institution,
            $cycle,
        )))->toThrow(ConflictHttpException::class);
});

/** @return array{workflow:AdmissionDocumentWorkflow,request:Request,draft:AdmissionDocumentDraft,policy:IntakeRequirementPolicy,privacy:PublicPolicy,facts:array<string,mixed>} */
function admissionDocumentApplyFixture(): array
{
    [$attempt, , , $policy] = admissionDocumentWorkflowFixture(withCondition: false, onApply: true);
    $privacy = PublicPolicy::designatedIntake((int) $attempt->institution_id);
    $request = Request::create('/apply', 'POST');
    $request->setLaravelSession(app('session')->driver());
    $request->session()->start();
    $workflow = app(AdmissionDocumentWorkflow::class);
    $draft = $workflow->createApplyDraft(
        $request,
        Institution::query()->findOrFail($attempt->institution_id),
        AcademicCycle::query()->findOrFail($attempt->academic_cycle_id),
        (int) $privacy->getKey(),
        (int) $privacy->publishedRevision->getKey(),
        $privacy->publishedRevision->contentDigest(),
    );

    return [
        'workflow' => $workflow,
        'request' => $request,
        'draft' => AdmissionDocumentDraft::query()->findOrFail($draft['draft_id']),
        'policy' => $policy,
        'privacy' => $privacy,
        'facts' => [
            'applicant_type' => 'new',
            'indigenous_peoples_status' => 'no',
            'pwd_status' => 'no',
            'solo_parent_status' => 'no',
            'four_ps_status' => 'no',
        ],
    ];
}

/** @param array<string,mixed> $fixture */
function stageAdmissionDocumentFixture(array $fixture, string $operationId, UploadedFile $file): array
{
    return $fixture['workflow']->stageApplyDocument(
        $fixture['request'],
        (string) $fixture['draft']->getKey(),
        $operationId,
        (int) $fixture['policy']->intake_requirement_id,
        (int) $fixture['policy']->revision,
        $file,
        $fixture['facts'],
        (int) $fixture['privacy']->getKey(),
        (int) $fixture['privacy']->publishedRevision->getKey(),
        $fixture['privacy']->publishedRevision->contentDigest(),
    );
}

test('expired staged-operation replay cannot create new managed bytes or accept different bytes', function (): void {
    $fixture = admissionDocumentApplyFixture();
    $file = UploadedFile::fake()->image('document.png', 200, 200);
    $operationId = (string) Str::uuid();
    $stage = stageAdmissionDocumentFixture($fixture, $operationId, $file);
    expect($stage['status'])->toBe('available');
    $fixture['draft']->forceFill(['expires_at' => now()->subMinute()])->save();
    expect(stageAdmissionDocumentFixture($fixture, $operationId, $file)['status'])->toBe('expired');
    $cleanup = $fixture['workflow']->expireAbandonedDrafts();
    expect($cleanup['stage_receipts_expunged'])->toBe(1);
    $before = DB::table('managed_asset_revisions')->count();
    $replay = stageAdmissionDocumentFixture($fixture, $operationId, $file);
    expect($replay['status'])->toBe('expired')
        ->and(DB::table('managed_asset_revisions')->count())->toBe($before)
        ->and(DB::table('managed_asset_allocations')->sum('charged_bytes'))->toBe(0);
    expect(fn () => stageAdmissionDocumentFixture(
        $fixture,
        $operationId,
        UploadedFile::fake()->image('changed.png', 240, 200),
    ))->toThrow(ConflictHttpException::class);
});

test('valid optional file binds atomically to its exact submitted item and application replay does not duplicate evidence', function (): void {
    $fixture = admissionDocumentApplyFixture();
    $file = UploadedFile::fake()->image('document.png', 200, 200);
    $stage = stageAdmissionDocumentFixture($fixture, (string) Str::uuid(), $file);
    $fixture['request']->merge([
        'app_operation_id' => (string) Str::uuid(),
        'documents' => [array_intersect_key($stage, array_flip(['handle', 'requirement_id', 'expected_policy_revision']))],
    ]);
    $privacy = $fixture['privacy'];
    $intake = new AdmissionIntakeData(
        firstName: 'Synthetic',
        lastName: 'Bound '.substr((string) Str::uuid(), 0, 8),
        birthdate: '2001-01-01',
        sex: 'male',
        contactEmail: 'bound.'.Str::uuid().'@example.test',
        applicantType: 'new',
        programPreferenceCodes: ['BSIT', 'BA-Psych'],
        termsAccepted: true,
        citizenship: 'Filipino',
        placeOfBirth: 'Tagudin, Ilocos Sur',
        lastSchoolEnrolled: 'Synthetic Senior High School',
        strand: 'STEM',
        shsCompletionStatus: 'graduated',
        shsSchoolAddress: 'Tagudin, Ilocos Sur',
        shsCompletionMonth: 5,
        shsCompletionYear: 2020,
        publicPolicyId: (int) $privacy->getKey(),
        publicPolicyRevisionId: (int) $privacy->publishedRevision->getKey(),
        publicPolicyRevisionDigest: $privacy->publishedRevision->contentDigest(),
        indigenousPeoplesStatus: 'no',
        pwdStatus: 'no',
        soloParentStatus: 'no',
        fourPsStatus: 'no',
    );
    $submit = fn (): array => app(SubmitAdmissionAttempt::class)->handle(
        Institution::query()->findOrFail($fixture['draft']->institution_id),
        AcademicCycle::query()->findOrFail($fixture['draft']->academic_cycle_id),
        ApplicationWindow::query()->where('code', 'SYN-WINDOW-2026-A')->firstOrFail(),
        $intake,
        'test',
        $fixture['request'],
        $fixture['draft'],
    );
    $result = $submit();
    expect($result['file_outcomes'])->toBe([['requirement_id' => $stage['requirement_id'], 'status' => 'attached']]);
    $submission = AdmissionDocumentSubmissionRevision::query()
        ->where('admission_attempt_id', $result['attempt']->getKey())->sole();
    $item = AdmissionAttemptRequirementItem::query()->findOrFail($submission->requirement_item_id);
    expect((int) $item->intake_requirement_id)->toBe($stage['requirement_id'])
        ->and($submission->checksum)->toBe(hash_file('sha256', $file->getRealPath()))
        ->and(AdmissionDocumentStageReceipt::query()->where('handle', $stage['handle'])->value('status'))->toBe('bound');
    $replay = $submit();
    expect($replay['attempt']->getKey())->toBe($result['attempt']->getKey())
        ->and($replay['replayed'])->toBeTrue()
        ->and($replay['credential_handoff'])->toBeNull()
        ->and(AdmissionDocumentSubmissionRevision::query()->where('admission_attempt_id', $result['attempt']->getKey())->count())->toBe(1);
});

test('reviewed successor retains old physical inspection without transferring it to new requirement items', function (): void {
    [$attempt, $set, $item] = admissionDocumentWorkflowFixture();
    $workflow = app(AdmissionDocumentWorkflow::class);
    $workflow->freezeAttemptRequirementItems($attempt, $set, [$item]);
    $registrar = User::query()->where('email', 'registrar.admin@nexiam.test')->firstOrFail();
    $inspection = app(VerifyAdmissionAttemptDocument::class)->handle(
        attempt: $attempt,
        requirementSetId: (int) $set->getKey(),
        requirementItemId: (int) $item->getKey(),
        expectedLatestVerificationId: null,
        status: AdmissionAttemptDocumentVerification::STATUS_VERIFIED,
        actor: $registrar,
        expectedVersion: (int) $attempt->version,
        applicantInstruction: null,
        internalRemarks: null,
        idempotencyKey: (string) Str::uuid(),
    );
    $attempt->refresh()->forceFill(['pwd_status' => 'yes', 'version' => (int) $attempt->version + 1])->save();
    $workflow->invalidateReferencedFacts($attempt, ['pwd_status' => 'no'], ['pwd_status' => 'yes'], $registrar);
    $version = (int) $attempt->version;
    $operation = (string) Str::uuid();
    $reconcile = fn () => app(ReconcileAttemptRequirementSet::class)->handle(
        $attempt, $registrar, $version, (int) $set->getKey(), 'Reviewed changed native declaration.', $operation,
    );
    $successor = $reconcile();
    expect($successor->is_current)->toBeTrue()
        ->and($set->fresh()->is_current)->toBeFalse()
        ->and($inspection->fresh()->requirement_item_id)->toBe($item->getKey())
        ->and($successor->items->contains('intake_requirement_id', $item->intake_requirement_id))->toBeFalse()
        ->and(AdmissionAttemptDocumentVerification::query()
            ->whereIn('requirement_item_id', $successor->items->modelKeys())->count())->toBe(0)
        ->and($reconcile()->getKey())->toBe($successor->getKey());
});

test('first upload and replacement require their own fresh grants and copy review never verifies physical evidence', function (): void {
    [$attempt, $set, $item, $policy] = admissionDocumentWorkflowFixture(withCondition: false);
    $workflow = app(AdmissionDocumentWorkflow::class);
    $workflow->freezeAttemptRequirementItems($attempt, $set, [$item]);
    $actor = User::factory()->create();
    ApplicantAccount::query()->create([
        'user_id' => $actor->getKey(),
        'applicant_identity_id' => $attempt->applicant_identity_id,
        'setup_completed_at' => now(),
    ]);
    $actor->givePermissionTo([
        CapabilityCatalog::APPLICANT_DOCUMENTS_UPLOAD,
        CapabilityCatalog::APPLICANT_DOCUMENTS_VIEW,
    ]);
    $request = Request::create('/applicant/applications/'.$attempt->getKey().'/documents', 'POST');
    $request->setLaravelSession(app('session')->driver());
    $request->session()->start();
    $file = UploadedFile::fake()->image('first.png', 200, 200);
    $operation = (string) Str::uuid();
    $version = (int) $attempt->version;
    $write = fn (string $key, UploadedFile $upload, int $expectedVersion): array => $workflow->stageExistingAttemptDocument(
        $attempt, $actor, $expectedVersion, (int) $set->getKey(), (int) $item->getKey(),
        $key, $upload, (int) $policy->revision, $request,
    );
    $first = $write($operation, $file, $version);
    expect($first['status'])->toBe('attached');
    $beforeRejectedWrite = DB::table('managed_asset_revisions')->count();
    expect(fn () => $write((string) Str::uuid(), UploadedFile::fake()->image('replacement.png', 240, 200), (int) $attempt->fresh()->version))
        ->toThrow(AuthorizationException::class);
    expect(DB::table('managed_asset_revisions')->count())->toBe($beforeRejectedWrite);
    $registrar = User::query()->where('email', 'registrar.admin@nexiam.test')->firstOrFail();
    $review = $workflow->reviewSubmission($attempt, $registrar, [
        'expected_attempt_version' => (int) $attempt->fresh()->version,
        'set_id' => (int) $set->getKey(),
        'item_id' => (int) $item->getKey(),
        'submission_revision_id' => $first['submission_id'],
        'expected_review_id' => null,
        'outcome' => 'acceptable_copy',
        'applicant_instruction' => null,
        'idempotency_key' => (string) Str::uuid(),
    ]);
    expect(AdmissionAttemptDocumentVerification::query()->where('admission_attempt_id', $attempt->getKey())->exists())->toBeFalse();
    $actor->revokePermissionTo(CapabilityCatalog::APPLICANT_DOCUMENTS_UPLOAD);
    $actor->givePermissionTo(CapabilityCatalog::APPLICANT_DOCUMENTS_REPLACE);
    $second = $write((string) Str::uuid(), UploadedFile::fake()->image('replacement.png', 240, 200), (int) $attempt->fresh()->version);
    expect($second['status'])->toBe('attached')
        ->and($second['submission_id'])->not->toBe($first['submission_id'])
        ->and($review->fresh()->submission_revision_id)->toBe($first['submission_id'])
        ->and(AdmissionDocumentCopyReview::query()->where('submission_revision_id', $second['submission_id'])->exists())->toBeFalse();
    expect(fn () => $write($operation, $file, $version))->toThrow(AuthorizationException::class);
    $actor->givePermissionTo(CapabilityCatalog::APPLICANT_DOCUMENTS_UPLOAD);
    expect($write($operation, $file, $version)['submission_id'])->toBe($first['submission_id']);
    $managedBeforeReplay = [
        DB::table('managed_asset_revisions')->count(),
        DB::table('managed_asset_allocations')->count(),
        DB::table('managed_asset_capacity_reservations')->count(),
    ];
    expect(fn () => $workflow->stageExistingAttemptDocument(
        $attempt, $actor, $version, (int) $set->getKey(), 999999, $operation, $file,
        (int) $policy->revision, $request,
    ))->toThrow(ConflictHttpException::class);
    config(['document_storage.application_ceiling_bytes' => 0]);
    expect($write($operation, $file, $version)['submission_id'])->toBe($first['submission_id'])
        ->and([
            DB::table('managed_asset_revisions')->count(),
            DB::table('managed_asset_allocations')->count(),
            DB::table('managed_asset_capacity_reservations')->count(),
        ])->toBe($managedBeforeReplay);
});

test('an interrupted Apply upload cannot resume physical collection after its requirement is withdrawn', function (): void {
    $fixture = admissionDocumentApplyFixture();
    $operation = (string) Str::uuid();
    $file = UploadedFile::fake()->image('interrupted.png', 200, 200);
    config(['document_storage.application_ceiling_bytes' => 0]);
    expect(stageAdmissionDocumentFixture($fixture, $operation, $file)['status'])->toBe('failed');
    expect(DB::table('managed_asset_revisions')->count())->toBe(0);
    $intent = AdmissionDocumentStageReceipt::query()->where('operation_id', $operation)->sole();
    $intent->forceFill([
        'status' => 'staging',
        'stream_active' => false,
        'stream_lease_until' => now()->subMinute(),
    ])->save();
    config(['document_storage.application_ceiling_bytes' => 64 * 1024 * 1024]);
    $requirement = IntakeRequirement::query()->findOrFail($fixture['policy']->intake_requirement_id);
    app(SetDocumentRequirementActive::class)->handle(
        User::query()->where('email', 'registrar.admin@nexiam.test')->firstOrFail(),
        $requirement, false, (int) $requirement->version,
    );

    expect(fn () => stageAdmissionDocumentFixture($fixture, $operation, $file))->toThrow(ConflictHttpException::class)
        ->and(DB::table('managed_asset_revisions')->count())->toBe(0)
        ->and(DB::table('managed_asset_allocations')->sum('charged_bytes'))->toBe(0);
});

test('Apply upload explains incomplete storage inventory without creating a managed asset', function (): void {
    $fixture = admissionDocumentApplyFixture();
    config([
        'document_storage.disk' => 'local',
        'document_storage.root' => 'document-submission-tests',
        'document_storage.capacity_measurement_max_age_seconds' => 3600,
    ]);

    $assetId = (string) Str::uuid();
    $revisionId = (string) Str::uuid();
    $locator = "objects/{$assetId}/{$revisionId}.bin";
    Storage::disk('local')->put("document-submission-tests/{$locator}", 'retained synthetic object');

    expect(app(ManagedAssetStore::class)->reconcile()['state'])->toBe('partial');

    $response = stageAdmissionDocumentFixture(
        $fixture,
        (string) Str::uuid(),
        UploadedFile::fake()->image('passport-photo.jpg', 200, 200),
    );

    expect($response['status'])->toBe('failed')
        ->and(DB::table('managed_storage_capacity_measurements')->value('inventory_state'))->toBe('partial')
        ->and($response['reason'] ?? null)->toBe('storage_unavailable')
        ->and(DB::table('managed_asset_operation_receipts')->count())->toBe(0)
        ->and(DB::table('managed_asset_revisions')->count())->toBe(0)
        ->and(DB::table('managed_asset_allocations')->count())->toBe(0);
});

test('portal storage holds distinguish inventory coverage without changing current evidence', function (bool $replacement, bool $inventoryHold): void {
    [$attempt, $set, $item, $policy] = admissionDocumentWorkflowFixture(withCondition: false);
    $workflow = app(AdmissionDocumentWorkflow::class);
    $workflow->freezeAttemptRequirementItems($attempt, $set, [$item]);
    $actor = User::factory()->create();
    ApplicantAccount::query()->create([
        'user_id' => $actor->getKey(),
        'applicant_identity_id' => $attempt->applicant_identity_id,
        'setup_completed_at' => now(),
    ]);
    $actor->givePermissionTo([
        CapabilityCatalog::APPLICANT_DOCUMENTS_UPLOAD,
        CapabilityCatalog::APPLICANT_DOCUMENTS_REPLACE,
    ]);
    $request = Request::create('/applicant/applications/'.$attempt->getKey().'/documents', 'POST');
    $request->setLaravelSession(app('session')->driver());
    $request->session()->start();
    config([
        'document_storage.disk' => 'local',
        'document_storage.root' => 'document-submission-tests',
        'document_storage.capacity_measurement_max_age_seconds' => 3600,
    ]);
    $write = fn (UploadedFile $file): array => $workflow->stageExistingAttemptDocument(
        $attempt, $actor, (int) $attempt->fresh()->version, (int) $set->getKey(), (int) $item->getKey(),
        (string) Str::uuid(), $file, (int) $policy->revision, $request,
    );
    $existingSubmission = null;
    if ($replacement) {
        $first = $write(UploadedFile::fake()->image('original.png', 200, 200));
        expect($first['status'])->toBe('attached');
        $existingSubmission = AdmissionDocumentSubmissionRevision::query()->findOrFail($first['submission_id']);
    }
    $version = (int) $attempt->fresh()->version;
    $counts = fn (): array => [
        DB::table('managed_asset_operation_receipts')->count(),
        DB::table('managed_asset_revisions')->count(),
        DB::table('managed_asset_allocations')->count(),
        DB::table('managed_asset_capacity_reservations')->count(),
        DB::table('admission_document_portal_stage_receipts')->count(),
        AdmissionDocumentSubmissionRevision::query()->count(),
    ];
    $before = $counts();
    if ($inventoryHold) {
        $assetId = (string) Str::uuid();
        $revisionId = (string) Str::uuid();
        Storage::disk('local')->put('document-submission-tests/objects/'.$assetId.'/'.$revisionId.'.bin', 'retained synthetic object');
        expect(app(ManagedAssetStore::class)->reconcile()['state'])->toBe('partial');
    } else {
        config(['document_storage.application_ceiling_bytes' => 0]);
    }

    $response = $write(UploadedFile::fake()->image('blocked.png', 240, 200));
    $expected = ['status' => 'failed', 'submission_id' => null, 'attempt_version' => $version];
    if ($inventoryHold) {
        $expected['reason'] = 'storage_unavailable';
    }
    expect($response)->toBe($expected)
        ->and($counts())->toBe($before)
        ->and((int) $attempt->fresh()->version)->toBe($version);
    if ($existingSubmission !== null) {
        expect($existingSubmission->fresh()->checksum)->toBe($existingSubmission->checksum)
            ->and(DB::table('admission_document_submission_heads')->where('requirement_item_id', $item->getKey())->value('current_revision_id'))
            ->toBe($existingSubmission->getKey());
    }
})->with([
    'first upload inventory hold' => [false, true],
    'replacement inventory hold' => [true, true],
    'first upload other capacity failure' => [false, false],
    'replacement other capacity failure' => [true, false],
]);

test('resolved zero applicable requirements permit an explicitly reviewed empty successor', function (): void {
    [$attempt, $set, $item] = admissionDocumentWorkflowFixture();
    $workflow = app(AdmissionDocumentWorkflow::class);
    $workflow->freezeAttemptRequirementItems($attempt, $set, [$item]);
    $registrar = User::query()->where('email', 'registrar.admin@nexiam.test')->firstOrFail();
    foreach (IntakeRequirement::query()->where('institution_id', $attempt->institution_id)
        ->where('is_active', true)->whereKeyNot($item->intake_requirement_id)->get() as $otherRequirement) {
        app(SetDocumentRequirementActive::class)->handle(
            $registrar, $otherRequirement, false, (int) $otherRequirement->version,
        );
    }
    $attempt->forceFill(['pwd_status' => 'yes', 'version' => (int) $attempt->version + 1])->save();
    $workflow->invalidateReferencedFacts($attempt, ['pwd_status' => 'no'], ['pwd_status' => 'yes'], $registrar);
    $operation = (string) Str::uuid();
    $version = (int) $attempt->version;
    $reconcile = fn () => app(ReconcileAttemptRequirementSet::class)->handle(
        $attempt, $registrar, $version, (int) $set->getKey(), 'Reviewed: no requirements currently apply.', $operation,
    );
    $successor = $reconcile();

    expect($successor->is_current)->toBeTrue()
        ->and($successor->items->all())->toBe([])
        ->and($set->fresh()->is_current)->toBeFalse()
        ->and($item->fresh()->requirement_set_id)->toBe($set->getKey())
        ->and($reconcile()->getKey())->toBe($successor->getKey());
});

test('an invalidated session cookie cannot resurrect an anonymous document draft', function (): void {
    $fixture = admissionDocumentApplyFixture();
    $session = $fixture['request']->session();
    $oldSessionId = $session->getId();
    $session->invalidate();
    $session->setId($oldSessionId);

    expect(fn () => stageAdmissionDocumentFixture(
        $fixture,
        (string) Str::uuid(),
        UploadedFile::fake()->image('old-cookie.png', 200, 200),
    ))->toThrow(AuthorizationException::class)
        ->and(DB::table('managed_asset_revisions')->count())->toBe(0);
});
