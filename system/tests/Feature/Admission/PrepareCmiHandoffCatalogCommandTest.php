<?php

use App\Models\Foundation\EducationCatalogEntry;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

it('refuses catalog preparation outside the explicitly guarded synthetic target', function (): void {
    expect(DB::connection()->getDriverName())->toBe('sqlite');
    $before = EducationCatalogEntry::query()->count();

    $this->artisan('cmi:prepare-handoff-catalog', [
        '--actor' => 'admin.lead@nexiam.test',
        '--expected-database' => ':memory:',
        '--plan-sha256' => str_repeat('a', 64),
        '--confirm' => 'prepare-cmi-handoff-catalog',
        '--apply' => true,
    ])->assertExitCode(Command::FAILURE);

    expect(EducationCatalogEntry::query()->count())->toBe($before);
});
