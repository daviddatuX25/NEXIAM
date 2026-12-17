#!/usr/bin/env python3
"""Prepare and atomically publish a frontend-only successor over the frozen R2 release.

This tool never builds, resets data, runs migrations, or changes container lifecycle.
Every action is explicit. It reuses the exact publisher/observer frozen in R2 for
native artifact, configuration, runtime, security, lock, and closure checks.
"""
from __future__ import annotations

import argparse
import contextlib
import copy
import fcntl
import hashlib
import json
import os
from pathlib import Path, PurePosixPath
import runpy
import shutil
import stat
import subprocess
import sys
import tempfile
from typing import Any, Iterator

SYSTEM = Path(__file__).absolute().parent.parent
CACHE = SYSTEM / ".cache"
R2 = CACHE / "unified-source-release-20261101-r2"
R3_NAME = "unified-source-release-20261101-r3"
R2_PLAN = R2 / "plan.private.json"
R2_STATE = R2 / "state.private.json"
R2_SOURCE_BIN = R2 / "source" / "bin"
BASE_RUNTIME_COMMIT = "b325af2a782523dba25edc9736c08aefea81f20f"
BASE_MANIFEST = "e554aa20bfac9c905a084d525a69f5ca531732670402338e36ec3b209b10f9d8"
BUILD_DEST = "/var/www/html/public/build"
SERVICE_NAMES = ("app", "queue", "document-maintenance")
FROZEN_TOOLS = ("publish-unified-source-release.py", "inspect-unified-source-release.py")
RUNNER = SYSTEM / "bin" / "operate-frozen-unified-source-release.py"
TREE_PATHS = (
    "system/app",
    "system/bootstrap",
    "system/config",
    "system/routes",
    "system/database",
    "system/resources/views",
    "system/composer.json",
    "system/composer.lock",
    "system/package.json",
    "system/package-lock.json",
    "system/artisan",
    "system/public/index.php",
)
VERIFIED_SYSTEM_BLOB_PINS = {
    "system/resources/js/Components/Admission/AdmissionDocumentUploads.svelte":
        ("e7f3546975e046ad4249e39a94dde0024a236dde", "1a2747853a5bb96751642b9d5263451d1d764d62"),
    "system/tests/frontend/admission-document-uploads.test.ts":
        ("5a9548f131c6c60ce23e3b0796c82a400cd4938a", "f59d33e9000b9401222206ee2e24cbe05c7cbe1d"),
    "system/tests/frontend/apply-document-validation-retention.test.ts":
        ("fce305296a1a81f75553a5093be15f2a76789edc", "362bde0674d14c1568a90ac2d44b72397f4b4183"),
    "system/bin/UNIFIED-SOURCE-RELEASE.md":
        ("5ba840dd538f77c51bc0c504fb2f756784ec3ade", "10201cbca10cd1c8f6154c5906e0e3271324f723"),
    "system/bin/complete-held-unified-source-release.py":
        (None, "ce2e723666f5eef1aee7bd70882a068d3fcb5bde"),
    "system/bin/operate-frozen-unified-source-release.py":
        (None, "0018203ae8df1fd1cacddd5fd29ab32269d5b80f"),
    "system/bin/publish-unified-source-release.py":
        ("8f6e04e08c83863205bb63f507e1b41d0954cc86", "218e639bf363b1c75aed2439ff5787c4967c617c"),
    "system/tests/Unit/test_unified_source_release_mountpoints.py":
        (None, "a63ac5d5662fddd6e4d16e353b30a5a25818e21e"),
}
PROOF_KINDS = {
    "frontend-tests",
    "full-build",
    "compiled-browser",
    "ui-source-review",
    "privacy-review",
    "filesystem-smoke",
}
HEX40 = set("0123456789abcdef")
HEX64 = set("0123456789abcdef")


class Refusal(Exception):
    """A guarded operation could not prove its required preconditions."""


def require(condition: bool, message: str) -> None:
    if not condition:
        raise Refusal(message)


def json_bytes(value: Any) -> bytes:
    return (json.dumps(value, indent=2, sort_keys=True) + "\n").encode()


def sha_bytes(value: bytes) -> str:
    return hashlib.sha256(value).hexdigest()


def sha(path: Path) -> str:
    return sha_bytes(regular_bytes(path))


def no_links(path: Path) -> None:
    for part in (path, *path.parents):
        require(not part.is_symlink(), "Symlinked path refused")


def regular_bytes(path: Path) -> bytes:
    no_links(path)
    before = path.stat(follow_symlinks=False)
    require(stat.S_ISREG(before.st_mode), "Non-regular protected input refused")
    value = path.read_bytes()
    after = path.stat(follow_symlinks=False)
    require((before.st_dev, before.st_ino, before.st_size, before.st_mtime_ns, before.st_ctime_ns) ==
            (after.st_dev, after.st_ino, after.st_size, after.st_mtime_ns, after.st_ctime_ns),
            "Protected input changed while reading")
    return value


def secure_file(path: Path) -> None:
    no_links(path)
    info = path.stat(follow_symlinks=False)
    require(stat.S_ISREG(info.st_mode) and info.st_uid == os.getuid() and stat.S_IMODE(info.st_mode) == 0o600,
            "Protected file must be operator-owned mode 0600")


def fsync_dir(path: Path) -> None:
    no_links(path)
    fd = os.open(path, os.O_RDONLY | os.O_DIRECTORY | os.O_NOFOLLOW)
    try:
        os.fsync(fd)
    finally:
        os.close(fd)


def private_write(path: Path, value: bytes, mode: int = 0o600) -> None:
    no_links(path.parent)
    fd = os.open(path, os.O_WRONLY | os.O_CREAT | os.O_EXCL | os.O_NOFOLLOW, mode)
    try:
        with os.fdopen(fd, "wb", closefd=True) as stream:
            stream.write(value)
            stream.flush()
            os.fsync(stream.fileno())
        os.chmod(path, mode, follow_symlinks=False)
        fsync_dir(path.parent)
    except BaseException:
        try:
            path.unlink()
            fsync_dir(path.parent)
        except OSError:
            pass
        raise


def atomic_replace(path: Path, value: bytes) -> None:
    no_links(path.parent)
    fd, raw = tempfile.mkstemp(prefix="." + path.name + ".", suffix=".tmp", dir=path.parent)
    temporary = Path(raw)
    try:
        os.fchmod(fd, 0o600)
        with os.fdopen(fd, "wb", closefd=True) as stream:
            stream.write(value)
            stream.flush()
            os.fsync(stream.fileno())
        os.replace(temporary, path)
        fsync_dir(path.parent)
    finally:
        if temporary.exists():
            temporary.unlink()
            fsync_dir(path.parent)


def atomic_json(path: Path, value: Any) -> None:
    atomic_replace(path, json_bytes(value))


def require_hex(value: str, length: int, label: str) -> None:
    alphabet = HEX40 if length == 40 else HEX64
    require(isinstance(value, str) and len(value) == length and set(value) <= alphabet,
            "Invalid " + label + " digest")


def frozen_publisher(source_bin: Path) -> dict[str, Any]:
    publisher_path = source_bin / FROZEN_TOOLS[0]
    observer_path = source_bin / FROZEN_TOOLS[1]
    require(sha(publisher_path) == BASE_TOOL_SHA256[0], "Frozen R2 publisher digest changed")
    require(sha(observer_path) == BASE_TOOL_SHA256[1], "Frozen R2 observer digest changed")
    module = runpy.run_path(str(publisher_path), run_name="frontend_successor_frozen_publisher")
    module["SYSTEM"] = SYSTEM
    module["operate"].__globals__["SYSTEM"] = SYSTEM
    return module


# Exact tool pins read from the protected R2 plan are checked at runtime before use.
BASE_TOOL_SHA256 = ("5eae5d65866892e5c7ab14339a54e34b1d9fa43361cc69877620c3359a6602bd",
                    "960d9703d16eb58a15ee5f02e2cebea5d7d5d77cb5e318cc6d5f7a98fa955b56")


def load_json(path: Path, publisher: dict[str, Any]) -> dict[str, Any]:
    publisher["secure_file"](path)
    value = json.loads(publisher["regular_bytes"](path))
    require(isinstance(value, dict), "Protected JSON authority is not an object")
    return value


def ignored_private_output(path: Path, publisher: dict[str, Any]) -> None:
    publisher["run"](["git", "-C", str(SYSTEM.parent), "check-ignore", "-q", str(path)],
                      "Ignored private output gate")


def git_commit(commit: str, publisher: dict[str, Any]) -> str:
    require_hex(commit, 40, "full Git commit")
    resolved = publisher["run"](["git", "-C", str(SYSTEM.parent), "rev-parse", "--verify", commit + "^{commit}"],
                                 "Committed source revision").decode().strip()
    require(resolved == commit, "Git commit did not resolve exactly")
    return resolved


def git_tree(commit: str, path: str, publisher: dict[str, Any]) -> str:
    value = publisher["run"](["git", "-C", str(SYSTEM.parent), "rev-parse", commit + ":" + path],
                             "Server-source subtree identity").decode().strip()
    require(bool(value), "Required server-source subtree is absent")
    return value


def git_blob(commit: str, path: str, publisher: dict[str, Any]) -> str | None:
    values = publisher["run"](["git", "-C", str(SYSTEM.parent), "ls-tree", "-r",
                              "--format=%(objectname)", commit, "--", path],
                             "Verified non-runtime source blob identity").decode().splitlines()
    require(len(values) <= 1, "Verified allowlist path is not a single committed file")
    if not values:
        return None
    value = values[0].strip()
    require(len(value) == 40 and set(value) <= HEX40, "Invalid committed blob identity")
    return value


