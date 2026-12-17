<?php

namespace App\Http\Controllers\Knowledge;

use App\Ai\Knowledge\Actions\ApproveKnowledgeSourceVersion;
use App\Ai\Knowledge\Actions\CreateKnowledgeDraft;
use App\Ai\Knowledge\Actions\CreateKnowledgeSuccessorFaqDraft;
use App\Ai\Knowledge\Actions\EstablishCrossOfficeKnowledgeScope;
use App\Ai\Knowledge\Actions\PublishKnowledgeSourceVersion;
use App\Ai\Knowledge\Actions\RecertifyFaqPolicyDependency;
use App\Ai\Knowledge\Actions\RevokeKnowledgeSourceVersion;
use App\Ai\Knowledge\Actions\SignKnowledgeSourceConsensus;
use App\Ai\Knowledge\Actions\StartKnowledgeExtraction;
use App\Ai\Knowledge\KnowledgeCatalogQuery;
use App\Ai\Knowledge\KnowledgeSourceAccess;
use App\Ai\Knowledge\KnowledgeSourceDetailQuery;
use App\Ai\Knowledge\KnowledgeWorkspaceRoutes;
use App\Communications\PublicPolicySourceAuthorizer;
use App\Http\Controllers\Controller;
use App\Http\Requests\Knowledge\KnowledgeVersionRequest;
use App\Http\Requests\Knowledge\RevokeKnowledgeSourceRequest;
use App\Http\Requests\Knowledge\StoreKnowledgeSourceRequest;
use App\Http\Requests\Knowledge\UpdateKnowledgeFaqRequest;
use App\Models\Ai\KnowledgeSource;
use App\Models\Ai\KnowledgeSourceVersion;
use App\Models\User;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;
use RuntimeException;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;

/** Staff knowledge admin — legacy list→create→show flow with scoped Action writes. */
class KnowledgeSourceController extends Controller
{
    public function indexFaqs(
        Request $request,
        KnowledgeCatalogQuery $catalog,
        KnowledgeSourceAccess $access,
        PublicPolicySourceAuthorizer $publicPolicies,
    ): Response {
        return $this->indexForClass($request, $catalog, $access, $publicPolicies, KnowledgeSource::SOURCE_CLASS_PUBLIC_FAQ);
    }

    public function indexInternalProcedures(
        Request $request,
        KnowledgeCatalogQuery $catalog,
        KnowledgeSourceAccess $access,
        PublicPolicySourceAuthorizer $publicPolicies,
    ): Response {
        return $this->indexForClass($request, $catalog, $access, $publicPolicies, KnowledgeSource::SOURCE_CLASS_POLICY);
    }

    private function indexForClass(
        Request $request,
        KnowledgeCatalogQuery $catalog,
        KnowledgeSourceAccess $access,
        PublicPolicySourceAuthorizer $publicPolicies,
        string $sourceClass,
    ): Response {
        $actor = $this->actor($request);
        $capabilities = $this->catalogCapabilities($access, $actor);
        $filters = [
            'search' => $request->string('search')->toString() ?: null,
            'status' => $request->string('status')->toString() ?: null,
        ];
        $canViewCatalog = $access->canViewCatalog($actor);
        $projection = $canViewCatalog
            ? $catalog->handle($actor, $filters, $sourceClass)
            : ['sources' => [], 'page_state' => 'denied'];
        $routes = $this->workspaceRoutes($sourceClass);
        $policyTabs = $sourceClass === KnowledgeSource::SOURCE_CLASS_POLICY && $canViewCatalog
            ? [
                'active' => 'internal',
                'public_url' => $publicPolicies->publishers($actor) === []
                    ? null
                    : route('communications.policies.public.index', absolute: false),
                'internal_url' => $routes['index'],
            ]
            : null;

        return Inertia::render('Knowledge/Index', [
            'page_state' => $projection['page_state'],
            'sources' => array_map(fn (array $source): array => [
                ...$source,
                'show_url' => str_replace('__SOURCE__', rawurlencode((string) $source['id']), $routes['show']),
            ], $projection['sources']),
            'filters' => $filters,
            'capabilities' => $capabilities,
            'statuses' => $this->statusOptions(),
            'current_office' => $actor->actorScope()->office,
            'workspace' => $sourceClass === KnowledgeSource::SOURCE_CLASS_PUBLIC_FAQ ? 'faqs' : 'internal',
            'routes' => $routes,
            'policy_tabs' => $policyTabs,
        ]);
    }

