#!/usr/bin/env python3
"""Prepare and operate the reviewed OMR source/asset successor over published R3.

The R2 frozen publisher remains the guarded runtime engine. This operator derives
an isolated successor plan from the exact published R3 receipts and delegates
container replacement/rollback to that publisher; it never changes data, schema,
worker image, vendor, or the R3 predecessor artifacts.
"""
from __future__ import annotations

import argparse
import contextlib
import fcntl
import hashlib
import json
import os
from pathlib import Path, PurePosixPath
import runpy
import stat
import subprocess
import sys
from typing import Any, Iterator

SYSTEM = Path(__file__).absolute().parent.parent
CACHE = SYSTEM / ".cache"
R3 = CACHE / "unified-source-release-20261101-r3"
RELEASE_NAME = "unified-source-release-20261102-omr-r2"
RELEASE = CACHE / RELEASE_NAME
PARENT_INPUTS = CACHE / "omr-supervised-release-20261102" / "parent-inputs-v5.json"
PARENT_INPUTS_SHA = "102c0ecf87cf66e7fcb00e806d62459763b2d257b478f7c4512827a9d881ad93"
R3_PLAN_SHA = "ab478eb420d1786737fc1e34c0db086c3c961bc8440e4b69908bc7552e1a4933"
R3_AUTHORITY_SHA = "4f0da498b8fc2059092174440a64aee548614617e5123e4dacb27a53770718ef"
R3_TRANSACTION_ID = "ebee270b675f170346055c30224b9e4d6d7d4cc18bbe03ec972e4df05ee16346"
R3_STATE_SHA = "4fced79af6e7bc9b25844717a2e06470f48288959cd508a7fd8a73a0c395e7f2"
R3_TRANSACTION_SHA = "6a368f9bc3062fa8a71257f962ac6dd572a5ad42f4c27d6ed6a07f36201ac729"
R3_FRONTEND_COMMIT = "d8e52e4080943cc6254c8eb1717ff2330a4f7364"
R3_RUNTIME_COMMIT = "b325af2a782523dba25edc9736c08aefea81f20f"
R3_MANIFEST = "1676fd731f0a13507e5bc0c65162c24ece02071a7f39ccc6bbda3af6fe7e08e4"
R3_IDS = {
    "app": "9158fa899743649895a789d77ce6992c42310d059cdda79e794886eb1953b109",
    "queue": "4e6981301163b3d2d501535fd63ad0fad20e8ccb6cdbbd012ff46c511b01e21a",
    "document-maintenance": "13e1bb36f0ad62654906cc798f2dfed2fb3ee0a8cd5a6bcb7e7a719b7c91ec72",
}
SERVICES = ("app", "queue", "document-maintenance")
ROOT_IN_CONTAINER = "/var/www/html"
BUILD_IN_CONTAINER = ROOT_IN_CONTAINER + "/public/build"
FLOOR_BYTES = 2 * 1024 * 1024 * 1024
FLOOR_INODES = 10_000
HEX = set("0123456789abcdef")


class Refusal(Exception):
    pass


def require(condition: bool, message: str) -> None:
    if not condition:
        raise Refusal(message)


def json_bytes(value: Any) -> bytes:
    return (json.dumps(value, indent=2, sort_keys=True) + "\n").encode()


def sha_bytes(value: bytes) -> str:
    return hashlib.sha256(value).hexdigest()


def no_links(path: Path) -> None:
    for part in (path, *path.parents):
        require(not part.is_symlink(), "Symlinked path refused")


def regular_bytes(path: Path) -> bytes:
    no_links(path)
    info = path.stat(follow_symlinks=False)
    require(stat.S_ISREG(info.st_mode), "Expected a regular private file")
    return path.read_bytes()


def sha(path: Path) -> str:
    return sha_bytes(regular_bytes(path))


def secure_file(path: Path) -> None:
    no_links(path)
    info = path.stat(follow_symlinks=False)
    require(stat.S_ISREG(info.st_mode) and info.st_uid == os.getuid() and
            stat.S_IMODE(info.st_mode) == 0o600,
            "Protected input must be operator-owned mode 0600")


def private_write(path: Path, payload: bytes, mode: int = 0o600) -> None:
    no_links(path.parent)
    fd = os.open(path, os.O_WRONLY | os.O_CREAT | os.O_EXCL | os.O_NOFOLLOW, mode)
    with os.fdopen(fd, "wb") as stream:
        stream.write(payload)
        stream.flush()
        os.fsync(stream.fileno())


def private_json(path: Path, value: Any) -> None:
    private_write(path, json_bytes(value))


def secure_parent_receipt(path: Path) -> None:
    no_links(path)
    directory = path.parent.stat(follow_symlinks=False)
    info = path.stat(follow_symlinks=False)
    require(stat.S_ISDIR(directory.st_mode) and directory.st_uid == os.getuid() and
            stat.S_IMODE(directory.st_mode) == 0o700 and
            stat.S_ISREG(info.st_mode) and info.st_uid == os.getuid() and
            stat.S_IMODE(info.st_mode) == 0o664,
            "Parent-input receipt must be operator-owned inside its private directory")


def digest_tree(path: Path, native: dict[str, Any]) -> str:
    return native["digest"](native["tree"](path))


def git(args: list[str], label: str) -> str:
    result = subprocess.run(["git", "-C", str(SYSTEM.parent), *args], stdout=subprocess.PIPE,
                            stderr=subprocess.DEVNULL, check=False)
    require(result.returncode == 0, label + " failed")
    return result.stdout.decode("utf-8", "strict").strip()


def git_blob(commit: str, path: str) -> bytes:
    result = subprocess.run(["git", "-C", str(SYSTEM.parent), "show", commit + ":" + path],
                            stdout=subprocess.PIPE, stderr=subprocess.DEVNULL, check=False)
    require(result.returncode == 0, "Pinned candidate source blob is unavailable")
    return result.stdout


def legacy_dns_view(container: dict[str, Any]) -> dict[str, Any]:
    """Preserve the authenticated R3 view of three unconfigured DNS fields."""
    host = dict(container["HostConfig"])
    for field in ("Dns", "DnsOptions", "DnsSearch"):
        if field in host and host[field] == []:
            host[field] = None
    return {**container, "HostConfig": host}


