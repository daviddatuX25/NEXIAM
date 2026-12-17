#!/usr/bin/env python3
"""Prepare, preflight, publish or roll back ONE source-only document-demo release.

No action is implicit. Preparation writes only isolated ignored .cache files.
Publication keeps the current database/storage and never resets, seeds, restores,
prunes, builds, pulls images or invokes the older email-specific guard.
"""
from __future__ import annotations

import argparse
import contextlib
import fcntl
import hashlib
import json
import os
import re
import runpy
import shutil
import shlex
import signal
import stat
import subprocess
import sys
import tarfile
import tempfile
import time
from pathlib import Path
from typing import Any, Iterator

HERE = Path(__file__).absolute().parent
OBS = runpy.run_path(str(HERE / "inspect-unified-source-release.py"), run_name="release_observer")
SYSTEM = HERE.parent
ORIGINAL = Path("/home/user/Projects/NEXIAM/system")
PRIVATE = ORIGINAL / "storage/app/private"
EMAIL = PRIVATE / "icat-email-release-20261031-a6f19c"
DEPLOYMENT_ENV = PRIVATE / "document-demo-release-xa2i_tna/deployment.env"
SERVICES = ("app", "queue", "document-maintenance")
PROJECT = OBS["PROJECT"]
STORAGE = OBS["STORAGE"]
DATABASE = OBS["DATABASE"]
PINS = OBS["PINS"]
KIT_ID = OBS["KIT_ID"]
IMAGE = OBS["IMAGE"]
ROOT = OBS["ROOT"]
run = OBS["run"]
require = OBS["require"]
Refusal = OBS["Refusal"]
inspect = OBS["inspect"]
regular_bytes = OBS["regular_bytes"]
private_write = OBS["private_write"]
private_json = OBS["private_json"]
env_map = OBS["env_map"]
no_links = OBS["no_links"]
digest = OBS["digest"]
is_auxiliary = OBS["is_auxiliary"]
metadata_file = OBS["metadata_file"]
FLOOR = 2147483648
MIGRATION = "2026_10_28_102456_add_download_filename_template_to_report_templates_table"
MIGRATION_PATH = "database/migrations/" + MIGRATION + ".php"
MIGRATION_SHA = "47af5c181a24582c0bc3add416ac5e7517c5750e6807fe9fb8893dff16852595"
EXAM_MIGRATION = "2026_11_01_120000_add_published_schedule_snapshot_to_exam_sessions_table"
EXAM_MIGRATION_PATH = "database/migrations/" + EXAM_MIGRATION + ".php"
EXAM_MIGRATION_SHA = "d60dcc868b76e4e770bf0cc070f1a9badcbb83f993f80f9a4b5f9032a18d9aaf"
JOURNAL = EMAIL / "activation-state-fingerprint-env-v3-compose-replace-excluded-queue-pin-v1-recovery-v1.json"
JOURNAL_SHA = "2c82dd88f33780b4a8308554e240f8744c38a412b5a2ef8ac43433a92822b792"
IDLE_SQL = """SELECT CASE WHEN
 NOT EXISTS (SELECT 1 FROM jobs)
 AND NOT EXISTS (SELECT 1 FROM print_jobs WHERE status IS NULL OR status NOT IN ('ready','failed') OR claim_token IS NOT NULL)
 AND NOT EXISTS (SELECT 1 FROM print_job_items WHERE status IS NULL OR status NOT IN ('ready','failed') OR claim_token IS NOT NULL)
 AND NOT EXISTS (SELECT 1 FROM pg_prepared_xacts)
 AND (""" + OBS["managed_quiet_predicate"]() + """)
 THEN 'idle' ELSE 'blocked' END"""
SCHEMA_SQL = """SELECT json_build_object(
 'columns', COALESCE((SELECT json_agg(json_build_object('type',data_type,'length',character_maximum_length,'nullable',is_nullable,'default',column_default)) FROM information_schema.columns WHERE table_schema='public' AND table_name='report_templates' AND column_name='download_filename_template'),'[]'::json),
 'migrations',(SELECT count(*) FROM migrations WHERE migration='""" + MIGRATION + """'))::text"""
EXAM_SCHEMA_SQL = """SELECT json_build_object(
 'columns', COALESCE((SELECT json_agg(json_build_object('type',data_type,'length',character_maximum_length,'nullable',is_nullable,'default',column_default)) FROM information_schema.columns WHERE table_schema='public' AND table_name='exam_sessions' AND column_name='published_schedule_snapshot'),'[]'::json),
 'migrations',(SELECT count(*) FROM migrations WHERE migration='""" + EXAM_MIGRATION + """'))::text"""
MARKERS_PHP = r'''$r=[]; foreach (["storage/framework/down","storage/.document-demo-restore-in-progress"] as $p) {$r[$p]=is_file($p)?hash_file("sha256",$p):null;} echo json_encode($r);'''


def sha(path: Path) -> str:
    return hashlib.sha256(regular_bytes(path)).hexdigest()


def secure_file(path: Path) -> None:
    no_links(path)
    info = path.stat()
    require(stat.S_ISREG(info.st_mode) and info.st_uid == os.getuid() and stat.S_IMODE(info.st_mode) == 0o600,
            "Protected file must be owned by the operator and mode 0600")


def tree(path: Path, excluded: tuple[str, ...] | list[str] = ()) -> dict[str, Any]:
    """Hash without dereferencing links; only the existing storage link is allowed."""
    no_links(path)
    if path.is_file():
        require(not is_auxiliary(path), "Auxiliary data requires metadata-only disposition, not source copying")
        data = regular_bytes(path)
        return {"": {"sha256": hashlib.sha256(data).hexdigest(), "bytes": len(data), "mode": stat.S_IMODE(path.stat().st_mode)}}
    require(path.is_dir(), "Pinned source/dependency/artifact path unavailable")
    result: dict[str, Any] = {}
    for base, directories, files in os.walk(path, followlinks=False, onerror=OBS["walk_error"]):
        def included(name: str) -> bool:
            relative = (Path(base) / name).relative_to(path).as_posix()
            return not any(relative == prefix or relative.startswith(prefix + "/") for prefix in excluded)
        directories[:] = [name for name in directories if included(name)]
        files = [name for name in files if included(name)]
        for name in sorted(directories + files):
            child = Path(base) / name
            relative = child.relative_to(path).as_posix()
            if is_auxiliary(child):
                metadata_file(child)
                continue
            if child.is_symlink():
                require(relative == "public/storage" and os.readlink(child) == "/var/www/html/storage/app/public",
                        "Unexpected source/dependency/artifact symlink")
                result[relative] = {"link": os.readlink(child)}
            elif child.is_file():
                data = regular_bytes(child)
                result[relative] = {"sha256": hashlib.sha256(data).hexdigest(), "bytes": len(data),
                                    "mode": stat.S_IMODE(child.stat().st_mode)}
            else:
                require(child.is_dir(), "Special source/dependency/artifact file refused")
    return dict(sorted(result.items()))


def durable(path: Path) -> None:
    for base, directories, files in os.walk(path, topdown=False, followlinks=False, onerror=OBS["walk_error"]):
        for name in files:
            child = Path(base) / name
            if not child.is_symlink():
                fd = os.open(child, os.O_RDONLY | os.O_NOFOLLOW)
                try:
                    os.fsync(fd)
                finally:
                    os.close(fd)
        fd = os.open(base, os.O_RDONLY | os.O_DIRECTORY | os.O_NOFOLLOW)
        try:
            os.fsync(fd)
        finally:
            os.close(fd)


def reject_auxiliary_artifacts(root: Path) -> None:
    for base, directories, files in os.walk(root, followlinks=False, onerror=OBS["walk_error"]):
        require(not any(is_auxiliary(Path(name)) for name in directories + files),
                "Vendor/build artifact contains auxiliary SQLite data; explicit dependency/artifact disposition is required")


def asset_closure(root: Path) -> None:
    manifest = json.loads(regular_bytes(root / "manifest.json"))
    require(isinstance(manifest, dict) and bool(manifest), "Empty or invalid candidate manifest")
    for entry in manifest.values():
        require(isinstance(entry, dict), "Invalid manifest entry")
        for name in [entry.get("file"), *entry.get("css", []), *entry.get("assets", [])]:
            require(isinstance(name, str) and bool(name) and not Path(name).is_absolute() and ".." not in Path(name).parts,
                    "Unsafe manifest artifact path")
            regular_bytes(root / name)
        for name in [*entry.get("imports", []), *entry.get("dynamicImports", [])]:
            require(name in manifest, "Manifest import closure is incomplete")


