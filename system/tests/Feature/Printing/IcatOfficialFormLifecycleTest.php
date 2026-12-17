<?php

declare(strict_types=1);

use App\Admission\Actions\AcceptAdmissionAttempt;
use App\Admission\Actions\AuthenticateApplicantWithAccessKey;
use App\Authorization\CapabilityCatalog;
use App\Jobs\Printing\PrepareDocumentPrintJob;
use App\Models\Admission\AdmissionAttempt;
use App\Models\Examination\ExamAssignment;
use App\Models\Examination\ExamSession;
use App\Models\Foundation\Room;
use App\Models\Printing\PrintJob;
use App\Models\Reports\ReportTemplate;
use App\Models\User;
use App\Reports\Services\IcatApplicationFormContext;
use App\Support\SensitiveAssetStore;
use Database\Seeders\ReportTemplateSeeder;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

function icatPrintRegistrar(): User
{
    return User::query()->where('email', 'registrar.clerk@nexiam.test')->firstOrFail();
}
function icatPrintTemplate(): ReportTemplate
{
    (new ReportTemplateSeeder)->run();

    return ReportTemplate::query()
        ->where('surface_key', 'icat_application_form')
        ->where('is_active', true)
        ->firstOrFail();
}

function icatPrintRequestPayload(ReportTemplate $template, AdmissionAttempt $attempt): array
{
    return [
        'template_id' => $template->id,
        'surface_key' => 'icat_application_form',
        'grain' => 'student',
        'attempt_ids' => [(int) $attempt->id],
    ];
}

test('registrar can queue an own-context pending applicant form without making it valid or recording print', function (): void {
    seedE2Foundation();
    $attempt = submitSyntheticApplicant('p@x.test', 'Pending P')['attempt'];
    $registrar = icatPrintRegistrar();
    $template = icatPrintTemplate();
    Queue::fake();

    $payload = icatPrintRequestPayload($template, $attempt);
    $response = actingAsAdmissionSupportStaff($this, $registrar)
        ->postJson(route('document-printing.render'), $payload)
        ->assertAccepted()
        ->assertJsonPath('status', 'queued');
    $replay = actingAsAdmissionSupportStaff($this, $registrar)
        ->postJson(route('document-printing.render'), $payload)
        ->assertAccepted()
        ->assertJsonPath('status', 'queued')
        ->assertJsonPath('job_id', $response->json('job_id'));

    expect($replay->json('job_id'))->toBe($response->json('job_id'));
    $jobId = $response->json('job_id');
    $this->assertDatabaseHas('print_jobs', [
        'id' => $jobId,
        'requested_by_user_id' => $registrar->id,
        'status' => 'queued',
    ]);
    $attempt->refresh();
    expect($attempt->status)->toBe(AdmissionAttempt::STATUS_PENDING)
        ->and($attempt->accepted_at)->toBeNull()
        ->and($attempt->examAssignments()->count())->toBe(0);
});

test('applicant can queue only an own ICAT application form and cannot disclose a foreign applicants form', function (): void {
    seedE2Foundation();
    $own = submitSyntheticApplicant('a@x.test', 'Own A');
    $foreign = submitSyntheticApplicant('b@x.test', 'Foreign B');
    $applicant = app(AuthenticateApplicantWithAccessKey::class)->handle($own['access_token'], '2001-01-01');
    $template = icatPrintTemplate();
    Queue::fake();

    $this->actingAs($applicant)
        ->postJson(route('document-printing.render'), icatPrintRequestPayload($template, $own['attempt']))
        ->assertAccepted()
        ->assertJsonPath('status', 'queued');

    $this->postJson(route('document-printing.render'), icatPrintRequestPayload($template, $foreign['attempt']))
        ->assertForbidden();

    $this->assertDatabaseCount('print_jobs', 1);
});