def server_subtrees(frontend_commit: str, publisher: dict[str, Any]) -> dict[str, str]:
    git_commit(BASE_RUNTIME_COMMIT, publisher)
    git_commit(frontend_commit, publisher)
    ancestor = subprocess.run(["git", "-C", str(SYSTEM.parent), "merge-base", "--is-ancestor",
                               BASE_RUNTIME_COMMIT, frontend_commit], stdout=subprocess.DEVNULL,
                              stderr=subprocess.DEVNULL, check=False)
    require(ancestor.returncode == 0, "Frontend source commit is not descended from the R2 runtime source")
    result = {}
    for path in TREE_PATHS:
        old = git_tree(BASE_RUNTIME_COMMIT, path, publisher)
        new = git_tree(frontend_commit, path, publisher)
        require(old == new, "Server-executed source, configuration, database, or lock subtree changed")
        result[path] = new
    changed = publisher["run"](["git", "-C", str(SYSTEM.parent), "diff", "--name-only", "-z",
                                BASE_RUNTIME_COMMIT + ".." + frontend_commit, "--", "system"],
                               "Committed system-tree source inventory").split(b"\0")
    paths = [item.decode("utf-8", "strict") for item in changed if item]
    require(set(paths) == set(VERIFIED_SYSTEM_BLOB_PINS),
            "System source delta is not the exact reviewed frontend plus R2-operations ancestry")
    for path, (expected_base, expected_frontend) in VERIFIED_SYSTEM_BLOB_PINS.items():
        require(git_blob(BASE_RUNTIME_COMMIT, path, publisher) == expected_base and
                git_blob(frontend_commit, path, publisher) == expected_frontend,
                "A reviewed frontend or operations-ancestry blob differs from its exact pin")
    return result


def verified_system_blob_pins() -> dict[str, dict[str, str | None]]:
    return {path: {"base": base, "frontend": frontend}
            for path, (base, frontend) in VERIFIED_SYSTEM_BLOB_PINS.items()}


def copy_readonly_tree(source: Path, destination: Path, publisher: dict[str, Any]) -> tuple[dict[str, Any], dict[str, Any]]:
    publisher["no_links"](source)
    source_records = publisher["tree"](source)
    require(source.is_dir(), "Frontend build must be a directory")
    destination.mkdir(mode=0o700)
    for base, directories, files in os.walk(source, topdown=True, followlinks=False):
        source_base = Path(base)
        relative_base = source_base.relative_to(source)
        target_base = destination / relative_base
        target_base.mkdir(mode=0o700, exist_ok=True)
        for name in directories:
            child = source_base / name
            require(not child.is_symlink() and child.is_dir(), "Linked or special frontend-build directory refused")
            (target_base / name).mkdir(mode=0o700, exist_ok=True)
        for name in files:
            original = source_base / name
            require(not original.is_symlink() and original.is_file(), "Linked or special frontend-build file refused")
            target = target_base / name
            before = original.stat(follow_symlinks=False)
            fd = os.open(target, os.O_WRONLY | os.O_CREAT | os.O_EXCL | os.O_NOFOLLOW, 0o600)
            try:
                with original.open("rb") as incoming, os.fdopen(fd, "wb", closefd=True) as outgoing:
                    shutil.copyfileobj(incoming, outgoing, length=1024 * 1024)
                    outgoing.flush()
                    os.fsync(outgoing.fileno())
                after = original.stat(follow_symlinks=False)
                require((before.st_dev, before.st_ino, before.st_size, before.st_mtime_ns, before.st_ctime_ns) ==
                        (after.st_dev, after.st_ino, after.st_size, after.st_mtime_ns, after.st_ctime_ns),
                        "Frontend build changed during private copy")
            except BaseException:
                try:
                    target.unlink()
                except OSError:
                    pass
                raise
            mode = stat.S_IMODE(before.st_mode)
            immutable_mode = (mode & 0o555) | 0o444
            os.chmod(target, immutable_mode, follow_symlinks=False)
            fsync_dir(target_base)
    for base, directories, _files in os.walk(destination, topdown=False, followlinks=False):
        for name in directories:
            os.chmod(Path(base) / name, 0o500, follow_symlinks=False)
        os.chmod(base, 0o500, follow_symlinks=False)
        fsync_dir(Path(base))
    require(publisher["tree"](source) == source_records, "Frontend build input drifted during copying")
    private_records = publisher["tree"](destination)
    require({name: (value["sha256"], value["bytes"]) for name, value in source_records.items()} ==
            {name: (value["sha256"], value["bytes"]) for name, value in private_records.items()},
            "Private frontend build differs from the supplied build bytes")
    return source_records, private_records


def asset_roots(base_plan: dict[str, Any]) -> dict[str, Path]:
    result = {"active": Path(base_plan["services"]["app"]["candidate"]["mounts"][BUILD_DEST]["source"])}
    for service in SERVICE_NAMES:
        key = "rollback-" + service
        result[key] = Path(base_plan["services"][service]["rollback"]["mounts"][BUILD_DEST]["source"])
    require(len({str(path) for path in result.values()}) == 4, "R2 plan does not identify four distinct asset roots")
    for path in result.values():
        no_links(path)
        require(path.is_dir() and R2 in path.parents, "R2 asset root escaped its pinned private release")
    return result

def safe_relative(name: str) -> PurePosixPath:
    path = PurePosixPath(name)
    require(bool(name) and "\\" not in name and "//" not in name and
            all(part not in ("", ".", "..") for part in name.split("/")) and not path.is_absolute(),
            "Unsafe asset path")
    return path


def manifest_closure(manifest: dict[str, Any], root: Path, publisher: dict[str, Any]) -> None:
    require(isinstance(manifest, dict) and bool(manifest), "Empty or invalid frontend manifest")
    for entry in manifest.values():
        require(isinstance(entry, dict), "Invalid frontend manifest entry")
        for field in ("css", "assets", "imports", "dynamicImports"):
            require(isinstance(entry.get(field, []), list), "Invalid frontend manifest closure list")
        for name in [entry.get("file"), *entry.get("css", []), *entry.get("assets", [])]:
            require(isinstance(name, str), "Invalid frontend manifest asset path")
            relative = safe_relative(name)
            target = root.joinpath(*relative.parts)
            no_links(target)
            require(target.is_file(), "Frontend manifest closure is incomplete")
        for name in [*entry.get("imports", []), *entry.get("dynamicImports", [])]:
            require(isinstance(name, str) and name in manifest, "Frontend manifest import closure is incomplete")




def record_from_file(path: Path, publisher: dict[str, Any]) -> dict[str, Any]:
    data = publisher["regular_bytes"](path)
    return {"sha256": sha_bytes(data), "bytes": len(data), "mode": stat.S_IMODE(path.stat(follow_symlinks=False).st_mode)}


def derive_asset_transaction(roots: dict[str, Path], private_build: Path, old_manifest_source: Path,
                             new_manifest_sha: str, old_manifest_sha: str, publisher: dict[str, Any]) -> tuple[dict[str, Any], dict[str, str]]:
    build_records = publisher["tree"](private_build)
    require("manifest.json" in build_records, "Private frontend build lacks its active manifest")
    require(publisher["sha"](private_build / "manifest.json") == new_manifest_sha,
            "Private frontend manifest differs from the explicit manifest digest")
    manifest = json.loads(regular_bytes(private_build / "manifest.json"))
    manifest_closure(manifest, private_build, publisher)
    old_name = "manifest." + old_manifest_sha + ".json"
    new_name = "manifest." + new_manifest_sha + ".json"
    old_record = record_from_file(old_manifest_source, publisher)
    new_record = build_records["manifest.json"]
    additions: dict[str, Any] = {}
    finals: dict[str, str] = {}
    for root_key, root in roots.items():
        original = publisher["tree"](root)
        pin = publisher["digest"](original)
        adds: list[dict[str, Any]] = []
        sources: list[tuple[str, Path, dict[str, Any]]] = [(new_name, private_build / "manifest.json", new_record),
                                                          (old_name, old_manifest_source, old_record)]
        for relative, record in build_records.items():
            if relative != "manifest.json":
                sources.append((relative, private_build / relative, record))
        for relative, source, record in sources:
            safe = safe_relative(relative)
            existing = original.get(safe.as_posix())
            if existing is not None:
                require(existing.get("sha256") == record["sha256"],
                        "Differing-byte asset collision; existing inode will never be overwritten")
                continue
            target = root.joinpath(*safe.parts)
            parent = target.parent
            no_links(parent)
            require(parent.is_dir(), "Asset parent directory is absent; refusing unjournaled directory creation")
            source_info = source.stat(follow_symlinks=False)
            require(stat.S_ISREG(source_info.st_mode) and source_info.st_dev == root.stat().st_dev,
                    "Owned immutable asset source is not on the destination filesystem")
            require(publisher["sha"](source) == record["sha256"], "Owned immutable asset source changed")
            adds.append({"path": safe.as_posix(), "sha256": record["sha256"], "bytes": record["bytes"],
                         "mode": record["mode"], "source": str(source),
                         "source_dev": source_info.st_dev, "source_ino": source_info.st_ino})
        virtual = dict(original)
        for item in adds:
            virtual[item["path"]] = {"sha256": item["sha256"], "bytes": item["bytes"], "mode": item["mode"]}
        if root_key == "active":
            virtual["manifest.json"] = new_record
        finals[root_key] = publisher["digest"](dict(sorted(virtual.items())))
        additions[root_key] = {"root": str(root), "base_tree_sha256": pin,
                               "base_manifest_sha256": publisher["sha"](root / "manifest.json"),
                               "final_tree_sha256": finals[root_key], "adds": adds}
    require(additions["active"]["base_manifest_sha256"] == old_manifest_sha,
            "Active R2 manifest differs from the exact expected predecessor")
    for key, root in roots.items():
        existing_manifest = json.loads(regular_bytes(root / "manifest.json"))
        manifest_closure(existing_manifest, root, publisher)
    return additions, finals


