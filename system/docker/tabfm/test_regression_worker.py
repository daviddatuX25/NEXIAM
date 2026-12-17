from __future__ import annotations

import hashlib
import http.client
import json
import socket
import time
import threading
import unittest
from pathlib import Path
from unittest import mock

import regression_worker as worker


TOKEN = "t" * 40


def config(**overrides):
    values = {
        "signing_secret": TOKEN,
        "execution_enabled": True,
        "input_contract_identity": "test-numeric-matrix-contract",
        "target_definition_identity": "test-reviewed-target-definition",
        "processing_purpose": "unit-test-only",
        "max_context_rows": 10,
        "max_features": 8,
        "max_queries": 10,
        "checkpoint_path": Path(__file__).resolve(),
        "checkpoint_id": worker.EXPECTED_CHECKPOINT_ID,
        "checkpoint_sha256": worker.EXPECTED_CHECKPOINT_SHA256,
        "device": "cpu",
    }
    values.update(overrides)
    return worker.WorkerConfig(**values)


def request_payload(**overrides):
    payload = {
        "protocol": worker.PROTOCOL,
        "request_id": "123e4567-e89b-12d3-a456-426614174000",
        "input_contract_identity": "test-numeric-matrix-contract",
        "target_definition_identity": "test-reviewed-target-definition",
        "processing_purpose": "unit-test-only",
        "feature_keys": ["gwa", "aptitude"],
        "context_exemplars": [
            {"values": [81.5, 0.25], "target_y": 0.125},
            {"values": [74, 0.75], "target_y": 0.875},
        ],
        "queries": [{"values": [79.25, 0.5]}],
    }
    payload.update(overrides)
    return payload


class FakeRegressor:
    def __init__(self, predictions=None):
        self.fit_calls = []
        self.predict_calls = []
        self.predictions = predictions if predictions is not None else [1.75]
        self.predict_error = None


    def fit(self, matrix, targets):
        self.fit_calls.append((matrix.copy(), list(targets)))
        return self

    def predict(self, matrix, *, output_type):
        self.predict_calls.append((matrix.copy(), output_type))
        if self.predict_error is not None:
            raise self.predict_error
        return self.predictions


