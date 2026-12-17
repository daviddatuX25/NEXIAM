#!/usr/bin/env python3
"""Prepare and operate a pinned, source-only admission-photo successor.

No command builds, resets data, changes assent/policy, or writes through mounted
source/assets. Runtime rollback preserves the exact selected predecessor source;
photo migrations are additive and intentionally retained.
"""
from __future__ import annotations

import argparse
import contextlib
import copy
import fcntl
import hashlib
import importlib.util
import json
import os
from pathlib import Path
import runpy
import shlex
import stat
import subprocess
import sys
import time
from typing import Any, Iterator

HERE = Path(__file__).absolute().parent
SYSTEM = HERE.parent
CACHE = SYSTEM / ".cache"
R2 = CACHE / "unified-source-release-20261101-r2"
CURRENT_OMR = CACHE / "unified-source-release-20261102-omr-r2"
CURRENT_OMR_PLAN = CURRENT_OMR / "plan.private.json"
CURRENT_OMR_STATE = CURRENT_OMR / "state.private.json"
CURRENT_OMR_PROVENANCE = CURRENT_OMR / "provenance.private.json"
PREDECESSOR_PHOTO = CACHE / "photo-current-omr-successor"
PHOTO = CACHE / "photo-terminal-successor"
SELF = Path(__file__).absolute()
PHOTO_PLAN = PHOTO / "plan.private.json"
PHOTO_AUTHORITY = PHOTO / "authority.private.json"
JOURNAL = PHOTO / "photo-successor.private.json"
PREDECESSOR_PHOTO_PLAN = PREDECESSOR_PHOTO / "plan.private.json"
PREDECESSOR_PHOTO_AUTHORITY = PREDECESSOR_PHOTO / "authority.private.json"
PREDECESSOR_PHOTO_STATE = PREDECESSOR_PHOTO / "state.private.json"
PREDECESSOR_PHOTO_JOURNAL = PREDECESSOR_PHOTO / "photo-successor.private.json"
BASE_RUNTIME_COMMIT = "b325af2a782523dba25edc9736c08aefea81f20f"
TERMINAL_BASE_SOURCE_COMMIT = "10ff8ed201ca2450f6de7ccdf93d78453ebf4c0f"
PHOTO_RECOVERY_SOURCE_COMMIT = "46ce1d15bb0f265e45444da837535c2c33a06e5c"
PHOTO_SOURCE_COMMIT = "0c96a008396314b9eb4e9f1a1db46be72d795e23"
PHOTO_OMR_MERGE_MANIFEST = CACHE / "photo-omr-source-merge" / "merge-manifest.json"
PHOTO_OMR_MERGE_MANIFEST_SHA256 = "d9be272ac5a750801c6e945e7e4661674708d92f3e70fa614c2c724579016403"
CURRENT_OMR_OPERATOR_PATH = "system/bin/publish-omr-source-successor.py"
CURRENT_OMR_OPERATOR_SHA256 = "2d0d3104d51768e6864639c269095e4fb096f2d9dd8025a502b251a074d42701"
BASE_R2_STATE_SHA256 = "028bc04cbdd92be98b64a607f9bc67fb35f06fa2e730c85ba83d102f06b82288"
SERVICES = ("app", "queue", "document-maintenance")
FLOOR_BYTES = 2 * 1024 * 1024 * 1024
FLOOR_INODES = 10_000
MIGRATION_DIR = "system/database/migrations"
SCHEMA_HELPER = HERE / "photo-successor-schema.py"


class Refusal(Exception):
    """An exact source/runtime/schema precondition could not be established."""


def require(ok: bool, message: str) -> None:
    if not ok:
        raise Refusal(message)


def load_schema_helper() -> dict[str, Any]:
    spec = importlib.util.spec_from_file_location("photo_successor_schema", SCHEMA_HELPER)
    require(spec is not None and spec.loader is not None, "Photo migration schema classifier unavailable")
    module = importlib.util.module_from_spec(spec)
    spec.loader.exec_module(module)
    return vars(module)


SCHEMA = load_schema_helper()
MIGRATIONS: tuple[str, ...] = tuple(SCHEMA["MIGRATIONS"])


def sha_bytes(data: bytes) -> str:
    return hashlib.sha256(data).hexdigest()


def no_links(path: Path) -> None:
    for part in (path, *path.parents):
        require(not part.is_symlink(), "Symlinked protected path refused")


def read_regular(path: Path, max_bytes: int | None = None) -> bytes:
    no_links(path)
    before = path.stat(follow_symlinks=False)
    require(stat.S_ISREG(before.st_mode), "Protected input is not a regular file")
    if max_bytes is not None:
        require(before.st_size <= max_bytes, "Protected input exceeds its size limit")
    data = path.read_bytes()
    after = path.stat(follow_symlinks=False)
    require((before.st_dev, before.st_ino, before.st_size, before.st_mtime_ns, before.st_ctime_ns) ==
            (after.st_dev, after.st_ino, after.st_size, after.st_mtime_ns, after.st_ctime_ns),
            "Protected input changed while being read")
    return data


def sha(path: Path) -> str:
    return sha_bytes(read_regular(path))

def require_headroom(additional_bytes: int, additional_inodes: int) -> None:
    available = os.statvfs(CACHE)
    require(available.f_bavail * available.f_frsize >= FLOOR_BYTES + additional_bytes and
            available.f_favail >= FLOOR_INODES + additional_inodes,
            "Cache filesystem reserve would fall below 2 GiB/10k inodes")


def secure_file(path: Path) -> None:
    no_links(path)
    info = path.stat(follow_symlinks=False)
    require(stat.S_ISREG(info.st_mode) and info.st_uid == os.getuid() and stat.S_IMODE(info.st_mode) == 0o600,
            "Protected authority must be operator-owned mode 0600")


def json_bytes(value: Any) -> bytes:
    return (json.dumps(value, sort_keys=True, indent=2) + "\n").encode()


def atomic_write(path: Path, data: bytes) -> None:
    no_links(path.parent)
    temporary = path.with_name("." + path.name + "." + str(os.getpid()) + ".tmp")
    fd = os.open(temporary, os.O_WRONLY | os.O_CREAT | os.O_EXCL | os.O_NOFOLLOW, 0o600)
    try:
        with os.fdopen(fd, "wb") as stream:
            stream.write(data)
            stream.flush()
            os.fsync(stream.fileno())
        os.replace(temporary, path)
        fd = os.open(path.parent, os.O_RDONLY | os.O_DIRECTORY | os.O_NOFOLLOW)
        try:
            os.fsync(fd)
        finally:
            os.close(fd)
    finally:
        if temporary.exists():
            temporary.unlink()


def save_journal(journal: dict[str, Any]) -> None:
    atomic_write(JOURNAL, json_bytes(journal))


def read_json(path: Path) -> dict[str, Any]:
    value = json.loads(read_regular(path))
    require(isinstance(value, dict), "Protected JSON authority is not an object")
    return value


def frozen_publisher() -> dict[str, Any]:
    matched_operator = SYSTEM / CURRENT_OMR_OPERATOR_PATH.removeprefix("system/")
    no_links(matched_operator)
    require(sha(matched_operator) == CURRENT_OMR_OPERATOR_SHA256,
            "Matched OMR native loader differs from its reviewed source pin")
    omr = runpy.run_path(str(matched_operator), run_name="photo_successor_matched_omr")
    publisher = omr["native_tools"]()
    omr_args = argparse.Namespace(
        release=str(CURRENT_OMR), plan_sha256=sha(CURRENT_OMR_PLAN)
    )
    release, _plan, _state = omr["load_release"](omr_args, publisher)
    require(release == CURRENT_OMR,
            "Matched OMR loader selected an unexpected current release root")
    publisher["PHOTO_NATIVE_LOCK_ROOT"] = CURRENT_OMR
    return publisher


@contextlib.contextmanager
def locks(publisher: dict[str, Any]) -> Iterator[None]:
    # Share the exact selected native activation lock without writing inside its source.
    with publisher["locks"](publisher["PHOTO_NATIVE_LOCK_ROOT"]):
        lock = CACHE / ".photo-successor.lock"
        fd = os.open(lock, os.O_CREAT | os.O_RDWR | os.O_NOFOLLOW, 0o600)
        try:
            info = os.fstat(fd)
            require(info.st_uid == os.getuid() and stat.S_IMODE(info.st_mode) == 0o600,
                    "Photo successor lock identity/mode drift")
            fcntl.flock(fd, fcntl.LOCK_EX | fcntl.LOCK_NB)
            yield
        finally:
            os.close(fd)



def terminal_photo_authority(
    publisher: dict[str, Any], args: argparse.Namespace
) -> tuple[dict[str, Any], dict[str, Any], dict[str, Any]]:
    protected = (
        CURRENT_OMR_PLAN, CURRENT_OMR_STATE, CURRENT_OMR_PROVENANCE,
        PREDECESSOR_PHOTO_PLAN, PREDECESSOR_PHOTO_AUTHORITY,
        PREDECESSOR_PHOTO_STATE, PREDECESSOR_PHOTO_JOURNAL,
    )
    for path in protected:
        secure_file(path)
    require(sha(CURRENT_OMR_PLAN) == args.plan_sha256 and
            sha(CURRENT_OMR_PROVENANCE) == args.authority_sha256 and
            sha(R2 / "plan.private.json") == args.base_plan_sha256 and
            sha(CURRENT_OMR_STATE) == args.base_state_sha256 and
            sha(PREDECESSOR_PHOTO_PLAN) == args.predecessor_photo_plan_sha256 and
            sha(PREDECESSOR_PHOTO_AUTHORITY) == args.predecessor_photo_authority_sha256 and
            sha(PREDECESSOR_PHOTO_JOURNAL) == args.predecessor_photo_journal_sha256 and
            sha(PREDECESSOR_PHOTO_STATE) == args.predecessor_photo_state_sha256,
            "Explicit OMR and terminal-PHOTO predecessor pins differ")
    omr_plan = read_json(CURRENT_OMR_PLAN)
    omr_state = read_json(CURRENT_OMR_STATE)
    provenance = read_json(CURRENT_OMR_PROVENANCE)
    successor = omr_plan.get("omr_successor")
    no_links(PHOTO_OMR_MERGE_MANIFEST)
    require(sha(PHOTO_OMR_MERGE_MANIFEST) == PHOTO_OMR_MERGE_MANIFEST_SHA256,
            "Reviewed current OMR source-projection manifest pin differs")
    source_merge = read_json(PHOTO_OMR_MERGE_MANIFEST)
    lineage = source_merge.get("source_lineage", {})
    require(source_merge.get("format") == "photo-omr-source-merge-v1" and
            source_merge.get("baseline_commit") == BASE_RUNTIME_COMMIT and
            source_merge.get("omr_source_commit") == successor.get("source_commit") and
            source_merge.get("photo_commit") == PHOTO_SOURCE_COMMIT and
            omr_plan.get("format") == "unified-source-release-v1" and
            omr_plan.get("commit") == "33fde0e218d974eb753ced9c48567e5958aa9868" and
            omr_plan.get("base_r2_plan_sha256") == args.base_plan_sha256 and
            omr_plan.get("base_r2_state_sha256") == BASE_R2_STATE_SHA256 and
            omr_state.get("format") == "unified-source-release-state-v1" and
            omr_state.get("phase") == "candidate-live" and
            omr_state.get("plan_sha256") == args.plan_sha256 and
            provenance.get("format") == "unified-frontend-successor-provenance-v1" and
            isinstance(successor, dict) and successor.get("format") == "omr-source-successor-v1" and
            successor.get("source_commit") == omr_plan.get("commit") and
            successor.get("new_manifest_sha256") == omr_plan.get("manifest_sha256") ==
            args.omr_manifest_sha256 and
            successor.get("candidate_source_tree_sha256") ==
            omr_plan["artifact_pins"].get(str(CURRENT_OMR / "candidate-source")) and
            successor.get("candidate_asset_tree_sha256") ==
            omr_plan["artifact_pins"].get(str(CURRENT_OMR / "candidate-assets")) and
            set(successor.get("source_delta", [])) == set(lineage.get("omr_delta_paths", [])) and
            set(omr_state.get("candidate_ids", {})) == set(SERVICES),
            "Current OMR plan/state/provenance lineage differs")
    publisher["inputs"](omr_plan)
    omr_source = CURRENT_OMR / "candidate-source"
    omr_assets = CURRENT_OMR / "candidate-assets"
    require(publisher["digest"](publisher["tree"](omr_source)) ==
            successor.get("candidate_source_tree_sha256") and
            publisher["digest"](publisher["tree"](omr_assets)) ==
            successor.get("candidate_asset_tree_sha256") and
            sha(omr_assets / "manifest.json") == args.omr_manifest_sha256 and
            isinstance(successor.get("source_allowlist"), list) and
            isinstance(successor.get("source_delta"), list) and
            set(successor["source_delta"]) == set(lineage.get("omr_delta_paths", [])) and
            {"system/" + item["path"] for item in successor["source_allowlist"]
             if isinstance(item, dict) and isinstance(item.get("path"), str)} <=
            set(successor["source_delta"]),
            "Current OMR source/assets closure or allowlist differs from reviewed lineage")
    old_plan = read_json(PREDECESSOR_PHOTO_PLAN)
    old_authority = read_json(PREDECESSOR_PHOTO_AUTHORITY)
    old_state = read_json(PREDECESSOR_PHOTO_STATE)
    old_journal = read_json(PREDECESSOR_PHOTO_JOURNAL)
    require(sha_bytes(migration_blob(
                PHOTO_RECOVERY_SOURCE_COMMIT, "system/bin/publish-photo-successor.py")) ==
            "1bce8702849263b3a190033f17b4595af33f2daf13deb2afa853de5d2614c4b9",
            "Trusted historical PHOTO operator blob does not match the immutable authority pin")
    require(old_plan.get("format") == "photo-successor-plan-v1" and
            old_authority.get("format") == "photo-successor-authority-v1" and
            old_journal.get("format") == "photo-successor-journal-v1" and
            old_journal.get("transaction_id") == args.predecessor_photo_transaction_id and
            old_journal.get("candidate_commit") == args.predecessor_photo_candidate_commit ==
            PHOTO_RECOVERY_SOURCE_COMMIT and
            old_journal.get("release_path") == str(PREDECESSOR_PHOTO) and
            old_journal.get("predecessor_mode") == "current-omr" and
            old_journal.get("predecessor_plan_sha256") == args.plan_sha256 and
            old_journal.get("predecessor_state_sha256") == args.base_state_sha256 and
            old_journal.get("predecessor_provenance_sha256") == args.authority_sha256 and
            old_journal.get("predecessor_ids") == omr_state.get("candidate_ids") and
            old_journal.get("photo_plan_sha256") == args.predecessor_photo_plan_sha256 and
            old_journal.get("photo_authority_sha256") == args.predecessor_photo_authority_sha256 and
            old_plan.get("predecessor_plan_path") == str(CURRENT_OMR_PLAN) and
            old_plan.get("predecessor_plan_sha256") == args.plan_sha256 and
            old_plan.get("predecessor_state_sha256") == args.base_state_sha256 and
            old_plan.get("predecessor_provenance_sha256") == args.authority_sha256 and
            old_plan.get("source_root") == str(PREDECESSOR_PHOTO / "source") and
            old_plan.get("candidate_asset_root") == str(PREDECESSOR_PHOTO / "candidate-assets") and
            old_plan.get("rollback_asset_root") == str(PREDECESSOR_PHOTO / "rollback-assets") and
            old_plan.get("source_tree_sha256") == old_journal.get("source_tree_sha256") and
            old_plan.get("rollback_asset_tree_sha256") == old_journal.get("rollback_asset_tree_sha256") and
            old_plan.get("compose_overlay_contract") == old_journal.get("compose_overlay_contract") and
            old_plan.get("recipe_sha256") == old_journal.get("recipe_sha256") and
            old_authority.get("recipe_sha256") == old_journal.get("recipe_sha256") and
            old_plan.get("migration_pins") == old_journal.get("migration_pins") and
            old_state.get("photo_plan_sha256") == args.predecessor_photo_plan_sha256 and
            old_state.get("photo_authority_sha256") == args.predecessor_photo_authority_sha256 and
            old_journal.get("phase") == "rollback-live" and
            old_authority.get("plan_sha256") == args.predecessor_photo_plan_sha256 and
            old_authority.get("operator_sha256") == "1bce8702849263b3a190033f17b4595af33f2daf13deb2afa853de5d2614c4b9" and
            old_authority.get("schema_helper_sha256") == sha(SCHEMA_HELPER) and
            old_authority.get("frozen_tool_sha256") == omr_plan.get("tool_sha256") and
            old_journal.get("schema_must_be_retained_on_rollback") is True and
            old_journal.get("policy_or_assent_mutation") is False and
            old_journal.get("migration_prefix_before") == 0 and
            old_journal.get("migration_prefix", 0) == 0 and
            old_state.get("phase") == "rollback-live" and
            old_state.get("generation") == "rollback" and
            set(old_state.get("rollback_ids", {})) == set(SERVICES) and
            old_journal.get("rollback_ids") == old_state.get("rollback_ids") and
            old_journal.get("rollback_asset_root") == str(PREDECESSOR_PHOTO / "rollback-assets"),
            "Old PHOTO authority/journal/state is not the exact terminal rollback predecessor")
    old_runtime = copy.deepcopy(omr_plan)
    for service in SERVICES:
        recipe_path = PREDECESSOR_PHOTO / f"{service}.photo-rollback.private.json"
        secure_file(recipe_path)
        recipe_sha256 = sha(recipe_path)
        overlay = old_journal.get("compose_overlay_contract", {}).get(service, {}).get("rollback", {})
        base_recipe = omr_plan["services"][service]["candidate"]
        expected_build_delta = {
            "target": "/var/www/html/public/build",
            "source": str(PREDECESSOR_PHOTO / "rollback-assets"),
            "type": "bind",
            "read_only": True,
        }
        base_config = json.loads(
            publisher["compose"](base_recipe, ["--profile", "*", "config", "--format", "json"]))
        require(old_journal.get("recipe_sha256", {}).get(service + ".rollback") == recipe_sha256 and
                overlay.get("file") == str(recipe_path) and
                overlay.get("sha256") == recipe_sha256 and
                overlay.get("base_file") == base_recipe.get("file") and
                overlay.get("base_sha256") == base_recipe.get("sha256") and
                overlay.get("service") == service and
                overlay.get("generation") == "rollback" and
                overlay.get("extended_services") == sorted(base_config["services"]) and
                overlay.get("bind_deltas") == [expected_build_delta],
                "Old PHOTO rollback overlay contract differs from its exact native OMR base recipe")
        rollback_recipe = copy.deepcopy(base_recipe)
        rollback_recipe["mounts"]["/var/www/html/public/build"] = {
            "read_only": True, "source": str(PREDECESSOR_PHOTO / "rollback-assets"), "type": "bind"
        }
        rollback_recipe["file"] = str(recipe_path)
        rollback_recipe["sha256"] = recipe_sha256
        rollback_recipe["photo_overlay"] = overlay
        old_runtime["services"][service]["rollback"] = rollback_recipe
    old_source = PREDECESSOR_PHOTO / "source"
    require(old_journal.get("source_root") == str(old_source) and
            publisher["digest"](publisher["tree"](old_source)) == old_journal["source_tree_sha256"] ==
            old_plan["source_tree_sha256"],
            "Terminal PHOTO rollback source tree differs from its immutable journal/plan closure")
    active_assets = Path(old_journal["rollback_asset_root"])
    require(active_assets == PREDECESSOR_PHOTO / "rollback-assets" and
            publisher["digest"](publisher["tree"](active_assets)) == old_journal["rollback_asset_tree_sha256"] and
            sha(active_assets / "manifest.json") == args.old_manifest_sha256,
            "Current PHOTO rollback asset closure or manifest differs")
    effective = {
        "active_manifest": {"root": str(active_assets)},
        "asset_roots": {"active": {"root": str(active_assets)}},
        "predecessor_kind": "terminal-photo-rollback",
        "predecessor_plan_sha256": args.predecessor_photo_plan_sha256,
        "predecessor_authority_sha256": args.predecessor_photo_authority_sha256,
        "predecessor_journal_sha256": args.predecessor_photo_journal_sha256,
        "predecessor_state_sha256": args.predecessor_photo_state_sha256,
        "predecessor_ids": old_state["rollback_ids"],
        "base_omr_candidate_ids": omr_state["candidate_ids"],
        "base_omr_plan_sha256": args.plan_sha256,
        "base_omr_state_sha256": args.base_state_sha256,
        "base_omr_provenance_sha256": args.authority_sha256,
        "effective_plan": old_runtime,
        "predecessor_journal": old_journal,
    }
    active_state_path = PHOTO / "state.private.json"
    active_journal_path = JOURNAL
    operational_release = (
        args.action != "inspect-current" and active_state_path.exists() and
        not active_state_path.is_symlink() and active_journal_path.exists() and
        not active_journal_path.is_symlink()
    )
    if operational_release:
        secure_file(active_state_path)
        secure_file(active_journal_path)
        active_state = read_json(active_state_path)
        active_journal = read_json(active_journal_path)
        require(active_journal.get("format") == "photo-terminal-successor-journal-v1" and
                active_journal.get("transaction_id") == args.transaction_id and
                active_journal.get("candidate_commit") == args.candidate_commit and
                active_journal.get("release_path") == str(PHOTO) and
                active_journal.get("predecessor_ids") == old_state["rollback_ids"] and
                active_journal.get("predecessor_plan_sha256") == args.predecessor_photo_plan_sha256 and
                active_journal.get("base_omr_candidate_ids") == omr_state["candidate_ids"] and
                active_state.get("predecessor_ids") == old_state["rollback_ids"] and
                active_state.get("base_omr_candidate_ids") == omr_state["candidate_ids"] and
                active_state.get("transaction_id") == args.transaction_id and
                active_state.get("photo_plan_sha256") == args.photo_plan_sha256 and
                active_state.get("photo_authority_sha256") == args.photo_authority_sha256,
                "Terminal successor journal lost its exact historical/effective predecessor chain")
        phase = active_journal.get("phase")
        state_phase = active_state.get("phase")
        generation = active_state.get("generation")
        if state_phase == "prepared":
            generation = "rollback"
            runtime_plan = old_runtime
            runtime_ids = old_state["rollback_ids"]
            current_assets = active_assets
        elif state_phase in {"candidate-live", "rollback-live"}:
            require(generation in {"candidate", "rollback"},
                    "Terminal successor state has an unknown terminal generation")
            runtime_plan = photo_plan(publisher, active_journal, generation)
            runtime_ids = active_state.get("candidate_ids" if generation == "candidate" else "rollback_ids", {})
            current_assets = Path(active_journal[
                "candidate_asset_root" if generation == "candidate" else "rollback_asset_root"])
        else:
            if phase == "candidate-creating":
                generation = "candidate"
                runtime_plan = photo_plan(publisher, active_journal, "candidate")
                current_assets = Path(active_journal["candidate_asset_root"])
            elif phase == "rollback-starting":
                generation = "rollback"
                runtime_plan = photo_plan(publisher, active_journal, "candidate")
                current_assets = Path(active_journal["rollback_asset_root"])
            elif generation == "rollback":
                runtime_plan = old_runtime
                current_assets = active_assets
            else:
                generation = "candidate"
                runtime_plan = photo_plan(publisher, active_journal, "candidate")
                current_assets = Path(active_journal["candidate_asset_root"])
            runtime_ids = active_state.get("candidate_ids" if generation == "candidate" else "rollback_ids", {})
        strict_runtime = (
            phase == "prepared" and state_phase == "prepared"
        ) or (phase == state_phase and state_phase in {"candidate-live", "rollback-live"})
        for service in SERVICES:
            if strict_runtime:
                current = publisher["current"](service)
                require(current["Id"] == runtime_ids.get(service),
                        "Current runtime differs from the terminal successor generation identity")
                publisher["validate_runtime"](current, service, runtime_plan, generation, True)
            else:
                publisher["identity"](service, active_state, runtime_plan)
        effective["current_asset_root"] = str(current_assets)
        effective["runtime_ids"] = runtime_ids
        effective["runtime_generation"] = generation
        return omr_plan, active_state, effective
    for service in SERVICES:
        current = publisher["current"](service)
        require(current["Id"] == old_state["rollback_ids"][service],
                "Current runtime differs from validated PHOTO rollback identity")
        publisher["validate_runtime"](current, service, old_runtime, "rollback", True)
    return omr_plan, old_state, effective