def read_proof(path: Path, expected_sha: str, commit: str, manifest_sha: str, build_sha: str,
               publisher: dict[str, Any]) -> tuple[dict[str, Any], list[dict[str, Any]]]:
    no_links(path)
    require(CACHE in path.parents, "Frontend proof receipt must remain under isolated ignored cache")
    secure_file(path)
    require(sha(path) == expected_sha, "Frontend proof receipt digest mismatch")
    proof = json.loads(regular_bytes(path))
    required_keys = {"format", "frontend_source_commit", "runtime_source_commit", "base_manifest_sha256",
                     "manifest_sha256", "build_tree_sha256", "acceptance", "evidence", "proof_limits"}
    require(isinstance(proof, dict) and set(proof) == required_keys, "Frontend proof receipt schema mismatch")
    require(proof["format"] == "frontend-successor-proof-v1" and proof["frontend_source_commit"] == commit and
            proof["runtime_source_commit"] == BASE_RUNTIME_COMMIT and proof["base_manifest_sha256"] == BASE_MANIFEST and
            proof["manifest_sha256"] == manifest_sha and proof["build_tree_sha256"] == build_sha,
            "Frontend proof receipt does not bind this exact source/build/runtime")
    required_acceptance = {"frontend-tests": "passed", "full-build": "passed", "compiled-browser": "passed",
                           "ui-source-review": "passed", "privacy-review": "passed", "filesystem-smoke": "passed"}
    require(proof["acceptance"] == required_acceptance, "Frontend proof receipt lacks the required accepted evidence")
    require(isinstance(proof["proof_limits"], list) and bool(proof["proof_limits"]) and
            all(isinstance(item, str) and item for item in proof["proof_limits"]),
            "Frontend proof limits must be recorded as explicit text")
    evidence = proof["evidence"]
    require(isinstance(evidence, list) and len(evidence) >= len(PROOF_KINDS), "Frontend proof evidence list is incomplete")
    observed_kinds: set[str] = set()
    checked = []
    total_bytes = 0
    for index, item in enumerate(evidence):
        require(isinstance(item, dict) and set(item) == {"kind", "path", "sha256"}, "Invalid frontend evidence entry")
        kind = item["kind"]
        source = Path(item["path"])
        require(kind in PROOF_KINDS and source.is_absolute() and CACHE in source.parents,
                "Frontend evidence must use known kinds and private cache files")
        require_hex(item["sha256"], 64, "frontend evidence")
        secure_file(source)
        data = regular_bytes(source)
        require(sha_bytes(data) == item["sha256"] and len(data) <= 2 * 1024 * 1024,
                "Frontend verification receipt is missing, oversized, or changed")
        total_bytes += len(data)
        observed_kinds.add(kind)
        checked.append({"kind": kind, "source": str(source), "sha256": item["sha256"], "index": index})
    require(observed_kinds == PROOF_KINDS and total_bytes <= 8 * 1024 * 1024,
            "Frontend proof does not contain every required review/test/build/browser receipt")
    return proof, checked


def private_recipe_copy(source: Path, destination: Path, publisher: dict[str, Any]) -> str:
    data = publisher["regular_bytes"](source)
    value = json.loads(data)
    require(isinstance(value, dict), "Frozen Compose recipe is not an object")
    private_write(destination, data)
    secure_file(destination)
    require(sha(destination) == sha_bytes(data), "Copied R2 recipe differs")
    return sha(destination)


def copy_native_kit(base_plan: dict[str, Any], release: Path, publisher: dict[str, Any],
                    environment_source: Path, provenance_source: Path, tool_source_bin: Path
                    ) -> tuple[dict[str, Any], str, str]:
    require(base_plan["tool_sha256"] == dict(zip(FROZEN_TOOLS, BASE_TOOL_SHA256)),
            "R2 native tool set differs from the exact frozen B325 publisher/observer")
    publisher["secure_file"](environment_source)
    publisher["secure_file"](provenance_source)
    env_copy = release / "interpolation.private.env"
    provenance_copy = release / "base" / "r2-provenance.private.json"
    private_write(env_copy, regular_bytes(environment_source))
    private_write(provenance_copy, regular_bytes(provenance_source))
    env_sha = sha(env_copy)
    provenance_sha = sha(provenance_copy)
    require(env_sha == base_plan["interpolation_sha256"],
            "R2 interpolation environment changed before native-kit copy")
    require(provenance_sha == base_plan["provenance_sha256"],
            "R2 provenance changed before native-kit copy")
    for name in FROZEN_TOOLS:
        data = regular_bytes(tool_source_bin / name)
        require(sha_bytes(data) == base_plan["tool_sha256"][name],
                "Frozen R2 tool changed while copying its native kit")
        private_write(release / "source" / "bin" / name, data)
    services = copy.deepcopy(base_plan["services"])
    for service in SERVICE_NAMES:
        for generation in ("candidate", "rollback"):
            source = Path(base_plan["services"][service][generation]["file"])
            destination = release / (service + "." + generation + ".private.json")
            recipe_sha = private_recipe_copy(source, destination, publisher)
            require(recipe_sha == base_plan["services"][service][generation]["sha256"],
                    "R2 Compose recipe changed before native-kit copy")
            services[service][generation]["file"] = str(destination)
            services[service][generation]["env"] = str(env_copy)
            services[service][generation]["sha256"] = recipe_sha
    return services, env_sha, provenance_sha


def base_runtime(publisher: dict[str, Any], base_plan: dict[str, Any], base_state: dict[str, Any]) -> dict[str, Any]:
    require(base_state.get("phase") == "candidate-live" and base_state.get("plan_sha256") == sha(R2_PLAN),
            "R2 is not in the exact candidate-live phase")
    ids = base_state.get("candidate_ids")
    require(isinstance(ids, dict) and set(ids) == set(SERVICE_NAMES), "R2 journal lacks exact candidate identities")
    pins: dict[str, Any] = {}
    for service in SERVICE_NAMES:
        container = publisher["current"](service)
        require(container["Id"] == ids[service], "Current runtime identity differs from the exact R2 journal")
        publisher["validate_runtime"](container, service, base_plan, "candidate", True)
        publisher["runtime_cache_check"](container)
        pins[service] = {"id": container["Id"], "runtime_pin_sha256": publisher["OBS"]["runtime_pin"](container),
                         "semantic_sha256": publisher["semantic"](container)}
    require(ids == {
        "app": "9158fa899743649895a789d77ce6992c42310d059cdda79e794886eb1953b109",
        "queue": "4e6981301163b3d2d501535fd63ad0fad20e8ccb6cdbbd012ff46c511b01e21a",
        "document-maintenance": "13e1bb36f0ad62654906cc798f2dfed2fb3ee0a8cd5a6bcb7e7a719b7c91ec72",
    }, "R2 candidate identity map differs from the reviewed baseline")
    return pins


@contextlib.contextmanager
def release_locks(publisher: dict[str, Any], release: Path) -> Iterator[None]:
    # Reuse the frozen R2 global activation + R2 publisher lock, then take R3's
    # publisher lock in the same global-first order.
    with publisher["locks"](R2):
        lock_path = release / ".publisher.lock"
        no_links(lock_path)
        fd = os.open(lock_path, os.O_CREAT | os.O_RDWR | os.O_NOFOLLOW, 0o600)
        try:
            info = os.fstat(fd)
            require(stat.S_IMODE(info.st_mode) == 0o600 and info.st_uid == os.getuid(),
                    "R3 publisher lock ownership/mode drift")
            fcntl.flock(fd, fcntl.LOCK_EX | fcntl.LOCK_NB)
            yield
        finally:
            os.close(fd)


def r2_state_variant(base_state: dict[str, Any], phase: str, authority: dict[str, Any]) -> dict[str, Any]:
    state = copy.deepcopy(base_state)
    state["phase"] = phase
    state["frontend_successor"] = {
        "transaction_id": authority["transaction_id"],
        "authority_sha256": authority["authority_sha256"],
        "plan_sha256": authority["plan_sha256"],
        "base_plan_sha256": authority["base_plan_sha256"],
        "base_state_sha256": authority["base_state_sha256"],
        "old_manifest_sha256": authority["old_manifest_sha256"],
        "new_manifest_sha256": authority["new_manifest_sha256"],
    }
    return state


def expected_r2_state_bytes(base_state: dict[str, Any], phase: str, authority: dict[str, Any]) -> bytes:
    return json_bytes(r2_state_variant(base_state, phase, authority))


def classify_r2_state(current_bytes: bytes, base_bytes: bytes, authority: dict[str, Any]) -> str:
    require(sha_bytes(base_bytes) == authority["base_state_sha256"], "Saved R2 preimage state digest changed")
    base_state = json.loads(base_bytes)
    variants = {
        "base": base_bytes,
        "in-progress": expected_r2_state_bytes(base_state, "frontend-successor-transaction", authority),
        "superseded": expected_r2_state_bytes(base_state, "superseded-by-frontend-successor", authority),
    }
    current_sha = sha_bytes(current_bytes)
    expected = {sha_bytes(value): name for name, value in variants.items()}
    require(current_sha in expected, "R2 journal is not an authorized original/transaction/superseded preimage")
    state = json.loads(current_bytes)
    require(state.get("plan_sha256") == authority["base_plan_sha256"], "R2 journal plan identity changed")
    return expected[current_sha]


def write_r2_state(publisher: dict[str, Any], base_state: dict[str, Any], phase: str,
                    authority: dict[str, Any]) -> None:
    publisher["save_state"](R2, r2_state_variant(base_state, phase, authority))


def ensure_r2_state_authority(publisher: dict[str, Any], authority: dict[str, Any]) -> str:
    current_bytes = publisher["regular_bytes"](R2_STATE)
    base_bytes = regular_bytes(R3_base_state_path(Path(authority["release_path"])))
    return classify_r2_state(current_bytes, base_bytes, authority)


def R3_base_state_path(release: Path) -> Path:
    return release / "base" / "r2-state.private.json"


