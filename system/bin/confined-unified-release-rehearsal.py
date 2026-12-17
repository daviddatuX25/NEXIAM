#!/usr/bin/env python3
"""Run a parent-supplied neutral driver against unchanged release-tool bytes.

Requires bubblewrap and a dedicated neutral Docker Unix endpoint. Fixture and
scratch paths have IDENTICAL absolute names in the client sandbox and daemon's
host namespace. Original private files and the live Docker socket are not mounted.
This launcher never prepares or publishes a live release itself.
"""
from __future__ import annotations

import argparse
import fcntl
import hashlib
import json
import os
import shutil
import stat
import subprocess
import sys
import re
import tempfile
from pathlib import Path

HERE = Path(__file__).absolute().parent
CACHE = HERE.parent / ".cache"
PHOTO_RAM_FIXTURE = Path("/dev/shm/nexiam-photo-neutral-fixture")
PHOTO_RAM_VENDOR = CACHE / "unified-source-release-20261101-r2" / "vendor"
TOOL_NAMES = (
    "publish-unified-source-release.py", "inspect-unified-source-release.py",
    "publish-photo-successor.py", "photo-successor-schema.py",
)
BOOTSTRAP = r'''
import hashlib, json, os, re, runpy, subprocess, sys
from pathlib import Path

def require(value, message):
    if not value:
        raise RuntimeError(message)

def command(arguments):
    result = subprocess.run(arguments, stdout=subprocess.PIPE, stderr=subprocess.DEVNULL, check=False, timeout=60)
    require(result.returncode == 0, "Neutral Docker endpoint inspection failed")
    return result.stdout.decode().strip()

root, scratch, targets_path, targets_sha, driver_path, driver_sha, expected_id, expected_name, observer_sha, publisher_sha, photo_sha, schema_sha = sys.argv[1:]
tool_hashes = {
    "inspect-unified-source-release.py": observer_sha,
    "publish-unified-source-release.py": publisher_sha,
    "publish-photo-successor.py": photo_sha,
    "photo-successor-schema.py": schema_sha,
}
root = Path(root)
scratch = Path(scratch)
require(root.is_absolute() and scratch == root / "system/.cache", "Neutral scratch must use its unchanged host absolute path")
require(Path(targets_path).is_relative_to(root) and Path(driver_path).is_relative_to(root), "Neutral inputs escaped fixture root")
require(hashlib.sha256(Path(targets_path).read_bytes()).hexdigest() == targets_sha, "Neutral target fixture drift")
require(hashlib.sha256(Path(driver_path).read_bytes()).hexdigest() == driver_sha, "Neutral driver drift")
observer_path = root / "system/bin/inspect-unified-source-release.py"
publisher_path = root / "system/bin/publish-unified-source-release.py"
require(hashlib.sha256(observer_path.read_bytes()).hexdigest() == observer_sha, "Actual observer bytes changed")
require(hashlib.sha256(publisher_path.read_bytes()).hexdigest() == publisher_sha, "Actual publisher bytes changed")
photo_path = root / "system/bin/publish-photo-successor.py"
schema_path = root / "system/bin/photo-successor-schema.py"
require(hashlib.sha256(photo_path.read_bytes()).hexdigest() == photo_sha, "Actual photo successor bytes changed")
require(hashlib.sha256(schema_path.read_bytes()).hexdigest() == schema_sha, "Actual photo schema helper bytes changed")
require(command(["docker", "info", "--format", "{{.ID}}|{{.Name}}"] ) == expected_id + "|" + expected_name,
        "Endpoint is not the explicitly approved dedicated neutral Docker daemon")
neutral_data_root = command(["docker", "info", "--format", "{{.DockerRootDir}}"])
require(neutral_data_root == "/dev/shm/nexiam-photo-neutral-data",
        "Neutral Docker endpoint is not using the exact private RAM-backed data root")
observer = runpy.run_path(str(observer_path), run_name="neutral_observer")
publisher = runpy.run_path(str(publisher_path), run_name="neutral_publisher")
photo_tool = runpy.run_path(str(photo_path), run_name="neutral_photo_successor")
photo_schema = runpy.run_path(str(schema_path), run_name="neutral_photo_schema")
pg = publisher["main"].__globals__
og = pg["OBS"]["main"].__globals__
require(pg["SYSTEM"] == root / "system" and og["SYSTEM"] == root / "system", "Tool source/cache paths are not the real host fixture paths")
original_ids = set(og["PINS"].values()) | {og["KIT_ID"]}
visible = set(command(["docker", "ps", "-aq", "--no-trunc"]).split())
require(not original_ids.intersection(visible), "Live identities are visible through the purported neutral endpoint")
fixture = json.loads(Path(targets_path).read_bytes())
require(fixture["project"].startswith("nexiam-neutral-"), "Neutral project prefix required")
require(fixture["storage"].startswith(fixture["project"] + "_"), "Neutral storage prefix required")
require(fixture["database"].startswith("neutral_"), "Neutral database prefix required")
require(set(fixture["pins"]) == {"app", "queue", "document-maintenance", "postgres"}, "Complete neutral pin set required")
require(all(re.fullmatch("[0-9a-f]{64}", value) and value not in original_ids for value in fixture["pins"].values()), "Invalid/real target pin")
require(re.fullmatch("[0-9a-f]{64}", fixture["kit_id"]) and fixture["kit_id"] not in original_ids, "Neutral Kit-reader pin required")
for key in ("original", "email", "deployment_env", "journal"):
    value = Path(fixture[key])
    require(value.is_absolute() and root in value.parents and ".." not in value.parts,
            "Authority path must use its actual absolute path below the neutral fixture root")
for globals_map in (pg, og, observer["main"].__globals__):
    globals_map.update(PROJECT=fixture["project"], STORAGE=fixture["storage"], DATABASE=fixture["database"],
                       PINS=dict(fixture["pins"]), IMAGE=fixture["image"], KIT_ID=fixture["kit_id"])
pg.update(ORIGINAL=Path(fixture["original"]), PRIVATE=Path(fixture["original"]) / "storage/app/private",
          EMAIL=Path(fixture["email"]), DEPLOYMENT_ENV=Path(fixture["deployment_env"]),
          JOURNAL=Path(fixture["journal"]), JOURNAL_SHA=fixture["journal_sha256"])
require(not Path("/home/user/Projects/NEXIAM").exists(), "Original checkout unexpectedly visible inside confinement")
runpy.run_path(driver_path, run_name="__main__", init_globals={"PUBLISHER": pg, "COLLECTOR": og,
                                                            "PHOTO_TOOL": photo_tool,
                                                            "PHOTO_SCHEMA": photo_schema,
                                                            "TOOL_HASHES": tool_hashes,
                                                            "NEUTRAL_ROOT": root, "NEUTRAL_SCRATCH": scratch,
                                                            "NEUTRAL_DAEMON_ID": expected_id,
                                                            "NEUTRAL_DAEMON_NAME": expected_name,
                                                            "PRODUCTION_TARGET_IDS": sorted(original_ids),
                                                            "NEUTRAL_DRIVER_SHA256": driver_sha,
                                                            "NEUTRAL_DAEMON_DATA_ROOT": neutral_data_root})
'''


