from __future__ import annotations

import hashlib
import json
import math
import time
from typing import Any

import cv2
import numpy as np

MARK_INTERIOR_RADIUS_FRACTION = 0.27
MARK_PAPER_INNER_RADIUS_FRACTION = 0.68
MARK_PAPER_OUTER_RADIUS_FRACTION = 0.85


POLICY = {
    "schema": "nexiam.omr.item-localization.v1",
    "name": "private-experimental-circle-observation-v1",
    "calibration": "NOT supplier-calibrated; private software experiment only",
    "gradient_magnitude": "float64 hypot of exact integer-valued Sobel components",
    "physical_mode_clustering": "complete-link fitted-center identity, never transitive footprint overlap",
    "mark_sampling": {
        "interior_radius_fraction": MARK_INTERIOR_RADIUS_FRACTION,
        "paper_inner_radius_fraction": MARK_PAPER_INNER_RADIUS_FRACTION,
        "paper_outer_radius_fraction": MARK_PAPER_OUTER_RADIUS_FRACTION,
    },
    "search_formula": "round(max(2,min(12,search_radius_mm))*(width/210)); per row max(4,min(160,max(round(median diameter*.65),mm_search_px)))",
    "candidate_cap": 4096,
    "feature_cap": 8192,
    "hypothesis_cap": 512,
    "model_cap": 32,
    "iteration_cap": 100,
    "memory_cap_bytes": 536870912,
    "deadline_seconds": 10.0,
    "gradient_threshold": 0.12,
    "radial_alignment_threshold": 0.50,
    "supported_sector_count": 3,
    "sector_count": 8,
    "ambiguity_score_delta": 0.035,
    "feature_merge_px": 2.0,
    "ownership_candidate_cap": 64,
    "circle_fit_annulus_px": 2.5,
    "circle_fit_min_gradient": 61.2,
    "circle_fit_radial_alignment": 0.55,
    "circle_fit_min_points": 16,
    "circle_fit_min_condition_ratio": 0.08,
    "circle_fit_max_radial_mad_fraction": 0.18,
    "circle_fit_max_refinement_px": 8.0,
    "circle_fit_iterations": 8,
}


def _canonical(value: Any) -> bytes:
    return json.dumps(_json_safe(value), sort_keys=True, separators=(",", ":"), allow_nan=False).encode("utf-8")


def _image_gray(image: np.ndarray) -> np.ndarray:
    if not isinstance(image, np.ndarray) or image.dtype != np.uint8 or image.ndim not in (2, 3):
        raise ValueError("image must be uint8 grayscale or BGR")
    if image.ndim == 3:
        if image.shape[2] != 3:
            raise ValueError("BGR image must have three channels")
        return cv2.cvtColor(image, cv2.COLOR_BGR2GRAY)
    return image




def _json_safe(value: Any) -> Any:
    if isinstance(value, np.ndarray):
        return _json_safe(value.tolist())
    if isinstance(value, np.generic):
        return _json_safe(value.item())
    if isinstance(value, dict):
        return {str(key): _json_safe(item) for key, item in value.items()}
    if isinstance(value, (list, tuple)):
        return [_json_safe(item) for item in value]
    if isinstance(value, float) and not math.isfinite(value):
        return "unknown"
    if value is None or isinstance(value, (str, int, float, bool)):
        return value
    return str(value)


def _finite(value: Any) -> float:
    number = float(value)
    if not math.isfinite(number):
        raise ValueError("item geometry must be finite")
    return number


def _items(image: np.ndarray, items: list[dict]) -> list[dict]:
    height, width = image.shape[:2]
    rows = []
    seen = set()
    for item_index, item in enumerate(items):
        if not isinstance(item, dict):
            raise ValueError("item must be an object")
        row_id = item.get("row_id", item.get("native_label"))
        if not isinstance(row_id, str) or not row_id:
            raise ValueError("an exact row identity is required")
        if row_id in seen:
            raise ValueError("row identity must be unique")
        seen.add(row_id)
        options = item.get("options")
        if not isinstance(options, list) or not options:
            raise ValueError("each item must contain options")
        parsed = []
        codes = set()
        diameters = []
        for option_index, option in enumerate(options):
            code = option.get("code")
            if not isinstance(code, str) or not code or code in codes:
                raise ValueError("literal option codes must be present and unique within a row")
            codes.add(code)
            region = option.get("region")
            if not isinstance(region, dict):
                raise ValueError("option region rectangle is required")
            x, y, w, h = (_finite(region[key]) for key in ("x", "y", "w", "h"))
            if w <= 0 or h <= 0:
                raise ValueError("option rectangle dimensions must be positive")
            cx, cy = (x + w / 2) * width, (y + h / 2) * height
            diameter = min(w * width, h * height)
            diameters.append(diameter)
            parsed.append({"row_id": row_id, "item_index": item_index, "option_index": option_index,
                           "code": code, "center": (cx, cy), "diameter": diameter,
                           "rect": (x * width, y * height, w * width, h * height)})
        rows.append({"row_id": row_id, "item_index": item_index, "options": parsed,
                     "median_diameter": float(np.median(diameters))})
    return rows


def _prior_hash(rows: list[dict]) -> str:
    return hashlib.sha256(_canonical([
        {"row_id": row["row_id"], "options": [
            {"code": option["code"], "rectangle_px": option["rect"]}
            for option in row["options"]
        ]}
        for row in sorted(rows, key=lambda value: value["row_id"])
    ])).hexdigest()


def _raster_hash(image: np.ndarray) -> str:
    digest = hashlib.sha256()
    digest.update(str(image.dtype).encode())
    digest.update(_canonical(list(image.shape)))
    digest.update(memoryview(np.ascontiguousarray(image)).cast("B"))
    return digest.hexdigest()


def _observation_valid(feature: dict, raster_hash: str) -> bool:
    center = feature.get("center_px")
    try:
        x, y = float(center[0]), float(center[1])
        radius = float(feature.get("radius_px"))
        score = float(feature.get("score"))
        sectors = int(feature.get("supported_sectors"))
    except (TypeError, ValueError, IndexError, OverflowError):
        return False
    if (len(center) != 2 or not all(math.isfinite(value) for value in (x, y, radius, score))
            or radius <= 0 or score < POLICY["gradient_threshold"]
            or sectors < POLICY["supported_sector_count"] or feature.get("raster_sha256") != raster_hash):
        return False
    identity = f"{round(x)}:{round(y)}:{round(radius * 4)}"
    expected_id = "obs-" + hashlib.sha256((raster_hash + ":circle:" + identity).encode()).hexdigest()[:24]
    return feature.get("observation_id") == expected_id


def _context_value(context: dict | None, key: str) -> Any:
    if not isinstance(context, dict):
        return "unknown"
    value = context.get(key)
    if value is None and isinstance(context.get("bindings"), dict):
        value = context["bindings"].get(key)
    if value is None and key == "worker_sha256":
        worker_image = context.get("worker_image")
        if isinstance(worker_image, dict):
            value = worker_image.get("sha256", worker_image.get("digest"))
        elif isinstance(worker_image, str):
            value = worker_image
    if value is None and key == "selected_mapping_sha256" and isinstance(context.get("selected_mapping"), dict):
        value = hashlib.sha256(_canonical(context["selected_mapping"])).hexdigest()
    return "unknown" if value is None else value


def _row_search_limit(width: int, diameters: list[float], search_radius_mm: float) -> int:
    mm_search_px = round(max(2.0, min(12.0, float(search_radius_mm))) * (width / 210.0))
    return max(4, min(160, max(round(float(np.median(diameters)) * 0.65), mm_search_px)))