def load_authority(args: argparse.Namespace, publisher: dict[str, Any]) -> tuple[Path, dict[str, Any], dict[str, Any], dict[str, Any], dict[str, Any]]:
    release = Path(os.path.abspath(args.release))
    no_links(release)
    require(release.parent == CACHE and release.name == R3_NAME,
            "R3 must be the designated private direct child of system/.cache")
    info = release.stat(follow_symlinks=False)
    require(info.st_uid == os.getuid() and stat.S_IMODE(info.st_mode) == 0o700,
            "R3 release directory is not private mode 0700")
    plan_path = release / "plan.private.json"
    authority_path = release / "authority.private.json"
    tx_path = release / "transaction.private.json"
    for path in (plan_path, authority_path, tx_path, release / "state.private.json"):
        secure_file(path)
    require(sha(plan_path) == args.plan_sha256, "Explicit R3 plan digest mismatch")
    require(sha(authority_path) == args.authority_sha256, "Explicit R3 transaction-authority digest mismatch")
    plan = load_json(plan_path, publisher)
    authority = load_json(authority_path, publisher)
    transaction = load_json(tx_path, publisher)
    state = load_json(release / "state.private.json", publisher)
    require(sha(R2_PLAN) == args.base_plan_sha256, "Frozen R2 plan changed after successor preparation")
    require(authority.get("release_path") == str(release), "R3 release path differs from its protected authority")
    authority["authority_sha256"] = args.authority_sha256
    require(plan.get("format") == "unified-source-release-v1" and
            authority.get("format") == "frontend-successor-authority-v1" and
            transaction.get("format") == "frontend-successor-transaction-v1",
            "Unexpected R3 native authority format")
    require(plan.get("commit") == BASE_RUNTIME_COMMIT and
            plan.get("runtime_source_commit") == BASE_RUNTIME_COMMIT and
            authority.get("runtime_source_commit") == BASE_RUNTIME_COMMIT,
            "R3 runtime source provenance is not the exact R2 B325 commit")
    require(state.get("plan_sha256") == args.plan_sha256,
            "R3 native plan/journal identity mismatch")
    require(authority.get("plan_sha256") == args.plan_sha256 and
            transaction.get("plan_sha256") == args.plan_sha256 and
            transaction.get("authority_sha256") == args.authority_sha256,
            "R3 transaction and native plan identities diverged")
    require(state.get("transaction_id") == authority.get("transaction_id") and
            authority.get("transaction_id") == transaction.get("transaction_id") and
            state.get("successor_authority_sha256") == args.authority_sha256,
            "R3 transaction ID or authority digest mismatch")
    require(plan.get("frontend_source_commit") == authority.get("frontend_source_commit") ==
            state.get("frontend_source_commit") and
            plan.get("runtime_source_commit") == state.get("runtime_source_commit"),
            "R3 frontend/runtime source provenance differs across authority files")
    explicit = {
        "base_plan_sha256": args.base_plan_sha256,
        "base_state_sha256": args.base_state_sha256,
        "old_manifest_sha256": args.old_manifest_sha256,
        "new_manifest_sha256": args.new_manifest_sha256,
    }
    for key, value in explicit.items():
        require(authority.get(key) == value, "Explicit base or manifest digest differs from R3 authority")
    require(plan.get("base_r2_plan_sha256") == args.base_plan_sha256 and
            plan.get("base_r2_state_sha256") == args.base_state_sha256 and
            plan.get("base_manifest_sha256") == args.old_manifest_sha256 and
            plan.get("manifest_sha256") == args.new_manifest_sha256,
            "R3 native plan does not bind the explicit base and successor manifests")
    require(server_subtrees(authority["frontend_source_commit"], publisher) ==
            authority["server_subtree_ids"] == plan["server_subtree_ids"],
            "Frontend/server subtree provenance changed after preparation")
    require(authority.get("verified_system_blob_pins") == plan.get("verified_system_blob_pins") ==
            verified_system_blob_pins(),
            "R3 verified frontend/operations blob allowlist changed")
    require(sha(RUNNER) == authority["runner_sha256"],
            "Frozen native runner changed after R3 preparation")
    return release, plan, authority, transaction, state


def state_runtime_matches(publisher: dict[str, Any], plan: dict[str, Any], authority: dict[str, Any]) -> None:
    for service in SERVICE_NAMES:
        current = publisher["current"](service)
        expected = authority["base_runtime"][service]
        require(current["Id"] == expected["id"], "Runtime identity changed during frontend-only transaction")
        publisher["validate_runtime"](current, service, plan, "candidate", True)
        require(publisher["OBS"]["runtime_pin"](current) == expected["runtime_pin_sha256"] and
                publisher["semantic"](current) == expected["semantic_sha256"],
                "PHP/runtime configuration or network identity changed during frontend-only transaction")
        publisher["runtime_cache_check"](current)



def rollback_runtime_matches(publisher: dict[str, Any], plan: dict[str, Any], authority: dict[str, Any],
                            state: dict[str, Any]) -> None:
    rollback_ids = state.get("rollback_ids")
    require(isinstance(rollback_ids, dict) and set(rollback_ids) == set(SERVICE_NAMES),
            "R3 rollback journal lacks its complete runtime identity map")
    for service in SERVICE_NAMES:
        current = publisher["current"](service)
        require(current["Id"] == rollback_ids[service], "R3 rollback runtime identity changed")
        publisher["validate_runtime"](current, service, plan, "rollback", True)
        require(publisher["semantic"](current) == authority["base_runtime"][service]["semantic_sha256"],
                "R3 rollback changed PHP/runtime configuration")
        publisher["runtime_cache_check"](current)


def completed_runtime_matches(publisher: dict[str, Any], plan: dict[str, Any], authority: dict[str, Any],
                              state: dict[str, Any]) -> None:
    if state.get("phase") == "candidate-live":
        expected = {service: authority["base_runtime"][service]["id"] for service in SERVICE_NAMES}
        require(state.get("candidate_ids") == expected, "R3 candidate journal identity map changed")
        state_runtime_matches(publisher, plan, authority)
    elif state.get("phase") == "rollback-live":
        rollback_runtime_matches(publisher, plan, authority, state)
    else:
        raise Refusal("R3 has no completed native runtime generation")

def current_roots(authority: dict[str, Any]) -> dict[str, Path]:
    roots = {key: Path(value["root"]) for key, value in authority["asset_roots"].items()}
    require(set(roots) == {"active", *("rollback-" + service for service in SERVICE_NAMES)},
            "R3 authority does not list exactly one active and three rollback asset roots")
    return roots


def validate_root_delta(publisher: dict[str, Any], authority: dict[str, Any], root_key: str,
                        complete: bool = True) -> dict[str, Any]:
    root_spec = authority["asset_roots"][root_key]
    root = Path(root_spec["root"])
    no_links(root)
    if root_key != "active":
        manifest_path = root / "manifest.json"
        manifest_info = manifest_path.stat(follow_symlinks=False)
        require(stat.S_ISREG(manifest_info.st_mode) and
                {"device": manifest_info.st_dev, "inode": manifest_info.st_ino} == root_spec["manifest_identity"],
                "Rollback-root manifest inode changed")
    current = publisher["tree"](root)
    expected = dict(root_spec["base_records"])
    for item in root_spec["adds"]:
        relative = item["path"]
        require(relative not in expected, "R3 asset transaction planned an overwrite of an existing inode")
        actual = current.get(relative)
        if actual is None:
            require(not complete, "A planned R3 asset addition is missing")
            continue
        source = source_identity(item)
        destination = root.joinpath(*safe_relative(relative).parts)
        info = destination.stat(follow_symlinks=False)
        require((info.st_dev, info.st_ino) == (source.st_dev, source.st_ino) and
                actual == {"sha256": item["sha256"], "bytes": item["bytes"], "mode": item["mode"]},
                "Asset path is not this transaction's complete exclusive addition")
        expected[relative] = actual
    if root_key == "active":
        active_manifest = authority["active_manifest"]
        state = manifest_state(authority, publisher)
        expected["manifest.json"] = active_manifest["old_record"] if state == "old" else active_manifest["new_record"]
    require(current == dict(sorted(expected.items())),
            "Asset-root contents differ beyond exact transaction-owned additions")
    return current


def source_identity(item: dict[str, Any]) -> os.stat_result:
    path = Path(item["source"])
    no_links(path)
    info = path.stat(follow_symlinks=False)
    require(stat.S_ISREG(info.st_mode) and info.st_dev == item["source_dev"] and info.st_ino == item["source_ino"] and
            stat.S_IMODE(info.st_mode) == item["mode"] and sha(path) == item["sha256"],
            "Owned immutable asset source changed or lost its identity")
    return info


def append_asset_root(publisher: dict[str, Any], authority: dict[str, Any], root_key: str) -> None:
    root_spec = authority["asset_roots"][root_key]
    root = Path(root_spec["root"])
    for item in root_spec["adds"]:
        source_identity(item)
        relative = safe_relative(item["path"])
        destination = root.joinpath(*relative.parts)
        no_links(destination.parent)
        require(destination.parent.is_dir(), "Asset destination parent disappeared")
        if destination.exists() or destination.is_symlink():
            no_links(destination)
            info = destination.stat(follow_symlinks=False)
            source = source_identity(item)
            require(stat.S_ISREG(info.st_mode) and (info.st_dev, info.st_ino) == (source.st_dev, source.st_ino) and
                    sha(destination) == item["sha256"],
                    "An asset destination exists but is not this transaction's exclusive addition")
            continue
        source = Path(item["source"])
        try:
            os.link(source, destination, follow_symlinks=False)
        except FileExistsError:
            no_links(destination)
            info = destination.stat(follow_symlinks=False)
            source_info = source_identity(item)
            require((info.st_dev, info.st_ino) == (source_info.st_dev, source_info.st_ino) and
                    sha(destination) == item["sha256"], "Exclusive asset addition collided with another publisher")
        fsync_dir(destination.parent)
    validate_root_delta(publisher, authority, root_key)


def append_assets(publisher: dict[str, Any], authority: dict[str, Any]) -> None:
    for root_key in authority["asset_roots"]:
        append_asset_root(publisher, authority, root_key)

def remove_owned_assets(publisher: dict[str, Any], authority: dict[str, Any]) -> None:
    for root_key, root_spec in authority["asset_roots"].items():
        root = Path(root_spec["root"])
        for item in reversed(root_spec["adds"]):
            source = source_identity(item)
            relative = safe_relative(item["path"])
            destination = root.joinpath(*relative.parts)
            if not destination.exists() and not destination.is_symlink():
                continue
            no_links(destination)
            info = destination.stat(follow_symlinks=False)
            require(stat.S_ISREG(info.st_mode) and (info.st_dev, info.st_ino) == (source.st_dev, source.st_ino) and
                    sha(destination) == item["sha256"],
                    "Abort refused: path is not a transaction-owned complete immutable addition")
            destination.unlink()
            fsync_dir(destination.parent)
        current = publisher["tree"](root)
        require(current == root_spec["base_records"], "Abort did not restore the exact original asset-tree preimage")


