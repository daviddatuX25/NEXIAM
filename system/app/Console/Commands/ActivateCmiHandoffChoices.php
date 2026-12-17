<?php

namespace App\Console\Commands;

use App\AdmissionEngine\Queries\PreviewSuccessorBenchmarkPackage;
use App\AdmissionEngine\Support\BenchmarkSuccessorDraftProtocol;
use App\Authorization\CapabilityAuthorizer;
use App\Authorization\CapabilityCatalog;
use App\Foundation\Actions\SaveEducationCatalogEntry;
use App\Foundation\Actions\SetEducationCatalogLifecycle;
use App\Foundation\Support\HandoffSeedTarget;
use App\Models\Admission\AdmissionBenchmarkActivation;
use App\Models\Admission\AdmissionBenchmarkDraft;
use App\Models\Admission\AdmissionBenchmarkRevision;
use App\Models\Admission\AdmissionBenchmarkSet;
use App\Models\Foundation\AcademicCycle;
use App\Models\Foundation\EducationCatalogEntry;
use App\Models\Foundation\Institution;
use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use RuntimeException;

final class ActivateCmiHandoffChoices extends Command
{
    protected $signature = 'cmi:activate-handoff-choices
        {--actor= : Existing synthetic catalog administrator email}
        {--publisher= : Existing synthetic benchmark publisher email}
        {--cycle= : Exact synthetic academic-cycle code}
        {--expected-database= : Exact guarded synthetic database name}
        {--plan-sha256= : Digest from the read-only preview}
        {--confirm= : Must equal activate-cmi-handoff-choices when applying}
        {--apply : Atomically activate the reviewed linked choices}';

    protected $description = 'Preview or activate the explicitly approved synthetic CMI catalog choices';

    /** Existing source aliases, approved as local test labels only. */
    private const LABELS = [
        'current-cluster-academic-arts-humanities' => 'Arts Social Sciences Humanities',
        'current-cluster-academic-business' => 'Business Entrepreneurship',
        'current-cluster-academic-sports' => 'Sports Health Wellness',
        'current-cluster-academic-stem' => 'STEM',
        'current-cluster-techpro-ict' => 'ICT',
        'legacy-pathway-maritime' => 'Pre-Bac Maritime',
        'legacy-track-arts-design' => 'Arts and Design',
        'legacy-track-sports' => 'Sports',
    ];