def footprint(records: dict[str, Any]) -> int:
    return sum(item.get("bytes", 0) + 4096 for item in records.values())


def headroom(path: Path, additional: int = 0) -> None:
    info = os.statvfs(path)
    require(info.f_bavail * info.f_frsize >= FLOOR + additional,
            "Source-only staging/recovery would breach the existing 2 GiB floor")
    require(info.f_favail >= 10000, "Source-only staging has insufficient inode headroom")


CACHE_DEFAULTS = {"APP_PACKAGES_CACHE": "packages.php", "APP_SERVICES_CACHE": "services.php",
                  "APP_CONFIG_CACHE": "config.php", "APP_ROUTES_CACHE": "routes-v7.php", "APP_EVENTS_CACHE": "events.php"}
CACHE_METADATA_PHP = r'''$r=["derived_present"=>[],"parents_writable"=>[],"stale_cache"=>[]]; foreach (["APP_PACKAGES_CACHE"=>"packages.php","APP_SERVICES_CACHE"=>"services.php","APP_CONFIG_CACHE"=>"config.php","APP_ROUTES_CACHE"=>"routes-v7.php","APP_EVENTS_CACHE"=>"events.php"] as $k=>$f) {$p=getenv($k)?:"/var/www/html/bootstrap/cache/".$f; $r["parents_writable"][$k]=is_dir(dirname($p))&&is_writable(dirname($p)); if (in_array($k,["APP_PACKAGES_CACHE","APP_SERVICES_CACHE"],true)) {$r["derived_present"][$k]=is_file($p);} else {$r["stale_cache"][$k]=is_file($p);}} echo json_encode($r);'''


def cache_directories(environment: dict[str, str]) -> list[str]:
    directories = set()
    for key, filename in CACHE_DEFAULTS.items():
        selected = environment.get(key) or ROOT + "/bootstrap/cache/" + filename
        require(selected.startswith("/") and ".." not in Path(selected).parts, "Unsafe bootstrap cache selector")
        require(selected.startswith("/tmp/") or selected.startswith(ROOT + "/bootstrap/cache/"), "Bootstrap cache must stay in existing bounded per-service tmpfs")
        directories.add(str(Path(selected).parent))
    views = environment.get("VIEW_COMPILED_PATH")
    require(bool(views) and views.startswith("/tmp/") and ".." not in Path(views).parts, "Compiled views need the incumbent bounded tmpfs path")
    directories.add(views)
    return sorted(directories)


def bootstrap_cache_contract(container: dict[str, Any]) -> list[str]:
    tmpfs = container["HostConfig"].get("Tmpfs") or {}
    for destination in ("/tmp", ROOT + "/bootstrap/cache"):
        options = str(tmpfs.get(destination, "")).split(",")
        require("rw" in options and "mode=1777" in options and any(item.startswith("size=") for item in options),
                "Incumbent bounded writable bootstrap/cache tmpfs contract is absent")
    return cache_directories(env_map(container))


def runtime_cache_check(container: dict[str, Any]) -> None:
    bootstrap_cache_contract(container)
    facts = json.loads(run(["docker", "exec", container["Id"], "php", "-r", CACHE_METADATA_PHP], "Cold bootstrap cache metadata gate"))
    require(all(facts["parents_writable"].values()) and all(facts["derived_present"].values())
            and not any(facts["stale_cache"].values()), "Fresh runtime lacks derived package/service manifests or contains an unapproved config/routes/events cache")


def current(service: str) -> dict[str, Any]:
    return inspect(PROJECT + "-" + service + "-1")


def semantic(container: dict[str, Any]) -> str:
    """Existing format-5 fingerprint convention, not its old target constants."""
    config = dict(container["Config"])
    config.pop("Hostname", None)
    config.pop("Domainname", None)
    config["Env"] = env_map(container)
    config["Labels"] = {key: value for key, value in (config.get("Labels") or {}).items()
                        if key not in {"com.docker.compose.config-hash", "com.docker.compose.project.config_files",
                                       "com.docker.compose.replace", "com.docker.compose.project.environment_file"}}
    host = {key: value for key, value in container["HostConfig"].items() if key not in {"Binds", "Mounts"}}
    require(host.get("OomKillDisable") in (None, False), "Unexpected OOM-killer policy")
    host["OomKillDisable"] = False
    return digest({"Config": config, "HostConfig": host})


def networks(container: dict[str, Any]) -> dict[str, Any]:
    result = {}
    generated = {container["Id"], container["Id"][:12]}
    for name, value in container["NetworkSettings"]["Networks"].items():
        result[name] = {"network_id": value["NetworkID"], "ip": value["IPAddress"],
                        "aliases": sorted(set(value.get("Aliases") or []) - generated)}
    return result


def mount_records(container: dict[str, Any]) -> dict[str, Any]:
    return {item["Destination"]: {"type": item["Type"], "source": item.get("Name") if item["Type"] == "volume" else item["Source"],
                                   "read_only": not item["RW"]} for item in OBS["canonical_mounts"](container)}


def psql(query: str) -> str:
    pg = current("postgres")
    require(pg["Id"] == PINS["postgres"] and pg["State"]["Running"], "PostgreSQL identity/state drift")
    return run(["docker", "exec", PINS["postgres"], "psql", "-X", "-qAt", "-v", "ON_ERROR_STOP=1",
                "-U", DATABASE, "-d", DATABASE, "-c", "BEGIN READ ONLY; " + query + "; COMMIT;"],
               "Read-only exact-target PostgreSQL gate").decode().strip()


def idle() -> bool:
    return psql(IDLE_SQL) == "idle"


def managed_quiet() -> bool:
    return psql("SELECT CASE WHEN (" + OBS["managed_quiet_predicate"]() + ") THEN 'clear' ELSE 'blocked' END") == "clear"


def no_clients() -> bool:
    return psql("SELECT count(*) FROM pg_stat_activity WHERE datname=current_database() AND pid<>pg_backend_pid()") == "0"


def wait_gate(predicate: Any, timeout: int, label: str) -> None:
    deadline = time.monotonic() + timeout
    while not predicate():
        require(time.monotonic() < deadline, label + " timed out; do not bypass the held fence")
        time.sleep(2)


def schema() -> bool:
    value = json.loads(psql(SCHEMA_SQL))
    if value == {"columns": [], "migrations": 0}:
        return False
    require(value == {"columns": [{"type": "character varying", "length": 160, "nullable": "YES", "default": None}], "migrations": 1},
            "Filename column/ledger is neither absent nor the exact approved additive migration")
    return True


def exam_schema() -> bool:
    value = json.loads(psql(EXAM_SCHEMA_SQL))
    if value == {"columns": [], "migrations": 0}:
        return False
    require(value == {"columns": [{"type": "jsonb", "length": None, "nullable": "YES", "default": None}], "migrations": 1},
            "Published schedule column/ledger is neither absent nor the exact approved nullable JSONB migration")
    return True


def markers(identifier: str) -> dict[str, Any]:
    return json.loads(run(["docker", "exec", identifier, "php", "-r", MARKERS_PHP], "Read-only shared marker gate"))


def compose(base: dict[str, Any], extra: list[str]) -> bytes:
    return run(["docker", "compose", "--project-name", PROJECT, "--project-directory", base["directory"],
                "--env-file", base["env"], "-f", base["file"], *extra], "Bounded source-only Compose operation")


def save_state(release: Path, state: dict[str, Any]) -> None:
    path = release / "state.private.json"
    fd, name = tempfile.mkstemp(prefix=".state.", suffix=".private.json", dir=release)
    temporary = Path(name)
    try:
        with os.fdopen(fd, "wb") as stream:
            stream.write((json.dumps(state, indent=2, sort_keys=True) + "\n").encode())
            stream.flush()
            os.fsync(stream.fileno())
        os.replace(temporary, path)
        directory = os.open(release, os.O_RDONLY | os.O_DIRECTORY | os.O_NOFOLLOW)
        try:
            os.fsync(directory)
        finally:
            os.close(directory)
    finally:
        if temporary.exists():
            temporary.unlink()


def load_state(release: Path) -> dict[str, Any]:
    path = release / "state.private.json"
    secure_file(path)
    return json.loads(regular_bytes(path))


