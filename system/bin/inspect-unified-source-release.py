#!/usr/bin/env python3
"""Read-only document-demo release evidence capture; no publish/restore action.

Raw inspection and Compose snapshots can contain secrets. All outputs are new
0600 files beneath this isolated system/.cache (0700). Never print their contents.
See UNIFIED-SOURCE-RELEASE.md for the recovery blocker and operational gates.
"""
from __future__ import annotations

import argparse
import datetime
import fcntl
import hashlib
import json
import os
import stat
import subprocess
import sys
from pathlib import Path, PurePosixPath
from typing import Any

SYSTEM = Path(__file__).absolute().parent.parent
PROJECT = "nexiam-document-demo"
STORAGE = PROJECT + "_document_demo_app_storage"
DATABASE = "document_submission_demo"
KIT_ID = "63bcab05740e4b5a18405c292b548ea83fba62fc7a23d26879d7fc90ef37bb00"
PINS = {
    "app": "5936eaca7df7353b16b4d306d2e080fb074fd63b79f7e8b5a94894d61f518147",
    "queue": "642988b8f97655836b7cf508ae54acc97135273eaf0c4415dd08902d9ce22132",
    "document-maintenance": "814ebaf3785d19df23cc1cb991909d13e0a650573b8f8f2b5181c9f813a5a695",
    "postgres": "0248ade9e83058e557cc22ae1990d82dcee0ab575c57602d96c2eb8c3f08b1f1",
}
IMAGE = "sha256:84707c1d3d1afa8e6d35eb2de2d3a50dfff2da277d514f18cbb3e462e7329579"
ROOT = "/var/www/html"
SQL = """BEGIN READ ONLY;
SELECT json_build_object(
 'database',current_database(),
 'database_bytes',pg_database_size(current_database()),
 'queue_rows',(SELECT count(*) FROM jobs),
 'failed_queue_rows',(SELECT count(*) FROM failed_jobs),
 'nonterminal_print_jobs',(SELECT count(*) FROM print_jobs WHERE status IS NULL OR status NOT IN ('ready','failed') OR claim_token IS NOT NULL),
 'nonterminal_print_items',(SELECT count(*) FROM print_job_items WHERE status IS NULL OR status NOT IN ('ready','failed') OR claim_token IS NOT NULL),
 'prepared_transactions',(SELECT count(*) FROM pg_prepared_xacts),
 'other_db_sessions',(SELECT count(*) FROM pg_stat_activity WHERE datname=current_database() AND pid<>pg_backend_pid()),
 'custody_entries',(SELECT count(*) FROM storage_preservation_custody_entries),
 'custody_recovery_bindings',(SELECT count(*) FROM storage_preservation_custody_recovery_bindings),
 'filename_column',(SELECT count(*) FROM information_schema.columns WHERE table_schema='public' AND table_name='report_templates' AND column_name='download_filename_template'),
 'filename_migration',(SELECT count(*) FROM migrations WHERE migration='2026_10_28_102456_add_download_filename_template_to_report_templates_table'),
 'published_schedule_column',(SELECT count(*) FROM information_schema.columns WHERE table_schema='public' AND table_name='exam_sessions' AND column_name='published_schedule_snapshot'),
 'published_schedule_migration',(SELECT count(*) FROM migrations WHERE migration='2026_11_01_120000_add_published_schedule_snapshot_to_exam_sessions_table')
)::text; COMMIT;"""


class Refusal(Exception):
    pass


def require(condition: bool, message: str) -> None:
    if not condition:
        raise Refusal(message)


def run(argv: list[str], label: str) -> bytes:
    try:
        # Outwait the publisher's full 300-second Docker stop grace.
        result = subprocess.run(argv, stdout=subprocess.PIPE, stderr=subprocess.DEVNULL,
                                timeout=360, check=False)
    except (OSError, subprocess.TimeoutExpired):
        raise Refusal(label + " did not complete; output suppressed") from None
    require(result.returncode == 0, label + " failed; output suppressed")
    return result.stdout


def digest(value: Any) -> str:
    return hashlib.sha256(json.dumps(value, sort_keys=True, separators=(",", ":")).encode()).hexdigest()