    public function handle(CapabilityAuthorizer $authorizer, PreviewSuccessorBenchmarkPackage $preview, BenchmarkSuccessorDraftProtocol $protocol, SaveEducationCatalogEntry $save, SetEducationCatalogLifecycle $lifecycle): int
    {
        $database = (string) config('database.connections.'.config('database.default').'.database');
        if (! app()->environment(['local', 'testing'])
            || ! preg_match('/^nexiam_cmi_handoff(?:_test_[a-z0-9_]+)?$/', $database)
            || $this->option('expected-database') !== $database) {
            $this->error('Refused: explicitly name the isolated synthetic handoff database.');

            return self::FAILURE;
        }
        HandoffSeedTarget::assertVerified();
        if (HandoffSeedTarget::institutionCode() !== 'SYN-INST-001') {
            $this->error('Refused: the verified institution is not synthetic.');

            return self::FAILURE;
        }
        $institution = Institution::query()->where('code', 'SYN-INST-001')->firstOrFail();
        $actor = User::query()->where('email', trim((string) $this->option('actor')))->firstOrFail();
        $publisher = User::query()->where('email', trim((string) $this->option('publisher')))->firstOrFail();
        $cycle = AcademicCycle::query()->where('institution_id', $institution->id)
            ->where('code', trim((string) $this->option('cycle')))->firstOrFail();
        if (! $authorizer->decideFresh($actor, CapabilityCatalog::SETUP_EDUCATION_CATALOGS_MANAGE, [
            'institution_id' => (int) $institution->id,
        ])->allowed) {
            $this->error('Refused: the selected actor cannot manage this institution’s catalog.');

            return self::FAILURE;
        }

        $plan = $this->plan($database, $institution, $actor, $publisher, $cycle, $preview);
        $digest = $protocol->contentDigest($plan);
        $this->line(json_encode($plan, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR));
        $this->line('Plan SHA-256: '.$digest);
        if (! $this->option('apply')) {
            return self::SUCCESS;
        }
        if ($this->option('confirm') !== 'activate-cmi-handoff-choices'
            || ! is_string($this->option('plan-sha256')) || ! hash_equals($digest, $this->option('plan-sha256'))) {
            $this->error('Refused: provide the exact confirmation and current preview digest.');

            return self::FAILURE;
        }

        DB::transaction(function () use ($database, $institution, $actor, $publisher, $cycle, $preview, $protocol, $save, $lifecycle, $plan, $digest): void {
            Institution::query()->whereKey($institution->id)->lockForUpdate()->firstOrFail();
            AdmissionBenchmarkDraft::query()->where('institution_id', $institution->id)->where('academic_cycle_id', $cycle->id)
                ->orderBy('id')->lockForUpdate()->get(['id']);
            $ids = array_column($plan['choices'], 'id');
            EducationCatalogEntry::query()->where('institution_id', $institution->id)->whereIn('id', $ids)
                ->orderBy('id')->lockForUpdate()->get(['id']);
            DB::table('education_catalog_source_crosswalks')->where('institution_id', $institution->id)
                ->whereIn('education_catalog_entry_id', $ids)->orderBy('education_catalog_entry_id')->lockForUpdate()->get(['id']);
            $current = $this->plan($database, $institution, $actor, $publisher, $cycle, $preview);
            if (! hash_equals($digest, $protocol->contentDigest($current))) {
                throw new RuntimeException('The reviewed catalog choices or benchmark sources changed; no changes were made.');
            }
            foreach ($plan['choices'] as $choice) {
                if ($choice['local_label'] === null) {
                    continue;
                }
                $save->handle([
                    'id' => $choice['id'], 'expected_version' => $choice['version'], 'category' => 'strands',
                    'name' => $choice['name'], 'acronym' => $choice['local_label'], 'classification' => $choice['classification'],
                    'aliases' => $choice['aliases'],
                    'idempotency_key' => 'cmi-handoff-label:'.hash('sha256', $digest.':'.$choice['id']),
                ], $actor, $institution);
            }
            foreach (['strands', 'previous_courses'] as $category) {
                $categoryIds = collect($plan['choices'])->where('category', $category)->pluck('id')->all();
                $entries = EducationCatalogEntry::query()->where('institution_id', $institution->id)
                    ->where('category', $category)->whereIn('id', $categoryIds)->where('is_active', false)->orderBy('id')->get();
                if ($entries->isEmpty()) {
                    continue;
                }
                $versions = $entries->mapWithKeys(static fn (EducationCatalogEntry $entry): array => [(int) $entry->id => (int) $entry->version])->all();
                $lifecycle->handle($actor, $institution, $category, array_keys($versions), $versions, true,
                    'cmi-handoff-lifecycle:'.hash('sha256', $digest.':'.$category));
            }
        });
        $this->info('Reviewed synthetic choices activated; labels and lifecycle changes have separate catalog audit receipts.');

        return self::SUCCESS;
    }