test('applicant can download a complete ICAT form when the email fits at the measured size', function (): void {
    seedE2Foundation();
    Storage::fake('sensitive');
    $email = 'aaaaa.example@example.test';
    $submitted = submitSyntheticApplicant($email, 'Email Fit');
    $attempt = $submitted['attempt'];
    $applicant = app(AuthenticateApplicantWithAccessKey::class)->handle($submitted['access_token'], '2001-01-01');
    $template = icatPrintTemplate();

    $context = (new IcatApplicationFormContext)->forAttempt($attempt, $template);
    expect($context['email_typography']['contact_email_top']['font_pt'])->toBeLessThanOrEqual(7.5)
        ->and($context['email_typography']['contact_email']['font_pt'])->toBeLessThanOrEqual(7.5);

    $response = $this->actingAs($applicant)
        ->postJson(route('document-printing.render'), icatPrintRequestPayload($template, $attempt))
        ->assertAccepted();
    $job = PrintJob::query()->findOrFail($response->json('job_id'));
    (new PrepareDocumentPrintJob($job))->handle();
    $job->refresh();
    expect($job->status)->toBe(PrintJob::STATUS_READY);

    $this->actingAs($applicant)
        ->get(route('document-printing.jobs.download', $job->id))
        ->assertOk()
        ->assertHeader('Content-Type', 'application/pdf');
    $pdf = app(SensitiveAssetStore::class)->read((string) $job->file_path, (string) $job->file_checksum);
    $pdfPath = tempnam(sys_get_temp_dir(), 'icat-email-worker-');
    if ($pdfPath === false) {
        throw new RuntimeException('Unable to create temporary synthetic ICAT PDF.');
    }
    try {
        file_put_contents($pdfPath, $pdf);
        $text = shell_exec('pdftotext '.escapeshellarg($pdfPath).' - 2>/dev/null') ?? '';
        expect(substr_count($text, $email))->toBe(2)
            ->and($attempt->fresh()->contact_email)->toBe($email);
    } finally {
        @unlink($pdfPath);
    }
});

test('applicant downloads the complete St. Augustine school name and fitted address', function (): void {
    seedE2Foundation();
    Storage::fake('sensitive');
    $submitted = submitSyntheticApplicant('school@x.test', 'School Fit');
    $attempt = $submitted['attempt'];
    $schoolName = 'St. Augustine School';
    $address = '100 Synthetic School Road, Synthetic Town, Sample Province';
    $attempt->update([
        'last_school_enrolled' => $schoolName,
        'shs_school_address' => $address,
    ]);
    $applicant = app(AuthenticateApplicantWithAccessKey::class)->handle($submitted['access_token'], '2001-01-01');
    $template = icatPrintTemplate();
    $context = (new IcatApplicationFormContext)->forAttempt($attempt->fresh(), $template);
    expect($context['email_typography']['shs_school_name']['font_pt'])->toBe(8.0)
        ->and($context['email_typography']['shs_school_address']['font_pt'])->toBeLessThan(8.0);

    $response = $this->actingAs($applicant)->postJson(route('document-printing.render'), icatPrintRequestPayload($template, $attempt))->assertAccepted();
    $job = PrintJob::query()->findOrFail($response->json('job_id'));
    (new PrepareDocumentPrintJob($job))->handle();
    $job->refresh();
    expect($job->status)->toBe(PrintJob::STATUS_READY);
    $pdf = app(SensitiveAssetStore::class)->read((string) $job->file_path, (string) $job->file_checksum);
    $path = tempnam(sys_get_temp_dir(), 'icat-school-');
    if ($path === false) {
        throw new RuntimeException('Unable to create temporary synthetic ICAT PDF.');
    }
    try {
        file_put_contents($path, $pdf);
        $text = shell_exec('pdftotext -layout '.escapeshellarg($path).' - 2>/dev/null') ?? '';
        expect($text)->toContain($schoolName)->toContain($address);
    } finally {
        @unlink($path);
    }
});

test('transferee form retains a long school name and address at measured sizes', function (): void {
    seedE2Foundation();
    Storage::fake('sensitive');
    $submitted = submitSyntheticApplicant('transfer-school@x.test', 'Transfer School');
    $attempt = $submitted['attempt'];
    $name = 'International School of Technology and Community';
    $address = 'School Road, Synthetic Town, Sample Province';
    $attempt->forceFill([
        'applicant_type' => 'transferee',
        'last_school_enrolled' => $name,
        'prior_school_address' => $address,
    ])->save();
    $applicant = app(AuthenticateApplicantWithAccessKey::class)->handle($submitted['access_token'], '2001-01-01');
    $template = icatPrintTemplate();
    $context = (new IcatApplicationFormContext)->forAttempt($attempt->fresh(), $template);
    expect($context['email_typography']['prior_school_name']['font_pt'])->toBeLessThan(8.0)
        ->and($context['email_typography']['prior_school_address']['font_pt'])->toBeLessThan(8.0);

    $response = $this->actingAs($applicant)->postJson(route('document-printing.render'), icatPrintRequestPayload($template, $attempt))->assertAccepted();
    $job = PrintJob::query()->findOrFail($response->json('job_id'));
    (new PrepareDocumentPrintJob($job))->handle();
    $job->refresh();
    expect($job->status)->toBe(PrintJob::STATUS_READY);
    $pdf = app(SensitiveAssetStore::class)->read((string) $job->file_path, (string) $job->file_checksum);
    $path = tempnam(sys_get_temp_dir(), 'icat-transfer-school-');
    if ($path === false) {
        throw new RuntimeException('Unable to create temporary synthetic ICAT PDF.');
    }
    try {
        file_put_contents($path, $pdf);
        $text = shell_exec('pdftotext -layout '.escapeshellarg($path).' - 2>/dev/null') ?? '';
        expect($text)->toContain($name)->toContain($address);
    } finally {
        @unlink($path);
    }
});