def non_targets() -> dict[str, Any]:
    ids = run(["docker", "ps", "-aq", "--filter", "label=com.docker.compose.project=" + PROJECT], "Project identity inventory").decode().split()
    result = {}
    for identifier in ids:
        value = inspect(identifier)
        service = (value["Config"].get("Labels") or {}).get("com.docker.compose.service")
        if service not in SERVICES:
            result[value["Name"]] = {"id": value["Id"], "state": value["State"]["Status"], "pin": OBS["runtime_pin"](value)}
    kit = inspect(KIT_ID)
    require(all(not item["RW"] for item in kit["Mounts"] if item.get("Name") == STORAGE), "Kit-repair storage is no longer read-only")
    result["kit-repair"] = {"id": kit["Id"], "state": kit["State"]["Status"], "pin": OBS["runtime_pin"](kit)}
    return result


def writer_inventory() -> None:
    ids = run(["docker", "ps", "-q", "--filter", "volume=" + STORAGE], "Storage writer inventory").decode().split()
    for identifier in ids:
        value = inspect(identifier)
        writable = any(item.get("Name") == STORAGE and item["RW"] for item in value["Mounts"])
        require(not writable or value["Name"].lstrip("/") in {PROJECT + "-" + service + "-1" for service in SERVICES},
                "An unknown live storage writer exists")


def auxiliary_disposition(container: dict[str, Any], inventory: dict[str, Any]) -> dict[str, Any]:
    environment = env_map(container)
    require(not environment.get("DB_TAM_URL"), "Nonempty DB_TAM_URL needs an explicit owner-reviewed auxiliary connection disposition")
    selectors = {"tam": environment.get("DB_TAM_DATABASE", ROOT + "/database/tam_evaluations.sqlite")}
    if environment.get("APP_ENV") == "local":
        selectors["docs"] = ROOT + "/database/docs.sqlite"
    active = {}
    for connection, selected in selectors.items():
        if selected == ":memory:":
            continue
        destination = selected if selected.startswith("/") else ROOT + "/" + selected
        require(destination.startswith(ROOT + "/") and ".." not in Path(destination).parts,
                "Auxiliary data outside the source root needs a separately reviewed existing binding")
        relative = destination[len(ROOT) + 1:]
        require(relative in inventory["auxiliary_data_metadata_only"], "Selected auxiliary database has no existing metadata-only file; never recreate it")
        active[relative] = {"connection": connection, "metadata": inventory["auxiliary_data_metadata_only"][relative]}
        for suffix in ("-wal", "-shm", "-journal"):
            sidecar = relative + suffix
            if sidecar in inventory["auxiliary_data_metadata_only"]:
                active[sidecar] = {"connection": connection, "metadata": inventory["auxiliary_data_metadata_only"][sidecar]}
    return {"selectors": selectors, "docs_enabled": environment.get("APP_ENV") == "local",
            "active_bindings": active,
            "unused_retained_in_original_root": {name: value for name, value in inventory["auxiliary_data_metadata_only"].items() if name not in active}}


def mountpoint(root: Path, relative: str) -> None:
    relative_path = Path(relative)
    require(bool(relative_path.parts) and not relative_path.is_absolute() and ".." not in relative_path.parts,
            "Unsafe relative file mount target")
    target = root / relative
    no_links(target)
    target.parent.mkdir(parents=True, exist_ok=True)
    if not target.exists():
        private_write(target, b"")
    require(target.is_file() and target.stat().st_size == 0, "Private auxiliary mountpoint is not an empty placeholder")


def _prepare_candidate_mountpoints(source: Path, volumes: list[dict[str, Any]], tmpfs: dict[str, str], plan: dict[str, Any]) -> None:
    directory_targets = {target for target in tmpfs if target.startswith(ROOT + "/")}
    for volume in volumes:
        target = volume["target"]
        if target == ROOT:
            continue
        require(target.startswith(ROOT + "/") and ".." not in Path(target).parts, "Unsafe nested candidate mount target")
        require(volume["type"] in {"bind", "volume"}, "Unknown candidate mount type")
        relative = target[len(ROOT) + 1:]
        relative_path = Path(relative)
        require(bool(relative_path.parts) and not relative_path.is_absolute() and ".." not in relative_path.parts,
                "Unsafe relative candidate mount target")
        if volume["type"] == "volume" or Path(volume["source"]).is_dir():
            directory_targets.add(target)
        else:
            require(Path(volume["source"]).is_file(), "Unknown candidate file mount source")
            mountpoint(source, relative)
            if str(source / relative) not in plan["runtime_mountpoints"]:
                plan["runtime_mountpoints"].append(str(source / relative))
    for target in sorted(directory_targets):
        require(target.startswith(ROOT + "/") and ".." not in Path(target).parts, "Unsafe candidate tmpfs target")
        relative = target[len(ROOT) + 1:]
        relative_path = Path(relative)
        require(bool(relative_path.parts) and not relative_path.is_absolute() and ".." not in relative_path.parts,
                "Unsafe relative candidate tmpfs target")
        directory = source / relative_path
        no_links(directory)
        require(not directory.exists() or directory.is_dir(), "Candidate directory target is an existing file")
        directory.mkdir(parents=True, exist_ok=True)
        info = directory.stat()
        require(info.st_uid == os.getuid() and stat.S_IMODE(info.st_mode) & 0o500 == 0o500,
                "Candidate directory mountpoint is not owned and readable")
        metadata = {"mode": stat.S_IMODE(info.st_mode), "uid": info.st_uid, "gid": info.st_gid}
        previous = plan["runtime_directory_mountpoints"].setdefault(str(directory), metadata)
        require(previous == metadata, "Shared directory mountpoint metadata changed")


def _verify_directory_mountpoints(expected_directories: dict[str, dict[str, int]]) -> None:
    for path, expected in expected_directories.items():
        directory = Path(path)
        no_links(directory)
        info = directory.stat()
        require(directory.is_dir() and {"mode": stat.S_IMODE(info.st_mode), "uid": info.st_uid, "gid": info.st_gid} == expected,
                "Candidate directory mountpoint is missing or changed")


def validate_provenance(args: argparse.Namespace, build_records: dict[str, Any], vendor_records: dict[str, Any]) -> dict[str, Any]:
    path = Path(os.path.abspath(args.provenance))
    require(SYSTEM / ".cache" in path.parents, "Accepted provenance must remain in isolated ignored private cache")
    secure_file(path)
    require(sha(path) == args.provenance_sha256, "Explicit accepted provenance receipt digest mismatch")
    value = json.loads(regular_bytes(path))
    expected = {"format": "unified-source-provenance-v1", "source_commit": args.commit,
                "manifest_sha256": args.manifest_sha256, "build_tree_sha256": digest(build_records),
                "vendor_tree_sha256": digest(vendor_records)}
    for name in ("composer.lock", "package-lock.json"):
        blob = run(["git", "-C", str(SYSTEM.parent), "show", args.commit + ":system/" + name], "Committed dependency lock provenance")
        key = "composer_lock_sha256" if name == "composer.lock" else "package_lock_sha256"
        expected[key] = hashlib.sha256(blob).hexdigest()
    require(all(value.get(key) == item for key, item in expected.items()), "Accepted build/vendor/source/lock provenance does not match the final release")
    receipts = value.get("verification_receipts")
    require(isinstance(receipts, list) and bool(receipts), "Accepted provenance requires real parent-reviewed verification receipt files")
    for receipt in receipts:
        require(Path(receipt["path"]).is_absolute() and not is_auxiliary(Path(receipt["path"])), "Verification receipt must be an absolute non-database evidence file")
        secure_file(Path(receipt["path"]))
        require(sha(Path(receipt["path"])) == receipt["sha256"], "Parent verification receipt drift")
    for name in ("publish-unified-source-release.py", "inspect-unified-source-release.py"):
        blob = run(["git", "-C", str(SYSTEM.parent), "show", args.commit + ":system/bin/" + name], "Committed publication tool provenance")
        require(hashlib.sha256(blob).hexdigest() == sha(HERE / name), "Actual release tool does not match the final committed source")
    return value


def literal_compose(value: Any) -> Any:
    if isinstance(value, str):
        return value.replace("$", "$$")
    if isinstance(value, list):
        return [literal_compose(item) for item in value]
    if isinstance(value, dict):
        return {key: literal_compose(item) for key, item in value.items()}
    return value


