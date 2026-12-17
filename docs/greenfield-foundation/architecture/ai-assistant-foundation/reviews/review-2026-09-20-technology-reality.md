# Technology / Current-Version Reality Review — 2026-09-20

**Final verdict:** PASS  
**Disposition:** All four technology blockers corrected and re-reviewed against installed/current APIs.

## Blocking findings and disposition

1. **Vercel package majors reversed.** Correct registry pair is `ai` 7.0.107 + `@ai-sdk/svelte` 5.0.107; the Svelte package depends on AI 7 and peers with Svelte `^5.31.0`. Corrected in spine, plan, and memlog.
2. **pgvector absent from runtime.** Laravel 13.24 has vector schema/query APIs, but Compose uses plain `postgres:16-alpine`. Plan now starts with full-text and gates vector work on a pinned pgvector-capable PostgreSQL 16 runtime, extension privileges/migration, embedding model/dimensions/index profile, and backup/restore/rebuild proof.
3. **`SimilaritySearch` is not `KnowledgeIndexPort`.** Installed `Laravel\Ai\Tools\SimilaritySearch` is a provider-callable Tool that queries/serializes Eloquent; it has no lifecycle/index port behavior. Spine/plan now require the port to use Laravel vector query APIs directly; any provider tool calls `GroundingRouter` and returns validated `EvidenceBundle` projections.
4. **No universal provider abort API.** Laravel AI v0.11.2 exposes no common cancel/abort contract. Spine/plan now define typed `requested|unsupported`; common behavior is durable Run cancellation and suppression of later application effects. Upstream HTTP abort/cost avoidance is optional adapter evidence.

## Verified fit

- Laravel 13.24.0, Laravel AI 0.11.2, Inertia Laravel 3.2.1, Inertia Svelte 3.6.1, Svelte 5.x, TypeScript 5.9, and PostgreSQL 16 are compatible with the target seams.
- Laravel AI Tools are feasible, but SDK schemas do not replace strict application validation.
- Embeddings and fakes exist; embedding model/dimensions must be pinned by the adapter profile.
- Provider `FileSearch` exists but filter/lifecycle capabilities vary by provider, so the opt-in conformance gate is required.
- Native approvals correctly remain adapter pauses, not durable domain authority.
- SDK conversations correctly remain metadata, not Xiam ownership/replay state.
- Laravel AI implements Vercel UI Message Stream v1, but Xiam must project sanitized canonical events rather than forward provider streams.

## Evidence

- `system/vendor/laravel/ai/src/Tools/SimilaritySearch.php`
- `system/vendor/laravel/ai/src/Contracts/Agent.php`
- `system/vendor/laravel/ai/src/Responses/Concerns/CanStreamUsingVercelProtocol.php`
- `system/vendor/laravel/framework/src/Illuminate/Database/Schema/Builder.php`
- `system/vendor/laravel/framework/src/Illuminate/Database/Query/Builder.php`
- `system/compose.yaml` PostgreSQL service
- npm registry metadata observed 2026-09-20

## Implementation readiness

Original reviewed plan was not ready. Applied corrections remove reliance on nonexistent package majors, pgvector runtime, `SimilaritySearch` port behavior, and universal provider abort. Final readiness still depends on one active Xiam OpenSpec and final reviewer pass.