def predecessor_authority(
    publisher: dict[str, Any], args: argparse.Namespace
) -> tuple[dict[str, Any], dict[str, Any], dict[str, Any]]:
    return terminal_photo_authority(publisher, args)

def git_output(args: list[str], what: str) -> str:
    proc = subprocess.run(["git", "-C", str(SYSTEM.parent), *args], stdout=subprocess.PIPE,
                          stderr=subprocess.DEVNULL, check=False)
    require(proc.returncode == 0, what + " failed")
    return proc.stdout.decode("ascii", "strict").strip()


def exact_commit(commit: str) -> None:
    require(len(commit) == 40 and set(commit) <= set("0123456789abcdef"), "Candidate must be a full lowercase commit")
    require(git_output(["rev-parse", "--verify", commit + "^{commit}"], "Candidate commit resolution") == commit,
            "Candidate commit does not resolve exactly")
    require(git_output(["merge-base", "--is-ancestor", TERMINAL_BASE_SOURCE_COMMIT, commit],
                       "Reviewed terminal source baseline ancestry check") == "",
            "Candidate must descend from the reviewed cache-fixed source baseline")
    require(git_output(["merge-base", "--is-ancestor", BASE_RUNTIME_COMMIT, commit], "B325 ancestry check") == "",
            "Candidate must descend from exact B325 runtime source")
    current_source = read_json(CURRENT_OMR_PLAN)["omr_successor"]["source_commit"]
    require(git_output(["merge-base", "--is-ancestor", current_source, commit],
                       "Current OMR source ancestry check") == "",
            "Candidate must descend from the exact current OMR source predecessor")
    require(git_output(["merge-base", "--is-ancestor", PHOTO_SOURCE_COMMIT, commit],
                       "Reviewed photo source ancestry check") == "",
            "Candidate must descend from the exact reviewed photo source")
    validate_approved_source_merge(commit, current_source)


def migration_pins(commit: str, provided: list[str]) -> dict[str, str]:
    require(len(provided) == len(MIGRATIONS), "All five migration SHA-256 pins are required in order")
    pins: dict[str, str] = {}
    for filename, digest in zip(MIGRATIONS, provided):
        require(len(digest) == 64 and set(digest) <= set("0123456789abcdef"), "Invalid migration SHA-256")
        path = MIGRATION_DIR + "/" + filename
        blob = migration_blob(commit, path)
        require(sha_bytes(blob) == digest, "Candidate migration bytes differ from supplied pin: " + filename)
        pins[path] = digest
    return pins


def migration_blob(commit: str, path: str) -> bytes:
    proc = subprocess.run(["git", "-C", str(SYSTEM.parent), "show", commit + ":" + path],
                          stdout=subprocess.PIPE, stderr=subprocess.DEVNULL, check=False)
    require(proc.returncode == 0, "Pinned source blob is unavailable")
    return proc.stdout

def validate_build_provenance(
    path: Path,
    expected_sha256: str,
    candidate_commit: str,
    manifest_sha256: str,
    build_records: dict[str, Any],
    publisher: dict[str, Any],
) -> None:
    no_links(path)
    require(CACHE in path.parents and CURRENT_OMR not in path.parents and PHOTO not in path.parents,
            "Build provenance receipt must remain a separate ignored-cache evidence file")
    secure_file(path)
    require(sha(path) == expected_sha256, "Explicit parent build provenance receipt digest differs")
    receipt = json.loads(read_regular(path))
    expected_files = {
        name: {"bytes": record["bytes"], "sha256": record["sha256"]}
        for name, record in build_records.items()
    }
    require(receipt.get("format") == "nexiam-photo-build-v1" and
            receipt.get("source_commit") == candidate_commit and
            receipt.get("manifest_sha256") == manifest_sha256 and
            receipt.get("system_tree") ==
            git_output(["rev-parse", candidate_commit + ":system"], "Committed system-tree provenance") and
            receipt.get("files") == expected_files,
            "Parent build provenance does not describe the exact candidate commit/build tree")
    require(receipt.get("lockfiles") == {
        "composer.lock": sha_bytes(migration_blob(candidate_commit, "system/composer.lock")),
        "package-lock.json": sha_bytes(migration_blob(candidate_commit, "system/package-lock.json")),
    }, "Build provenance dependency-lock hashes differ from the candidate commit")
    isolation = receipt.get("isolation")
    require(isinstance(isolation, dict) and isolation.get("network") == "none" and
            isolation.get("live_runtime") == "not changed" and
            "exact committed Git archive" in isolation.get("source", "") and
            "tmpfs" in isolation.get("source", ""),
            "Build provenance does not attest isolated exact-archive compilation")
    require(receipt.get("toolchain", {}).get("runtime_image") == publisher["IMAGE"],
            "Build provenance runtime image differs from the pinned release image")
def validate_acceptance_receipt(
    path: Path,
    expected_sha256: str,
    candidate_commit: str,
    build_tree_sha256: str,
    manifest_sha256: str,
    migration_pins: dict[str, str],
) -> None:
    no_links(path)
    require(CACHE in path.parents and CURRENT_OMR not in path.parents and PHOTO not in path.parents,
            "Parent acceptance receipt must remain a separate ignored-cache file")
    secure_file(path)
    require(sha(path) == expected_sha256, "Parent acceptance receipt digest differs")
    receipt = json.loads(read_regular(path))
    required_kinds = {
        "php-tests", "frontend-tests", "compiled-browser", "pdf-bounds",
        "migration-rehearsal", "independent-review",
    }
    evidence = receipt.get("evidence")
    require(receipt.get("format") == "photo-successor-acceptance-v1" and
            receipt.get("status") == "accepted" and
            receipt.get("parent_accepted") is True and
            receipt.get("candidate_commit") == candidate_commit and
            receipt.get("system_tree") ==
            git_output(["rev-parse", candidate_commit + ":system"], "Accepted source-tree provenance") and
            receipt.get("build_tree_sha256") == build_tree_sha256 and
            receipt.get("manifest_sha256") == manifest_sha256 and
            receipt.get("migration_pins") == migration_pins and
            isinstance(evidence, list),
            "Parent acceptance receipt does not bind the exact candidate")
    kinds = set()
    for item in evidence:
        require(isinstance(item, dict) and set(item) == {"kind", "sha256"} and
                isinstance(item.get("kind"), str) and item["kind"] in required_kinds and
                isinstance(item.get("sha256"), str) and len(item["sha256"]) == 64 and
                set(item["sha256"]) <= set("0123456789abcdef"),
                "Parent acceptance evidence entry is malformed")
        kinds.add(item["kind"])
    require(required_kinds <= kinds, "Parent acceptance receipt lacks required end-to-end evidence")


def source_delta(base: str, candidate: str) -> list[str]:
    raw = subprocess.run(["git", "-C", str(SYSTEM.parent), "diff", "--no-renames", "--name-only", "-z", base, candidate, "--", "system"],
                         stdout=subprocess.PIPE, stderr=subprocess.DEVNULL, check=False)
    require(raw.returncode == 0, "Candidate source delta inspection failed")
    paths = sorted(item.decode("utf-8", "strict") for item in raw.stdout.split(b"\0") if item)
    require(paths, "Candidate source commit contains no system changes")
    require(all(path.startswith("system/") for path in paths), "Candidate delta escaped system/")
    protected_parts = {"storage", "vendor", "private", ".git"}
    for path in paths:
        parts = Path(path).parts
        basename = Path(path).name.lower()
        require(not any(part in protected_parts for part in parts),
                "Candidate source delta contains protected data/dependency paths")
        require(not (basename.startswith(".env") and basename not in {".env.example", ".env.example.write"}) and
                not basename.endswith((".sqlite", ".sqlite3", ".db", ".db-wal", ".db-shm")),
                "Candidate source delta contains a private environment or database artifact")
    return paths
