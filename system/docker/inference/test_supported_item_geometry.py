import cv2
import numpy as np

import item_localization as localization


def _page(seed=73):
    rng = np.random.default_rng(seed)
    image = np.full((480, 640), 255, dtype=np.uint8)
    for _ in range(300):
        x, y = rng.integers(25, 615), rng.integers(25, 455)
        color = int(rng.integers(0, 150))
        cv2.rectangle(image, (int(x), int(y)), (int(x + 3), int(y + 3)), color, -1)
    for index in range(12):
        cv2.putText(image, f"PRINT {index}", (35 + (index % 3) * 205, 60 + (index // 3) * 95),
                    cv2.FONT_HERSHEY_SIMPLEX, 0.55, 0, 1, cv2.LINE_AA)
    return image


def _items():
    options = []
    for code, (cx, cy) in zip("ABCD", ((260, 220), (290, 220), (320, 220), (350, 220))):
        options.append({"code": code, "region": {"x": (cx - 10) / 640, "y": (cy - 10) / 480,
                                                     "w": 20 / 640, "h": 20 / 480}})
    return [{"row_id": "Q20", "options": options}]


def _bank(image, observations=None, search_limits=None):
    parsed = localization._items(image, _items())
    return {"raster_sha256": localization._raster_hash(image),
            "prior_sha256": localization._prior_hash(parsed), "observations": observations or [],
            "search_limits_px": search_limits or {"Q20": 35.0}}


def _region_context():
    return {"region_manifest_sha256": "a" * 64}


def test_known_affine_uses_reference_print_features_and_independent_holdouts():
    reference = _page()
    transform = np.asarray([[1.0, 0.012, 5.0], [-0.008, 1.0, -4.0]], dtype=np.float32)
    capture = cv2.warpAffine(reference, transform, (640, 480), borderValue=255)
    region = {"region_id": "reviewed-column", "members": [{"row_id": "Q20"}],
              "polygon": [[0.1, 0.1], [0.9, 0.1], [0.9, 0.9], [0.1, 0.9]],
              "interpolation_domain": [[0.1, 0.1], [0.9, 0.1], [0.9, 0.9], [0.1, 0.9]]}
    report = localization.fit_supported_geometry(reference, capture, _items(), _bank(capture),
                                                 regions=[region], context=_region_context())
    regional_models = [model for model in report["models"] if model["region_id"] == "reviewed-column"]
    assert regional_models
    model = regional_models[0]
    assert model["model_type"] == "regional_affine.v1"
    assert model["fit_ids"] and model["unused_ids"]
    assert not set(model["fit_ids"]).intersection(model["unused_ids"])
    assert max(model["unused_residuals_px"]) <= 3
    predictions = [prediction for prediction in report["predictions"] if prediction["model_id"] == model["model_id"]]
    assert len(predictions) == 4
    assert all(prediction["observation_id"] is None for prediction in predictions)
    assert all(prediction["promoted_to_observation"] is False for prediction in predictions)
    assert all(len(prediction["mapped_rectangle_corners_capture_px"]) == 4 for prediction in predictions)
    assert all(len(prediction["full_sampling_footprints_capture_px"]) == 1 for prediction in predictions)



def test_spatial_matching_keeps_local_descriptor_when_exact_copy_is_far_outside_window():
    reference = _page(seed=91)
    transform = np.asarray([[1.0, 0.0, 5.0], [0.0, 1.0, -4.0]], dtype=np.float32)
    capture = cv2.warpAffine(reference, transform, (640, 480), borderValue=255)
    # Duplicate a textured reference patch at a distant capture location. Its exact
    # descriptor is a tempting global nearest match but is outside the frozen 35px gate.
    capture[330:410, 440:520] = reference[100:180, 100:180]
    report = localization.fit_supported_geometry(reference, capture, _items(), _bank(capture))
    associations = [feature for model in report["models"] for feature in model["automatic_features"]]
    local_associations = [
        feature for feature in associations
        if 95 <= feature["reference_px"][0] <= 195 and 95 <= feature["reference_px"][1] <= 195
        and np.linalg.norm(np.asarray(feature["capture_px"]) -
                           (np.asarray(feature["reference_px"]) + [5, -4])) <= 3
    ]
    assert local_associations
    assert all(np.linalg.norm(np.asarray(feature["capture_px"]) -
                              np.asarray(feature["reference_px"])) <= 35
               for feature in associations)


def test_refined_capture_landmarks_are_unique_across_fit_and_unused_roles():
    reference = _page(seed=107)
    capture = cv2.warpAffine(reference, np.asarray([[1.0, 0.01, 4], [-0.01, 1.0, -3]], dtype=np.float32),
                             (640, 480), borderValue=255)
    report = localization.fit_supported_geometry(reference, capture, _items(), _bank(capture))
    capture_features = {feature["feature_id"]: feature for feature in report["capture_features"]}
    for model in report["models"]:
        landmarks = model["automatic_features"]
        capture_ids = [feature["capture_feature_id"] for feature in landmarks]
        capture_points = [tuple(round(value, 1) for value in feature["capture_px"]) for feature in landmarks]
        assert len(capture_ids) == len(set(capture_ids))
        assert len(capture_points) == len(set(capture_points))
        assert not set(model["fit_ids"]).intersection(model["unused_ids"])
        assert set(capture_ids) <= set(capture_features)
        for feature in landmarks:
            returned = capture_features[feature["capture_feature_id"]]
            assert returned["point_px"] == feature["capture_px"]
            assert returned["parent_feature_id"]

def test_prediction_preserves_the_observation_banks_exact_row_bound():
    reference = _page()
    capture = cv2.warpAffine(reference, np.asarray([[1.0, 0, 5], [0, 1.0, 0]], dtype=np.float32),
                             (640, 480), borderValue=255)
    bank = _bank(capture, search_limits={"Q20": 3})
    report = localization.fit_supported_geometry(reference, capture, _items(), bank)
    assert all(prediction["original_frame_displacement_budget_px"] == 3
               for prediction in report["predictions"])


def test_region_does_not_predict_for_unlisted_row_inside_its_polygon():
    reference = _page()
    capture = cv2.warpAffine(reference, np.asarray([[1.0, 0, 5], [0, 1.0, 0]], dtype=np.float32),
                             (640, 480), borderValue=255)
    items = _items() + [{"row_id": "Q21", "options": [
        {"code": option["code"], "region": dict(option["region"], y=option["region"]["y"] + 0.08)}
        for option in _items()[0]["options"]]}]
    bank = {"raster_sha256": localization._raster_hash(capture),
            "prior_sha256": localization._prior_hash(localization._items(reference, items)),
            "observations": [], "search_limits_px": {"Q20": 35.0, "Q21": 35.0}}
    region = {"region_id": "reviewed-column", "members": [{"row_id": "Q20"}],
              "polygon": [[0.1, 0.1], [0.9, 0.1], [0.9, 0.9], [0.1, 0.9]],
              "interpolation_domain": [[0.1, 0.1], [0.9, 0.1], [0.9, 0.9], [0.1, 0.9]]}
    report = localization.fit_supported_geometry(reference, capture, items, bank,
                                                 regions=[region], context=_region_context())
    regional_ids = {model["model_id"] for model in report["models"]
                    if model["region_id"] == "reviewed-column"}
    assert regional_ids
    assert all(prediction["row_id"] == "Q20" for prediction in report["predictions"]
               if prediction["model_id"] in regional_ids)


def test_wrong_unused_feature_geometry_cannot_support_every_target():
    reference = _page()
    capture = reference.copy()
    capture[:, 320:] = 255 - capture[:, 320:]
    capture = cv2.warpAffine(capture, np.asarray([[1.0, 0.0, 7.0], [0.0, 1.0, -5.0]], dtype=np.float32),
                             (640, 480), borderValue=255)
    report = localization.fit_supported_geometry(reference, capture, _items(), _bank(capture))
    page_models = [model for model in report["models"] if model["region_id"] == "page"]
    fully_supported = [model for model in page_models
                       if len([prediction for prediction in report["predictions"]
                               if prediction["model_id"] == model["model_id"]]) == 4]
    assert not fully_supported
    assert any(reason["reason"] in {"full_footprint_or_budget_escape", "mapped_support_domain_outside_capture",
                                    "independent_unused_residual_rejected",
                                    "insufficient_distributed_fit_or_unused_features"}
               for reason in report["rejections"] + report["holds"])


def test_collinear_reference_fit_is_rejected_as_unidentifiable():
    source = np.asarray([[0.1, 0.2], [0.2, 0.2], [0.3, 0.2], [0.4, 0.2]])
    target = source * np.asarray([640, 480]) + np.asarray([3, -2])
    matrix, inliers, _ = localization._supported_affine(source, target)
    assert matrix is None
    assert inliers == []


def test_region_outside_target_domain_emits_no_regional_prediction():
    reference = _page()
    capture = cv2.warpAffine(reference, np.asarray([[1.0, 0, 4], [0, 1.0, -3]], dtype=np.float32),
                             (640, 480), borderValue=255)
    region = {"region_id": "remote", "members": [{"row_id": "Q20"}],
              "polygon": [[0.01, 0.01], [0.10, 0.01], [0.10, 0.10], [0.01, 0.10]],
              "interpolation_domain": [[0.01, 0.01], [0.10, 0.01], [0.10, 0.10], [0.01, 0.10]]}
    report = localization.fit_supported_geometry(reference, capture, _items(), _bank(capture),
                                                 regions=[region], context=_region_context())
    remote_model_ids = {model["model_id"] for model in report["models"] if model["region_id"] == "remote"}
    assert not any(prediction["model_id"] in remote_model_ids for prediction in report["predictions"])


def test_duplicate_capture_observation_ids_are_rejected():
    image = _page()
    bank = _bank(image, [{"observation_id": "same"}, {"observation_id": "same"}])
    report = localization.fit_supported_geometry(image, image, _items(), bank)
    assert report["status"] == "held"
    assert any(hold["reason"] == "duplicate_capture_observation_ids" for hold in report["holds"])
    assert not report["predictions"]


def test_original_displacement_budget_rejects_large_translation_for_full_footprint():
    reference = _page()
    capture = cv2.warpAffine(reference, np.asarray([[1.0, 0, 40], [0, 1.0, 0]], dtype=np.float32),
                             (640, 480), borderValue=255)
    report = localization.fit_supported_geometry(reference, capture, _items(), _bank(capture))
    assert not report["predictions"]
    assert report["resources"]["spatial_matches_rejected"] > 0
    assert all(rejection["reason"] == "outside_original_coarse_search_envelope"
               for rejection in report["resources"]["spatial_match_rejections"])


def test_predictions_never_promote_capture_circle_observations():
    image = _page()
    report = localization.fit_supported_geometry(image, image, _items(), _bank(image))
    assert all(prediction["observation_id"] is None for prediction in report["predictions"])
    assert all(prediction["promoted_to_observation"] is False for prediction in report["predictions"])
