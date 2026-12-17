<?php

namespace App\Http\Controllers\Setup;

use App\Authorization\CapabilityAuthorizer;
use App\Authorization\CapabilityCatalog;
use App\Foundation\Actions\ApplyEducationCatalogImport;
use App\Foundation\Actions\SaveEducationCatalogEntry;
use App\Foundation\Actions\SetEducationCatalogLifecycle;
use App\Http\Controllers\Controller;
use App\Http\Requests\Setup\ApplyEducationCatalogImportRequest;
use App\Http\Requests\Setup\EducationCatalogIndexRequest;
use App\Http\Requests\Setup\SaveEducationCatalogEntryRequest;
use App\Http\Requests\Setup\SetEducationCatalogLifecycleRequest;
use App\Models\Foundation\EducationCatalogEntry;
use App\Models\Foundation\Institution;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;
use Inertia\Response;

final class EducationCatalogController extends Controller
{
    private const array CATEGORIES = ['schools', 'strands', 'previous_courses'];

    public function index(EducationCatalogIndexRequest $request, string $category, CapabilityAuthorizer $authorizer): Response
    {
        $institution = $this->authorizeCatalogScope($request, $authorizer);
        $this->requireCategory($category);
        $filters = $request->validated();
        $query = EducationCatalogEntry::query()
            ->where('institution_id', $institution->getKey())
            ->where('category', $category);
        $search = trim((string) ($filters['search'] ?? ''));
        if ($search !== '') {
            $term = '%'.$search.'%';
            $query->where(function ($builder) use ($term): void {
                $builder->whereLike('name', $term)
                    ->orWhereLike('acronym', $term)
                    ->orWhereLike('demo_label', $term)
                    ->orWhereExists(function ($source) use ($term): void {
                        $source->selectRaw('1')
                            ->from('education_catalog_source_crosswalks as crosswalk')
                            ->whereColumn('crosswalk.education_catalog_entry_id', 'education_catalog_entries.id')
                            ->whereColumn('crosswalk.institution_id', 'education_catalog_entries.institution_id')
                            ->where(function ($crosswalk) use ($term): void {
                                $crosswalk->whereLike('crosswalk.source_namespace', $term)
                                    ->orWhereLike('crosswalk.source_key', $term);
                            });
                    });
            });
        }
        if (isset($filters['discipline_code']) && $category === 'previous_courses') {
            $query->where('discipline_code', $filters['discipline_code']);
        }
        if (isset($filters['qualification_level']) && $category === 'previous_courses') {
            $query->where('qualification_level', $filters['qualification_level']);
        }
        $selectable = $filters['selectable'] ?? 'all';
        $status = $filters['status'] ?? 'all';
        if ($selectable !== 'all') {
            $query->where('is_active', $selectable === 'yes');
        } elseif ($status !== 'all') {
            $query->where('is_active', $status === 'active');
        }
        if (($filters['sort'] ?? 'name') === 'discipline' && $category === 'previous_courses') {
            $query->orderBy('discipline_name')->orderBy('name')->orderBy('id');
        } else {
            $query->orderBy('name')->orderBy('id');
        }

        $page = $query->paginate(25)->withQueryString();
        $sourceRows = DB::table('education_catalog_source_crosswalks')
            ->where('institution_id', $institution->getKey())
            ->whereIn('education_catalog_entry_id', $page->getCollection()->modelKeys())
            ->get([
                'education_catalog_entry_id',
                'source_namespace',
                'source_key',
                'source_category',
                'source_version',
                'source_as_of',
            ])
            ->keyBy('education_catalog_entry_id');
        $entries = $page->getCollection()->map(static function (EducationCatalogEntry $entry) use ($sourceRows): array {
            $source = $sourceRows->get($entry->getKey());
            return [
                ...$entry->toArray(),
                'source' => $source === null ? null : [
                    'namespace' => $source->source_namespace,
                    'key' => $source->source_key,
                    'category' => $source->source_category,
                    'version' => $source->source_version,
                    'as_of' => $source->source_as_of,
                ],
            ];
        })->values();

        return Inertia::render('Setup/EducationCatalog/Index', [
            'category' => $category,
            'entries' => $entries,
            'pagination' => [
                'current_page' => $page->currentPage(),
                'last_page' => $page->lastPage(),
                'total' => $page->total(),
            ],
            'filters' => [
                'search' => $search,
                'discipline_code' => $filters['discipline_code'] ?? '',
                'qualification_level' => $filters['qualification_level'] ?? '',
                'selectable' => $selectable,
                'sort' => $filters['sort'] ?? 'name',
            ],
        ]);
    }