def validate_approved_source_merge(candidate: str, current_source: str) -> None:
    no_links(PHOTO_OMR_MERGE_MANIFEST)
    require(sha(PHOTO_OMR_MERGE_MANIFEST) == PHOTO_OMR_MERGE_MANIFEST_SHA256,
            "Reviewed OMR/photo source-merge manifest digest differs")
    manifest = read_json(PHOTO_OMR_MERGE_MANIFEST)
    require(manifest.get("format") == "photo-omr-source-merge-v1" and
            manifest.get("baseline_commit") == BASE_RUNTIME_COMMIT and
            manifest.get("omr_source_commit") == current_source and
            manifest.get("photo_commit") == PHOTO_SOURCE_COMMIT,
            "Reviewed source-merge manifest names a different source lineage")
    lineage = manifest.get("source_lineage", {})
    omr_paths = set(lineage.get("omr_delta_paths", []))
    current_git_paths = set(source_delta(BASE_RUNTIME_COMMIT, current_source))
    photo_paths = set(lineage.get("photo_changed_paths", []))
    require(omr_paths and omr_paths <= current_git_paths and
            photo_paths == set(source_delta(BASE_RUNTIME_COMMIT, PHOTO_SOURCE_COMMIT)) and
            set(source_delta(BASE_RUNTIME_COMMIT, candidate)) ==
            (omr_paths | photo_paths | {CURRENT_OMR_OPERATOR_PATH, "system/bin/publish-photo-terminal-successor.py"}),
            "Candidate source paths differ from the exact current OMR/photo projection and terminal adapter")
    omr_delta = lineage.get("omr_delta", [])
    merged_files = manifest.get("merged_files", [])
    require(isinstance(omr_delta, list) and isinstance(merged_files, list),
            "Reviewed OMR source merge inventory is malformed")
    merged_by_path = {item.get("path"): item for item in merged_files if isinstance(item, dict)}
    omr_by_path = {item.get("path"): item for item in omr_delta if isinstance(item, dict)}
    require(len(merged_by_path) == len(merged_files) and set(merged_by_path) == omr_paths and
            len(omr_by_path) == len(omr_delta) and set(omr_by_path) == omr_paths,
            "Reviewed OMR source pins do not enumerate the exact 28-file projection")
    candidate_entries = {path: (mode, oid) for mode, oid, path in git_source_entries(candidate)}
    for path in sorted(omr_paths):
        merged = merged_by_path[path]
        omr_bytes = migration_blob(current_source, path)
        candidate_bytes = migration_blob(candidate, path)
        require(sha_bytes(omr_bytes) == omr_by_path[path].get("omr_source_sha256") and
                sha_bytes(candidate_bytes) == merged.get("sha256") and
                len(candidate_bytes) == merged.get("bytes") and
                candidate_entries.get(path.removeprefix("system/"), (None, None))[0] == merged.get("mode"),
                "Candidate OMR blob differs from its reviewed exact source/merge pin: " + path)
        if path != "system/routes/web.php":
            require(sha_bytes(candidate_bytes) == sha_bytes(omr_bytes),
                    "A non-overlapping current OMR file changed in the candidate: " + path)
    overlaps = lineage.get("overlap_classifications", [])
    require(len(overlaps) == 1 and overlaps[0].get("path") == "system/routes/web.php" and
            str(overlaps[0].get("classification", "")).startswith("same file, disjoint hunks:"),
            "Reviewed shared-route merge classification differs")
    for path in sorted(photo_paths - {"system/routes/web.php"}):
        candidate_bytes = migration_blob(candidate, path)
        if path == "system/bin/publish-photo-successor.py":
            baseline_blob = git_output(
                ["rev-parse", TERMINAL_BASE_SOURCE_COMMIT + ":" + path],
                "Cache-fixed application operator source pin",
            )
            candidate_blob = git_output(
                ["rev-parse", candidate + ":" + path],
                "Candidate application operator source pin",
            )
            require(candidate_blob == baseline_blob,
                    "Candidate application operator differs from the reviewed cache-fixed app-source pin")
        else:
            expected_bytes = migration_blob(PHOTO_SOURCE_COMMIT, path)
            require(sha_bytes(candidate_bytes) == sha_bytes(expected_bytes),
                    "Candidate photo source differs from its reviewed source: " + path)
    terminal_blob = migration_blob(candidate, "system/bin/publish-photo-terminal-successor.py")
    require(sha_bytes(terminal_blob) == sha(SELF),
            "Candidate does not contain this exact separately versioned terminal adapter")
    operator_blob = migration_blob(candidate, CURRENT_OMR_OPERATOR_PATH)
    operator_source = read_regular(SYSTEM / "bin" / Path(CURRENT_OMR_OPERATOR_PATH).name)
    require(sha_bytes(operator_blob) == sha_bytes(operator_source) == CURRENT_OMR_OPERATOR_SHA256,
            "Candidate lacks the exact pinned matched-current OMR loader")


        
def read_schema(publisher: dict[str, Any]) -> tuple[list[str], dict[str, Any]]:
    # One read-only PostgreSQL statement emits only the five target ledger entries
    # and normalized target table/index/FK facts consumed by the sibling classifier.
    migrations = ",".join("'" + name[:-4] + "'" for name in MIGRATIONS)
    sql = """SELECT json_build_object(
 'applied',(SELECT COALESCE(json_agg(migration ORDER BY migration),'[]'::json) FROM migrations WHERE migration IN (""" + migrations + """)),
 'tables',(SELECT COALESCE(json_agg(table_name),'[]'::json) FROM information_schema.tables WHERE table_schema='public' AND table_name IN ('admission_document_photo_preview_receipts','admission_document_photo_selection_receipts','admission_photo_purpose_acceptance_receipts')),
 'columns',(SELECT COALESCE(json_agg(json_build_array(table_name,column_name)),'[]'::json) FROM information_schema.columns WHERE table_schema='public' AND ((table_name='intake_requirement_policies' AND column_name='include_photo_on_official_form') OR table_name IN ('admission_document_photo_preview_receipts','admission_document_photo_selection_receipts','admission_photo_purpose_acceptance_receipts'))),
 'column_signatures',(SELECT COALESCE(json_agg(json_build_array(table_name,column_name,
  CASE WHEN column_name='id' AND data_type='bigint' AND column_default LIKE 'nextval(%' THEN 'bigint_identity'
       WHEN data_type='bigint' THEN 'unsigned_bigint' WHEN data_type='uuid' THEN 'uuid'
       WHEN data_type='character' THEN 'char('||character_maximum_length||')'
       WHEN data_type='character varying' THEN 'varchar('||character_maximum_length||')'
       WHEN data_type='boolean' THEN 'boolean' WHEN data_type='integer' THEN 'unsigned_integer'
       WHEN data_type='smallint' THEN 'unsigned_smallint' WHEN data_type='timestamp without time zone' THEN 'timestamp' WHEN data_type='timestamp with time zone' THEN 'timestamp_tz'
       ELSE data_type END,
  (is_nullable='YES'),
  CASE WHEN column_default IN ('false','true') THEN column_default::boolean::text
       WHEN column_default LIKE 'CURRENT_TIMESTAMP%' OR column_default LIKE 'now()%' THEN 'CURRENT_TIMESTAMP'
       ELSE column_default END)),'[]'::json) FROM information_schema.columns WHERE table_schema='public' AND ((table_name='intake_requirement_policies' AND column_name='include_photo_on_official_form') OR table_name IN ('admission_document_photo_preview_receipts','admission_document_photo_selection_receipts','admission_photo_purpose_acceptance_receipts'))),
 'indexes',(SELECT COALESCE(json_object_agg(indexname,json_build_array(table_name,columns,is_unique,is_valid,is_ready,predicate_is_null,expressions_are_null,access_method)),'{}'::json) FROM (SELECT i.relname indexname,t.relname table_name,array_agg(a.attname ORDER BY u.ord) columns,ix.indisunique is_unique,ix.indisvalid is_valid,ix.indisready is_ready,(ix.indpred IS NULL) predicate_is_null,(ix.indexprs IS NULL) expressions_are_null,am.amname access_method FROM pg_class t JOIN pg_index ix ON t.oid=ix.indrelid JOIN pg_class i ON i.oid=ix.indexrelid JOIN pg_am am ON am.oid=i.relam JOIN unnest(ix.indkey) WITH ORDINALITY u(attnum,ord) ON true JOIN pg_attribute a ON a.attrelid=t.oid AND a.attnum=u.attnum WHERE t.relnamespace='public'::regnamespace AND t.relname IN ('admission_document_photo_preview_receipts','admission_document_photo_selection_receipts','admission_photo_purpose_acceptance_receipts') AND NOT ix.indisprimary GROUP BY i.relname,t.relname,ix.indisunique,ix.indisvalid,ix.indisready,ix.indpred,ix.indexprs,am.amname) q),
 'primary_keys',(SELECT COALESCE(json_agg(json_build_array(t.relname,ARRAY(SELECT a.attname FROM unnest(con.conkey) WITH ORDINALITY k(attnum,ord) JOIN pg_attribute a ON a.attrelid=t.oid AND a.attnum=k.attnum ORDER BY k.ord))),'[]'::json) FROM pg_constraint con JOIN pg_class t ON t.oid=con.conrelid WHERE con.contype='p' AND t.relnamespace='public'::regnamespace AND t.relname IN ('admission_document_photo_preview_receipts','admission_document_photo_selection_receipts','admission_photo_purpose_acceptance_receipts')),
 'foreign_keys',(SELECT COALESCE(json_agg(json_build_array(con.conname,src.relname,ARRAY(SELECT a.attname FROM unnest(con.conkey) WITH ORDINALITY k(attnum,ord) JOIN pg_attribute a ON a.attrelid=src.oid AND a.attnum=k.attnum ORDER BY k.ord),dst.relname,ARRAY(SELECT a.attname FROM unnest(con.confkey) WITH ORDINALITY k(attnum,ord) JOIN pg_attribute a ON a.attrelid=dst.oid AND a.attnum=k.attnum ORDER BY k.ord),CASE con.confdeltype WHEN 'r' THEN 'RESTRICT' WHEN 'a' THEN 'NO ACTION' WHEN 'c' THEN 'CASCADE' WHEN 'n' THEN 'SET NULL' WHEN 'd' THEN 'SET DEFAULT' END,con.convalidated)),'[]'::json) FROM pg_constraint con JOIN pg_class src ON src.oid=con.conrelid JOIN pg_class dst ON dst.oid=con.confrelid WHERE con.contype='f' AND (src.relname LIKE 'admission_%photo%' OR con.conname LIKE 'photo_%'))
 )::text"""
    raw = publisher["psql"](sql)
    value = json.loads(raw)
    applied = [name + ".php" for name in value["applied"]]
    signatures = {}
    for table, column, kind, nullable, default in value["column_signatures"]:
        if kind == "bigint_identity":
            sequence = table + "_id_seq"
            if default in {
                f"nextval('{sequence}'::regclass)",
                f"nextval('public.{sequence}'::regclass)",
            }:
                default = "GENERATED"
        if default == "true":
            default = True
        elif default == "false":
            default = False
        signatures[(table, column)] = (kind, nullable, default)
    primary_keys = {
        (table, tuple(columns)) for table, columns in value["primary_keys"]
    }
    schema = {
        "tables": set(value["tables"]),
        "columns": {tuple(row) for row in value["columns"]},
        "column_signatures": signatures,
        "indexes": {
            name: (
                table, tuple(columns), unique, valid, ready,
                predicate_is_null, expressions_are_null, access_method,
            )
            for name, (
                table, columns, unique, valid, ready,
                predicate_is_null, expressions_are_null, access_method,
            ) in value["indexes"].items()
        },
        "primary_keys": primary_keys,
        "foreign_keys": {
            (
                name, table, tuple(source), referenced_table, tuple(referenced),
                action, validated,
            )
            for name, table, source, referenced_table, referenced, action, validated
            in value["foreign_keys"]
        },
    }
    return applied, schema


def classify_schema(publisher: dict[str, Any]) -> int:
    applied, facts = read_schema(publisher)
    prefix = SCHEMA["classify_prefix"](applied, facts)
    require(prefix is not None, "Photo migration ledger/schema is not an exact supported prefix")
    return int(prefix)


def git_source_entries(commit: str) -> list[tuple[str, str, str]]:
    proc = subprocess.run(["git", "-C", str(SYSTEM.parent), "ls-tree", "-r", "-z", "--full-tree",
                          commit, "--", "system"], stdout=subprocess.PIPE, stderr=subprocess.DEVNULL,
                         check=False)
    require(proc.returncode == 0, "Candidate committed source tree inventory failed")
    entries = []
    for item in proc.stdout.split(b"\0"):
        if not item:
            continue
        metadata, raw_path = item.split(b"\t", 1)
        mode, kind, oid = metadata.decode("ascii").split()
        path = raw_path.decode("utf-8", "strict")
        require(path.startswith("system/") and ".." not in Path(path).parts and kind == "blob",
                "Candidate Git tree contains an unsafe path or non-blob")
        entries.append((mode, oid, path.removeprefix("system/")))
    require(entries, "Candidate Git tree has no system source entries")
    return entries


def git_blob(commit: str, path: str) -> bytes:
    proc = subprocess.run(["git", "-C", str(SYSTEM.parent), "show", commit + ":" + path],
                          stdout=subprocess.PIPE, stderr=subprocess.DEVNULL, check=False)
    require(proc.returncode == 0, "Candidate Git source blob is unavailable")
    return proc.stdout


def git_blob_sha1(data: bytes) -> str:
    digest = hashlib.sha1()
    digest.update(b"blob " + str(len(data)).encode("ascii") + b"\0")
    digest.update(data)
    return digest.hexdigest()


def git_blob_sha1_file(path: Path) -> str:
    no_links(path)
    before = path.stat(follow_symlinks=False)
    require(stat.S_ISREG(before.st_mode), "Unchanged Git source is not a regular file")
    digest = hashlib.sha1()
    digest.update(b"blob " + str(before.st_size).encode("ascii") + b"\0")
    with path.open("rb") as stream:
        while chunk := stream.read(1024 * 1024):
            digest.update(chunk)
    after = path.stat(follow_symlinks=False)
    require((before.st_dev, before.st_ino, before.st_size, before.st_mtime_ns, before.st_ctime_ns) ==
            (after.st_dev, after.st_ino, after.st_size, after.st_mtime_ns, after.st_ctime_ns),
            "Unchanged Git source changed while verifying its blob")
    return digest.hexdigest()