    public function createFaq(Request $request, KnowledgeSourceAccess $access): Response
    {
        return $this->createForClass($request, $access, KnowledgeSource::SOURCE_CLASS_PUBLIC_FAQ);
    }

    public function createInternalProcedure(Request $request, KnowledgeSourceAccess $access): Response
    {
        return $this->createForClass($request, $access, KnowledgeSource::SOURCE_CLASS_POLICY);
    }

    private function createForClass(Request $request, KnowledgeSourceAccess $access, string $sourceClass): Response
    {
        $actor = $this->actor($request);
        $access->requireManageCatalog($actor);
        $routes = $this->workspaceRoutes($sourceClass);

        return Inertia::render('Knowledge/Create', [
            'page_state' => 'ready',
            'audiences' => $sourceClass === KnowledgeSource::SOURCE_CLASS_POLICY
                ? [KnowledgeSource::AUDIENCE_STAFF_ONLY]
                : [KnowledgeSource::AUDIENCE_STAFF_ONLY, KnowledgeSource::AUDIENCE_STAFF_AND_APPLICANT_INQUIRY],
            'current_office' => $actor->actorScope()->office,
            'capabilities' => $this->catalogCapabilities($access, $actor),
            'workspace' => $sourceClass === KnowledgeSource::SOURCE_CLASS_PUBLIC_FAQ ? 'faqs' : 'internal',
            'routes' => $routes,
        ]);
    }

    public function storeFaq(StoreKnowledgeSourceRequest $request, CreateKnowledgeDraft $createDraft, StartKnowledgeExtraction $startExtraction): RedirectResponse
    {
        return $this->storeForClass($request, $createDraft, $startExtraction, KnowledgeSource::SOURCE_CLASS_PUBLIC_FAQ);
    }

    public function storeInternalProcedure(StoreKnowledgeSourceRequest $request, CreateKnowledgeDraft $createDraft, StartKnowledgeExtraction $startExtraction): RedirectResponse
    {
        return $this->storeForClass($request, $createDraft, $startExtraction, KnowledgeSource::SOURCE_CLASS_POLICY);
    }

    private function storeForClass(
        StoreKnowledgeSourceRequest $request,
        CreateKnowledgeDraft $createDraft,
        StartKnowledgeExtraction $startExtraction,
        string $sourceClass,
    ): RedirectResponse {
        $actor = $this->actor($request);
        $data = $request->validated();
        abort_unless(($data['source_class'] ?? null) === $sourceClass, 404);
        if ($sourceClass === KnowledgeSource::SOURCE_CLASS_POLICY && ($data['audience'] ?? null) !== KnowledgeSource::AUDIENCE_STAFF_ONLY) {
            throw ValidationException::withMessages([
                'audience' => 'Internal procedures must remain staff-only.',
            ]);
        }
        $version = $createDraft->handle($actor, $data);
        $source = $version->source;
        abort_unless($source instanceof KnowledgeSource, 404);

        try {
            $startExtraction->handle($actor, $source, $version);
        } catch (RuntimeException $exception) {
            $this->rethrowAccessDenial($exception);

            return back()->with('status', 'Draft saved; extraction could not start: '.$exception->getMessage());
        }

        return redirect(app(KnowledgeWorkspaceRoutes::class)->showUrl($source))
            ->with('status', 'Draft created and extraction started. A separate approver must review before publish.');
    }