def native_tools() -> dict[str, Any]:
    r3_plan_path = R3 / "plan.private.json"
    secure_file(r3_plan_path)
    require(sha(r3_plan_path) == R3_PLAN_SHA,
            "R3 predecessor plan differs from the fixed reviewed trust root")
    r3_plan = json.loads(regular_bytes(r3_plan_path))
    expected = r3_plan.get("tool_sha256", {})
    frozen_bin = R3 / "source" / "bin"
    for name in ("publish-unified-source-release.py", "inspect-unified-source-release.py"):
        path = frozen_bin / name
        require(sha(path) == expected.get(name), "R3 frozen runtime tool pin differs")
    publisher = runpy.run_path(str(frozen_bin / "publish-unified-source-release.py"),
                               run_name="omr_r3_frozen_publisher")
    publisher["SYSTEM"] = SYSTEM
    publisher["operate"].__globals__["SYSTEM"] = SYSTEM
    inspect_original = publisher["inspect"]

    def inspect_compatible(name: str) -> dict[str, Any]:
        return legacy_dns_view(inspect_original(name))

    publisher["inspect"] = inspect_compatible
    publisher["operate"].__globals__["inspect"] = inspect_compatible
    publisher["raw_inspect"] = inspect_original
    return publisher


def load_json(path: Path) -> dict[str, Any]:
    value = json.loads(regular_bytes(path))
    require(isinstance(value, dict), "Protected JSON input is not an object")
    return value


def load_r3(native: dict[str, Any], expected: dict[str, Any] | None = None,
            check_runtime: bool = True) -> tuple[dict[str, Any], ...]:
    plan_path = R3 / "plan.private.json"
    authority_path = R3 / "authority.private.json"
    state_path = R3 / "state.private.json"
    transaction_path = R3 / "transaction.private.json"
    for path in (plan_path, authority_path, state_path, transaction_path):
        secure_file(path)
    require(sha(plan_path) == R3_PLAN_SHA and sha(authority_path) == R3_AUTHORITY_SHA and
            sha(state_path) == R3_STATE_SHA and sha(transaction_path) == R3_TRANSACTION_SHA,
            "Published R3 receipts are not the exact approved predecessor")
    plan, authority, state, transaction = (load_json(path) for path in
                                           (plan_path, authority_path, state_path, transaction_path))
    require(plan.get("runtime_source_commit") == R3_RUNTIME_COMMIT and
            plan.get("frontend_source_commit") == R3_FRONTEND_COMMIT and
            plan.get("manifest_sha256") == R3_MANIFEST and
            authority.get("plan_sha256") == R3_PLAN_SHA and
            authority.get("transaction_id") == R3_TRANSACTION_ID and
            transaction.get("transaction_id") == R3_TRANSACTION_ID and
            transaction.get("phase") == "published" and
            state.get("phase") == "candidate-live" and
            state.get("candidate_ids") == R3_IDS and
            state.get("plan_sha256") == R3_PLAN_SHA,
            "R3 predecessor journal is not the exact published current lineage")
    if check_runtime:
        for service in SERVICES:
            container = native["current"](service)
            require(container["Id"] == R3_IDS[service] and container["Image"] == native["IMAGE"],
                    "Current target identity/image differs from R3")
            native["validate_runtime"](container, service, plan, "candidate", True)
            native["runtime_cache_check"](container)
            if expected is not None:
                name = "nexiam-document-demo-" + service + "-1"
                expected_runtime = expected.get("predecessor_runtime", {}).get(name)
                actual_mounts = [
                    {"Source": item["Source"], "Destination": item["Destination"], "RW": item["RW"]}
                    for item in native["OBS"]["canonical_mounts"](container)
                ]
                require(isinstance(expected_runtime, dict),
                        "Parent receipt lacks an exact R3 service identity")
                expected_mounts = sorted(expected_runtime.get("mounts", []),
                                         key=lambda item: item.get("Destination", ""))
                require(
                        expected_runtime.get("id") == container["Id"] and
                        expected_runtime.get("image") == container["Image"] and
                        expected_runtime.get("running") is True and
                        expected_mounts == actual_mounts,
                        "Parent receipt does not bind the actual R3 service identity and complete mounts")
    return plan, authority, state, transaction


def parent_inputs(path: Path, expected_sha: str) -> dict[str, Any]:
    require(path == PARENT_INPUTS and expected_sha == PARENT_INPUTS_SHA,
            "Parent-input path/digest is not the exact V5 authority")
    secure_parent_receipt(path)
    require(sha(path) == PARENT_INPUTS_SHA, "Parent-input receipt changed")
    value = load_json(path)
    require(value.get("source_commit") == "33fde0e218d974eb753ced9c48567e5958aa9868" and
            value.get("accepted_frontend_baseline") == R3_FRONTEND_COMMIT and
            value.get("php_source_baseline") == R3_RUNTIME_COMMIT,
            "Parent inputs do not bind the exact R3 integration commit and approved baselines")
    lineage = value.get("source_lineage", {})
    require(lineage.get("owned_commit") == "d15c4dc29725209ac7004a549fc103c7810415b0" and
            lineage.get("owned_patch_parent") == "db759e84f98a42c02a46f1b1aa63ffb1ed1dbfb5" and
            lineage.get("published_base") == R3_FRONTEND_COMMIT and
            lineage.get("integration_commit") == value["source_commit"] and
            lineage.get("shared_context_file") == "routes/web.php" and
            lineage.get("unpublished_photo_excluded") is True,
            "R3 projection must contain only the original OMR patch, not unpublished Photo context")
    contract = value.get("contract", {})
    rollback = contract.get("rollback", "")
    compatibility = value.get("runtime_semantic_compatibility", {})
    require(contract.get("predecessor") == "published current R3 plus accepted frontend successor, not stale R2 inspector pins" and
            contract.get("no_schema_change") is True and
            contract.get("no_migrate_seed_reset_restore_build_pull_prune") is True and
            contract.get("same_php_image") is True and
            contract.get("worker_image") == "sha256:dd71fb0057323d4b66c659c7a8c2464afc994587d8e135163f45239b57b086be" and
            contract.get("same_vendor") is True and
            contract.get("same_live_database_and_storage") is True and
            contract.get("preserve_all_private_sqlite_binds") is True and
            contract.get("preserve_unowned_accepted_modules_and_assets") is True and
            contract.get("manual_scoring_available") is True and
            contract.get("enable_unattended_or_unproven_scoring") is False and
            "owned additive old-plus-new asset closure with the exact R3 manifest" in rollback and
            compatibility.get("evidence") == "runtime-semantic-drift.json" and
            compatibility.get("evidence_sha256") == "14866adfde12629ccbdc783a72ccee06bf33af3d7c0c0246e16a6abee5b9813d" and
            compatibility.get("only_fields") == ["HostConfig.Dns", "HostConfig.DnsOptions", "HostConfig.DnsSearch"] and
            compatibility.get("observed_change") == "null to empty list; no actual configured DNS change",
            "Parent contract does not authorize the bounded no-schema OMR successor/compatibility")
    source_items = value.get("source_allowlist")
    assets = value.get("asset_inventory")
    require(isinstance(source_items, list) and len(source_items) == 21 and
            len({item.get("path") for item in source_items if isinstance(item, dict)}) == 21 and
            all(isinstance(item, dict) and isinstance(item.get("path"), str) and
                len(item.get("sha256", "")) == 64 and set(item["sha256"]) <= HEX
                for item in source_items) and
            isinstance(assets, dict) and len(assets) == 1079,
            "Parent source/asset inventories are incomplete or malformed")
    return value

