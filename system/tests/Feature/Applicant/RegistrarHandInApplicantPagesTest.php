<?php

declare(strict_types=1);

use App\Admission\Actions\AuthenticateApplicantWithAccessKey;
use App\Admission\Actions\VerifyAdmissionAttemptDocument;
use App\Admission\Queries\RegistrarHandInReminderQuery;
use App\Models\Admission\AdmissionAttemptDocumentVerification;
use App\Models\Admission\AdmissionAttemptRequirementSet;
use App\Models\Foundation\Institution;
use App\Models\User;

test('reminder uses only outstanding mandatory physical items and allows no destination', function (): void {
    seedE2Foundation();

    $checklist = [
        'status' => 'current',
        'source' => 'snapshot',
        'set' => ['is_current' => true],
        'items' => [
            ['label' => 'Form 138', 'item_kind' => 'document', 'is_mandatory' => true, 'latest_status' => 'not_checked'],
            ['label' => 'Transcript container', 'item_kind' => 'container', 'is_mandatory' => true, 'latest_status' => 'deficient'],
            ['label' => 'Verified certificate', 'item_kind' => 'document', 'is_mandatory' => true, 'latest_status' => 'verified'],
            ['label' => 'Optional copy', 'item_kind' => 'document', 'is_mandatory' => false, 'latest_status' => 'not_checked'],
            ['label' => 'Online task', 'item_kind' => 'other', 'is_mandatory' => true, 'latest_status' => 'not_checked'],
        ],
    ];

    $reminder = app(RegistrarHandInReminderQuery::class)->handle($checklist);

    expect($reminder['outstanding_items'])->toBe(['Form 138', 'Transcript container'])
        ->and($reminder['location'])->toBeNull()
        ->and($reminder['contact']['phone'])->toBe(Institution::current()->contact_number)
        ->and(app(RegistrarHandInReminderQuery::class)->handle([
            ...$checklist,
            'items' => [$checklist['items'][2]],
        ]))->toBeNull()
        ->and(app(RegistrarHandInReminderQuery::class)->handle([
            ...$checklist,
            'source' => 'catalog',
        ]))->toBeNull();
});

test('confirmation projects the session-bound current snapshot and exposes a nullable reminder prop', function (): void {
    seedE2Foundation();
    $submission = submitSyntheticApplicant('handin-confirmation@example.test', 'HandInConfirmation');
    $attempt = $submission['attempt'];

    $this->withSession([
        'reference_code' => $attempt->reference_code,
        'confirmation_attempt_id' => $attempt->getKey(),
        'confirmation_reference_code' => $attempt->reference_code,
    ])->get(route('apply.confirmation'))
        ->assertOk()
        ->assertInertia(fn ($page) => $page
            ->component('Admission/Confirmation')
            ->where('document_checklist.status', 'current')
            ->where('document_checklist.source', 'snapshot')
            ->has('document_checklist.items')
            ->has('registrar_hand_in_reminder.outstanding_items')
            ->where('registrar_hand_in_reminder.location', null));
});

test('confirmation reminder disappears when every current mandatory physical item is verified', function (): void {
    seedE2Foundation();
    $attempt = submitSyntheticApplicant('handin-verified@example.test', 'HandInVerified')['attempt'];
    $set = AdmissionAttemptRequirementSet::query()
        ->where('admission_attempt_id', $attempt->getKey())
        ->where('is_current', true)
        ->firstOrFail();
    $physicalItems = $set->items()
        ->whereIn('item_kind', ['document', 'container'])
        ->where('is_mandatory', true)
        ->get();
    expect($physicalItems)->not->toBeEmpty();

    $registrar = User::query()->where('email', 'registrar.clerk@nexiam.test')->firstOrFail();
    foreach ($physicalItems as $item) {
        $latestVerificationId = AdmissionAttemptDocumentVerification::query()
            ->where('admission_attempt_id', $attempt->getKey())
            ->where('requirement_item_id', $item->getKey())
            ->latest('id')
            ->value('id');
        $attempt = $attempt->fresh();
        app(VerifyAdmissionAttemptDocument::class)->handle(
            attempt: $attempt,
            requirementSetId: (int) $set->getKey(),
            requirementItemId: (int) $item->getKey(),
            expectedLatestVerificationId: $latestVerificationId === null ? null : (int) $latestVerificationId,
            status: AdmissionAttemptDocumentVerification::STATUS_VERIFIED,
            actor: $registrar,
            expectedVersion: (int) $attempt->version,
            applicantInstruction: null,
            internalRemarks: 'Private hand-in verification note.',
            idempotencyKey: 'handin-verified-'.$item->getKey(),
        );
    }

    $this->withSession([
        'reference_code' => $attempt->reference_code,
        'confirmation_attempt_id' => $attempt->getKey(),
        'confirmation_reference_code' => $attempt->reference_code,
    ])->get(route('apply.confirmation'))
        ->assertOk()
        ->assertDontSee('Private hand-in verification note.')
        ->assertInertia(fn ($page) => $page
            ->component('Admission/Confirmation')
            ->where('document_checklist.status', 'current')
            ->where('registrar_hand_in_reminder', null));
});

test('confirmation reminder is null when its session tuple is unavailable or mismatched', function (): void {
    seedE2Foundation();
    $first = submitSyntheticApplicant('handin-session-first@example.test', 'HandInFirst')['attempt'];
    $second = submitSyntheticApplicant('handin-session-second@example.test', 'HandInSecond')['attempt'];

    $this->withSession([
        'reference_code' => $first->reference_code,
        'confirmation_reference_code' => $first->reference_code,
    ])->get(route('apply.confirmation'))
        ->assertOk()
        ->assertInertia(fn ($page) => $page
            ->component('Admission/Confirmation')
            ->where('document_checklist', null)
            ->where('registrar_hand_in_reminder', null));

    $this->withSession([
        'confirmation_attempt_id' => $first->getKey(),
        'reference_code' => $second->reference_code,
        'confirmation_reference_code' => $second->reference_code,
    ])->get(route('apply.confirmation'))
        ->assertOk()
        ->assertInertia(fn ($page) => $page
            ->component('Admission/Confirmation')
            ->where('document_checklist', null)
            ->where('registrar_hand_in_reminder', null));
});

test('My Application exposes only the authenticated applicant reminder and no other applicant data', function (): void {
    seedE2Foundation();
    $owned = submitSyntheticApplicant('handin-owner@example.test', 'HandInOwner');
    $other = submitSyntheticApplicant('handin-private@example.test', 'HandInPrivate');
    $applicant = app(AuthenticateApplicantWithAccessKey::class)->handle(
        $owned['access_token'],
        '2001-01-01',
    );

    $this->actingAs($applicant)
        ->withSession(['auth.surface' => 'applicant'])
        ->get(route('applicant.application', $owned['attempt']))
        ->assertOk()
        ->assertInertia(function ($page): void {
            $page->component('Applicant/MyApplication')
                ->has('document_checklist.items')
                ->has('registrar_hand_in_reminder.outstanding_items');

            foreach ($page->toArray()['props']['document_checklist']['items'] as $item) {
                expect($item)->not->toHaveKey('internal_note')
                    ->and($item)->not->toHaveKey('internal_remarks')
                    ->and($item)->not->toHaveKey('history');
            }
        });

    $this->actingAs($applicant)
        ->withSession(['auth.surface' => 'applicant'])
        ->get(route('applicant.application', $other['attempt']))
        ->assertForbidden()
        ->assertDontSee($other['attempt']->reference_code)
        ->assertDontSee('handin-private@example.test')
        ->assertDontSee('HandInPrivate');
});