test('applicant permit requests require a complete current published assignment but Registrar printing remains available', function (): void {
    seedE2Foundation();
    $registrar = icatPrintRegistrar();
    $combined = icatPrintTemplate();
    $permit = ReportTemplate::query()
        ->where('surface_key', 'icat_application_form')
        ->where('document_checksum', IcatApplicationFormContext::PERMIT_TEMPLATE_CHECKSUM)
        ->firstOrFail();
    $pending = submitSyntheticApplicant('permit-pending@x.test', 'Pending Permit');
    $pendingApplicant = app(AuthenticateApplicantWithAccessKey::class)->handle($pending['access_token'], '2001-01-01');

    Queue::fake();
    $this->actingAs($pendingApplicant)
        ->postJson(route('document-printing.render'), icatPrintRequestPayload($permit, $pending['attempt']))
        ->assertUnprocessable();
    $this->assertDatabaseCount('print_jobs', 0);

    actingAsAdmissionSupportStaff($this, $registrar)
        ->postJson(route('document-printing.render'), icatPrintRequestPayload($permit, $pending['attempt']))
        ->assertAccepted()
        ->assertJsonPath('status', 'queued');

    $accepted = submitSyntheticApplicant('permit-accepted@x.test', 'Accepted Permit');
    $attempt = $accepted['attempt'];
    app(AcceptAdmissionAttempt::class)->handle($attempt, $registrar, (int) $attempt->version);
    $room = Room::query()->where('code', 'ITBR-104')->firstOrFail();
    $startsAt = now()->addDays(3)->setTime(8, 0);
    $session = ExamSession::query()->create([
        'academic_cycle_id' => $attempt->academic_cycle_id,
        'room_id' => $room->id,
        'code' => 'ICAT-PERMIT-'.Str::lower(Str::random(8)),
        'status' => ExamSession::STATUS_PUBLISHED,
        'starts_at' => $startsAt,
        'effective_end_at' => $startsAt->copy()->addHours(3),
        'published_at' => now(),
        'version' => 1,
    ]);
    $assignment = ExamAssignment::query()->create([
        'exam_session_id' => $session->id,
        'admission_attempt_id' => $attempt->id,
        'status' => ExamAssignment::STATUS_ASSIGNED,
        'source' => ExamAssignment::SOURCE_STAFF_ASSIGNED,
    ]);
    $acceptedApplicant = app(AuthenticateApplicantWithAccessKey::class)->handle($accepted['access_token'], '2001-01-01');
    Storage::fake('sensitive');
    $validPermitResponse = $this->actingAs($acceptedApplicant)
        ->postJson(route('document-printing.render'), icatPrintRequestPayload($permit, $attempt))
        ->assertAccepted()
        ->assertJsonPath('status', 'queued');
    $permitJob = PrintJob::query()->findOrFail($validPermitResponse->json('job_id'));
    $permitBytes = "%PDF-1.7\nApplicant standalone permit freshness fixture\n%%EOF";
    $assetStore = app(SensitiveAssetStore::class);
    $permitPath = $assetStore->store($permitBytes, 'print-jobs/permit-freshness.pdf');
    $permitJob->forceFill([
        'status' => PrintJob::STATUS_READY,
        'file_path' => $permitPath,
        'file_checksum' => $assetStore->hmac($permitBytes),
        'completed_at' => now(),
    ])->save();

    $session->update(['published_at' => null]);
    $this->actingAs($acceptedApplicant)
        ->postJson(route('document-printing.render'), icatPrintRequestPayload($permit, $attempt))
        ->assertUnprocessable();
    $statusResponse = $this->actingAs($acceptedApplicant)
        ->get(route('document-printing.jobs.status', $validPermitResponse->json('job_id')));
    $downloadResponse = $this->actingAs($acceptedApplicant)
        ->get(route('document-printing.jobs.download', $permitJob));
    expect($statusResponse->status())->toBeIn([409, 422])
        ->and($downloadResponse->status())->toBeIn([409, 422]);
    $session->update(['published_at' => now()]);
    $session->update(['status' => ExamSession::STATUS_CANCELLED]);
    $this->actingAs($acceptedApplicant)
        ->postJson(route('document-printing.render'), icatPrintRequestPayload($permit, $attempt))
        ->assertUnprocessable();
    $session->update([
        'status' => ExamSession::STATUS_PUBLISHED,
        'published_at' => now(),
    ]);
    $assignment->update(['status' => ExamAssignment::STATUS_REMOVED]);
    $this->actingAs($acceptedApplicant)
        ->postJson(route('document-printing.render'), icatPrintRequestPayload($permit, $attempt))
        ->assertUnprocessable();

    expect(IcatApplicationFormContext::isEligibleCurrentTemplate($combined))->toBeTrue();
    $this->assertDatabaseCount('print_jobs', 2);
});