def recipe(release: Path, service: str, generation: str, config: dict[str, Any], base: dict[str, Any],
           container: dict[str, Any], volumes: list[dict[str, Any]]) -> dict[str, Any]:
    value = json.loads(json.dumps(config))
    selected = value["services"][service]
    selected["environment"] = env_map(container)
    selected["image"] = IMAGE
    selected["pull_policy"] = "never"
    selected["volumes"] = volumes
    selected["networks"] = {}
    for name, settings in networks(container).items():
        value.setdefault("networks", {})[name] = {"external": True, "name": name}
        selected["networks"][name] = {"aliases": settings["aliases"], "ipv4_address": settings["ip"]}
    value.setdefault("volumes", {})[STORAGE] = {"external": True, "name": STORAGE}
    path = release / (service + "." + generation + ".private.json")
    private_json(path, literal_compose(value))
    return {"file": str(path), "directory": base["directory"], "env": base["env"], "sha256": sha(path),
            "mounts": {item["target"]: {"type": item["type"], "source": item["source"],
                                        "read_only": item.get("read_only", False)} for item in volumes}}


def validate_runtime(container: dict[str, Any], service: str, plan: dict[str, Any], generation: str, running: bool) -> None:
    item = plan["services"][service]
    require(container["Image"] == IMAGE and semantic(container) == item["semantic"], "Runtime configuration changed beyond approved mounts")
    require(mount_records(container) == item[generation]["mounts"], "Runtime mount map differs from protected recipe")
    require(container["State"]["Running"] is running and not container["State"].get("OOMKilled"), "Unexpected runtime state")
    if running:
        require(networks(container) == item["networks"], "Runtime network ID/address/aliases drift")
    else:
        actual = container["NetworkSettings"]["Networks"]
        require(set(actual) == set(item["networks"]), "Stopped runtime network membership drift")
        for name, settings in actual.items():
            require((settings.get("IPAMConfig") or {}).get("IPv4Address") == item["networks"][name]["ip"],
                    "Stopped runtime lacks its pinned original address")