def no_links(path: Path) -> None:
    for part in (path, *path.parents):
        require(not part.is_symlink(), "Symlinked input/output path refused")


def regular_bytes(path: Path) -> bytes:
    no_links(path)
    before = path.stat(follow_symlinks=False)
    require(stat.S_ISREG(before.st_mode), "Non-regular input refused")
    value = path.read_bytes()
    after = path.stat(follow_symlinks=False)
    require((before.st_dev, before.st_ino, before.st_size, before.st_mtime_ns, before.st_ctime_ns) ==
            (after.st_dev, after.st_ino, after.st_size, after.st_mtime_ns, after.st_ctime_ns),
            "Input changed while reading")
    return value


def private_write(path: Path, value: bytes) -> None:
    fd = os.open(path, os.O_WRONLY | os.O_CREAT | os.O_EXCL | os.O_NOFOLLOW, 0o600)
    with os.fdopen(fd, "wb") as stream:
        stream.write(value)
        stream.flush()
        os.fsync(stream.fileno())


def private_json(path: Path, value: Any) -> None:
    private_write(path, (json.dumps(value, indent=2, sort_keys=True) + "\n").encode())


def inspect(identifier: str) -> dict[str, Any]:
    data = json.loads(run(["docker", "inspect", identifier], "Target inspection"))
    require(isinstance(data, list) and len(data) == 1, "Ambiguous target inspection")
    return data[0]


def env_map(container: dict[str, Any]) -> dict[str, str]:
    result: dict[str, str] = {}
    for entry in container["Config"].get("Env", []):
        key, separator, value = entry.partition("=")
        require(bool(separator) and bool(key) and key not in result, "Invalid or duplicate runtime environment key")
        result[key] = value
    return result


def canonical_mounts(container: dict[str, Any]) -> list[dict[str, Any]]:
    mounts = container["Mounts"]
    require(isinstance(mounts, list), "Docker mount inventory is not a list")
    destinations = set()
    for mount in mounts:
        require(isinstance(mount, dict), "Docker mount entry is not an object")
        destination = mount.get("Destination")
        require(isinstance(destination, str) and bool(destination) and destination not in destinations,
                "Docker mount destination is missing or duplicated")
        destinations.add(destination)
    return sorted(mounts, key=lambda mount: mount["Destination"])


def runtime_pin(container: dict[str, Any]) -> str:
    config = dict(container["Config"])
    config["Env"] = env_map(container)
    labels = dict(config.get("Labels") or {})
    labels.pop("com.docker.compose.replace", None)
    config["Labels"] = labels
    return digest({"id": container["Id"], "image": container["Image"], "config": config,
                   "host_config": container["HostConfig"], "mounts": canonical_mounts(container),
                   "networks": container["NetworkSettings"]["Networks"]})


# Closed/non-writing states from lifecycle migrations and their owner Actions.
# Unknown/null states fail closed; elapsed leases do not close an operation.
MANAGED_UNRESOLVED = {
    "managed_asset_operation_receipts": "receipt_state IS NULL OR receipt_state NOT IN ('available','failed')",
    "managed_asset_capacity_reservations": "reservation_state IS NULL OR reservation_state NOT IN ('bound','released')",
    "managed_asset_read_claims": "claim_state IS NULL OR claim_state <> 'closed' OR closed_at IS NULL",
    "managed_asset_destruction_claims": "claim_state IS NULL OR claim_state NOT IN ('destroyed','failed') OR completed_at IS NULL",
    "managed_storage_reconciliation_runs": "run_state IS NULL OR run_state NOT IN ('complete','partial','failed') OR completed_at IS NULL",
    "admission_document_stage_receipts": "status IS NULL OR status NOT IN ('staged','bound','expired','superseded','failed','expunged') OR stream_active IS DISTINCT FROM FALSE OR stream_lease_until IS NOT NULL",
    "admission_document_portal_stage_receipts": "status IS NULL OR status NOT IN ('staged','bound','stale','failed')",
    "admission_document_session_upload_locks": "slot_one_generation IS NOT NULL OR slot_one_lease_until IS NOT NULL OR slot_two_generation IS NOT NULL OR slot_two_lease_until IS NOT NULL",
}
BUILD_ONLY_LINK_TARGET = "/home/user/Projects/NEXIAM/system/node_modules"


