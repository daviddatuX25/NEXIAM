<?php

use App\Admission\Support\AdmissionRequirementApplicabilityEvaluator;
use App\Admission\Support\RequirementApplicabilityResult;

test('track-only evaluation matches all track or specific applicant track', function () {
    $evaluator = new AdmissionRequirementApplicabilityEvaluator;

    // Universal track policy
    $result = $evaluator->evaluate(
        policyTrack: 'all',
        conditionMode: 'ALL',
        conditions: [],
        applicantTrack: 'freshman',
        declarations: []
    );
    expect($result->isApplicable())->toBeTrue()
        ->and($result->outcome)->toBe(RequirementApplicabilityResult::OUTCOME_APPLICABLE);

    // Matching specific track
    $result = $evaluator->evaluate(
        policyTrack: 'freshman',
        conditionMode: 'ALL',
        conditions: [],
        applicantTrack: 'freshman',
        declarations: []
    );
    expect($result->isApplicable())->toBeTrue();

    // Alias 'new' normalizes to 'freshman'
    $result = $evaluator->evaluate(
        policyTrack: 'freshman',
        conditionMode: 'ALL',
        conditions: [],
        applicantTrack: 'new',
        declarations: []
    );
    expect($result->isApplicable())->toBeTrue();

    // Mismatched track
    $result = $evaluator->evaluate(
        policyTrack: 'transferee',
        conditionMode: 'ALL',
        conditions: [],
        applicantTrack: 'freshman',
        declarations: []
    );
    expect($result->isApplicable())->toBeFalse()
        ->and($result->outcome)->toBe(RequirementApplicabilityResult::OUTCOME_NOT_APPLICABLE);

    // ALS track matching
    $result = $evaluator->evaluate(
        policyTrack: 'als',
        conditionMode: 'ALL',
        conditions: [],
        applicantTrack: 'als',
        declarations: []
    );
    expect($result->isApplicable())->toBeTrue();

    // Unresolved track
    $result = $evaluator->evaluate(
        policyTrack: 'freshman',
        conditionMode: 'ALL',
        conditions: [],
        applicantTrack: null,
        declarations: []
    );
    expect($result->isApplicable())->toBeFalse()
        ->and($result->isUnknown())->toBeTrue()
        ->and($result->outcome)->toBe(RequirementApplicabilityResult::OUTCOME_UNKNOWN);
});

test('ALL mode: all true conditions evaluate to applicable', function () {
    $evaluator = new AdmissionRequirementApplicabilityEvaluator;

    $conditions = [
        ['field_key' => 'indigenous_peoples_status', 'equals_value' => 'yes'],
        ['field_key' => 'pwd_status', 'equals_value' => 'yes'],
    ];

    $declarations = [
        'indigenous_peoples_status' => 'yes',
        'pwd_status' => 'yes',
    ];

    $result = $evaluator->evaluate('all', 'ALL', $conditions, 'freshman', $declarations);
    expect($result->isApplicable())->toBeTrue()
        ->and($result->referencedFacts)->toHaveKeys(['indigenous_peoples_status', 'pwd_status']);
});

test('ALL mode: any false condition dominates and evaluates to not applicable even with unknown', function () {
    $evaluator = new AdmissionRequirementApplicabilityEvaluator;

    $conditions = [
        ['field_key' => 'indigenous_peoples_status', 'equals_value' => 'yes'],
        ['field_key' => 'pwd_status', 'equals_value' => 'yes'],
    ];

    // One false, one unknown
    $declarations = [
        'indigenous_peoples_status' => 'no',
        'pwd_status' => 'prefer_not_to_disclose',
    ];

    $result = $evaluator->evaluate('all', 'ALL', $conditions, 'freshman', $declarations);
    expect($result->isApplicable())->toBeFalse()
        ->and($result->isUnknown())->toBeFalse()
        ->and($result->outcome)->toBe(RequirementApplicabilityResult::OUTCOME_NOT_APPLICABLE);
});