    public function editFaq(Request $request, KnowledgeSource $source, KnowledgeSourceAccess $access): Response
    {
        abort_unless($source->source_class === KnowledgeSource::SOURCE_CLASS_PUBLIC_FAQ, 404);
        $actor = $this->actor($request);
        $access->requireManageSource($actor, $source);
        $version = $source->versions()->orderByDesc('version')->firstOrFail();

        return Inertia::render('Knowledge/Create', [
            'page_state' => 'ready',
            'is_edit' => true,
            'source' => ['id' => $source->id, 'title' => $source->title],
            'version' => ['id' => $version->id, 'question' => $version->question, 'answer' => $version->answer],
            'current_office' => $actor->actorScope()->office,
            'workspace' => 'faqs',
            'routes' => $this->workspaceRoutes(KnowledgeSource::SOURCE_CLASS_PUBLIC_FAQ),
        ]);
    }

    public function updateFaq(
        UpdateKnowledgeFaqRequest $request,
        KnowledgeSource $source,
        CreateKnowledgeSuccessorFaqDraft $createSuccessorDraft,
        StartKnowledgeExtraction $startExtraction,
    ): RedirectResponse {
        abort_unless($source->source_class === KnowledgeSource::SOURCE_CLASS_PUBLIC_FAQ, 404);
        $actor = $this->actor($request);
        $data = $request->validated();
        $version = $createSuccessorDraft->handle($actor, $source, [
            'expected_version_id' => $data['version_id'],
            'question' => $data['question'],
            'answer' => $data['answer'],
        ]);

        try {
            $startExtraction->handle($actor, $source, $version);
        } catch (RuntimeException $exception) {
            $this->rethrowAccessDenial($exception);

            return redirect()
                ->route('communications.faqs.show', $source)
                ->with('status', 'Successor FAQ draft saved; extraction could not start: '.$exception->getMessage());
        }

        return redirect()
            ->route('communications.faqs.show', $source)
            ->with('status', 'Successor FAQ draft saved and extraction started. The current approved or published version remains unchanged until the new version completes review and publication.');
    }

    public function showFaq(Request $request, KnowledgeSource $source, KnowledgeSourceDetailQuery $detail): Response
    {
        return $this->showForClass($request, $source, $detail, KnowledgeSource::SOURCE_CLASS_PUBLIC_FAQ);
    }

    public function showInternalProcedure(Request $request, KnowledgeSource $source, KnowledgeSourceDetailQuery $detail): Response
    {
        return $this->showForClass($request, $source, $detail, KnowledgeSource::SOURCE_CLASS_POLICY);
    }

    private function showForClass(
        Request $request,
        KnowledgeSource $source,
        KnowledgeSourceDetailQuery $detail,
        string $sourceClass,
    ): Response {
        $payload = $detail->handle($this->actor($request), $source, $sourceClass);
        $payload['workspace'] = $sourceClass === KnowledgeSource::SOURCE_CLASS_PUBLIC_FAQ ? 'faqs' : 'internal';
        $payload['routes'] = $this->workspaceRoutes($sourceClass);

        return Inertia::render('Knowledge/Show', $payload);
    }

    public function extract(
        KnowledgeVersionRequest $request,
        KnowledgeSource $source,
        StartKnowledgeExtraction $startExtraction,
    ): RedirectResponse {
        $this->assertSourceFamily($request, $source);
        $actor = $this->actor($request);
        $version = $this->exactLatestVersion($source, $request->validated('version_id'));

        try {
            $startExtraction->handle($actor, $source, $version);
        } catch (RuntimeException $exception) {
            $this->rethrowAccessDenial($exception);

            return back()->with('status', 'Cannot extract: '.$exception->getMessage());
        }

        return back()->with('status', 'Extraction started.');
    }

    public function establishCrossOffice(
        KnowledgeVersionRequest $request,
        KnowledgeSource $source,
        EstablishCrossOfficeKnowledgeScope $establishScope,
    ): RedirectResponse {
        $this->assertSourceFamily($request, $source);
        $actor = $this->actor($request);
        $version = $this->exactLatestVersion($source, $request->validated('version_id'));

        try {
            $establishScope->handle($actor, $source, $version);
        } catch (RuntimeException $exception) {
            $this->rethrowAccessDenial($exception);

            return back()->with('status', 'Cross-office scope denied: '.$exception->getMessage());
        }

        return back()->with('status', 'Cross-office scope established; awaiting independent Registrar and Guidance signatures.');
    }