test('applicant permit is rejected when its schedule is withdrawn before the queued context snapshot', function (): void {
    seedE2Foundation();
    $registrar = icatPrintRegistrar();
    icatPrintTemplate();
    $permit = ReportTemplate::query()
        ->where('surface_key', 'icat_application_form')
        ->where('document_checksum', IcatApplicationFormContext::PERMIT_TEMPLATE_CHECKSUM)
        ->firstOrFail();
    $submitted = submitSyntheticApplicant('permit-race@x.test', 'Permit Race');
    $attempt = $submitted['attempt'];
    app(AcceptAdmissionAttempt::class)->handle($attempt, $registrar, (int) $attempt->version);
    $room = Room::query()->where('code', 'ITBR-104')->firstOrFail();
    $startsAt = now()->addDays(3)->setTime(8, 0);
    $session = ExamSession::query()->create([
        'academic_cycle_id' => $attempt->academic_cycle_id,
        'room_id' => $room->id,
        'code' => 'ICAT-PERMIT-RACE-'.Str::lower(Str::random(8)),
        'status' => ExamSession::STATUS_PUBLISHED,
        'starts_at' => $startsAt,
        'effective_end_at' => $startsAt->copy()->addHours(3),
        'published_at' => now(),
        'version' => 1,
    ]);
    ExamAssignment::query()->create([
        'exam_session_id' => $session->id,
        'admission_attempt_id' => $attempt->id,
        'status' => ExamAssignment::STATUS_ASSIGNED,
        'source' => ExamAssignment::SOURCE_STAFF_ASSIGNED,
    ]);
    $applicant = app(AuthenticateApplicantWithAccessKey::class)->handle($submitted['access_token'], '2001-01-01');
    Queue::fake();
    $withdrawnDuringQueue = false;
    AdmissionAttempt::retrieved(static function (AdmissionAttempt $retrieved) use ($attempt, $session, &$withdrawnDuringQueue): void {
        if ((int) $retrieved->getKey() === (int) $attempt->getKey()
            && ! array_key_exists('status', $retrieved->getAttributes())) {
            ExamSession::query()->whereKey($session->getKey())->update(['status' => ExamSession::STATUS_CANCELLED]);
            $withdrawnDuringQueue = true;
        }
    });

    $this->actingAs($applicant)
        ->postJson(route('document-printing.render'), icatPrintRequestPayload($permit, $attempt))
        ->assertUnprocessable();

    expect($withdrawnDuringQueue)->toBeTrue();
    $this->assertDatabaseCount('print_jobs', 0);
});