def require(value: bool, message: str) -> None:
    if not value:
        raise RuntimeError(message)


def no_links(path: Path) -> None:
    for part in (path, *path.parents):
        require(not part.is_symlink(), "Symlinked harness input/output path refused")


def filesystem_type(path: Path) -> str:
    candidates = []
    for line in Path("/proc/mounts").read_text().splitlines():
        fields = line.split()
        if len(fields) >= 3:
            mountpoint = Path(fields[1].replace("\\040", " "))
            if path == mountpoint or mountpoint in path.parents:
                candidates.append((len(mountpoint.parts), fields[2]))
    require(bool(candidates), "Fixture filesystem type could not be established")
    return max(candidates)[1]

def file_sha(path: Path) -> str:
    no_links(path)
    require(path.is_file(), "Required regular neutral fixture/source file is absent")
    return hashlib.sha256(path.read_bytes()).hexdigest()


def main() -> int:
    parser = argparse.ArgumentParser(description=__doc__)
    parser.add_argument("--fixture-root", type=Path, required=True)
    parser.add_argument("--targets", type=Path, required=True)
    parser.add_argument("--targets-sha256", required=True)
    parser.add_argument("--driver", type=Path, required=True)
    parser.add_argument("--driver-sha256", required=True)
    parser.add_argument("--scratch", type=Path, required=True)
    parser.add_argument("--docker-socket", type=Path, required=True)
    parser.add_argument("--neutral-daemon-id", required=True)
    parser.add_argument("--neutral-daemon-name", required=True)
    parser.add_argument("--photo-neutral-ram", action="store_true")
    args = parser.parse_args()
    os.umask(0o077)
    fixture = Path(os.path.abspath(args.fixture_root))
    scratch = Path(os.path.abspath(args.scratch))
    socket = Path(os.path.abspath(args.docker_socket))
    require(scratch == fixture / "system/.cache" and CACHE in socket.parents,
            "Scratch must be the fixture's real system/.cache and the socket must remain outside its tree")
    require(fixture not in socket.parents,
            "Keep the dedicated daemon socket outside the read-only fixture tree")
    require(stat.S_IMODE(CACHE.stat().st_mode) == 0o700 and CACHE.stat().st_uid == os.getuid(),
            "Isolated source cache must be operator-owned mode 0700")
    shared_vendor = None
    neutral_data_path = None
    if args.photo_neutral_ram:
        require(fixture == PHOTO_RAM_FIXTURE and filesystem_type(fixture) == "tmpfs",
                "Photo rehearsal fixture must be the explicit private tmpfs root")
        require(fixture.is_dir() and fixture.stat().st_uid == os.getuid() and
                stat.S_IMODE(fixture.stat().st_mode) == 0o700,
                "Photo RAM fixture must be operator-owned mode 0700")
        docker_root_result = subprocess.run(
            ["docker", "--host", "unix://" + str(socket), "info", "--format", "{{.DockerRootDir}}"],
            stdout=subprocess.PIPE, stderr=subprocess.DEVNULL, check=False, timeout=60,
        )
        require(docker_root_result.returncode == 0,
                "Dedicated neutral DockerRootDir identity inspection failed")
        neutral_data_path = Path(docker_root_result.stdout.decode("utf-8", "strict").strip())
        require(neutral_data_path == Path("/dev/shm/nexiam-photo-neutral-data") and
                filesystem_type(neutral_data_path) == "tmpfs",
                "Dedicated daemon DockerRootDir is not the exact private RAM-backed tmpfs")
        no_links(neutral_data_path)
        data_info = neutral_data_path.stat(follow_symlinks=False)
        require(stat.S_ISDIR(data_info.st_mode) and data_info.st_uid == os.getuid() and
                stat.S_IMODE(data_info.st_mode) & 0o077 == 0,
                "Neutral Docker data root must be operator-owned and inaccessible to other users")
        shared_vendor = PHOTO_RAM_VENDOR
        no_links(shared_vendor)
        require(shared_vendor.is_dir() and shared_vendor.stat().st_uid == os.getuid(),
                "Immutable R2 vendor reference is unavailable or not operator-owned")
        r2_plan_path = fixture / "system/.cache/unified-source-release-20261101-r2/plan.private.json"
        no_links(r2_plan_path)
        r2_plan = json.loads(r2_plan_path.read_bytes())
        vendor_pin = r2_plan.get("artifact_pins", {}).get(str(shared_vendor))
        require(isinstance(vendor_pin, str) and re.fullmatch(r"[0-9a-f]{64}", vendor_pin) is not None,
                "Neutral R2 plan lacks the exact immutable shared-vendor artifact pin")
    else:
        require(CACHE in fixture.parents,
                "Non-RAM neutral fixtures must remain direct descendants of the isolated ignored cache")
    mounted_paths = [fixture, scratch, socket]
    if shared_vendor is not None:
        mounted_paths.append(shared_vendor)
    if neutral_data_path is not None:
        mounted_paths.append(neutral_data_path)
    for path in mounted_paths:
        no_links(path)
    require(fixture.is_dir() and (fixture / ".git").is_dir() and not (fixture / ".git").is_symlink(),
            "Neutral fixture must be a standalone repository, not a linked worktree")
    socket_info = socket.stat(follow_symlinks=False)
    require(stat.S_ISSOCK(socket_info.st_mode) and socket_info.st_uid == os.getuid()
            and stat.S_IMODE(socket_info.st_mode) == 0o600,
            "Dedicated neutral Unix socket must be operator-owned and mode 0600")
    daemon_prefix = "nexiam-neutral-photo-" if args.photo_neutral_ram else "nexiam-neutral-"
    require(args.neutral_daemon_name.startswith(daemon_prefix) and bool(args.neutral_daemon_id),
            "Explicit dedicated neutral daemon ID/name required")
    bubblewrap = shutil.which("bwrap")
    require(bubblewrap is not None, "Missing prerequisite: bubblewrap is required for host-filesystem confinement")
    paths = []
    for path, expected in ((args.targets, args.targets_sha256), (args.driver, args.driver_sha256)):
        absolute = Path(os.path.abspath(path))
        require(fixture in absolute.parents, "Neutral target/driver must be real files below fixture-root")
        require(file_sha(absolute) == expected, "Approved neutral input digest mismatch")
        paths.append(str(absolute))
    tool_hashes = {}
    for name in TOOL_NAMES:
        expected = file_sha(HERE / name)
        require(file_sha(fixture / "system/bin" / name) == expected,
                "Neutral fixture must contain byte-identical actual reviewed tooling; no path/recipe rewriting")
        tool_hashes[name] = expected
    scratch.mkdir(mode=0o700, exist_ok=True)
    require(scratch.stat().st_uid == os.getuid() and stat.S_IMODE(scratch.stat().st_mode) == 0o700,
            "Fixture scratch must be operator-owned mode 0700")
    lock = os.open(scratch / ".harness.lock", os.O_CREAT | os.O_RDWR | os.O_NOFOLLOW, 0o600)
    try:
        fcntl.flock(lock, fcntl.LOCK_EX | fcntl.LOCK_NB)
        command = [bubblewrap, "--die-with-parent", "--new-session", "--unshare-all", "--clearenv"]
        for directory in ("/usr", "/bin", "/lib", "/lib64"):
            if Path(directory).exists():
                command += ["--ro-bind", directory, directory]
        command += ["--proc", "/proc", "--tmpfs", "/tmp"]
        if args.photo_neutral_ram:
            command += ["--dev", "/dev", "--tmpfs", "/dev/shm"]
            parents = set(fixture.parents) | set(socket.parents)
            if shared_vendor is not None:
                parents.update(shared_vendor.parents)
            if neutral_data_path is not None:
                parents.update(neutral_data_path.parents)
            for parent in sorted(
                (path for path in parents if path not in {Path("/"), Path("/dev"), Path("/dev/shm")}),
                key=lambda path: len(path.parts),
            ):
                command += ["--dir", str(parent)]
            command += ["--dir", str(fixture), "--dir", str(neutral_data_path), "--dir", str(shared_vendor)]
            command += [
                "--ro-bind", str(fixture), str(fixture),
                "--bind", str(scratch), str(scratch),
                "--bind", str(socket), str(socket),
                "--ro-bind", str(shared_vendor), str(shared_vendor),
                "--ro-bind", str(neutral_data_path), str(neutral_data_path),
            ]
        else:
            command += ["--dev", "/dev"]
            parents = set(fixture.parents) | set(socket.parents)
            for parent in sorted(
                (path for path in parents if path != Path("/")),
                key=lambda path: len(path.parts),
            ):
                command += ["--dir", str(parent)]
            command += ["--ro-bind", str(fixture), str(fixture), "--bind", str(scratch), str(scratch),
                        "--bind", str(socket), str(socket)]
        for key, value in {"PATH": "/usr/local/bin:/usr/bin:/bin", "HOME": "/tmp", "LANG": "C.UTF-8",
                           "DOCKER_CONFIG": "/tmp/docker-config", "DOCKER_HOST": "unix://" + str(socket),
                           "PYTHONDONTWRITEBYTECODE": "1", "GIT_CONFIG_NOSYSTEM": "1", "GIT_CONFIG_GLOBAL": "/dev/null"}.items():
            command += ["--setenv", key, value]
        command += ["--chdir", str(fixture), "python3", "-B", "-c", BOOTSTRAP, str(fixture), str(scratch),
                    paths[0], args.targets_sha256, paths[1], args.driver_sha256,
                    args.neutral_daemon_id, args.neutral_daemon_name,
                    tool_hashes["inspect-unified-source-release.py"], tool_hashes["publish-unified-source-release.py"],
                    tool_hashes["publish-photo-successor.py"], tool_hashes["photo-successor-schema.py"]]
        fd, name = tempfile.mkstemp(prefix="harness.", suffix=".private.log", dir=scratch)
        log = Path(name)
        with os.fdopen(fd, "wb") as stream:
            result = subprocess.run(command, stdout=stream, stderr=stream, check=False)
            stream.flush()
            os.fsync(stream.fileno())
        print(json.dumps({"exit_code": result.returncode, "private_log": str(log), "confinement_requested": True,
                          "path_mapping": "identical-client-and-daemon-host-absolute-paths",
                          "status": "completed" if result.returncode == 0 else "held"}, sort_keys=True))
        return result.returncode
    finally:
        os.close(lock)


if __name__ == "__main__":
    try:
        raise SystemExit(main())
    except (OSError, ValueError, KeyError, RuntimeError):
        print("REFUSED: neutral confinement prerequisites failed; no live release operation was requested.", file=sys.stderr)
        raise SystemExit(1)