test('ALL mode: unknown without any false evaluates to unknown', function () {
    $evaluator = new AdmissionRequirementApplicabilityEvaluator;

    $conditions = [
        ['field_key' => 'indigenous_peoples_status', 'equals_value' => 'yes'],
        ['field_key' => 'pwd_status', 'equals_value' => 'yes'],
    ];

    // One true, one prefer_not_to_disclose
    $declarations = [
        'indigenous_peoples_status' => 'yes',
        'pwd_status' => 'prefer_not_to_disclose',
    ];

    $result = $evaluator->evaluate('all', 'ALL', $conditions, 'freshman', $declarations);
    expect($result->isApplicable())->toBeFalse()
        ->and($result->isUnknown())->toBeTrue()
        ->and($result->outcome)->toBe(RequirementApplicabilityResult::OUTCOME_UNKNOWN);

    // One true, one null (unanswered)
    $declarations2 = [
        'indigenous_peoples_status' => 'yes',
        'pwd_status' => null,
    ];

    $result2 = $evaluator->evaluate('all', 'ALL', $conditions, 'freshman', $declarations2);
    expect($result2->isUnknown())->toBeTrue();
});

test('ANY mode: any true condition dominates and evaluates to applicable even with unknown', function () {
    $evaluator = new AdmissionRequirementApplicabilityEvaluator;

    $conditions = [
        ['field_key' => 'solo_parent_status', 'equals_value' => 'yes'],
        ['field_key' => 'four_ps_status', 'equals_value' => 'yes'],
    ];

    // One true, one unknown
    $declarations = [
        'solo_parent_status' => 'yes',
        'four_ps_status' => 'prefer_not_to_disclose',
    ];

    $result = $evaluator->evaluate('all', 'ANY', $conditions, 'freshman', $declarations);
    expect($result->isApplicable())->toBeTrue()
        ->and($result->outcome)->toBe(RequirementApplicabilityResult::OUTCOME_APPLICABLE);
});

test('ANY mode: all false conditions evaluate to not applicable', function () {
    $evaluator = new AdmissionRequirementApplicabilityEvaluator;

    $conditions = [
        ['field_key' => 'solo_parent_status', 'equals_value' => 'yes'],
        ['field_key' => 'four_ps_status', 'equals_value' => 'yes'],
    ];

    $declarations = [
        'solo_parent_status' => 'no',
        'four_ps_status' => 'no',
    ];

    $result = $evaluator->evaluate('all', 'ANY', $conditions, 'freshman', $declarations);
    expect($result->isApplicable())->toBeFalse()
        ->and($result->isUnknown())->toBeFalse()
        ->and($result->outcome)->toBe(RequirementApplicabilityResult::OUTCOME_NOT_APPLICABLE);
});

test('ANY mode: unknown with false and no true evaluates to unknown', function () {
    $evaluator = new AdmissionRequirementApplicabilityEvaluator;

    $conditions = [
        ['field_key' => 'solo_parent_status', 'equals_value' => 'yes'],
        ['field_key' => 'four_ps_status', 'equals_value' => 'yes'],
    ];

    $declarations = [
        'solo_parent_status' => 'no',
        'four_ps_status' => null,
    ];

    $result = $evaluator->evaluate('all', 'ANY', $conditions, 'freshman', $declarations);
    expect($result->isApplicable())->toBeFalse()
        ->and($result->isUnknown())->toBeTrue()
        ->and($result->outcome)->toBe(RequirementApplicabilityResult::OUTCOME_UNKNOWN);
});

test('track mismatch dominates condition evaluation and forces not applicable', function () {
    $evaluator = new AdmissionRequirementApplicabilityEvaluator;

    $conditions = [
        ['field_key' => 'indigenous_peoples_status', 'equals_value' => 'yes'],
    ];

    // Condition is true, but track is transferee while policy is freshman
    $declarations = [
        'indigenous_peoples_status' => 'yes',
    ];

    $result = $evaluator->evaluate('freshman', 'ALL', $conditions, 'transferee', $declarations);
    expect($result->isApplicable())->toBeFalse()
        ->and($result->outcome)->toBe(RequirementApplicabilityResult::OUTCOME_NOT_APPLICABLE);

    // Condition is unknown, but track mismatch still dominates to not applicable
    $declarations2 = [
        'indigenous_peoples_status' => 'prefer_not_to_disclose',
    ];

    $result2 = $evaluator->evaluate('freshman', 'ALL', $conditions, 'transferee', $declarations2);
    expect($result2->isApplicable())->toBeFalse()
        ->and($result2->outcome)->toBe(RequirementApplicabilityResult::OUTCOME_NOT_APPLICABLE);
});