test('published accepted applicant form delivery is rejected after assignment changes', function (): void {
    seedE2Foundation();
    Storage::fake('sensitive');
    $attempt = submitSyntheticApplicant('s@x.test', 'Stale S')['attempt'];
    $registrar = icatPrintRegistrar();
    $template = icatPrintTemplate();
    app(AcceptAdmissionAttempt::class)->handle($attempt, $registrar, (int) $attempt->version);
    $start = now('UTC')->addDays(3);
    $session = ExamSession::query()->create([
        'academic_cycle_id' => $attempt->academic_cycle_id,
        'room_id' => Room::query()->where('code', 'ITBR-104')->firstOrFail()->id,
        'code' => 'ICAT-STALE-DELIVERY-'.Str::lower(Str::random(8)),
        'status' => ExamSession::STATUS_PUBLISHED,
        'starts_at' => $start,
        'effective_end_at' => $start->copy()->addHours(3),
        'published_at' => now(),
        'version' => 1,
    ]);
    $assignment = ExamAssignment::query()->create([
        'exam_session_id' => $session->id,
        'admission_attempt_id' => $attempt->id,
        'status' => ExamAssignment::STATUS_ASSIGNED,
        'source' => ExamAssignment::SOURCE_STAFF_ASSIGNED,
    ]);
    Queue::fake();

    $response = actingAsAdmissionSupportStaff($this, $registrar)
        ->postJson(route('document-printing.render'), icatPrintRequestPayload($template, $attempt))
        ->assertAccepted();
    $job = PrintJob::query()->findOrFail($response->json('job_id'));
    $pdfBytes = "%PDF-1.7\nICAT stale-delivery guard fixture\n%%EOF";
    $assetStore = app(SensitiveAssetStore::class);
    $path = 'print-jobs/icat-stale-delivery.pdf';
    $assetStore->store($pdfBytes, $path);
    $job->forceFill([
        'status' => PrintJob::STATUS_READY,
        'file_path' => $path,
        'file_checksum' => $assetStore->hmac($pdfBytes),
        'completed_at' => now(),
    ])->save();

    $assignment->update(['status' => ExamAssignment::STATUS_CANCELLED]);

    actingAsAdmissionSupportStaff($this, $registrar)
        ->get(route('document-printing.jobs.download', $job))
        ->assertConflict();
});
test('ready ICAT delivery is rejected after its registered template changes', function (): void {
    seedE2Foundation();
    Storage::fake('sensitive');
    $attempt = submitSyntheticApplicant('t@x.test', 'Template T')['attempt'];
    $registrar = icatPrintRegistrar();
    $template = icatPrintTemplate();
    Queue::fake();

    $response = actingAsAdmissionSupportStaff($this, $registrar)
        ->postJson(route('document-printing.render'), icatPrintRequestPayload($template, $attempt))
        ->assertAccepted();
    $job = PrintJob::query()->findOrFail($response->json('job_id'));
    $bytes = "%PDF-1.7\nICAT template-fingerprint guard fixture\n%%EOF";
    $assetStore = app(SensitiveAssetStore::class);
    $path = 'print-jobs/icat-stale-template.pdf';
    $assetStore->store($bytes, $path);
    $job->forceFill([
        'status' => PrintJob::STATUS_READY,
        'file_path' => $path,
        'file_checksum' => $assetStore->hmac($bytes),
        'completed_at' => now(),
    ])->save();
    $template->forceFill(['document_checksum' => str_repeat('a', 64)])->save();

    actingAsAdmissionSupportStaff($this, $registrar)
        ->get(route('document-printing.jobs.download', $job))
        ->assertConflict();
});
test('withdrawing the active built-in combined form disables both current ICAT variants', function (): void {
    seedE2Foundation();
    $registrar = icatPrintRegistrar();
    $combined = icatPrintTemplate();
    $permit = ReportTemplate::query()
        ->where('surface_key', 'icat_application_form')
        ->where('document_checksum', IcatApplicationFormContext::PERMIT_TEMPLATE_CHECKSUM)
        ->firstOrFail();
    Queue::fake();

    expect(IcatApplicationFormContext::isEligibleCurrentTemplate($combined))->toBeTrue()
        ->and(IcatApplicationFormContext::isEligibleCurrentTemplate($permit))->toBeTrue();

    $combined->update(['is_active' => false]);

    expect(IcatApplicationFormContext::isEligibleCurrentTemplate($permit))->toBeFalse();

    actingAsAdmissionSupportStaff($this, $registrar)
        ->postJson(route('document-printing.render'), icatPrintRequestPayload($combined, submitSyntheticApplicant('withdrawn-combined@x.test', 'Withdrawn')['attempt']))
        ->assertUnprocessable();
    actingAsAdmissionSupportStaff($this, $registrar)
        ->postJson(route('document-printing.render'), icatPrintRequestPayload($permit, submitSyntheticApplicant('withdrawn-permit@x.test', 'Withdrawn Permit')['attempt']))
        ->assertUnprocessable();
});