class RegressionWorkerTest(unittest.TestCase):
    def _runner(self, estimator=None, **config_overrides):
        estimator = estimator or FakeRegressor()
        factory = mock.Mock(return_value=estimator)
        runner = worker.ModelRunner(config(**config_overrides), estimator_factory=factory)
        return runner, estimator, factory

    def _runtime_prerequisites(self):
        return (
            mock.patch.object(worker, "_artifact_sha256", return_value=worker.EXPECTED_CHECKPOINT_SHA256),
            mock.patch.object(worker.importlib.metadata, "version", return_value="9.1.0"),
        )

    def test_decimal_targets_are_preserved_and_predictions_are_not_clipped(self):
        estimator = FakeRegressor(predictions=[1.75])
        runner, _, factory = self._runner(estimator)
        hash_patch, version_patch = self._runtime_prerequisites()
        with hash_patch, version_patch:
            result = worker.evaluate_request(
                request_payload(), raw_body=b"exact body", runner=runner
            )
        self.assertEqual(estimator.fit_calls[0][1], [0.125, 0.875])
        self.assertEqual(estimator.fit_calls[0][0].to_numpy().tolist(), [[81.5, 0.25], [74, 0.75]])
        self.assertEqual(result["predictions"], [1.75])
        self.assertEqual(result["model_provenance"]["model_task"], "regression")
        factory.assert_called_once_with(model_path=str(Path(__file__).resolve()), device="cpu")

    def test_matrix_schema_rejects_extras_and_wrong_protocol_or_identity(self):
        invalid_payloads = [
            request_payload(unexpected=True),
            request_payload(protocol="tabfm-pairwise-v1"),
            request_payload(input_contract_identity="another-contract"),
            request_payload(target_definition_identity=worker.UNRESOLVED_TARGET_DEFINITION),
            request_payload(processing_purpose="another-purpose"),
        ]
        for payload in invalid_payloads:
            with self.subTest(payload=payload):
                with self.assertRaises(worker.RequestValidationError):
                    worker.validate_request(payload, config())

    def test_bool_null_nonfinite_and_width_errors_are_rejected(self):
        cases = [
            request_payload(context_exemplars=[{"values": [True, 0.1], "target_y": 0.2}]),
            request_payload(context_exemplars=[{"values": [None, 0.1], "target_y": 0.2}]),
            request_payload(context_exemplars=[{"values": [float("nan"), 0.1], "target_y": 0.2}]),
            request_payload(context_exemplars=[{"values": [0.1, 0.2], "target_y": float("inf")}]),
            request_payload(queries=[{"values": [False, 0.5]}]),
            request_payload(queries=[{"values": [0.5]}]),
            request_payload(feature_keys=["same", "same"]),
        ]
        for payload in cases:
            with self.subTest(payload=payload):
                with self.assertRaises(worker.RequestValidationError):
                    worker.validate_request(payload, config())

    def test_bounds_reject_without_truncating(self):
        with self.assertRaisesRegex(worker.RequestValidationError, "configured maximum"):
            worker.validate_request(request_payload(queries=[{"values": [1, 2]}] * 11), config())
        with self.assertRaisesRegex(worker.RequestValidationError, "configured maximum"):
            worker.validate_request(request_payload(context_exemplars=[{"values": [1, 2], "target_y": 0}] * 11), config())
        with self.assertRaisesRegex(worker.RequestValidationError, "configured maximum"):
            worker.validate_request(request_payload(feature_keys=[str(i) for i in range(9)]), config())

    def test_context_is_refit_only_when_actual_features_or_targets_change(self):
        runner, estimator, _factory = self._runner()
        hash_patch, version_patch = self._runtime_prerequisites()
        with hash_patch, version_patch:
            first = request_payload()
            worker.evaluate_request(first, raw_body=b"one", runner=runner)
            same_context_different_query = request_payload(queries=[{"values": [12, 14]}])
            worker.evaluate_request(same_context_different_query, raw_body=b"two", runner=runner)
            self.assertEqual(len(estimator.fit_calls), 1)
            changed = request_payload(context_exemplars=[
                {"values": [81.5, 0.25], "target_y": 0.125},
                {"values": [74, 0.75], "target_y": 0.9},
            ])
            worker.evaluate_request(changed, raw_body=b"three", runner=runner)
        self.assertEqual(len(estimator.fit_calls), 2)
        self.assertEqual(len(estimator.predict_calls), 3)

    def test_fit_context_is_invalidated_after_prediction_failure(self):
        estimator = FakeRegressor()
        estimator.predict_error = RuntimeError("synthetic prediction failure")
        runner, _, _factory = self._runner(estimator)
        hash_patch, version_patch = self._runtime_prerequisites()
        with hash_patch, version_patch:
            with self.assertRaises(worker.ExecutionUnavailableError):
                worker.evaluate_request(request_payload(), raw_body=b"bad", runner=runner)
            estimator.predict_error = None
            worker.evaluate_request(request_payload(), raw_body=b"good", runner=runner)
        self.assertEqual(len(estimator.fit_calls), 2)

    def test_malformed_or_nonfinite_predictions_fail_closed(self):
        for predictions in ([float("nan")], [float("inf")], [True], ["2"], [], [[0.2]]):
            with self.subTest(predictions=predictions):
                runner, _, _factory = self._runner(FakeRegressor(predictions=predictions))
                hash_patch, version_patch = self._runtime_prerequisites()
                with hash_patch, version_patch:
                    with self.assertRaises(worker.ExecutionUnavailableError):
                        worker.evaluate_request(request_payload(), raw_body=b"body", runner=runner)

    def test_failed_artifact_or_package_pin_prevents_estimator_factory(self):
        runner, _estimator, factory = self._runner()
        with mock.patch.object(worker, "_artifact_sha256", return_value="bad"):
            with self.assertRaisesRegex(worker.ExecutionUnavailableError, "checkpoint_hash_mismatch"):
                worker.evaluate_request(request_payload(), raw_body=b"bad", runner=runner)
        factory.assert_not_called()

        runner, _estimator, factory = self._runner()
        with mock.patch.object(worker, "_artifact_sha256", return_value=worker.EXPECTED_CHECKPOINT_SHA256), \
                mock.patch.object(worker.importlib.metadata, "version", return_value="9.0.0"):
            with self.assertRaisesRegex(worker.ExecutionUnavailableError, "package_version_mismatch"):
                worker.evaluate_request(request_payload(), raw_body=b"bad", runner=runner)
        factory.assert_not_called()

    def test_config_defaults_keep_execution_disabled_and_unresolved_target_held(self):
        parsed = worker.WorkerConfig.from_environment({})
        self.assertFalse(parsed.execution_enabled)
        held = config(target_definition_identity=worker.UNRESOLVED_TARGET_DEFINITION)
        self.assertEqual(held.execution_hold_reason(), "target_definition_unresolved")


