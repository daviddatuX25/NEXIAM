<?php

declare(strict_types=1);

use App\Ai\Knowledge\Actions\CreateKnowledgeDraft;
use App\Models\Ai\KnowledgeSource;
use App\Models\User;
use Inertia\Testing\AssertableInertia as Assert;

beforeEach(function (): void {
    seedE2Foundation();
    config(['xiam.process_inline' => true]);
});

function createWorkspaceKnowledge(User $author, string $sourceClass, string $title): KnowledgeSource
{
    $input = [
        'source_class' => $sourceClass,
        'audience' => $sourceClass === KnowledgeSource::SOURCE_CLASS_PUBLIC_FAQ
            ? KnowledgeSource::AUDIENCE_STAFF_AND_APPLICANT_INQUIRY
            : KnowledgeSource::AUDIENCE_STAFF_ONLY,
        'title' => $title,
    ];
    if ($sourceClass === KnowledgeSource::SOURCE_CLASS_PUBLIC_FAQ) {
        $input += [
            'question' => 'Where can I ask about this process?',
            'answer' => 'Contact the Registrar office during its published office hours for assistance.',
            'category' => KnowledgeSource::CATEGORY_ADMISSIONS,
        ];
    } else {
        $input['body_text'] = 'Staff must follow the internal process and keep its review history unchanged.';
    }

    return app(CreateKnowledgeDraft::class)->handle($author, $input)->source;
}

test('FAQ and internal procedure lists are filtered by server context and expose only family counts', function (): void {
    $author = User::query()->where('email', 'registrar.clerk@nexiam.test')->firstOrFail();
    $faq = createWorkspaceKnowledge($author, KnowledgeSource::SOURCE_CLASS_PUBLIC_FAQ, 'Registrar FAQ');
    $procedure = createWorkspaceKnowledge($author, KnowledgeSource::SOURCE_CLASS_POLICY, 'Registrar procedure');

    $this->actingAs($author)
        ->get(route('communications.faqs.index'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('Knowledge/Index')
            ->where('workspace', 'faqs')
            ->has('sources', 1)
            ->where('sources.0.id', $faq->id)
            ->where('sources.0.source_class', KnowledgeSource::SOURCE_CLASS_PUBLIC_FAQ));

    $this->actingAs($author)
        ->get(route('communications.policies.internal.index'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('Knowledge/Index')
            ->where('workspace', 'internal')
            ->has('sources', 1)
            ->where('sources.0.id', $procedure->id)
            ->where('sources.0.source_class', KnowledgeSource::SOURCE_CLASS_POLICY)
            ->where('policy_tabs.active', 'internal'));
    $this->actingAs($author)
        ->get(route('communications.policies.internal.create'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('Knowledge/Create')
            ->where('workspace', 'internal')
            ->where('routes.index', route('communications.policies.internal.index', absolute: false))
            ->where('routes.edit', null));

});

test('FAQ routes reject internal sources and cannot create a forged source class', function (): void {
    $author = User::query()->where('email', 'registrar.clerk@nexiam.test')->firstOrFail();
    $procedure = createWorkspaceKnowledge($author, KnowledgeSource::SOURCE_CLASS_POLICY, 'Registrar procedure');

    $this->actingAs($author)
        ->get(route('communications.faqs.show', $procedure))
        ->assertNotFound();

    $before = KnowledgeSource::query()->count();
    $this->actingAs($author)
        ->post(route('communications.faqs.store'), [
            'source_class' => KnowledgeSource::SOURCE_CLASS_POLICY,
            'audience' => KnowledgeSource::AUDIENCE_STAFF_ONLY,
            'title' => 'Forged internal procedure',
            'body_text' => 'This procedure must not be created from the FAQ workspace under any circumstances.',
        ])
        ->assertNotFound();

    expect(KnowledgeSource::query()->count())->toBe($before);
});

test('internal procedure detail remains denied to another office', function (): void {
    $registrar = User::query()->where('email', 'registrar.clerk@nexiam.test')->firstOrFail();
    $guidance = User::query()->where('email', 'guidance.counselor@nexiam.test')->firstOrFail();
    $procedure = createWorkspaceKnowledge($registrar, KnowledgeSource::SOURCE_CLASS_POLICY, 'Registrar procedure');

    $this->actingAs($guidance)
        ->get(route('communications.policies.internal.show', $procedure))
        ->assertNotFound();
});

test('internal creation keeps staff-only audience and redirects to its exact family detail', function (): void {
    $author = User::query()->where('email', 'registrar.clerk@nexiam.test')->firstOrFail();
    $input = [
        'source_class' => KnowledgeSource::SOURCE_CLASS_POLICY,
        'audience' => KnowledgeSource::AUDIENCE_STAFF_ONLY,
        'title' => 'Private staff handoff procedure',
        'body_text' => 'Staff must review the required document checklist before handing over the applicant record.',
    ];
    $response = $this->actingAs($author)->post(route('communications.policies.internal.store'), $input);
    $source = KnowledgeSource::query()->where('title', $input['title'])->firstOrFail();
    $response->assertRedirect(route('communications.policies.internal.show', $source));
    $this->get(route('communications.policies.internal.show', $source))->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->where('source.id', $source->id)
            ->where('source.audience', KnowledgeSource::AUDIENCE_STAFF_ONLY));
    $this->get(route('communications.faqs.show', $source))->assertNotFound();

    $this->post(route('communications.policies.internal.store'), [
        ...$input,
        'title' => 'Attempted applicant-facing internal document',
        'audience' => KnowledgeSource::AUDIENCE_STAFF_AND_APPLICANT_INQUIRY,
    ])->assertSessionHasErrors('audience');
    expect(KnowledgeSource::query()->where('title', 'Attempted applicant-facing internal document')->exists())->toBeFalse();
});