def assemble_source_tree(
    commit: str,
    publisher: dict[str, Any],
    service_mounts: dict[str, Any],
    tmpfs_targets: list[str],
    changed: list[str],
) -> tuple[Path, dict[str, Any], list[str], dict[str, dict[str, int]], dict[str, Any]]:
    base = R2 / "source"
    destination = PHOTO / "source"
    require(os.stat(base).st_dev == os.stat(PHOTO).st_dev,
            "Pinned B325 source and PHOTO release must share a filesystem for reviewed hardlink reuse")
    destination.mkdir(mode=0o700)

    base_entries = {path: (mode, oid) for mode, oid, path in git_source_entries(BASE_RUNTIME_COMMIT)}
    candidate_entries = {path: (mode, oid) for mode, oid, path in git_source_entries(commit)}
    actual_delta = {
        "system/" + path
        for path in set(base_entries) | set(candidate_entries)
        if base_entries.get(path) != candidate_entries.get(path)
    }
    require(actual_delta == set(changed), "Candidate source delta differs from the exact B325-to-commit Git tree")

    file_bind_targets = {
        target.removeprefix("/var/www/html/")
        for target, mount in service_mounts.items()
        if target.startswith("/var/www/html/") and mount["type"] == "bind" and
        mount.get("source") and not Path(mount["source"]).is_dir()
    }
    for relative in file_bind_targets:
        require(relative == ".env" or publisher["is_auxiliary"](Path(relative)),
                "Unexpected nested file bind target could hide candidate source")
        require("system/" + relative not in changed,
                "Candidate source diff conflicts with a protected nested file bind")
    auxiliary_suffixes = (".sqlite", ".sqlite3", ".db", ".db-wal", ".db-shm", ".db-journal")
    auxiliary_paths = {path for path in candidate_entries if path.lower().endswith(auxiliary_suffixes)}
    require(auxiliary_paths <= file_bind_targets,
            "Candidate Git tree contains auxiliary database bytes outside exact existing runtime mounts")
    expected_paths: set[str] = set()
    for relative in candidate_entries:
        path = Path(relative)
        basename = path.name.lower()
        storage_placeholder = basename == ".gitignore" and path.parts[0] == "storage"
        protected_parts = {"vendor", ".git", "node_modules"}
        require(not any(part in protected_parts for part in path.parts) and
                (storage_placeholder or not any(part in {"storage", "private"} for part in path.parts)),
                "Committed source contains a protected data/dependency component")
        require(not basename.startswith(".env") or basename in {".env.example", ".env.example.write"},
                "Committed source contains a private environment file")
        require(not relative.startswith("public/build/"),
                "Committed source contains a generated public build tree")
        require(not relative.startswith("bootstrap/cache/") or basename == ".gitignore",
                "Committed source contains derived bootstrap cache content")
        if relative not in file_bind_targets and relative != "public/storage":
            expected_paths.add(relative)

    hardlink_count = 0
    hardlink_modes: dict[str, int] = {}
    materialized_count = 0
    deleted_count = len(set(changed) - {"system/" + path for path in candidate_entries})
    for mode, object_id, relative in git_source_entries(commit):
        target = destination / relative
        target.parent.mkdir(mode=0o755, parents=True, exist_ok=True)
        if relative in file_bind_targets:
            continue
        if mode == "120000":
            require(relative == "public/storage", "Unexpected committed source symlink")
            link_target = git_blob(commit, "system/" + relative).decode("utf-8", "strict")
            require(link_target == "/var/www/html/storage/app/public",
                    "Committed public/storage link differs from the native runtime contract")
            target.symlink_to(link_target)
            continue
        require(mode in {"100644", "100755"}, "Unsupported committed source mode")
        expected_mode = int(mode, 8) & 0o777
        predecessor = base / relative
        linked = False
        # Native predecessor inputs pin the R2 source tree including physical modes;
        # determines executable-bit compatibility for unchanged hardlinks.
        if candidate_entries[relative] == base_entries.get(relative) and predecessor.is_file() and not predecessor.is_symlink():
            info = predecessor.stat(follow_symlinks=False)
            actual_mode = stat.S_IMODE(info.st_mode)
            require(actual_mode & 0o7000 == 0 and actual_mode & 0o002 == 0 and actual_mode & 0o004 != 0,
                    "Pinned unchanged runtime file has unsafe special/world-writable/unreadable mode")
            if (bool(actual_mode & 0o111) == bool(expected_mode & 0o111) and
                    git_blob_sha1_file(predecessor) == object_id):
                os.link(predecessor, target, follow_symlinks=False)
                linked_info = target.stat(follow_symlinks=False)
                require(
                    (linked_info.st_dev, linked_info.st_ino, stat.S_IMODE(linked_info.st_mode)) ==
                    (info.st_dev, info.st_ino, actual_mode),
                    "Hardlinked B325 source did not preserve the exact pinned physical mode",
                )
                hardlink_count += 1
                mode_key = f"{actual_mode:04o}"
                hardlink_modes[mode_key] = hardlink_modes.get(mode_key, 0) + 1
                linked = True
        if not linked:
            payload = git_blob(commit, "system/" + relative)
            require(git_blob_sha1(payload) == object_id, "Candidate Git blob/object mismatch")
            require_headroom(len(payload) + 4096, 1)
            fd = os.open(target, os.O_WRONLY | os.O_CREAT | os.O_EXCL | os.O_NOFOLLOW, 0o600)
            with os.fdopen(fd, "wb") as stream:
                stream.write(payload)
                stream.flush()
                os.fsync(stream.fileno())
            runtime_mode = 0o775 if expected_mode & 0o111 else 0o664
            # Match the R2 archive's reviewed 0664/0775 runtime file-mode policy.
            os.chmod(target, runtime_mode, follow_symlinks=False)
            materialized_count += 1

    public_storage = destination / "public" / "storage"
    if not public_storage.exists() and not public_storage.is_symlink():
        public_storage.symlink_to("/var/www/html/storage/app/public")
    require(public_storage.is_symlink() and
            os.readlink(public_storage) == "/var/www/html/storage/app/public",
            "Candidate source public/storage link is missing or unsafe")

    volume_records = []
    for target, mount in service_mounts.items():
        if target == "/var/www/html":
            continue
        volume_records.append({
            "type": mount["type"],
            "source": mount.get("source", ""),
            "target": target,
            "read_only": mount["read_only"],
        })
    runtime_mountpoints = []
    candidate_directories: set[Path] = set()
    for mount in volume_records:
        target = mount["target"]
        if not target.startswith("/var/www/html/"):
            continue
        relative = target.removeprefix("/var/www/html/")
        source = Path(mount["source"]) if mount.get("source") else None
        if mount["type"] == "volume" or (source is not None and source.is_dir()):
            directory = destination / relative
            directory.mkdir(mode=0o755, parents=True, exist_ok=True)
            candidate_directories.add(directory)
        else:
            publisher["mountpoint"](destination, relative)
            runtime_mountpoints.append(str(destination / relative))
    for target in tmpfs_targets:
        if target.startswith("/var/www/html/"):
            directory = destination / target.removeprefix("/var/www/html/")
            directory.mkdir(mode=0o755, parents=True, exist_ok=True)
            candidate_directories.add(directory)
    for directory, directories, _files in os.walk(destination, topdown=False, followlinks=False):
        for name in directories:
            path = Path(directory) / name
            require(not path.is_symlink(), "Committed source contains a linked directory")
            os.chmod(path, 0o555, follow_symlinks=False)
        os.chmod(directory, 0o555, follow_symlinks=False)
    directory_mountpoints = {
        str(path): {"mode": stat.S_IMODE(path.stat().st_mode),
                    "uid": path.stat().st_uid, "gid": path.stat().st_gid}
        for path in candidate_directories
    }
    publisher["durable"](destination)
    records = publisher["tree"](destination)
    require(expected_paths <= set(records), "Candidate source tree omitted committed Git members")
    source_directory_inodes = 1 + sum(len(directories) for _root, directories, _files in os.walk(destination))
    return destination, records, runtime_mountpoints, directory_mountpoints, {
        "hardlinks_reused": hardlink_count,
        "hardlink_modes": dict(sorted(hardlink_modes.items())),
        "blobs_materialized": materialized_count,
        "deleted_git_paths_omitted": deleted_count,
        "source_directory_inodes": source_directory_inodes,
        "runtime_mountpoint_files": len(runtime_mountpoints),
        "hardlink_metadata_effect": (
            "unchanged B325 inode link count and ctime may change; content, mode, and mtime are unchanged"
        ),
    }
def runtime_tmpfs_targets(publisher: dict[str, Any], plan: dict[str, Any]) -> list[str]:
    result = set()
    for service in SERVICES:
        recipe = plan["services"][service]["candidate"]
        compose_config = json.loads(
            publisher["compose"](recipe, ["--profile", "*", "config", "--format", "json"]))
        entries = compose_config["services"][service].get("tmpfs", [])
        for entry in entries:
            target = entry["target"] if isinstance(entry, dict) else entry.split(":", 1)[0]
            result.add(target)
    return sorted(result)


def source_mountpoint_inode_budget(
    publisher: dict[str, Any], plan: dict[str, Any], entries: list[tuple[str, str, str]]
) -> tuple[int, int]:
    directories = set()

    def add_directories(path: Path, include_self: bool) -> None:
        current = path if include_self else path.parent
        while current.parts:
            directories.add(current.as_posix())
            current = current.parent

    for _mode, _oid, relative in entries:
        add_directories(Path(relative), False)

    file_mountpoints = set()
    root = "/var/www/html"
    for service in SERVICES:
        for target, mount in plan["services"][service]["candidate"]["mounts"].items():
            if target == root or not target.startswith(root + "/"):
                continue
            relative = Path(target.removeprefix(root + "/"))
            source = Path(mount["source"]) if mount.get("source") else None
            is_directory = mount["type"] == "volume" or (source is not None and source.is_dir())
            add_directories(relative, is_directory)
            if mount["type"] == "bind" and not is_directory:
                file_mountpoints.add(relative.as_posix())

    for target in runtime_tmpfs_targets(publisher, plan):
        if target.startswith(root + "/"):
            add_directories(Path(target.removeprefix(root + "/")), True)

    return len(directories) + 1, len(file_mountpoints)








def photo_plan(publisher: dict[str, Any], journal: dict[str, Any], generation: str) -> dict[str, Any]:
    require(generation in {"candidate", "rollback"}, "Unknown photo runtime generation")
    base_plan_path = Path(journal["effective_predecessor_plan_path"])
    plan = read_json(base_plan_path)
    candidate_assets = Path(journal["candidate_asset_root"])
    rollback_assets = Path(journal["rollback_asset_root"])
    source_root = Path(journal["source_root"])
    candidate_digest = publisher["digest"](publisher["tree"](candidate_assets))
    rollback_digest = publisher["digest"](publisher["tree"](rollback_assets))
    source_digest = publisher["digest"](publisher["tree"](source_root))
    require(candidate_digest == journal["candidate_asset_tree_sha256"] and
            rollback_digest == journal["rollback_asset_tree_sha256"] and
            source_digest == journal["source_tree_sha256"],
            "Candidate source/assets tree changed")
    plan["photo_predecessor_plan_path"] = str(base_plan_path)
    plan["artifact_pins"][str(source_root)] = source_digest
    plan["artifact_pins"][str(candidate_assets)] = candidate_digest
    plan["artifact_pins"][str(rollback_assets)] = rollback_digest
    plan["runtime_symlinks"][str(source_root / "public/storage")] = "/var/www/html/storage/app/public"
    plan["runtime_mountpoints"] = list(dict.fromkeys(
        [*plan.get("runtime_mountpoints", []), *journal["runtime_mountpoints"]]
    ))
    plan.setdefault("runtime_directory_mountpoints", {}).update(
        journal["runtime_directory_mountpoints"]
    )
    overlay_contract: dict[str, Any] = {}
    for service in SERVICES:
        predecessor = copy.deepcopy(plan["services"][service]["candidate"])
        predecessor["mounts"]["/var/www/html/public/build"] = {
            "read_only": True, "source": str(rollback_assets), "type": "bind"
        }
        rollback_recipe = write_photo_recipe(
            service + ".photo-rollback.private.json", predecessor, publisher, base_plan_path)
        plan["services"][service]["rollback"] = rollback_recipe
        candidate = copy.deepcopy(plan["services"][service]["candidate"])
        candidate["mounts"]["/var/www/html"]["source"] = str(source_root)
        candidate["mounts"]["/var/www/html/public/build"] = {
            "read_only": True, "source": str(candidate_assets), "type": "bind"
        }
        candidate_recipe = write_photo_recipe(
            service + ".photo-candidate.private.json", candidate, publisher, base_plan_path)
        plan["services"][service]["candidate"] = candidate_recipe
        overlay_contract[service] = {
            "candidate": candidate_recipe["photo_overlay"],
            "rollback": rollback_recipe["photo_overlay"],
        }
        for recipe in (candidate_recipe, rollback_recipe):
            path = Path(recipe["file"])
            plan["artifact_pins"][str(path)] = publisher["digest"](publisher["tree"](path))
    plan["photo_overlay_contract"] = overlay_contract
    verify_photo_overlays(publisher, plan)
    return plan


def write_photo_recipe(filename: str, recipe: dict[str, Any],
                       publisher: dict[str, Any], base_plan_path: Path) -> dict[str, Any]:
    recipe_path = PHOTO / filename
    service_name = filename.split(".", 1)[0]
    generation = "rollback" if ".photo-rollback." in filename else "candidate"
    base_plan = read_json(base_plan_path)
    base_recipe = base_plan["services"][service_name]["candidate"]
    compose_path = Path(base_recipe["file"])
    require(compose_path.is_absolute() and
            PREDECESSOR_PHOTO in compose_path.parents and
            recipe.get("file") == base_recipe["file"] and
            recipe.get("sha256") == base_recipe["sha256"] and
            recipe.get("directory") == base_recipe["directory"] and
            recipe.get("env") == base_recipe["env"],
            "Photo overlay must extend its exact absolute-path predecessor recipe")
    secure_file(compose_path)
    require(sha(compose_path) == base_recipe["sha256"],
            "Frozen predecessor Compose base recipe differs from its protected hash")
    compose_config = json.loads(
        publisher["compose"](base_recipe, ["--profile", "*", "config", "--format", "json"]))
    require(compose_config.get("name") == publisher["PROJECT"] and
            isinstance(compose_config.get("services"), dict) and
            service_name in compose_config["services"],
            "Frozen predecessor Compose project/service identity differs")
    base_service = compose_config["services"][service_name]
    base_mounts = base_recipe["mounts"]
    require(set(recipe["mounts"]) == set(base_mounts),
            "Photo overlay may not add, remove, or retarget existing runtime mounts")
    source_target = "/var/www/html"
    build_target = "/var/www/html/public/build"
    allowed_targets = {source_target, build_target}
    deltas = []
    for target, base_mount in base_mounts.items():
        mount = recipe["mounts"][target]
        if mount != base_mount:
            expected = dict(base_mount)
            expected["source"] = mount.get("source")
            require(target in allowed_targets and mount == expected and mount["type"] == "bind",
                    "Photo overlay changed an unapproved bind mount property")
            deltas.append(target)
    require(deltas, "Photo overlay has no authorized source/assets bind delta")
    expected_source = str(PHOTO / "source") if generation == "candidate" else base_mounts[source_target]["source"]
    expected_build = str(PHOTO / ("candidate-assets" if generation == "candidate" else "rollback-assets"))
    require(recipe["mounts"][source_target]["source"] == expected_source and
            recipe["mounts"][build_target]["source"] == expected_build and
            set(deltas) == ({source_target, build_target} if generation == "candidate" else {build_target}),
            "Photo overlay source/assets paths differ from its fixed generation contract")

    volumes = base_service.get("volumes", [])
    require(isinstance(volumes, list), "Frozen predecessor service volume map is malformed")
    by_target = {item.get("target"): item for item in volumes if isinstance(item, dict)}
    require(len(by_target) == len(volumes) and set(by_target) == set(base_mounts),
            "Frozen predecessor Compose mount targets differ from its exact native recipe")
    for target, mount in base_mounts.items():
        entry = by_target[target]
        require(entry.get("type") == mount["type"] and
                entry.get("source") == mount["source"] and
                entry.get("read_only", False) == mount["read_only"] and
                (mount["type"] != "bind" or
                 (Path(mount["source"]).is_absolute() and Path(target).is_absolute())),
                "Resolved predecessor Compose paths differ from their immutable recipe")
    overlay_volumes = []
    for target in deltas:
        prior = by_target[target]
        mount = recipe["mounts"][target]
        require(prior.get("type") == "bind" and prior.get("source") == base_mounts[target]["source"] and
                prior.get("read_only", False) == base_mounts[target]["read_only"],
                "Frozen predecessor Compose bind preimage differs from its exact native recipe")
        replacement = copy.deepcopy(prior)
        replacement["source"] = mount["source"]
        overlay_volumes.append(replacement)

    require(set(compose_config) == {"name", "services", "networks", "volumes"},
            "Frozen predecessor Compose root contains an unapproved top-level resource category")
    network_definitions = copy.deepcopy(compose_config["networks"])
    for name, resource in network_definitions.items():
        require(isinstance(resource, dict) and isinstance(resource.get("name"), str) and
                set(resource) <= {"external", "name", "internal", "ipam"} and
                ("external" not in resource or isinstance(resource["external"], bool)) and
                ("internal" not in resource or isinstance(resource["internal"], bool)) and
                resource.get("ipam", {}) == {},
                "Photo overlay network resources must preserve only reviewed nonsecret identities")
    volume_definitions = copy.deepcopy(compose_config["volumes"])
    for name, resource in volume_definitions.items():
        require(isinstance(resource, dict) and isinstance(resource.get("name"), str) and
                set(resource) <= {"external", "name"} and
                ("external" not in resource or isinstance(resource["external"], bool)),
                "Photo overlay volume resources must preserve only reviewed nonsecret identities")

    base_service_names = sorted(compose_config["services"])
    overlay_services = {
        name: {"extends": {"file": str(compose_path), "service": name}}
        for name in base_service_names
    }
    overlay_services[service_name]["volumes"] = overlay_volumes
    overlay = {
        "name": publisher["PROJECT"],
        "services": overlay_services,
        "networks": network_definitions,
        "volumes": volume_definitions,
    }
    encoded = json_bytes(overlay)
    if recipe_path.exists() or recipe_path.is_symlink():
        secure_file(recipe_path)
        require(read_regular(recipe_path) == encoded,
                "Pinned private PHOTO Compose overlay changed")
    else:
        require(not PHOTO_PLAN.exists() and not PHOTO_PLAN.is_symlink(),
                "Immutable PHOTO plan exists but its Compose overlay is missing")
        atomic_write(recipe_path, encoded)
    recipe["file"] = str(recipe_path)
    recipe["sha256"] = sha(recipe_path)
    recipe["photo_overlay"] = {
        "base_file": str(compose_path),
        "base_sha256": base_recipe["sha256"],
        "service": service_name,
        "generation": generation,
        "file": str(recipe_path),
        "sha256": recipe["sha256"],
        "extended_services": base_service_names,
        "bind_deltas": [
            {"target": target, "source": recipe["mounts"][target]["source"],
             "type": "bind", "read_only": recipe["mounts"][target]["read_only"]}
            for target in sorted(deltas)
        ],
    }
    return recipe


