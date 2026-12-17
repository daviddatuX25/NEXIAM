import copy
import hashlib
import json
from unittest.mock import patch
import cv2
import numpy as np

from item_localization import POLICY, discover_observations, verify_and_assign


def _row(row_id="Q1", centers=((45, 60), (85, 60), (125, 60), (165, 60)), size=20):
    image_width, image_height = 210, 120
    options = []
    for index, (cx, cy) in enumerate(centers):
        options.append({"code": chr(ord("A") + index), "region": {
            "x": (cx - size / 2) / image_width, "y": (cy - size / 2) / image_height,
            "w": size / image_width, "h": size / image_height,
        }})
    return {"row_id": row_id, "native_label": row_id, "options": options}


def _circles(fill=False, faint=False):
    image = np.full((120, 210), 255, dtype=np.uint8)
    for index, center in enumerate(((45, 60), (85, 60), (125, 60), (165, 60))):
        shade = 95 if faint else 20
        thickness = 1 if faint else 2
        cv2.circle(image, center, 8, shade, thickness, lineType=cv2.LINE_AA)
        if fill and index == 2:
            cv2.circle(image, center, 5, 40, -1, lineType=cv2.LINE_AA)
    return image


def test_discovery_finds_empty_solid_and_faint_circle_boundaries_deterministically():
    for image in (_circles(), _circles(fill=True), _circles(faint=True)):
        row = _row()
        first = discover_observations(image, [row], 2.0)
        second = discover_observations(image, [row], 2.0)
        assert first["observations"] == second["observations"]
        assert first["raster_sha256"] == second["raster_sha256"]
        assert first["observations"]
        assert all(feature["kind"] == "circle_boundary" for feature in first["observations"])
        assert all(feature["pixel_support"]["bright_interior_required"] is False for feature in first["observations"])
        assert all(feature["observation_id"].startswith("obs-") for feature in first["observations"])


def test_caption_only_and_erased_circle_do_not_become_observations_or_guessed_centers():
    image = np.full((120, 210), 255, dtype=np.uint8)
    cv2.putText(image, "A  B  C  D", (34, 58), cv2.FONT_HERSHEY_SIMPLEX, 0.55, 0, 1, cv2.LINE_AA)
    row = _row()
    bank = discover_observations(image, [row], 2.0)
    result = verify_and_assign(image, [row], bank)
    assert all(option["outcome"] != "observed" for option in result["rows"][0]["options"])
    assert all(np.allclose(option["center_px"], [45.0 + 40.0 * index, 60.0], atol=1e-9, rtol=0) for index, option in enumerate(result["rows"][0]["options"]))


def test_untrusted_legacy_prediction_is_kept_as_inferred_without_observation_identity():
    image = np.full((120, 210), 255, dtype=np.uint8)
    row = _row()
    proposal = {"row_id": "Q1", "family": "local_refinement", "centers_px": [[46, 60], [86, 60], [126, 60], [166, 60]]}
    bank = discover_observations(image, [row], 2.0, proposals=[proposal])
    result = verify_and_assign(image, [row], bank)
    assert all(option["outcome"] == "inferred" for option in result["rows"][0]["options"])
    assert all(entry["observation_id"] is None for entry in bank["proposals"])
    assert all(certificate["support_feature_ids"] == [] for certificate in result["certificates"])
    assert all(certificate["localization_uncertainty_px"] is None for certificate in result["certificates"])


def test_ownership_collision_holds_both_options_independent_of_input_order():
    image = _circles()
    rows = [_row("Q1", ((45, 60),)), _row("Q2", ((45, 60),))]
    bank = discover_observations(image, rows, 2.0)
    forward = verify_and_assign(image, rows, bank)
    reverse = verify_and_assign(image, list(reversed(rows)), bank)
    indexed_forward = {row["row_id"]: row for row in forward["rows"]}
    indexed_reverse = {row["row_id"]: row for row in reverse["rows"]}
    assert indexed_forward == indexed_reverse
    assert all(indexed_forward[row_id]["options"][0]["outcome"] == "ambiguous" for row_id in ("Q1", "Q2"))
    assert all(indexed_forward[row_id]["review_required"] for row_id in ("Q1", "Q2"))


def test_option_order_and_review_hold_are_preserved_with_candidate_modes():
    image = _circles()
    row = _row()
    bank = discover_observations(image, [row], 2.0, context={"page_no": 1, "frame": "coarse-map"})
    result = verify_and_assign(image, [row], bank, context={"page_no": 1, "frame": "coarse-map"})
    assert [option["code"] for option in result["rows"][0]["options"]] == ["A", "B", "C", "D"]
    assert [certificate["option_order"] for certificate in result["certificates"]] == [0, 1, 2, 3]
    assert all(certificate["page_no"] == 1 for certificate in result["certificates"])
    assert all(certificate["review_hold"] == (certificate["outcome"] != "observed") for certificate in result["certificates"])