def validate_non_target_preimage(parent: dict[str, Any], native: dict[str, Any],
                                 r3_plan: dict[str, Any]) -> tuple[dict[str, Any], dict[str, Any]]:
    authority = parent.get("non_target_authority", {})
    current = authority.get("current", {})
    historical = authority.get("historical_non_targets", {})
    historical_r3 = r3_plan.get("non_targets", {})
    require(authority.get("format") == "omr-current-non-target-preservation-v1" and
            authority.get("native_representation") ==
            "legacy_dns_view existing-empty3fields only; no added normalization" and
            isinstance(current, dict) and isinstance(historical, dict) and
            set(current) == set(historical) == set(historical_r3) and
            historical == historical_r3,
            "V5 non-target authority does not cover the exact R3 non-target inventory")
    expected_native: dict[str, Any] = {}
    raw_containers: dict[str, dict[str, Any]] = {}
    expected_fields = {
        "id", "image", "state", "pin", "raw_runtime_pin", "raw_inspect_path", "raw_inspect_sha256",
    }
    for name, entry in current.items():
        require(isinstance(entry, dict) and set(entry) == expected_fields and
                entry.get("id") == historical[name].get("id") and
                entry.get("id") == historical_r3[name].get("id") and
                isinstance(entry.get("image"), str) and isinstance(entry.get("state"), str) and
                len(entry.get("pin", "")) == 64 and set(entry["pin"]) <= HEX and
                len(entry.get("raw_runtime_pin", "")) == 64 and set(entry["raw_runtime_pin"]) <= HEX and
                len(entry.get("raw_inspect_sha256", "")) == 64 and
                set(entry["raw_inspect_sha256"]) <= HEX,
                "V5 non-target identity or fingerprint record is malformed")
        evidence_path = Path(entry["raw_inspect_path"])
        secure_file(evidence_path)
        require(sha(evidence_path) == entry["raw_inspect_sha256"],
                "V5 raw inspection evidence changed")
        raw = native["raw_inspect"](entry["id"])
        require(raw.get("Id") == entry["id"] and raw.get("Image") == entry["image"] and
                raw.get("State", {}).get("Status") == entry["state"] and
                native["OBS"]["runtime_pin"](raw) == entry["raw_runtime_pin"],
                "Current raw non-target differs from the pinned V5 state")
        raw_containers[name] = raw
        expected_native[name] = {"id": entry["id"], "state": entry["state"], "pin": entry["pin"]}
    worker_name = "/nexiam-document-demo-omr-inference-1"
    worker = current[worker_name]
    require(worker["id"] == "aa6291122918b6fffa03edd039205ecb37028d8bdd8425f2575b93ff36092c43" and
            worker["image"] == parent["contract"]["worker_image"] and
            worker["image"] == "sha256:dd71fb0057323d4b66c659c7a8c2464afc994587d8e135163f45239b57b086be" and
            worker["state"] == "running" and current["kit-repair"]["state"] == "exited",
            "V5 worker/Kit-repair preservation pins differ")
    storage = authority.get("kit_storage", {})
    require(storage.get("name") == native["STORAGE"] and
            storage.get("destination") == "/var/www/html/storage" and
            storage.get("type") == "volume" and storage.get("read_only") is True and
            storage.get("current_state") == "exited",
            "V5 Kit-repair storage authority is not the exact read-only predecessor volume")
    kit_mounts = [
        item for item in raw_containers["kit-repair"].get("Mounts", [])
        if item.get("Name") == storage["name"] and item.get("Destination") == storage["destination"]
    ]
    require(len(kit_mounts) == 1 and kit_mounts[0].get("Type") == storage["type"] and
            kit_mounts[0].get("RW") is False,
            "Current exited Kit-repair does not retain its exact read-only storage mount")
    require(native["non_targets"]() == expected_native,
            "Current native-view non-target identities/states/fingerprints differ from frozen V5")
    return expected_native, authority


def source_delta(commit: str, source_allowlist: list[dict[str, str]]) -> list[str]:
    actual = set(filter(None, git(["diff", "--name-only", "-z", R3_FRONTEND_COMMIT, commit, "--", "system"],
                                "R3-to-OMR source delta").split("\0")))
    allowed = {"system/" + item["path"] for item in source_allowlist}
    tests = {path for path in actual - allowed if path.startswith("system/tests/")}
    require(actual == allowed | tests and len(tests) == 7,
            "Committed source delta differs from the exact reviewed 21-source/7-test change")
    return sorted(actual)


def source_entries(commit: str) -> list[tuple[str, str, str]]:
    result = subprocess.run(["git", "-C", str(SYSTEM.parent), "ls-tree", "-r", "-z", "--full-tree",
                             commit, "--", "system"], stdout=subprocess.PIPE,
                            stderr=subprocess.DEVNULL, check=False)
    require(result.returncode == 0, "Committed source inventory failed")
    entries = []
    for item in result.stdout.split(b"\0"):
        if not item:
            continue
        metadata, raw_path = item.split(b"\t", 1)
        mode, kind, oid = metadata.decode("ascii").split()
        path = raw_path.decode("utf-8", "strict")
        require(kind == "blob" and path.startswith("system/") and ".." not in Path(path).parts,
                "Candidate Git tree contains unsafe path entries")
        entries.append((mode, oid, path.removeprefix("system/")))
    require(entries, "Candidate source commit has no system tree")
    return entries

def source_tree_bytes(entries: list[tuple[str, str, str]]) -> int:
    object_ids = "\n".join(item[1] for item in entries).encode()
    result = subprocess.run(
        ["git", "-C", str(SYSTEM.parent), "cat-file", "--batch-check=%(objectsize)"],
        input=object_ids, stdout=subprocess.PIPE, stderr=subprocess.DEVNULL, check=False,
    )
    require(result.returncode == 0, "Committed source size inventory failed")
    sizes = result.stdout.decode("ascii", "strict").splitlines()
    require(len(sizes) == len(entries) and all(value.isdecimal() for value in sizes),
            "Committed source size inventory is incomplete")
    return sum(int(value) for value in sizes)


