"""Private, gated HTTP adapter for TabPFN's raw numeric regression API.

This module is intentionally stdlib-only at import time. It is a transport and
runtime adapter, not an approved admissions encoding or a CMI interpretation.
"""

from __future__ import annotations

import hashlib
import hmac
import http.server
import importlib.metadata
import json
import math
import os
import re
import threading
import time
import uuid
from dataclasses import dataclass
from pathlib import Path
from typing import Any, Callable

PROTOCOL = "tabfm-regression-matrix-v1"
ENDPOINT = "/inference/tabpfn-regression"
BACKEND = "tabpfn_pytorch_regression"
EXPECTED_PACKAGE_VERSION = "9.1.0"
EXPECTED_CHECKPOINT_ID = "Prior-Labs/tabpfn_3/tabpfn-v3-regressor-v3_default.ckpt"
EXPECTED_CHECKPOINT_SHA256 = "311ce18d97e9533d8585eaadafe040fbdd8070533209ed8696641dadc97a7301"
UNRESOLVED_TARGET_DEFINITION = "decimal-target-definition-unresolved-v1"
MAX_HTTP_BODY_BYTES = 2_000_000
MAX_CONTEXT_ROWS_LIMIT = 100_000
MAX_FEATURES_LIMIT = 512
MAX_QUERIES_LIMIT = 100_000
UPLOAD_DEADLINE_SECONDS = 5.0
UPLOAD_CHUNK_BYTES = 16_384
SOCKET_READ_TIMEOUT_SECONDS = 5.0


class RequestValidationError(ValueError):
    """A request is malformed or exceeds the configured wire contract."""


class RequestReadTimeout(TimeoutError):
    """An upload exceeded the absolute request-body deadline."""


class ExecutionUnavailableError(RuntimeError):
    """Execution is held by configuration or by unavailable runtime material."""


@dataclass(frozen=True)
class WorkerConfig:
    signing_secret: str
    execution_enabled: bool
    input_contract_identity: str
    target_definition_identity: str
    processing_purpose: str
    max_context_rows: int | None
    max_features: int | None
    max_queries: int | None
    checkpoint_path: Path
    checkpoint_id: str
    checkpoint_sha256: str
    device: str

    @classmethod
    def from_environment(cls, environ: dict[str, str] | None = None) -> "WorkerConfig":
        env = os.environ if environ is None else environ
        return cls(
            signing_secret=env.get("TABPFN_REGRESSION_SIGNING_SECRET", ""),
            execution_enabled=_enabled(env.get("TABPFN_REGRESSION_EXECUTION_ENABLED")),
            input_contract_identity=env.get("TABPFN_REGRESSION_INPUT_CONTRACT_IDENTITY", ""),
            target_definition_identity=env.get("TABPFN_REGRESSION_TARGET_DEFINITION_IDENTITY", ""),
            processing_purpose=env.get("TABPFN_REGRESSION_PROCESSING_PURPOSE", ""),
            max_context_rows=_positive_bounded_int(env.get("TABPFN_REGRESSION_MAX_CONTEXT_ROWS"), MAX_CONTEXT_ROWS_LIMIT),
            max_features=_positive_bounded_int(env.get("TABPFN_REGRESSION_MAX_FEATURES"), MAX_FEATURES_LIMIT),
            max_queries=_positive_bounded_int(env.get("TABPFN_REGRESSION_MAX_QUERIES"), MAX_QUERIES_LIMIT),
            checkpoint_path=Path(env.get("TABPFN_REGRESSION_CHECKPOINT_PATH", "")),
            checkpoint_id=env.get("TABPFN_REGRESSION_CHECKPOINT_ID", ""),
            checkpoint_sha256=env.get("TABPFN_REGRESSION_CHECKPOINT_SHA256", "").lower(),
            device=env.get("TABPFN_REGRESSION_DEVICE", "cpu"),
        )

    def execution_hold_reason(self) -> str | None:
        if len(self.signing_secret.encode("utf-8")) < 32:
            return "signing_secret_not_configured"
        if not self.execution_enabled:
            return "execution_disabled"
        if not self.input_contract_identity.strip():
            return "input_contract_identity_missing"
        if not self.target_definition_identity.strip():
            return "target_definition_identity_missing"
        if self.target_definition_identity == UNRESOLVED_TARGET_DEFINITION:
            return "target_definition_unresolved"
        if not self.processing_purpose.strip():
            return "processing_purpose_missing"
        if not self.max_context_rows or not self.max_features or not self.max_queries:
            return "operational_limits_not_configured"
        if not self.checkpoint_path.is_absolute():
            return "checkpoint_path_must_be_absolute"
        if self.checkpoint_id != EXPECTED_CHECKPOINT_ID:
            return "checkpoint_identity_mismatch"
        if self.checkpoint_sha256 != EXPECTED_CHECKPOINT_SHA256:
            return "checkpoint_hash_pin_mismatch"
        if not self.device.strip():
            return "device_not_configured"
        return None