def test_certificate_binds_raster_prior_final_footprints_and_explicit_unknowns():
    image = _circles()
    row = _row()
    bank = discover_observations(image, [row], 2.0)
    result = verify_and_assign(image, [row], bank)
    certificate = result["certificates"][0]
    assert certificate["raster_sha256"] == bank["raster_sha256"]
    assert certificate["original_coarse_center_px"] == [45.0, 60.0]
    assert certificate["sampling_footprint_px"] != ["unknown"] * 4
    assert certificate["physical_evidence_footprint_px"] != ["unknown"] * 4
    assert certificate["source_sha256"] == "unknown"
    assert certificate["uncertainty_px"] != ["unknown", "unknown"]
    assert result["policy"]["calibration"].startswith("NOT supplier-calibrated")
    assert result["resources"]["ownership_collisions"] >= 0


def test_raster_identity_mismatch_cannot_yield_observed_outcome():
    image = _circles()
    row = _row()
    bank = discover_observations(image, [row], 2.0)
    changed = image.copy()
    changed[0, 0] = 0
    result = verify_and_assign(changed, [row], bank)
    assert all(certificate["outcome"] != "observed" for certificate in result["certificates"])
    assert all(certificate["review_hold"] for certificate in result["certificates"])


def test_two_choice_without_three_anchor_prerequisite_and_equal_modes_are_held():
    image = _circles()
    row = _row("Q-two", ((45, 60), (85, 60)))
    bank = discover_observations(image, [row], 2.0)
    result = verify_and_assign(image, [row], bank)
    assert [option["code"] for option in result["rows"][0]["options"]] == ["A", "B"]
    assert all(option["outcome"] == "observed" for option in result["rows"][0]["options"])
    for option, center in zip(result["rows"][0]["options"], ((45, 60), (85, 60))):
        assert np.hypot(*(np.asarray(option["center_px"]) - center)) <= 1.0

    one = _row("Q-one", ((45, 60),))
    double = np.full((120, 210), 255, dtype=np.uint8)
    cv2.circle(double, (36, 60), 8, 20, 2, lineType=cv2.LINE_AA)
    cv2.circle(double, (54, 60), 8, 20, 2, lineType=cv2.LINE_AA)
    bank = discover_observations(double, [one], 2.0)
    held = verify_and_assign(double, [one], bank)
    assert held["rows"][0]["options"][0]["outcome"] == "ambiguous"
    assert len(held["certificates"][0]["competing_modes"]) >= 2


def test_budget_exhaustion_holds_all_options_and_is_reported():
    image = _circles()
    row = _row("Q-budget", ((45, 60), (85, 60)))
    with patch.dict(POLICY, {"candidate_cap": 1}):
        bank = discover_observations(image, [row], 2.0)
        result = verify_and_assign(image, [row], bank)
    assert bank["resources"]["budget_exhausted"] is True
    assert bank["resources"]["candidates_examined"] <= 1
    assert all(option["outcome"] != "observed" for option in result["rows"][0]["options"])



def test_distinct_proposal_modes_are_ambiguous_and_keep_original_center():
    image = np.full((120, 210), 255, dtype=np.uint8)
    row = _row("Q-proposals", ((45, 60),))
    proposals = [
        {"row_id": "Q-proposals", "family": "coarse", "centers_px": [[46, 60]]},
        {"row_id": "Q-proposals", "family": "partial", "centers_px": [[50, 60]]},
    ]
    bank = discover_observations(image, [row], 2.0, proposals=proposals)
    result = verify_and_assign(image, [row], bank)
    option = result["rows"][0]["options"][0]
    assert option["outcome"] == "ambiguous"
    assert option["center_px"] == [45.0, 60.0]
    assert len(result["certificates"][0]["proposal_alternatives"]) == 2

def test_observation_and_certificate_records_are_strict_json_including_unknowns():
    image = _circles()
    row = _row("Q-json")
    bank = discover_observations(image, [row], 2.0,
                                 context={"frame": {"name": "coarse", "selected_mapping": "unknown"}})
    result = verify_and_assign(image, [row], bank)
    json.dumps(bank, allow_nan=False)
    json.dumps(result, allow_nan=False)