def build_source_tree(commit: str, source_root: Path, mounts: dict[str, Any],
                      predecessor_source: Path) -> None:
    entries = source_entries(commit)
    file_binds = {target.removeprefix(ROOT_IN_CONTAINER + "/") for target, mount in mounts.items()
                  if target.startswith(ROOT_IN_CONTAINER + "/") and mount["type"] == "bind" and
                  not Path(mount["source"]).is_dir()}
    for mode, _oid, relative in entries:
        path = PurePosixPath(relative)
        base = path.name.lower()
        placeholder = base == ".gitignore" and (
            path.parts[0] == "storage" or
            (len(path.parts) >= 2 and path.parts[:2] == ("bootstrap", "cache")))
        approved_storage_link = relative == "public/storage" and mode == "120000"
        protected_data = any(part in {"storage", "private"} for part in path.parts)
        generated = relative.startswith(("public/build/", "bootstrap/cache/"))
        auxiliary = base.endswith((".sqlite", ".sqlite3", ".db", ".db-wal", ".db-shm", ".db-journal"))
        require(not any(part in {"vendor", "node_modules", ".git"} for part in path.parts) and
                (placeholder or approved_storage_link or not protected_data) and
                (not base.startswith(".env") or base in {".env.example", ".env.example.write"}) and
                (not auxiliary or relative in file_binds) and
                (not generated or (placeholder and relative.endswith(".gitignore"))),
                "Candidate source contains protected runtime/dependency/build material")
        target = source_root.joinpath(*path.parts)
        target.parent.mkdir(mode=0o755, parents=True, exist_ok=True)
        if relative in file_binds:
            continue
        if mode == "120000":
            link_payload = git_blob(commit, "system/" + relative)
            link_oid = hashlib.sha1(
                b"blob " + str(len(link_payload)).encode() + b"\0" + link_payload
            ).hexdigest()
            require(relative == "public/storage" and link_oid == _oid and
                    link_payload.decode("utf-8", "strict") == "/var/www/html/storage/app/public",
                    "Candidate contains an unexpected symlink")
            target.symlink_to("/var/www/html/storage/app/public")
            continue
        require(mode in {"100644", "100755"}, "Candidate contains an unsupported Git mode")
        payload = git_blob(commit, "system/" + relative)
        git_oid = hashlib.sha1(b"blob " + str(len(payload)).encode() + b"\0" + payload).hexdigest()
        require(git_oid == _oid, "Candidate source bytes differ from their exact Git object identity")
        fd = os.open(target, os.O_WRONLY | os.O_CREAT | os.O_EXCL | os.O_NOFOLLOW, 0o600)
        with os.fdopen(fd, "wb") as stream:
            stream.write(payload)
            stream.flush()
            os.fsync(stream.fileno())
        os.chmod(target, 0o775 if mode == "100755" else 0o664, follow_symlinks=False)
    public_storage = source_root / "public" / "storage"
    if not public_storage.exists() and not public_storage.is_symlink():
        predecessor_link = predecessor_source / "public" / "storage"
        no_links(predecessor_link.parent)
        require(predecessor_link.is_symlink() and
                os.readlink(predecessor_link) == "/var/www/html/storage/app/public",
                "R3 deployment storage-link preimage is absent or unexpected")
        no_links(public_storage.parent)
        public_storage.symlink_to("/var/www/html/storage/app/public")
    require(public_storage.is_symlink() and
            os.readlink(public_storage) == "/var/www/html/storage/app/public",
            "Candidate storage link is missing or unexpected")


def file_tree(root: Path) -> dict[str, dict[str, Any]]:
    records: dict[str, dict[str, Any]] = {}
    no_links(root)
    for base, dirs, files in os.walk(root, followlinks=False):
        dirs.sort()
        files.sort()
        for name in dirs:
            item = Path(base) / name
            require(not item.is_symlink(), "Asset tree contains a directory symlink")
        for name in files:
            path = Path(base) / name
            require(not path.is_symlink() and path.is_file(), "Asset tree contains a nonregular file")
            payload = path.read_bytes()
            records[path.relative_to(root).as_posix()] = {
                "sha256": sha_bytes(payload), "bytes": len(payload),
                "mode": stat.S_IMODE(path.stat(follow_symlinks=False).st_mode)}
    return dict(sorted(records.items()))


def copy_file(source: Path, target: Path, mode: int | None = None) -> None:
    target.parent.mkdir(mode=0o755, parents=True, exist_ok=True)
    payload = source.read_bytes()
    fd = os.open(target, os.O_WRONLY | os.O_CREAT | os.O_EXCL | os.O_NOFOLLOW, 0o600)
    with os.fdopen(fd, "wb") as stream:
        stream.write(payload)
        stream.flush()
        os.fsync(stream.fileno())
    os.chmod(target, mode if mode is not None else stat.S_IMODE(source.stat(follow_symlinks=False).st_mode),
             follow_symlinks=False)


def verify_build(build: Path, parent: dict[str, Any], native: dict[str, Any]) -> dict[str, Any]:
    no_links(build)
    require(build.is_dir() and CACHE in build.parents and R3 not in build.parents,
            "Build must be a separate ignored-cache directory")
    records = file_tree(build)
    inventory = parent["asset_inventory"]
    require(set(records) == set(inventory), "Build file paths differ from the exact parent asset inventory")
    for path, expected in inventory.items():
        require(records[path]["sha256"] == expected.get("sha256") and
                records[path]["bytes"] == expected.get("bytes"),
                "Build file differs from its parent hash/size pin")
    require(native["sha"](build / "manifest.json") == parent["manifest_sha256"],
            "Build manifest differs from exact parent manifest pin")
    native["asset_closure"](build)
    return records


def assemble_assets(build: Path, active: Path, candidate: Path, new_manifest: str, old_manifest: str,
                    verified_build_records: dict[str, dict[str, Any]]) -> None:
    active_manifest = active / "manifest.json"
    require(sha(active_manifest) == old_manifest, "R3 active manifest differs from the exact predecessor pin")
    require(new_manifest != old_manifest, "OMR successor manifest is a no-op")
    current_build_records = file_tree(build)
    approved_content = {
        path: {"sha256": record["sha256"], "bytes": record["bytes"]}
        for path, record in verified_build_records.items()
    }
    current_content = {
        path: {"sha256": record["sha256"], "bytes": record["bytes"]}
        for path, record in current_build_records.items()
    }
    require(current_content == approved_content,
            "Build paths or bytes changed after exact parent-inventory verification")
    candidate.mkdir(mode=0o700)
    for relative, _record in file_tree(active).items():
        source = active / relative
        target = candidate / (("manifest." + old_manifest + ".json") if relative == "manifest.json" else relative)
        if target.exists():
            require(sha(target) == sha(source), "Retained manifest path collides with different active bytes")
        else:
            copy_file(source, target)
    for relative, record in verified_build_records.items():
        source = build / relative
        target = candidate / relative
        if target.exists():
            require(sha(target) == record["sha256"] and target.stat().st_size == record["bytes"],
                    "Build collides with different accepted asset bytes")
        else:
            copy_file(source, target)
    for relative, record in approved_content.items():
        target = candidate / relative
        no_links(target)
        require(target.is_file() and sha(target) == record["sha256"] and
                target.stat().st_size == record["bytes"],
                "Assembled candidate no longer matches a parent-verified build file")
    if not (candidate / ("manifest." + new_manifest + ".json")).exists():
        copy_file(candidate / "manifest.json", candidate / ("manifest." + new_manifest + ".json"))
    require(sha(candidate / "manifest.json") == new_manifest and
            sha(candidate / ("manifest." + old_manifest + ".json")) == old_manifest and
            sha(candidate / ("manifest." + new_manifest + ".json")) == new_manifest,
            "Candidate manifest identities were not preserved")