def verify_photo_overlays(publisher: dict[str, Any], plan: dict[str, Any]) -> None:
    generated_labels = {
        "com.docker.compose.config-hash",
        "com.docker.compose.project.config_files",
        "com.docker.compose.project.environment_file",
        "com.docker.compose.replace",
    }
    base_plan = read_json(Path(plan["photo_predecessor_plan_path"]))
    for service in SERVICES:
        base_recipe = base_plan["services"][service]["candidate"]
        base_config = json.loads(publisher["compose"](base_recipe, ["--profile", "*", "config", "--format", "json"]))
        base_service_names = sorted(base_config.get("services", {}))
        require(base_config.get("name") == publisher["PROJECT"] and
                set(base_config) == {"name", "services", "networks", "volumes"} and
                service in base_service_names,
                "Frozen predecessor Compose project/service/resource identity differs")
        for generation in ("candidate", "rollback"):
            recipe = plan["services"][service][generation]
            overlay_contract = recipe["photo_overlay"]
            resolved = json.loads(publisher["compose"](recipe, ["--profile", "*", "config", "--format", "json"]))
            require(resolved.get("name") == publisher["PROJECT"] and
                    set(resolved) == set(base_config) and
                    set(resolved.get("services", {})) == set(base_service_names) and
                    overlay_contract.get("extended_services") == base_service_names,
                    "PHOTO Compose overlay did not preserve the full pinned predecessor service set")
            require(resolved.get("networks") == base_config.get("networks") and
                    resolved.get("volumes") == base_config.get("volumes"),
                    "PHOTO Compose overlay changed full-project network/volume identities")

            for base_service_name in base_service_names:
                base_service = copy.deepcopy(base_config["services"][base_service_name])
                resolved_service = copy.deepcopy(resolved["services"][base_service_name])
                if base_service_name != service:
                    require(resolved_service == base_service,
                            "PHOTO Compose overlay changed a non-selected predecessor service")
                    continue

                base_labels = base_service.get("labels", {})
                resolved_labels = resolved_service.get("labels", {})
                require(isinstance(base_labels, dict) and isinstance(resolved_labels, dict),
                        "Selected Compose service labels are not normalized mappings")
                base_service["labels"] = {
                    key: value for key, value in base_labels.items() if key not in generated_labels
                }
                resolved_service["labels"] = {
                    key: value for key, value in resolved_labels.items() if key not in generated_labels
                }

                base_recipe_mounts = base_recipe["mounts"]
                base_volume_entries = base_service.get("volumes", [])
                require(isinstance(base_volume_entries, list),
                        "Predecessor resolved service volume map is malformed")
                expected_volumes = {
                    item["target"]: copy.deepcopy(item) for item in base_volume_entries
                }
                require(len(expected_volumes) == len(base_volume_entries) and
                        set(expected_volumes) == set(base_recipe_mounts),
                        "Predecessor resolved service mount targets differ from its native recipe")
                for target, mount in base_recipe_mounts.items():
                    item = expected_volumes[target]
                    require(item.get("type") == mount["type"] and item.get("source") == mount["source"] and
                            item.get("read_only", False) == mount["read_only"] and
                            (mount["type"] != "bind" or Path(mount["source"]).is_absolute()),
                            "Predecessor resolved Compose mount source differs from its exact absolute native path")
                for delta in overlay_contract["bind_deltas"]:
                    require(delta["target"] in expected_volumes,
                            "PHOTO Compose overlay bind target is absent from its predecessor")
                    expected_volumes[delta["target"]]["source"] = delta["source"]
                resolved_entries = resolved_service.get("volumes", [])
                require(isinstance(resolved_entries, list),
                        "PHOTO resolved service volume map is malformed")
                actual_volumes = {item["target"]: item for item in resolved_entries}
                require(len(actual_volumes) == len(resolved_entries) and actual_volumes == expected_volumes,
                        "PHOTO Compose overlay resolved bind map differs beyond pinned source/assets")
                for target, mount in recipe["mounts"].items():
                    item = actual_volumes[target]
                    require(item.get("type") == mount["type"] and item.get("source") == mount["source"] and
                            item.get("read_only", False) == mount["read_only"] and
                            (mount["type"] != "bind" or Path(mount["source"]).is_absolute()),
                            "PHOTO resolved Compose path differs from its exact nonsecret bind delta")
                base_service.pop("volumes", None)
                resolved_service.pop("volumes", None)
                require(base_service == resolved_service,
                        "PHOTO Compose overlay changed selected service config beyond approved labels/mounts")








def check_source_tree(publisher: dict[str, Any], journal: dict[str, Any]) -> None:
    root = Path(journal["source_root"])
    no_links(root)
    require(publisher["digest"](publisher["tree"](root)) == journal["source_tree_sha256"],
            "Exact candidate Git source tree changed")
    require((root / "public/storage").is_symlink() and
            os.readlink(root / "public/storage") == "/var/www/html/storage/app/public",
            "Candidate runtime storage symlink changed")


def save_candidate_recipe_hashes(journal: dict[str, Any]) -> None:
    journal["recipe_sha256"] = {
        service + "." + generation: sha(PHOTO / (service + ".photo-" + generation + ".private.json"))
        for service in SERVICES for generation in ("candidate", "rollback")
    }


def verify_candidate_recipe_hashes(journal: dict[str, Any]) -> None:
    for key, expected in journal["recipe_sha256"].items():
        service, generation = key.split(".", 1)
        require(sha(PHOTO / (service + ".photo-" + generation + ".private.json")) == expected,
                "Photo " + generation + " Compose recipe drift")


def copy_build_tree(source: Path, destination: Path, publisher: dict[str, Any]) -> dict[str, Any]:
    source_records = publisher["tree"](source)
    require("manifest.json" in source_records, "Candidate build lacks manifest.json")
    destination.mkdir(mode=0o700)
    for base, directories, files in os.walk(source, topdown=True, followlinks=False):
        source_base = Path(base)
        relative = source_base.relative_to(source)
        target_base = destination / relative
        target_base.mkdir(mode=0o700, parents=True, exist_ok=True)
        for name in directories:
            original = source_base / name
            require(not original.is_symlink() and original.is_dir(), "Linked/special build directory refused")
            (target_base / name).mkdir(mode=0o700, exist_ok=True)
        for name in files:
            original = source_base / name
            require(not original.is_symlink() and original.is_file(), "Linked/special build artifact refused")
            target = target_base / name
            data = read_regular(original)
            require_headroom(len(data) + 4096, 1)
            mode = stat.S_IMODE(original.stat(follow_symlinks=False).st_mode)
            fd = os.open(target, os.O_WRONLY | os.O_CREAT | os.O_EXCL | os.O_NOFOLLOW, 0o600)
            with os.fdopen(fd, "wb") as stream:
                stream.write(data)
                stream.flush()
                os.fsync(stream.fileno())
            os.chmod(target, (mode & 0o555) | 0o444, follow_symlinks=False)
    for base, directories, _files in os.walk(destination, topdown=False, followlinks=False):
        for name in directories:
            os.chmod(Path(base) / name, 0o555, follow_symlinks=False)
        os.chmod(base, 0o555, follow_symlinks=False)
    staged = publisher["tree"](destination)
    require({name: (value["sha256"], value["bytes"]) for name, value in staged.items()} ==
            {name: (value["sha256"], value["bytes"]) for name, value in source_records.items()},
            "Staged immutable build differs from source")
    manifest = json.loads(read_regular(destination / "manifest.json"))
    require(isinstance(manifest, dict) and bool(manifest), "Candidate manifest is empty or malformed")
    for entry in manifest.values():
        require(isinstance(entry, dict), "Candidate manifest entry is invalid")
        files = [entry.get("file"), *entry.get("css", []), *entry.get("assets", [])]
        for name in files:
            require(isinstance(name, str) and name and not Path(name).is_absolute() and
                    ".." not in Path(name).parts and (destination / name).is_file(),
                    "Candidate manifest closure is incomplete or unsafe")
        for field in ("imports", "dynamicImports"):
            require(all(isinstance(name, str) and name in manifest for name in entry.get(field, [])),
                    "Candidate manifest import closure is incomplete")
    return staged
def asset_target(root: Path, relative: str) -> Path:
    require(relative and "\\" not in relative and
            all(part not in {"", ".", ".."} for part in relative.split("/")) and
            not Path(relative).is_absolute(), "Unsafe immutable asset path")
    target = root.joinpath(*Path(relative).parts)
    parent = root
    for part in Path(relative).parts[:-1]:
        parent = parent / part
        if parent.exists():
            require(not parent.is_symlink() and parent.is_dir(), "Asset parent is not a real directory")
        else:
            parent.mkdir(mode=0o700)
    return target


def assemble_candidate_assets(staged: Path, active_root: Path, destination: Path,
                             old_manifest_sha256: str, new_manifest_sha256: str,
                             publisher: dict[str, Any]) -> tuple[dict[str, Any], dict[str, Any]]:
    destination.mkdir(mode=0o700)
    linked_predecessor_active = 0
    linked_staged = 0
    old_records = publisher["tree"](active_root)
    for relative, record in old_records.items():
        source = active_root / relative
        target_name = "manifest." + old_manifest_sha256 + ".json" if relative == "manifest.json" else relative
        target = asset_target(destination, target_name)
        if target.exists():
            require(target.is_file() and sha(target) == record["sha256"], "Predecessor asset collision")
        else:
            os.link(source, target, follow_symlinks=False)
            linked_predecessor_active += 1
    staged_records = publisher["tree"](staged)
    for relative, record in staged_records.items():
        if relative == "manifest.json":
            continue
        target = asset_target(destination, relative)
        if target.exists():
            require(target.is_file() and sha(target) == record["sha256"],
                    "Candidate and predecessor asset path collision")
        else:
            os.link(staged / relative, target, follow_symlinks=False)
            linked_staged += 1
    for manifest_name in ("manifest.json", "manifest." + new_manifest_sha256 + ".json"):
        target = asset_target(destination, manifest_name)
        if target.exists():
            require(not target.is_symlink() and target.is_file() and sha(target) == new_manifest_sha256,
                    "Candidate manifest alias collision")
        else:
            os.link(staged / "manifest.json", target, follow_symlinks=False)
            linked_staged += 1
    fd = os.open(destination, os.O_RDONLY | os.O_DIRECTORY | os.O_NOFOLLOW)
    try:
        os.fsync(fd)
    finally:
        os.close(fd)
    for base, directories, _files in os.walk(destination, topdown=False, followlinks=False):
        for name in directories:
            os.chmod(Path(base) / name, 0o555, follow_symlinks=False)
        os.chmod(base, 0o555, follow_symlinks=False)
    records = publisher["tree"](destination)
    require(sha(destination / "manifest.json") == new_manifest_sha256 and
            sha(destination / ("manifest." + old_manifest_sha256 + ".json")) == old_manifest_sha256 and
            sha(destination / ("manifest." + new_manifest_sha256 + ".json")) == new_manifest_sha256,
            "Candidate asset union manifest identities differ")
    for relative, record in old_records.items():
        target_name = "manifest." + old_manifest_sha256 + ".json" if relative == "manifest.json" else relative
        require(records[target_name]["sha256"] == record["sha256"] and
                records[target_name]["bytes"] == record["bytes"],
                "Candidate asset union lost a predecessor artifact")
    for relative, record in staged_records.items():
        if relative != "manifest.json":
            require(records[relative]["sha256"] == record["sha256"] and
                    records[relative]["bytes"] == record["bytes"],
                    "Candidate asset union lost a successor build artifact")
    publisher["durable"](destination)
    return records, {"predecessor_active": linked_predecessor_active, "staged_build": linked_staged}


def assemble_rollback_assets(candidate_root: Path, active_root: Path, destination: Path,
                             old_manifest_sha256: str, new_manifest_sha256: str,
                             publisher: dict[str, Any]) -> tuple[dict[str, Any], dict[str, int]]:
    require(sha(active_root / "manifest.json") == old_manifest_sha256 and
            sha(candidate_root / "manifest.json") == new_manifest_sha256 and
            sha(candidate_root / ("manifest." + old_manifest_sha256 + ".json")) == old_manifest_sha256 and
            sha(candidate_root / ("manifest." + new_manifest_sha256 + ".json")) == new_manifest_sha256,
            "Candidate and predecessor manifest closures do not match the fixed rollback contract")
    candidate_records = publisher["tree"](candidate_root)
    active_manifest = active_root / "manifest.json"
    destination.mkdir(mode=0o700)
    linked_candidate = 0
    linked_predecessor_manifest = 0
    for relative, candidate_record in candidate_records.items():
        source = active_manifest if relative == "manifest.json" else candidate_root / relative
        target = asset_target(destination, relative)
        os.link(source, target, follow_symlinks=False)
        if relative == "manifest.json":
            linked_predecessor_manifest += 1
            expected_sha256 = old_manifest_sha256
            expected_bytes = active_manifest.stat(follow_symlinks=False).st_size
        else:
            linked_candidate += 1
            expected_sha256 = candidate_record["sha256"]
            expected_bytes = candidate_record["bytes"]
        require(sha(target) == expected_sha256 and target.stat().st_size == expected_bytes,
                "Photo rollback union differs from its predecessor-manifest/candidate asset closure")
    for base, directories, _files in os.walk(destination, topdown=False, followlinks=False):
        for name in directories:
            os.chmod(Path(base) / name, 0o555, follow_symlinks=False)
        os.chmod(base, 0o555, follow_symlinks=False)
    records = publisher["tree"](destination)
    require(publisher["sha"](destination / "manifest.json") == old_manifest_sha256 and
            publisher["sha"](destination / ("manifest." + old_manifest_sha256 + ".json")) == old_manifest_sha256 and
            publisher["sha"](destination / ("manifest." + new_manifest_sha256 + ".json")) == new_manifest_sha256,
            "Photo rollback union does not retain both manifest identities")
    require(set(records) == set(candidate_records),
            "Photo rollback union lost candidate chunks or introduced an unapproved path")
    for relative, candidate_record in candidate_records.items():
        if relative == "manifest.json":
            expected_sha256 = old_manifest_sha256
            expected_bytes = active_manifest.stat(follow_symlinks=False).st_size
        else:
            expected_sha256 = candidate_record["sha256"]
            expected_bytes = candidate_record["bytes"]
        require(records[relative]["sha256"] == expected_sha256 and
                records[relative]["bytes"] == expected_bytes,
                "Photo rollback union lost a predecessor or candidate asset")
    publisher["durable"](destination)
    return records, {"candidate_union": linked_candidate, "predecessor_manifest": linked_predecessor_manifest}


def verify_photo_authority(args: argparse.Namespace, publisher: dict[str, Any] | None = None) -> None:
    if publisher is None:
        publisher = frozen_publisher()
    secure_file(PHOTO_PLAN)
    secure_file(PHOTO_AUTHORITY)
    require(sha(PHOTO_PLAN) == args.photo_plan_sha256 and
            sha(PHOTO_AUTHORITY) == args.photo_authority_sha256,
            "Explicit current-OMR photo plan/authority digest differs")
    plan = read_json(PHOTO_PLAN)
    authority = read_json(PHOTO_AUTHORITY)
    predecessor_authority(publisher, args)
    predecessor_state = read_json(PHOTO / "base" / "predecessor-state.private.json")
    current_plan = read_json(CURRENT_OMR_PLAN)
    require(plan.get("format") == "photo-terminal-successor-plan-v1" and
            authority.get("format") == "photo-terminal-successor-authority-v1" and
            plan.get("transaction_id") == authority.get("transaction_id") == args.transaction_id and
            plan.get("predecessor_mode") == authority.get("predecessor_mode") == "terminal-photo-rollback" and
            plan.get("predecessor_plan_sha256") == authority.get("predecessor_plan_sha256") == args.predecessor_photo_plan_sha256 and
            plan.get("predecessor_state_sha256") == authority.get("predecessor_state_sha256") == args.predecessor_photo_state_sha256 and
            plan.get("predecessor_provenance_sha256") == authority.get("predecessor_provenance_sha256") == args.predecessor_photo_authority_sha256 and
            plan.get("predecessor_journal_sha256") == authority.get("predecessor_journal_sha256") == args.predecessor_photo_journal_sha256 and
            plan.get("predecessor_plan_path") == authority.get("predecessor_plan_path") == str(PREDECESSOR_PHOTO_PLAN) and
            sha(PHOTO / "base" / "predecessor-plan.private.json") == args.predecessor_photo_plan_sha256 and
            sha(PHOTO / "base" / "predecessor-state.private.json") == args.predecessor_photo_state_sha256 and
            sha(PHOTO / "base" / "predecessor-authority.private.json") == args.predecessor_photo_authority_sha256 and
            sha(PHOTO / "base" / "predecessor-journal.private.json") == args.predecessor_photo_journal_sha256 and
            plan.get("predecessor_ids") == authority.get("predecessor_ids") == predecessor_state.get("rollback_ids") and
            plan.get("effective_predecessor_plan_path") == authority.get("effective_predecessor_plan_path") ==
            str(PHOTO / "base" / "effective-predecessor-plan.private.json") and
            plan.get("effective_predecessor_plan_sha256") ==
            authority.get("effective_predecessor_plan_sha256") ==
            sha(Path(plan["effective_predecessor_plan_path"])) and
            plan.get("base_omr_candidate_ids") == authority.get("base_omr_candidate_ids") and
            plan.get("base_omr_plan_sha256") == authority.get("base_omr_plan_sha256") == args.plan_sha256 and
            plan.get("base_omr_state_sha256") == authority.get("base_omr_state_sha256") == args.base_state_sha256 and
            plan.get("base_omr_provenance_sha256") == authority.get("base_omr_provenance_sha256") == args.authority_sha256 and
            authority.get("runtime_predecessor_ids") == authority.get("predecessor_ids") and
            plan.get("candidate_commit") == authority.get("candidate_commit") == args.candidate_commit and
            plan.get("build_source_commit") == authority.get("build_source_commit") == args.candidate_commit and
            plan.get("parent_build_tree_sha256") == authority.get("parent_build_tree_sha256") and
            plan.get("source_root") == authority.get("source_root") == str(PHOTO / "source") and
            plan.get("source_tree_sha256") == authority.get("source_tree_sha256") and
            plan.get("source_link_counts") == authority.get("source_link_counts") and
            plan.get("source_hardlink_metadata_effect") == authority.get("source_hardlink_metadata_effect") and
            plan.get("candidate_asset_root") == authority.get("candidate_asset_root") == str(PHOTO / "candidate-assets") and
            plan.get("candidate_asset_tree_sha256") == authority.get("candidate_asset_tree_sha256") and
            plan.get("rollback_asset_root") == authority.get("rollback_asset_root") == str(PHOTO / "rollback-assets") and
            plan.get("rollback_asset_tree_sha256") == authority.get("rollback_asset_tree_sha256") and
            plan.get("asset_link_counts") == authority.get("asset_link_counts") and
            plan.get("asset_hardlink_metadata_effect") == authority.get("asset_hardlink_metadata_effect") and
            plan.get("old_manifest_sha256") == authority.get("old_manifest_sha256") == args.old_manifest_sha256 and
            plan.get("new_manifest_sha256") == authority.get("new_manifest_sha256") and
            plan.get("staged_build") == authority.get("staged_build") == str(PHOTO / "assets") and
            plan.get("staged_build_tree_sha256") == authority.get("staged_build_tree_sha256") and
            plan.get("build_provenance_path") == authority.get("build_provenance_path") and
            plan.get("build_provenance_sha256") == authority.get("build_provenance_sha256") and
            plan.get("acceptance_receipt_path") == authority.get("acceptance_receipt_path") and
            plan.get("acceptance_receipt_sha256") == authority.get("acceptance_receipt_sha256") and
            plan.get("migration_pins") and
            plan.get("runtime_mountpoints") == authority.get("runtime_mountpoints") and
            plan.get("runtime_directory_mountpoints") == authority.get("runtime_directory_mountpoints") and
            plan.get("compose_overlay_contract") == authority.get("compose_overlay_contract") and
            plan.get("recipe_sha256") == authority.get("recipe_sha256") and
            authority.get("plan_sha256") == args.photo_plan_sha256 and
            authority.get("release_path") == str(PHOTO) and
            plan.get("operator_sha256") == authority.get("operator_sha256") == sha(SELF) and
            authority.get("schema_helper_sha256") == sha(SCHEMA_HELPER) and
            authority.get("frozen_tool_sha256") == current_plan["tool_sha256"],
            "Current OMR photo successor plan/authority or predecessor snapshots differ")
    staged_build = Path(authority["staged_build"])
    staged_records = publisher["tree"](staged_build)
    require(publisher["digest"](staged_records) == authority["staged_build_tree_sha256"] and
            sha(staged_build / "manifest.json") == authority["new_manifest_sha256"],
            "Pinned staged build or manifest changed")
    validate_build_provenance(Path(authority["build_provenance_path"]),
                              authority["build_provenance_sha256"], args.candidate_commit,
                              authority["new_manifest_sha256"], staged_records, publisher)
    validate_acceptance_receipt(Path(authority["acceptance_receipt_path"]),
                                authority["acceptance_receipt_sha256"], args.candidate_commit,
                                authority["parent_build_tree_sha256"],
                                authority["new_manifest_sha256"], plan["migration_pins"])

