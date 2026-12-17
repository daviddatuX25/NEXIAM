<?php

namespace App\Reports\Surfaces;

use App\DocumentTemplate\Contracts\DocumentSurfaceInterface;
use App\DocumentTemplate\Enums\LayoutParadigm;

final class IcatApplicationFormSurface implements DocumentSurfaceInterface
{
    /** @var list<string> */
    private const FIELDS = [
        'last_name', 'first_name', 'middle_name', 'age', 'sex_male', 'sex_female', 'birth_month', 'birth_day', 'birth_year',
        'lrn', 'place_of_birth', 'permanent_address', 'citizenship', 'religion', 'contact_phone', 'contact_email_top', 'contact_email',
        'cultural_minority_yes', 'cultural_minority_no', 'cultural_minority_specify',
        'shs_school_name', 'shs_school_address', 'shs_completion_month_year',
        'prior_school_name', 'prior_school_address', 'prior_attended_month_year',
        'campus_sta_maria', 'campus_narvacan', 'campus_santiago', 'campus_main',
        'campus_tagudin', 'campus_cervantes', 'campus_candon', 'first_choice', 'second_choice', 'application_number',
        'applicant_name', 'permit_statement', 'exam_campus', 'exam_room', 'exam_date',
        'exam_am', 'exam_pm', 'exam_interval',
    ];
    public function surfaceKey(): string
    {
        return 'icat_application_form';
    }

    public function title(): string
    {
        return 'ICAT Form 1a / 1b';
    }

    public function layoutParadigm(): LayoutParadigm
    {
        return LayoutParadigm::Absolute;
    }

    public function placeholderCatalog(): array
    {
        $required = ['application_number', 'applicant_name', 'permit_statement'];
        $optional = array_values(array_diff(self::FIELDS, $required));

        return ['required' => $required, 'recommended' => $optional, 'all' => self::FIELDS];
    }

    public function sampleContext(): array
    {
        return [
            ...array_fill_keys(self::FIELDS, ''),
            'last_name' => 'Santos',
            'first_name' => 'Amara',
            'middle_name' => 'Reyes',
            'age' => '18',
            'sex_female' => 'X',
            'birth_month' => '05',
            'birth_day' => '14',
            'birth_year' => '2008',
            'lrn' => '123456789012',
            'place_of_birth' => 'Tagudin, Ilocos Sur',
            'permanent_address' => 'Sample Street, Tagudin, Ilocos Sur',
            'citizenship' => 'Filipino',
            'contact_phone' => '09171234567',
            'contact_email_top' => 'applicant@example.test',
            'contact_email' => 'applicant@example.test',
            'cultural_minority_yes' => 'X',
            'cultural_minority_specify' => 'Kankanaey',
            'shs_school_name' => 'Sample Senior High School',
            'shs_school_address' => 'Tagudin, Ilocos Sur',
            'shs_completion_month_year' => '05/2026',
            'campus_tagudin' => '1',
            'first_choice' => 'BSIT',
            'second_choice' => 'BSED',
            'application_number' => 'ICAT-TC2026-00001',
            'applicant_name' => 'Amara Reyes Santos',
            'permit_statement' => 'Not valid as an exam permit — awaiting schedule publication.',
        ];
    }

    public function repeatingRowKey(): ?string
    {
        return null;
    }

    public function repeatingRegions(): array
    {
        return [];
    }

    public function componentCatalog(): array
    {
        return [];
    }

    public function defaultBlueprint(string $paperSize = 'letter', string $orientation = 'portrait'): array
    {
        return [
            'schema_version' => 1,
            'layout_paradigm' => LayoutParadigm::Absolute->value,
            'page' => ['paper_size' => 'letter', 'orientation' => 'portrait', 'width_mm' => 215.9, 'height_mm' => 279.4, 'margin_mm' => 0],
            'component_templates' => [],
            'components' => [],
        ];
    }

    public function resolveData(array $filters): array
    {
        return [];
    }
}