def assemble_rollback_assets(candidate: Path, active: Path, rollback: Path,
                             new_manifest: str, old_manifest: str) -> None:
    require(sha(active / "manifest.json") == old_manifest and
            sha(candidate / "manifest.json") == new_manifest,
            "Rollback asset inputs differ from the exact R3/candidate manifest pins")
    rollback.mkdir(mode=0o700)
    for relative in file_tree(candidate):
        if relative == "manifest.json":
            continue
        copy_file(candidate / relative, rollback / relative)
    copy_file(active / "manifest.json", rollback / "manifest.json")
    require(sha(rollback / "manifest.json") == old_manifest and
            sha(rollback / ("manifest." + new_manifest + ".json")) == new_manifest,
            "Owned rollback asset closure does not retain the exact R3 and OMR manifests")
    candidate_records = file_tree(candidate)
    rollback_records = file_tree(rollback)
    require(set(rollback_records) == set(candidate_records),
            "Rollback asset closure path set differs from the additive candidate closure")
    for relative in candidate_records:
        expected_path = active / "manifest.json" if relative == "manifest.json" else candidate / relative
        actual = rollback_records[relative]
        require(actual["sha256"] == sha(expected_path) and
                actual["bytes"] == expected_path.stat().st_size,
                "Rollback asset closure differs from its exact predecessor-plus-candidate bytes")

def digest_json(value: Any) -> str:
    return sha_bytes(json.dumps(value, sort_keys=True, separators=(",", ":")).encode())


def volume_list(mounts: dict[str, Any]) -> list[dict[str, Any]]:
    return [{"type": item["type"], "source": item["source"], "target": target,
             "read_only": item["read_only"]} for target, item in sorted(mounts.items())]

def refresh_r3_preimage(plan: dict[str, Any], r3_plan: dict[str, Any],
                        mounts: dict[str, dict[str, Any]], native: dict[str, Any]) -> dict[str, Any]:
    plan["omr_successor"]["historical_r3_preimage_pins"] = {
        key: json.loads(json.dumps(plan.get(key, {})))
        for key in ("effective_source_pins", "live_source_pins",
                    "live_source_exclusions", "old_config_pins")
    }
    effective_source_pins: dict[str, str] = {}
    runtime_preimage: dict[str, Any] = {}
    for service in SERVICES:
        container = native["current"](service)
        require(container["Id"] == R3_IDS[service],
                "R3 service identity changed while capturing its source preimage")
        effective_source_pins[service] = native["digest"](native["OBS"]["sources"](container))
        runtime_preimage[service] = {
            "id": container["Id"],
            "image": container["Image"],
            "semantic_sha256": native["semantic"](container),
            "runtime_pin_sha256": native["OBS"]["runtime_pin"](container),
            "effective_source_sha256": effective_source_pins[service],
        }
    root_targets = (ROOT_IN_CONTAINER, BUILD_IN_CONTAINER, ROOT_IN_CONTAINER + "/vendor")
    live_source_pins: dict[str, str] = {}
    live_source_exclusions: dict[str, list[str]] = {}
    for target in root_targets:
        paths = {service_mounts[target]["source"] for service_mounts in mounts.values()}
        require(len(paths) == 1, "R3 services do not share the exact source/assets/vendor preimage")
        path = Path(next(iter(paths)))
        pin = digest_tree(path, native)
        require(r3_plan["artifact_pins"].get(str(path)) == pin,
                "Current R3 source/assets/vendor tree differs from its published artifact pin")
        live_source_pins[str(path)] = pin
        live_source_exclusions[str(path)] = []
    old_config_pins: dict[str, str] = {}
    for service in SERVICES:
        recipe = r3_plan["services"][service]["candidate"]
        recipe_path = Path(recipe["file"])
        env_path = Path(recipe["env"])
        secure_file(recipe_path)
        secure_file(env_path)
        require(sha(recipe_path) == recipe["sha256"] and
                sha(env_path) == r3_plan["interpolation_sha256"],
                "Current R3 Compose/environment preimage differs from its published plan")
        old_config_pins[str(recipe_path)] = recipe["sha256"]
        old_config_pins[str(env_path)] = r3_plan["interpolation_sha256"]
    plan["effective_source_pins"] = effective_source_pins
    plan["live_source_pins"] = live_source_pins
    plan["live_source_exclusions"] = live_source_exclusions
    plan["old_config_pins"] = old_config_pins
    plan["omr_successor"]["current_r3_runtime_preimage"] = runtime_preimage
    return runtime_preimage

def prepare_mountpoints(source: Path, volumes: list[dict[str, Any]], tmpfs: dict[str, str],
                       plan: dict[str, Any]) -> None:
    directory_targets = {target for target in tmpfs if target.startswith(ROOT_IN_CONTAINER + "/")}
    for volume in volumes:
        target = volume["target"]
        if target == ROOT_IN_CONTAINER:
            continue
        require(target.startswith(ROOT_IN_CONTAINER + "/") and ".." not in Path(target).parts and
                volume["type"] in {"bind", "volume"},
                "Candidate has an unsafe or unsupported nested mount target")
        relative = target[len(ROOT_IN_CONTAINER) + 1:]
        relative_path = Path(relative)
        require(relative_path.parts and not relative_path.is_absolute() and ".." not in relative_path.parts,
                "Candidate mount target has an unsafe relative path")
        mount_source = Path(volume["source"])
        if volume["type"] == "volume" or mount_source.is_dir():
            directory_targets.add(target)
            continue
        no_links(mount_source)
        require(mount_source.is_file(), "Candidate file mount source is unavailable")
        placeholder = source / relative_path
        no_links(placeholder)
        placeholder.parent.mkdir(parents=True, exist_ok=True)
        if not placeholder.exists():
            private_write(placeholder, b"")
        require(placeholder.is_file() and placeholder.stat().st_size == 0,
                "Candidate private file mountpoint is not an empty placeholder")
        if str(placeholder) not in plan["runtime_mountpoints"]:
            plan["runtime_mountpoints"].append(str(placeholder))
    for target in sorted(directory_targets):
        require(target.startswith(ROOT_IN_CONTAINER + "/") and ".." not in Path(target).parts,
                "Candidate tmpfs target has an unsafe path")
        relative = target[len(ROOT_IN_CONTAINER) + 1:]
        relative_path = Path(relative)
        require(relative_path.parts and not relative_path.is_absolute() and ".." not in relative_path.parts,
                "Candidate tmpfs target has an unsafe relative path")
        directory = source / relative_path
        no_links(directory)
        require(not directory.exists() or directory.is_dir(),
                "Candidate directory mountpoint conflicts with a file")
        directory.mkdir(parents=True, exist_ok=True)
        info = directory.stat(follow_symlinks=False)
        require(info.st_uid == os.getuid() and stat.S_IMODE(info.st_mode) & 0o500 == 0o500,
                "Candidate directory mountpoint is not operator-owned and readable")
        metadata = {"mode": stat.S_IMODE(info.st_mode), "uid": info.st_uid, "gid": info.st_gid}
        prior = plan["runtime_directory_mountpoints"].setdefault(str(directory), metadata)
        require(prior == metadata, "Candidate directory mountpoint metadata changed")