class RegressionHttpContractTest(unittest.TestCase):
    def setUp(self):
        self.estimator = FakeRegressor()
        self.runner = worker.ModelRunner(config(), estimator_factory=mock.Mock(return_value=self.estimator))
        self.server = worker.create_server("127.0.0.1", 0, runner=self.runner)
        self.thread = threading.Thread(target=self.server.serve_forever, daemon=True)
        self.thread.start()
        self.port = self.server.server_address[1]

    def tearDown(self):
        self.server.shutdown()
        self.server.server_close()
        self.thread.join(timeout=2)

    def _request(self, method, path, body=None, *, token=TOKEN, raw_body=None):
        connection = http.client.HTTPConnection("127.0.0.1", self.port, timeout=3)
        headers = {}
        if token is not None:
            headers["Authorization"] = f"Bearer {token}"
        if method == "POST":
            data = raw_body if raw_body is not None else json.dumps(body, allow_nan=False).encode()
            headers["Content-Type"] = "application/json"
            headers["Content-Length"] = str(len(data))
        else:
            data = None
        connection.request(method, path, body=data, headers=headers)
        response = connection.getresponse()
        raw_response = response.read()
        connection.close()
        return response.status, json.loads(raw_response)

    def _runtime_patches(self):
        return (
            mock.patch.object(worker, "_artifact_sha256", return_value=worker.EXPECTED_CHECKPOINT_SHA256),
            mock.patch.object(worker.importlib.metadata, "version", return_value="9.1.0"),
        )

    def test_authentication_denies_before_factory_and_health_load(self):
        status, body = self._request("GET", "/health", token=None)
        self.assertEqual(status, 401)
        self.assertEqual(body, {"error": "unauthorized"})
        status, body = self._request("POST", worker.ENDPOINT, request_payload(), token="wrong-token")
        self.assertEqual(status, 401)
        self.runner._estimator_factory.assert_not_called()

    def test_execution_hold_denies_before_factory_and_reports_unready(self):
        held_runner = worker.ModelRunner(config(execution_enabled=False), estimator_factory=mock.Mock())
        old_server = self.server
        self.server = worker.create_server("127.0.0.1", 0, runner=held_runner)
        self.server_thread = threading.Thread(target=self.server.serve_forever, daemon=True)
        self.server_thread.start()
        self.port = self.server.server_address[1]
        status, body = self._request("GET", "/health")
        self.assertEqual(status, 503)
        self.assertFalse(body["ready"])
        self.assertEqual(body["reason"], "execution_disabled")
        status, body = self._request("POST", worker.ENDPOINT, request_payload())
        self.assertEqual(status, 503)
        self.assertEqual(body["reason"], "execution_disabled")
        held_runner._estimator_factory.assert_not_called()
        old_server.shutdown()
        old_server.server_close()

    def test_health_is_unready_until_successful_fit_and_prediction(self):
        hash_patch, version_patch = self._runtime_patches()
        with hash_patch, version_patch:
            status, body = self._request("GET", "/health")
            self.assertEqual(status, 503)
            self.assertFalse(body["ready"])
            self.assertEqual(body["reason"], "model_not_initialized")
            self.runner._estimator_factory.assert_not_called()

            status, _body = self._request("POST", worker.ENDPOINT, request_payload())
            self.assertEqual(status, 200)
            status, body = self._request("GET", "/health")
        self.assertEqual(status, 200)
        self.assertTrue(body["ready"])
        self.assertEqual(body["model_provenance"]["model_task"], "regression")
        self.runner._estimator_factory.assert_called_once()

    def test_response_digest_is_exact_received_http_body(self):
        raw_body = json.dumps(request_payload(), indent=2, ensure_ascii=False).encode("utf-8")
        hash_patch, version_patch = self._runtime_patches()
        with hash_patch, version_patch:
            status, body = self._request("POST", worker.ENDPOINT, raw_body=raw_body)
        self.assertEqual(status, 200)
        self.assertEqual(body["request_digest"], hashlib.sha256(raw_body).hexdigest())
        self.assertEqual(body["inference_backend"], worker.BACKEND)

    def test_malformed_body_and_oversize_are_rejected_without_truncation(self):
        status, body = self._request("POST", worker.ENDPOINT, raw_body=b"{bad")
        self.assertEqual(status, 400)
        self.assertEqual(body["error"], "invalid_request")
        status, body = self._request(
            "POST",
            worker.ENDPOINT,
            raw_body=b" " * (worker.MAX_HTTP_BODY_BYTES + 1),
        )
        self.assertEqual(status, 400)
        self.assertEqual(body["error"], "invalid_request")
        self.assertTrue(self.runner.try_admit_inference())
        self.runner.release_inference()
        self.runner._estimator_factory.assert_not_called()

    def test_busy_inference_is_rejected_before_model_factory(self):
        self.assertTrue(self.runner.try_admit_inference())
        try:
            status, body = self._request("POST", worker.ENDPOINT, request_payload())
        finally:
            self.runner.release_inference()
        self.assertEqual(status, 503)
        self.assertEqual(body["reason"], "busy")
        self.runner._estimator_factory.assert_not_called()

    def test_slow_drip_upload_hits_absolute_deadline_and_releases_admission(self):
        request = (
            f"POST {worker.ENDPOINT} HTTP/1.1\r\n"
            "Host: 127.0.0.1\r\n"
            f"Authorization: Bearer {TOKEN}\r\n"
            "Content-Type: application/json\r\n"
            "Content-Length: 1000\r\n"
            "Connection: close\r\n\r\n"
        ).encode("ascii")
        connection = socket.create_connection(("127.0.0.1", self.port), timeout=2)
        connection.settimeout(2)
        response = bytearray()
        with mock.patch.object(worker, "UPLOAD_DEADLINE_SECONDS", 0.15):
            connection.sendall(request)
            for _ in range(30):
                try:
                    connection.sendall(b" ")
                except OSError:
                    break
                time.sleep(0.02)
            while True:
                try:
                    chunk = connection.recv(4096)
                except OSError:
                    break
                if not chunk:
                    break
                response.extend(chunk)
        connection.close()

        headers, body = bytes(response).split(b"\r\n\r\n", 1)
        self.assertIn(b" 408 ", headers.split(b"\r\n", 1)[0])
        self.assertEqual(json.loads(body), {"error": "request_timeout"})
        self.runner._estimator_factory.assert_not_called()
        self.assertTrue(self.runner.try_admit_inference())
        self.runner.release_inference()

        hash_patch, version_patch = self._runtime_patches()
        with hash_patch, version_patch:
            status, _body = self._request("POST", worker.ENDPOINT, request_payload())
        self.assertEqual(status, 200)


    def test_unknown_route_is_not_found(self):
        status, body = self._request("GET", "/unknown")
        self.assertEqual(status, 404)
        self.assertEqual(body, {"error": "not_found"})


if __name__ == "__main__":
    unittest.main()