    public function approve(
        KnowledgeVersionRequest $request,
        KnowledgeSource $source,
        ApproveKnowledgeSourceVersion $approveVersion,
    ): RedirectResponse {
        $this->assertSourceFamily($request, $source);
        $actor = $this->actor($request);
        $version = $this->exactLatestVersion($source, $request->validated('version_id'));

        try {
            $complete = $approveVersion->handle($actor, $source, $version);
        } catch (RuntimeException $exception) {
            $this->rethrowAccessDenial($exception);

            return back()->with('status', 'Approve denied: '.$exception->getMessage());
        }

        return back()->with('status', $complete
            ? 'Version approved (digest sealed).'
            : 'Office approval recorded; awaiting the other office head.');
    }

    public function publish(
        KnowledgeVersionRequest $request,
        KnowledgeSource $source,
        PublishKnowledgeSourceVersion $publishVersion,
    ): RedirectResponse {
        $this->assertSourceFamily($request, $source);
        $actor = $this->actor($request);
        $version = $this->exactLatestVersion($source, $request->validated('version_id'));

        try {
            $publishVersion->handle($actor, $source, $version);
        } catch (RuntimeException $exception) {
            $this->rethrowAccessDenial($exception);

            return back()->with('status', 'Publish denied: '.$exception->getMessage());
        }

        return back()->with('status', $source->source_class === KnowledgeSource::SOURCE_CLASS_PUBLIC_FAQ
            ? 'Published to active corpus. Applicant Xiam visibility remains subject to central inquiry and privacy gates.'
            : 'Internal procedure published for authorized staff only.');
    }

    public function revoke(
        RevokeKnowledgeSourceRequest $request,
        KnowledgeSource $source,
        RevokeKnowledgeSourceVersion $revokeVersion,
    ): RedirectResponse {
        $this->assertSourceFamily($request, $source);
        $actor = $this->actor($request);
        $data = $request->validated();
        $version = $source->versions()->whereKey($data['version_id'])->firstOrFail();

        try {
            $revokeVersion->handle($actor, $source, $version, $data['reason'] ?? 'revoked');
        } catch (RuntimeException $exception) {
            $this->rethrowAccessDenial($exception);

            return back()->with('status', 'Revoke denied: '.$exception->getMessage());
        }

        return back()->with('status', 'Revoked — retrieval denied immediately.');
    }

    public function recertify(
        KnowledgeVersionRequest $request,
        KnowledgeSource $source,
        RecertifyFaqPolicyDependency $recertifyAction,
    ): RedirectResponse {
        $this->assertSourceFamily($request, $source);
        $actor = $this->actor($request);
        $version = $this->exactLatestVersion($source, $request->validated('version_id'));
        $dep = $version->policyDependencies()->first();
        if ($dep === null || $dep->policy === null) {
            return back()->with('status', 'No governing policy dependency to recertify.');
        }

        $policy = $dep->policy;
        $currentRevision = $policy->publishedRevision;
        if ($currentRevision === null) {
            return back()->with('status', 'Governing policy has no published revision.');
        }

        try {
            $recertifyAction->handle($actor, $source, $version, $currentRevision);
        } catch (RuntimeException $exception) {
            $this->rethrowAccessDenial($exception);

            return back()->with('status', 'Recertification failed: '.$exception->getMessage());
        }

        return back()->with('status', 'Policy dependency recertified successfully.');
    }

    public function consensusSign(
        KnowledgeVersionRequest $request,
        KnowledgeSource $source,
        SignKnowledgeSourceConsensus $signAction,
    ): RedirectResponse {
        $this->assertSourceFamily($request, $source);
        $actor = $this->actor($request);
        $version = $this->exactLatestVersion($source, $request->validated('version_id'));
        $offices = $request->input('participating_offices', [$actor->actorScope()->office]);

        try {
            $signAction->handle($actor, $source, $version, is_array($offices) ? $offices : [$offices]);
        } catch (RuntimeException $exception) {
            $this->rethrowAccessDenial($exception);

            return back()->with('status', 'Consensus signature failed: '.$exception->getMessage());
        }

        return back()->with('status', 'Consensus signature recorded successfully.');
    }