def prepare(args: argparse.Namespace, native: dict[str, Any]) -> None:
    require(Path(os.path.abspath(args.release)) == RELEASE and
            not RELEASE.exists() and not RELEASE.is_symlink(),
            "OMR successor must be a new designated private cache child")
    no_links(CACHE)
    info = CACHE.stat(follow_symlinks=False)
    require(info.st_uid == os.getuid() and stat.S_IMODE(info.st_mode) == 0o700,
            "Private cache ownership/mode differs")
    parent_path = Path(os.path.abspath(args.parent_inputs))
    parent = parent_inputs(parent_path, args.parent_inputs_sha256)
    r3_plan, authority, r3_state, transaction = load_r3(native, parent)
    non_target_baseline, current_non_target_authority = validate_non_target_preimage(
        parent, native, r3_plan)
    commit = parent["source_commit"]
    require(git(["rev-parse", "--verify", commit + "^{commit}"], "Commit resolution") == commit and
            git(["merge-base", "--is-ancestor", R3_RUNTIME_COMMIT, commit], "B325 ancestry check") == "" and
            git(["merge-base", "--is-ancestor", R3_FRONTEND_COMMIT, commit], "R3 frontend ancestry check") == "",
            "Candidate commit is not descended from both approved source baselines")
    delta = source_delta(commit, parent["source_allowlist"])
    for item in parent["source_allowlist"]:
        path = "system/" + item["path"]
        require(sha_bytes(git_blob(commit, path)) == item["sha256"],
                "Committed OMR source differs from the parent exact hash allowlist")
    build = Path(os.path.abspath(args.build))
    require(Path(os.path.abspath(args.build)) == Path(parent["verified_assets"]),
            "Build path differs from the immutable parent-verified asset inventory")
    build_records = verify_build(build, parent, native)
    active_assets = Path(authority["active_manifest"]["root"])
    manifest_sha = parent["manifest_sha256"]
    source_inventory = source_entries(commit)
    source_bytes = source_tree_bytes(source_inventory)
    active_records = file_tree(active_assets)
    new_bytes = sum(item["bytes"] for item in build_records.values())
    old_bytes = sum(item["bytes"] for item in active_records.values())
    fs = os.statvfs(CACHE)
    needed = FLOOR_BYTES + source_bytes + 2 * (new_bytes + old_bytes) + 384 * 1024 * 1024
    require(fs.f_bavail * fs.f_frsize >= needed and
            fs.f_favail >= FLOOR_INODES + len(source_inventory) +
            2 * (len(active_records) + len(build_records)) + 150,
            "Insufficient disk/inode reserve for source, candidate assets, and owned rollback closure")
    release = RELEASE
    release.mkdir(mode=0o700)
    for name in ("source", "source/bin", "verification"):
        (release / name).mkdir(mode=0o700, parents=True, exist_ok=True)
    for name in ("publish-unified-source-release.py", "inspect-unified-source-release.py"):
        source = R3 / "source" / "bin" / name
        private_write(release / "source" / "bin" / name, regular_bytes(source), 0o700)
    provenance_source = R3 / "provenance.private.json"
    secure_file(provenance_source)
    require(sha(provenance_source) == r3_plan["provenance_sha256"],
            "R3 provenance receipt differs from its published plan pin")
    private_write(release / "provenance.private.json", regular_bytes(provenance_source))
    plan = json.loads(json.dumps(r3_plan))
    plan["commit"] = commit
    plan["manifest_sha256"] = manifest_sha
    plan["omr_successor"] = {
        "format": "omr-source-successor-v1", "parent_inputs_path": str(parent_path),
        "parent_inputs_sha256": args.parent_inputs_sha256, "source_commit": commit,
        "source_delta": delta, "source_allowlist": parent["source_allowlist"],
        "build_path": str(build), "build_inventory_sha256": digest_json(build_records),
        "asset_inventory_sha256": digest_json(parent["asset_inventory"]),
        "predecessor_plan_sha256": R3_PLAN_SHA, "predecessor_authority_sha256": R3_AUTHORITY_SHA,
        "predecessor_state_sha256": sha(R3 / "state.private.json"),
        "predecessor_transaction_sha256": sha(R3 / "transaction.private.json"),
        "predecessor_ids": R3_IDS, "predecessor_manifest_sha256": R3_MANIFEST,
        "historical_r3_non_targets": json.loads(json.dumps(r3_plan["non_targets"])),
        "current_non_target_authority": json.loads(json.dumps(current_non_target_authority)),
        "new_manifest_sha256": manifest_sha, "schema_change": False,
        "worker_change": False, "data_change": False,
    }
    plan["non_targets"] = json.loads(json.dumps(non_target_baseline))
    source_root = release / "candidate-source"
    candidate_assets = release / "candidate-assets"
    rollback_assets = release / "rollback-assets"
    source_root.mkdir(mode=0o700)
    original_mounts = {service: json.loads(json.dumps(r3_plan["services"][service]["candidate"]["mounts"]))
                       for service in SERVICES}
    unified_mounts = original_mounts["app"]
    require(all(set(mounts) == set(unified_mounts) for mounts in original_mounts.values()),
            "R3 service mount target sets differ")
    sqlite_target = ROOT_IN_CONTAINER + "/database/tam_evaluations.sqlite"
    for service in SERVICES:
        for target, mount in original_mounts[service].items():
            reference = unified_mounts[target]
            require(mount["type"] == reference["type"] and
                    mount["read_only"] == reference["read_only"] and
                    (target == sqlite_target or mount["source"] == reference["source"]),
                    "R3 mount contract differs beyond existing private SQLite bind sources")
    refresh_r3_preimage(plan, r3_plan, original_mounts, native)
    predecessor_source = Path(unified_mounts[ROOT_IN_CONTAINER]["source"])
    predecessor_link = predecessor_source / "public" / "storage"
    require(r3_plan["runtime_symlinks"].get(str(predecessor_link)) ==
            "/var/www/html/storage/app/public",
            "R3 predecessor does not authorize the exact deployment storage link")
    build_source_tree(commit, source_root, unified_mounts, predecessor_source)
    plan["runtime_directory_mountpoints"] = plan.get("runtime_directory_mountpoints") or {}
    app_container = native["current"]("app")
    candidate_tmpfs = app_container["HostConfig"].get("Tmpfs") or {}
    require(isinstance(candidate_tmpfs, dict), "R3 app tmpfs contract is malformed")
    prepare_mountpoints(source_root, volume_list(unified_mounts), candidate_tmpfs, plan)
    active_tree = digest_tree(active_assets, native)
    require(active_tree == r3_plan["artifact_pins"][str(active_assets)],
            "R3 active asset tree differs from its immutable receipt")
    assemble_assets(build, active_assets, candidate_assets, manifest_sha, R3_MANIFEST, build_records)
    require(digest_tree(active_assets, native) == active_tree,
            "R3 active assets changed while the additive candidate was assembled")
    native["asset_closure"](candidate_assets)
    assemble_rollback_assets(candidate_assets, active_assets, rollback_assets, manifest_sha, R3_MANIFEST)
    native["asset_closure"](rollback_assets)
    require(digest_tree(active_assets, native) == active_tree,
            "R3 active assets changed while candidate and rollback closures were assembled")
    for path in (source_root, candidate_assets, rollback_assets):
        for base, dirs, files in os.walk(path, topdown=False, followlinks=False):
            for name in files:
                file = Path(base) / name
                if not file.is_symlink():
                    os.chmod(file, stat.S_IMODE(file.stat(follow_symlinks=False).st_mode) & ~0o222,
                             follow_symlinks=False)
            for name in dirs:
                directory = Path(base) / name
                metadata = plan["runtime_directory_mountpoints"].get(str(directory))
                mode = metadata["mode"] if metadata is not None and source_root in directory.parents else 0o555
                os.chmod(directory, mode, follow_symlinks=False)
        os.chmod(path, 0o555)
    candidate_pin = digest_tree(candidate_assets, native)
    rollback_pin = digest_tree(rollback_assets, native)
    plan["runtime_symlinks"][str(source_root / "public/storage")] = "/var/www/html/storage/app/public"
    plan["artifact_pins"][str(source_root)] = digest_tree(source_root, native)
    plan["artifact_pins"][str(candidate_assets)] = candidate_pin
    plan["artifact_pins"][str(rollback_assets)] = rollback_pin
    services = {}
    for service in SERVICES:
        current = native["current"](service)
        require(current["Id"] == R3_IDS[service], "Current service identity drifted during preparation")
        native["runtime_cache_check"](current)
        base_recipe = r3_plan["services"][service]["candidate"]
        config = json.loads(regular_bytes(Path(base_recipe["file"])))
        base_meta = {"directory": base_recipe["directory"], "env": base_recipe["env"]}
        mounts_candidate = json.loads(json.dumps(original_mounts[service]))
        mounts_candidate[ROOT_IN_CONTAINER]["source"] = str(source_root)
        mounts_candidate[BUILD_IN_CONTAINER]["source"] = str(candidate_assets)
        mounts_rollback = json.loads(json.dumps(original_mounts[service]))
        mounts_rollback[BUILD_IN_CONTAINER]["source"] = str(rollback_assets)
        candidate_recipe = native["recipe"](release, service, "candidate", config, base_meta, current,
                                             volume_list(mounts_candidate))
        rollback_recipe = native["recipe"](release, service, "rollback", config, base_meta, current,
                                            volume_list(mounts_rollback))
        services[service] = {
            "candidate": candidate_recipe, "rollback": rollback_recipe,
            "semantic": native["semantic"](current), "networks": native["networks"](current),
            "incumbent_id": current["Id"],
        }
        for recipe in (candidate_recipe, rollback_recipe):
            plan["artifact_pins"][recipe["file"]] = digest_tree(Path(recipe["file"]), native)
    plan["services"] = services
    plan["omr_successor"].update({"candidate_source_tree_sha256": plan["artifact_pins"][str(source_root)],
                                  "candidate_asset_tree_sha256": candidate_pin,
                                  "rollback_asset_tree_sha256": rollback_pin,
                                  "active_asset_preimage_sha256": active_tree})
    plan["provenance_sha256"] = sha(release / "provenance.private.json")
    plan["tool_sha256"] = {name: sha(release / "source" / "bin" / name)
                            for name in ("publish-unified-source-release.py", "inspect-unified-source-release.py")}
    native["headroom"](CACHE)
    native["durable"](release)
    private_json(release / "plan.private.json", plan)
    plan_sha = sha(release / "plan.private.json")
    private_json(release / "state.private.json", {
        "format": "unified-source-release-state-v1", "phase": "prepared", "plan_sha256": plan_sha,
        "known_ids": {service: [R3_IDS[service]] for service in SERVICES},
        "candidate_ids": {}, "rollback_ids": {},
    })
    print(json.dumps({"status": "prepared-not-published", "release": str(release),
                      "plan_sha256": plan_sha, "source_commit": commit,
                      "predecessor": "R3", "database_storage": "preserved", "schema": "unchanged"}, sort_keys=True))