def abort_asset_additions(publisher: dict[str, Any], authority: dict[str, Any]) -> None:
    require(manifest_state(authority, publisher) == "old",
            "Post-switch asset cleanup is forbidden")
    for root_key in authority["asset_roots"]:
        validate_root_delta(publisher, authority, root_key, complete=False)
    temp = Path(authority["active_manifest"]["temporary_path"])
    if temp.exists() or temp.is_symlink():
        no_links(temp)
        source = Path(authority["active_manifest"]["new_manifest_source"])
        info = temp.stat(follow_symlinks=False)
        source_info = source.stat(follow_symlinks=False)
        require(stat.S_ISREG(info.st_mode) and (info.st_dev, info.st_ino) == (source_info.st_dev, source_info.st_ino) and
                sha(temp) == authority["new_manifest_sha256"],
                "Abort refused: manifest temporary is not transaction-owned")
        temp.unlink()
        fsync_dir(temp.parent)
    remove_owned_assets(publisher, authority)
    require(manifest_state(authority, publisher) == "old",
            "Abort changed the active manifest")


def set_active_manifest_temp(authority: dict[str, Any]) -> Path:
    spec = authority["active_manifest"]
    source = Path(spec["new_manifest_source"])
    destination = Path(spec["temporary_path"])
    source_info = source.stat(follow_symlinks=False)
    require(source_info.st_dev == Path(spec["root"]).stat().st_dev and sha(source) == spec["new_manifest_sha256"],
            "New manifest source is not the exact staged immutable file")
    no_links(destination.parent)
    if destination.exists() or destination.is_symlink():
        no_links(destination)
        current = destination.stat(follow_symlinks=False)
        require(stat.S_ISREG(current.st_mode) and (current.st_dev, current.st_ino) == (source_info.st_dev, source_info.st_ino) and
                sha(destination) == spec["new_manifest_sha256"], "Manifest transaction temporary is not owned by this transaction")
        return destination
    os.link(source, destination, follow_symlinks=False)
    fsync_dir(destination.parent)
    return destination


def virtual_active_records(publisher: dict[str, Any], authority: dict[str, Any]) -> dict[str, Any]:
    validate_root_delta(publisher, authority, "active", complete=False)
    active_spec = authority["asset_roots"]["active"]
    root = Path(active_spec["root"])
    actual = publisher["tree"](root)
    for item in active_spec["adds"]:
        record = {"sha256": item["sha256"], "bytes": item["bytes"], "mode": item["mode"]}
        require(item["path"] not in actual or actual[item["path"]] == record,
                "Active virtual tree contains a conflicting path")
        actual[item["path"]] = record
    actual["manifest.json"] = authority["active_manifest"]["new_record"]
    return dict(sorted(actual.items()))


def check_pre_switch_readiness(publisher: dict[str, Any], plan: dict[str, Any], authority: dict[str, Any]) -> None:
    roots = current_roots(authority)
    for root_key in roots:
        current = validate_root_delta(publisher, authority, root_key)
        if root_key != "active":
            require(publisher["digest"](current) == authority["asset_roots"][root_key]["final_tree_sha256"],
                    "A nonactive rollback root does not match its final R3 pin")
    virtual = virtual_active_records(publisher, authority)
    require(publisher["digest"](virtual) == authority["asset_roots"]["active"]["final_tree_sha256"],
            "Virtual active root does not match the one-manifest R3 final pin")
    manifest = json.loads(regular_bytes(Path(authority["active_manifest"]["new_manifest_source"])))
    manifest_closure(manifest, roots["active"], publisher)
    state_runtime_matches(publisher, plan, authority)
    # All frozen R2 inputs are checked. Only the active root's current, expected
    # old-manifest tree pin is projected; the virtual final pin was checked above.
    active = authority["asset_roots"]["active"]
    actual_active_pin = publisher["digest"](publisher["tree"](Path(active["root"])))
    expected_new_pin = plan["artifact_pins"][active["root"]]
    plan["artifact_pins"][active["root"]] = actual_active_pin
    try:
        publisher["inputs"](plan)
    finally:
        plan["artifact_pins"][active["root"]] = expected_new_pin


def full_native_readiness(publisher: dict[str, Any], plan: dict[str, Any], authority: dict[str, Any]) -> None:
    for root_key in authority["asset_roots"]:
        current = validate_root_delta(publisher, authority, root_key)
        require(publisher["digest"](current) == authority["asset_roots"][root_key]["final_tree_sha256"],
                "Final R3 asset-root tree pin mismatch")
    manifest_closure(json.loads(regular_bytes(Path(authority["active_manifest"]["new_manifest_source"]))),
                     Path(authority["active_manifest"]["root"]), publisher)
    state_runtime_matches(publisher, plan, authority)
    publisher["inputs"](plan)


def check_partial_transaction_inputs(publisher: dict[str, Any], plan: dict[str, Any],
                                     authority: dict[str, Any], state: dict[str, Any] | None = None) -> None:
    release = Path(authority["release_path"])
    state = state or load_json(release / "state.private.json", publisher)
    if state.get("phase") == "prepared":
        expected = {service: authority["base_runtime"][service]["id"] for service in SERVICE_NAMES}
        require(state.get("candidate_ids") == expected, "Prepared R3 runtime identity map changed")
        state_runtime_matches(publisher, plan, authority)
    elif state.get("phase") in {"candidate-live", "rollback-live"}:
        completed_runtime_matches(publisher, plan, authority, state)
    else:
        raise Refusal("Native R3 runtime phase is not safe for asset-transaction recovery")
    projected_pins = {}
    for root_key, root in current_roots(authority).items():
        records = validate_root_delta(publisher, authority, root_key, complete=False)
        path = str(root)
        require(path in plan["artifact_pins"], "R3 plan lacks an asset-root tree pin")
        projected_pins[path] = plan["artifact_pins"][path]
        plan["artifact_pins"][path] = publisher["digest"](records)
    try:
        publisher["inputs"](plan)
    finally:
        for path, pin in projected_pins.items():
            plan["artifact_pins"][path] = pin


def update_transaction(release: Path, transaction: dict[str, Any], phase: str) -> dict[str, Any]:
    value = copy.deepcopy(transaction)
    value["phase"] = phase
    value.setdefault("events", []).append(phase)
    atomic_json(release / "transaction.private.json", value)
    return value


def manifest_state(authority: dict[str, Any], publisher: dict[str, Any]) -> str:
    spec = authority["active_manifest"]
    path = Path(spec["root"]) / "manifest.json"
    info = path.stat(follow_symlinks=False)
    require(stat.S_ISREG(info.st_mode), "Active manifest is not a regular file")
    current = sha(path)
    actual_inode = {"device": info.st_dev, "inode": info.st_ino}
    if current == spec["old_manifest_sha256"]:
        require(actual_inode == spec["old_inode"], "Old active manifest inode changed")
        return "old"
    if current == spec["new_manifest_sha256"]:
        source = Path(spec["new_manifest_source"]).stat(follow_symlinks=False)
        expected_inode = {"device": source.st_dev, "inode": source.st_ino}
        require(actual_inode == spec["new_inode"] == expected_inode, "New active manifest inode changed")
        return "new"
    raise Refusal("Active manifest is neither the exact old nor exact new transaction preimage")


def ensure_r3_state(publisher: dict[str, Any], release: Path, plan: dict[str, Any], authority: dict[str, Any],
                    phase: str) -> None:
    require(phase == "candidate-live", "Successor journal may only be finalized as candidate-live")
    state_path = release / "state.private.json"
    state = load_json(state_path, publisher)
    require(state.get("plan_sha256") == authority["plan_sha256"] and
            state.get("transaction_id") == authority["transaction_id"] and
            state.get("successor_authority_sha256") == authority["authority_sha256"],
            "R3 native state does not match its immutable transaction authority")
    expected_ids = {service: authority["base_runtime"][service]["id"] for service in SERVICE_NAMES}
    if state.get("phase") == "candidate-live":
        require(state.get("candidate_ids") == expected_ids, "R3 candidate runtime identity map changed")
        return
    require(state.get("phase") == "prepared", "R3 state is not a recoverable prepared candidate")
    state["phase"] = "candidate-live"
    state["candidate_ids"] = expected_ids
    publisher["save_state"](release, state)


def write_terminal_r2_state(publisher: dict[str, Any], release: Path, authority: dict[str, Any]) -> None:
    status = ensure_r2_state_authority(publisher, authority)
    require(status in {"in-progress", "superseded"}, "R2 cannot become superseded from an unrelated state")
    base_state = json.loads(regular_bytes(R3_base_state_path(release)))
    if status != "superseded":
        write_r2_state(publisher, base_state, "superseded-by-frontend-successor", authority)
    expected = expected_r2_state_bytes(base_state, "superseded-by-frontend-successor", authority)
    require(sha(R2_STATE) == sha_bytes(expected), "R2 terminal superseded journal did not persist exactly")


def ensure_in_progress_r2_state(publisher: dict[str, Any], release: Path, authority: dict[str, Any]) -> None:
    status = ensure_r2_state_authority(publisher, authority)
    base_state = json.loads(regular_bytes(R3_base_state_path(release)))
    if status == "base":
        write_r2_state(publisher, base_state, "frontend-successor-transaction", authority)
    require(ensure_r2_state_authority(publisher, authority) == "in-progress",
            "R2 did not enter the transaction-bound non-live state before asset mutation")


def switch_manifest(authority: dict[str, Any], publisher: dict[str, Any]) -> None:
    spec = authority["active_manifest"]
    root = Path(spec["root"])
    active = root / "manifest.json"
    require(sha(active) == spec["old_manifest_sha256"], "Expected old active manifest preimage changed")
    old = active.stat(follow_symlinks=False)
    require(stat.S_ISREG(old.st_mode) and
            {"device": old.st_dev, "inode": old.st_ino} == spec["old_inode"],
            "Active manifest inode is not the exact expected preimage")
    temporary = set_active_manifest_temp(authority)
    source_info = temporary.stat(follow_symlinks=False)
    require(source_info.st_ino == Path(spec["new_manifest_source"]).stat(follow_symlinks=False).st_ino and
            sha(temporary) == spec["new_manifest_sha256"], "Atomic active-manifest replacement input changed")
    require(manifest_state(authority, publisher) == "old",
            "Active manifest preimage changed immediately before switch")
    os.replace(temporary, active)
    fsync_dir(temporary.parent)
    fsync_dir(root)
    require(manifest_state(authority, publisher) == "new",
            "Atomic active manifest switch did not persist")


