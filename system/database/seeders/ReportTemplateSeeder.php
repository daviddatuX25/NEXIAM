<?php

namespace Database\Seeders;

use App\DocumentTemplate\OfficeDocumentPackCatalog;
use App\Models\Reports\ReportTemplate;
use App\Reports\Surfaces\IcatApplicationFormSurface;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Storage;
use RuntimeException;

class ReportTemplateSeeder extends Seeder
{
    public function run(): void
    {
        $this->seedIcatOfficialDocuments(OfficeDocumentPackCatalog::forSurface('icat_application_form'));
        $this->seedSeatingAttendance();
    }
    /** @param array<string,mixed> $pack */
    private function seedIcatOfficialDocuments(array $pack): void
    {
        $assets = [
            [
                'name' => 'Official ICAT Form 1a / 1b (Combined)',
                'source' => resource_path('templates/01_registrar/icat-form-1a-1b.docx'),
                'variant' => 'combined',
                'is_active_candidate' => true,
            ],
            [
                'name' => 'Official ICAT Form 1b (Permit Cut)',
                'source' => resource_path('templates/01_registrar/icat-form-1b-permit.docx'),
                'variant' => 'permit_cut',
                'is_active_candidate' => false,
            ],
        ];
        $sourcePdf = resource_path('templates/01_registrar/icat-official-source.pdf');
        foreach ($assets as $asset) {
            if (! is_file($asset['source']) || ! is_file($sourcePdf)) {
                continue;
            }
            $bytes = file_get_contents($asset['source']);
            $docxChecksum = hash_file('sha256', $asset['source']);
            $sourceChecksum = hash_file('sha256', $sourcePdf);
            if (! is_string($bytes) || ! is_string($docxChecksum) || ! is_string($sourceChecksum)) {
                throw new RuntimeException('ICAT official template checksums could not be computed.');
            }
            if (ReportTemplate::query()
                ->where('surface_key', 'icat_application_form')
                ->where('name', $asset['name'])
                ->where('document_checksum', $docxChecksum)
                ->exists()) {
                continue;
            }
            $path = 'report-templates/icat-official/'.$docxChecksum.'.docx';
            if (! Storage::disk('local')->exists($path) && ! Storage::disk('local')->put($path, $bytes)) {
                throw new RuntimeException('ICAT official Word source could not be stored.');
            }
            $hasActive = ReportTemplate::query()->where('surface_key', 'icat_application_form')->where('is_active', true)->exists();
            ReportTemplate::query()->create([
                'surface_key' => 'icat_application_form',
                'name' => $asset['name'],
                'office' => 'registrar',
                'mode' => ReportTemplate::MODE_DOCX,
                'source_kind' => ReportTemplate::SOURCE_DOCX,
                'paper_size' => 'letter',
                'orientation' => 'portrait',
                'grain' => $pack['grain'],
                'mounted_slots' => $pack['default_mounted_slots'],
                'selected_leaves' => (new IcatApplicationFormSurface)->placeholderCatalog()['all'],
                'field_policy_version' => 2,
                'document_path' => $path,
                'document_checksum' => $docxChecksum,
                'document_extension' => 'docx',
                'builder_json' => [
                    'icat_variant' => $asset['variant'],
                    'icat_artwork_source_checksum' => $sourceChecksum,
                    'icat_template_checksum' => $docxChecksum,
                ],
                'is_active' => ! $hasActive && $asset['is_active_candidate'],
            ]);
        }
    }
    private function seedSeatingAttendance(): void
    {
        $surfaceKey = 'session_attendance_sheet';
        $name = 'Official Room Seating and Attendance Sheet';
        if (ReportTemplate::query()->where('surface_key', $surfaceKey)->where('name', $name)->exists()) {
            return;
        }
        $source = resource_path('templates/04_exam_operations/room-seating-and-attendance-sheet.docx');
        if (! is_file($source)) {
            return;
        }
        $bytes = file_get_contents($source);
        $checksum = hash_file('sha256', $source);
        if (! is_string($bytes) || ! is_string($checksum)) {
            throw new RuntimeException('The room seating Word source checksum could not be computed.');
        }
        $path = 'report-templates/exam-operations/'.$checksum.'.docx';
        if (! Storage::disk('local')->exists($path) && ! Storage::disk('local')->put($path, $bytes)) {
            throw new RuntimeException('The room seating Word source could not be stored.');
        }
        $pack = OfficeDocumentPackCatalog::forSurface($surfaceKey);
        $hasActive = ReportTemplate::query()->where('surface_key', $surfaceKey)->where('is_active', true)->exists();
        ReportTemplate::query()->create([
            'surface_key' => $surfaceKey,
            'name' => $name,
            'office' => 'guidance',
            'mode' => ReportTemplate::MODE_DOCX,
            'source_kind' => ReportTemplate::SOURCE_DOCX,
            'paper_size' => 'letter',
            'orientation' => 'landscape',
            'grain' => $pack['grain'],
            'mounted_slots' => $pack['default_mounted_slots'],
            'selected_leaves' => [
                'academic_cycle', 'session_code', 'examinees', 'institution_name', 'institution_code',
                'session_title', 'room_name', 'exam_date', 'time_slot', 'total_assigned', 'present_count',
                'absent_count', 'turnout_rate', 'report_date', 'prepared_by', 'verified_by', 'approved_by',
            ],
            'field_policy_version' => 2,
            'document_path' => $path,
            'document_checksum' => $checksum,
            'document_extension' => 'docx',
            'builder_json' => ['source_asset_path' => 'resources/templates/04_exam_operations/room-seating-and-attendance-sheet.docx'],
            'is_active' => ! $hasActive,
        ]);
    }
}