def _enabled(value: str | None) -> bool:
    return value is not None and value.strip().lower() == "true"


def _positive_bounded_int(value: str | None, maximum: int) -> int | None:
    if value is None or not re.fullmatch(r"[1-9][0-9]*", value):
        return None
    if len(value) > len(str(maximum)):
        return None
    parsed = int(value)
    return parsed if parsed <= maximum else None


def _reject_constant(value: str) -> None:
    raise RequestValidationError(f"JSON constant {value} is not permitted")


def _unique_object(pairs: list[tuple[str, Any]]) -> dict[str, Any]:
    result: dict[str, Any] = {}
    for key, value in pairs:
        if key in result:
            raise RequestValidationError("JSON object contains a duplicate key")
        result[key] = value
    return result


def _strict_object(value: Any, expected_keys: set[str], label: str) -> dict[str, Any]:
    if not isinstance(value, dict):
        raise RequestValidationError(f"{label} must be an object")
    if set(value) != expected_keys:
        raise RequestValidationError(f"{label} must contain exactly the required keys")
    return value


def _nonempty_string(value: Any, label: str) -> str:
    if not isinstance(value, str) or not value.strip():
        raise RequestValidationError(f"{label} must be a non-empty string")
    return value


def _finite_number(value: Any, label: str) -> int | float:
    if isinstance(value, bool) or not isinstance(value, (int, float)):
        raise RequestValidationError(f"{label} must be a JSON number")
    try:
        is_finite = math.isfinite(value)
    except OverflowError:
        is_finite = False
    if not is_finite:
        raise RequestValidationError(f"{label} must be finite")
    return value


def validate_request(payload: Any, config: WorkerConfig) -> dict[str, Any]:
    """Validate and normalize only the exact versioned numeric wire matrix."""
    top = _strict_object(payload, {
        "protocol", "request_id", "input_contract_identity", "target_definition_identity",
        "processing_purpose", "feature_keys", "context_exemplars", "queries",
    }, "request")
    if top["protocol"] != PROTOCOL:
        raise RequestValidationError("protocol is unsupported")
    request_id = top["request_id"]
    if not isinstance(request_id, str):
        raise RequestValidationError("request_id must be a canonical UUID")
    try:
        if str(uuid.UUID(request_id)) != request_id:
            raise ValueError
    except (ValueError, AttributeError):
        raise RequestValidationError("request_id must be a canonical UUID") from None

    for key, expected in (
        ("input_contract_identity", config.input_contract_identity),
        ("target_definition_identity", config.target_definition_identity),
        ("processing_purpose", config.processing_purpose),
    ):
        actual = _nonempty_string(top[key], key)
        if not expected or actual != expected:
            raise RequestValidationError(f"{key} does not match worker configuration")
    if top["target_definition_identity"] == UNRESOLVED_TARGET_DEFINITION:
        raise RequestValidationError("target_definition_identity is unresolved")

    feature_keys = top["feature_keys"]
    if not isinstance(feature_keys, list) or not feature_keys:
        raise RequestValidationError("feature_keys must be a non-empty ordered list")
    if len(feature_keys) > (config.max_features or 0):
        raise RequestValidationError("feature_keys exceeds configured maximum")
    seen: set[str] = set()
    for index, key in enumerate(feature_keys):
        _nonempty_string(key, f"feature_keys[{index}]")
        if key in seen:
            raise RequestValidationError("feature_keys must be unique")
        seen.add(key)

    context = top["context_exemplars"]
    if not isinstance(context, list) or not context:
        raise RequestValidationError("context_exemplars must be a non-empty list")
    if len(context) > (config.max_context_rows or 0):
        raise RequestValidationError("context_exemplars exceeds configured maximum")
    normalized_context: list[dict[str, Any]] = []
    for index, exemplar in enumerate(context):
        row = _strict_object(exemplar, {"values", "target_y"}, f"context_exemplars[{index}]")
        values = _validate_vector(row["values"], len(feature_keys), f"context_exemplars[{index}].values")
        target_y = _finite_number(row["target_y"], f"context_exemplars[{index}].target_y")
        normalized_context.append({"values": values, "target_y": target_y})

    queries = top["queries"]
    if not isinstance(queries, list) or not queries:
        raise RequestValidationError("queries must be a non-empty list")
    if len(queries) > (config.max_queries or 0):
        raise RequestValidationError("queries exceeds configured maximum")
    normalized_queries: list[dict[str, Any]] = []
    for index, query in enumerate(queries):
        row = _strict_object(query, {"values"}, f"queries[{index}]")
        normalized_queries.append({
            "values": _validate_vector(row["values"], len(feature_keys), f"queries[{index}].values")
        })
    return {
        "protocol": PROTOCOL,
        "request_id": request_id,
        "input_contract_identity": top["input_contract_identity"],
        "target_definition_identity": top["target_definition_identity"],
        "processing_purpose": top["processing_purpose"],
        "feature_keys": list(feature_keys),
        "context_exemplars": normalized_context,
        "queries": normalized_queries,
    }