test('Registrar counter view authority can render and privately download an ICAT form without report authority', function (): void {
    seedE2Foundation();
    Storage::fake('sensitive');
    $attempt = submitSyntheticApplicant('c@x.test', 'Counter C')['attempt'];
    $template = icatPrintTemplate();
    $counter = User::query()->where('email', 'registrar.support@nexiam.test')->firstOrFail();
    $counter->syncRoles([]);
    $counter->syncPermissions([CapabilityCatalog::REGISTRAR_APPLICATIONS_VIEW]);

    $response = actingAsAdmissionSupportStaff($this, $counter)
        ->postJson(route('document-printing.render'), icatPrintRequestPayload($template, $attempt))
        ->assertAccepted();
    $job = PrintJob::query()->findOrFail($response->json('job_id'));
    expect($job->status)->toBe(PrintJob::STATUS_READY);
    actingAsAdmissionSupportStaff($this, $counter)
        ->get(route('document-printing.jobs.download', $job))
        ->assertOk()
        ->assertHeader('Content-Type', 'application/pdf');
    expect($attempt->fresh()->status)->toBe(AdmissionAttempt::STATUS_PENDING)
        ->and($attempt->examAssignments()->count())->toBe(0);
});

test('seeding a corrected ICAT source adds a revision without replacing an existing active source', function (): void {
    seedE2Foundation();
    $oldBytes = 'Prior immutable ICAT source fixture';
    $oldPath = 'report-templates/icat-official/prior-alignment.docx';
    Storage::disk('local')->put($oldPath, $oldBytes);
    $old = ReportTemplate::query()->updateOrCreate([
        'surface_key' => 'icat_application_form',
        'name' => 'Official ICAT Form 1a / 1b (Combined)',
    ], [
        'mode' => ReportTemplate::MODE_DOCX,
        'source_kind' => ReportTemplate::SOURCE_DOCX,
        'document_checksum' => hash('sha256', $oldBytes),
        'document_path' => $oldPath,
        'is_active' => true,
    ]);

    (new ReportTemplateSeeder)->run();
    (new ReportTemplateSeeder)->run();

    $current = ReportTemplate::query()
        ->where('surface_key', 'icat_application_form')
        ->where('document_checksum', IcatApplicationFormContext::COMBINED_TEMPLATE_CHECKSUM)
        ->sole();
    expect($current->id)->not->toBe($old->id)
        ->and($current->is_active)->toBeFalse()
        ->and($old->fresh()->is_active)->toBeTrue()
        ->and($old->fresh()->document_checksum)->toBe(hash('sha256', $oldBytes))
        ->and($old->fresh()->document_path)->toBe($oldPath)
        ->and(Storage::disk('local')->get($oldPath))->toBe($oldBytes);
});
test('applicant can correct an overwide school address and retry the official form', function (): void {
    seedE2Foundation();
    Storage::fake('sensitive');
    $submitted = submitSyntheticApplicant('school-fit-retry@x.test', 'School Fit Retry');
    $attempt = $submitted['attempt'];
    $overwideAddress = str_repeat('W', 500);
    $attempt->update([
        'last_school_enrolled' => 'St. Augustine School',
        'shs_school_address' => $overwideAddress,
    ]);
    $applicant = app(AuthenticateApplicantWithAccessKey::class)->handle($submitted['access_token'], '2001-01-01');
    $template = icatPrintTemplate();
    Queue::fake();

    $this->actingAs($applicant)
        ->postJson(route('document-printing.render'), icatPrintRequestPayload($template, $attempt))
        ->assertUnprocessable()
        ->assertJsonValidationErrors(['document']);
    expect(PrintJob::query()->count())->toBe(0)
        ->and($attempt->fresh()->shs_school_address)->toBe($overwideAddress);

    $correctedAddress = 'St. Augustine School Road, Tagudin, Ilocos Sur';
    $attempt->update(['shs_school_address' => $correctedAddress]);
    $this->actingAs($applicant)
        ->postJson(route('document-printing.render'), icatPrintRequestPayload($template, $attempt))
        ->assertAccepted()
        ->assertJsonPath('status', 'queued');
    expect(PrintJob::query()->count())->toBe(1)
        ->and($attempt->fresh()->shs_school_address)->toBe($correctedAddress);
});