    private function exactLatestVersion(KnowledgeSource $source, string $versionId): KnowledgeSourceVersion
    {
        $version = $source->versions()->whereKey($versionId)->first();
        abort_unless($version instanceof KnowledgeSourceVersion, 404);

        $latestId = $source->versions()->orderByDesc('version')->value('id');
        abort_unless($latestId === $version->getKey(), 404);

        return $version;
    }

    /** @return array<string, string|null> */
    private function workspaceRoutes(string $sourceClass): array
    {
        $faq = $sourceClass === KnowledgeSource::SOURCE_CLASS_PUBLIC_FAQ;
        $prefix = $faq ? 'communications.faqs.' : 'communications.policies.internal.';
        $sourceParameter = ['source' => '__SOURCE__'];

        return [
            'index' => route($prefix.'index', absolute: false),
            'create' => route($prefix.'create', absolute: false),
            'store' => route($prefix.'store', absolute: false),
            'show' => route($prefix.'show', $sourceParameter, absolute: false),
            'edit' => $faq ? route($prefix.'edit', $sourceParameter, absolute: false) : null,
            'update' => $faq ? route($prefix.'update', $sourceParameter, absolute: false) : null,
            'extract' => route($prefix.'extract', $sourceParameter, absolute: false),
            'cross_office' => route($prefix.'cross-office', $sourceParameter, absolute: false),
            'approve' => route($prefix.'approve', $sourceParameter, absolute: false),
            'publish' => route($prefix.'publish', $sourceParameter, absolute: false),
            'revoke' => route($prefix.'revoke', $sourceParameter, absolute: false),
            'recertify' => route($prefix.'recertify', $sourceParameter, absolute: false),
            'consensus_sign' => route($prefix.'consensus-sign', $sourceParameter, absolute: false),
        ];
    }

    private function assertSourceFamily(Request $request, KnowledgeSource $source): void
    {
        $routeName = (string) $request->route()?->getName();
        $sourceClass = match (true) {
            str_starts_with($routeName, 'communications.faqs.') => KnowledgeSource::SOURCE_CLASS_PUBLIC_FAQ,
            str_starts_with($routeName, 'communications.policies.internal.') => KnowledgeSource::SOURCE_CLASS_POLICY,
            default => null,
        };

        abort_unless($sourceClass !== null && $source->source_class === $sourceClass, 404);
    }

    /** @return list<array{value: string, label: string}> */
    private function statusOptions(): array
    {
        return [
            ['value' => '', 'label' => 'All statuses'],
            ['value' => 'draft', 'label' => 'Draft'],
            ['value' => 'review_required', 'label' => 'Review required'],
            ['value' => 'approved', 'label' => 'Approved'],
            ['value' => 'active', 'label' => 'Active'],
            ['value' => 'revoked', 'label' => 'Revoked'],
            ['value' => 'index_failed', 'label' => 'Index failed'],
            ['value' => 'rejected', 'label' => 'Rejected'],
        ];
    }

    /** @return array{manage: bool, approve: bool, cross_office_approve: bool} */
    private function catalogCapabilities(KnowledgeSourceAccess $access, User $actor): array
    {
        $office = $actor->actorScope()->office;

        return [
            'manage' => $access->canManageCatalog($actor),
            'approve' => $access->canApproveCatalog($actor),
            'cross_office_approve' => $office !== null && $access->isOfficeHead($actor, $office)
                && $access->canApproveCatalog($actor),
        ];
    }

    private function rethrowAccessDenial(RuntimeException $exception): void
    {
        if ($exception instanceof HttpExceptionInterface || $exception instanceof AuthorizationException) {
            throw $exception;
        }
    }

    private function actor(Request $request): User
    {
        $actor = $request->user();
        abort_unless($actor instanceof User, 403);

        return $actor;
    }
}