def _validate_vector(value: Any, width: int, label: str) -> list[int | float]:
    if not isinstance(value, list) or len(value) != width:
        raise RequestValidationError(f"{label} must contain exactly {width} numeric values")
    return [_finite_number(number, f"{label}[{index}]") for index, number in enumerate(value)]


def _context_identity(payload: dict[str, Any]) -> bytes:
    body = {
        "feature_keys": payload["feature_keys"],
        "context_exemplars": payload["context_exemplars"],
    }
    canonical = json.dumps(
        body, ensure_ascii=False, allow_nan=False, separators=(",", ":")
    ).encode("utf-8")
    return hashlib.sha256(canonical).digest()


def _artifact_sha256(path: Path) -> str:
    digest = hashlib.sha256()
    with path.open("rb") as stream:
        for chunk in iter(lambda: stream.read(1024 * 1024), b""):
            digest.update(chunk)
    return digest.hexdigest()


def _default_estimator_factory(*, model_path: str, device: str) -> Any:
    # Authentication, the operator switch, and exact local artifact/package
    # validation must succeed before importing the estimator runtime.
    from tabpfn import TabPFNRegressor

    return TabPFNRegressor(model_path=model_path, device=device)


class ModelRunner:
    """One serially accessed real TabPFN regressor with exact fit-context reuse."""

    def __init__(
        self,
        config: WorkerConfig | None = None,
        *,
        estimator_factory: Callable[..., Any] | None = None,
    ) -> None:
        self.config = config or WorkerConfig.from_environment()
        self._estimator_factory = estimator_factory or _default_estimator_factory
        self._lock = threading.Lock()
        self._inference_admission = threading.BoundedSemaphore(1)
        self._estimator: Any | None = None
        self._fitted_context: bytes | None = None
        self._provenance: dict[str, str] | None = None
        self._model_ready = False

    def _check_runtime_prerequisites(self) -> dict[str, str]:
        hold = self.config.execution_hold_reason()
        if hold is not None:
            raise ExecutionUnavailableError(hold)
        path = self.config.checkpoint_path
        try:
            if not path.is_file():
                raise ExecutionUnavailableError("checkpoint_file_missing")
            actual_sha = _artifact_sha256(path)
        except OSError:
            raise ExecutionUnavailableError("checkpoint_file_unreadable") from None
        if actual_sha != EXPECTED_CHECKPOINT_SHA256 or actual_sha != self.config.checkpoint_sha256:
            raise ExecutionUnavailableError("checkpoint_hash_mismatch")
        try:
            package_version = importlib.metadata.version("tabpfn")
        except importlib.metadata.PackageNotFoundError:
            raise ExecutionUnavailableError("tabpfn_package_missing") from None
        except Exception:
            raise ExecutionUnavailableError("tabpfn_package_version_unavailable") from None
        if package_version != EXPECTED_PACKAGE_VERSION:
            raise ExecutionUnavailableError("tabpfn_package_version_mismatch")
        return {
            "package": "tabpfn",
            "package_version": package_version,
            "model_task": "regression",
            "checkpoint_identity": EXPECTED_CHECKPOINT_ID,
            "checkpoint_sha256": actual_sha,
        }

    def runtime_prerequisite_hold_reason(self) -> str | None:
        try:
            self._check_runtime_prerequisites()
        except ExecutionUnavailableError as error:
            return str(error)
        return None

    def _load_locked(self) -> dict[str, str]:
        if self._estimator is not None and self._provenance is not None:
            return self._provenance
        provenance = self._check_runtime_prerequisites()
        try:
            estimator = self._estimator_factory(
                model_path=str(self.config.checkpoint_path),
                device=self.config.device,
            )
        except Exception:
            self._fitted_context = None
            self._model_ready = False
            raise ExecutionUnavailableError("model_initialization_failed") from None
        self._estimator = estimator
        self._provenance = provenance
        return provenance

    def readiness(self) -> dict[str, str] | None:
        if self._model_ready:
            return self._provenance
        return None

    def try_admit_inference(self) -> bool:
        return self._inference_admission.acquire(blocking=False)

    def release_inference(self) -> None:
        self._inference_admission.release()

    def predict(self, payload: dict[str, Any]) -> tuple[list[float], dict[str, str]]:
        identity = _context_identity(payload)
        feature_keys = payload["feature_keys"]
        context_rows = [row["values"] for row in payload["context_exemplars"]]
        targets = [row["target_y"] for row in payload["context_exemplars"]]
        query_rows = [row["values"] for row in payload["queries"]]
        with self._lock:
            try:
                provenance = self._load_locked()
                import pandas as pd

                if self._fitted_context != identity:
                    context_frame = pd.DataFrame(context_rows, columns=feature_keys)
                    self._estimator.fit(context_frame, targets)
                    self._fitted_context = identity
                query_frame = pd.DataFrame(query_rows, columns=feature_keys)
                raw_predictions = self._estimator.predict(query_frame, output_type="mean")
                predictions = _validated_predictions(raw_predictions, len(query_rows))
                self._model_ready = True
                return predictions, provenance
            except ExecutionUnavailableError:
                self._fitted_context = None
                self._model_ready = False
                raise
            except Exception:
                self._fitted_context = None
                self._model_ready = False
                raise ExecutionUnavailableError("model_execution_failed") from None