def prepare(args: argparse.Namespace) -> None:
    release = Path(os.path.abspath(args.release))
    cache = SYSTEM / ".cache"
    no_links(release)
    require(release.parent == cache, "Release must be a new direct child of isolated system/.cache")
    require(cache.stat().st_uid == os.getuid() and stat.S_IMODE(cache.stat().st_mode) == 0o700, "Isolated .cache must first be private mode 0700")
    run(["git", "-C", str(SYSTEM), "check-ignore", "-q", str(release / "plan.private.json")], "Ignored private output gate")
    require(re.fullmatch(r"[0-9a-f]{40}", args.commit) is not None, "A final full committed source revision is required")
    actual = run(["git", "-C", str(SYSTEM), "rev-parse", args.commit + "^{commit}"], "Committed revision resolution").decode().strip()
    require(actual == args.commit, "Source revision did not resolve exactly")
    secure_file(DEPLOYMENT_ENV)
    require(sha(JOURNAL) == JOURNAL_SHA, "Existing email authority journal drift; reconcile handover first")
    require(json.loads(regular_bytes(JOURNAL)).get("phase") == "candidate-live", "Existing release is not in its known stable phase")
    build = Path(os.path.abspath(args.build))
    vendor = Path(os.path.abspath(args.vendor))
    reject_auxiliary_artifacts(build)
    reject_auxiliary_artifacts(vendor)
    require(sha(build / "manifest.json") == args.manifest_sha256, "Candidate manifest mismatch")
    asset_closure(build)
    source_records: dict[str, dict[str, Any]] = {}
    source_exclusions: dict[str, list[str]] = {}
    observed: dict[str, Any] = {}
    bases: dict[str, Any] = {}
    configs: dict[str, Any] = {}
    effective_sources: dict[str, Any] = {}
    auxiliary: dict[str, Any] = {}
    config_inputs: dict[str, str] = {str(DEPLOYMENT_ENV): sha(DEPLOYMENT_ENV)}
    for service in SERVICES:
        container = current(service)
        require(container["Id"] == PINS[service] and container["State"]["Running"] and container["Image"] == IMAGE,
                "Current live target identity/state drift")
        environment = env_map(container)
        bootstrap_cache_contract(container)
        require(environment.get("DB_DATABASE") == DATABASE and environment.get("DB_HOST") == "postgres" and not environment.get("DB_URL"), "Database target drift")
        require(container["Config"]["User"] == "1001:1001" and container["HostConfig"]["ReadonlyRootfs"], "Runtime user/rootfs drift")
        labels = container["Config"].get("Labels") or {}
        require(labels.get("com.docker.compose.project") == PROJECT and labels.get("com.docker.compose.service") == service,
                "Compose target identity drift")
        files = labels["com.docker.compose.project.config_files"].split(",")
        command = ["docker", "compose", "--project-name", PROJECT, "--project-directory", labels["com.docker.compose.project.working_dir"],
                   "--env-file", str(DEPLOYMENT_ENV), "--profile", "*"]
        for filename in files:
            config_inputs[filename] = sha(Path(filename))
            command += ["-f", filename]
        config = json.loads(run(command + ["config", "--format", "json"], "Private incumbent Compose rendering"))
        require(service in config["services"], "Actual recipe lacks its target service")
        for key, value in config["services"][service].get("environment", {}).items():
            require(environment.get(key) == str(value), "Rendered incumbent environment differs from actual runtime")
        effective_sources[service] = OBS["sources"](container)
        auxiliary[service] = auxiliary_disposition(container, effective_sources[service])
        for mount in container["Mounts"]:
            if mount["Type"] == "bind":
                if mount["Destination"] in {ROOT + "/vendor", ROOT + "/public/build"}:
                    reject_auxiliary_artifacts(Path(mount["Source"]))
                if is_auxiliary(Path(mount["Source"])):
                    metadata_file(Path(mount["Source"]))
                    continue
                prefix = mount["Destination"] + "/"
                excluded = sorted({item["Destination"][len(prefix):] for item in container["Mounts"] if item["Destination"].startswith(prefix)}
                                  | {name[len(prefix):] for name in container["HostConfig"].get("Tmpfs", {}) if name.startswith(prefix)})
                if mount["Destination"] == ROOT and "node_modules" in effective_sources[service]["excluded_build_artifacts_metadata_only"]:
                    OBS["build_only_link_metadata"](Path(mount["Source"]) / "node_modules")
                    excluded = sorted(set(excluded) | {"node_modules"})
                require(mount["Source"] not in source_exclusions or source_exclusions[mount["Source"]] == excluded,
                        "Shared source has different shadowed-data boundaries; explicit source disposition is required")
                source_exclusions[mount["Source"]] = excluded
                source_records.setdefault(mount["Source"], tree(Path(mount["Source"]), excluded))
            else:
                require(mount["Type"] == "volume" and mount.get("Name") == STORAGE and mount["Destination"] == ROOT + "/storage" and mount["RW"],
                        "Unknown data mount; source-only preparation refuses it")
        observed[service] = container
        bases[service] = {"directory": labels["com.docker.compose.project.working_dir"], "env": str(release / "interpolation.private.env")}
        configs[service] = config
    build_records = tree(build)
    vendor_records = tree(vendor)
    provenance = validate_provenance(args, build_records, vendor_records)
    require(not any(item["active_bindings"] for item in auxiliary.values()) or args.confirm_preserve_auxiliary_data_bindings,
            "Preparation requires explicit approval of existing in-place read-only auxiliary data bindings; no data will be read/copied/moved")
    committed_listing = run(["git", "-C", str(SYSTEM.parent), "ls-tree", "-rlz", args.commit, "system"], "Committed source size inventory")
    committed_entries = [record for record in committed_listing.split(b"\0") if record]
    require(bool(committed_entries), "Committed system source inventory is empty; no recovery copies were made")
    source_budget = sum(int(record.split(b"\t", 1)[0].split()[3]) + 8192
                        for record in committed_entries)
    old_assets_budget = sum(footprint(source_records[mount["Source"]]) for container in observed.values()
                           for mount in container["Mounts"] if mount["Destination"] == ROOT + "/public/build")
    staging_budget = (sum(footprint(records) for records in source_records.values()) + source_budget
                      + footprint(vendor_records) + old_assets_budget + footprint(build_records) + 67108864)
    headroom(cache, staging_budget)
    writer_inventory()
    outside = non_targets()
    initial_markers = markers(PINS["app"])
    require(all(value is None for value in initial_markers.values()), "Existing maintenance/restore marker requires owner resolution")
    release.mkdir(mode=0o700)
    private_write(release / "interpolation.private.env", regular_bytes(DEPLOYMENT_ENV))
    old_paths: dict[str, str] = {}
    artifact_pins: dict[str, str] = {}
    (release / "recovery").mkdir(mode=0o700)
    for index, (source, records) in enumerate(source_records.items()):
        destination = release / "recovery" / str(index)
        headroom(cache, footprint(records))
        if Path(source).is_dir():
            def omitted(directory: str, names: list[str]) -> list[str]:
                result = []
                for name in names:
                    relative = (Path(directory) / name).relative_to(source).as_posix()
                    if is_auxiliary(Path(name)) or any(relative == prefix or relative.startswith(prefix + "/") for prefix in source_exclusions[source]):
                        result.append(name)
                return result
            shutil.copytree(source, destination, symlinks=True, ignore=omitted)
        else:
            shutil.copy2(source, destination, follow_symlinks=False)
        require(tree(Path(source), source_exclusions[source]) == records and tree(destination, source_exclusions[source]) == records, "Incumbent source changed during protected recovery copy")
        old_paths[source] = str(destination)
        artifact_pins[str(destination)] = digest(records)
    source = release / "source"
    source.mkdir(mode=0o700)
    process = subprocess.Popen(["git", "-C", str(SYSTEM.parent), "archive", "--format=tar", args.commit, "system"], stdout=subprocess.PIPE, stderr=subprocess.DEVNULL)
    try:
        assert process.stdout is not None
        with tarfile.open(fileobj=process.stdout, mode="r|") as archive:
            for member in archive:
                parts = Path(member.name).parts
                require(parts and parts[0] == "system" and ".." not in parts and not Path(member.name).is_absolute(), "Unsafe committed archive member")
                if len(parts) == 1:
                    continue
                relative = Path(*parts[1:])
                require(not is_auxiliary(relative), "Committed SQLite data is forbidden in the source release")
                require(not relative.as_posix().startswith("bootstrap/cache/") or member.isdir() or relative.as_posix() == "bootstrap/cache/.gitignore", "Committed derived/config/bootstrap cache is forbidden; rebuild in bounded service tmpfs")
                target = source / relative
                require(not any(part.startswith(".env") and part not in {".env.example", ".env.example.write"} for part in relative.parts), "Committed private environment file refused")
                target.parent.mkdir(parents=True, exist_ok=True)
                if member.isdir():
                    target.mkdir(exist_ok=True)
                elif member.isfile():
                    headroom(cache, member.size + 4096)
                    stream = archive.extractfile(member)
                    require(stream is not None, "Committed archive file unavailable")
                    with target.open("xb") as out:
                        shutil.copyfileobj(stream, out)
                    os.chmod(target, member.mode & 0o777)
                elif member.issym():
                    require(relative.as_posix() == "public/storage" and member.linkname == ROOT + "/storage/app/public", "Unsupported committed symlink")
                    target.symlink_to(member.linkname)
                else:
                    raise Refusal("Unsupported committed archive member")
        require(process.wait(timeout=30) == 0, "Committed source archive failed")
    finally:
        if process.poll() is None:
            process.kill()
            process.wait()
    public_storage = source / "public/storage"
    no_links(public_storage.parent)
    public_storage.parent.mkdir(parents=True, exist_ok=True)
    if not public_storage.exists() and not public_storage.is_symlink():
        public_storage.symlink_to(ROOT + "/storage/app/public")
    require(public_storage.is_symlink() and os.readlink(public_storage) == ROOT + "/storage/app/public",
            "Canonical deployment public/storage link is missing or unsafe")
    require(not (source / ".env").exists(), "Candidate source must not carry mutable environment state")
    require(sha(source / MIGRATION_PATH) == MIGRATION_SHA, "Committed filename migration differs from the reviewed minimal operation")
    require(sha(source / EXAM_MIGRATION_PATH) == EXAM_MIGRATION_SHA, "Committed published schedule migration differs from the exact approved nullable JSONB operation")
    artifact_pins[str(source)] = digest(tree(source))
    private_vendor = release / "vendor"
    headroom(cache, footprint(vendor_records))
    shutil.copytree(vendor, private_vendor, symlinks=True)
    require(tree(vendor) == vendor_records and tree(private_vendor) == vendor_records, "Candidate vendor changed during private copy")
    artifact_pins[str(private_vendor)] = digest(vendor_records)
    union = release / "assets"
    union.mkdir(mode=0o700)
    asset_sources = [Path(old_paths[mount["Source"]]) for container in observed.values() for mount in container["Mounts"] if mount["Destination"] == ROOT + "/public/build"] + [build]
    for directory in asset_sources:
        for name, record in tree(directory).items():
            require("link" not in record, "Linked build artifact refused")
            relative = "manifest." + record["sha256"] + ".json" if name == "manifest.json" else name
            destination = union / relative
            if destination.exists():
                require(sha(destination) == record["sha256"], "Differing-byte old/new asset collision; no overwrite permitted")
            else:
                headroom(cache, record["bytes"] + 4096)
                destination.parent.mkdir(parents=True, exist_ok=True)
                shutil.copy2(directory / name, destination, follow_symlinks=False)
            require(sha(destination) == record["sha256"], "Copied asset destination differs from its recorded source hash")
    private_write(union / "manifest.json", regular_bytes(build / "manifest.json"))
    require(sha(union / "manifest.json") == args.manifest_sha256, "Selected candidate manifest copy mismatch")
    asset_closure(union)
    artifact_pins[str(union)] = digest(tree(union))
    rollback_builds = {}
    for service, container in observed.items():
        directory = release / (service + ".rollback-assets")
        directory.mkdir(mode=0o700)
        for name in tree(union):
            if name != "manifest.json":
                destination = directory / name
                destination.parent.mkdir(parents=True, exist_ok=True)
                os.link(union / name, destination)
        old_build = next(mount["Source"] for mount in container["Mounts"] if mount["Destination"] == ROOT + "/public/build")
        private_write(directory / "manifest.json", regular_bytes(Path(old_paths[old_build]) / "manifest.json"))
        require(sha(directory / "manifest.json") == sha(Path(old_paths[old_build]) / "manifest.json"), "Rollback manifest copy mismatch")
        asset_closure(directory)
        rollback_builds[service] = str(directory)
        artifact_pins[str(directory)] = digest(tree(directory))
    require(tree(build) == build_records, "Candidate build changed during asset union")
    plan: dict[str, Any] = {"format": "unified-source-release-v1", "commit": args.commit,
                            "manifest_sha256": args.manifest_sha256, "services": {}, "artifact_pins": artifact_pins,
                            "live_source_pins": {path: digest(records) for path, records in source_records.items()},
                            "live_source_exclusions": source_exclusions,
                            "old_config_pins": config_inputs, "non_targets": outside, "markers": initial_markers,
                            "interpolation_sha256": sha(release / "interpolation.private.env"), "staging_budget_bytes": staging_budget,
                            "previous_journal_sha256": JOURNAL_SHA,
                            "approved_schema_at_preparation": {"filename": schema(), "published_schedule": exam_schema()},
                            "approved_additive_migrations": {
                                "filename": {"path": MIGRATION_PATH, "sha256": MIGRATION_SHA},
                                "published_schedule": {"path": EXAM_MIGRATION_PATH, "sha256": EXAM_MIGRATION_SHA}},
                            "effective_source_pins": {service: digest(value) for service, value in effective_sources.items()},
                            "auxiliary_data": auxiliary, "provenance": provenance,
                            "provenance_sha256": args.provenance_sha256, "runtime_mountpoints": [], "runtime_directory_mountpoints": {},
                            "runtime_symlinks": {str(source / "public/storage"): ROOT + "/storage/app/public"}}
    for service, container in observed.items():
        private_json(release / (service + ".incumbent.inspect.private.json"), container)
        original_volumes = []
        for parent_mount in container["Mounts"]:
            if parent_mount["Type"] != "bind" or not Path(parent_mount["Source"]).is_dir():
                continue
            prefix = parent_mount["Destination"] + "/"
            protected_parent = Path(old_paths[parent_mount["Source"]])
            for child_mount in container["Mounts"]:
                if child_mount["Destination"].startswith(prefix):
                    relative = child_mount["Destination"][len(prefix):]
                    target = protected_parent / relative
                    if child_mount["Type"] == "volume" or Path(child_mount["Source"]).is_dir():
                        target.mkdir(parents=True, exist_ok=True)
                    elif not is_auxiliary(Path(child_mount["Source"])):
                        mountpoint(protected_parent, relative)
            for destination in container["HostConfig"].get("Tmpfs", {}):
                if destination.startswith(prefix):
                    (protected_parent / destination[len(prefix):]).mkdir(parents=True, exist_ok=True)
        auxiliary_sources = {item["metadata"]["source"] for item in auxiliary[service]["active_bindings"].values()}
        for mount in container["Mounts"]:
            if mount["Type"] == "bind" and is_auxiliary(Path(mount["Source"])):
                require(mount["Source"] in auxiliary_sources, "An unclassified direct auxiliary data mount requires owner disposition")
            item = {"type": mount["Type"], "source": old_paths.get(mount["Source"], mount["Source"]) if mount["Type"] == "bind" else STORAGE,
                    "target": mount["Destination"], "read_only": not mount["RW"]}
            item["bind" if mount["Type"] == "bind" else "volume"] = {"create_host_path": False} if mount["Type"] == "bind" else {"nocopy": True}
            if mount["Destination"] == ROOT + "/public/build":
                item["source"] = rollback_builds[service]
            original_volumes.append(item)
        candidate_volumes = [{"type": "bind", "source": str(path), "target": target, "read_only": True, "bind": {"create_host_path": False}}
                             for path, target in [(source, ROOT), (private_vendor, ROOT + "/vendor"), (union, ROOT + "/public/build")]]
        candidate_volumes.append({"type": "volume", "source": STORAGE, "target": ROOT + "/storage", "volume": {"nocopy": True}})
        old_root = next(mount["Source"] for mount in container["Mounts"] if mount["Destination"] == ROOT)
        if (Path(old_root) / ".env").exists():
            protected_env = Path(old_paths[old_root]) / ".env"
            candidate_volumes.append({"type": "bind", "source": str(protected_env), "target": ROOT + "/.env", "read_only": True, "bind": {"create_host_path": False}})
        for relative, item in auxiliary[service]["active_bindings"].items():
            original_file = Path(item["metadata"]["source"])
            require(metadata_file(original_file) == item["metadata"], "Auxiliary file identity changed during preparation")
            for root in (source, Path(old_paths[old_root])):
                mountpoint(root, relative)
                plan["runtime_mountpoints"].append(str(root / relative))
            auxiliary_mount = {"type": "bind", "source": str(original_file), "target": ROOT + "/" + relative,
                               "read_only": True, "bind": {"create_host_path": False}}
            for volumes in (candidate_volumes, original_volumes):
                existing = [entry for entry in volumes if entry["target"] == auxiliary_mount["target"]]
                require(not existing or existing == [auxiliary_mount], "Existing auxiliary binding semantics need explicit disposition")
                if not existing:
                    volumes.append(auxiliary_mount)
        _prepare_candidate_mountpoints(source, candidate_volumes, container["HostConfig"].get("Tmpfs", {}), plan)
        plan["services"][service] = {"incumbent_id": container["Id"], "semantic": semantic(container), "networks": networks(container),
            "cache_directories": bootstrap_cache_contract(container),
            "candidate": recipe(release, service, "candidate", configs[service], bases[service], container, candidate_volumes),
            "rollback": recipe(release, service, "rollback", configs[service], bases[service], container, original_volumes)}
    headroom(cache)
    require(non_targets() == outside, "Non-target identity changed during preparation")
    for service in SERVICES:
        require(OBS["runtime_pin"](current(service)) == OBS["runtime_pin"](observed[service]), "Live target drift during preparation")
    for service in SERVICES:
        require(OBS["sources"](current(service)) == effective_sources[service], "Complete effective source or auxiliary metadata changed during preparation")
    for filename, expected in config_inputs.items():
        require(sha(Path(filename)) == expected, "Incumbent configuration changed during preparation")
    require(validate_provenance(args, tree(build), tree(vendor)) == provenance, "Accepted provenance changed during preparation")
    private_write(release / "provenance.private.json", regular_bytes(Path(args.provenance)))
    (release / "verification").mkdir(mode=0o700)
    plan["verification_receipts"] = []
    for index, receipt in enumerate(provenance["verification_receipts"]):
        protected_receipt = release / "verification" / str(index)
        private_write(protected_receipt, regular_bytes(Path(receipt["path"])))
        require(sha(protected_receipt) == receipt["sha256"], "Protected verification receipt copy mismatch")
        plan["verification_receipts"].append({"path": str(protected_receipt), "sha256": receipt["sha256"]})
    plan["artifact_pins"][str(source)] = digest(tree(source))
    for protected in old_paths.values():
        plan["artifact_pins"][protected] = digest(tree(Path(protected)))
    plan["tool_sha256"] = {name: sha(HERE / name) for name in ("publish-unified-source-release.py", "inspect-unified-source-release.py")}
    durable(release)
    private_json(release / "plan.private.json", plan)
    save_state(release, {"format": "unified-source-release-state-v1", "phase": "prepared", "plan_sha256": sha(release / "plan.private.json"),
                         "known_ids": {service: [PINS[service]] for service in SERVICES}, "candidate_ids": {}, "rollback_ids": {}})
    print(json.dumps({"plan": str(release / "plan.private.json"), "plan_sha256": sha(release / "plan.private.json"), "commit": args.commit,
                      "status": "prepared-not-published", "data_scope": "preserve-existing-db-and-storage"}, sort_keys=True))


