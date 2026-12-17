<?php

use App\Ai\Context\InvocationContext;
use App\Ai\Knowledge\Actions\CreateKnowledgeDraft;
use App\Ai\Knowledge\Actions\CreateKnowledgeSuccessorFaqDraft;
use App\Ai\Knowledge\EvidenceBundle;
use App\Ai\Knowledge\GroundingRouter;
use App\Ai\Knowledge\KnowledgeLifecycle;
use App\Ai\Knowledge\PublicFaqQuery;
use App\Models\Ai\KnowledgeCitationFixture;
use App\Models\Ai\KnowledgeSource;
use App\Models\Ai\KnowledgeSourceReconciliation;
use App\Models\Ai\KnowledgeSourceVersion;
use App\Models\User;
use Illuminate\Filesystem\FilesystemAdapter;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Inertia\Testing\AssertableInertia as Assert;
use RuntimeException;

beforeEach(function (): void {
    config(['xiam.process_inline' => true]);
});

test('authorized FAQ edit creates and reopens an extracted successor draft without changing the prior version', function (): void {
    seedE2Foundation();
    $author = User::query()->where('email', 'registrar.clerk@nexiam.test')->firstOrFail();
    $sourceVersion = app(CreateKnowledgeDraft::class)->handle($author, [
        'source_class' => KnowledgeSource::SOURCE_CLASS_PUBLIC_FAQ,
        'audience' => KnowledgeSource::AUDIENCE_STAFF_AND_APPLICANT_INQUIRY,
        'title' => 'Document submission FAQ',
        'question' => 'How do I submit my school records?',
        'answer' => 'Bring the original records to the Registrar during office hours.',
        'category' => KnowledgeSource::CATEGORY_ADMISSIONS,
    ]);
    $source = $sourceVersion->source;

    $this->actingAs($author)
        ->get(route('communications.faqs.edit', $source))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('Knowledge/Create')
            ->where('is_edit', true)
            ->where('version.id', $sourceVersion->id)
            ->where('version.question', 'How do I submit my school records?')
            ->where('version.answer', 'Bring the original records to the Registrar during office hours.'));

    $successorCreatedAt = now()->addSecond()->startOfSecond();
    $this->travelTo($successorCreatedAt);

    $this->actingAs($author)
        ->put(route('communications.faqs.update', $source), [
            'version_id' => $sourceVersion->id,
            'question' => 'Where should I deliver my school records?',
            'answer' => 'Deliver original school records to the Registrar office during published office hours.',
            'title' => 'Attempted title change',
            'audience' => KnowledgeSource::AUDIENCE_STAFF_ONLY,
            'category' => KnowledgeSource::CATEGORY_CAMPUS,
            'source_class' => KnowledgeSource::SOURCE_CLASS_POLICY,
        ])
        ->assertRedirect(route('communications.faqs.show', $source));

    $successor = $source->versions()->orderByDesc('version')->firstOrFail();
    expect($successor->version)->toBe(2)
        ->and($successor->status)->toBe(KnowledgeSourceVersion::STATUS_REVIEW_REQUIRED)
        ->and($successor->question)->toBe('Where should I deliver my school records?')
        ->and($successor->answer)->toBe('Deliver original school records to the Registrar office during published office hours.')
        ->and($successor->title)->toBe('Document submission FAQ')
        ->and($source->fresh()->title)->toBe('Document submission FAQ')
        ->and($source->fresh()->audience)->toBe(KnowledgeSource::AUDIENCE_STAFF_AND_APPLICANT_INQUIRY)
        ->and($source->fresh()->category)->toBe(KnowledgeSource::CATEGORY_ADMISSIONS)
        ->and($source->fresh()->source_class)->toBe(KnowledgeSource::SOURCE_CLASS_PUBLIC_FAQ)
        ->and($sourceVersion->fresh()->question)->toBe('How do I submit my school records?')
        ->and($sourceVersion->fresh()->answer)->toBe('Bring the original records to the Registrar during office hours.')
        ->and($successor->fixtures)->toHaveCount(2);

    $this->actingAs($author)
        ->get(route('communications.faqs.show', $source))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->where('version.id', $successor->id)
            ->where('version.created_at', $successorCreatedAt->toIso8601String()));

    $this->actingAs($author)
        ->get(route('communications.faqs.edit', $source))
        ->assertInertia(fn (Assert $page) => $page
            ->where('version.id', $successor->id)
            ->where('version.question', 'Where should I deliver my school records?')
            ->where('version.answer', 'Deliver original school records to the Registrar office during published office hours.'));
});

