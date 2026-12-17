<?php

use App\Authorization\CapabilityCatalog;
use App\Models\Foundation\AcademicCycle;
use App\Models\Foundation\Institution;
use App\Models\Ingestion\ImportBatch;
use App\Models\Ingestion\ImportBatchRow;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Permission;

require_once __DIR__.'/../../Support/E2Helpers.php';

uses(RefreshDatabase::class);

test('registrar approval projection shows applicable education facts without scores or source identity', function (): void {
    seedE2Foundation();
    $institution = Institution::query()->where('code', 'SYN-INST-001')->firstOrFail();
    $cycle = AcademicCycle::query()->where('institution_id', $institution->id)->firstOrFail();
    $registrar = User::query()->where('email', 'registrar.clerk@nexiam.test')->firstOrFail();
    $guidance = User::query()->where('email', 'guidance.counselor@nexiam.test')->firstOrFail();
    Permission::findOrCreate(CapabilityCatalog::REGISTRAR_APPLICATIONS_IMPORT, 'web');
    $registrar->givePermissionTo(CapabilityCatalog::REGISTRAR_APPLICATIONS_IMPORT);
    $batch = ImportBatch::query()->create([
        'institution_id' => $institution->id,
        'academic_cycle_id' => $cycle->id,
        'policy_version' => 1,
        'import_type' => ImportBatch::TYPE_ALL_IN_ONE,
        'file_name' => 'education.csv',
        'file_hash' => hash('sha256', 'education'),
        'batch_fingerprint' => hash('sha256', 'education-batch'),
        'status' => ImportBatch::STATUS_PENDING_APPROVAL,
        'topology_meta' => [],
        'total_rows' => 3,
        'valid_rows' => 3,
        'created_by_user_id' => $guidance->id,
    ]);

    $cases = [
        ['applicant_type' => 'new', 'citizenship' => 'Filipino', 'place_of_birth' => 'Tagudin', 'indigenous_peoples_status' => 'yes', 'cultural_minority_group' => 'Kankanaey', 'pwd_status' => 'no', 'solo_parent_status' => 'no', 'four_ps_status' => 'no', 'shs_completion_status' => 'currently_enrolled', 'shs_school_address' => 'SHS Road', 'shs_completion_month' => '3', 'shs_completion_year' => '2027'],
        ['applicant_type' => 'transferee', 'citizenship' => 'Filipino', 'place_of_birth' => 'Candon', 'indigenous_peoples_status' => 'no', 'pwd_status' => 'no', 'solo_parent_status' => 'no', 'four_ps_status' => 'no', 'prior_school_address' => 'College Avenue', 'prior_attended_month' => '11', 'prior_attended_year' => '2025'],
        ['applicant_type' => 'als', 'citizenship' => 'Filipino', 'place_of_birth' => 'Vigan', 'indigenous_peoples_status' => 'prefer_not_to_disclose', 'pwd_status' => 'no', 'solo_parent_status' => 'no', 'four_ps_status' => 'no', 'als_provider_name' => 'ALS Learning Center', 'als_provider_address' => 'Center Road', 'als_completion_month' => '6', 'als_completion_year' => '2024'],
    ];
    foreach ($cases as $index => $facts) {
        ImportBatchRow::query()->create([
            'import_batch_id' => $batch->id,
            'sheet_name' => 'Applicants',
            'row_index' => $index + 2,
            'idempotency_key' => hash('sha256', (string) $index),
            'status' => ImportBatchRow::STATUS_VALID,
            'raw_payload' => [],
            'normalized_payload' => [...$facts, 'final_1' => '99', 'final_1_source_reference' => 'SECRET-REF'],
            'errors' => [],
        ]);
    }

    $this->actingAs($registrar)->get(route('imports.review', $batch))
        ->assertOk()
        ->assertInertia(fn ($page) => $page
            ->component('Import/Review')
            ->where('review_mode', 'registrar_consent')
            ->where('rows.data.0.applicant_fields.shs_completion_status', 'currently_enrolled')
            ->where('rows.data.0.applicant_fields.shs_completion_month', '3')
            ->where('rows.data.0.applicant_fields.shs_completion_year', '2027')
            ->where('rows.data.1.applicant_fields.prior_attended_month', '11')
            ->where('rows.data.1.applicant_fields.prior_attended_year', '2025')
            ->where('rows.data.2.applicant_fields.als_provider_name', 'ALS Learning Center')
            ->where('rows.data.2.applicant_fields.als_completion_month', '6')
            ->where('rows.data.2.applicant_fields.als_completion_year', '2024')
            ->where('rows.data.0.applicant_fields.cultural_minority_group', 'Kankanaey')
            ->where('rows.data.0.score_values', [])
            ->missing('rows.data.0.applicant_fields.final_1')
            ->missing('rows.data.0.applicant_fields.final_1_source_reference')
        );

    $this->actingAs($guidance)->get(route('imports.review', $batch))
        ->assertOk()
        ->assertInertia(fn ($page) => $page
            ->where('review_mode', 'standard')
            ->where('capabilities.can_approve', false)
            ->where('rows.data.0.applicant_fields.shs_completion_status', 'currently_enrolled')
            ->where('rows.data.1.applicant_fields.prior_attended_month', '11')
            ->where('rows.data.2.applicant_fields.als_provider_name', 'ALS Learning Center')
            ->missing('rows.data.0.applicant_fields.indigenous_peoples_status')
            ->missing('rows.data.0.applicant_fields.cultural_minority_group')
            ->missing('rows.data.0.applicant_fields.pwd_status')
            ->missing('rows.data.0.applicant_fields.solo_parent_status')
            ->missing('rows.data.0.applicant_fields.four_ps_status')
        );
    $this->actingAs($guidance)->post(route('imports.approve', $batch), [
        'selected_row_ids' => [$batch->rows()->firstOrFail()->id],
    ])->assertForbidden();
});