def ensure_journal(expected: dict[str, Any]) -> dict[str, Any]:
    secure_file(JOURNAL)
    journal = read_json(JOURNAL)
    require(journal.get("format") == "photo-terminal-successor-journal-v1", "Unknown terminal PHOTO successor journal")
    for key, value in expected.items():
        require(journal.get(key) == value, "Photo successor journal authority mismatch: " + key)
    require(journal.get("schema_must_be_retained_on_rollback") is True and
            journal.get("policy_or_assent_mutation") is False and
            journal.get("migration_prefix_before") == 0,
            "Photo transaction violates its immutable additive/no-assent contract")
    return journal


def expected_from_args(args: argparse.Namespace, publisher: dict[str, Any] | None = None) -> dict[str, Any]:
    verify_photo_authority(args, publisher)
    plan = read_json(PHOTO_PLAN)
    authority = read_json(PHOTO_AUTHORITY)
    return {
        "transaction_id": args.transaction_id,
        "candidate_commit": args.candidate_commit,
        "release_path": str(PHOTO),
        "predecessor_mode": "terminal-photo-rollback",
        "predecessor_plan_sha256": args.predecessor_photo_plan_sha256,
        "predecessor_state_sha256": args.predecessor_photo_state_sha256,
        "predecessor_provenance_sha256": args.predecessor_photo_authority_sha256,
        "predecessor_journal_sha256": args.predecessor_photo_journal_sha256,
        "predecessor_plan_path": str(PREDECESSOR_PHOTO_PLAN),
        "effective_predecessor_plan_path": authority["effective_predecessor_plan_path"],
        "effective_predecessor_plan_sha256": authority["effective_predecessor_plan_sha256"],
        "base_omr_candidate_ids": authority["base_omr_candidate_ids"],
        "predecessor_ids": authority["predecessor_ids"],
        "base_omr_plan_sha256": args.plan_sha256,
        "base_omr_state_sha256": args.base_state_sha256,
        "base_omr_provenance_sha256": args.authority_sha256,
        "photo_plan_sha256": args.photo_plan_sha256,
        "photo_authority_sha256": args.photo_authority_sha256,
        "candidate_source_paths": plan["candidate_source_paths"],
        "build_source_commit": plan["build_source_commit"],
        "parent_build_tree_sha256": plan["parent_build_tree_sha256"],
        "migration_pins": plan["migration_pins"],
        "old_manifest_sha256": plan["old_manifest_sha256"],
        "new_manifest_sha256": plan["new_manifest_sha256"],
        "staged_build": plan["staged_build"],
        "staged_build_tree_sha256": plan["staged_build_tree_sha256"],
        "build_provenance_path": plan["build_provenance_path"],
        "build_provenance_sha256": plan["build_provenance_sha256"],
        "acceptance_receipt_path": plan["acceptance_receipt_path"],
        "acceptance_receipt_sha256": plan["acceptance_receipt_sha256"],
        "source_root": authority["source_root"],
        "source_tree_sha256": authority["source_tree_sha256"],
        "source_link_counts": authority["source_link_counts"],
        "source_hardlink_metadata_effect": authority["source_hardlink_metadata_effect"],
        "runtime_mountpoints": plan["runtime_mountpoints"],
        "runtime_directory_mountpoints": plan["runtime_directory_mountpoints"],
        "candidate_asset_root": authority["candidate_asset_root"],
        "candidate_asset_tree_sha256": plan["candidate_asset_tree_sha256"],
        "rollback_asset_root": authority["rollback_asset_root"],
        "rollback_asset_tree_sha256": plan["rollback_asset_tree_sha256"],
        "asset_link_counts": authority["asset_link_counts"],
        "asset_hardlink_metadata_effect": authority["asset_hardlink_metadata_effect"],
        "compose_overlay_contract": plan["compose_overlay_contract"],
        "recipe_sha256": plan["recipe_sha256"],
        "build_tree_sha256": plan["parent_build_tree_sha256"],
    }