def test_late_verifier_rejects_forged_circle_metadata_on_white_pixels():
    row = _row()
    bank = discover_observations(_circles(), [row], 2.0)
    assert bank["observations"]
    white = np.full((120, 210), 255, dtype=np.uint8)
    white_bank = discover_observations(white, [row], 2.0)
    forged = copy.deepcopy(bank)
    forged["raster_sha256"] = white_bank["raster_sha256"]
    for feature in forged["observations"]:
        x, y = feature["center_px"]
        identity = f'{round(x)}:{round(y)}:{round(feature["radius_px"] * 4)}'
        feature["raster_sha256"] = white_bank["raster_sha256"]
        feature["observation_id"] = "obs-" + hashlib.sha256(
            (white_bank["raster_sha256"] + ":circle:" + identity).encode(),
        ).hexdigest()[:24]
    result = verify_and_assign(white, [row], forged)
    assert all(certificate["outcome"] != "observed" for certificate in result["certificates"])
    assert all(certificate["support_feature_ids"] == [] for certificate in result["certificates"])


def test_bank_cannot_be_reused_for_another_page_or_map_identity():
    row, image = _row(), _circles()
    context = {"bindings": {"page_no": 1, "mapping_sha256": "a" * 64}}
    bank = discover_observations(image, [row], 2.0, context=context)
    wrong = {"bindings": {"page_no": 2, "mapping_sha256": "b" * 64}}
    result = verify_and_assign(image, [row], bank, context=wrong)
    assert all(certificate["outcome"] != "observed" for certificate in result["certificates"])
    assert all(certificate["support_feature_ids"] == [] for certificate in result["certificates"])


def test_original_source_bounds_include_complete_sampling_and_evidence_footprints():
    row, image = _row(), _circles()
    context = {"selected_mapping": {
        "aligned_to_source": [[1, 0, -30], [0, 1, 0], [0, 0, 1]],
        "source_dimensions": [210, 120],
    }}
    bank = discover_observations(image, [row], 2.0, context=context)
    result = verify_and_assign(image, [row], bank, context=context)
    assert result["certificates"][0]["outcome"] != "observed"
    assert result["rows"][0]["review_required"] is True


def test_frozen_bank_cannot_be_reused_after_original_item_priors_change():
    row, image = _row(), _circles()
    bank = discover_observations(image, [row], 2.0)
    changed = copy.deepcopy(row)
    changed["options"][0]["region"]["x"] += 1 / image.shape[1]
    result = verify_and_assign(image, [changed], bank)
    assert all(certificate["outcome"] != "observed" for certificate in result["certificates"])
    assert all(certificate["support_feature_ids"] == [] for certificate in result["certificates"])


def _safety_pair_image(left, right):
    image = np.full((120, 210), 255, dtype=np.uint8)
    for x in (left, right):
        cv2.circle(image, (x, 60), 8, 20, 2, lineType=cv2.LINE_AA)
    return image


def _assert_safe_pair_selected(prior, circles, safe_x, rejected_x, context=None):
    image = _safety_pair_image(*circles)
    rows = [_row("Q-safety", ((prior, 60),))]
    original = copy.deepcopy(rows)
    bank = discover_observations(image, rows, 2.0, context=context)
    original_bank = copy.deepcopy(bank)
    forward = verify_and_assign(image, rows, bank, context=context)
    reversed_bank = copy.deepcopy(bank)
    reversed_bank["observations"].reverse()
    reverse = verify_and_assign(image, rows, reversed_bank, context=context)
    assert forward["rows"] == reverse["rows"]
    assert forward["certificates"] == reverse["certificates"]
    assert rows == original
    assert bank == original_bank
    certificate = forward["certificates"][0]
    assert certificate["outcome"] == "observed"
    assert certificate["review_hold"] is False
    assert np.allclose(certificate["final_center_px"], [safe_x, 60], atol=1.0, rtol=0)
    assert certificate["original_coarse_center_px"] == [float(prior), 60.0]
    assert certificate["uncertainty_adjusted_displacement_px"] <= bank["search_limits_px"]["Q-safety"]
    rejected = [entry for entry in certificate["candidate_safety_rejections"]
                if np.linalg.norm(np.asarray(entry["center_px"]) - [rejected_x, 60]) <= 1.0]
    assert rejected
    assert all(entry["observation_id"] not in certificate["support_feature_ids"] for entry in rejected)
    records = {entry["observation_id"]: entry for entry in forward["observations"]}
    assert all(records[entry["observation_id"]]["late_pixel_recheck"] == "supported" for entry in rejected)
    assert all(entry["observation_id"] in {feature["observation_id"] for feature in bank["observations"]}
               for entry in rejected)
    return certificate, rejected


def test_uncertainty_unsafe_mode_cannot_block_safe_physical_body():
    certificate, rejected = _assert_safe_pair_selected(45, (38, 57), 38, 57)
    assert all(entry["reason"] == "coarse_displacement_or_footprint_out_of_bounds" for entry in rejected)
    assert all(np.linalg.norm(np.asarray(entry["center_px"]) - [45, 60])
               + entry["uncertainty_bound_px"] > 13 for entry in rejected)
    assert certificate["competitor_feature_ids"] == []