def finish_transaction(publisher: dict[str, Any], release: Path, plan: dict[str, Any], authority: dict[str, Any],
                       transaction: dict[str, Any]) -> dict[str, Any]:
    current_manifest = manifest_state(authority, publisher)
    r2_status = ensure_r2_state_authority(publisher, authority)
    if current_manifest == "old":
        require(r2_status in {"base", "in-progress"}, "Pre-switch R2 authority is not recoverable")
    else:
        require(r2_status in {"in-progress", "superseded"}, "Post-switch R2 authority is ambiguous")
    state = load_json(release / "state.private.json", publisher)
    require(state.get("phase") in {"prepared", "candidate-live"},
            "Post-switch native rollback state requires held completion, not candidate replay")
    if current_manifest == "old":
        require(state.get("phase") == "prepared", "Old manifest conflicts with a live R3 candidate state")
    check_partial_transaction_inputs(publisher, plan, authority, state)
    if current_manifest == "old":
        ensure_in_progress_r2_state(publisher, release, authority)
    append_assets(publisher, authority)
    transaction = update_transaction(release, transaction, "assets-appended")
    if current_manifest == "old":
        check_pre_switch_readiness(publisher, plan, authority)
        transaction = update_transaction(release, transaction, "manifest-switch-authorized")
        switch_manifest(authority, publisher)
        transaction = update_transaction(release, transaction, "manifest-switched")
    full_native_readiness(publisher, plan, authority)
    write_terminal_r2_state(publisher, release, authority)
    ensure_r3_state(publisher, release, plan, authority, "candidate-live")
    return update_transaction(release, transaction, "published")


def recovery_mode(active_manifest: str, decision: str, transaction_phase: str, native_phase: str) -> str:
    require(transaction_phase != "aborted", "Aborted R3 transaction cannot be replayed")
    if active_manifest == "old":
        require(decision in {"finish", "abort"}, "Recovery decision must be explicit finish or abort")
        require(native_phase == "prepared", "Old manifest conflicts with a live or rollback R3 state")
        require(transaction_phase in {
            "prepared", "publishing", "assets-appended", "manifest-switch-authorized"
        }, "Old manifest conflicts with a later transaction phase")
        return decision
    require(active_manifest == "new", "Active manifest state is ambiguous")
    require(decision == "finish", "Post-switch recovery is finish-or-hold only; cleanup is forbidden")
    require(transaction_phase in {
        "publishing", "assets-appended", "manifest-switch-authorized", "manifest-switched",
        "published", "rollback-live"
    }, "New manifest conflicts with an earlier transaction phase")
    if native_phase == "rollback-live":
        require(transaction_phase in {"published", "rollback-live"},
                "Rollback runtime and transaction phase disagree")
        return "finish-rollback"
    require(native_phase in {"prepared", "candidate-live"},
            "Post-switch native state is ambiguous; retain assets under R3 authority")
    require(transaction_phase != "rollback-live" and
            (transaction_phase != "published" or native_phase == "candidate-live"),
            "Candidate runtime and transaction phase disagree")
    return "finish-candidate"


def abort_transaction(publisher: dict[str, Any], release: Path, plan: dict[str, Any], authority: dict[str, Any],
                      transaction: dict[str, Any]) -> dict[str, Any]:
    require(manifest_state(authority, publisher) == "old",
            "Post-switch abort is forbidden; finish under R3 authority")
    r2_status = ensure_r2_state_authority(publisher, authority)
    require(r2_status in {"base", "in-progress"},
            "Abort refused after any later or terminal publisher authority")
    base_state_bytes = regular_bytes(R3_base_state_path(release))
    base_state = json.loads(base_state_bytes)
    r3_state = load_json(release / "state.private.json", publisher)
    require(r3_state.get("phase") == "prepared",
            "Pre-switch abort is only valid before the native R3 candidate becomes live")
    check_partial_transaction_inputs(publisher, plan, authority, r3_state)
    abort_asset_additions(publisher, authority)
    if r2_status == "in-progress":
        current = regular_bytes(R2_STATE)
        expected_pending = expected_r2_state_bytes(base_state, "frontend-successor-transaction", authority)
        require(current == expected_pending, "Abort refused: R2 journal changed after transaction ownership")
        atomic_replace(R2_STATE, base_state_bytes)
    require(regular_bytes(R2_STATE) == base_state_bytes,
            "Abort did not restore the exact original R2 journal bytes")
    base_publisher = frozen_publisher(R2_SOURCE_BIN)
    base_plan = load_json(R2_PLAN, base_publisher)
    base_publisher["inputs"](base_plan)
    return update_transaction(release, transaction, "aborted")


def run_native(action: str, release: Path, plan_sha256: str, extra: list[str] | None = None) -> bytes:
    command = [sys.executable, str(RUNNER), action, "--release", str(release), "--plan-sha256", plan_sha256]
    if extra:
        command.extend(extra)
    result = subprocess.run(command, stdout=subprocess.PIPE, stderr=subprocess.DEVNULL, check=False)
    require(result.returncode == 0, "Matched R3 frozen native operation did not complete; authority is retained")
    return result.stdout