test('Guidance schedule review of a multi-session import omits sensitive declarations', function (): void {
    seedE2Foundation();
    $institution = Institution::query()->where('code', 'SYN-INST-001')->firstOrFail();
    $cycle = AcademicCycle::query()->where('institution_id', $institution->id)->firstOrFail();
    $guidance = User::query()->where('email', 'guidance.counselor@nexiam.test')->firstOrFail();
    Permission::findOrCreate(CapabilityCatalog::GUIDANCE_EXAM_SCHEDULE, 'web');
    $guidance->givePermissionTo(CapabilityCatalog::GUIDANCE_EXAM_SCHEDULE);

    $batch = ImportBatch::query()->create([
        'institution_id' => $institution->id,
        'academic_cycle_id' => $cycle->id,
        'policy_version' => 1,
        'import_type' => ImportBatch::TYPE_MULTI_SESSION,
        'file_name' => 'multi-session.csv',
        'file_hash' => hash('sha256', 'multi-session'),
        'batch_fingerprint' => hash('sha256', 'multi-session-batch'),
        'status' => ImportBatch::STATUS_PENDING_APPROVAL,
        'topology_meta' => [],
        'total_rows' => 1,
        'valid_rows' => 1,
        'created_by_user_id' => $guidance->id,
    ]);
    ImportBatchRow::query()->create([
        'import_batch_id' => $batch->id,
        'sheet_name' => 'Applicants',
        'row_index' => 2,
        'idempotency_key' => hash('sha256', 'multi-session-row'),
        'status' => ImportBatchRow::STATUS_VALID,
        'raw_payload' => [],
        'normalized_payload' => [
            'first_name' => 'Synthetic',
            'last_name' => 'Applicant',
            'birthdate' => '2008-01-02',
            'sex' => 'female',
            'citizenship' => 'Filipino',
            'place_of_birth' => 'Tagudin, Ilocos Sur',
            'indigenous_peoples_status' => 'yes',
            'cultural_minority_group' => 'Kankanaey',
            'pwd_status' => 'no',
            'solo_parent_status' => 'no',
            'four_ps_status' => 'no',
        ],
        'errors' => [],
    ]);

    $this->actingAs($guidance)->get(route('imports.review', $batch))
        ->assertOk()
        ->assertInertia(fn ($page) => $page
            ->where('review_mode', 'standard')
            ->missing('rows.data.0.applicant_fields.indigenous_peoples_status')
            ->missing('rows.data.0.applicant_fields.cultural_minority_group')
            ->missing('rows.data.0.applicant_fields.pwd_status')
            ->missing('rows.data.0.applicant_fields.solo_parent_status')
            ->missing('rows.data.0.applicant_fields.four_ps_status')
        );
});
