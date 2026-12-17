<?php

use App\Admission\Actions\AuthenticateApplicantWithAccessKey;
use App\Models\Admission\AdmissionAttempt;
use App\Models\Examination\ExamAssignment;
use App\Models\Examination\ExamSession;
use App\Models\Foundation\Room;
use App\Models\Reports\ReportTemplate;
use App\Reports\Services\IcatApplicationFormContext;
use Database\Seeders\ReportTemplateSeeder;

it('offers a permit only for the owned accepted application with a current complete published assignment', function (): void {
    seedE2Foundation();
    (new ReportTemplateSeeder)->run();
    $fixture = submitSyntheticApplicant('unified-permit@example.test', 'Permit');
    $attempt = $fixture['attempt'];
    $attempt->update(['status' => AdmissionAttempt::STATUS_ACCEPTED]);
    $applicant = app(AuthenticateApplicantWithAccessKey::class)->handle($fixture['access_token'], '2001-01-01');
    $room = Room::query()->where('institution_id', $attempt->institution_id)->where('is_active', true)->firstOrFail();
    $published = [
        'status' => ExamSession::STATUS_PUBLISHED,
        'published_at' => now(),
        'starts_at' => now()->addDays(2)->setTime(8, 0),
        'effective_end_at' => now()->addDays(2)->setTime(10, 0),
        'room_id' => $room->id,
    ];
    $session = ExamSession::factory()->create([
        ...$published,
        'academic_cycle_id' => $attempt->academic_cycle_id,
    ]);
    $assignment = ExamAssignment::factory()->create([
        'exam_session_id' => $session->id,
        'admission_attempt_id' => $attempt->id,
    ]);
    $permit = ReportTemplate::query()->where('surface_key', IcatApplicationFormContext::SURFACE_KEY)
        ->where('document_checksum', IcatApplicationFormContext::PERMIT_TEMPLATE_CHECKSUM)->firstOrFail();

    $this->actingAs($applicant)->get(route('applicant.schedule'))->assertOk()
        ->assertInertia(fn ($page) => $page->where('icat_form.attempt_id', $attempt->id)
            ->where('icat_form.combined_template_id', null)->where('icat_form.permit_template_id', $permit->id));

    foreach ([
        ['published_at' => null],
        ['status' => ExamSession::STATUS_DRAFT],
        ['status' => ExamSession::STATUS_CANCELLED],
        ['effective_end_at' => now()->addDays(2)->setTime(7, 0)],
    ] as $invalid) {
        $session->update(array_replace($published, $invalid));
        $this->actingAs($applicant)->get(route('applicant.schedule'))->assertOk()
            ->assertInertia(fn ($page) => $page->where('icat_form', null));
    }
    $session->update($published);
    $assignment->update(['status' => ExamAssignment::STATUS_REMOVED]);
    $this->actingAs($applicant)->get(route('applicant.schedule'))->assertOk()
        ->assertInertia(fn ($page) => $page->where('icat_form', null));
    $assignment->update(['status' => ExamAssignment::STATUS_ASSIGNED]);
    $attempt->update(['status' => AdmissionAttempt::STATUS_PENDING]);
    $this->actingAs($applicant)->get(route('applicant.schedule'))->assertOk()
        ->assertInertia(fn ($page) => $page->where('page_state', 'pending_acceptance')->where('icat_form', null));

    $other = submitSyntheticApplicant('unified-other-permit@example.test', 'Other');
    $other['attempt']->update(['status' => AdmissionAttempt::STATUS_ACCEPTED]);
    $otherApplicant = app(AuthenticateApplicantWithAccessKey::class)->handle($other['access_token'], '2001-01-01');
    $this->actingAs($otherApplicant)->get(route('applicant.schedule'))->assertOk()
        ->assertInertia(fn ($page) => $page->where('assignment', null)->where('icat_form', null));
});