test('invalid FAQ edit retains form data and stale edit conflicts preserve the submitted content', function (): void {
    seedE2Foundation();
    $author = User::query()->where('email', 'registrar.clerk@nexiam.test')->firstOrFail();
    $sourceVersion = app(CreateKnowledgeDraft::class)->handle($author, [
        'source_class' => KnowledgeSource::SOURCE_CLASS_PUBLIC_FAQ,
        'audience' => KnowledgeSource::AUDIENCE_STAFF_AND_APPLICANT_INQUIRY,
        'title' => 'Admissions FAQ',
        'question' => 'How do I apply for admission?',
        'answer' => 'Submit the completed application through the official admissions process.',
        'category' => KnowledgeSource::CATEGORY_ADMISSIONS,
    ]);
    $source = $sourceVersion->source;

    $this->actingAs($author)
        ->from(route('communications.faqs.edit', $source))
        ->put(route('communications.faqs.update', $source), [
            'version_id' => $sourceVersion->id,
            'question' => 'Where?',
            'answer' => 'Too short.',
        ])
        ->assertRedirect(route('communications.faqs.edit', $source))
        ->assertSessionHasErrors('answer')
        ->assertSessionHas('_old_input.question', 'Where?')
        ->assertSessionHas('_old_input.answer', 'Too short.');

    $source->versions()->create([
        'id' => (string) Str::uuid(),
        'version' => 2,
        'status' => KnowledgeSourceVersion::STATUS_DRAFT,
        'title' => $sourceVersion->title,
        'body_text' => "A newer draft question\nA newer draft answer with enough detail for validation.",
        'question' => 'A newer draft question',
        'answer' => 'A newer draft answer with enough detail for validation.',
        'content_checksum' => hash('sha256', "A newer draft question\nA newer draft answer with enough detail for validation."),
        'created_by' => (string) $author->id,
    ]);

    $this->actingAs($author)
        ->from(route('communications.faqs.edit', $source))
        ->put(route('communications.faqs.update', $source), [
            'version_id' => $sourceVersion->id,
            'question' => 'My preserved concurrent question',
            'answer' => 'My preserved concurrent answer contains enough text to pass the answer validation.',
        ])
        ->assertRedirect(route('communications.faqs.edit', $source))
        ->assertSessionHasErrors('version_id')
        ->assertSessionHas('_old_input.question', 'My preserved concurrent question')
        ->assertSessionHas('_old_input.answer', 'My preserved concurrent answer contains enough text to pass the answer validation.');
});

test('FAQ successor editing remains scoped to the owning office', function (): void {
    seedE2Foundation();
    $author = User::query()->where('email', 'registrar.clerk@nexiam.test')->firstOrFail();
    $otherOffice = User::query()->where('email', 'guidance.clerk@nexiam.test')->firstOrFail();
    $version = app(CreateKnowledgeDraft::class)->handle($author, [
        'source_class' => KnowledgeSource::SOURCE_CLASS_PUBLIC_FAQ,
        'audience' => KnowledgeSource::AUDIENCE_STAFF_AND_APPLICANT_INQUIRY,
        'title' => 'Registrar FAQ',
        'question' => 'Where can I submit an application?',
        'answer' => 'Submit the application at the Registrar office during its posted hours.',
        'category' => KnowledgeSource::CATEGORY_ADMISSIONS,
    ]);

    $this->actingAs($otherOffice)->get(route('communications.faqs.edit', $version->source))->assertNotFound();
    $this->actingAs($otherOffice)->put(route('communications.faqs.update', $version->source), [
        'version_id' => $version->id,
        'question' => 'Unauthorized question',
        'answer' => 'This unauthorized answer is long enough to pass normal content validation.',
    ])->assertNotFound();
    expect($version->source->versions()->count())->toBe(1);
});