def prepare(args: argparse.Namespace) -> None:
    require(args.transaction_id and len(args.transaction_id) == 64 and
            set(args.transaction_id) <= set("0123456789abcdef"), "A unique 64-hex transaction ID is required")
    publisher = frozen_publisher()
    with locks(publisher):
        plan, state, authority = predecessor_authority(publisher, args)
        require(state.get("phase") == "rollback-live" and state.get("generation") == "rollback",
                "Terminal PHOTO predecessor is not rollback-live")
        effective_plan = copy.deepcopy(authority["effective_plan"])
        for service in SERVICES:
            effective_plan["services"][service]["candidate"] = copy.deepcopy(
                effective_plan["services"][service]["rollback"])
        predecessor_plan_path = PHOTO / "base" / "effective-predecessor-plan.private.json"
        require(sha(Path(authority["active_manifest"]["root"]) / "manifest.json") ==
                args.old_manifest_sha256,
                "Current terminal PHOTO active manifest differs")
        exact_commit(args.candidate_commit)
        pins = migration_pins(args.candidate_commit, args.migration_sha256)
        changed = source_delta(BASE_RUNTIME_COMMIT, args.candidate_commit)
        source_entries = git_source_entries(args.candidate_commit)
        source_directory_inodes, source_file_mountpoint_inodes = source_mountpoint_inode_budget(
            publisher, effective_plan, source_entries)
        changed_set = {path.removeprefix("system/") for path in changed}
        source_bytes = 0
        for mode, oid, relative in source_entries:
            if relative in changed_set and mode != "120000" and not relative.endswith(
                    (".sqlite", ".sqlite3", ".db", ".db-wal", ".db-shm", ".db-journal")):
                source_bytes += int(git_output(["cat-file", "-s", oid], "Candidate source blob size")) + 4096
        require(set(pins) <= set(changed), "At least one fixed photo migration is absent from candidate commit delta")
        require(all(not path.startswith("system/database/migrations/") or path in pins for path in changed),
                "Candidate introduces unrelated migration files")
        require(not any(path.startswith(("system/storage/", "system/vendor/", "system/public/build/")) or
                        path in {"system/composer.json", "system/composer.lock",
                                 "system/package.json", "system/package-lock.json"}
                        for path in changed),
                "Candidate changes protected data or dependency/build boundaries")
        dependency_base_commit = plan["omr_successor"]["source_commit"]
        for path in ("system/composer.json", "system/composer.lock"):
            require(git_output(["rev-parse", args.candidate_commit + ":" + path], "Candidate dependency pin") ==
                    git_output(["rev-parse", dependency_base_commit + ":" + path], "Predecessor dependency pin"),
                    "Photo candidate changed Composer dependencies; pinned vendor reuse is not authorized")
        require(classify_schema(publisher) == 0, "Photo migrations already exist; prepare requires the exact empty prefix")
        # Assets/build and proof remain explicit parent pins. Source/vendor are shared
        # R2 dependencies; this journal never copies those multi-gigabyte trees.
        build = Path(os.path.abspath(args.build))
        no_links(build)
        require(build.is_dir() and CACHE in build.parents and CURRENT_OMR not in build.parents,
                "Build must be a separate ignored-cache directory")
        tree = publisher["tree"](build)
        require(args.build_source_commit == args.candidate_commit,
                "Build provenance must name the exact candidate source commit")
        require(publisher["digest"](tree) == args.build_tree_sha256,
                "Build tree differs from the parent-supplied exact tree pin")
        require(publisher["sha"](build / "manifest.json") == args.new_manifest_sha256,
                "Build manifest differs from its explicit pin")
        require(args.new_manifest_sha256 != args.old_manifest_sha256,
                "Photo successor must provide a distinct complete manifest")
        build_provenance_path = Path(os.path.abspath(args.build_provenance))
        validate_build_provenance(
            build_provenance_path, args.build_provenance_sha256, args.candidate_commit,
            args.new_manifest_sha256, tree, publisher,
        )
        acceptance_receipt_path = Path(os.path.abspath(args.acceptance_receipt))
        validate_acceptance_receipt(
            acceptance_receipt_path, args.acceptance_receipt_sha256, args.candidate_commit,
            args.build_tree_sha256, args.new_manifest_sha256, pins,
        )
        for path, digest in pins.items():
            require(sha_bytes(migration_blob(args.candidate_commit, path)) == digest,
                    "Migration source hash changed during locked preparation")
        predecessor_assets = publisher["tree"](Path(authority["asset_roots"]["active"]["root"]))
        fs = os.statvfs(CACHE)
        required_bytes = FLOOR_BYTES + source_bytes + sum(record["bytes"] + 4096 for record in tree.values()) + 1024 * 1024
        required_inodes = (FLOOR_INODES + len(changed) + len(tree) + 2 * len(predecessor_assets) +
                           source_directory_inodes + source_file_mountpoint_inodes + 16)
        require(fs.f_bavail * fs.f_frsize >= required_bytes and fs.f_favail >= required_inodes,
                "Insufficient cache headroom above the 2 GiB/10k-inode reserve and new material")
        require(not PHOTO.exists() and not PHOTO.is_symlink(),
                "Photo successor release root already exists; no adoption or overwrite is permitted")
        PHOTO.mkdir(mode=0o700)
        predecessor_provenance = CURRENT_OMR_PROVENANCE
        secure_file(predecessor_provenance)
        provenance_bytes = read_regular(predecessor_provenance)
        require(sha_bytes(provenance_bytes) == args.authority_sha256,
                "Current OMR provenance receipt differs from its explicit pin")
        atomic_write(PHOTO / "provenance.private.json", provenance_bytes)
        (PHOTO / "base").mkdir(mode=0o700)
        initial_state = copy.deepcopy(state)
        initial_state["phase"] = "prepared"
        initial_state["transaction_id"] = args.transaction_id
        initial_state["predecessor_ids"] = authority["predecessor_ids"]
        initial_state["base_omr_candidate_ids"] = authority["base_omr_candidate_ids"]
        atomic_write(PHOTO / "state.private.json", json_bytes(initial_state))
        predecessor_state_path = PREDECESSOR_PHOTO_STATE
        atomic_write(PHOTO / "base" / "predecessor-state.private.json",
                     read_regular(predecessor_state_path))
        atomic_write(PHOTO / "base" / "predecessor-plan.private.json",
                     read_regular(PREDECESSOR_PHOTO_PLAN))
        atomic_write(PHOTO / "base" / "predecessor-authority.private.json",
                     read_regular(PREDECESSOR_PHOTO_AUTHORITY))
        atomic_write(PHOTO / "base" / "predecessor-journal.private.json",
                     read_regular(PREDECESSOR_PHOTO_JOURNAL))
        atomic_write(PHOTO / "base" / "omr-plan.private.json",
                     read_regular(CURRENT_OMR_PLAN))
        atomic_write(PHOTO / "base" / "omr-state.private.json",
                     read_regular(CURRENT_OMR_STATE))
        atomic_write(PHOTO / "base" / "predecessor-provenance.private.json", provenance_bytes)
        atomic_write(predecessor_plan_path, json_bytes(effective_plan))
        candidate_mounts: dict[str, Any] = {}
        for service in SERVICES:
            for target, mount in effective_plan["services"][service]["candidate"]["mounts"].items():
                existing = candidate_mounts.get(target)
                if existing is not None:
                    existing_source = Path(existing.get("source", ""))
                    current_source = Path(mount.get("source", ""))
                    require(existing["type"] == mount["type"] and
                            (existing["type"] == "volume" or
                             existing_source.is_dir() == current_source.is_dir()),
                            "Candidate services disagree about nested mountpoint shape")
                else:
                    candidate_mounts[target] = mount
        source_root, source_records, runtime_mountpoints, directory_mountpoints, source_counts = assemble_source_tree(
            args.candidate_commit, publisher, candidate_mounts, runtime_tmpfs_targets(publisher, effective_plan), changed)
        staged_build = PHOTO / "assets"
        staged_records = copy_build_tree(build, staged_build, publisher)
        require(publisher["sha"](staged_build / "manifest.json") == args.new_manifest_sha256,
                "Staged build manifest differs from candidate pin")
        candidate_asset_root = PHOTO / "candidate-assets"
        candidate_asset_records, candidate_asset_links = assemble_candidate_assets(
            staged_build, Path(authority["asset_roots"]["active"]["root"]),
            candidate_asset_root, args.old_manifest_sha256, args.new_manifest_sha256, publisher)
        rollback_asset_root = PHOTO / "rollback-assets"
        rollback_asset_records, rollback_asset_links = assemble_rollback_assets(
            candidate_asset_root, Path(authority["asset_roots"]["active"]["root"]),
            rollback_asset_root, args.old_manifest_sha256, args.new_manifest_sha256, publisher)
        asset_link_counts = {
            "candidate_union": candidate_asset_links,
            "rollback_union": rollback_asset_links,
        }
        asset_hardlink_metadata_effect = (
            "hardlink creation may change link count and ctime on predecessor active, staged-build, PHOTO candidate-union, "
            "and PHOTO rollback-union inodes; bytes, modes, and mtimes are not modified"
        )
        fs = os.statvfs(CACHE)
        require(fs.f_bavail * fs.f_frsize >= FLOOR_BYTES and fs.f_favail >= FLOOR_INODES,
            "Filesystem reserve fell below 2 GiB/10k inodes during staged materialization")
        journal = {"format": "photo-terminal-successor-journal-v1", "phase": "prepared",
                   "transaction_id": args.transaction_id, "release_path": str(PHOTO),
                   "predecessor_mode": "terminal-photo-rollback",
                   "predecessor_plan_path": str(PREDECESSOR_PHOTO_PLAN),
                   "predecessor_plan_sha256": args.predecessor_photo_plan_sha256,
                   "predecessor_state_sha256": args.predecessor_photo_state_sha256,
                   "predecessor_provenance_sha256": args.predecessor_photo_authority_sha256,
                   "predecessor_journal_sha256": args.predecessor_photo_journal_sha256,
                   "effective_predecessor_plan_path": str(predecessor_plan_path),
                   "effective_predecessor_plan_sha256": sha(predecessor_plan_path),
                   "predecessor_ids": authority["predecessor_ids"],
                   "base_omr_plan_sha256": args.plan_sha256,
                   "base_omr_state_sha256": args.base_state_sha256,
                   "base_omr_provenance_sha256": args.authority_sha256,
                   "base_omr_candidate_ids": authority["base_omr_candidate_ids"],
                   "runtime_predecessor_commit": plan["omr_successor"]["source_commit"],
                   "candidate_commit": args.candidate_commit, "candidate_source_paths": changed,
                   "build_source_commit": args.build_source_commit,
                   "parent_build_tree_sha256": args.build_tree_sha256,
                   "runtime_directory_mountpoints": directory_mountpoints,
                   "source_root": str(source_root),
                   "source_tree_sha256": publisher["digest"](source_records),
                   "runtime_mountpoints": runtime_mountpoints,
                   "source_link_counts": source_counts,
                   "asset_link_counts": asset_link_counts,
                   "asset_hardlink_metadata_effect": asset_hardlink_metadata_effect,
                   "old_manifest_sha256": args.old_manifest_sha256,
                   "new_manifest_sha256": args.new_manifest_sha256,
                   "build_provenance_path": str(build_provenance_path),
                   "build_provenance_sha256": args.build_provenance_sha256,
                   "acceptance_receipt_path": str(acceptance_receipt_path),
                   "acceptance_receipt_sha256": args.acceptance_receipt_sha256,
                   "source_hardlink_metadata_effect": "link count and ctime may change on unchanged R2/B325 inodes; file bytes, mode, and mtime are not modified",
                   "migration_pins": pins, "migration_prefix_before": 0,
                   "staged_build": str(staged_build),
                   "staged_build_tree_sha256": publisher["digest"](staged_records),
                   "candidate_asset_root": str(candidate_asset_root),
                   "candidate_asset_tree_sha256": publisher["digest"](candidate_asset_records),
                   "rollback_asset_root": str(rollback_asset_root),
                   "rollback_asset_tree_sha256": publisher["digest"](rollback_asset_records),
                   "build_tree_sha256": publisher["digest"](tree), "prepared_at": int(time.time()),
                   "schema_must_be_retained_on_rollback": True, "policy_or_assent_mutation": False}
        runtime_plan = photo_plan(publisher, journal, "candidate")
        journal["compose_overlay_contract"] = runtime_plan["photo_overlay_contract"]
        save_candidate_recipe_hashes(journal)
        publisher["inputs"](runtime_plan)
        _current_plan, current_state, _current_authority = predecessor_authority(publisher, args)
        require(sha(PREDECESSOR_PHOTO_PLAN) == args.predecessor_photo_plan_sha256 and
                sha(PREDECESSOR_PHOTO_STATE) == args.predecessor_photo_state_sha256 and
                sha(PREDECESSOR_PHOTO_AUTHORITY) == args.predecessor_photo_authority_sha256 and
                sha(PREDECESSOR_PHOTO_JOURNAL) == args.predecessor_photo_journal_sha256 and
                sha(PHOTO / "base" / "predecessor-plan.private.json") == args.predecessor_photo_plan_sha256 and
                sha(PHOTO / "base" / "predecessor-state.private.json") == args.predecessor_photo_state_sha256 and
                current_state.get("rollback_ids") == authority["predecessor_ids"],
                "Frozen terminal PHOTO predecessor authority or runtime changed during staging")
        check_source_tree(publisher, journal)
        require(classify_schema(publisher) == 0 and
                sha(Path(authority["active_manifest"]["root"]) / "manifest.json") == args.old_manifest_sha256,
                "Predecessor schema or active manifest changed during candidate staging")
        for service in SERVICES:
            current = publisher["current"](service)
            require(current["Id"] == authority["predecessor_ids"][service],
                    "Terminal PHOTO rollback identity changed during candidate staging")
            publisher["validate_runtime"](current, service, effective_plan, "rollback", True)
        for migration_path, expected_sha256 in pins.items():
            require(sha_bytes(migration_blob(args.candidate_commit, migration_path)) == expected_sha256,
                    "Pinned photo migration changed before candidate authority was sealed")
        current_build_records = publisher["tree"](build)
        require(publisher["digest"](current_build_records) == args.build_tree_sha256 and
                publisher["digest"](publisher["tree"](staged_build)) == journal["staged_build_tree_sha256"],
                "Parent or staged candidate build changed during preparation")
        validate_build_provenance(
            build_provenance_path, args.build_provenance_sha256, args.candidate_commit,
            args.new_manifest_sha256, current_build_records, publisher,
        )
        validate_acceptance_receipt(
            acceptance_receipt_path, args.acceptance_receipt_sha256, args.candidate_commit,
            args.build_tree_sha256, args.new_manifest_sha256, pins,
        )
        photo_plan_data = {
            "format": "photo-terminal-successor-plan-v1",
            "transaction_id": args.transaction_id,
            "candidate_commit": args.candidate_commit,
            "candidate_source_paths": changed,
            "build_source_commit": args.build_source_commit,
            "parent_build_tree_sha256": args.build_tree_sha256,
            "migration_pins": pins,
            "old_manifest_sha256": args.old_manifest_sha256,
            "new_manifest_sha256": args.new_manifest_sha256,
            "staged_build": str(staged_build),
            "candidate_asset_root": str(candidate_asset_root),
            "rollback_asset_root": str(rollback_asset_root),
            "build_provenance_path": str(build_provenance_path),
            "build_provenance_sha256": args.build_provenance_sha256,
            "acceptance_receipt_path": str(acceptance_receipt_path),
            "acceptance_receipt_sha256": args.acceptance_receipt_sha256,
            "source_root": str(source_root),
            "source_tree_sha256": journal["source_tree_sha256"],
            "source_link_counts": source_counts,
            "runtime_mountpoints": journal["runtime_mountpoints"],
            "runtime_directory_mountpoints": journal["runtime_directory_mountpoints"],
            "source_hardlink_metadata_effect": journal["source_hardlink_metadata_effect"],
            "staged_build_tree_sha256": journal["staged_build_tree_sha256"],
            "candidate_asset_tree_sha256": journal["candidate_asset_tree_sha256"],
            "rollback_asset_tree_sha256": journal["rollback_asset_tree_sha256"],
            "asset_link_counts": journal["asset_link_counts"],
            "asset_hardlink_metadata_effect": journal["asset_hardlink_metadata_effect"],
            "recipe_sha256": journal["recipe_sha256"],
            "compose_overlay_contract": runtime_plan["photo_overlay_contract"],
            "operator_sha256": sha(SELF),
        }
        photo_plan_data.update({
            "predecessor_mode": "terminal-photo-rollback",
            "predecessor_plan_sha256": args.predecessor_photo_plan_sha256,
            "predecessor_state_sha256": args.predecessor_photo_state_sha256,
            "predecessor_provenance_sha256": args.predecessor_photo_authority_sha256,
            "predecessor_journal_sha256": args.predecessor_photo_journal_sha256,
            "predecessor_plan_path": str(PREDECESSOR_PHOTO_PLAN),
            "effective_predecessor_plan_path": str(predecessor_plan_path),
            "effective_predecessor_plan_sha256": sha(predecessor_plan_path),
            "predecessor_ids": authority["predecessor_ids"],
            "base_omr_plan_sha256": args.plan_sha256,
            "base_omr_state_sha256": args.base_state_sha256,
            "base_omr_provenance_sha256": args.authority_sha256,
            "base_omr_candidate_ids": authority["base_omr_candidate_ids"],
        })
        atomic_write(PHOTO_PLAN, json_bytes(photo_plan_data))
        photo_plan_sha256 = sha(PHOTO_PLAN)
        photo_authority_data = {
            "format": "photo-terminal-successor-authority-v1",
            "release_path": str(PHOTO),
            "transaction_id": args.transaction_id,
            "plan_sha256": photo_plan_sha256,
            "candidate_commit": args.candidate_commit,
            "runtime_predecessor_ids": authority["predecessor_ids"],
            "build_source_commit": args.build_source_commit,
            "parent_build_tree_sha256": args.build_tree_sha256,
            "old_manifest_sha256": args.old_manifest_sha256,
            "new_manifest_sha256": args.new_manifest_sha256,
            "staged_build": str(staged_build),
            "staged_build_tree_sha256": journal["staged_build_tree_sha256"],
            "candidate_asset_tree_sha256": journal["candidate_asset_tree_sha256"],
            "rollback_asset_tree_sha256": journal["rollback_asset_tree_sha256"],
            "build_provenance_path": str(build_provenance_path),
            "acceptance_receipt_path": str(acceptance_receipt_path),
            "acceptance_receipt_sha256": args.acceptance_receipt_sha256,
            "build_provenance_sha256": args.build_provenance_sha256,
            "source_root": str(source_root),
            "source_tree_sha256": journal["source_tree_sha256"],
            "source_link_counts": source_counts,
            "runtime_mountpoints": journal["runtime_mountpoints"],
            "runtime_directory_mountpoints": journal["runtime_directory_mountpoints"],
            "source_hardlink_metadata_effect": journal["source_hardlink_metadata_effect"],
            "asset_link_counts": journal["asset_link_counts"],
            "asset_hardlink_metadata_effect": journal["asset_hardlink_metadata_effect"],
            "compose_overlay_contract": runtime_plan["photo_overlay_contract"],
            "operator_sha256": sha(SELF),
            "frozen_tool_sha256": read_json(CURRENT_OMR_PLAN)["tool_sha256"],
            "candidate_asset_root": str(candidate_asset_root),
            "rollback_asset_root": str(rollback_asset_root),
            "schema_helper_sha256": sha(SCHEMA_HELPER),
            "recipe_sha256": journal["recipe_sha256"],
        }
        photo_authority_data.update({
            "predecessor_mode": "terminal-photo-rollback",
            "predecessor_plan_sha256": args.predecessor_photo_plan_sha256,
            "predecessor_state_sha256": args.predecessor_photo_state_sha256,
            "predecessor_provenance_sha256": args.predecessor_photo_authority_sha256,
            "predecessor_journal_sha256": args.predecessor_photo_journal_sha256,
            "predecessor_plan_path": str(PREDECESSOR_PHOTO_PLAN),
            "effective_predecessor_plan_path": str(predecessor_plan_path),
            "effective_predecessor_plan_sha256": sha(predecessor_plan_path),
            "predecessor_ids": authority["predecessor_ids"],
            "base_omr_plan_sha256": args.plan_sha256,
            "base_omr_state_sha256": args.base_state_sha256,
            "base_omr_provenance_sha256": args.authority_sha256,
            "base_omr_candidate_ids": authority["base_omr_candidate_ids"],
        })
        photo_authority_data["recipe_sha256"] = journal["recipe_sha256"]
        photo_authority_data["plan_sha256"] = photo_plan_sha256
        atomic_write(PHOTO_AUTHORITY, json_bytes(photo_authority_data))
        photo_authority_sha256 = sha(PHOTO_AUTHORITY)
        initial_state = read_json(PHOTO / "state.private.json")
        initial_state["photo_plan_sha256"] = photo_plan_sha256
        initial_state["photo_authority_sha256"] = photo_authority_sha256
        atomic_write(PHOTO / "state.private.json", json_bytes(initial_state))
        journal["photo_plan_sha256"] = photo_plan_sha256
        journal["photo_authority_sha256"] = photo_authority_sha256
        publisher["durable"](PHOTO)
        require(not JOURNAL.exists() and not JOURNAL.is_symlink(), "Photo successor journal already exists")
        atomic_write(JOURNAL, json_bytes(journal))
        print(json.dumps({"status": "prepared-not-published", "release": str(PHOTO),
                          "photo_plan_sha256": photo_plan_sha256,
                          "photo_authority_sha256": photo_authority_sha256,
                          "candidate_commit": args.candidate_commit,
                          "migration_pins": pins}, sort_keys=True))


def preflight(args: argparse.Namespace) -> None:
    publisher = frozen_publisher()
    with locks(publisher):
        plan, state, authority = predecessor_authority(publisher, args)
        journal = ensure_journal(expected_from_args(args))
        require(journal["phase"] == "prepared", "Only a prepared photo successor can be preflighted")
        require(sha(Path(authority["active_manifest"]["root"]) / "manifest.json") == journal["old_manifest_sha256"],
                "Predecessor manifest drifted")
        require(classify_schema(publisher) == 0, "Photo schema no longer matches its prepared empty prefix")
        check_source_tree(publisher, journal)
        staged = Path(journal["staged_build"])
        require(publisher["digest"](publisher["tree"](staged)) == journal["staged_build_tree_sha256"] and
                sha(staged / "manifest.json") == journal["new_manifest_sha256"],
                "Staged candidate assets or manifest drifted")
        verify_candidate_recipe_hashes(journal)
        candidate_plan = photo_plan(publisher, journal, "candidate")
        publisher["inputs"](plan)
        publisher["inputs"](candidate_plan)
        print(json.dumps({"status": "read-only-preflight", "schema_prefix": 0,
                          "candidate_commit": journal["candidate_commit"],
                          "runtime_ids": authority.get("runtime_ids", authority["predecessor_ids"]),
                          "applicant_bytes": "not-read"}, sort_keys=True))


def migrate(publisher: dict[str, Any], plan: dict[str, Any], journal: dict[str, Any], prefix: int) -> None:
    for index in range(prefix, len(MIGRATIONS)):
        require(publisher["no_clients"]() and publisher["idle"](),
                "Migration start requires the all-client/queue/managed-storage fence")
        filename = MIGRATIONS[index]
        rel = "database/migrations/" + filename
        expected = journal["migration_pins"]["system/" + rel]
        candidate_path = Path(journal["source_root"]) / rel
        require(sha(candidate_path) == expected, "Candidate migration is not its reviewed exact blob")
        journal["phase"] = "migrating-" + str(index + 1)
        journal["migration_in_progress"] = filename
        save_journal(journal)
        cache_directories = publisher["bootstrap_cache_contract"](publisher["current"]("app"))
        migration_command = ("mkdir -p " + " ".join(shlex.quote(path) for path in cache_directories)
                             + " && exec php artisan migrate --force --no-interaction --path=" + shlex.quote(rel))
        publisher["compose"](plan["services"]["app"]["candidate"],
                              ["run", "--rm", "-T", "--no-deps", "--pull", "never", "-e",
                               "PGOPTIONS=-c lock_timeout=5s -c statement_timeout=30s", "--entrypoint", "sh", "app", "-c", migration_command])
        require(publisher["no_clients"]() and publisher["idle"](),
                "Migration exit did not restore the all-client/queue/managed-storage fence")
        observed = classify_schema(publisher)
        require(observed == index + 1, "Photo migration prefix failed exact schema/ledger postcondition")
        journal["migration_prefix"] = observed
        journal.pop("migration_in_progress", None)
        journal["phase"] = "migrating"
        save_journal(journal)

def hold_failed_operation(publisher: dict[str, Any], state: dict[str, Any],
                         plan: dict[str, Any], journal: dict[str, Any]) -> None:
    unconfirmed: list[str] = []
    for service in ("app", "document-maintenance", "queue"):
        try:
            publisher["stop"](service, state, plan, PHOTO)
        except BaseException:
            unconfirmed.append(service)
    state["failure_held"] = True
    state["unconfirmed_stops"] = unconfirmed
    try:
        publisher["save_state"](PHOTO, state)
    except BaseException:
        unconfirmed.append("successor-state")
    journal["failure_held"] = True
    journal["unconfirmed_stops"] = unconfirmed
    journal["phase"] = "held"
    save_journal(journal)