def prepare(args: argparse.Namespace) -> None:
    release = Path(os.path.abspath(args.release))
    no_links(CACHE)
    require(CACHE.stat().st_uid == os.getuid() and stat.S_IMODE(CACHE.stat().st_mode) == 0o700,
            "Isolated system/.cache must be operator-owned mode 0700")
    require(release.parent == CACHE and release.name == R3_NAME, "R3 must be the designated direct child of system/.cache")
    require(not release.exists() and not release.is_symlink(), "R3 release already exists; no adoption or overwrite is permitted")
    for value, label in ((args.base_plan_sha256, "base plan"), (args.base_state_sha256, "base state"),
                         (args.base_manifest_sha256, "base manifest"), (args.manifest_sha256, "new manifest"),
                         (args.proof_receipt_sha256, "proof receipt")):
        require_hex(value, 64, label)
    require(args.base_plan_sha256 == "238b38eab4fcc211391a37ec0b10844c9279e53b7a2c7ed5c49a406cd7cddb4b",
            "Expected base plan is not the exact approved R2 plan")
    require(args.base_manifest_sha256 == BASE_MANIFEST, "Expected base manifest is not the exact E554 R2 manifest")
    publisher = frozen_publisher(R2_SOURCE_BIN)
    ignored_private_output(release / "plan.private.json", publisher)
    source_commit = git_commit(args.frontend_source_commit, publisher)
    require(sha(R2_PLAN) == args.base_plan_sha256 and sha(R2_STATE) == args.base_state_sha256,
            "R2 plan/state do not match the explicit expected preimages")
    base_plan = load_json(R2_PLAN, publisher)
    base_state_bytes = regular_bytes(R2_STATE)
    base_state = json.loads(base_state_bytes)
    require(base_plan.get("format") == "unified-source-release-v1" and base_plan.get("commit") == BASE_RUNTIME_COMMIT and
            base_plan.get("manifest_sha256") == BASE_MANIFEST and base_state.get("phase") == "candidate-live" and
            base_state.get("plan_sha256") == args.base_plan_sha256,
            "R2 plan/state/runtime source is not the exact B325/E554 candidate-live authority")
    require(base_plan.get("tool_sha256") == dict(zip(FROZEN_TOOLS, BASE_TOOL_SHA256)),
            "R2 frozen tool set differs from the exact reviewed B325 publisher/observer")
    roots = asset_roots(base_plan)
    require(publisher["sha"](roots["active"] / "manifest.json") == BASE_MANIFEST,
            "Current active asset manifest differs from expected E554")
    require(args.manifest_sha256 != BASE_MANIFEST, "Successor manifest is identical to current R2; refusing a no-op release")
    build = Path(os.path.abspath(args.build))
    proof_path = Path(os.path.abspath(args.proof_receipt))
    no_links(build)
    no_links(proof_path)
    require(CACHE in build.parents and R2 not in build.parents and build.is_dir(),
            "Frontend build must be a distinct ignored-cache input, never a source/vendor copy")
    source_records = publisher["tree"](build)
    require(publisher["sha"](build / "manifest.json") == args.manifest_sha256,
            "Candidate build manifest digest differs from the explicit input")
    subtree_ids = server_subtrees(source_commit, publisher)
    system_blob_pins = verified_system_blob_pins()
    proof, evidence = read_proof(proof_path, args.proof_receipt_sha256, source_commit,
                                 args.manifest_sha256, publisher["digest"](source_records), publisher)
    r2_provenance_path = R2 / "provenance.private.json"
    publisher["secure_file"](r2_provenance_path)
    base_receipts = []
    for index, receipt in enumerate(base_plan["verification_receipts"]):
        path = Path(receipt["path"])
        publisher["secure_file"](path)
        require(publisher["sha"](path) == receipt["sha256"], "R2 parent verification receipt drift")
        base_receipts.append({"source": path, "sha256": receipt["sha256"], "name": "r2-" + str(index)})
    private_bytes = sum(record.get("bytes", 0) + 4096 for record in source_records.values())
    for item in evidence:
        private_bytes += Path(item["source"]).stat().st_size + 4096
    for receipt in base_receipts:
        private_bytes += receipt["source"].stat().st_size + 4096
    kit_sources = [R2 / "interpolation.private.env", r2_provenance_path,
                   *(R2_SOURCE_BIN / name for name in FROZEN_TOOLS)]
    kit_sources.extend(Path(base_plan["services"][service][generation]["file"])
                       for service in SERVICE_NAMES for generation in ("candidate", "rollback"))
    for path in kit_sources:
        no_links(path)
        private_bytes += path.stat(follow_symlinks=False).st_size + 4096
    publisher["headroom"](CACHE, private_bytes + 8 * 1024 * 1024)
    release.mkdir(mode=0o700)
    (release / "base").mkdir(mode=0o700)
    (release / "source").mkdir(mode=0o700)
    (release / "source" / "bin").mkdir(mode=0o700)
    (release / "verification").mkdir(mode=0o700)
    (release / "asset-sources").mkdir(mode=0o700)
    (release / "transaction-tmp").mkdir(mode=0o700)
    lock_fd = os.open(release / ".publisher.lock", os.O_CREAT | os.O_EXCL | os.O_RDWR | os.O_NOFOLLOW, 0o600)
    os.close(lock_fd)
    fsync_dir(release)
    with release_locks(publisher, release):
        require(sha(R2_PLAN) == args.base_plan_sha256 and sha(R2_STATE) == args.base_state_sha256,
                "R2 plan/state changed before locked baseline capture")
        publisher["inputs"](base_plan)
        runtime = base_runtime(publisher, base_plan, base_state)
        for key, root in roots.items():
            current_pin = publisher["digest"](publisher["tree"](root))
            require(current_pin == base_plan["artifact_pins"].get(str(root)),
                    "An R2 asset root differs from its exact native artifact pin")
        old_manifest_path = roots["active"] / "manifest.json"
        old_manifest_info = old_manifest_path.stat(follow_symlinks=False)
        require(stat.S_ISREG(old_manifest_info.st_mode), "Active R2 manifest is not a regular file")
        old_manifest_bytes = regular_bytes(old_manifest_path)
        old_source = release / "asset-sources" / ("manifest." + BASE_MANIFEST + ".json")
        private_write(old_source, old_manifest_bytes)
        os.chmod(old_source, 0o444, follow_symlinks=False)
        fsync_dir(old_source.parent)
        require(publisher["sha"](old_source) == BASE_MANIFEST,
                "Protected old manifest copy differs from the exact E554 preimage")
        build_source_sha = publisher["digest"](source_records)
        build_source_records, private_build_records = copy_readonly_tree(build, release / "assets", publisher)
        require(publisher["digest"](build_source_records) == build_source_sha,
                "Build input inventory changed while preparing the private copy")
        require(publisher["sha"](release / "assets" / "manifest.json") == args.manifest_sha256,
                "Private frontend build manifest changed during copy")
        additions, final_pins = derive_asset_transaction(roots, release / "assets", old_source,
                                                         args.manifest_sha256, BASE_MANIFEST, publisher)
        staged_bytes = sum(item["bytes"] + 4096 for root_spec in additions.values() for item in root_spec["adds"])
        publisher["headroom"](CACHE, staged_bytes + 8 * 1024 * 1024)
        private_write(release / "base" / "r2-state.private.json", base_state_bytes)
        native_services, interpolation_sha, base_provenance_sha = copy_native_kit(
            base_plan, release, publisher, R2 / "interpolation.private.env",
            r2_provenance_path, R2_SOURCE_BIN)
        for receipt in base_receipts:
            destination = release / "verification" / receipt["name"]
            private_write(destination, regular_bytes(receipt["source"]))
            require(sha(destination) == receipt["sha256"], "Copied R2 receipt digest mismatch")
        copied_evidence = []
        for item in evidence:
            destination = release / "verification" / ("frontend-" + str(item["index"]))
            private_write(destination, regular_bytes(Path(item["source"])))
            require(sha(destination) == item["sha256"], "Copied frontend proof receipt digest mismatch")
            copied_evidence.append({"kind": item["kind"], "path": str(destination), "sha256": item["sha256"]})
        copied_proof = release / "frontend-proof.private.json"
        private_write(copied_proof, regular_bytes(proof_path))
        require(sha(copied_proof) == args.proof_receipt_sha256, "Copied frontend proof authority digest mismatch")
        plan = copy.deepcopy(base_plan)
        plan["services"] = native_services
        plan["manifest_sha256"] = args.manifest_sha256
        plan["frontend_source_commit"] = source_commit
        plan["runtime_source_commit"] = BASE_RUNTIME_COMMIT
        plan["base_r2_plan_sha256"] = args.base_plan_sha256
        plan["base_r2_state_sha256"] = args.base_state_sha256
        plan["base_manifest_sha256"] = BASE_MANIFEST
        plan["frontend_build_source_tree_sha256"] = build_source_sha
        plan["frontend_private_build_tree_sha256"] = publisher["digest"](private_build_records)
        plan["frontend_proof_receipt_sha256"] = args.proof_receipt_sha256
        plan["server_subtree_ids"] = subtree_ids
        plan["verified_system_blob_pins"] = system_blob_pins
        plan["frontend_proof_limits"] = proof["proof_limits"]
        plan["transaction_id"] = hashlib.sha256(os.urandom(32)).hexdigest()
        plan["provenance"] = {
            "format": "unified-frontend-successor-provenance-v1",
            "runtime_source_commit": BASE_RUNTIME_COMMIT,
            "frontend_source_commit": source_commit,
            "base_r2_plan_sha256": args.base_plan_sha256,
            "base_r2_state_sha256": args.base_state_sha256,
            "base_manifest_sha256": BASE_MANIFEST,
            "manifest_sha256": args.manifest_sha256,
            "frontend_build_source_tree_sha256": build_source_sha,
            "frontend_private_build_tree_sha256": publisher["digest"](private_build_records),
            "server_subtree_ids": subtree_ids,
            "verified_system_blob_pins": system_blob_pins,
            "base_r2_provenance_sha256": base_provenance_sha,
            "frontend_proof_receipt_sha256": args.proof_receipt_sha256,
            "evidence": copied_evidence,
            "proof_limits": proof["proof_limits"],
        }
        plan["verification_receipts"] = [{"path": str(release / "verification" / item["name"]), "sha256": item["sha256"]}
                                          for item in base_receipts]
        plan["verification_receipts"].extend({"path": item["path"], "sha256": item["sha256"]} for item in copied_evidence)
        plan["verification_receipts"].append({"path": str(copied_proof), "sha256": args.proof_receipt_sha256})
        provenance_path = release / "provenance.private.json"
        private_write(provenance_path, json_bytes(plan["provenance"]))
        plan["provenance_sha256"] = sha(provenance_path)
        plan["interpolation_sha256"] = interpolation_sha
        plan["artifact_pins"] = copy.deepcopy(base_plan["artifact_pins"])
        for root_key, root_spec in additions.items():
            plan["artifact_pins"][root_spec["root"]] = root_spec["final_tree_sha256"]
        plan["artifact_pins"][str(release / "assets")] = publisher["digest"](publisher["tree"](release / "assets"))
        plan["artifact_pins"][str(release / "asset-sources")] = publisher["digest"](publisher["tree"](release / "asset-sources"))
        plan["artifact_pins"][str(release / "source")] = publisher["digest"](publisher["tree"](release / "source"))
        for root_key, root_spec in additions.items():
            root_path = Path(root_spec["root"])
            root_spec["base_records"] = publisher["tree"](root_path)
            root_spec["final_tree_sha256"] = final_pins[root_key]
            root_manifest = (root_path / "manifest.json").stat(follow_symlinks=False)
            require(stat.S_ISREG(root_manifest.st_mode), "Asset-root manifest is not a regular file")
            root_spec["manifest_identity"] = {"device": root_manifest.st_dev, "inode": root_manifest.st_ino}
        new_manifest_record = publisher["tree"](release / "assets" / "manifest.json")[""]
        old_manifest_record = publisher["tree"](roots["active"] / "manifest.json")[""]
        new_manifest_path = release / "assets" / "manifest.json"
        new_manifest_info = new_manifest_path.stat(follow_symlinks=False)
        require(stat.S_ISREG(new_manifest_info.st_mode), "Private successor manifest is not a regular file")
        plan["artifact_pins"][str(release / "base" / "r2-state.private.json")] = publisher["digest"](
            publisher["tree"](release / "base" / "r2-state.private.json"))
        plan["artifact_pins"][str(release / "base" / "r2-provenance.private.json")] = publisher["digest"](
            publisher["tree"](release / "base" / "r2-provenance.private.json"))
        plan["artifact_pins"][str(release / "frontend-proof.private.json")] = publisher["digest"](
            publisher["tree"](copied_proof))
        private_json_path = release / "plan.private.json"
        private_write(private_json_path, json_bytes(plan))
        plan_sha256 = sha(private_json_path)
        initial_state = {
            "format": "unified-source-release-state-v1",
            "phase": "prepared",
            "plan_sha256": plan_sha256,
            "known_ids": {service: [runtime[service]["id"]] for service in SERVICE_NAMES},
            "candidate_ids": {service: runtime[service]["id"] for service in SERVICE_NAMES},
            "rollback_ids": {},
            "transaction_id": plan["transaction_id"],
            "frontend_source_commit": source_commit,
            "runtime_source_commit": BASE_RUNTIME_COMMIT,
        }
        publisher["save_state"](release, initial_state)
        (release / "transaction-tmp").chmod(0o700)
        fsync_dir(release / "transaction-tmp")
        authority = {
            "format": "frontend-successor-authority-v1",
            "release_path": str(release),
            "transaction_id": plan["transaction_id"],
            "plan_sha256": plan_sha256,
            "base_plan_sha256": args.base_plan_sha256,
            "base_state_sha256": args.base_state_sha256,
            "old_manifest_sha256": BASE_MANIFEST,
            "new_manifest_sha256": args.manifest_sha256,
            "frontend_source_commit": source_commit,
            "runtime_source_commit": BASE_RUNTIME_COMMIT,
            "runner_sha256": sha(RUNNER),
            "base_runtime": runtime,
            "server_subtree_ids": subtree_ids,
            "verified_system_blob_pins": system_blob_pins,
            "asset_roots": additions,
            "active_manifest": {
                "root": str(roots["active"]),
                "old_manifest_sha256": BASE_MANIFEST,
                "new_manifest_sha256": args.manifest_sha256,
                "old_manifest_source": str(old_source),
                "new_manifest_source": str(release / "assets" / "manifest.json"),
                "old_inode": {"device": old_manifest_info.st_dev, "inode": old_manifest_info.st_ino},
                "new_inode": {"device": new_manifest_info.st_dev, "inode": new_manifest_info.st_ino},
                "temporary_path": str(release / "transaction-tmp" / (plan["transaction_id"] + ".active-manifest.tmp")),
                "old_record": old_manifest_record,
                "new_record": new_manifest_record,
            },
        }
        authority_path = release / "authority.private.json"
        private_write(authority_path, json_bytes(authority))
        authority_sha256 = sha(authority_path)
        authority["authority_sha256"] = authority_sha256
        # The digest is stored in the R3 mutable state and transaction journal;
        # immutable authority bytes remain the exact file whose digest is supplied.
        initial_state["successor_authority_sha256"] = authority_sha256
        publisher["save_state"](release, initial_state)
        transaction = {"format": "frontend-successor-transaction-v1", "transaction_id": plan["transaction_id"],
                       "authority_sha256": authority_sha256, "plan_sha256": plan_sha256, "phase": "prepared",
                       "events": ["prepared"]}
        private_write(release / "transaction.private.json", json_bytes(transaction))
        publisher["durable"](release)
        fsync_dir(CACHE)
        # The authority SHA is deliberately not self-embedded in authority.private.json.
        # Runtime validation obtains it from the caller and transaction state.
        print(json.dumps({"status": "prepared-not-published", "release": str(release), "plan_sha256": plan_sha256,
                          "authority_sha256": authority_sha256, "frontend_source_commit": source_commit,
                          "runtime_source_commit": BASE_RUNTIME_COMMIT, "manifest_sha256": args.manifest_sha256,
                          "base_state_sha256": args.base_state_sha256}, sort_keys=True))