def managed_quiet_predicate() -> str:
    return " AND ".join("NOT EXISTS (SELECT 1 FROM " + table + " WHERE (" + condition + "))"
                        for table, condition in MANAGED_UNRESOLVED.items())


def managed_counts_sql() -> str:
    fields = []
    for table, condition in MANAGED_UNRESOLVED.items():
        fields.extend(["'" + table + "'", "(SELECT count(*) FROM " + table + " WHERE (" + condition + "))"])
    return "SELECT json_build_object(" + ",".join(fields) + ")::text"


def build_only_link_metadata(path: Path) -> dict[str, Any]:
    no_links(path.parent)
    info = path.lstat()
    require(stat.S_ISLNK(info.st_mode) and os.readlink(path) == BUILD_ONLY_LINK_TARGET,
            "Root node_modules is not the exact classified host-only build link")
    return {"classification": "host-only-build-dependency-link-not-runtime", "target": os.readlink(path),
            "source": str(path), "device": info.st_dev, "inode": info.st_ino,
            "mtime_ns": info.st_mtime_ns, "ctime_ns": info.st_ctime_ns,
            "mode": stat.S_IMODE(info.st_mode), "uid": info.st_uid, "gid": info.st_gid}


def is_auxiliary(path: Path) -> bool:
    return ".sqlite" in path.name.lower()


def metadata_file(path: Path) -> dict[str, Any]:
    no_links(path)
    info = path.stat(follow_symlinks=False)
    require(stat.S_ISREG(info.st_mode), "Auxiliary data must remain an existing regular file")
    return {"source": str(path), "device": info.st_dev, "inode": info.st_ino,
            "bytes": info.st_size, "mtime_ns": info.st_mtime_ns, "ctime_ns": info.st_ctime_ns,
            "mode": stat.S_IMODE(info.st_mode), "uid": info.st_uid, "gid": info.st_gid}


def walk_error(error: OSError) -> None:
    raise Refusal("Source traversal failed; incomplete inventories are refused") from None


def tree(root: Path) -> dict[str, Any]:
    no_links(root)
    require(root.is_dir(), "Expected source/artifact directory unavailable")
    result: dict[str, Any] = {}
    for base, directories, files in os.walk(root, followlinks=False, onerror=walk_error):
        directories.sort()
        for name in directories:
            no_links(Path(base) / name)
        for name in sorted(files):
            path = Path(base) / name
            require(not is_auxiliary(path), "Auxiliary SQLite data cannot enter a source/artifact content inventory")
            value = regular_bytes(path)
            result[path.relative_to(root).as_posix()] = {
                "sha256": hashlib.sha256(value).hexdigest(), "bytes": len(value),
                "mode": stat.S_IMODE(path.stat(follow_symlinks=False).st_mode),
            }
    return dict(sorted(result.items()))


def bind(container: dict[str, Any], destination: str) -> Path:
    mounts = [item for item in container["Mounts"] if item["Destination"] == destination]
    require(len(mounts) == 1 and mounts[0]["Type"] == "bind" and not mounts[0]["RW"],
            "Expected exact read-only source bind")
    return Path(mounts[0]["Source"])


def effective_path(container: dict[str, Any], destination: str) -> Path:
    mounts = [item for item in container["Mounts"] if destination == item["Destination"]
              or destination.startswith(item["Destination"] + "/")]
    require(bool(mounts), "Effective source has no inspectable mount")
    selected = max(mounts, key=lambda item: len(item["Destination"]))
    require(selected["Type"] == "bind" and not selected["RW"], "Unexpected writable effective source mount")
    return Path(selected["Source"]) / PurePosixPath(destination).relative_to(selected["Destination"])