def _candidate_grid_step(width: int, height: int, center: tuple[float, float], diameter: float,
                         limit: int, total_options: int, candidate_cap: int | None = None) -> int:
    x0, x1 = max(0, int(math.floor(center[0] - limit))), min(width - 1, int(math.ceil(center[0] + limit)))
    y0, y1 = max(0, int(math.floor(center[1] - limit))), min(height - 1, int(math.ceil(center[1] + limit)))
    area = max(1, (x1 - x0 + 1) * (y1 - y0 + 1))
    per_option_budget = max(1, (candidate_cap or POLICY["candidate_cap"]) // max(1, total_options))
    return max(1, min(2, int(round(diameter / 12))),
               int(math.ceil(math.sqrt(area / per_option_budget))))


def _circle_score(x: int, y: int, radius: float, gx: np.ndarray, gy: np.ndarray,
                  magnitude: np.ndarray) -> tuple[float, int, float, float, float]:
    height, width = magnitude.shape
    angles = np.arange(64, dtype=np.float32) * (2.0 * np.pi / 64.0)
    ux, uy = np.cos(angles), np.sin(angles)
    samples, alignments = [], []
    for delta in (-1.0, 0.0, 1.0):
        sx = np.rint(x + (radius + delta) * ux).astype(np.int32)
        sy = np.rint(y + (radius + delta) * uy).astype(np.int32)
        valid = (sx >= 0) & (sx < width) & (sy >= 0) & (sy < height)
        mag = np.zeros(64, dtype=np.float32)
        radial = np.zeros(64, dtype=np.float32)
        mag[valid] = magnitude[sy[valid], sx[valid]]
        gxv, gyv = np.zeros(64, dtype=np.float32), np.zeros(64, dtype=np.float32)
        gxv[valid], gyv[valid] = gx[sy[valid], sx[valid]], gy[sy[valid], sx[valid]]
        radial[valid] = np.abs(gxv[valid] * ux[valid] + gyv[valid] * uy[valid]) / np.maximum(mag[valid], 1.0)
        samples.append(mag)
        alignments.append(radial)
    aligned_strength = np.stack([np.where(a >= POLICY["radial_alignment_threshold"], m, 0.0)
                                 for m, a in zip(samples, alignments)])


    strengths = aligned_strength.max(axis=0) / 1020.0
    sector_values = [float(np.mean(strengths[sector * 8:(sector + 1) * 8]))
                     for sector in range(POLICY["sector_count"])]
    supported = sum(value >= POLICY["gradient_threshold"] for value in sector_values)
    score = float(np.median(np.asarray(sector_values, dtype=np.float32)))
    supported_angles = strengths >= POLICY["gradient_threshold"]
    offsets = np.asarray((-1.0, 0.0, 1.0), dtype=np.float32)[aligned_strength.argmax(axis=0)]
    residual = float(np.std(offsets[supported_angles])) if np.any(supported_angles) else float("inf")
    residual_bound = float(np.max(np.abs(offsets[supported_angles]))) if np.any(supported_angles) else float("inf")
    return score, supported, float(np.mean(strengths)), residual, residual_bound


def _fit_circle_body(center_x: float, center_y: float, radius: float, gx: np.ndarray,
                     gy: np.ndarray, magnitude: np.ndarray) -> dict | None:
    height, width = magnitude.shape
    margin = radius + POLICY["circle_fit_annulus_px"] + 1.0
    left, right = max(0, int(math.floor(center_x - margin))), min(width, int(math.ceil(center_x + margin + 1)))
    top, bottom = max(0, int(math.floor(center_y - margin))), min(height, int(math.ceil(center_y + margin + 1)))
    if right <= left or bottom <= top:
        return None
    yy, xx = np.mgrid[top:bottom, left:right]
    dx, dy = xx.astype(np.float64) - center_x, yy.astype(np.float64) - center_y
    radial = np.hypot(dx, dy)
    roi_magnitude = magnitude[top:bottom, left:right].astype(np.float64)
    roi_gx = gx[top:bottom, left:right].astype(np.float64)
    roi_gy = gy[top:bottom, left:right].astype(np.float64)
    eligible = ((np.abs(radial - radius) <= POLICY["circle_fit_annulus_px"])
                & (roi_magnitude >= POLICY["circle_fit_min_gradient"])
                & (radial > 0))
    if not np.any(eligible):
        return None
    points = np.column_stack((xx[eligible], yy[eligible])).astype(np.float64)
    mag = roi_magnitude[eligible]
    nx, ny = roi_gx[eligible] / mag, roi_gy[eligible] / mag
    initial_radial = (dx[eligible] * nx + dy[eligible] * ny) / radial[eligible]
    radial_alignment = np.abs(initial_radial)
    selected = radial_alignment >= POLICY["circle_fit_radial_alignment"]
    if np.count_nonzero(selected) < POLICY["circle_fit_min_points"]:
        return None
    points, nx, ny, radial_alignment, mag = (
        value[selected] for value in (points, nx, ny, radial_alignment, mag)
    )
    tx, ty = -ny, nx
    base_weights = np.clip(mag / 1020.0, 0.05, 1.0) * radial_alignment
    weights = base_weights.copy()
    fitted_center = np.asarray((center_x, center_y), dtype=np.float64)
    condition_ratio = 0.0
    iterations = 0
    for iterations in range(1, POLICY["circle_fit_iterations"] + 1):
        a00 = float(np.sum(weights * tx * tx))
        a01 = float(np.sum(weights * tx * ty))
        a11 = float(np.sum(weights * ty * ty))
        matrix = np.asarray(((a00, a01), (a01, a11)), dtype=np.float64)
        eigenvalues = np.linalg.eigvalsh(matrix)
        condition_ratio = float(eigenvalues[0] / max(eigenvalues[-1], 1e-12))
        if condition_ratio < POLICY["circle_fit_min_condition_ratio"]:
            return None
        rhs = np.asarray((np.sum(weights * tx * (tx * points[:, 0] + ty * points[:, 1])),
                          np.sum(weights * ty * (tx * points[:, 0] + ty * points[:, 1]))))
        try:
            fitted_center = np.linalg.solve(matrix, rhs)
        except np.linalg.LinAlgError:
            return None
        if math.hypot(float(fitted_center[0] - center_x), float(fitted_center[1] - center_y)) > POLICY["circle_fit_max_refinement_px"]:
            return None
        normal_residuals = tx * (points[:, 0] - fitted_center[0]) + ty * (points[:, 1] - fitted_center[1])
        robust_scale = max(0.2, 1.4826 * float(np.median(np.abs(normal_residuals))))
        robust_weights = np.minimum(1.0, 1.5 * robust_scale / np.maximum(np.abs(normal_residuals), 1e-6))
        weights = base_weights * robust_weights

    distances = np.hypot(points[:, 0] - fitted_center[0], points[:, 1] - fitted_center[1])
    fitted_radius = float(np.median(distances))
    radial_mad = float(np.median(np.abs(distances - fitted_radius)))
    if radial_mad > max(0.75, fitted_radius * POLICY["circle_fit_max_radial_mad_fraction"]):
        return None
    angles = (np.arctan2(points[:, 1] - fitted_center[1], points[:, 0] - fitted_center[0]) + 2 * np.pi) % (2 * np.pi)
    sector_ids = np.minimum((angles * POLICY["sector_count"] / (2 * np.pi)).astype(np.int32),
                            POLICY["sector_count"] - 1)
    sector_support = sum(np.count_nonzero(sector_ids == sector) >= 2 for sector in range(POLICY["sector_count"]))
    if sector_support < POLICY["supported_sector_count"]:
        return None
    final_matrix = np.asarray(((np.sum(weights * tx * tx), np.sum(weights * tx * ty)),
                               (np.sum(weights * tx * ty), np.sum(weights * ty * ty))), dtype=np.float64)
    final_residuals = tx * (points[:, 0] - fitted_center[0]) + ty * (points[:, 1] - fitted_center[1])
    normal_fit_residual = float(np.median(np.abs(final_residuals)))
    sigma = max(0.25, 1.4826 * normal_fit_residual)
    try:
        covariance = np.linalg.inv(final_matrix) * sigma * sigma
        center_sigma = np.sqrt(np.maximum(np.diag(covariance), 0.0))
    except np.linalg.LinAlgError:
        return None
    axis_bound = 0.5 + 3.0 * float(np.max(center_sigma)) + radial_mad * 0.25
    return {"center_px": [float(fitted_center[0]), float(fitted_center[1])],
            "radius_px": fitted_radius, "edge_points": int(len(points)),
            "supported_sectors": sector_support, "condition_ratio": condition_ratio,
            "normal_fit_residual_px": normal_fit_residual, "radial_mad_px": radial_mad,
            "center_sigma_px": [float(center_sigma[0]), float(center_sigma[1])],
            "uncertainty_px": [axis_bound, axis_bound], "uncertainty_bound_px": math.sqrt(2.0) * axis_bound,
            "uncertainty_method": "normal-line least-squares covariance, robust residual, and pixel quantization; experimental and uncalibrated",
            "physical_evidence_footprint_px": [
                float(math.floor(center_x - margin)), float(math.floor(center_y - margin)),
                float(math.ceil(center_x + margin + 1)), float(math.ceil(center_y + margin + 1)),
            ],
            "fit_iterations": iterations}
def _source_footprint_check(context: dict | None, sampling: list[float],
                            evidence: list[float]) -> tuple[dict, bool]:
    selected = context.get("selected_mapping") if isinstance(context, dict) else None
    frame = context.get("frame") if isinstance(context, dict) else None
    if not isinstance(selected, dict):
        return {"status": "unknown_mapping", "source_footprints_px": "unknown"}, True
    matrix_value = selected.get("aligned_to_source")
    if matrix_value is None:
        forward = selected.get("source_to_aligned")
        try:
            matrix_value = np.linalg.inv(np.asarray(forward, dtype=np.float64).reshape(3, 3))
        except (TypeError, ValueError, np.linalg.LinAlgError):
            return {"status": "unknown_mapping", "source_footprints_px": "unknown"}, True
    try:
        matrix = np.asarray(matrix_value, dtype=np.float64).reshape(3, 3)
        dimensions = selected.get("source_dimensions")
        if dimensions is None and isinstance(frame, dict):
            dimensions = frame.get("source_dimensions")
        source_width, source_height = (float(value) for value in dimensions)
        if (not np.all(np.isfinite(matrix)) or not np.all(np.isfinite((source_width, source_height)))
                or source_width <= 0 or source_height <= 0):
            raise ValueError("invalid source mapping")
    except (TypeError, ValueError, OverflowError):
        return {"status": "unknown_mapping", "source_footprints_px": "unknown"}, True

    mapped = []
    for left, top, right, bottom in (sampling, evidence):
        points = np.asarray([[[left, top], [right, top], [right, bottom], [left, bottom]]], dtype=np.float32)
        transformed = cv2.perspectiveTransform(points, matrix.astype(np.float32))[0]
        mapped.append(transformed.astype(np.float64).tolist())
    finite = all(math.isfinite(value) for polygon in mapped for point in polygon for value in point)
    inside = finite and all(0 <= x <= source_width and 0 <= y <= source_height
                            for polygon in mapped for x, y in polygon)
    return {"status": "within_source" if inside else "outside_source",
            "source_footprints_px": mapped, "source_dimensions_px": [source_width, source_height]}, inside


def discover_observations(
    image: np.ndarray,
    items: list[dict],
    search_radius_mm: float = 5.0,
    *,
    context: dict | None = None,
    proposals: list[dict] | None = None,
) -> dict:
    """Build a deterministic pixel-derived observation bank and untrusted prediction bank."""
    search_radius_mm = _finite(search_radius_mm)
    started = time.monotonic()
    gray = _image_gray(image)
    height, width = gray.shape
    if width <= 0 or height <= 0:
        raise ValueError("image dimensions must be positive")
    parsed_rows = _items(gray, items)
    work_rows = sorted(parsed_rows, key=lambda value: value["row_id"])
    raster_hash = _raster_hash(image)
    estimated_peak_memory = int(image.nbytes + gray.nbytes + height * width * 20 + 128 * 1024 * 1024)
    memory_exhausted = estimated_peak_memory > POLICY["memory_cap_bytes"]
    gx = cv2.Sobel(gray, cv2.CV_32F, 1, 0, ksize=3) if not memory_exhausted else None
    gy = cv2.Sobel(gray, cv2.CV_32F, 0, 1, ksize=3) if not memory_exhausted else None
    magnitude = np.hypot(gx, gy, dtype=np.float64) if not memory_exhausted else None
    raw_features: list[dict] = []
    feature_evaluations = 0
    candidates_examined = 0
    exhausted = memory_exhausted
    rejected_hypotheses: list[dict] = []

    total_options = sum(len(row["options"]) for row in work_rows)
    target_windows = []
    all_diameters = [option["diameter"] for row in work_rows for option in row["options"]]
    for row in work_rows:
        row_limit = _row_search_limit(width, [option["diameter"] for option in row["options"]], search_radius_mm)
        for option in row["options"]:
            target_windows.append((option["center"], option["diameter"], row_limit))
    hough_candidates = []
    if target_windows and not exhausted:
        minimum_radius = max(2, int(math.floor(min(all_diameters) * 0.34)))
        maximum_radius = max(minimum_radius + 1, int(math.ceil(max(all_diameters) * 0.56)))
        try:
            circles = cv2.HoughCircles(gray, cv2.HOUGH_GRADIENT, dp=1.2,
                                       minDist=max(3.0, minimum_radius * 1.5),
                                       param1=100, param2=18,
                                       minRadius=minimum_radius, maxRadius=maximum_radius)
        except cv2.error:
            circles = None
        if circles is not None:
            for candidate in sorted(circles[0].tolist(), key=lambda value: (value[1], value[0], value[2])):
                cx, cy, radius = (float(value) for value in candidate)
                if any(math.hypot(cx - center[0], cy - center[1]) <= limit and
                       diameter * 0.34 <= radius <= diameter * 0.56
                       for center, diameter, limit in target_windows):
                    hough_candidates.append((cx, cy, radius))
        if len(hough_candidates) > POLICY["candidate_cap"] // 2:
            exhausted = True
            hough_candidates = hough_candidates[:POLICY["candidate_cap"] // 2]
    for hough_x, hough_y, hough_radius in hough_candidates:
        if time.monotonic() - started > POLICY["deadline_seconds"]:
            exhausted = True
            break
        candidates_examined += 1
        center_x, center_y = int(round(hough_x)), int(round(hough_y))
        score, sectors, mean_gradient, residual, residual_bound = _circle_score(
            center_x, center_y, hough_radius, gx, gy, magnitude)
        feature_evaluations += 1
        if sectors >= POLICY["supported_sector_count"] and score >= POLICY["gradient_threshold"]:
            grid_step = 2
            raw_features.append({"kind": "circle_boundary", "center_px": [float(center_x), float(center_y)],
                                 "radius_px": float(hough_radius), "score": round(score, 6),
                                 "mean_gradient": round(mean_gradient, 6), "supported_sectors": sectors,
                                 "sector_count": POLICY["sector_count"],
                                 "radial_gradient_offset_spread_px": round(residual, 6),
                                 "radial_gradient_offset_bound_px": round(residual_bound, 6),
                                 "candidate_grid_step_px": grid_step,
                                 "grid_quantization_sigma_px": round(grid_step / math.sqrt(12.0), 6),
                                 "uncertainty_px": [round(grid_step / 2 + residual_bound, 6)] * 2,
                                 "uncertainty_bound_px": round(math.sqrt(2) * (grid_step / 2 + residual_bound), 6),
                                 "uncertainty_method": "Hough-center quantization plus sampled radial-gradient offset bound; experimental and uncalibrated",
                                 "footprint_px": [center_x - hough_radius - 1, center_y - hough_radius - 1,
                                                  center_x + hough_radius + 1, center_y + hough_radius + 1],
                                 "pixel_support": {"radial_gradient_alignment": True,
                                                   "bright_interior_required": False,
                                                   "closed_contour_required": False},
                                 "raster_sha256": raster_hash})
        elif len(rejected_hypotheses) < POLICY["hypothesis_cap"]:
            hypothesis_identity = f"{center_x}:{center_y}:{round(hough_radius * 4)}"
            rejected_hypotheses.append({"hypothesis_id": "hyp-" + hashlib.sha256(
                (raster_hash + ":circle-hypothesis:" + hypothesis_identity).encode()).hexdigest()[:24],
                "kind": "circle_hypothesis", "center_px": [float(center_x), float(center_y)],
                "radius_px": hough_radius, "score": round(score, 6),
                "supported_sectors": sectors, "reason": "insufficient_circle_boundary_support",
                "raster_sha256": raster_hash})
    if time.monotonic() - started > POLICY["deadline_seconds"]:
        exhausted = True
    total_options = sum(len(row["options"]) for row in work_rows)
    for row in work_rows:
        if exhausted:
            break
        limit = _row_search_limit(width, [option["diameter"] for option in row["options"]], search_radius_mm)
        # Each literal option gets a bounded neighborhood; all detected features are globally deduplicated.
        for option in row["options"]:
            if candidates_examined >= POLICY["candidate_cap"] or time.monotonic() - started > POLICY["deadline_seconds"]:
                exhausted = True
                break
            ox, oy = option["center"]
            diameter = option["diameter"]
            if diameter < 4 or not all(math.isfinite(value) for value in (ox, oy, diameter)):
                continue
            min_radius = max(2.5, diameter * 0.34)
            max_radius = max(min_radius + 1.0, diameter * 0.56)
            radii = np.linspace(min_radius, max_radius, 4, dtype=np.float32)
            x0, x1 = max(0, int(math.floor(ox - limit))), min(width - 1, int(math.ceil(ox + limit)))
            y0, y1 = max(0, int(math.floor(oy - limit))), min(height - 1, int(math.ceil(oy + limit)))
            step = _candidate_grid_step(width, height, (ox, oy), diameter, limit, total_options,
                                        POLICY["candidate_cap"] // 2)
            for cy in range(y0, y1 + 1, step):
                for cx in range(x0, x1 + 1, step):
                    if candidates_examined >= POLICY["candidate_cap"] or time.monotonic() - started > POLICY["deadline_seconds"]:
                        exhausted = True
                        break
                    candidates_examined += 1
                    best_score, best_radius, best_sectors, mean_gradient = -1.0, 0.0, 0, 0.0
                    best_edge_residual = float("inf")
                    best_edge_bound = float("inf")
                    for radius in radii:
                        score, sectors, mean, edge_residual, edge_bound = _circle_score(cx, cy, float(radius), gx, gy, magnitude)
                        feature_evaluations += 1
                        if (score, sectors, -abs(float(radius) - diameter * 0.45)) > (best_score, best_sectors, -abs(best_radius - diameter * 0.45)):
                            best_score, best_radius, best_sectors, mean_gradient = score, float(radius), sectors, mean
                            best_edge_residual, best_edge_bound = edge_residual, edge_bound
                    if best_sectors < POLICY["supported_sector_count"] or best_score < POLICY["gradient_threshold"]:
                        if (best_score >= POLICY["gradient_threshold"] * 0.4 or best_sectors > 0) and len(rejected_hypotheses) < POLICY["hypothesis_cap"]:
                            hypothesis_identity = f"{cx}:{cy}:{round(best_radius * 4)}"
                            rejected_hypotheses.append({"hypothesis_id": "hyp-" + hashlib.sha256(
                                (raster_hash + ":circle-hypothesis:" + hypothesis_identity).encode()).hexdigest()[:24],
                                "kind": "circle_hypothesis", "center_px": [float(cx), float(cy)],
                                "radius_px": best_radius, "score": round(best_score, 6),
                                "supported_sectors": best_sectors, "reason": "insufficient_circle_boundary_support",
                                "raster_sha256": raster_hash})
                        continue
                    raw_features.append({"kind": "circle_boundary", "center_px": [float(cx), float(cy)],
                                         "radius_px": best_radius, "score": round(best_score, 6),
                                         "mean_gradient": round(mean_gradient, 6),
                                         "supported_sectors": best_sectors, "sector_count": POLICY["sector_count"],
                                         "radial_gradient_offset_spread_px": round(best_edge_residual, 6),
                                         "radial_gradient_offset_bound_px": round(best_edge_bound, 6),
                                         "candidate_grid_step_px": step,
                                         "grid_quantization_sigma_px": round(step / math.sqrt(12.0), 6),
                                         "uncertainty_px": [round(step / 2.0 + best_edge_bound, 6)] * 2,
                                         "uncertainty_bound_px": round(math.sqrt(2.0) * (step / 2.0 + best_edge_bound), 6),
                                         "uncertainty_method": "grid-cell half-diagonal plus sampled radial-gradient offset bound; experimental and uncalibrated",
                                         "footprint_px": [cx - best_radius - 1, cy - best_radius - 1,
                                                          cx + best_radius + 1, cy + best_radius + 1],
                                         "pixel_support": {"radial_gradient_alignment": True,
                                                           "bright_interior_required": False,
                                                           "closed_contour_required": False},
                                         "raster_sha256": raster_hash})
                    if len(raw_features) >= POLICY["feature_cap"]:
                        exhausted = True
                        break
                if exhausted:
                    break
            if exhausted:
                break
        if exhausted:
            break

    # Fit each candidate's actual gradient-normal field before assigning observation identity.
    observations: dict[str, dict] = {}
    spatial_buckets: dict[tuple[int, int], list[dict]] = {}
    cell_size = 24.0
    circle_fit_features = 0
    circle_fit_iterations = 0
    maximum_radius = max((float(feature["radius_px"]) for feature in raw_features), default=0.0)
    for candidate in sorted(raw_features, key=lambda value: (-value["score"], value["center_px"], value["radius_px"])):
        if time.monotonic() - started > POLICY["deadline_seconds"]:
            exhausted = True
            break
        candidate_x, candidate_y = candidate["center_px"]
        candidate_radius = float(candidate["radius_px"])
        fit = _fit_circle_body(candidate_x, candidate_y, candidate_radius, gx, gy, magnitude)
        circle_fit_features += 1
        circle_fit_iterations += int(fit.get("fit_iterations", 0)) if fit is not None else 0
        if fit is None:
            if len(rejected_hypotheses) < POLICY["hypothesis_cap"]:
                key = f"{round(candidate_x)}:{round(candidate_y)}:{round(candidate_radius * 4)}"
                rejected_hypotheses.append({"hypothesis_id": "hyp-" + hashlib.sha256(
                    (raster_hash + ":circle-fit-rejected:" + key).encode()).hexdigest()[:24],
                    "kind": "circle_hypothesis", "center_px": [candidate_x, candidate_y],
                    "radius_px": candidate_radius, "score": candidate["score"],
                    "reason": "normal_line_shape_fit_unstable_or_non_circular",
                    "raster_sha256": raster_hash})
            continue
        x, y = fit["center_px"]
        radius = fit["radius_px"]
        center_x, center_y = int(round(x)), int(round(y))
        score, sectors, mean_gradient, radial_spread, radial_bound = _circle_score(
            center_x, center_y, radius, gx, gy, magnitude)
        if sectors < POLICY["supported_sector_count"] or score < POLICY["gradient_threshold"]:
            continue
        merge_distance = max(POLICY["feature_merge_px"], min(8.0, radius * 0.65))
        cell_x, cell_y = int(x // cell_size), int(y // cell_size)
        reach = int(math.ceil((merge_distance + maximum_radius * 0.65) / cell_size))
        nearby = (prior for dx in range(-reach, reach + 1) for dy in range(-reach, reach + 1)
                  for prior in spatial_buckets.get((cell_x + dx, cell_y + dy), []))
        duplicate = any(math.hypot(x - prior["center_px"][0], y - prior["center_px"][1]) <= merge_distance
                        and abs(radius - prior["radius_px"]) <= 2.5 for prior in nearby)
        if duplicate:
            continue
        feature = dict(candidate)
        feature.update(fit)
        feature.update({"center_px": [x, y], "radius_px": radius, "score": round(score, 6),
                        "mean_gradient": round(mean_gradient, 6), "supported_sectors": sectors,
                        "radial_gradient_offset_spread_px": round(radial_spread, 6),
                        "radial_gradient_offset_bound_px": round(radial_bound, 6),
                        "late_pixel_recheck": "not_run",
                        "physical_shape_evidence": {"normal_line_fit": True,
                                                    "condition_ratio": fit["condition_ratio"],
                                                    "radial_mad_px": fit["radial_mad_px"],
                                                    "closed_contour_required": False,
                                                    "bright_interior_required": False}})
        identity = f"{round(x)}:{round(y)}:{round(radius * 4)}"
        feature["observation_id"] = "obs-" + hashlib.sha256(
            (raster_hash + ":circle:" + identity).encode()).hexdigest()[:24]
        observations[feature["observation_id"]] = feature
        spatial_buckets.setdefault((cell_x, cell_y), []).append(feature)
        if len(observations) >= POLICY["feature_cap"]:
            exhausted = True
            break

    proposal_records = []
    proposal_input = [proposal for proposal in (proposals or []) if isinstance(proposal, dict)]
    if len(proposal_input) > POLICY["candidate_cap"]:
        exhausted = True
        proposal_input = sorted(proposal_input, key=lambda proposal: _canonical(
            _json_safe([proposal.get("family"), proposal.get("row_id"), proposal.get("centers_px")])))[:POLICY["candidate_cap"]]
    ordered_proposals = sorted(
        proposal_input,
        key=lambda proposal: _canonical(_json_safe([proposal.get("family"), proposal.get("row_id"), proposal.get("centers_px")])),
    )
    for proposal_index, proposal in enumerate(ordered_proposals):
        if not isinstance(proposal, dict) or proposal.get("family") not in {"nominal", "coarse", "partial", "local_refinement"}:
            continue
        row_id = str(proposal.get("row_id", ""))
        row = next((candidate for candidate in parsed_rows if candidate["row_id"] == row_id), None)
        centers = proposal.get("centers_px")
        if row is None or not isinstance(centers, list):
            continue
        for option_index, center in enumerate(centers[:len(row["options"]) ]):
            if not isinstance(center, (list, tuple)) or len(center) != 2:
                continue
            try:
                x, y = float(center[0]), float(center[1])
            except (TypeError, ValueError):
                continue
            if math.isfinite(x) and math.isfinite(y):
                proposal_id = "pred-" + hashlib.sha256(_canonical([raster_hash, proposal_index, proposal.get("family"), row_id, option_index, x, y])).hexdigest()[:24]
                proposal_records.append({"prediction_id": proposal_id, "family": proposal["family"],
                                         "row_id": row_id, "option_code": row["options"][option_index]["code"],
                                         "center_px": [x, y], "observation_id": None})

    elapsed = time.monotonic() - started
    return _json_safe({"schema": "nexiam.omr.observation-bank.v1", "raster_sha256": raster_hash,
            "prior_sha256": _prior_hash(parsed_rows),
            "search_limits_px": {
                row["row_id"]: _row_search_limit(width, [option["diameter"] for option in row["options"]], search_radius_mm)
                for row in work_rows
            },
            "frame": {"source_sha256": _context_value(context, "source_sha256"),
                      "frame": _context_value(context, "frame"),
                      "selected_mapping_sha256": _context_value(context, "selected_mapping_sha256")},
            "context_identity": {key: _context_value(context, key) for key in
                                 ("source_sha256", "reference_sha256", "page_no", "template_version_id",
                                  "native_bundle_sha256", "mapping_sha256", "selected_mapping_sha256",
                                  "config_sha256", "worker_sha256", "frame")},
            "rejected_hypotheses": sorted(rejected_hypotheses, key=lambda value: value["hypothesis_id"]),
            "observations": sorted(observations.values(), key=lambda value: value["observation_id"]),
            "proposals": proposal_records, "search_radius_mm": float(search_radius_mm),
            "policy_sha256": hashlib.sha256(_canonical(POLICY)).hexdigest(),
            "resources": {"candidates_examined": candidates_examined, "features": len(observations),
                          "feature_evaluations": feature_evaluations, "hypotheses": len(rejected_hypotheses), "models": 0,
                          "circle_fit_features": circle_fit_features,
                          "circle_fit_iterations": circle_fit_iterations,
                          "iterations": 0, "peak_memory_bytes": "unknown",
                          "estimated_peak_memory_bytes": estimated_peak_memory,
                          "elapsed_seconds": round(elapsed, 6), "deadline_exhausted": elapsed > POLICY["deadline_seconds"],
                          "budget_exhausted": exhausted,
                          "budget_reason": ("memory_cap" if memory_exhausted else
                                            "deadline" if elapsed > POLICY["deadline_seconds"] else
                                            "candidate_or_feature_cap" if exhausted else None)}})


def _sampling_footprint(center: tuple[float, float], option: dict) -> list[float]:
    """Include the classifier's paper-background annulus and pixel rounding."""
    cx, cy = center
    radius = option["diameter"] * MARK_PAPER_OUTER_RADIUS_FRACTION + 1.0
    return [cx - radius, cy - radius, cx + radius, cy + radius]


def _candidate_safety(
    feature: dict, option: dict, prior: tuple[float, float], limit: int,
    width: int, height: int, *, context: dict | None, bank: dict,
    bank_valid: bool, raster_hash: str, verification_exhausted: bool,
) -> dict:
    """Apply the complete original-prior and footprint gates to one target/circle pair."""
    candidate_center = [float(feature["center_px"][0]), float(feature["center_px"][1])]
    center = candidate_center
    prior_x, prior_y = prior
    displacement = math.hypot(center[0] - prior_x, center[1] - prior_y)
    radius = float(feature.get("radius_px", option["diameter"] * 0.45))
    grid_step = int(feature.get("candidate_grid_step_px", 1))
    uncertainty = feature.get("uncertainty_px", ["unknown", "unknown"])
    uncertainty_axis_bound = float(max(uncertainty)) if isinstance(uncertainty, list) and uncertainty else float("inf")
    uncertainty_bound = float(feature.get("uncertainty_bound_px", float("inf")))
    footprints = [
        feature["physical_evidence_footprint_px"],
        feature.get("discovery_evidence_footprint_px", feature["physical_evidence_footprint_px"]),
    ]
    evidence_footprint = [
        min(rect[0] for rect in footprints) - uncertainty_bound,
        min(rect[1] for rect in footprints) - uncertainty_bound,
        max(rect[2] for rect in footprints) + uncertainty_bound,
        max(rect[3] for rect in footprints) + uncertainty_bound,
    ]
    nominal_sampling = _sampling_footprint((center[0], center[1]), option)
    candidate_sampling = [nominal_sampling[0] - uncertainty_bound, nominal_sampling[1] - uncertainty_bound,
                          nominal_sampling[2] + uncertainty_bound, nominal_sampling[3] + uncertainty_bound]
    source_bounds, source_bounds_safe = _source_footprint_check(context, candidate_sampling, evidence_footprint)
    uncertainty_known = math.isfinite(uncertainty_bound)
    interior_supported = (
        uncertainty_known
        and option["diameter"] * MARK_INTERIOR_RADIUS_FRACTION + uncertainty_bound <= radius
    )
    safe = (uncertainty_known and interior_supported and displacement + uncertainty_bound <= limit and
            evidence_footprint[0] >= 0 and evidence_footprint[1] >= 0 and
            evidence_footprint[2] < width and evidence_footprint[3] < height and
            candidate_sampling[0] >= 0 and candidate_sampling[1] >= 0 and
            candidate_sampling[2] <= width and candidate_sampling[3] <= height and
            source_bounds_safe and bank_valid and bank.get("raster_sha256") == raster_hash and
            not bank.get("resources", {}).get("budget_exhausted", False) and not verification_exhausted)
    reason = "unique_circle_observation" if safe else (
        "work_budget_exhausted" if verification_exhausted or bank.get("resources", {}).get("budget_exhausted", False) else
        "context_identity_mismatch" if not bank_valid else
        "raster_identity_mismatch" if bank.get("raster_sha256") != raster_hash else
        "source_bounds_out_of_range" if not source_bounds_safe else
        "localization_uncertainty_exceeds_mark_interior" if not interior_supported else
        "coarse_displacement_or_footprint_out_of_bounds" if displacement + uncertainty_bound > limit or
            evidence_footprint[0] < 0 or evidence_footprint[1] < 0 or
            evidence_footprint[2] >= width or evidence_footprint[3] >= height or
            candidate_sampling[0] < 0 or candidate_sampling[1] < 0 or
            candidate_sampling[2] > width or candidate_sampling[3] > height else
        "circle_support_uncertainty_unknown" if not uncertainty_known else "physical_support_unverified")
    return {"safe": safe, "reason": reason, "candidate_center": candidate_center,
            "uncertainty_axis_bound": uncertainty_axis_bound, "uncertainty_bound": uncertainty_bound,
            "evidence_footprint": evidence_footprint, "candidate_sampling": candidate_sampling,
            "source_bounds": source_bounds, "grid_step": grid_step}


def verify_and_assign(
    image: np.ndarray,
    items: list[dict],
    bank: dict,
    *,
    context: dict | None = None,
    reference_image: np.ndarray | None = None,
    regions: list[dict] | None = None,
) -> dict:
    """Verify all options together, then resolve circle ownership without greedy commits."""
    reference_report = None
    if reference_image is not None:
        reference_report = fit_supported_geometry(
            reference_image, image, items, bank, context=context, regions=regions,
        )
    gray = _image_gray(image)
    height, width = gray.shape
    rows = _items(gray, items)
    raster_hash = _raster_hash(image)
    expected_context_identity = {key: _context_value(context, key) for key in
                                 ("source_sha256", "reference_sha256", "page_no", "template_version_id",
                                  "native_bundle_sha256", "mapping_sha256", "selected_mapping_sha256",
                                  "config_sha256", "worker_sha256", "frame")}
    bank_valid = (isinstance(bank, dict) and bank.get("schema") == "nexiam.omr.observation-bank.v1" and
                  bank.get("policy_sha256") == hashlib.sha256(_canonical(POLICY)).hexdigest() and
                  bank.get("context_identity") == _json_safe(expected_context_identity)
                  and bank.get("prior_sha256") == _prior_hash(rows))
    observations = bank.get("observations", []) if bank_valid else []
    if not isinstance(observations, list):
        observations = []
    by_id = {str(entry.get("observation_id")): entry for entry in observations
             if isinstance(entry, dict) and entry.get("observation_id")
             and _observation_valid(entry, raster_hash)}
    verification_started = time.monotonic()
    estimated_peak_memory = int(image.nbytes + gray.nbytes + height * width * 20 + 128 * 1024 * 1024)
    verification_memory_exhausted = estimated_peak_memory > POLICY["memory_cap_bytes"]
    verification_exhausted = (len(by_id) > POLICY["candidate_cap"] or verification_memory_exhausted or
                              bool(bank.get("resources", {}).get("budget_exhausted", False)))
    verification_iterations = 0
    verification_rejections = []
    verified_features = {}
    if bank_valid and not verification_exhausted:
        gx = cv2.Sobel(gray, cv2.CV_32F, 1, 0, ksize=3)
        gy = cv2.Sobel(gray, cv2.CV_32F, 0, 1, ksize=3)
        magnitude = np.hypot(gx, gy, dtype=np.float64)
        for observation_id in sorted(by_id):
            if time.monotonic() - verification_started > POLICY["deadline_seconds"]:
                verification_exhausted = True
                break
            feature = by_id[observation_id]
            initial_center_x, initial_center_y = (float(value) for value in feature["center_px"])
            fit = _fit_circle_body(initial_center_x, initial_center_y, float(feature["radius_px"]),
                                   gx, gy, magnitude)
            verification_iterations += POLICY["circle_fit_iterations"]
            if fit is None:
                verification_rejections.append({"observation_id": observation_id,
                                                "reason": "late_normal_line_shape_fit_failed"})
                continue
            center_x, center_y = (int(round(value)) for value in fit["center_px"])
            score, sectors, mean_gradient, residual, residual_bound = _circle_score(
                center_x, center_y, float(fit["radius_px"]), gx, gy, magnitude)
            verification_iterations += 1
            if sectors < POLICY["supported_sector_count"] or score < POLICY["gradient_threshold"]:
                verification_rejections.append({"observation_id": observation_id,
                                                "reason": "late_pixel_recheck_failed",
                                                "score": round(score, 6), "supported_sectors": sectors})
                continue
            verified = dict(feature)
            verified["discovery_evidence_footprint_px"] = feature.get(
                "physical_evidence_footprint_px", fit["physical_evidence_footprint_px"],
            )
            verified.update(fit)
            verified.update({"observation_id": observation_id, "score": round(score, 6),
                             "mean_gradient": round(mean_gradient, 6), "supported_sectors": sectors,
                             "radial_gradient_offset_spread_px": round(residual, 6),
                             "radial_gradient_offset_bound_px": round(residual_bound, 6),
                             "late_pixel_recheck": "supported"})
            verified_features[observation_id] = verified
    if verification_exhausted:
        verified_features.clear()
    proposals = bank.get("proposals", []) if bank_valid and isinstance(bank.get("proposals", []), list) else []
    try:
        search_radius_mm = _finite(bank.get("search_radius_mm", 5.0)) if bank_valid else 5.0
    except (TypeError, ValueError, OverflowError):
        search_radius_mm = 5.0
        bank_valid = False
    total_options = sum(len(row["options"]) for row in rows)
    flat = []
    if time.monotonic() - verification_started > POLICY["deadline_seconds"]:
        verification_exhausted = True
        verified_features.clear()
    for row in rows:
        limit = _row_search_limit(width, [option["diameter"] for option in row["options"]], search_radius_mm)
        for option in row["options"]:
            prior = option["center"]
            grid_step = _candidate_grid_step(width, height, prior, option["diameter"], limit, total_options,
                                            POLICY["candidate_cap"] // 2)
            prior = option["center"]
            eligible = []
            safety_rejections = []
            for observation_id, feature in verified_features.items():
                center = feature.get("center_px")
                if not isinstance(center, list) or len(center) != 2:
                    continue
                x, y = float(center[0]), float(center[1])
                if (
                    math.hypot(x - prior[0], y - prior[1]) <= limit
                    and feature.get("kind") == "circle_boundary"
                    and option["diameter"] * 0.34 <= float(feature["radius_px"]) <= option["diameter"] * 0.56
                ):
                    safety = _candidate_safety(
                        feature, option, prior, limit, width, height, context=context, bank=bank,
                        bank_valid=bank_valid, raster_hash=raster_hash,
                        verification_exhausted=verification_exhausted,
                    )
                    if safety["safe"]:
                        eligible.append(feature)
                    else:
                        safety_rejections.append({"feature": feature, "safety": safety})
            eligible.sort(key=lambda feature: (-float(feature.get("score", 0)), feature["observation_id"]))
            safety_rejections.sort(key=lambda entry: (-float(entry["feature"].get("score", 0)),
                                                       entry["feature"]["observation_id"]))
            candidate_overflow = len(eligible) > POLICY["ownership_candidate_cap"]
            eligible = eligible[:POLICY["ownership_candidate_cap"]]
            flat.append({"row": row, "option": option, "prior": prior, "limit": limit,
                         "grid_step": grid_step, "eligible": eligible, "candidate_overflow": candidate_overflow,
                         "safety_rejections": safety_rejections})
    feature_claim_counts = {}
    for target in flat:
        for feature in target["eligible"]:
            feature_id = feature.get("observation_id")
            if isinstance(feature_id, str):
                feature_claim_counts[feature_id] = feature_claim_counts.get(feature_id, 0) + 1
    conditioned_targets = {}
    model_binding_keys = (
        "source_sha256", "reference_sha256", "page_no", "template_version_id",
        "native_bundle_sha256", "mapping_sha256", "config_sha256", "worker_sha256", "frame",
    )
    model_context_bound = all(
        _context_value(context, key) not in (None, "unknown", {}) for key in model_binding_keys
    )
    if (model_context_bound and isinstance(reference_report, dict)
            and reference_report.get("schema") == "nexiam.omr.supported-geometry.v1"
            and reference_report.get("capture_sha256") == raster_hash
            and reference_report.get("prior_sha256") == _prior_hash(rows)
            and not verification_exhausted
            and not bank.get("resources", {}).get("budget_exhausted", False)
            and reference_report.get("status") == "proposals_held"):
        model_by_id = {model.get("model_id"): model for model in reference_report.get("models", [])
                       if isinstance(model, dict) and model.get("model_id")}
        elapsed = reference_report.get("resources", {}).get("elapsed_seconds")
        deadline = reference_report.get("resources", {}).get("deadline_seconds")
        report_fresh = (isinstance(elapsed, (int, float)) and isinstance(deadline, (int, float))
                        and math.isfinite(elapsed) and math.isfinite(deadline) and 0 <= elapsed < deadline)
        if report_fresh:
            for index, target in enumerate(flat):
                existing = target["eligible"]
                modes = []
                for feature in existing:
                    if not any(math.hypot(feature["center_px"][0] - mode["center_px"][0],
                                          feature["center_px"][1] - mode["center_px"][1])
                               <= POLICY["feature_merge_px"] for mode in modes):
                        modes.append(feature)
                # Predictions cannot discard safe physical alternatives or shared ownership.
                if (target["candidate_overflow"] or len(modes) > 1
                        or any(feature_claim_counts.get(feature.get("observation_id"), 0) > 1
                               for feature in existing)):
                    continue
                if not modes:
                    continue
                row_id, option_code = target["row"]["row_id"], target["option"]["code"]
                predictions = []
                for prediction in reference_report.get("predictions", []):
                    if (not isinstance(prediction, dict) or prediction.get("row_id") != row_id
                            or prediction.get("option_code") != option_code
                            or prediction.get("observation_id") is not None
                            or prediction.get("promoted_to_observation") is not False
                            or prediction.get("geometry_trust") != "held"
                            or prediction.get("physical_verification") != "required"):
                        continue
                    model = model_by_id.get(prediction.get("model_id"))
                    if not model:
                        continue
                    fit_ids, unused_ids = model.get("fit_ids"), model.get("unused_ids")
                    uncertainty = prediction.get("model_holdout_uncertainty_px")
                    domain = model.get("support_domain_px")
                    mapped_domain = model.get("mapped_support_domain_capture_px")
                    footprint = prediction.get("full_sampling_footprints_capture_px")
                    if (not isinstance(fit_ids, list) or len(fit_ids) < 3 or not isinstance(unused_ids, list)
                            or len(unused_ids) < 3 or set(fit_ids).intersection(unused_ids)
                            or not isinstance(domain, list) or not isinstance(mapped_domain, list)
                            or not isinstance(footprint, list) or not footprint
                            or not isinstance(uncertainty, (int, float))
                            or not math.isfinite(uncertainty) or uncertainty < 0
                            or any(hold.get("reason") == "bounded_work_exhausted"
                                   for hold in reference_report.get("holds", []) if isinstance(hold, dict))):
                        continue
                    predicted_center = prediction.get("center_capture_px")
                    if (not isinstance(predicted_center, list) or len(predicted_center) != 2
                            or not _supported_inside(tuple(predicted_center), mapped_domain)):
                        continue
                    predictions.append((prediction, model))
                if not predictions:
                    continue
                if len({tuple(round(float(value), 4) for value in entry[0].get("center_capture_px", []))
                        for entry in predictions}) != 1:
                    continue
                prediction, model = predictions[0]
                predicted = prediction.get("center_capture_px")
                if not isinstance(predicted, list) or len(predicted) != 2:
                    continue
                model_ids = set(model.get("circle_validation_ids", []))
                nearby = []
                for feature in existing:
                    if (feature.get("observation_id") not in model_ids
                            or feature.get("kind") != "circle_boundary"
                            or not (target["option"]["diameter"] * 0.34 <= float(feature["radius_px"])
                                    <= target["option"]["diameter"] * 0.56)):
                        continue
                    local_uncertainty = feature.get("uncertainty_bound_px")
                    if not isinstance(local_uncertainty, (int, float)) or not math.isfinite(local_uncertainty):
                        continue
                    reach = min(8.0, max(3.0, target["option"]["diameter"] * 0.25))
                    if (math.hypot(feature["center_px"][0] - predicted[0],
                                   feature["center_px"][1] - predicted[1])
                            <= float(prediction["model_holdout_uncertainty_px"]) + float(local_uncertainty) + reach
                            and math.hypot(feature["center_px"][0] - target["prior"][0],
                                           feature["center_px"][1] - target["prior"][1]) <= target["limit"]):
                        nearby.append(feature)
                physical_modes = []
                for feature in nearby:
                    if not any(math.hypot(feature["center_px"][0] - mode["center_px"][0],
                                          feature["center_px"][1] - mode["center_px"][1])
                               <= POLICY["feature_merge_px"] for mode in physical_modes):
                        physical_modes.append(feature)
                if len(physical_modes) != 1:
                    continue
                # Association metadata must not prune any safe physical ownership claim.
                conditioned_targets[index] = {"prediction": prediction, "model": model}


    candidate_features = {feature["observation_id"]: feature for target in flat for feature in target["eligible"]}
    feature_ids = sorted(candidate_features, key=lambda key: (-candidate_features[key]["score"], key))
    cell_size = max(4.0, 2.0 * POLICY["feature_merge_px"])
    groups: dict[str, list[str]] = {}
    spatial: dict[tuple[int, int], list[str]] = {}
    physical_component = {}
    for feature_id in feature_ids:
        if time.monotonic() - verification_started > POLICY["deadline_seconds"]:
            verification_exhausted = True
            break
        feature = candidate_features[feature_id]
        x, y = (float(value) for value in feature["center_px"])
        cell_x, cell_y = int(x // cell_size), int(y // cell_size)
        nearby_groups = sorted({
            group_id for dx in (-1, 0, 1) for dy in (-1, 0, 1)
            for group_id in spatial.get((cell_x + dx, cell_y + dy), [])
        })
        component = next((
            group_id for group_id in nearby_groups
            if all(
                math.hypot(
                    x - candidate_features[other_id]["center_px"][0],
                    y - candidate_features[other_id]["center_px"][1],
                ) <= POLICY["feature_merge_px"]
                for other_id in groups[group_id]
            )
        ), None)
        if component is None:
            component = feature_id
            groups[component] = []
            spatial.setdefault((cell_x, cell_y), []).append(component)
        groups[component].append(feature_id)
        physical_component[feature_id] = component
    if verification_exhausted:
        physical_component = {feature_id: feature_id for feature_id in feature_ids}
    claims: dict[str, list[int]] = {}
    for index, target in enumerate(flat):
        for feature in target["eligible"]:
            claims.setdefault(physical_component[feature["observation_id"]], []).append(index)
    collisions = {component_id: sorted(set(indexes)) for component_id, indexes in claims.items()
                  if len(set(indexes)) > 1}
    selected: dict[int, dict] = {}
    ambiguous: set[int] = set()
    competitors: dict[int, list[str]] = {}
    for index, target in enumerate(flat):
        options = target["eligible"]
        if not options:
            continue
        top = options[0]
        if target["candidate_overflow"]:
            ambiguous.add(index)
            competitors[index] = [feature["observation_id"] for feature in options[:8]]
            continue
        near = [
            feature for feature in options[1:]
            if physical_component[feature["observation_id"]] != physical_component[top["observation_id"]]
            and float(top.get("score", 0)) - float(feature.get("score", 0)) <= POLICY["ambiguity_score_delta"]
        ]
        if near:
            ambiguous.add(index)
            competitors[index] = [top["observation_id"], *[entry["observation_id"] for entry in near]]
            continue
        component_id = physical_component[top["observation_id"]]
        if component_id in collisions:
            ambiguous.add(index)
            competitors[index] = sorted({candidate["observation_id"] for other_index in collisions[component_id]
                                          for candidate in flat[other_index]["eligible"]
                                          if physical_component[candidate["observation_id"]] == component_id})
            continue
        selected[index] = top

    certificates = []
    row_out = [{"row_id": row["row_id"], "options": [], "review_required": False} for row in rows]
    for index, target in enumerate(flat):
        row, option = target["row"], target["option"]
        prior_x, prior_y = target["prior"]
        feature = selected.get(index)
        if feature is None and index not in ambiguous and target["safety_rejections"]:
            feature = target["safety_rejections"][0]["feature"]
        matching_proposals = [entry for entry in proposals
                              if entry.get("row_id") == row["row_id"] and entry.get("option_code") == option["code"]]
        proposal = matching_proposals[0] if matching_proposals else None
        proposal_centers = []
        for entry in matching_proposals:
            point = entry.get("center_px")
            if isinstance(point, list) and len(point) == 2 and all(isinstance(value, (int, float)) and math.isfinite(value) for value in point):
                if not any(math.hypot(float(point[0]) - prior[0], float(point[1]) - prior[1]) <= 1.0 for prior in proposal_centers):
                    proposal_centers.append([float(point[0]), float(point[1])])
        proposal_conflict = len(proposal_centers) > 1
        if feature is not None:
            safety = _candidate_safety(
                feature, option, target["prior"], target["limit"], width, height,
                context=context, bank=bank, bank_valid=bank_valid, raster_hash=raster_hash,
                verification_exhausted=verification_exhausted,
            )
            safe, reason = safety["safe"], safety["reason"]
            candidate_center = safety["candidate_center"]
            center = candidate_center
            uncertainty_axis_bound = safety["uncertainty_axis_bound"]
            uncertainty_bound = safety["uncertainty_bound"]
            evidence_footprint = safety["evidence_footprint"]
            candidate_sampling = safety["candidate_sampling"]
            source_bounds = safety["source_bounds"]
            grid_step = safety["grid_step"]
            outcome = "observed" if safe else "unsupported"
            if not safe:
                center = [prior_x, prior_y]
            sampling = candidate_sampling if safe else _sampling_footprint((prior_x, prior_y), option)
            footprint = evidence_footprint
            uncertainty = [uncertainty_axis_bound, uncertainty_axis_bound]
            observation_ids = [feature["observation_id"]]
            certificate_id = "cert-" + hashlib.sha256(_canonical(
                [raster_hash, row["row_id"], option["code"], feature["observation_id"], outcome])).hexdigest()[:24]
        else:
            candidate_center = proposal["center_px"][:] if proposal and not proposal_conflict else [prior_x, prior_y]
            sampling_candidate = _sampling_footprint((float(candidate_center[0]), float(candidate_center[1])), option)
            proposal_valid = (proposal is not None and not proposal_conflict and
                              math.hypot(float(candidate_center[0]) - prior_x, float(candidate_center[1]) - prior_y) <= target["limit"] and
                              sampling_candidate[0] >= 0 and sampling_candidate[1] >= 0 and
                              sampling_candidate[2] <= width and sampling_candidate[3] <= height)
            center = candidate_center if proposal_valid and index not in ambiguous and not proposal_conflict else [prior_x, prior_y]
            outcome = "ambiguous" if index in ambiguous or proposal_conflict else ("inferred" if proposal_valid else "unsupported")
            reason = "competing_physical_modes" if index in ambiguous else ("competing_prediction_modes" if proposal_conflict else ("proposal_without_local_circle_support" if proposal_valid else "no_supported_circle_observation"))
            observation_ids = []
            uncertainty = ["unknown", "unknown"]
            footprint = ["unknown"] * 4
            sampling = _sampling_footprint((float(center[0]), float(center[1])), option)
            certificate_id = "cert-" + hashlib.sha256(_canonical([raster_hash, row["row_id"], option["code"], outcome, center])).hexdigest()[:24]
        row_out[row["item_index"]]["options"].append({"code": option["code"], "center_px": center,
            "outcome": outcome, "certificate_id": certificate_id})
        row_out[row["item_index"]]["review_required"] |= outcome != "observed"
        certificates.append({"certificate_id": certificate_id, "schema": "nexiam.omr.geometry-certificate.v1",
            "policy_id": POLICY["schema"], "policy": POLICY["name"], "raster_sha256": raster_hash,
            "policy_sha256": hashlib.sha256(_canonical(POLICY)).hexdigest(),
            "source_sha256": _context_value(context, "source_sha256"),
            "reference_sha256": _context_value(context, "reference_sha256"),
            "page_no": _context_value(context, "page_no"),
            "template_version_id": _context_value(context, "template_version_id"),
            "native_bundle_sha256": _context_value(context, "native_bundle_sha256"),
            "mapping_sha256": _context_value(context, "mapping_sha256"),
            "selected_mapping_sha256": _context_value(context, "selected_mapping_sha256"),
            "config_sha256": _context_value(context, "config_sha256"),
            "worker_sha256": _context_value(context, "worker_sha256"),
            "frame": _context_value(context, "frame"), "row_id": row["row_id"],
            "option_code": option["code"], "option_order": option["option_index"],
            "original_coarse_center_px": [prior_x, prior_y], "final_center_px": center,
            "original_sampling_footprint_px": _sampling_footprint((prior_x, prior_y), option),
            "immutable_map_rectangle_px": list(option["rect"]),
            "support_feature_ids": observation_ids if outcome == "observed" else [],
            "candidate_feature_ids": observation_ids,
            "fit_feature_ids": [], "unused_validation_feature_ids": [],
            "total_displacement_px": round(math.hypot(float(center[0]) - prior_x,
                                                        float(center[1]) - prior_y), 6),
            "uncertainty_adjusted_displacement_px": (round(
                math.hypot(float(candidate_center[0]) - prior_x, float(candidate_center[1]) - prior_y) + uncertainty_bound, 6)
                if feature else "unknown"),
            "sampling_footprint_px": sampling, "physical_evidence_footprint_px": footprint,
            "candidate_center_px": candidate_center if feature else None,
            "candidate_displacement_px": round(math.hypot(float(candidate_center[0]) - prior_x,
                                                            float(candidate_center[1]) - prior_y), 6) if feature else None,
            "candidate_sampling_footprint_px": candidate_sampling if feature else None,
            "source_bounds_check": source_bounds.get("status", "unknown") if feature else "unknown_mapping",
            "source_footprints_px": source_bounds.get("source_footprints_px", "unknown") if feature else "unknown",
            "proposed_center_px": proposal["center_px"] if proposal else None,
            "proposal_id": proposal.get("prediction_id") if proposal else None,
            "proposal_alternatives": [{"prediction_id": entry["prediction_id"], "family": entry["family"],
                                       "center_px": entry["center_px"]} for entry in matching_proposals],
            "competing_modes": [{"feature_id": candidate["observation_id"], "center_px": candidate["center_px"],
                                 "score": candidate["score"], "kind": candidate["kind"]}
                                for candidate in target["eligible"][:8]],
            "candidate_safety_rejections": [
                {"observation_id": entry["feature"]["observation_id"],
                 "center_px": entry["safety"]["candidate_center"],
                 "reason": entry["safety"]["reason"],
                 "uncertainty_bound_px": entry["safety"]["uncertainty_bound"],
                 "candidate_sampling_footprint_px": entry["safety"]["candidate_sampling"],
                 "physical_evidence_footprint_px": entry["safety"]["evidence_footprint"],
                 "source_bounds_check": entry["safety"]["source_bounds"]["status"]}
                for entry in target["safety_rejections"]],
            "rejected_hypotheses": [{"hypothesis_id": candidate["hypothesis_id"], "center_px": candidate["center_px"],
                                     "score": candidate["score"], "reason": candidate["reason"]}
                                    for candidate in (bank.get("rejected_hypotheses", []) if isinstance(bank, dict) else [])
                                    if math.hypot(candidate["center_px"][0] - prior_x,
                                                  candidate["center_px"][1] - prior_y) <= target["limit"]][:8],
            "uncertainty_px": uncertainty,
            "localization_uncertainty_px": uncertainty_bound if feature else None,
            "uncertainty_bound_px": uncertainty_bound if feature else None,
            "candidate_grid_step_px": grid_step if feature else None,
            "radial_gradient_offset_spread_px": feature.get("radial_gradient_offset_spread_px") if feature else None,
            "radial_gradient_offset_bound_px": feature.get("radial_gradient_offset_bound_px") if feature else None,
            "grid_quantization_sigma_px": feature.get("grid_quantization_sigma_px") if feature else None,
            "normal_line_fit_residual_px": feature.get("normal_fit_residual_px") if feature else None,
            "circle_radial_mad_px": feature.get("radial_mad_px") if feature else None,
            "circle_fit_condition_ratio": feature.get("condition_ratio") if feature else None,
            "circle_fit_edge_points": feature.get("edge_points") if feature else None,
            "circle_fit_iterations": feature.get("fit_iterations") if feature else None,
            "circle_fit_method": "sampled gradient-normal lines with robust bounded least squares" if feature else "unknown",
            "reference_uncertainty_px": "unknown", "mapping_uncertainty_px": "unknown",
            "model_uncertainty_px": conditioned_targets[index]["prediction"]["model_holdout_uncertainty_px"]
            if index in conditioned_targets else "unknown",
            "prediction_uncertainty_px": {
                "model_holdout_px": conditioned_targets[index]["prediction"]["model_holdout_uncertainty_px"],
                "local_circle_bound_px": uncertainty_bound if feature else "unknown",
                "calibrated": False,
            } if index in conditioned_targets else "unknown",
            "coordinate_model_id": conditioned_targets[index]["model"]["model_id"]
            if index in conditioned_targets else None,
            "coordinate_model_type": conditioned_targets[index]["model"]["model_type"]
            if index in conditioned_targets else None,
            "coordinate_model_fit_ids": conditioned_targets[index]["model"]["fit_ids"]
            if index in conditioned_targets else [],
            "coordinate_model_unused_ids": conditioned_targets[index]["model"]["unused_ids"]
            if index in conditioned_targets else [],
            "coordinate_model_unused_residuals_px": conditioned_targets[index]["model"]["unused_residuals_px"]
            if index in conditioned_targets else [],
            "coordinate_model_prediction_id": conditioned_targets[index]["prediction"]["prediction_id"]
            if index in conditioned_targets else None,
            "coordinate_model_uncertainty_px": conditioned_targets[index]["prediction"]["model_holdout_uncertainty_px"]
            if index in conditioned_targets else "unknown",
            "coordinate_model_association": "observed_circle_candidate_near_model_prediction"
            if index in conditioned_targets else "none",
            "uncertainty_calibrated": False,
            "competitor_feature_ids": competitors.get(index, []),
            "ownership_conflict": bool(feature and physical_component.get(feature["observation_id"]) in collisions),
            "alternative_ownership_conflicts": any(index in indexes for indexes in collisions.values()),
            "outcome": outcome, "reason": reason, "review_hold": outcome != "observed"})

    for row in row_out:
        # Rebuild from the canonical item option order, independent of proposal or feature enumeration order.
        source = next(value for value in rows if value["row_id"] == row["row_id"])
        by_code = {option["code"]: option for option in row["options"]}
        row["options"] = [by_code[option["code"]] for option in source["options"]]
    rejection_by_id = {entry["observation_id"]: entry for entry in verification_rejections}
    observation_records = []
    for original in observations:
        record = dict(original) if isinstance(original, dict) else {"invalid_record": original}
        observation_id = record.get("observation_id")
        if observation_id in verified_features:
            record.update(verified_features[observation_id])
        elif observation_id in rejection_by_id:
            record["late_pixel_recheck"] = "rejected"
            record["late_pixel_rejection"] = rejection_by_id[observation_id]
        elif verification_exhausted:
            record["late_pixel_recheck"] = "not_run_budget_exhausted"
        observation_records.append(record)
    result = {"certificates": certificates, "observations": observation_records, "rows": row_out,
              "policy": dict(POLICY),
              "resources": {"observation_count": len(observations), "option_count": len(flat),
                            "ownership_collisions": len(collisions), "ambiguous_options": len(ambiguous),
                            "hypotheses": len(bank.get("rejected_hypotheses", [])) if isinstance(bank, dict) else 0,
                            "models": len(reference_report.get("models", [])) if isinstance(reference_report, dict) else 0,
                            "iterations": 0,
                            "feature_rechecks": verification_iterations,
                            "verification_rejections": len(verification_rejections),
                            "verification_budget_exhausted": verification_exhausted,
                            "verification_memory_exhausted": verification_memory_exhausted,
                            "estimated_peak_memory_bytes": estimated_peak_memory,
                            "discovery": bank.get("resources", {}) if isinstance(bank, dict) else {},
                            "deadline_seconds": POLICY["deadline_seconds"], "memory_cap_bytes": POLICY["memory_cap_bytes"]}}
    if reference_report is not None:
        result["supported_geometry"] = reference_report
    return _json_safe(result)
_SUPPORTED_GEOMETRY_POLICY = {
    "schema": "nexiam.omr.supported-geometry-policy.v1",
    "model": "regional_affine.v1",
    "feature_detector": "ORB-8K, mutual nearest Hamming, Lowe ratio 0.8",
    "reference_split": "sha256(reference_raster_sha256 || feature_id) modulo 4 assigns page_fit,page_unused,regional_fit,regional_unused before capture matching",
    "fit_method": "deterministic triple enumeration, least-squares refit, 3px maximum fit/unused residual",
    "feature_cap": 8192,
    "match_cap": 4096,
    "descriptor_cap": 4096,
    "hypothesis_cap": 512,
    "model_cap": 32,
    "deadline_seconds": 10.0,
    "fit_minimum": 3,
    "target_cap": 4096,
    "unused_minimum": 3,
    "footprint_rule": "affine_map_full_footprint_then_common_local_physical_verification",
    "geometry_status": "experimental; never physical qualification or trusted geometry",
}


def _supported_feature_bank(image: np.ndarray, raster_hash: str) -> list[dict]:
    gray = _image_gray(image)
    detector = cv2.ORB_create(nfeatures=_SUPPORTED_GEOMETRY_POLICY["feature_cap"],
                              scaleFactor=1.2, nlevels=8, edgeThreshold=15, fastThreshold=12)
    keypoints, descriptors = detector.detectAndCompute(gray, None)
    if descriptors is None:
        return []
    ordered = sorted(zip(keypoints, descriptors), key=lambda pair:
                     (round(pair[0].pt[1], 3), round(pair[0].pt[0], 3),
                      round(pair[0].size, 3), pair[0].angle))
    features = []
    for keypoint, descriptor in ordered[:_SUPPORTED_GEOMETRY_POLICY["feature_cap"]]:
        x, y = (float(value) for value in keypoint.pt)
        descriptor_bytes = np.asarray(descriptor, dtype=np.uint8).tobytes()
        identity = hashlib.sha256(
            (raster_hash + ":" + f"{x:.3f}:{y:.3f}:{keypoint.size:.3f}:").encode() + descriptor_bytes
        ).hexdigest()[:24]
        features.append({"feature_id": "ref-" + identity, "point_px": [x, y],
                         "descriptor": descriptor, "scale_px": float(keypoint.size)})
    return features


def _supported_inside(point: tuple[float, float], polygon: list[list[float]]) -> bool:
    x, y = point
    sign = 0
    for index, first in enumerate(polygon):
        second = polygon[(index + 1) % len(polygon)]
        cross = (second[0] - first[0]) * (y - first[1]) - (second[1] - first[1]) * (x - first[0])
        if abs(cross) < 1e-8:
            continue
        current = 1 if cross > 0 else -1
        if sign and current != sign:
            return False
        sign = current
    return True


def _supported_affine(source: np.ndarray, target: np.ndarray) -> tuple[np.ndarray | None, list[int], int]:
    count = len(source)
    if count < 3:
        return None, [], 0
    # Deterministic bounded sampling; capture-associated coordinates only choose hypotheses after
    # the reference-only fit/unused split has already been frozen.
    hypothesis_limit = _SUPPORTED_GEOMETRY_POLICY["hypothesis_cap"]
    seed = int(hashlib.sha256(np.ascontiguousarray(source, dtype=np.float64).tobytes()).hexdigest()[:16], 16)
    generator = np.random.default_rng(seed)
    triples = set()
    attempts = 0
    while len(triples) < min(hypothesis_limit, math.comb(count, 3)) and attempts < hypothesis_limit * 4:
        triples.add(tuple(sorted(int(index) for index in generator.choice(count, 3, replace=False))))
        attempts += 1
    triples = sorted(triples)
    best_matrix, best_inliers, best_error = None, [], math.inf
    for triple in triples:
        design = np.column_stack((source[list(triple)], np.ones(3)))
        if np.linalg.matrix_rank(design) < 3:
            continue
        coefficients, _, _, _ = np.linalg.lstsq(design, target[list(triple)], rcond=None)
        matrix = coefficients.T
        errors = np.linalg.norm(np.column_stack((source, np.ones(count))) @ coefficients - target, axis=1)
        inliers = np.flatnonzero(errors <= 3.0).tolist()
        error = float(np.median(errors[inliers])) if inliers else math.inf
        if (len(inliers), -error, tuple(-value for value in matrix.ravel())) > (
                len(best_inliers), -best_error, tuple(-value for value in best_matrix.ravel()) if best_matrix is not None else ()):
            best_matrix, best_inliers, best_error = matrix, inliers, error
    if best_matrix is None or len(best_inliers) < 3:
        return None, [], len(triples)
    design = np.column_stack((source[best_inliers], np.ones(len(best_inliers))))
    coefficients, _, _, _ = np.linalg.lstsq(design, target[best_inliers], rcond=None)
    matrix = coefficients.T
    errors = np.linalg.norm(np.column_stack((source, np.ones(count))) @ coefficients - target, axis=1)
    return matrix, np.flatnonzero(errors <= 3.0).tolist(), len(triples)


def fit_supported_geometry(
    reference_image: np.ndarray,
    capture_image: np.ndarray,
    items: list[dict],
    observation_bank: dict,
    *,
    context: dict | None = None,
    regions: list[dict] | None = None,
    policy: dict | None = None,
) -> dict:
    """Propose bounded reference-guided affine geometry; predictions remain untrusted."""
    started = time.monotonic()
    selected_policy = dict(_SUPPORTED_GEOMETRY_POLICY)
    if policy is not None:
        if policy != selected_policy:
            return _json_safe({"schema": "nexiam.omr.supported-geometry.v1", "status": "held",
                               "policy": selected_policy, "models": [], "predictions": [],
                               "holds": [{"reason": "unsupported_policy_override"}], "rejections": []})
    if (not isinstance(reference_image, np.ndarray) or not isinstance(capture_image, np.ndarray)
            or reference_image.nbytes + capture_image.nbytes > POLICY["memory_cap_bytes"]):
        return _json_safe({"schema": "nexiam.omr.supported-geometry.v1", "status": "held",
                           "policy": selected_policy, "models": [], "predictions": [],
                           "holds": [{"reason": "image_memory_cap_or_type"}], "rejections": []})
    reference = _image_gray(reference_image)
    capture = _image_gray(capture_image)
    reference_hash, capture_hash = _raster_hash(reference_image), _raster_hash(capture_image)
    try:
        parsed_items = _items(reference, items)
    except (TypeError, ValueError, KeyError) as error:
        return _json_safe({"schema": "nexiam.omr.supported-geometry.v1", "status": "held",
                           "policy": selected_policy, "models": [], "predictions": [],
                           "holds": [{"reason": "invalid_item_geometry", "detail": str(error)}], "rejections": []})
    if sum(len(row["options"]) for row in parsed_items) > selected_policy["target_cap"]:
        return _json_safe({"schema": "nexiam.omr.supported-geometry.v1", "status": "held",
                           "policy": selected_policy, "models": [], "predictions": [],
                           "holds": [{"reason": "target_cap_exceeded"}], "rejections": []})
    if not isinstance(observation_bank, dict) or observation_bank.get("raster_sha256") != _raster_hash(capture_image):
        return _json_safe({"schema": "nexiam.omr.supported-geometry.v1", "status": "held",
                           "policy": selected_policy, "models": [], "predictions": [],
                           "holds": [{"reason": "capture_observation_bank_binding_mismatch"}], "rejections": []})
    expected_prior_hash = _prior_hash(parsed_items)
    if observation_bank.get("prior_sha256") != expected_prior_hash:
        return _json_safe({"schema": "nexiam.omr.supported-geometry.v1", "status": "held",
                           "policy": selected_policy, "models": [], "predictions": [],
                           "holds": [{"reason": "capture_observation_prior_binding_mismatch"}], "rejections": []})
    bank_context = observation_bank.get("context_identity")
    if isinstance(context, dict):
        for key in ("source_sha256", "reference_sha256", "page_no", "template_version_id",
                    "native_bundle_sha256", "mapping_sha256", "selected_mapping_sha256",
                    "config_sha256", "worker_sha256", "frame"):
            expected = _context_value(context, key)
            if expected != "unknown" and (not isinstance(bank_context, dict) or bank_context.get(key) != expected):
                return _json_safe({"schema": "nexiam.omr.supported-geometry.v1", "status": "held",
                                   "policy": selected_policy, "models": [], "predictions": [],
                                   "holds": [{"reason": "capture_observation_context_binding_mismatch",
                                              "binding": key}], "rejections": []})
    bank_observations = observation_bank.get("observations")
    if not isinstance(bank_observations, list):
        return _json_safe({"schema": "nexiam.omr.supported-geometry.v1", "status": "held",
                           "policy": selected_policy, "models": [], "predictions": [],
                           "holds": [{"reason": "invalid_capture_observation_list"}], "rejections": []})
    observation_ids = [entry.get("observation_id") for entry in bank_observations
                       if isinstance(entry, dict) and isinstance(entry.get("observation_id"), str)]
    if len(observation_ids) != len(set(observation_ids)):
        return _json_safe({"schema": "nexiam.omr.supported-geometry.v1", "status": "held",
                           "policy": selected_policy, "models": [], "predictions": [],
                           "holds": [{"reason": "duplicate_capture_observation_ids"}], "rejections": []})
    if reference.shape != capture.shape:
        return _json_safe({"schema": "nexiam.omr.supported-geometry.v1", "status": "held",
                           "policy": selected_policy, "models": [], "predictions": [],
                           "holds": [{"reason": "reference_capture_dimensions_differ"}], "rejections": []})
    ref_features = _supported_feature_bank(reference_image, reference_hash)
    # Freeze the entire reference-only split before capture detection or matching.
    split = {}
    split_roles = ("page_fit", "page_unused", "regional_fit", "regional_unused")
    for feature in ref_features:
        role_index = int(hashlib.sha256(
            (reference_hash + feature["feature_id"]).encode()).hexdigest()[:8], 16) % 4
        split[feature["feature_id"]] = split_roles[role_index]
    cap_features = _supported_feature_bank(capture_image, capture_hash)
    matches = {}
    rejected_spatial_matches = []
    search_limits = observation_bank.get("search_limits_px", {})
    global_search_bound = max((float(value) for value in search_limits.values()
                               if isinstance(value, (int, float)) and not isinstance(value, bool)
                               and math.isfinite(value) and value >= 0), default=0.0)
    # Grid cells bound candidate lookup; descriptor distances are evaluated only in the
    # frozen original-frame envelope, never against an unrestricted global nearest neighbor.
    cell_size = max(1.0, global_search_bound)
    spatial_grid = {}
    for index, feature in enumerate(cap_features):
        x, y = feature["point_px"]
        spatial_grid.setdefault((int(x // cell_size), int(y // cell_size)), []).append(index)
    ref_indexes = np.linspace(0, max(0, len(ref_features) - 1),
                              min(len(ref_features), _SUPPORTED_GEOMETRY_POLICY["descriptor_cap"]),
                              dtype=np.int64)
    ref_match_features = [ref_features[int(index)] for index in ref_indexes]
    cap_indexes = np.linspace(0, max(0, len(cap_features) - 1),
                              min(len(cap_features), _SUPPORTED_GEOMETRY_POLICY["descriptor_cap"]),
                              dtype=np.int64)
    sampled_caps = set(int(index) for index in cap_indexes)
    ref_candidates = {}
    cap_candidates = {}
    for ref_index, feature in enumerate(ref_match_features):
        x, y = feature["point_px"]
        gx, gy = int(x // cell_size), int(y // cell_size)
        nearby = []
        radius_cells = int(math.ceil(global_search_bound / cell_size))
        for cy in range(gy - radius_cells, gy + radius_cells + 1):
            for cx in range(gx - radius_cells, gx + radius_cells + 1):
                for cap_index in spatial_grid.get((cx, cy), ()):
                    if cap_index not in sampled_caps:
                        continue
                    cap_feature = cap_features[cap_index]
                    if np.linalg.norm(np.asarray(cap_feature["point_px"]) - (x, y)) <= global_search_bound:
                        nearby.append(cap_index)
        if nearby:
            ref_candidates[ref_index] = nearby
            for cap_index in nearby:
                cap_candidates.setdefault(cap_index, []).append(ref_index)
    ref_descriptors = [np.asarray(feature["descriptor"], dtype=np.uint8) for feature in ref_match_features]
    cap_descriptors = [np.asarray(cap_features[index]["descriptor"], dtype=np.uint8) for index in cap_indexes]
    cap_descriptor_by_index = {int(index): cap_descriptors[position]
                               for position, index in enumerate(cap_indexes)}
    def hamming(first, second):
        return int(np.unpackbits(np.bitwise_xor(first, second)).sum())
    forward_best = {}
    for ref_index, candidates in ref_candidates.items():
        ranked = sorted((hamming(ref_descriptors[ref_index], cap_descriptor_by_index[index]), index)
                        for index in candidates)
        if len(ranked) >= 2 and ranked[0][0] < 0.8 * ranked[1][0]:
            forward_best[ref_index] = ranked[0][1]
    reverse_best = {}
    for cap_index, candidates in cap_candidates.items():
        reverse_best[cap_index] = min(candidates, key=lambda index:
                                       (hamming(cap_descriptor_by_index[cap_index], ref_descriptors[index]), index))
    provisional = []
    for ref_index, cap_index in sorted(forward_best.items()):
        if reverse_best.get(cap_index) == ref_index:
            provisional.append((ref_match_features[ref_index], cap_features[cap_index]))
    if provisional:
        ref_points = np.asarray([pair[0]["point_px"] for pair in provisional], dtype=np.float32).reshape(-1, 1, 2)
        cap_points = np.asarray([pair[1]["point_px"] for pair in provisional], dtype=np.float32).reshape(-1, 1, 2)
        lk = dict(winSize=(15, 15), maxLevel=2,
                  criteria=(cv2.TERM_CRITERIA_EPS | cv2.TERM_CRITERIA_COUNT, 20, 0.01))
        refined, forward_status, _ = cv2.calcOpticalFlowPyrLK(reference, capture, ref_points, cap_points, **lk)
        returned, reverse_status, _ = cv2.calcOpticalFlowPyrLK(capture, reference, refined, None, **lk)
        unique_capture_points = set()
        for index, (ref_feature, cap_feature) in enumerate(provisional):
            if not forward_status[index, 0] or not reverse_status[index, 0]:
                rejected_spatial_matches.append({"reference_feature_id": ref_feature["feature_id"],
                                                 "capture_feature_id": cap_feature["feature_id"],
                                                 "reason": "optical_flow_status_rejected",
                                                 "forward_status": bool(forward_status[index, 0]),
                                                 "reverse_status": bool(reverse_status[index, 0])})
                continue
            point = refined[index, 0]
            if (np.linalg.norm(returned[index, 0] - ref_points[index, 0]) > 1.5
                    or np.linalg.norm(point - cap_points[index, 0]) > 4.0
                    or np.linalg.norm(point - ref_points[index, 0]) > global_search_bound):
                forward_backward_error = float(np.linalg.norm(returned[index, 0] - ref_points[index, 0]))
                refinement_shift = float(np.linalg.norm(point - cap_points[index, 0]))
                reason = ("forward_backward_consistency_rejected" if forward_backward_error > 1.5
                          else "optical_flow_shift_rejected" if refinement_shift > 4.0
                          else "outside_original_coarse_search_envelope")
                rejected_spatial_matches.append({"reference_feature_id": ref_feature["feature_id"],
                                                 "capture_feature_id": cap_feature["feature_id"],
                                                 "reason": reason,
                                                 "forward_backward_error_px": forward_backward_error,
                                                 "refinement_shift_px": refinement_shift})
                continue
            refined_point = [float(point[0]), float(point[1])]
            point_key = (round(refined_point[0], 1), round(refined_point[1], 1))
            if point_key in unique_capture_points:
                rejected_spatial_matches.append({"reference_feature_id": ref_feature["feature_id"],
                                                 "capture_feature_id": cap_feature["feature_id"],
                                                 "reason": "duplicate_refined_capture_landmark"})
                continue
            unique_capture_points.add(point_key)
            refined_feature = dict(cap_feature)
            refined_feature["parent_feature_id"] = cap_feature["feature_id"]
            refined_feature["point_px"] = refined_point
            refined_feature["feature_id"] = "cap-" + hashlib.sha256(
                (capture_hash + ":" + f"{point[0]:.3f}:{point[1]:.3f}:" + cap_feature["feature_id"]).encode()
            ).hexdigest()[:24]
            matches[ref_feature["feature_id"]] = (ref_feature, refined_feature)
            cap_features[next(i for i, item in enumerate(cap_features)
                              if item["feature_id"] == cap_feature["feature_id"])] = refined_feature
            if len(matches) >= _SUPPORTED_GEOMETRY_POLICY["match_cap"]:
                break
    circle_observations = sorted(
        [dict(record) for record in bank_observations
         if isinstance(record, dict) and _observation_valid(record, capture_hash)],
        key=lambda record: record["observation_id"])

    height, width = reference.shape
    cap_height, cap_width = capture.shape
    regions_list = regions if isinstance(regions, list) else []
    region_cap_exceeded = len(regions_list) > _SUPPORTED_GEOMETRY_POLICY["model_cap"] - 1
    if region_cap_exceeded:
        regions_list = regions_list[:_SUPPORTED_GEOMETRY_POLICY["model_cap"] - 1]
    prepared_regions = []
    preparation_holds = []
    region_manifest_hash = _context_value(context, "region_manifest_sha256")
    if regions_list and (not isinstance(region_manifest_hash, str) or len(region_manifest_hash) != 64
                         or any(character not in "0123456789abcdef" for character in region_manifest_hash)):
        preparation_holds.append({"reason": "regional_manifest_binding_missing_or_invalid"})
        regions_list = []
    region_ids_seen = {"page"}
    if region_cap_exceeded:
        preparation_holds.append({"reason": "regional_domain_cap_exceeded",
                                  "declared": len(regions) if isinstance(regions, list) else 0,
                                  "accepted_limit": _SUPPORTED_GEOMETRY_POLICY["model_cap"] - 1})
    for region in regions_list:
        if not isinstance(region, dict) or not isinstance(region.get("region_id"), str):
            preparation_holds.append({"reason": "invalid_region_declaration"})
            continue
        if region["region_id"] in region_ids_seen:
            preparation_holds.append({"region_id": region["region_id"], "reason": "duplicate_region_id"})
            continue
        region_ids_seen.add(region["region_id"])
        declared_members = region.get("members")
        if (not isinstance(declared_members, list) or not declared_members
                or any(not isinstance(member, dict) or not isinstance(member.get("row_id"), str)
                       for member in declared_members)):
            preparation_holds.append({"region_id": region["region_id"], "reason": "invalid_region_membership"})
            continue
        members = [member["row_id"] for member in declared_members]
        if len(members) != len(set(members)):
            preparation_holds.append({"region_id": region["region_id"], "reason": "invalid_region_membership"})
            continue
        if not set(members).issubset({row["row_id"] for row in parsed_items}):
            preparation_holds.append({"region_id": region["region_id"], "reason": "unknown_region_member"})
            continue
        polygon = region.get("interpolation_domain")
        if not isinstance(polygon, list) or len(polygon) < 3:
            polygon = region.get("polygon")
        try:
            poly = [[_finite(point[0]) * width, _finite(point[1]) * height] for point in polygon]
            turns = []
            for index in range(len(poly)):
                first, second, third = poly[index], poly[(index + 1) % len(poly)], poly[(index + 2) % len(poly)]
                turns.append((second[0] - first[0]) * (third[1] - second[1])
                             - (second[1] - first[1]) * (third[0] - second[0]))
            nonzero_turns = [turn for turn in turns if abs(turn) > 1e-8]
            if (len(poly) >= 3 and nonzero_turns
                    and (all(turn > 0 for turn in nonzero_turns) or all(turn < 0 for turn in nonzero_turns))
                    and all(0 <= point[0] <= width and 0 <= point[1] <= height for point in poly)):
                if any(cv2.intersectConvexConvex(np.asarray(existing, dtype=np.float32),
                                                 np.asarray(poly, dtype=np.float32))[0] > 1e-3
                       for _, existing, _ in prepared_regions):
                    preparation_holds.append({"region_id": region["region_id"], "reason": "overlapping_regional_domains"})
                    continue
                prepared_regions.append((region["region_id"], poly, set(members)))
            else:
                preparation_holds.append({"region_id": region["region_id"], "reason": "invalid_convex_region_domain"})
        except (TypeError, ValueError, IndexError, KeyError):
            preparation_holds.append({"region_id": region["region_id"], "reason": "invalid_region_polygon"})

    models, predictions, rejections = [], [], []
    holds = list(preparation_holds)
    for region_id, polygon, member_rows in [("page", [[0, 0], [width, 0], [width, height], [0, height]], None)] + prepared_regions:
        if len(models) >= selected_policy["model_cap"] or time.monotonic() - started > selected_policy["deadline_seconds"]:
            holds.append({"region_id": region_id, "reason": "bounded_work_exhausted"})
            continue
        relevant = [(feature_id, pair) for feature_id, pair in sorted(matches.items())
                    if _supported_inside(tuple(pair[0]["point_px"]), polygon)]
        if region_id == "page" and len(relevant) >= 3:
            hull = cv2.convexHull(np.asarray([pair[0]["point_px"] for _, pair in relevant], dtype=np.float32))
            polygon = [[float(point[0][0]), float(point[0][1])] for point in hull]
        fit_roles = {"page_fit", "regional_fit"} if region_id == "page" else {"regional_fit"}
        unused_roles = {"page_unused", "regional_unused"} if region_id == "page" else {"regional_unused"}
        fit = [(identity, pair) for identity, pair in relevant if split[identity] in fit_roles]
        unused = [(identity, pair) for identity, pair in relevant if split[identity] in unused_roles]
        if len(fit) < selected_policy["fit_minimum"] or len(unused) < selected_policy["unused_minimum"]:
            holds.append({"region_id": region_id, "reason": "insufficient_distributed_fit_or_unused_features",
                          "fit_count": len(fit), "unused_count": len(unused)})
            continue
        source = np.asarray([[pair[0]["point_px"][0] / width, pair[0]["point_px"][1] / height] for _, pair in fit])
        target = np.asarray([[pair[1]["point_px"][0], pair[1]["point_px"][1]] for _, pair in fit])
        if region_id == "page":
            source_px = source * np.asarray([width, height])
            deltas = target - source_px
            translation = np.median(deltas, axis=0)
            matrix = np.asarray([[width, 0.0, translation[0]], [0.0, height, translation[1]]])
            errors = np.linalg.norm(source_px + translation - target, axis=1)
            inlier_indexes = np.flatnonzero(errors <= 3.0).tolist()
            hypotheses = 1
            if np.linalg.matrix_rank(source_px - np.mean(source_px, axis=0)) < 2:
                inlier_indexes = []
        else:
            matrix, inlier_indexes, hypotheses = _supported_affine(source, target)
        if matrix is None or len(inlier_indexes) < selected_policy["fit_minimum"]:
            holds.append({"region_id": region_id, "reason": "rank_deficient_or_unfit"})
            continue
        determinant = float(np.linalg.det(matrix[:, :2]))
        condition = float(np.linalg.cond(matrix[:, :2]))
        if not math.isfinite(determinant) or determinant <= 0 or not math.isfinite(condition) or condition > 10.0:
            rejections.append({"region_id": region_id, "reason": "affine_orientation_or_condition_rejected"})
            continue
        used_ids = [fit[index][0] for index in inlier_indexes]
        hold_ids = [identity for identity, _ in unused]
        if set(used_ids).intersection(hold_ids):
            rejections.append({"region_id": region_id, "reason": "fit_holdout_identity_reuse"})
            continue
        hold_source = np.asarray([[pair[0]["point_px"][0] / width, pair[0]["point_px"][1] / height]
                                  for _, pair in unused])
        hold_target = np.asarray([[pair[1]["point_px"][0], pair[1]["point_px"][1]] for _, pair in unused])
        if (np.linalg.matrix_rank(hold_source - np.mean(hold_source, axis=0)) < 2
                or np.linalg.matrix_rank(source - np.mean(source, axis=0)) < 2):
            holds.append({"region_id": region_id, "reason": "collinear_fit_or_unused_support"})
            continue
        hold_design = np.column_stack((hold_source, np.ones(len(hold_source))))
        fit_design = np.column_stack((source, np.ones(len(source))))
        hold_errors = np.linalg.norm(hold_design @ matrix.T - hold_target, axis=1)
        fit_errors = np.linalg.norm(fit_design @ matrix.T - target, axis=1)
        if (not np.all(np.isfinite(hold_errors)) or np.max(hold_errors) > 3.0
                or np.max(fit_errors[inlier_indexes]) > 3.0):
            rejections.append({"region_id": region_id, "reason": "independent_unused_residual_rejected",
                               "unused_residual_px": hold_errors.tolist()})
            continue
        # Convexity makes vertex checks sufficient for affine injectivity/domain containment.
        mapped_domain = np.column_stack((np.asarray(polygon)[:, 0] / width,
                                         np.asarray(polygon)[:, 1] / height, np.ones(len(polygon)))) @ matrix.T
        if (not np.all(np.isfinite(mapped_domain)) or np.any(mapped_domain[:, 0] < 0)
                or np.any(mapped_domain[:, 0] > cap_width) or np.any(mapped_domain[:, 1] < 0)
                or np.any(mapped_domain[:, 1] > cap_height)):
            rejections.append({"region_id": region_id, "reason": "mapped_support_domain_outside_capture"})
            continue
        max_search = max(observation_bank.get("search_limits_px", {}).values(), default=4)
        if region_id != "page" and len(used_ids) < 3:
            holds.append({"region_id": region_id, "reason": "regional_fit_not_identifiable"})
            continue
        model_id = "model-" + hashlib.sha256(_canonical([reference_hash, capture_hash, region_id, used_ids])).hexdigest()[:24]
        model = {"model_id": model_id,
                 "model_type": "page_translation.v1" if region_id == "page" else selected_policy["model"],
                 "region_id": region_id, "reference_sha256": reference_hash,
                 "capture_sha256": capture_hash, "prior_sha256": _prior_hash(parsed_items),
                 "frame_id": _context_value(context, "frame"),
                 "worker_image_sha256": _context_value(context, "worker_sha256"),
                 "selected_mapping_sha256": _context_value(context, "selected_mapping_sha256"),
                 "region_manifest_sha256": _context_value(context, "region_manifest_sha256"),
                 "reference_feature_ids": [identity for identity, _ in relevant],
                 "circle_fit_ids": [],
                 "circle_validation_ids": [record["observation_id"] for record in circle_observations
                                           if _supported_inside(tuple(record["center_px"]), mapped_domain)],
                 "fit_ids": used_ids, "unused_ids": hold_ids,
                 "fit_residuals_px": fit_errors.tolist(), "unused_residuals_px": hold_errors.tolist(),
                 "uncertainty_px": {"fit_rms": float(np.sqrt(np.mean(fit_errors[inlier_indexes] ** 2))),
                                    "unused_max": float(np.max(hold_errors)),
                                    "method": "observed ORB keypoint residual; not calibrated localization uncertainty"},
                 "support_domain_px": polygon, "mapped_support_domain_capture_px": mapped_domain.tolist(),
                 "affine_normalized_reference_to_capture_px": matrix.tolist(),
                 "determinant": determinant, "condition_number": condition,
                 "full_footprint_displacement_budget_px": max_search,
                 "footprint_rule": selected_policy["footprint_rule"],
                 "physical_radius_shape": "unknown; common local verifier required",
                 "automatic_features": [{"reference_feature_id": identity,
                                          "capture_feature_id": pair[1]["feature_id"],
                                          "reference_px": pair[0]["point_px"], "capture_px": pair[1]["point_px"],
                                          "role": split[identity]} for identity, pair in relevant],
                 "hypotheses": hypotheses}
        models.append(model)
        for row in parsed_items:
            if member_rows is not None and row["row_id"] not in member_rows:
                continue
            row_displacement_budget = observation_bank.get("search_limits_px", {}).get(row["row_id"])
            if not isinstance(row_displacement_budget, int) or row_displacement_budget < 0:
                rejections.append({"region_id": region_id, "row_id": row["row_id"],
                                   "reason": "original_row_search_bound_missing"})
                continue
            for option in row["options"]:
                center = np.asarray([option["center"][0] / width, option["center"][1] / height, 1.0])
                corners = np.asarray([[x, y, 1.0] for x, y in (
                    (option["rect"][0], option["rect"][1]),
                    (option["rect"][0] + option["rect"][2], option["rect"][1]),
                    (option["rect"][0] + option["rect"][2], option["rect"][1] + option["rect"][3]),
                    (option["rect"][0], option["rect"][1] + option["rect"][3]))])
                mapped_center = center @ matrix.T
                mapped_corners = corners / np.asarray([width, height, 1.0]) @ matrix.T
                # Affine-map all corners of the classifier's original paper halo, not only the bubble box.
                original_footprint = _sampling_footprint(option["center"], option)
                original_sampling = np.asarray([[original_footprint[0], original_footprint[1], 1.0],
                                                [original_footprint[2], original_footprint[1], 1.0],
                                                [original_footprint[2], original_footprint[3], 1.0],
                                                [original_footprint[0], original_footprint[3], 1.0]])
                mapped_sampling = original_sampling / np.asarray([width, height, 1.0]) @ matrix.T
                footprint = [[float(np.min(mapped_sampling[:, 0])), float(np.min(mapped_sampling[:, 1])),
                              float(np.max(mapped_sampling[:, 0])), float(np.max(mapped_sampling[:, 1]))]]
                displacement_px = float(np.max(np.linalg.norm(
                    mapped_sampling[:, :2] - original_sampling[:, :2], axis=1)))
                uncertainty_px = float(np.max(hold_errors))
                escaped = displacement_px + uncertainty_px > row_displacement_budget
                domain_ok = (all(_supported_inside(tuple(point[:2]), mapped_domain) for point in mapped_corners)
                             and all(_supported_inside(tuple(point[:2]), mapped_domain) for point in mapped_sampling))
                image_ok = all(box[0] >= 0 and box[1] >= 0 and box[2] < cap_width and box[3] < cap_height
                               for box in footprint)
                if escaped or not domain_ok or not image_ok:
                    rejections.append({"region_id": region_id, "row_id": row["row_id"],
                                       "option_code": option["code"], "reason": "full_footprint_or_budget_escape"})
                    continue
                prediction_id = "prediction-" + hashlib.sha256(
                    _canonical([model_id, row["row_id"], option["code"]])).hexdigest()[:24]
                predictions.append({"prediction_id": prediction_id, "model_id": model_id,
                                    "row_id": row["row_id"], "option_code": option["code"],
                                    "center_capture_px": mapped_center.tolist(),
                                    "mapped_rectangle_corners_capture_px": mapped_corners.tolist(),
                                    "original_frame_displacement_budget_px": row_displacement_budget,
                                    "model_holdout_uncertainty_px": uncertainty_px,
                                    "full_sampling_footprints_capture_px": footprint,
                                    "original_sampling_footprint_reference_px": original_footprint,
                                    "observation_id": None, "promoted_to_observation": False,
                                    "physical_verification": "required", "geometry_trust": "held"})
    elapsed = time.monotonic() - started
    if elapsed > selected_policy["deadline_seconds"] or any(
            hold.get("reason") == "bounded_work_exhausted" for hold in holds):
        holds.append({"reason": "work_exhaustion_predictions_ineligible"})
        predictions = []
    if elapsed > selected_policy["deadline_seconds"]:
        holds.append({"reason": "deadline_exceeded"})
    if not models:
        holds.append({"reason": "no_model_passed_independent_support_and_footprint_checks"})
    if not predictions:
        holds.append({"reason": "no_prediction_passed_full_footprint_and_displacement_checks"})
    return _json_safe({"schema": "nexiam.omr.supported-geometry.v1",
                       "status": "proposals_held" if predictions else "held",
                       "policy": selected_policy,
                       "policy_sha256": hashlib.sha256(_canonical(selected_policy)).hexdigest(),
                       "reference_sha256": reference_hash, "capture_sha256": capture_hash,
                       "prior_sha256": _prior_hash(parsed_items),
                       "context_bindings": {key: _context_value(context, key) for key in
                                            ("source_sha256", "reference_sha256", "page_no", "template_version_id",
                                             "native_bundle_sha256", "mapping_sha256", "selected_mapping_sha256",
                                             "config_sha256", "worker_sha256", "frame", "region_manifest_sha256")},
                       "reference_feature_split_frozen_before_capture_matching": True,
                       "capture_circle_observations": [
                           {key: record[key] for key in ("observation_id", "center_px", "radius_px", "uncertainty_px",
                                                         "uncertainty_bound_px", "footprint_px", "supported_sectors",
                                                         "score", "raster_sha256") if key in record}
                           for record in circle_observations],
                       "capture_features": [{"feature_id": feature["feature_id"],
                                             "parent_feature_id": feature.get("parent_feature_id"),
                                             "point_px": feature["point_px"]}
                                            for feature in cap_features],
                       "models": models, "predictions": predictions,
                       "holds": holds, "rejections": rejections,
                       "resources": {"reference_features": len(ref_features), "capture_features": len(cap_features),
                                     "matches": len(matches), "spatial_matches_rejected": len(rejected_spatial_matches),
                                     "spatial_match_rejections": rejected_spatial_matches,
                                     "spatial_match_rejection_counts": {
                                         reason: sum(entry["reason"] == reason for entry in rejected_spatial_matches)
                                         for reason in sorted({entry["reason"] for entry in rejected_spatial_matches})},
                                     "models": len(models),
                                     "elapsed_seconds": elapsed, "deadline_seconds": selected_policy["deadline_seconds"]}})