def _validated_predictions(value: Any, expected_count: int) -> list[float]:
    if hasattr(value, "tolist"):
        value = value.tolist()
    if not isinstance(value, (list, tuple)) or len(value) != expected_count:
        raise ExecutionUnavailableError("model_prediction_shape_invalid")
    predictions: list[float] = []
    for item in value:
        if isinstance(item, (list, tuple)):
            raise ExecutionUnavailableError("model_prediction_shape_invalid")
        if isinstance(item, bool) or not isinstance(item, (int, float)):
            raise ExecutionUnavailableError("model_prediction_not_numeric")
        prediction = float(item)
        if not math.isfinite(prediction):
            raise ExecutionUnavailableError("model_prediction_not_finite")
        predictions.append(prediction)
    return predictions


def evaluate_request(
    payload: Any,
    *,
    raw_body: bytes | bytearray,
    runner: ModelRunner,
) -> dict[str, Any]:
    normalized = validate_request(payload, runner.config)
    predictions, provenance = runner.predict(normalized)
    return {
        "status": "evaluated",
        "protocol": PROTOCOL,
        "request_id": normalized["request_id"],
        "request_digest": hashlib.sha256(raw_body).hexdigest(),
        "input_contract_identity": normalized["input_contract_identity"],
        "target_definition_identity": normalized["target_definition_identity"],
        "processing_purpose": normalized["processing_purpose"],
        "predictions": predictions,
        "inference_backend": BACKEND,
        "model_provenance": provenance,
    }


def _authorized(headers: Any, config: WorkerConfig) -> bool:
    expected = config.signing_secret
    authorization = headers.get("Authorization", "")
    if len(expected.encode("utf-8")) < 32 or not authorization.startswith("Bearer "):
        return False
    supplied = authorization[7:]
    return hmac.compare_digest(supplied.encode("utf-8"), expected.encode("utf-8"))