def activate(args: argparse.Namespace) -> None:
    require(args.confirm_exclusive_writer_publisher_window and args.confirm_reviewed_photo_successor,
            "Activation requires explicit exclusive writers/publishers and reviewed source/asset rehearsal attestations")
    publisher = frozen_publisher()
    with locks(publisher), publisher["catch_termination"]():
        plan, state, authority = predecessor_authority(publisher, args)
        expected = expected_from_args(args)
        journal = ensure_journal(expected)
        require(journal["phase"] == "prepared", "Activation is single-attempt; use explicit recover")
        require(classify_schema(publisher) == 0, "Photo schema must be exact prefix zero before activation")
        require(sha(Path(authority["active_manifest"]["root"]) / "manifest.json") == journal["old_manifest_sha256"],
                "Active manifest predecessor drift")
        check_source_tree(publisher, journal)
        verify_candidate_recipe_hashes(journal)
        candidate_plan = photo_plan(publisher, journal, "candidate")
        require(publisher["digest"](publisher["tree"](Path(journal["staged_build"]))) ==
                journal["staged_build_tree_sha256"], "Staged candidate assets drifted")
        publisher["inputs"](plan)
        publisher["inputs"](candidate_plan)
        journal["phase"] = "fencing"
        save_journal(journal)
        try:
            publisher["fence"](state, candidate_plan, PHOTO, args.idle_timeout)
            publisher["inputs"](candidate_plan)
            require(classify_schema(publisher) == 0, "Schema changed during writer fence")
            for service in SERVICES:
                require(publisher["current"](service)["Id"] ==
                        authority.get("runtime_ids", authority["predecessor_ids"])[service],
                        "Terminal PHOTO predecessor identity drift during fence")
            journal["phase"] = "fenced"
            save_journal(journal)
            migrate(publisher, candidate_plan, journal, 0)
            journal["phase"] = "schema-ready"
            save_journal(journal)
            journal["phase"] = "candidate-creating"
            save_journal(journal)
            publisher["create_generation"]("candidate", state, candidate_plan, PHOTO)
            publisher["start_generation"]("candidate", state, candidate_plan, PHOTO)
            journal["phase"] = "candidate-live"
            journal["candidate_ids"] = state.get("candidate_ids", {})
            save_journal(journal)
        except BaseException:
            hold_failed_operation(publisher, state, candidate_plan, journal)
            raise
    print(json.dumps({"status": journal["phase"], "candidate_commit": journal["candidate_commit"],
                      "migration_prefix": journal.get("migration_prefix"),
                      "database_storage": "preserved", "photo_schema": "retained-on-rollback"}, sort_keys=True))


def check(args: argparse.Namespace) -> None:
    publisher = frozen_publisher()
    with locks(publisher):
        plan, state, authority = predecessor_authority(publisher, args)
        journal = ensure_journal(expected_from_args(args))
        prefix = classify_schema(publisher)
        require(prefix == journal.get("migration_prefix", len(MIGRATIONS)),
                "Observed photo schema prefix differs from durable transaction journal")
        require(journal["phase"] in {"candidate-live", "rollback-live"}, "Photo successor is not terminal")
        require(sha(Path(authority["active_manifest"]["root"]) / "manifest.json") == journal["old_manifest_sha256"],
                "Active predecessor asset manifest changed")
        check_source_tree(publisher, journal)
        staged = Path(journal["staged_build"])
        require(publisher["digest"](publisher["tree"](staged)) == journal["staged_build_tree_sha256"] and
                sha(staged / "manifest.json") == journal["new_manifest_sha256"],
                "Staged successor assets drifted")
        active_generation = "candidate" if journal["phase"] == "candidate-live" else "rollback"
        active_plan = photo_plan(publisher, journal, active_generation)
        publisher["inputs"](active_plan)
        print(json.dumps({"status": "matched", "phase": journal["phase"], "schema_prefix": prefix,
                          "runtime_ids": state["candidate_ids"] if active_generation == "candidate" else state["rollback_ids"],
                          "candidate_commit": journal["candidate_commit"],
                          "candidate_manifest_sha256": journal["new_manifest_sha256"]}, sort_keys=True))


def rollback(args: argparse.Namespace) -> None:
    require(args.confirm_exclusive_writer_publisher_window and args.confirm_reviewed_photo_rollback,
            "Rollback requires renewed exclusive writer/publisher and reviewed source/assets-only rollback attestations")
    publisher = frozen_publisher()
    with locks(publisher), publisher["catch_termination"]():
        plan, state, authority = predecessor_authority(publisher, args)
        journal = ensure_journal(expected_from_args(args, publisher))
        require(journal["phase"] == "candidate-live", "Only a completed live photo successor can be rolled back")
        prefix = classify_schema(publisher)
        require(prefix == len(MIGRATIONS), "Rollback retains all successfully applied migrations")
        check_source_tree(publisher, journal)
        candidate_plan = photo_plan(publisher, journal, "candidate")
        rollback_plan = candidate_plan
        publisher["inputs"](candidate_plan)
        try:
            journal["phase"] = "rollback-starting"
            save_journal(journal)
            publisher["fence"](state, candidate_plan, PHOTO, args.idle_timeout)
            publisher["inputs"](candidate_plan)
            require(classify_schema(publisher) == prefix, "Schema changed during rollback fence")
            publisher["create_generation"]("rollback", state, rollback_plan, PHOTO)
            publisher["start_generation"]("rollback", state, rollback_plan, PHOTO)
            require(classify_schema(publisher) == prefix, "Rollback did not retain the exact schema prefix")
            journal["phase"] = "rollback-live"
            journal["migration_prefix"] = prefix
            journal["rollback_ids"] = state.get("rollback_ids", {})
            save_journal(journal)
        except BaseException:
            hold_plan = rollback_plan if state.get("generation") == "rollback" else candidate_plan
            hold_failed_operation(publisher, state, hold_plan, journal)
            raise
    print(json.dumps({"status": "rollback-live", "schema_prefix": prefix,
                      "assets": "retained-in-private-successor-unions"}, sort_keys=True))


def drain_worker(args: argparse.Namespace) -> None:
    require(args.confirm_exclusive_writer_publisher_window and args.confirm_compatible_worker_generation,
            "Worker drain requires explicit writer-window and compatible-generation attestations")
    require(args.idle_timeout > 0, "Idle timeout must be positive")
    publisher = frozen_publisher()
    with locks(publisher), publisher["catch_termination"]():
        plan, state, _authority = predecessor_authority(publisher, args)
        journal = ensure_journal(expected_from_args(args, publisher))
        require(journal["phase"] not in {"prepared", "candidate-live", "rollback-live"},
                "No interrupted release requires a compatible worker drain")
        candidate_plan = photo_plan(publisher, journal, "candidate")
        rollback_plan = candidate_plan
        publisher["inputs"](candidate_plan)
        generation = state.get("generation")
        active_plan = rollback_plan if generation == "rollback" else candidate_plan
        try:
            publisher["drain_worker"](args, state, active_plan, PHOTO)
            publisher["inputs"](candidate_plan)
            journal["phase"] = "worker-drain-fenced"
            journal["worker_generation"] = args.worker_generation
            save_journal(journal)
        except BaseException:
            hold_plan = rollback_plan if state.get("generation") == "rollback" else candidate_plan
            hold_failed_operation(publisher, state, hold_plan, journal)
            raise
    print(json.dumps({"status": journal["phase"], "generation": args.worker_generation,
                      "jobs_cleared": False, "writer_services_fenced": True}, sort_keys=True))


def recover(args: argparse.Namespace) -> None:
    require(args.confirm_exclusive_writer_publisher_window and args.confirm_reviewed_photo_recovery,
            "Recovery requires exclusive writer/publisher and reviewed recovery attestations")
    require(args.idle_timeout > 0, "Idle timeout must be positive")
    publisher = frozen_publisher()
    with locks(publisher), publisher["catch_termination"]():
        plan, state, _authority = predecessor_authority(publisher, args)
        journal = ensure_journal(expected_from_args(args, publisher))
        prefix = classify_schema(publisher)
        phase = journal.get("phase")
        valid_phases = {
            "fencing", "fenced", "migrating", "schema-ready", "candidate-creating",
            "rollback-starting", "worker-drain-fenced", "held",
            *(f"migrating-{index}" for index in range(1, len(MIGRATIONS) + 1)),
        }
        require(phase in valid_phases, "No interrupted photo transaction is recoverable")
        require(prefix >= journal.get("migration_prefix", 0),
                "Database migration prefix regressed; no down() migration is permitted")
        candidate_plan = photo_plan(publisher, journal, "candidate")
        rollback_plan = candidate_plan
        publisher["inputs"](candidate_plan)
        candidate_plan_generation = state.get("generation")
        fence_plan = rollback_plan if candidate_plan_generation == "rollback" else candidate_plan
        try:
            for service in SERVICES:
                publisher["identity"](service, state, fence_plan)
            publisher["fence"](state, fence_plan, PHOTO, args.idle_timeout)
            publisher["inputs"](candidate_plan)
            require(classify_schema(publisher) == prefix,
                    "Schema changed during recovery writer fence")
            if args.decision == "rollback":
                journal["phase"] = "rollback-starting"
                save_journal(journal)
                publisher["create_generation"]("rollback", state, rollback_plan, PHOTO)
                publisher["start_generation"]("rollback", state, rollback_plan, PHOTO)
                require(classify_schema(publisher) == prefix, "Recovery rollback changed schema prefix")
                journal["phase"] = "rollback-live"
                journal["migration_prefix"] = prefix
                journal["rollback_ids"] = state.get("rollback_ids", {})
                save_journal(journal)
            else:
                check_source_tree(publisher, journal)
                verify_candidate_recipe_hashes(journal)
                require(publisher["digest"](publisher["tree"](Path(journal["staged_build"]))) ==
                        journal["staged_build_tree_sha256"], "Staged candidate build drift")
                journal["phase"] = "fenced"
                save_journal(journal)
                migrate(publisher, candidate_plan, journal, prefix)
                require(classify_schema(publisher) == len(MIGRATIONS),
                        "Finish recovery did not reach the exact five-migration prefix")
                journal["phase"] = "candidate-creating"
                save_journal(journal)
                publisher["create_generation"]("candidate", state, candidate_plan, PHOTO)
                publisher["start_generation"]("candidate", state, candidate_plan, PHOTO)
                journal["phase"] = "candidate-live"
                journal["migration_prefix"] = len(MIGRATIONS)
                journal["candidate_ids"] = state.get("candidate_ids", {})
                save_journal(journal)
        except BaseException:
            hold_plan = rollback_plan if state.get("generation") == "rollback" else candidate_plan
            hold_failed_operation(publisher, state, hold_plan, journal)
            raise
    print(json.dumps({"status": journal["phase"], "schema_prefix": prefix,
                      "decision": args.decision, "schema_retained": True}, sort_keys=True))


def predecessor_args(command: argparse.ArgumentParser) -> None:
    command.add_argument("--release", default=str(PHOTO))
    command.add_argument("--plan-sha256", required=True)
    command.add_argument("--authority-sha256", required=True)
    command.add_argument("--base-plan-sha256", required=True)
    command.add_argument("--base-state-sha256", required=True)
    command.add_argument("--omr-manifest-sha256", required=True)
    command.add_argument("--old-manifest-sha256", required=True)
    command.add_argument("--predecessor-photo-plan-sha256", required=True)
    command.add_argument("--predecessor-photo-authority-sha256", required=True)
    command.add_argument("--predecessor-photo-journal-sha256", required=True)
    command.add_argument("--predecessor-photo-state-sha256", required=True)
    command.add_argument("--predecessor-photo-transaction-id", required=True)
    command.add_argument("--predecessor-photo-candidate-commit", required=True)


def common(command: argparse.ArgumentParser) -> None:
    predecessor_args(command)
    command.add_argument("--transaction-id", required=True)
    command.add_argument("--candidate-commit", required=True)
    command.add_argument("--photo-plan-sha256", required=True)
    command.add_argument("--photo-authority-sha256", required=True)

def rehearse(args: argparse.Namespace) -> None:
    publisher = frozen_publisher()
    with locks(publisher):
        plan, state, _authority = predecessor_authority(publisher, args)
        expected = expected_from_args(args)
        journal = ensure_journal(expected)
        require(journal["phase"] == "prepared", "Neutral rehearsal only accepts a prepared successor")
        require(classify_schema(publisher) == 0,
                "Read-only rehearsal requires the prepared empty five-migration schema prefix")
        check_source_tree(publisher, journal)
        verify_candidate_recipe_hashes(journal)
        for root_key, field, pin_field in (
            ("candidate", "candidate_asset_root", "candidate_asset_tree_sha256"),
            ("rollback", "rollback_asset_root", "rollback_asset_tree_sha256"),
        ):
            root = Path(journal[field])
            require(publisher["digest"](publisher["tree"](root)) == journal[pin_field],
                    root_key + " asset union differs from immutable transaction pin")
        candidate_plan = photo_plan(publisher, journal, "candidate")
        publisher["inputs"](candidate_plan)
        print(json.dumps({
            "status": "read-only-source-asset-rehearsal-preflight",
            "live_writes": False,
            "migration_executed": False,
            "runtime_containers_created": False,
            "candidate_commit": journal["candidate_commit"],
            "note": "Actual neutral container/migration/fault-recovery rehearsal is delegated to the confined neutral driver; no live release identities are used here",
        }, sort_keys=True))


def inspect_current(args: argparse.Namespace) -> None:
    publisher = frozen_publisher()
    with locks(publisher):
        _base_plan, _state, authority = terminal_photo_authority(publisher, args)
        prefix = classify_schema(publisher)
        require(prefix == 0, "Read-only terminal base adapter requires photo migration prefix zero")
        print(json.dumps({
            "status": "validated-terminal-photo-rollback",
            "predecessor_kind": authority["predecessor_kind"],
            "effective_generation": "rollback",
            "effective_runtime_ids": authority["predecessor_ids"],
            "base_omr_candidate_ids": authority["base_omr_candidate_ids"],
            "active_assets": authority["asset_roots"]["active"]["root"],
            "schema_prefix": prefix,
            "applicant_bytes": "not-read",
            "staging": False,
        }, sort_keys=True))


def parser() -> argparse.ArgumentParser:
    root = argparse.ArgumentParser(description=__doc__)
    sub = root.add_subparsers(dest="action", required=True)
    prep = sub.add_parser("prepare", help="Pin photo source, migrations and build without changing runtime/assets")
    predecessor_args(prep)
    prep.add_argument("--transaction-id", required=True)
    prep.add_argument("--candidate-commit", required=True)
    prep.add_argument("--migration-sha256", nargs=5, required=True)
    prep.add_argument("--build", required=True)
    prep.add_argument("--build-source-commit", required=True)
    prep.add_argument("--build-provenance", required=True)
    prep.add_argument("--build-provenance-sha256", required=True)
    prep.add_argument("--build-tree-sha256", required=True)
    prep.add_argument("--acceptance-receipt", required=True)
    prep.add_argument("--acceptance-receipt-sha256", required=True)
    prep.add_argument("--new-manifest-sha256", required=True)
    inspection = sub.add_parser("inspect-current", help="Validate terminal PHOTO rollback identity without staging")
    predecessor_args(inspection)
    for name in ("rehearse", "preflight", "activate", "check", "rollback", "drain-worker", "recover"):
        cmd = sub.add_parser(name)
        common(cmd)
        if name in {"activate", "rollback", "drain-worker", "recover"}:
            cmd.add_argument("--confirm-exclusive-writer-publisher-window", action="store_true", required=True)
            cmd.add_argument("--idle-timeout", type=int, default=300)
        if name == "activate":
            cmd.add_argument("--confirm-reviewed-photo-successor", action="store_true", required=True)
        if name == "rollback":
            cmd.add_argument("--confirm-reviewed-photo-rollback", action="store_true", required=True)
        if name == "drain-worker":
            cmd.add_argument("--worker-generation", choices=("candidate", "rollback"), required=True)
            cmd.add_argument("--confirm-compatible-worker-generation", action="store_true", required=True)
        if name == "recover":
            cmd.add_argument("--decision", choices=("finish", "rollback"), required=True)
            cmd.add_argument("--confirm-reviewed-photo-recovery", action="store_true", required=True)
            cmd.add_argument("--confirm-reviewed-photo-rollback", action="store_true")

    return root

def main() -> int:
    os.umask(0o077)
    args = parser().parse_args()
    if os.path.abspath(args.release) != str(PHOTO):
        raise Refusal("Only the designated photo successor release may be used")
    if args.action in {"activate", "rollback", "drain-worker", "recover"}:
        require(args.idle_timeout > 0, "Idle timeout must be positive")
    if args.action == "recover" and args.decision == "rollback":
        require(args.confirm_reviewed_photo_rollback,
                "Interrupted source-only rollback requires explicit rollback review")
    if args.action == "inspect-current":
        inspect_current(args)
    elif args.action == "prepare":
        prepare(args)
    elif args.action == "rehearse":
        rehearse(args)
    elif args.action == "preflight":
        preflight(args)
    elif args.action == "activate":
        activate(args)
    elif args.action == "check":
        check(args)
    elif args.action == "rollback":
        rollback(args)
    elif args.action == "drain-worker":
        drain_worker(args)
    elif args.action == "recover":
        recover(args)
    return 0


if __name__ == "__main__":
    try:
        raise SystemExit(main())
    except Refusal as error:
        print("REFUSED: " + str(error), file=sys.stderr)
        raise SystemExit(1)
    except KeyboardInterrupt:
        print("REFUSED: interrupted; inspect the protected journal and run explicit recovery.", file=sys.stderr)
        raise SystemExit(130)
    except (OSError, ValueError, KeyError, TypeError, json.JSONDecodeError, subprocess.SubprocessError):
        print("REFUSED: protected photo-successor operation failed; authority retained.", file=sys.stderr)
        raise SystemExit(1)
