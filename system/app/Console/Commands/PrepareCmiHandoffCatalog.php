<?php

namespace App\Console\Commands;

use App\AdmissionEngine\Support\BenchmarkSuccessorDraftProtocol;
use App\Authorization\CapabilityAuthorizer;
use App\Authorization\CapabilityCatalog;
use App\Foundation\Actions\SaveEducationCatalogEntry;
use App\Foundation\Support\HandoffSeedTarget;
use App\Models\Foundation\EducationCatalogEntry;
use App\Models\Foundation\Institution;
use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use RuntimeException;

final class PrepareCmiHandoffCatalog extends Command
{
    protected $signature = 'cmi:prepare-handoff-catalog
        {--actor= : Existing synthetic education-catalog administrator email}
        {--expected-database= : Exact guarded synthetic database name}
        {--plan-sha256= : Digest from the read-only preview}
        {--confirm= : Must equal prepare-cmi-handoff-catalog when applying}
        {--apply : Apply the reviewed corrections through catalog governance}';

    protected $description = 'Preview or correct six explicitly named synthetic starter catalog qualifications';

    private const SOURCES = [
        'program-business-administration' => 'Bachelor of Science in Business Administration',
        'program-elementary-education' => 'Bachelor of Elementary Education',
        'program-entrepreneurship' => 'Bachelor of Science in Entrepreneurship',
        'program-information-technology' => 'Bachelor of Science in Information Technology',
        'program-mathematics' => 'Bachelor of Science in Mathematics',
        'program-secondary-education' => 'Bachelor of Secondary Education',
    ];

    public function handle(CapabilityAuthorizer $authorizer, BenchmarkSuccessorDraftProtocol $protocol, SaveEducationCatalogEntry $save): int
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
        if (! $authorizer->decideFresh($actor, CapabilityCatalog::SETUP_EDUCATION_CATALOGS_MANAGE, [
            'institution_id' => (int) $institution->id,
        ])->allowed) {
            $this->error('Refused: the selected actor cannot manage this institution’s catalog.');

            return self::FAILURE;
        }

        $rows = $this->reviewRows((int) $institution->id);
        $plan = ['contract' => 'synthetic-cmi-catalog-qualifications-v1', 'database' => $database,
            'institution_id' => (int) $institution->id, 'actor_id' => (int) $actor->id, 'entries' => $rows];
        $digest = $protocol->contentDigest($plan);
        $this->line(json_encode($plan, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR));
        $this->line('Plan SHA-256: '.$digest);
        if (! $this->option('apply')) {
            return self::SUCCESS;
        }
        if ($this->option('confirm') !== 'prepare-cmi-handoff-catalog'
            || ! is_string($this->option('plan-sha256'))
            || ! hash_equals($digest, $this->option('plan-sha256'))) {
            $this->error('Refused: provide the exact confirmation and current preview digest.');

            return self::FAILURE;
        }

        DB::transaction(function () use ($institution, $actor, $rows, $save): void {
            Institution::query()->whereKey($institution->id)->lockForUpdate()->firstOrFail();
            if ($this->reviewRows((int) $institution->id, true) !== $rows) {
                throw new RuntimeException('Catalog sources changed after preview; review them again.');
            }
            foreach ($rows as $row) {
                if ($row['qualification_level'] === 'bachelor') {
                    continue;
                }
                $save->handle([
                    'id' => $row['id'], 'category' => 'previous_courses', 'name' => $row['name'],
                    'aliases' => $row['aliases'], 'acronym' => $row['acronym'],
                    'qualification_level' => 'bachelor', 'discipline_code' => $row['discipline_code'],
                    'discipline_name' => $row['discipline_name'], 'expected_version' => $row['version'],
                    'idempotency_key' => 'cmi-handoff-catalog:'.hash('sha256', $institution->id.':'.$row['id'].':'.$row['version']),
                ], $actor, $institution);
            }
        });
        $this->info('Reviewed bachelor qualifications saved with catalog audit receipts; lifecycle states were unchanged.');

        return self::SUCCESS;
    }

    /** @return list<array<string,mixed>> */
    private function reviewRows(int $institutionId, bool $lock = false): array
    {
        $crosswalks = DB::table('education_catalog_source_crosswalks')->where('institution_id', $institutionId)
            ->where('source_namespace', 'application-suggestions.json#programs')
            ->whereIn('source_key', array_keys(self::SOURCES))->orderBy('education_catalog_entry_id')->get();
        if ($crosswalks->count() !== count(self::SOURCES) || $crosswalks->pluck('source_key')->unique()->count() !== count(self::SOURCES)) {
            throw new RuntimeException('The six reviewed catalog sources are missing or ambiguous.');
        }
        $query = EducationCatalogEntry::query()->where('institution_id', $institutionId)
            ->whereIn('id', $crosswalks->pluck('education_catalog_entry_id'))->orderBy('id');
        if ($lock) {
            $query->lockForUpdate();
        }
        $entries = $query->get()->keyBy('id');
        if ($lock) {
            $locked = DB::table('education_catalog_source_crosswalks')->where('institution_id', $institutionId)
                ->where('source_namespace', 'application-suggestions.json#programs')
                ->whereIn('source_key', array_keys(self::SOURCES))->orderBy('education_catalog_entry_id')->lockForUpdate()->get();
            if ($locked->toArray() != $crosswalks->toArray()) {
                throw new RuntimeException('Catalog source identities changed during review.');
            }
        }
        $rows = [];
        foreach ($crosswalks as $crosswalk) {
            $entry = $entries->get($crosswalk->education_catalog_entry_id);
            if ($entry === null || $entry->category !== 'previous_courses'
                || $entry->name !== self::SOURCES[$crosswalk->source_key]
                || ! in_array($entry->qualification_level, [null, 'bachelor'], true)
                || ! is_array($entry->aliases)) {
                throw new RuntimeException('A reviewed starter source has changed; no catalog changes were made.');
            }
            $rows[] = ['source_key' => $crosswalk->source_key, 'id' => (int) $entry->id,
                'name' => $entry->name, 'aliases' => $entry->aliases, 'acronym' => $entry->acronym,
                'qualification_level' => $entry->qualification_level, 'discipline_code' => $entry->discipline_code,
                'discipline_name' => $entry->discipline_name, 'version' => (int) $entry->version];
        }

        return $rows;
    }
}