test('published FAQ remains publicly eligible while its successor draft awaits review', function (): void {
    seedE2Foundation();
    $author = User::query()->where('email', 'registrar.clerk@nexiam.test')->firstOrFail();
    $approver = User::query()->where('email', 'registrar.admin@nexiam.test')->firstOrFail();
    $version = app(CreateKnowledgeDraft::class)->handle($author, [
        'source_class' => KnowledgeSource::SOURCE_CLASS_PUBLIC_FAQ,
        'audience' => KnowledgeSource::AUDIENCE_STAFF_AND_APPLICANT_INQUIRY,
        'title' => 'Current application FAQ',
        'question' => 'Where do I submit my application?',
        'answer' => 'Submit application documents to the Registrar office during posted hours.',
        'category' => KnowledgeSource::CATEGORY_ADMISSIONS,
    ]);
    $lifecycle = app(KnowledgeLifecycle::class);
    $lifecycle->startExtraction($version);
    $version->refresh();
    $lifecycle->approve($approver, $version);
    $version->refresh();
    $lifecycle->publish($approver, $version);

    $successor = app(CreateKnowledgeSuccessorFaqDraft::class)->handle($author, $version->source, [
        'expected_version_id' => $version->id,
        'question' => 'How can I deliver my application?',
        'answer' => 'Deliver application documents to the Registrar office during posted hours.',
    ]);
    $this->actingAs($author)
        ->get(route('communications.faqs.edit', $version->source))
        ->assertInertia(fn (Assert $page) => $page
            ->component('Knowledge/Create')
            ->where('workspace', 'faqs')
            ->where('is_edit', true)
            ->where('version.id', $successor->id)
            ->where('version.question', 'How can I deliver my application?')
            ->where('routes.index', route('communications.faqs.index', absolute: false)));
    expect($version->fresh()->status)->toBe(KnowledgeSourceVersion::STATUS_ACTIVE);

    $questions = collect(app(PublicFaqQuery::class)->getPublicFaqs((int) $version->source->institution_id))
        ->pluck('question');
    expect($questions)->toContain('Where do I submit my application?')
        ->not->toContain('How can I deliver my application?');

    $applicant = User::factory()->create();
    $context = new InvocationContext(
        actorId: (string) $applicant->getKey(),
        actorType: 'applicant',
        institutionId: (int) $version->source->institution_id,
        surfaceProfile: 'applicant.inquiries',
        mode: 'inquiry',
        contextEpoch: 'faq-successor-edit-test',
        purpose: 'policy_inquiry',
        correlationId: (string) Str::uuid(),
    );
    $grounding = app(GroundingRouter::class)->resolve(
        'Where do I submit my application?',
        $context,
        EvidenceBundle::SOURCE_PUBLIC_FAQ,
    );
    $groundedVersions = collect($grounding->citations)->pluck('version_id');
    expect($groundedVersions)->toContain($version->id)
        ->not->toContain($successor->id);
});

test('failed quarantine writes do not create a successor version and remove their own artifact', function (): void {
    seedE2Foundation();
    Storage::fake('local');
    $author = User::query()->where('email', 'registrar.clerk@nexiam.test')->firstOrFail();
    $version = app(CreateKnowledgeDraft::class)->handle($author, [
        'source_class' => KnowledgeSource::SOURCE_CLASS_PUBLIC_FAQ,
        'audience' => KnowledgeSource::AUDIENCE_STAFF_AND_APPLICANT_INQUIRY,
        'title' => 'Write failure FAQ',
        'question' => 'Where can applicants submit documents?',
        'answer' => 'Applicants can submit documents to the Registrar during posted hours.',
        'category' => KnowledgeSource::CATEGORY_ADMISSIONS,
    ]);
    $disk = Mockery::mock(FilesystemAdapter::class);
    $disk->shouldReceive('put')->once()->andReturn(false);
    $disk->shouldReceive('delete')
        ->once()
        ->with(Mockery::on(fn (string $path): bool => str_starts_with($path, "knowledge/quarantine/{$version->knowledge_source_id}/v2-")))
        ->andReturnTrue();
    Storage::shouldReceive('disk')->with('local')->twice()->andReturn($disk);

    expect(fn () => app(CreateKnowledgeSuccessorFaqDraft::class)->handle($author, $version->source, [
        'expected_version_id' => $version->id,
        'question' => 'Where should changed documents go?',
        'answer' => 'Changed documents should go to the Registrar office during posted hours.',
    ]))->toThrow(RuntimeException::class, 'faq_quarantine_write_failed');

    expect($version->source->versions()->count())->toBe(1)
        ->and($version->fresh()->question)->toBe('Where can applicants submit documents?');
});

test('database rollback cleans only the failed successor quarantine artifact', function (): void {
    seedE2Foundation();
    Storage::fake('local');
    $author = User::query()->where('email', 'registrar.clerk@nexiam.test')->firstOrFail();
    $version = app(CreateKnowledgeDraft::class)->handle($author, [
        'source_class' => KnowledgeSource::SOURCE_CLASS_PUBLIC_FAQ,
        'audience' => KnowledgeSource::AUDIENCE_STAFF_AND_APPLICANT_INQUIRY,
        'title' => 'Rollback FAQ',
        'question' => 'Where can applicants submit documents?',
        'answer' => 'Applicants can submit documents to the Registrar during posted hours.',
        'category' => KnowledgeSource::CATEGORY_ADMISSIONS,
    ]);
    $directory = "knowledge/quarantine/{$version->knowledge_source_id}";
    $priorFiles = Storage::disk('local')->allFiles($directory);
    KnowledgeCitationFixture::creating(fn () => throw new RuntimeException('fixture_insert_failed'));

    try {
        expect(fn () => app(CreateKnowledgeSuccessorFaqDraft::class)->handle($author, $version->source, [
            'expected_version_id' => $version->id,
            'question' => 'Where should changed documents go?',
            'answer' => 'Changed documents should go to the Registrar office during posted hours.',
        ]))->toThrow(RuntimeException::class, 'fixture_insert_failed');
    } finally {
        KnowledgeCitationFixture::flushEventListeners();
    }

    expect($version->source->versions()->count())->toBe(1)
        ->and(Storage::disk('local')->allFiles($directory))->toBe($priorFiles)
        ->and($version->fresh()->question)->toBe('Where can applicants submit documents?');
});

