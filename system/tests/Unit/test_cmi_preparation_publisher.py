"""Only exact reviewed generations may be changed by operational publication."""
import importlib.util
from pathlib import Path
import tempfile
import unittest
from unittest.mock import patch


class PreparationPublisherTest(unittest.TestCase):
    def setUp(self):
        path = Path(__file__).resolve().parents[2] / "bin/publish-cmi-preparation-release.py"
        spec = importlib.util.spec_from_file_location("preparation_publisher_under_test", path)
        self.operator = importlib.util.module_from_spec(spec)
        spec.loader.exec_module(self.operator)

    def test_another_publishers_replacement_is_never_stopped(self):
        plan = {"services": {name: {"id": "original-" + name} for name in self.operator.ROLES}}
        state = {"created": {}}

        def container(name):
            return {"Id": "foreign-app" if name == "app" else "original-" + name}

        with patch.object(self.operator.b, "check_protected"), patch.object(self.operator, "present", side_effect=container):
            with self.assertRaisesRegex(RuntimeError, "unknown_target_generation:app"):
                self.operator.known_targets(plan, state)

    def test_a_foreign_preparation_worker_cannot_be_adopted_or_removed(self):
        plan = {"services": {name: {"id": "original-" + name} for name in self.operator.ROLES}}
        state = {"created": {}}
        with patch.object(self.operator.b, "check_protected"), patch.object(self.operator, "present", side_effect=lambda name: {"Id": "original-" + name}):
            with self.assertRaisesRegex(RuntimeError, "foreign_worker_generation"):
                self.operator.known_targets(plan, state)

    def test_a_forced_or_oom_stop_does_not_qualify_as_graceful(self):
        for status in ({"Running": False, "ExitCode": 137, "OOMKilled": False}, {"Running": False, "ExitCode": 1, "OOMKilled": True}):
            with self.subTest(status=status), patch.object(self.operator, "present", return_value={"State": status}):
                with self.assertRaisesRegex(RuntimeError, "uncertain_service_stop:queue"):
                    self.operator.stop("queue", 80)

    def test_changed_recipe_is_rejected_even_when_the_reviewed_plan_is_unchanged(self):
        with tempfile.TemporaryDirectory() as directory:
            root = Path(directory)
            authority = root / "authority.json"
            recipe = root / "candidate.json"
            self.operator.b.save(authority, {"preserve_live_data": True})
            self.operator.b.save(recipe, {"environment": {"QUEUE_CONNECTION": "cmi-preparation"}})
            plan = {
                "operator_sha256": self.operator.b.file_sha(Path(self.operator.__file__)),
                "library_sha256": self.operator.b.file_sha(Path(self.operator.b.__file__)),
                "authority": str(authority),
                "authority_sha256": self.operator.b.file_sha(authority),
                "file_guards": {str(recipe): self.operator.b.file_sha(recipe)},
            }
            reviewed = self.operator.b.digest(plan)
            plan["plan_sha256"] = reviewed
            self.operator.b.save(root / "plan.json", plan)
            self.operator.b.save(recipe, {"environment": {"QUEUE_CONNECTION": "default"}})
            with self.assertRaisesRegex(RuntimeError, "recipe_changed"):
                self.operator.verify_plan(root, reviewed)


if __name__ == "__main__":
    unittest.main()