@contextlib.contextmanager
def locks(release: Path) -> Iterator[None]:
    descriptors = []
    try:
        for path in (EMAIL / ".activation-guard.lock", release / ".publisher.lock"):
            no_links(path)
            fd = os.open(path, os.O_CREAT | os.O_RDWR | os.O_NOFOLLOW, 0o600)
            descriptors.append(fd)
            fcntl.flock(fd, fcntl.LOCK_EX | fcntl.LOCK_NB)
        yield
    finally:
        for fd in reversed(descriptors):
            os.close(fd)


def inputs(plan: dict[str, Any]) -> None:
    headroom(SYSTEM)
    require(plan["approved_additive_migrations"] == {
        "filename": {"path": MIGRATION_PATH, "sha256": MIGRATION_SHA},
        "published_schedule": {"path": EXAM_MIGRATION_PATH, "sha256": EXAM_MIGRATION_SHA}},
        "Plan additive migration pins differ from the two fixed approved operations")
    docker_root = Path(run(["docker", "info", "--format", "{{.DockerRootDir}}"], "Docker filesystem identity").decode().strip())
    headroom(docker_root)
    require(sha(JOURNAL) == plan["previous_journal_sha256"], "Prior release authority changed; no adoption or rollback over a newer publisher")
    require(non_targets() == plan["non_targets"], "A non-target service changed identity/configuration/state")
    writer_inventory()
    for service in SERVICES:
        for item in plan["auxiliary_data"][service]["active_bindings"].values():
            require(metadata_file(Path(item["metadata"]["source"])) == item["metadata"], "Original auxiliary data file identity/metadata drift")
    for path, target in plan["runtime_symlinks"].items():
        require(Path(path).is_symlink() and os.readlink(path) == target, "Derived public storage link drift")
    for path in plan["runtime_mountpoints"]:
        no_links(Path(path))
        require(Path(path).is_file() and Path(path).stat().st_size == 0, "Private auxiliary mountpoint was replaced")
    _verify_directory_mountpoints(plan["runtime_directory_mountpoints"])
    for name, expected in plan["tool_sha256"].items():
        require(sha(HERE / name) == expected, "Actual publication/collector source changed after plan review")
    receipt_path = Path(plan["services"]["app"]["candidate"]["file"]).parent / "provenance.private.json"
    secure_file(receipt_path)
    require(sha(receipt_path) == plan["provenance_sha256"], "Accepted private provenance receipt drift")
    for receipt in plan["verification_receipts"]:
        require(sha(Path(receipt["path"])) == receipt["sha256"], "Parent verification receipt drift")
    for path, expected in plan["artifact_pins"].items():
        require(digest(tree(Path(path))) == expected, "Protected source/dependency/asset recovery artifact drift")
    for service in SERVICES:
        protected_env = Path(plan["services"][service]["candidate"]["env"])
        secure_file(protected_env)
        require(sha(protected_env) == plan["interpolation_sha256"], "Protected interpolation contract drift")
        for generation in ("candidate", "rollback"):
            value = plan["services"][service][generation]
            secure_file(Path(value["file"]))
            require(sha(Path(value["file"])) == value["sha256"], "Protected Compose recipe drift")
            compose(value, ["config", "--quiet"])


def initial_source_gate(plan: dict[str, Any]) -> None:
    for service in SERVICES:
        require(digest(OBS["sources"](current(service))) == plan["effective_source_pins"][service],
                "Complete effective root or auxiliary metadata drifted since preparation")