def publish(args: argparse.Namespace) -> None:
    require(args.confirm_exclusive_asset_publisher_window,
            "Publication requires the explicit exclusive asset-publisher/source-edit window")
    release = Path(os.path.abspath(args.release))
    publisher = frozen_publisher(release / "source" / "bin")
    with release_locks(publisher, release):
        release, plan, authority, transaction, state = load_authority(args, publisher)
        require(transaction.get("phase") == "prepared" and state.get("phase") == "prepared",
                "Publication is single-attempt; use explicit deterministic recovery")
        require(sha(R2_STATE) == authority["base_state_sha256"],
                "R2 state changed after successor preparation")
        base_plan = load_json(R2_PLAN, publisher)
        publisher["inputs"](base_plan)
        state_runtime_matches(publisher, plan, authority)
        for root_spec in authority["asset_roots"].values():
            root = Path(root_spec["root"])
            require(publisher["digest"](publisher["tree"](root)) == root_spec["base_tree_sha256"],
                    "R2 asset root changed after successor preparation")
        require(manifest_state(authority, publisher) == "old",
                "Active manifest is not the exact old preimage")
        transaction = update_transaction(release, transaction, "publishing")
        ensure_in_progress_r2_state(publisher, release, authority)
        transaction = finish_transaction(publisher, release, plan, authority, transaction)
        print(json.dumps({"status": transaction["phase"], "plan_sha256": authority["plan_sha256"],
                          "authority_sha256": args.authority_sha256,
                          "frontend_source_commit": authority["frontend_source_commit"],
                          "runtime_source_commit": authority["runtime_source_commit"],
                          "manifest_sha256": authority["new_manifest_sha256"]}, sort_keys=True))


def recover(args: argparse.Namespace) -> None:
    require(args.confirm_exclusive_asset_publisher_window,
            "Recovery requires the explicit exclusive asset-publisher/source-edit window")
    release = Path(os.path.abspath(args.release))
    publisher = frozen_publisher(release / "source" / "bin")
    with release_locks(publisher, release):
        release, plan, authority, transaction, state = load_authority(args, publisher)
        current_manifest = manifest_state(authority, publisher)
        mode = recovery_mode(current_manifest, args.decision, transaction.get("phase"), state.get("phase"))
        if mode == "abort":
            transaction = abort_transaction(publisher, release, plan, authority, transaction)
        elif mode in {"finish", "finish-candidate"}:
            transaction = finish_transaction(publisher, release, plan, authority, transaction)
        else:
            require(mode == "finish-rollback", "Unknown post-switch recovery mode")
            require(ensure_r2_state_authority(publisher, authority) == "superseded",
                    "Post-switch rollback lacks terminal R2 authority")
            check_partial_transaction_inputs(publisher, plan, authority, state)
            append_assets(publisher, authority)
            for root_key, root_spec in authority["asset_roots"].items():
                current = validate_root_delta(publisher, authority, root_key)
                require(publisher["digest"](current) == root_spec["final_tree_sha256"],
                        "Post-switch rollback asset pin changed")
            publisher["inputs"](plan)
            rollback_runtime_matches(publisher, plan, authority, state)
            require(ensure_r2_state_authority(publisher, authority) == "superseded",
                    "Post-switch rollback lacks terminal R2 authority")
            transaction = update_transaction(release, transaction, "rollback-live")
        print(json.dumps({"status": transaction["phase"], "manifest_state": manifest_state(authority, publisher),
                          "r2_state": ensure_r2_state_authority(publisher, authority), "decision": args.decision,
                          "plan_sha256": authority["plan_sha256"], "authority_sha256": args.authority_sha256},
                         sort_keys=True))


def check(args: argparse.Namespace) -> None:
    release = Path(os.path.abspath(args.release))
    publisher = frozen_publisher(release / "source" / "bin")
    with release_locks(publisher, release):
        release, plan, authority, transaction, state = load_authority(args, publisher)
        require(transaction.get("phase") in {"published", "rollback-live"} and
                state.get("phase") in {"candidate-live", "rollback-live"},
                "R3 is not a completed native generation")
        require(manifest_state(authority, publisher) == "new",
                "R3 active manifest is not the exact successor preimage")
        require(ensure_r2_state_authority(publisher, authority) == "superseded",
                "R2 is not terminally superseded by this R3 authority")
        completed_runtime_matches(publisher, plan, authority, state)
    native = json.loads(run_native("check", release, args.plan_sha256))
    print(json.dumps({"status": native["status"], "phase": native["phase"],
                      "frontend_source_commit": authority["frontend_source_commit"],
                      "runtime_source_commit": authority["runtime_source_commit"],
                      "manifest_sha256": authority["new_manifest_sha256"],
                      "identities": native["identities"], "plan_sha256": args.plan_sha256,
                      "authority_sha256": args.authority_sha256}, sort_keys=True))


def rollback(args: argparse.Namespace) -> None:
    require(args.confirm_exclusive_asset_publisher_window and args.confirm_reviewed_native_rollback,
            "Native rollback requires exclusive publisher window and reviewed R3 rollback authority")
    release = Path(os.path.abspath(args.release))
    publisher = frozen_publisher(release / "source" / "bin")
    with release_locks(publisher, release):
        release, plan, authority, transaction, state = load_authority(args, publisher)
        require(transaction.get("phase") == "published" and state.get("phase") == "candidate-live",
                "Only an active completed R3 candidate can be rolled back")
        require(ensure_r2_state_authority(publisher, authority) == "superseded",
                "R2 terminal successor journal drift")
        full_native_readiness(publisher, plan, authority)
    run_native("rollback", release, args.plan_sha256,
               ["--confirm-exclusive-writer-publisher-window", "--confirm-reviewed-recovery-rehearsal"])
    with release_locks(publisher, release):
        release, plan, authority, transaction, state = load_authority(args, publisher)
        require(state.get("phase") == "rollback-live",
                "Native R3 rollback did not reach its terminal phase")
        rollback_runtime_matches(publisher, plan, authority, state)
        require(ensure_r2_state_authority(publisher, authority) == "superseded",
                "R2 successor journal changed during native rollback")
        update_transaction(release, transaction, "rollback-live")
    print(json.dumps({"status": "rollback-live", "plan_sha256": args.plan_sha256,
                      "authority_sha256": args.authority_sha256,
                      "frontend_source_commit": authority["frontend_source_commit"],
                      "runtime_source_commit": authority["runtime_source_commit"]}, sort_keys=True))


def common_authority_arguments(command: argparse.ArgumentParser) -> None:
    command.add_argument("--release", required=True)
    command.add_argument("--plan-sha256", required=True)
    command.add_argument("--authority-sha256", required=True)
    command.add_argument("--base-plan-sha256", required=True)
    command.add_argument("--base-state-sha256", required=True)
    command.add_argument("--old-manifest-sha256", required=True)
    command.add_argument("--new-manifest-sha256", required=True)


def parser() -> argparse.ArgumentParser:
    root = argparse.ArgumentParser(description=__doc__)
    sub = root.add_subparsers(dest="action", required=True)
    prep = sub.add_parser("prepare", help="Create a private derived R3 plan; no asset-root changes")
    prep.add_argument("--release", required=True)
    prep.add_argument("--frontend-source-commit", required=True)
    prep.add_argument("--build", required=True)
    prep.add_argument("--manifest-sha256", required=True)
    prep.add_argument("--proof-receipt", required=True)
    prep.add_argument("--proof-receipt-sha256", required=True)
    prep.add_argument("--base-plan-sha256", required=True)
    prep.add_argument("--base-state-sha256", required=True)
    prep.add_argument("--base-manifest-sha256", required=True)
    pub = sub.add_parser("publish", help="Append assets, verify native readiness, and atomically replace only active manifest")
    common_authority_arguments(pub)
    pub.add_argument("--confirm-exclusive-asset-publisher-window", action="store_true", required=True)
    chk = sub.add_parser("check", help="Run the exact frozen R3 native check")
    common_authority_arguments(chk)
    rec = sub.add_parser("recover", help="Explicitly finish or pre-switch abort the durable asset transaction")
    common_authority_arguments(rec)
    rec.add_argument("--decision", choices=("finish", "abort"), required=True)
    rec.add_argument("--confirm-exclusive-asset-publisher-window", action="store_true", required=True)
    roll = sub.add_parser("rollback", help="Delegate rollback to the exact frozen R3 native publisher")
    common_authority_arguments(roll)
    roll.add_argument("--confirm-exclusive-asset-publisher-window", action="store_true", required=True)
    roll.add_argument("--confirm-reviewed-native-rollback", action="store_true", required=True)
    return root


def main() -> int:
    os.umask(0o077)
    args = parser().parse_args()
    if args.action == "prepare":
        prepare(args)
    elif args.action == "publish":
        publish(args)
    elif args.action == "recover":
        recover(args)
    elif args.action == "check":
        check(args)
    elif args.action == "rollback":
        rollback(args)
    return 0


if __name__ == "__main__":
    try:
        raise SystemExit(main())
    except Refusal as error:
        print("REFUSED: " + str(error), file=sys.stderr)
        raise SystemExit(1)
    except (OSError, ValueError, KeyError, TypeError, json.JSONDecodeError, subprocess.SubprocessError):
        print("REFUSED: protected frontend-successor operation failed; private state retained.", file=sys.stderr)
        raise SystemExit(1)