@contextlib.contextmanager
def operation_lock(native: dict[str, Any], release: Path) -> Iterator[None]:
    with native["locks"](release):
        yield


def load_release(args: argparse.Namespace, native: dict[str, Any]) -> tuple[Path, dict[str, Any], dict[str, Any]]:
    release = Path(os.path.abspath(args.release))
    require(release == RELEASE, "Only the designated OMR successor release can be operated")
    for path in (release, release / "plan.private.json", release / "state.private.json"):
        no_links(path)
    require(stat.S_IMODE(release.stat(follow_symlinks=False).st_mode) == 0o700,
            "OMR release directory permissions changed")
    secure_file(release / "plan.private.json")
    secure_file(release / "state.private.json")
    require(sha(release / "plan.private.json") == args.plan_sha256,
            "Explicit OMR plan SHA-256 differs")
    plan = load_json(release / "plan.private.json")
    state = load_json(release / "state.private.json")
    authority = plan.get("omr_successor", {})
    parent = parent_inputs(Path(authority["parent_inputs_path"]), authority["parent_inputs_sha256"])
    require(plan.get("commit") == parent["source_commit"] and
            state.get("plan_sha256") == args.plan_sha256 and
            authority.get("format") == "omr-source-successor-v1" and
            authority.get("predecessor_plan_sha256") == R3_PLAN_SHA and
            authority.get("predecessor_authority_sha256") == R3_AUTHORITY_SHA,
            "OMR journal/parent/predecessor identity diverged")
    r3_plan, r3_authority, r3_state, r3_tx = load_r3(
        native, parent, check_runtime=state.get("phase") == "prepared")
    expected_non_targets, current_authority = validate_non_target_preimage(parent, native, r3_plan)
    require(plan.get("non_targets") == expected_non_targets and
            authority.get("historical_r3_non_targets") == r3_plan.get("non_targets") and
            authority.get("current_non_target_authority") == current_authority,
            "Successor non-target baseline is not the immutable V5 authority")
    require(plan.get("tool_sha256") == r3_plan.get("tool_sha256"),
            "Successor native tool pins diverged from the frozen R3 lineage")
    for name, expected_tool_sha in plan["tool_sha256"].items():
        require(sha(release / "source" / "bin" / name) == expected_tool_sha,
                "Copied native tool differs from its exact R3 pin")
    native["operate"].__globals__["HERE"] = release / "source" / "bin"
    for path, expected in ((R3 / "state.private.json", authority["predecessor_state_sha256"]),
                           (R3 / "transaction.private.json", authority["predecessor_transaction_sha256"])):
        require(sha(path) == expected, "R3 predecessor journal changed after OMR preparation")
    require(plan["omr_successor"]["predecessor_ids"] == R3_IDS and
            plan["omr_successor"]["predecessor_manifest_sha256"] == R3_MANIFEST,
            "OMR successor no longer binds exact current R3 identities/assets")
    return release, plan, state