def identity(service: str, state: dict[str, Any], plan: dict[str, Any]) -> dict[str, Any]:
    present = run(["docker", "ps", "-aq", "--filter", "name=^/" + PROJECT + "-" + service + "-1$"], "Exact target name lookup").decode().split()
    if not present:
        require(state.get("creating") == service, "Target disappeared outside its journaled create boundary")
        return {}
    container = current(service)
    if container["Id"] not in state["known_ids"][service]:
        require(state.get("creating") == service and not container["State"]["Running"], "Foreign/newer target identity; refusing adoption")
        generation = state["generation"]
        validate_runtime(container, service, plan, generation, False)
        state["known_ids"][service].append(container["Id"])
        state[generation + "_ids"][service] = container["Id"]
    return container


def stop(service: str, state: dict[str, Any], plan: dict[str, Any], release: Path) -> None:
    container = identity(service, state, plan)
    save_state(release, state)
    if not container:
        return
    if container["State"]["Running"]:
        require(container["Image"] == IMAGE and semantic(container) == plan["services"][service]["semantic"], "Target configuration drift before stop")
        run(["docker", "stop", "--time", "300", container["Id"]], "Exact target stop-only fence")
    after = current(service)
    require(after["Id"] == container["Id"] and not after["State"]["Running"], "Exact target did not stop")


@contextlib.contextmanager
def catch_termination() -> Iterator[None]:
    previous = {number: signal.getsignal(number) for number in (signal.SIGINT, signal.SIGTERM)}
    def interrupted(number: int, frame: Any) -> None:
        raise KeyboardInterrupt
    for number in previous:
        signal.signal(number, interrupted)
    try:
        yield
    finally:
        for number, handler in previous.items():
            signal.signal(number, handler)


def drain_worker(args: argparse.Namespace, state: dict[str, Any], plan: dict[str, Any], release: Path) -> None:
    require(args.confirm_compatible_worker_generation, "Worker-only drain requires explicit verified compatibility with pending work")
    require(state["phase"] != "prepared", "No interrupted release is recorded; ordinary queue recovery belongs to its operator")
    generation = args.worker_generation
    stop("document-maintenance", state, plan, release)
    stop("app", state, plan, release)
    queue = identity("queue", state, plan)
    require(bool(queue), "Missing worker cannot be adopted as a compatible drain generation")
    stop("queue", state, plan, release)
    wait_gate(no_clients, args.idle_timeout, "Worker-only all-client closure")
    claim_free = psql("SELECT CASE WHEN NOT EXISTS (SELECT 1 FROM print_jobs WHERE claim_token IS NOT NULL) AND NOT EXISTS (SELECT 1 FROM print_job_items WHERE claim_token IS NOT NULL) AND NOT EXISTS (SELECT 1 FROM pg_prepared_xacts) THEN 'clear' ELSE 'blocked' END")
    require(claim_free == "clear", "Outstanding print claims/prepared transactions require owner-approved recovery; no claim or job will be cleared")
    require(managed_quiet(), "Managed receipts/streams/reservations/readers/destruction are unresolved; owner recovery is required before a print-worker-only drain")
    state["generation"] = generation
    state["creating"] = "queue"
    state["phase"] = "worker-drain-creating"
    save_state(release, state)
    compose(plan["services"]["queue"][generation], ["up", "--no-start", "--no-deps", "--no-build", "--pull", "never", "--force-recreate", "queue"])
    queue = current("queue")
    validate_runtime(queue, "queue", plan, generation, False)
    state["known_ids"]["queue"].append(queue["Id"])
    state[generation + "_ids"]["queue"] = queue["Id"]
    state.pop("creating", None)
    state["phase"] = "worker-drain-starting"
    save_state(release, state)
    compose(plan["services"]["queue"][generation], ["start", "queue"])
    time.sleep(5)
    validate_runtime(current("queue"), "queue", plan, generation, True)
    state["phase"] = "worker-drain-running"
    save_state(release, state)
    def drained() -> bool:
        queue_now = identity("queue", state, plan)
        require(queue_now.get("State", {}).get("Running") is True, "Compatible drain worker exited; keep HTTP/maintenance fenced")
        return idle()
    wait_gate(drained, args.idle_timeout, "Compatible worker-only drain")
    stop("queue", state, plan, release)
    wait_gate(no_clients, args.idle_timeout, "Compatible worker drain closure")
    require(idle(), "Work reappeared after the worker-only drain")
    state["phase"] = "worker-drain-fenced"
    save_state(release, state)


def fence(state: dict[str, Any], plan: dict[str, Any], release: Path, timeout: int) -> None:
    state["phase"] = "fencing"
    save_state(release, state)
    stop("document-maintenance", state, plan, release)
    stop("app", state, plan, release)
    queue = identity("queue", state, plan)
    if queue and not queue["State"]["Running"]:
        require(idle(), "Exited worker has pending work: use explicit compatible drain-worker; outstanding claims require owner recovery")
    if queue and queue["State"]["Running"]:
        wait_gate(idle, timeout, "Queue/print/managed-storage quiescence")
    stop("queue", state, plan, release)
    wait_gate(no_clients, timeout, "All database-client closure")
    require(idle(), "Queue/print/managed-storage receipt or stream remains unresolved after writer closure; owner recovery is required")
    writer_inventory()
    state["phase"] = "fenced"
    state["managed_unresolved_checkpoint"] = json.loads(psql(OBS["managed_counts_sql"]()))
    state["checkpoint"] = json.loads(psql("SELECT json_build_object('print_high_water',COALESCE((SELECT MAX(id) FROM print_jobs),0),'failed_queue_rows',(SELECT count(*) FROM failed_jobs),'custody_entries',(SELECT count(*) FROM storage_preservation_custody_entries))::text"))
    save_state(release, state)


def create_generation(generation: str, state: dict[str, Any], plan: dict[str, Any], release: Path) -> None:
    state["generation"] = generation
    for service in SERVICES:
        state["creating"] = service
        state["phase"] = generation + "-creating"
        save_state(release, state)
        compose(plan["services"][service][generation], ["up", "--no-start", "--no-deps", "--no-build", "--pull", "never", "--force-recreate", service])
        container = current(service)
        validate_runtime(container, service, plan, generation, False)
        state["known_ids"][service].append(container["Id"])
        state[generation + "_ids"][service] = container["Id"]
        state.pop("creating", None)
        save_state(release, state)
    state["phase"] = generation + "-created-stopped"
    save_state(release, state)


def start_generation(generation: str, state: dict[str, Any], plan: dict[str, Any], release: Path) -> None:
    for service in ("queue", "document-maintenance", "app"):
        state["phase"] = generation + "-starting-" + service
        save_state(release, state)
        container = identity(service, state, plan)
        validate_runtime(container, service, plan, generation, False)
        compose(plan["services"][service][generation], ["start", service])
        time.sleep(5)
        container = current(service)
        require(container["Id"] == state[generation + "_ids"][service], "Started target identity differs from journal")
        validate_runtime(container, service, plan, generation, True)
        require(markers(container["Id"]) == plan["markers"], "Shared maintenance/restore markers changed")
        runtime_cache_check(container)
        if service == "app":
            run(["docker", "exec", container["Id"], "curl", "-fsS", "http://127.0.0.1:8000/up"], "Dedicated application health endpoint")
    for service in SERVICES:
        validate_runtime(current(service), service, plan, generation, True)
    require(non_targets() == plan["non_targets"], "Non-target service changed during source-only cutover")
    state["phase"] = generation + "-live"
    save_state(release, state)