    public function create(Request $request, string $category, CapabilityAuthorizer $authorizer): Response
    {
        $this->authorizeCatalogScope($request, $authorizer);
        $this->requireCategory($category);

        return Inertia::render('Setup/EducationCatalog/Form', [
            'category' => $category,
            'entry' => null,
        ]);
    }

    public function edit(
        Request $request,
        string $category,
        int $id,
        CapabilityAuthorizer $authorizer,
    ): Response {
        $institution = $this->authorizeCatalogScope($request, $authorizer);
        $this->requireCategory($category);
        $entry = EducationCatalogEntry::query()
            ->where('institution_id', $institution->getKey())
            ->where('category', $category)
            ->whereKey($id)
            ->firstOrFail();

        $source = DB::table('education_catalog_source_crosswalks')
            ->where('institution_id', $institution->getKey())
            ->where('education_catalog_entry_id', $entry->getKey())
            ->orderBy('id')
            ->first(['source_namespace', 'source_key', 'source_category', 'source_version', 'source_as_of']);

        return Inertia::render('Setup/EducationCatalog/Form', [
            'category' => $category,
            'entry' => [
                ...$entry->toArray(),
                'source' => $source === null ? null : [
                    'namespace' => $source->source_namespace,
                    'key' => $source->source_key,
                    'category' => $source->source_category,
                    'version' => $source->source_version,
                    'as_of' => $source->source_as_of,
                ],
            ],
        ]);
    }

    public function save(
        SaveEducationCatalogEntryRequest $request,
        string $category,
        CapabilityAuthorizer $authorizer,
        SaveEducationCatalogEntry $action,
    ): RedirectResponse {
        $institution = $this->authorizeCatalogScope($request, $authorizer);
        $this->requireCategory($category);
        $data = $request->validated();
        $actor = $request->user();
        abort_unless($actor instanceof User, 403);

        $action->handle([...$data, 'category' => $category], $actor, $institution);

        return back()->with('status', 'Education catalog entry saved.');
    }

    public function lifecycle(
        SetEducationCatalogLifecycleRequest $request,
        string $category,
        CapabilityAuthorizer $authorizer,
        SetEducationCatalogLifecycle $action,
    ): RedirectResponse {
        $institution = $this->authorizeCatalogScope($request, $authorizer);
        $this->requireCategory($category);
        $data = $request->validated();
        $actor = $request->user();
        abort_unless($actor instanceof User, 403);

        $action->handle(
            $actor,
            $institution,
            $category,
            $data['selected_ids'],
            $data['expected_versions'],
            filter_var($data['active'], FILTER_VALIDATE_BOOLEAN),
            $data['idempotency_key'],
        );

        return back()->with('status', 'Education catalog lifecycle updated.');
    }

    public function import(
        ApplyEducationCatalogImportRequest $request,
        string $category,
        CapabilityAuthorizer $authorizer,
        ApplyEducationCatalogImport $action,
    ): RedirectResponse {
        $institution = $this->authorizeCatalogScope($request, $authorizer);
        $this->requireCategory($category);
        $data = $request->validated();
        $rows = $request->selectedRows();
        $actor = $request->user();
        abort_unless($actor instanceof User, 403);

        $action->handle([
            'idempotency_key' => $data['idempotency_key'],
            'rows' => $rows,
        ], $actor, $institution);

        return back()->with('status', 'Selected education catalog rows applied.');
    }

    private function authorizeCatalogScope(Request $request, CapabilityAuthorizer $authorizer): Institution
    {
        abort_unless((bool) config('education_catalogs.management_enabled', false), 404);
        $institution = Institution::current();
        abort_unless($authorizer->decideFresh($request->user(), CapabilityCatalog::SETUP_EDUCATION_CATALOGS_MANAGE, [
            'institution_id' => (int) $institution->getKey(),
        ])->allowed, 403);

        return $institution;
    }

    private function requireCategory(string $category): void
    {
        abort_unless(in_array($category, self::CATEGORIES, true), 404);
    }
}