def preflight(args: argparse.Namespace, native: dict[str, Any]) -> None:
    release, plan, state = load_release(args, native)
    with operation_lock(native, release):
        require(load_json(release / "state.private.json") == state and state.get("phase") == "prepared",
                "Preflight requires the unchanged prepared state under the exclusive release lock")
        native["inputs"](plan)
        for path, expected_pin in plan["old_config_pins"].items():
            require(sha(Path(path)) == expected_pin, "Current R3 Compose/environment preimage drifted")
        native["initial_source_gate"](plan)
        for path, expected_pin in plan["live_source_pins"].items():
            actual_pin = native["digest"](native["tree"](Path(path), plan["live_source_exclusions"][path]))
            require(actual_pin == expected_pin, "Live source/dependency/asset preimage drifted since preparation")
        for service in SERVICES:
            require(native["current"](service)["Id"] == R3_IDS[service],
                    "Current service identity differs from exact R3 predecessor")
        require(native["schema"]() and native["exam_schema"](),
                "No-schema OMR release requires both exact predecessor schema additions already present")
        print(json.dumps({"status": "read-only-preflight", "idle_now": native["idle"](),
                          "managed_quiet_now": native["managed_quiet"](),
                          "predecessor": "R3", "source_commit": plan["commit"],
                          "manifest_sha256": plan["manifest_sha256"],
                          "database_storage": "preserved", "schema": "unchanged"}, sort_keys=True))


def operate(args: argparse.Namespace, native: dict[str, Any]) -> None:
    release, plan, state = load_release(args, native)
    require(args.confirm_exclusive_writer_publisher_window and args.confirm_reviewed_recovery_rehearsal,
            "Publication/rollback requires explicit exclusive-window and reviewed exact-plan recovery attestations")
    require(args.idle_timeout > 0, "Idle timeout must be positive")
    require(native["schema"]() and native["exam_schema"](),
            "No-schema OMR operation requires both exact predecessor schema additions; migrations are forbidden")
    if args.action == "publish":
        require(state.get("phase") == "prepared",
                "Publication requires the unchanged prepared state")
    frozen = native["operate"].__globals__
    frozen["HERE"] = release / "source" / "bin"
    frozen["SYSTEM"] = SYSTEM
    schema_check = frozen["schema"]
    exam_schema_check = frozen["exam_schema"]

    def schema_guard() -> bool:
        require(schema_check(), "No schema changes/migrations are authorized by the OMR release")
        return True

    def exam_schema_guard() -> bool:
        require(exam_schema_check(), "No schema changes/migrations are authorized by the OMR release")
        return True

    frozen["schema"] = native["schema"] = schema_guard
    frozen["exam_schema"] = native["exam_schema"] = exam_schema_guard
    native_action = "activate" if args.action == "publish" else "rollback"
    namespace = argparse.Namespace(
        action=native_action, release=str(release), plan_sha256=args.plan_sha256,
        confirm_exclusive_writer_publisher_window=True,
        confirm_reviewed_recovery_rehearsal=True, idle_timeout=args.idle_timeout,
        apply_filename_column=False, apply_published_schedule_column=False,
    )
    with native["catch_termination"]():
        native["operate"](namespace)


def parser() -> argparse.ArgumentParser:
    root = argparse.ArgumentParser(description=__doc__)
    sub = root.add_subparsers(dest="action", required=True)
    prep = sub.add_parser("prepare", help="Create an isolated R3-derived source/assets plan; no runtime changes")
    prep.add_argument("--release", required=True)
    prep.add_argument("--parent-inputs", default=str(PARENT_INPUTS))
    prep.add_argument("--parent-inputs-sha256", required=True)
    prep.add_argument("--build", required=True)
    for action in ("preflight", "publish", "rollback"):
        command = sub.add_parser(action)
        command.add_argument("--release", required=True)
        command.add_argument("--plan-sha256", required=True)
        if action != "preflight":
            command.add_argument("--confirm-exclusive-writer-publisher-window", action="store_true", required=True)
            command.add_argument("--confirm-reviewed-recovery-rehearsal", action="store_true", required=True)
            command.add_argument("--idle-timeout", type=int, default=1800)
    return root


def main() -> int:
    os.umask(0o077)
    args = parser().parse_args()
    native = native_tools()
    if args.action == "prepare":
        require(Path(os.path.abspath(args.release)) == RELEASE,
                "Release path must be the designated isolated cache child")
        lock_path = CACHE / ".omr-source-successor-prepare.lock"
        fd = os.open(lock_path, os.O_CREAT | os.O_RDWR | os.O_NOFOLLOW, 0o600)
        try:
            fcntl.flock(fd, fcntl.LOCK_EX | fcntl.LOCK_NB)
            prepare(args, native)
        finally:
            os.close(fd)
    elif args.action == "preflight":
        preflight(args, native)
    else:
        operate(args, native)
    return 0


if __name__ == "__main__":
    try:
        raise SystemExit(main())
    except KeyboardInterrupt:
        print("REFUSED: interrupted; retain the release journal and inspect before recovery.", file=sys.stderr)
        raise SystemExit(130)
    except Refusal as error:
        print("REFUSED: " + str(error), file=sys.stderr)
        raise SystemExit(1)
    except (OSError, ValueError, KeyError, TypeError, subprocess.SubprocessError):
        print("REFUSED: protected release operation failed; confidential runtime details suppressed.", file=sys.stderr)
        raise SystemExit(1)
