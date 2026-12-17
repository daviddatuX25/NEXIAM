<?php

namespace App\Setup\Definitions;

use App\Authorization\CapabilityCatalog;
use App\Models\Foundation\EducationCatalogEntry;
use App\Models\Foundation\Institution;

final class EducationCatalogDefinition extends AbstractSetupDomainDefinition
{
    protected const MODEL = EducationCatalogEntry::class;

    protected const STAGE = 2;

    protected const STAGE_TITLE = 'Applicant Admission & Governance';

    protected const DESK = 'admin';

    protected const DESCRIPTION = 'Maintain names, aliases and active choices.';

    protected const ICON = 'GraduationCap';

    protected const CAPABILITY = CapabilityCatalog::SETUP_EDUCATION_CATALOGS_MANAGE;

    protected const CONTRIBUTES_TO_READINESS = false;

    public function __construct(private readonly string $category, private readonly string $title) {}

    public function key(): string
    {
        return 'education_catalog_'.$this->category;
    }

    public function label(): string
    {
        return $this->title;
    }

    public function href(): string
    {
        return route('setup.education-catalogs.index', ['category' => $this->category], false);
    }

    protected function configuredCount(Institution $institution): int
    {
        return EducationCatalogEntry::query()->where('institution_id', $institution->getKey())
            ->where('category', $this->category)->count();
    }

    public function checks(Institution $institution): array
    {
        return [];
    }
}