test('authorized owner can revoke the active predecessor without changing a pending successor', function (): void {
    seedE2Foundation();
    $author = User::query()->where('email', 'registrar.clerk@nexiam.test')->firstOrFail();
    $approver = User::query()->where('email', 'registrar.admin@nexiam.test')->firstOrFail();
    $active = app(CreateKnowledgeDraft::class)->handle($author, [
        'source_class' => KnowledgeSource::SOURCE_CLASS_PUBLIC_FAQ,
        'audience' => KnowledgeSource::AUDIENCE_STAFF_AND_APPLICANT_INQUIRY,
        'title' => 'Revocable FAQ',
        'question' => 'Where can applicants submit records?',
        'answer' => 'Applicants can submit records to the Registrar during posted hours.',
        'category' => KnowledgeSource::CATEGORY_ADMISSIONS,
    ]);
    $lifecycle = app(KnowledgeLifecycle::class);
    $lifecycle->startExtraction($active);
    $active->refresh();
    $lifecycle->approve($approver, $active);
    $active->refresh();
    $lifecycle->publish($approver, $active);
    $successor = app(CreateKnowledgeSuccessorFaqDraft::class)->handle($author, $active->source, [
        'expected_version_id' => $active->id,
        'question' => 'How should records be delivered?',
        'answer' => 'Deliver records to the Registrar during published office hours.',
    ]);

    $this->actingAs($approver)
        ->get(route('communications.faqs.show', $active->source))
        ->assertInertia(fn (Assert $page) => $page
            ->where('version.id', $successor->id)
            ->where('publishedVersion.id', $active->id)
            ->where('capabilities.revoke_active_publication', true));

    $this->actingAs($approver)
        ->post(route('communications.faqs.revoke', $active->source), [
            'version_id' => $active->id,
            'reason' => 'Current published answer requires withdrawal.',
        ])
        ->assertRedirect(route('communications.faqs.show', $active->source));

    expect($active->fresh()->status)->toBe(KnowledgeSourceVersion::STATUS_REVOKED)
        ->and($successor->fresh()->status)->toBe(KnowledgeSourceVersion::STATUS_DRAFT)
        ->and($successor->fresh()->question)->toBe('How should records be delivered?');
    $this->actingAs($approver)
        ->post(route('communications.faqs.revoke', $active->source), [
            'version_id' => $active->id,
            'reason' => 'Attempt to revise historical revocation.',
        ])
        ->assertNotFound();
});

test('a UUID-backed reconciliation hold still blocks FAQ successor creation', function (): void {
    seedE2Foundation();
    $author = User::query()->where('email', 'registrar.clerk@nexiam.test')->firstOrFail();
    $reviewer = User::query()->where('email', 'registrar.admin@nexiam.test')->firstOrFail();
    $version = app(CreateKnowledgeDraft::class)->handle($author, [
        'source_class' => KnowledgeSource::SOURCE_CLASS_PUBLIC_FAQ,
        'audience' => KnowledgeSource::AUDIENCE_STAFF_AND_APPLICANT_INQUIRY,
        'title' => 'FAQ awaiting disposition',
        'question' => 'Where should I ask about a held instruction?',
        'answer' => 'Contact the Registrar while the instruction is under review.',
        'category' => KnowledgeSource::CATEGORY_ADMISSIONS,
    ]);
    KnowledgeSourceReconciliation::query()->create([
        'knowledge_source_id' => $version->knowledge_source_id,
        'knowledge_source_version_id' => $version->id,
        'disposition' => KnowledgeSourceReconciliation::DISPOSITION_HOLD,
        'checksum_at_review' => $version->content_checksum,
        'reviewed_by' => $reviewer->id,
        'reviewed_at' => now(),
        'reason' => 'Keep this instruction held until its authority is resolved.',
    ]);
    $this->actingAs($author)->from(route('communications.faqs.edit', $version->source))
        ->put(route('communications.faqs.update', $version->source), [
            'version_id' => $version->id,
            'question' => 'An attempted replacement question',
            'answer' => 'This answer must not replace a held instruction.',
        ])->assertRedirect(route('communications.faqs.edit', $version->source))
        ->assertSessionHasErrors('version_id');
    expect($version->source->versions()->count())->toBe(1);
});