class RegressionRequestHandler(http.server.BaseHTTPRequestHandler):
    """Authenticated, bounded JSON adapter; never logs request headers or bodies."""

    server_version = "NEXIAM-TabPFN-Regression/1.0"
    runner: ModelRunner

    def setup(self) -> None:
        super().setup()
        self.connection.settimeout(SOCKET_READ_TIMEOUT_SECONDS)

    def _read_bounded_body(self, size: int) -> bytearray:
        deadline = time.monotonic() + UPLOAD_DEADLINE_SECONDS
        body = bytearray()
        while len(body) < size:
            remaining = deadline - time.monotonic()
            if remaining <= 0:
                raise RequestReadTimeout from None
            self.connection.settimeout(min(remaining, SOCKET_READ_TIMEOUT_SECONDS))
            try:
                chunk = self.rfile.read1(min(UPLOAD_CHUNK_BYTES, size - len(body)))
            except TimeoutError:
                self.connection.settimeout(SOCKET_READ_TIMEOUT_SECONDS)
                raise RequestReadTimeout from None
            if not chunk:
                raise RequestValidationError("request body ended before Content-Length")
            body.extend(chunk)
        return body


    def _send_json(self, status: int, body: dict[str, Any]) -> None:
        encoded = json.dumps(body, allow_nan=False, separators=(",", ":")).encode("utf-8")
        self.send_response(status)
        self.send_header("Content-Type", "application/json; charset=utf-8")
        self.send_header("Content-Length", str(len(encoded)))
        self.end_headers()
        self.wfile.write(encoded)

    def _authorized_or_deny(self) -> bool:
        if not _authorized(self.headers, self.runner.config):
            self._send_json(401, {"error": "unauthorized"})
            return False
        return True

    def do_GET(self) -> None:
        if self.path != "/health":
            self._send_json(404, {"error": "not_found"})
            return
        if not self._authorized_or_deny():
            return
        hold = self.runner.config.execution_hold_reason()
        if hold is None:
            hold = self.runner.runtime_prerequisite_hold_reason()
        if hold is not None:
            self._send_json(503, {"status": "unavailable", "ready": False, "reason": hold})
            return
        provenance = self.runner.readiness()
        if provenance is None:
            self._send_json(
                503,
                {"status": "unavailable", "ready": False, "reason": "model_not_initialized"},
            )
            return
        self._send_json(200, {
            "status": "ready",
            "ready": True,
            "inference_backend": BACKEND,
            "model_provenance": provenance,
        })

    def do_POST(self) -> None:
        if self.path != ENDPOINT:
            self._send_json(404, {"error": "not_found"})
            return
        if not self._authorized_or_deny():
            return
        hold = self.runner.config.execution_hold_reason()
        if hold is not None:
            self._send_json(503, {"status": "unavailable", "reason": hold})
            return
        if not self.runner.try_admit_inference():
            self._send_json(503, {"status": "unavailable", "reason": "busy"})
            return
        try:
            try:
                content_length = self.headers.get("Content-Length")
                if (
                    content_length is None
                    or len(content_length) > len(str(MAX_HTTP_BODY_BYTES))
                    or not re.fullmatch(r"[0-9]+", content_length)
                ):
                    raise RequestValidationError(
                        "Content-Length is required and must be a positive bounded integer"
                    )
                size = int(content_length)
                if size <= 0 or size > MAX_HTTP_BODY_BYTES:
                    raise RequestValidationError(
                        "request body must be between 1 and 2000000 bytes"
                    )
                raw_body = self._read_bounded_body(size)
                payload = json.loads(
                    raw_body.decode("utf-8"),
                    parse_constant=_reject_constant,
                    object_pairs_hook=_unique_object,
                )
                response = evaluate_request(payload, raw_body=raw_body, runner=self.runner)
            except RequestReadTimeout:
                self.connection.settimeout(SOCKET_READ_TIMEOUT_SECONDS)
                self._send_json(408, {"error": "request_timeout"})
                return
            except (RequestValidationError, UnicodeDecodeError, json.JSONDecodeError) as error:
                self._send_json(400, {"error": "invalid_request", "message": str(error)})
                return
            except ExecutionUnavailableError as error:
                self._send_json(503, {"status": "unavailable", "reason": str(error)})
                return
            except Exception:
                self._send_json(503, {"status": "unavailable", "reason": "execution_failed"})
                return
            self._send_json(200, response)
        finally:
            self.runner.release_inference()

    def log_message(self, _format: str, *_args: Any) -> None:
        return


def create_server(
    host: str | None = None,
    port: int | None = None,
    *,
    runner: ModelRunner | None = None,
) -> http.server.ThreadingHTTPServer:
    server_host = host if host is not None else os.environ.get("TABPFN_REGRESSION_HOST", "127.0.0.1")
    server_port = port if port is not None else int(os.environ.get("TABPFN_REGRESSION_PORT", "8102"))
    handler = type("ConfiguredRegressionRequestHandler", (RegressionRequestHandler,), {
        "runner": runner or ModelRunner(),
    })
    return http.server.ThreadingHTTPServer((server_host, server_port), handler)


def main() -> None:
    server = create_server()
    print(
        f"Regression matrix HTTP listening on {server.server_address[0]}:{server.server_address[1]}",
        flush=True,
    )
    try:
        server.serve_forever()
    except KeyboardInterrupt:
        pass
    finally:
        server.server_close()


if __name__ == "__main__":
    main()