def sources(container: dict[str, Any]) -> dict[str, Any]:
    excluded = {ROOT + "/storage", ROOT + "/vendor", ROOT + "/public/build"}
    excluded.update(name for name in container["HostConfig"].get("Tmpfs", {})
                    if name.startswith(ROOT + "/"))
    files: dict[str, Any] = {}
    auxiliary: dict[str, Any] = {}
    build_only: dict[str, Any] = {}

    def visit(destination: str) -> None:
        if any(destination == name or destination.startswith(name + "/") for name in excluded):
            return
        physical = effective_path(container, destination)
        relative = str(PurePosixPath(destination).relative_to(ROOT))
        if relative == "node_modules":
            build_only[relative] = build_only_link_metadata(physical)
            return
        if physical.is_symlink():
            require(relative == "public/storage" and os.readlink(physical) == ROOT + "/storage/app/public",
                    "Unexpected effective source symlink")
            files[relative] = {"link": os.readlink(physical)}
            return
        no_links(physical)
        if physical.is_dir():
            try:
                names = {entry.name for entry in physical.iterdir()}
            except OSError:
                raise Refusal("Effective source directory traversal failed") from None
            for mount in container["Mounts"]:
                if mount["Destination"].startswith(destination + "/"):
                    names.add(mount["Destination"][len(destination) + 1:].split("/", 1)[0])
            for name in sorted(names):
                visit(destination + "/" + name)
        elif is_auxiliary(physical):
            auxiliary[relative] = metadata_file(physical)
        else:
            value = regular_bytes(physical)
            files[relative] = {"sha256": hashlib.sha256(value).hexdigest(), "bytes": len(value),
                               "mode": stat.S_IMODE(physical.stat().st_mode)}

    visit(ROOT)
    require("public/index.php" in files and "artisan" in files, "Effective application root inventory is incomplete")
    return {"files": dict(sorted(files.items())), "auxiliary_data_metadata_only": dict(sorted(auxiliary.items())),
            "excluded_runtime_mounts": sorted(excluded), "excluded_build_artifacts_metadata_only": build_only}


def capacity(path: Path) -> dict[str, int]:
    info = os.statvfs(path)
    return {"device": path.stat().st_dev, "available_bytes": info.f_bavail * info.f_frsize,
            "available_inodes": info.f_favail}


