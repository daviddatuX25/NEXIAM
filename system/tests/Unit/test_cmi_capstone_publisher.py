"""Safety boundaries and durable journal behavior of the capstone publisher."""
import importlib.util
import json
from pathlib import Path
import tempfile
import unittest


class CapstonePublisherTest(unittest.TestCase):
    def setUp(self):
        path = Path(__file__).resolve().parents[2] / "bin/publish-cmi-capstone-release.py"
        spec = importlib.util.spec_from_file_location("capstone_publisher_under_test", path)
        self.operator = importlib.util.module_from_spec(spec)
        spec.loader.exec_module(self.operator)
        self.directory = tempfile.TemporaryDirectory()
        self.root = Path(self.directory.name)

    def tearDown(self):
        self.directory.cleanup()

    def worker(self, arguments):
        prefix = "if [ -e /var/www/html/storage/.document-demo-restore-in-progress ]; then echo 'restore marker present; refusing queue startup' >&2; exit 1; fi; mkdir -p /tmp/nexiam-document-demo/cache /tmp/nexiam-document-demo/views && exec php artisan queue:work "
        return {"Config": {"Entrypoint": ["docker-php-entrypoint"], "Cmd": ["sh", "-c", prefix + arguments]}}

    def test_quoted_force_and_shell_expansion_cannot_bypass_maintenance(self):
        for arguments in ('"--force"', "--force=1", '"${WORKER_ARGUMENTS}"', "--sleep=1; php artisan unsafe:work"):
            with self.subTest(arguments=arguments):
                with self.assertRaises(RuntimeError):
                    self.operator.validate_worker(self.worker(arguments))
        self.operator.validate_worker(self.worker("--sleep=1 --tries=1 --timeout=80"))

    def test_an_additional_command_before_the_worker_is_not_a_supported_wrapper(self):
        value = self.worker("--sleep=1")
        value["Config"]["Cmd"][2] = "php artisan unsafe:work; " + value["Config"]["Cmd"][2]
        with self.assertRaises(RuntimeError):
            self.operator.validate_worker(value)

    def test_nested_rehearsal_storage_is_rejected_before_external_inspection(self):
        fixture = self.root / "cmi-capstone-operator-rehearsal-1234abcd"
        fixture.mkdir(mode=0o700)
        self.operator.ROOT = fixture / "operator"
        self.operator.MODE = "rehearsal"
        targets = {"app": {"Id": "fixture-app", "Mounts": [
            {"Destination": "/var/www/html/storage", "Type": "bind", "Source": str(fixture / "runtime-storage"), "RW": True},
            {"Destination": "/var/www/html/storage/framework", "Type": "bind", "Source": "/production/storage/framework", "RW": True},
        ]}}
        with self.assertRaisesRegex(RuntimeError, "nested_rehearsal_storage_mount_refused"):
            self.operator.validate_rehearsal_storage(targets)

    def test_half_written_deterministic_temp_file_does_not_poison_future_journals(self):
        path = self.root / "state.json"
        path.write_text('{"phase":"prepared"}')
        abandoned = self.root / "state.json.new"
        abandoned.write_text('{"phase":')
        self.operator.save(path, {"phase": "fenced-failed", "completed_data": ["migration"]})
        self.assertEqual(json.loads(path.read_text()), {"phase": "fenced-failed", "completed_data": ["migration"]})
        self.assertEqual(abandoned.read_text(), '{"phase":')
        self.assertEqual(path.stat().st_mode & 0o777, 0o600)

    def test_founder_scope_and_plan_alone_do_not_waive_producer_custody_or_tam_gates(self):
        journal = self.root / "coordination.json"
        self.operator.JOURNAL = journal
        self.operator.MODE = "production"
        self.operator.save(journal, {self.operator.WINDOW_KEY: {
            "state": "reviewed-cmi-capstone-publication-window",
            "feature_commit": self.operator.SOURCE_COMMIT,
            "packet_sha256": self.operator.PACKET_DIGEST,
            "acknowledgment_received": True,
            "reviewed_plan_sha256": "reviewed-plan",
            "all_writer_exclusion_acknowledged": True,
        }})
        with self.assertRaisesRegex(RuntimeError, "current_producer_custody_tam_and_paired_recovery_acks_required"):
            self.operator.hold(True, "reviewed-plan")

    def test_intake_enablement_refuses_missing_or_already_enabled_predecessors(self):
        for environment in ([], ["EDUCATION_CATALOG_INTAKE_ENABLED=true"]):
            with self.subTest(environment=environment):
                container = {
                    "Id": "fixture", "Image": "fixture-image",
                    "Config": {"Env": environment, "Labels": {}, "Hostname": "fixture"},
                    "HostConfig": {}, "Mounts": [],
                    "NetworkSettings": {"Networks": {}},
                }
                with self.assertRaisesRegex(RuntimeError, "explicit_false_intake_predecessor_required"):
                    self.operator.expected_runtime(container, {}, enable_intake=True)

    def test_catalog_count_cannot_hide_a_repeated_source_identity(self):
        row = {"id": 1, "version": 2, "category": "strands",
               "source_namespace": "application-suggestions.json#shs",
               "source_key": "legacy-strand-stem"}
        self.operator.INPUTS = {"_packet": {"bounded_data": {"selectable_sources": [row] * 564}}}
        with self.assertRaisesRegex(RuntimeError, "duplicate_reviewed_selectable_identity"):
            self.operator.verified_intake_catalog()

    def test_catalog_review_rejects_missing_expected_versions_before_probing(self):
        rows = [{"id": index + 1, "version": 2, "category": "previous_courses",
                 "source_namespace": "heida.ched.gov.ph/hei-directory/1#programs",
                 "source_key": "reviewed-source-" + str(index)} for index in range(564)]
        rows[523]["version"] = 0
        self.operator.INPUTS = {"_packet": {"bounded_data": {"selectable_sources": rows}}}
        with self.assertRaisesRegex(RuntimeError, "positive_scoped_catalog_identity_required"):
            self.operator.verified_intake_catalog()

    def test_source_only_packet_cannot_enable_managed_intake(self):
        root = self.root / "operator"
        root.mkdir(mode=0o700)
        packet = {
            "phase": "source",
            "source": {"commit": self.operator.SOURCE_COMMIT},
            "assets": {"manifest_sha256": self.operator.MANIFEST},
            "bounded_data": {
                "activation_manifest": [],
                "intake_flag": "enable reviewed exact 14 SHS + 550 bachelor sources",
                "migration": self.operator.MIGRATION,
                "new_reference_active": 0,
            },
        }
        self.operator.PACKET_DIGEST = self.operator.digest(packet)
        packet["packet_sha256"] = self.operator.PACKET_DIGEST
        packet_path = self.root / "packet.json"
        authority_path = self.root / "authority.json"
        inputs_path = self.root / "inputs.json"
        self.operator.save(packet_path, packet)
        self.operator.save(authority_path, {
            "packet_sha256": self.operator.PACKET_DIGEST,
            "selected": "Execute approved education closure",
            "phase": "source", "waived_safety_checks": False,
        })
        self.operator.save(inputs_path, {
            "format": "cmi-capstone-publication-input-v1", "phase": "source",
            "root": str(root), "project": "nexiam-cmi-capstone-rehearsal-1234abcd",
            "mode": "rehearsal", "authority": str(authority_path), "packet": str(packet_path),
        })
        with self.assertRaisesRegex(RuntimeError, "exact_education_closure_phase_required"):
            self.operator.configure(inputs_path, self.operator.file_sha(inputs_path))

    def test_rollback_manifest_never_overwrites_the_candidate_manifest(self):
        assets = self.root / "assets"
        chunks = assets / "assets"
        chunks.mkdir(parents=True)
        (assets / "manifest.json").write_text('{"generation":"candidate"}')
        (chunks / "app-content.js").write_text("immutable-chunk")
        old_manifest = self.root / "old-manifest.json"
        old_manifest.write_text('{"generation":"predecessor"}')
        rollback = self.root / "rollback-assets"

        self.operator.stage_rollback_assets(assets, rollback, old_manifest)

        self.assertEqual((assets / "manifest.json").read_text(), '{"generation":"candidate"}')
        self.assertEqual((rollback / "manifest.json").read_text(), '{"generation":"predecessor"}')
        self.assertEqual((assets / "assets/app-content.js").read_text(), "immutable-chunk")
        self.assertEqual((rollback / "assets/app-content.js").read_text(), "immutable-chunk")

    def test_empty_dns_representations_match_but_custom_dns_remains_protected(self):
        baseline = {
            "Id": "fixture", "Image": "fixture-image",
            "Config": {"Env": [], "Labels": {}, "Hostname": "fixture"},
            "HostConfig": {"Dns": [], "DnsOptions": [], "DnsSearch": []},
            "Mounts": [], "NetworkSettings": {"Networks": {}},
        }
        created = json.loads(json.dumps(baseline))
        created["HostConfig"].update({"Dns": None, "DnsOptions": None, "DnsSearch": None})
        self.assertEqual(self.operator.normal(baseline), self.operator.normal(created))
        created["HostConfig"]["Dns"] = ["192.0.2.53"]
        self.assertNotEqual(self.operator.normal(baseline), self.operator.normal(created))


if __name__ == "__main__":
    unittest.main()