def test_classifier_halo_unsafe_mode_cannot_block_safe_physical_body():
    _, rejected = _assert_safe_pair_selected(26, (17, 36), 36, 17)
    assert all(entry["reason"] == "coarse_displacement_or_footprint_out_of_bounds" for entry in rejected)
    assert all(entry["candidate_sampling_footprint_px"][0] < 0 for entry in rejected)


def test_inverse_source_footprint_unsafe_mode_cannot_block_safe_physical_body():
    context = {"selected_mapping": {
        "aligned_to_source": [[1, 0, -40], [0, 1, 0], [0, 0, 1]],
        "source_dimensions": [210, 120],
    }}
    certificate, rejected = _assert_safe_pair_selected(65, (55, 74), 74, 55, context)
    assert certificate["source_bounds_check"] == "within_source"
    assert all(entry["reason"] == "source_bounds_out_of_range" for entry in rejected)
    assert all(entry["source_bounds_check"] == "outside_source" for entry in rejected)


def test_candidate_safety_is_per_target_and_preserves_order_independent_ownership():
    image = _safety_pair_image(38, 57)
    rows = [_row("Q-left", ((45, 60),)), _row("Q-right", ((57, 60),))]
    original = copy.deepcopy(rows)
    bank = discover_observations(image, rows, 2.0)
    forward = verify_and_assign(image, rows, bank)
    reverse_bank = copy.deepcopy(bank)
    reverse_bank["observations"].reverse()
    reverse = verify_and_assign(image, list(reversed(rows)), reverse_bank)
    indexed = lambda result: {entry["row_id"]: entry for entry in result["certificates"]}
    assert indexed(forward) == indexed(reverse)
    assert rows == original
    left, right = indexed(forward)["Q-left"], indexed(forward)["Q-right"]
    assert left["outcome"] == right["outcome"] == "observed"
    assert np.allclose(left["final_center_px"], [38, 60], atol=1.0, rtol=0)
    assert np.allclose(right["final_center_px"], [57, 60], atol=1.0, rtol=0)
    rejected_ids = {entry["observation_id"] for entry in left["candidate_safety_rejections"]}
    assert rejected_ids.intersection(right["support_feature_ids"])
    assert forward["resources"]["ownership_collisions"] == 0


def test_bound_real_reference_models_cannot_revive_unsafe_modes_or_prune_safe_conflicts():
    from test_supported_item_geometry import _page

    context = {key: key + "-test-binding" for key in (
        "source_sha256", "reference_sha256", "template_version_id", "native_bundle_sha256",
        "mapping_sha256", "config_sha256", "worker_sha256",
    )}
    context.update({"page_no": 1, "frame": "coarse-raster"})
    cases = (
        ((288, 307), (295,), ("observed",)),
        ((286, 304), (295,), ("ambiguous",)),
        ((288, 307), (295, 307), ("observed", "observed")),
        ((295,), (295, 295), ("ambiguous", "ambiguous")),
    )
    for circle_xs, priors, expected in cases:
        image = _page()
        image[180:260, 250:350] = 255
        for x in circle_xs:
            cv2.circle(image, (x, 220), 8, 20, 2, lineType=cv2.LINE_AA)
        rows = [{"row_id": f"Q-model-{index}", "options": [{"code": "A", "region": {
            "x": (prior - 10) / 640, "y": 210 / 480, "w": 20 / 640, "h": 20 / 480,
        }}]} for index, prior in enumerate(priors)]
        bank = discover_observations(image, rows, 2.0, context=context)
        direct = verify_and_assign(image, rows, bank, context=context)
        conditioned = verify_and_assign(image, rows, bank, context=context, reference_image=image)
        report = conditioned["supported_geometry"]
        # Require an actual fitted, live bound model report, not a mock prediction bank.
        assert report["status"] == "proposals_held"
        assert report["models"] and report["predictions"]
        assert tuple(row["options"][0]["outcome"] for row in conditioned["rows"]) == expected
        assert direct["rows"] == conditioned["rows"]
        for baseline, candidate in zip(direct["certificates"], conditioned["certificates"]):
            for key in ("support_feature_ids", "candidate_feature_ids", "competitor_feature_ids",
                        "competing_modes", "alternative_ownership_conflicts", "candidate_safety_rejections"):
                assert baseline[key] == candidate[key]
        if len(priors) == 1 and expected == ("observed",):
            assert np.allclose(conditioned["certificates"][0]["final_center_px"], [288, 220], atol=1.0, rtol=0)
            assert conditioned["certificates"][0]["candidate_safety_rejections"]