def main() -> int:
    parser = argparse.ArgumentParser(description=__doc__)
    parser.add_argument("--output", type=Path, required=True, help="New direct child of this system/.cache only")
    args = parser.parse_args()
    os.umask(0o077)
    output = Path(os.path.abspath(args.output))
    cache = SYSTEM / ".cache"
    require(output.parent == cache, "Output must be a direct child of isolated system/.cache")
    no_links(output)
    run(["git", "-C", str(SYSTEM), "check-ignore", "-q", str(output / "inventory.private.json")],
        "Ignored output verification")
    cache.mkdir(mode=0o700, exist_ok=True)
    require(cache.stat().st_uid == os.getuid() and not cache.stat().st_mode & 0o077,
            "Existing .cache must be owned by this user and mode 0700; permissions are not changed automatically")
    lock = os.open(cache / ".unified-inspection.lock", os.O_RDWR | os.O_CREAT | os.O_NOFOLLOW, 0o600)
    try:
        fcntl.flock(lock, fcntl.LOCK_EX | fcntl.LOCK_NB)
        output.mkdir(mode=0o700)
        records: dict[str, Any] = {}
        for service, identifier in PINS.items():
            container = inspect(PROJECT + "-" + service + "-1")
            labels = container["Config"].get("Labels") or {}
            require(container["Id"] == identifier and labels.get("com.docker.compose.project") == PROJECT
                    and labels.get("com.docker.compose.service") == service
                    and container["State"]["Running"] is True, "Target identity/state drift; no adoption performed")
            private_json(output / (service + ".inspect.private.json"), container)
            record: dict[str, Any] = {"container_id": identifier, "runtime_pin": runtime_pin(container)}
            if service != "postgres":
                require(container["Image"] == IMAGE, "Application image drift")
                environment = env_map(container)
                require(environment.get("DB_DATABASE") == DATABASE and environment.get("DB_HOST") == "postgres"
                        and environment.get("DB_URL", "") == "", "Database configuration drift")
                storage = [item for item in container["Mounts"] if item["Destination"] == ROOT + "/storage"]
                require(len(storage) == 1 and storage[0].get("Name") == STORAGE and storage[0]["RW"], "Storage identity drift")
                source_files = sources(container)
                assets = tree(bind(container, ROOT + "/public/build"))
                vendor = tree(bind(container, ROOT + "/vendor"))
                record.update({"sources": source_files, "sources_sha256": digest(source_files), "assets": assets,
                               "assets_sha256": digest(assets), "vendor": vendor, "vendor_sha256": digest(vendor),
                               "environment_sha256": digest(environment)})
                configs = labels.get("com.docker.compose.project.config_files", "").split(",")
                require(bool(configs) and all(configs), "Missing actual Compose file labels")
                record["compose_files"] = []
                for number, filename in enumerate(configs):
                    value = regular_bytes(Path(filename))
                    saved = service + ".compose-" + str(number) + ".private"
                    private_write(output / saved, value)
                    record["compose_files"].append({"path": filename, "sha256": hashlib.sha256(value).hexdigest(), "snapshot": saved})
            records[service] = record
        database = json.loads(run(["docker", "exec", PINS["postgres"], "psql", "-X", "-qAt",
                                   "-v", "ON_ERROR_STOP=1", "-U", DATABASE, "-d", DATABASE, "-c", SQL],
                                  "Read-only database aggregates"))
        managed_counts = json.loads(run(["docker", "exec", PINS["postgres"], "psql", "-X", "-qAt", "-v", "ON_ERROR_STOP=1",
                                         "-U", DATABASE, "-d", DATABASE, "-c", "BEGIN READ ONLY; " + managed_counts_sql() + "; COMMIT;"],
                                        "Read-only managed receipt/stream aggregates"))
        storage_bytes = int(run(["docker", "exec", PINS["app"], "du", "-sb", ROOT + "/storage/app"], "Storage sizing").split()[0])
        consumers = run(["docker", "ps", "-a", "--no-trunc", "--filter", "volume=" + STORAGE,
                         "--format", "{{.ID}} {{.Names}} {{.Status}}"], "Storage consumer inventory").decode().splitlines()
        docker_root = Path(run(["docker", "info", "--format", "{{.DockerRootDir}}"], "Docker root inspection").decode().strip())
        for service, identifier in PINS.items():
            require(runtime_pin(inspect(identifier)) == records[service]["runtime_pin"],
                    "Runtime changed during observation; partial evidence retained privately")
        for service in ("app", "queue", "document-maintenance"):
            container = inspect(PINS[service])
            require(sources(container) == records[service]["sources"], "Effective source/data metadata changed during observation")
            require(tree(bind(container, ROOT + "/public/build")) == records[service]["assets"], "Effective asset bytes changed during observation")
            require(tree(bind(container, ROOT + "/vendor")) == records[service]["vendor"], "Effective vendor bytes changed during observation")
            for item in records[service]["compose_files"]:
                require(hashlib.sha256(regular_bytes(Path(item["path"]))).hexdigest() == item["sha256"], "Actual Compose input changed during observation")
        inventory = {"format": "unified-source-read-only-observation-v1",
                     "observed_utc": datetime.datetime.now(datetime.timezone.utc).isoformat(),
                     "services": records, "database": database, "managed_unresolved_counts": managed_counts, "storage_app_bytes": storage_bytes,
                     "storage_consumers": consumers, "capacity": {"candidate": capacity(SYSTEM), "docker": capacity(docker_root)},
                     "publication_authorized": False, "fenced_checkpoint": False, "paired_backup_restore_proven": False}
        private_json(output / "inventory.private.json", inventory)
        print(json.dumps({"output": str(output), "inventory_sha256": digest(inventory),
                          "publication_authorized": False, "fenced_checkpoint": False}, sort_keys=True))
        return 0
    finally:
        os.close(lock)


if __name__ == "__main__":
    try:
        raise SystemExit(main())
    except Refusal as error:
        print("REFUSED: " + str(error), file=sys.stderr)
        raise SystemExit(1)
    except (OSError, ValueError, KeyError, TypeError):
        print("REFUSED: capture incomplete; raw errors suppressed to protect configuration. Private partial files are not a completed inventory.", file=sys.stderr)
        raise SystemExit(1)