def operate(args: argparse.Namespace) -> None:
    release = Path(os.path.abspath(args.release))
    no_links(release)
    require(release.parent == SYSTEM / ".cache" and stat.S_IMODE(release.stat().st_mode) == 0o700, "Invalid protected release directory")
    secure_file(release / "plan.private.json")
    require(sha(release / "plan.private.json") == args.plan_sha256, "Explicit reviewed plan digest mismatch")
    plan = json.loads(regular_bytes(release / "plan.private.json"))
    state = load_state(release)
    require(plan["format"] == "unified-source-release-v1" and state["plan_sha256"] == args.plan_sha256, "Plan/journal format or identity mismatch")
    inputs(plan)
    if args.action == "preflight":
        require(state["phase"] == "prepared", "Initial preflight requires the unchanged prepared state")
        for service in SERVICES:
            require(current(service)["Id"] == plan["services"][service]["incumbent_id"], "Incumbent ID drift")
        for path, expected in plan["live_source_pins"].items():
            require(digest(tree(Path(path), plan["live_source_exclusions"][path])) == expected, "Live source/vendor/build drift since preparation")
        initial_source_gate(plan)
        print(json.dumps({"status": "read-only-preflight", "idle_now": idle(), "filename_column_present": schema(),
                          "published_schedule_column_present": exam_schema(),
                          "fenced_checkpoint": False, "commit": plan["commit"]}, sort_keys=True))
        return
    require(args.confirm_exclusive_writer_publisher_window, "Mutation requires the explicit all-writer/all-publisher window attestation")
    require(args.confirm_reviewed_recovery_rehearsal, "Mutation requires parent-reviewed protected-source rollback rehearsal for this exact plan")
    with locks(release):
        state = load_state(release)
        require(state["plan_sha256"] == args.plan_sha256, "Journal changed to another plan")
        require(args.action != "rollback" or state["phase"] != "prepared", "No source switch has been recorded; nothing requires rollback")
        inputs(plan)
        require(state["phase"] not in {"candidate-live", "rollback-live"} or args.action in {"rollback", "drain-worker"}, "A live release cannot be activated again")
        if args.action == "activate":
            require(state["phase"] == "prepared", "Activation is single-attempt; use guarded rollback after interruption")
            for path, expected in plan["old_config_pins"].items():
                require(sha(Path(path)) == expected, "Original Compose/config preimage drift")
            for path, expected in plan["live_source_pins"].items():
                require(digest(tree(Path(path), plan["live_source_exclusions"][path])) == expected, "Live source/vendor/build preimage drift")
            for service in SERVICES:
                require(current(service)["Id"] == plan["services"][service]["incumbent_id"], "Incumbent ID drift")
            initial_source_gate(plan)
            require(schema() or args.apply_filename_column, "Approved minimal filename migration is absent; explicit --apply-filename-column is required")
            require(exam_schema() or args.apply_published_schedule_column, "Approved published schedule JSONB migration is absent; explicit --apply-published-schedule-column is required")
        elif args.action == "rollback" and state["phase"] == "rollback-live":
            for service in SERVICES:
                require(current(service)["Id"] == state["rollback_ids"][service], "Newer release detected after completed rollback")
                validate_runtime(current(service), service, plan, "rollback", True)
            print("Protected source rollback already complete; database/storage and both approved nullable additions were retained if present.")
            return
        try:
            if args.action == "drain-worker":
                drain_worker(args, state, plan, release)
                print("Compatible worker-only drain completed; all three writers remain fenced for guarded rollback.")
                return
            fence(state, plan, release, args.idle_timeout)
            inputs(plan)
            if args.action == "activate":
                initial_source_gate(plan)
                for path, expected in plan["live_source_pins"].items():
                    require(digest(tree(Path(path), plan["live_source_exclusions"][path])) == expected, "Live source changed during the writer fence")
            generation = "candidate" if args.action == "activate" else "rollback"
            create_generation(generation, state, plan, release)
            if args.action == "activate" and not schema():
                require(no_clients() and idle(), "Migration requires the complete all-writer fence")
                state["phase"] = "filename-migrating"
                save_state(release, state)
                migration_command = ("mkdir -p " + " ".join(shlex.quote(directory) for directory in plan["services"]["app"]["cache_directories"])
                                     + " && exec php artisan migrate --force --no-interaction --path=" + shlex.quote(MIGRATION_PATH))
                compose(plan["services"]["app"]["candidate"], ["run", "--rm", "-T", "--no-deps", "--pull", "never", "-e", "PGOPTIONS=-c lock_timeout=5s -c statement_timeout=30s", "--entrypoint", "sh", "app", "-c", migration_command])
                wait_gate(no_clients, args.idle_timeout, "Migration database-client closure")
                require(schema() and idle(), "Minimal additive migration postcondition or queue/print gate failed")
                state["filename_migration_applied"] = True
                save_state(release, state)
            if args.action == "activate" and not exam_schema():
                require(no_clients() and idle(), "Published schedule migration requires the complete all-writer fence")
                state["phase"] = "published-schedule-migrating"
                save_state(release, state)
                exam_migration_command = ("mkdir -p " + " ".join(shlex.quote(directory) for directory in plan["services"]["app"]["cache_directories"])
                                          + " && exec php artisan migrate --force --no-interaction --path=" + shlex.quote(EXAM_MIGRATION_PATH))
                compose(plan["services"]["app"]["candidate"], ["run", "--rm", "-T", "--no-deps", "--pull", "never", "-e", "PGOPTIONS=-c lock_timeout=5s -c statement_timeout=30s", "--entrypoint", "sh", "app", "-c", exam_migration_command])
                wait_gate(no_clients, args.idle_timeout, "Published schedule migration database-client closure")
                require(exam_schema() and idle(), "Published schedule JSONB/ledger postcondition or writer gate failed")
                state["published_schedule_migration_applied"] = True
                save_state(release, state)
            if args.action == "activate":
                require(schema() and exam_schema(), "Both exact approved nullable columns and ledger entries are required before candidate startup")
            start_generation(generation, state, plan, release)
            print(json.dumps({"status": state["phase"], "commit": plan["commit"], "database_storage": "preserved", "additive_columns": "retained-if-present"}, sort_keys=True))
        except (Exception, KeyboardInterrupt):
            signal.signal(signal.SIGINT, signal.SIG_IGN)
            signal.signal(signal.SIGTERM, signal.SIG_IGN)
            # A failed worker or partial create must never leave candidate HTTP open.
            fence_errors = []
            for service in (("app", "document-maintenance", "queue") if args.action == "drain-worker" else ("app", "document-maintenance")):
                try:
                    stop(service, state, plan, release)
                except (Exception, KeyboardInterrupt):
                    fence_errors.append(service)
            state["unconfirmed_stops"] = fence_errors
            state["failure_held"] = True
            save_state(release, state)
            raise Refusal("Source-only operation is held; inspect protected journal and use identity-checked rollback under a renewed exclusive window") from None


def main() -> int:
    os.umask(0o077)
    parser = argparse.ArgumentParser(description=__doc__)
    sub = parser.add_subparsers(dest="action", required=True)
    prepare_parser = sub.add_parser("prepare", help="Read live metadata; write only new private isolated recovery/source/config/assets")
    prepare_parser.add_argument("--release", required=True)
    prepare_parser.add_argument("--commit", required=True)
    prepare_parser.add_argument("--build", required=True)
    prepare_parser.add_argument("--vendor", required=True)
    prepare_parser.add_argument("--manifest-sha256", required=True)
    prepare_parser.add_argument("--provenance", required=True)
    prepare_parser.add_argument("--provenance-sha256", required=True)
    prepare_parser.add_argument("--confirm-preserve-auxiliary-data-bindings", action="store_true")
    for name in ("preflight", "activate", "rollback", "drain-worker"):
        command = sub.add_parser(name)
        command.add_argument("--release", required=True)
        command.add_argument("--plan-sha256", required=True)
        if name != "preflight":
            command.add_argument("--confirm-exclusive-writer-publisher-window", action="store_true")
            command.add_argument("--confirm-reviewed-recovery-rehearsal", action="store_true")
            command.add_argument("--idle-timeout", type=int, default=1800)
            command.add_argument("--apply-filename-column", action="store_true")
            command.add_argument("--apply-published-schedule-column", action="store_true")
        if name == "drain-worker":
            command.add_argument("--worker-generation", choices=("candidate", "rollback"), required=True)
            command.add_argument("--confirm-compatible-worker-generation", action="store_true")
    args = parser.parse_args()
    if args.action == "prepare":
        cache = SYSTEM / ".cache"
        no_links(cache)
        require(cache.stat().st_uid == os.getuid() and stat.S_IMODE(cache.stat().st_mode) == 0o700,
                "Isolated .cache must first be private mode 0700")
        fd = os.open(cache / ".source-prepare.lock", os.O_CREAT | os.O_RDWR | os.O_NOFOLLOW, 0o600)
        try:
            fcntl.flock(fd, fcntl.LOCK_EX | fcntl.LOCK_NB)
            prepare(args)
        finally:
            os.close(fd)
    else:
        if args.action != "preflight":
            require(args.idle_timeout > 0, "Idle timeout must be positive")
        with catch_termination():
            operate(args)
    return 0


if __name__ == "__main__":
    try:
        raise SystemExit(main())
    except KeyboardInterrupt:
        print("REFUSED: interrupted; inspect the protected journal before renewed recovery.", file=sys.stderr)
        raise SystemExit(130)
    except Refusal as error:
        print("REFUSED: " + str(error), file=sys.stderr)
        raise SystemExit(1)
    except (OSError, ValueError, KeyError, TypeError, tarfile.TarError):
        print("REFUSED: protected operation failed; raw errors suppressed to keep runtime configuration confidential.", file=sys.stderr)
        raise SystemExit(1)