    /** @return array<string,mixed> */
    private function plan(string $database, Institution $institution, User $actor, User $publisher, AcademicCycle $cycle, PreviewSuccessorBenchmarkPackage $preview): array
    {
        if (AdmissionBenchmarkSet::query()->where('institution_id', $institution->id)->where('status', 'published')->exists()
            || AdmissionBenchmarkActivation::query()->where('academic_cycle_id', $cycle->id)->exists()) {
            throw new RuntimeException('Catalog preparation must precede any benchmark publication or activation.');
        }
        $review = $preview->handle($publisher, $cycle);
        if (! $review['initial'] || ! $review['ready'] || count($review['programs']) !== 13) {
            throw new RuntimeException('The exact complete 13-program starter package is not ready.');
        }
        $sources = [];
        $pins = [];
        foreach ($review['programs'] as $program) {
            if (! $program['ready'] || $program['relationships'] !== 564) {
                throw new RuntimeException('Every reviewed program must contain exactly 564 included relationships.');
            }
            $revision = AdmissionBenchmarkRevision::query()->where('revision_identity', $program['revision_identity'])->firstOrFail();
            $pins[(string) $program['program_id']] = ['revision_identity' => $program['revision_identity'],
                'content_sha256' => $program['content_sha256'], 'source_sha256' => $program['source_sha256']];
            foreach ($revision->content['education_relationship_proposals'] as $row) {
                $key = $row['source_key'];
                if ($row['pathway'] === 'new' && $row['source_namespace'] === 'application-suggestions.json#shs'
                    && (in_array($key, ['current-sshs-academic', 'current-sshs-techpro'], true)
                        || ($program['code'] === 'BSIT' && $key === 'legacy-tvl-ict-css-nc2'))) {
                    continue;
                }
                $tuple = $row['source_namespace']."\0".$key;
                $category = $row['pathway'] === 'new' ? 'strands' : 'previous_courses';
                if (isset($sources[$tuple]) && $sources[$tuple]['category'] !== $category) {
                    throw new RuntimeException('A source tuple is ambiguous across pathways.');
                }
                $sources[$tuple] = ['namespace' => $row['source_namespace'], 'key' => $key, 'category' => $category];
            }
        }
        if (count($sources) !== 573) {
            throw new RuntimeException('The linked starter source set does not contain the approved 573 exact identities.');
        }
        $crosswalks = DB::table('education_catalog_source_crosswalks')->where('institution_id', $institution->id)
            ->whereIn('source_namespace', array_values(array_unique(array_column($sources, 'namespace'))))
            ->whereIn('source_key', array_values(array_unique(array_column($sources, 'key'))))->get();
        $matched = [];
        foreach ($crosswalks as $crosswalk) {
            $tuple = $crosswalk->source_namespace."\0".$crosswalk->source_key;
            if (! isset($sources[$tuple])) {
                continue;
            }
            if (isset($matched[$tuple])) {
                throw new RuntimeException('A linked source has an ambiguous catalog crosswalk.');
            }
            $matched[$tuple] = (int) $crosswalk->education_catalog_entry_id;
        }
        if (count($matched) !== 573 || count(array_unique($matched)) !== 573) {
            throw new RuntimeException('Each approved source must resolve to one distinct institution catalog entry.');
        }
        $entries = EducationCatalogEntry::query()->where('institution_id', $institution->id)
            ->whereIn('id', array_values($matched))->orderBy('id')->get()->keyBy('id');
        $choices = [];
        foreach ($sources as $tuple => $source) {
            $entry = $entries->get($matched[$tuple]);
            if ($entry === null || $entry->category !== $source['category'] || ! is_array($entry->aliases)
                || ($entry->category === 'previous_courses' && $entry->qualification_level !== 'bachelor')) {
                throw new RuntimeException('A linked source no longer matches its reviewed category or qualification.');
            }
            $label = null;
            if ($entry->category === 'strands' && (! is_string($entry->acronym) || trim($entry->acronym) === '')) {
                $label = self::LABELS[$source['key']] ?? null;
                if ($source['namespace'] !== 'application-suggestions.json#shs' || $label === null || ! in_array($label, $entry->aliases, true)) {
                    throw new RuntimeException('A strand needs an explicitly approved existing local test label.');
                }
            }
            $choices[] = ['id' => (int) $entry->id, 'source_namespace' => $source['namespace'], 'source_key' => $source['key'],
                'category' => $entry->category, 'name' => $entry->name, 'acronym' => $entry->acronym,
                'aliases' => $entry->aliases, 'classification' => $entry->classification, 'local_label' => $label,
                'is_active' => (bool) $entry->is_active, 'version' => (int) $entry->version];
        }
        usort($choices, static fn (array $a, array $b): int => $a['id'] <=> $b['id']);
        if (count(array_filter($choices, static fn (array $choice): bool => $choice['category'] === 'strands')) !== 17) {
            throw new RuntimeException('The reviewed starter set does not contain exactly 17 strands.');
        }

        return ['contract' => 'synthetic-cmi-choice-activation-v1', 'database' => $database,
            'institution_id' => (int) $institution->id, 'cycle_id' => (int) $cycle->id,
            'catalog_actor_id' => (int) $actor->id, 'publisher_id' => (int) $publisher->id,
            'revision_pins_by_program' => $pins, 'choices' => $choices];
    }
}
