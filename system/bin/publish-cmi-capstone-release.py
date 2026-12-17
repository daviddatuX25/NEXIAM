#!/usr/bin/env python3
"""Publish the exact CMI capstone source/schema/defaults packet under a reviewed writer fence."""
from __future__ import annotations

import argparse
import base64
import contextlib
import fcntl
import hashlib
import ipaddress
import json
import os
from pathlib import Path
import re
import shutil
import signal
import shlex
import stat
import tempfile
import subprocess
import sys
import time
import urllib.request

SOURCE_COMMIT = "28e6dfbcfafdc723e0f5309d2b5aff20f6c7f3fa"
PACKET_DIGEST = "2b02fac6fdb179411b51992f095f6d0a4a026047c072a350f4db45ad8cc54ec7"
MANIFEST = "444e772ce91b57df9d231367ad9b09dbdea4e6c52babff27774cc773509497d6"
MIGRATION = "2026_11_06_120000_add_classification_metadata_to_education_catalog_entries"
SERVICES = ("app", "document-maintenance", "queue")
CODE_DIRS = ("app", "config", "routes", "resources/js", "resources/css", "resources/views", "database/migrations", "database/seeders", "database/factories", "database/data")
CODE_FILES = ("bootstrap/app.php", "bootstrap/providers.php")
GUARD_DIRS = CODE_DIRS
GUARD_FILES = (*CODE_FILES, "composer.lock", "vendor/composer/installed.json", "vendor/composer/autoload_psr4.php", "database/cmi-draft-demonstration-package.json")
FLOOR = 2 * 1024**3
INODES = 10000
ROOT = Path()
PROJECT = ""
MODE = ""
INPUTS = {}
JOURNAL = Path()
COMMON = Path()
WINDOW_KEY = "cmi_education_alignment_closure_20261107"


def fail(code: str) -> None:
    raise RuntimeError(code)


def run(args: list[str], *, input_bytes: bytes | None = None) -> bytes:
    result = subprocess.run(args, input=input_bytes, capture_output=True, timeout=240)
    if result.returncode:
        # Compose/inspect stderr can contain interpolated credentials. Never echo it.
        fail("command_failed:" + Path(args[0]).name + ":" + str(result.returncode))
    return result.stdout


def load(path: Path) -> dict:
    return json.loads(path.read_text())


def digest(value: object) -> str:
    return hashlib.sha256(json.dumps(value, sort_keys=True, separators=(",", ":")).encode()).hexdigest()


def file_sha(path: Path) -> str:
    with path.open("rb") as source:
        return hashlib.file_digest(source, "sha256").hexdigest()


def save(path: Path, value: object) -> None:
    descriptor, filename = tempfile.mkstemp(prefix=path.name + ".", suffix=".new", dir=path.parent)
    temporary = Path(filename)
    try:
        with os.fdopen(descriptor, "w") as output:
            json.dump(value, output, sort_keys=True, indent=2)
            output.write("\n")
            output.flush()
            os.fsync(output.fileno())
        os.replace(temporary, path)
        directory_fd = os.open(path.parent, os.O_RDONLY | os.O_DIRECTORY)
        try:
            os.fsync(directory_fd)
        finally:
            os.close(directory_fd)
    finally:
        temporary.unlink(missing_ok=True)


def reserve(path: Path, additional: int = 0) -> dict:
    info = os.statvfs(path)
    available = info.f_bavail * info.f_frsize
    if available - additional < FLOOR or info.f_favail < INODES:
        fail("capacity_reserve_not_met")
    return {"available_bytes": available, "free_inodes": info.f_favail, "floor_bytes": FLOOR}


def effective_path(value: dict, relative: str) -> Path:
    target = "/var/www/html/" + relative
    matches = [mount for mount in value["Mounts"] if target == mount["Destination"] or target.startswith(mount["Destination"] + "/")]
    if not matches:
        fail("unresolved_code_mount:" + relative)
    mount = max(matches, key=lambda item: len(item["Destination"]))
    return Path(mount["Source"]) / target[len(mount["Destination"]):].lstrip("/")


def tree_rows(directory: Path) -> list[dict]:
    rows = []
    for path in sorted(directory.rglob("*")):
        if path.is_symlink():
            fail("unexpected_source_symlink")
        if path.is_file():
            rows.append({"path": str(path.relative_to(directory)), "sha256": file_sha(path), "bytes": path.stat().st_size})
    return rows


def compose_literals(value: object) -> object:
    """Encode raw generated overrides; resolved Compose output is already safe."""
    if isinstance(value, str):
        return value.replace("$", "$$")
    if isinstance(value, list):
        return [compose_literals(item) for item in value]
    if isinstance(value, dict):
        return {key: compose_literals(item) for key, item in value.items()}
    return value


def compose_runtime_values(value: object) -> object:
    """Compose config serializes literal dollars as $$ for safe reuse."""
    if isinstance(value, str):
        return value.replace("$$", "$")
    if isinstance(value, list):
        return [compose_runtime_values(item) for item in value]
    if isinstance(value, dict):
        return {key: compose_runtime_values(item) for key, item in value.items()}
    return value


def asset_entries(value: dict) -> list[tuple[str, Path]]:
    root = effective_path(value, "public/build")
    backing = next((Path(mount["Source"]) for mount in value["Mounts"] if mount["Destination"] == "/opt/nexiam-photo-build"), None)
    entries = []

    def material(path: Path) -> Path:
        seen = set()
        while path.is_symlink():
            if str(path) in seen or backing is None:
                fail("asset_link_cycle_or_missing_backing")
            seen.add(str(path))
            link = os.readlink(path)
            prefix = "/opt/nexiam-photo-build/"
            if not link.startswith(prefix) or ".." in Path(link).parts:
                fail("asset_link_outside_declared_backing")
            path = backing / link[len(prefix):]
        if backing is not None and path != root and not path.is_relative_to(root):
            if not path.resolve().is_relative_to(backing.resolve()):
                fail("asset_link_backing_escape")
        return path

    def walk(directory: Path, prefix: str, ancestors: set[str]) -> None:
        resolved = material(directory)
        identity = str(resolved.resolve())
        if identity in ancestors:
            fail("asset_directory_cycle")
        for child in sorted(resolved.iterdir()):
            relative = prefix + child.name
            source = material(child)
            if source.is_dir():
                walk(source, relative + "/", ancestors | {identity})
            elif source.is_file():
                entries.append((relative, source))
            else:
                fail("asset_not_regular")

    walk(root, "", set())
    return entries


def asset_rows(value: dict) -> list[dict]:
    return [{"path": name, "sha256": file_sha(path), "bytes": path.stat().st_size} for name, path in asset_entries(value)]


def network_pins(names) -> dict:
    result = {}
    for name in sorted(names):
        values = json.loads(run(["docker", "network", "inspect", name]))
        if len(values) != 1:
            fail("ambiguous_network_name")
        value = values[0]
        policy = {key: value.get(key) for key in ("Id", "Name", "Driver", "Scope", "Internal", "Attachable", "EnableIPv6", "IPAM", "Options", "Labels")}
        result[name] = {"id": value["Id"], "policy_sha256": digest(policy)}
    return result


def php_probe(service: str, expression: str) -> bytes:
    # PsySH/Tinker probes leak adopted GPG subprocesses under the existing
    # non-reaping PHP PID1; bootstrap directly without a terminal shell.
    bootstrap = 'require "vendor/autoload.php";$app=require "bootstrap/app.php";$app->make(Illuminate\\Contracts\\Console\\Kernel::class)->bootstrap();'
    return run(["docker", "exec", "-i", f"{PROJECT}-{service}-1", "php"], input_bytes=("<?php " + bootstrap + expression).encode())


def effective_config(service: str, *, enable_intake: bool = False) -> dict:
    override = 'config(["education_catalogs.intake_enabled"=>true]);' if enable_intake else ""
    php = override + 'echo json_encode(["hash"=>hash("sha256",json_encode(config()->all(),JSON_THROW_ON_ERROR)),"gateway"=>config("xiam.ai.gateway"),"mode"=>config("xiam.mode"),"enabled"=>config("xiam.enabled"),"cached"=>is_file(app()->getCachedConfigPath()),"intake"=>config("education_catalogs.intake_enabled"),"down"=>app()->isDownForMaintenance()]);'
    output = php_probe(service, php).decode()
    try:
        return json.loads(output)
    except ValueError:
        fail("invalid_effective_config_probe")


def protected_project() -> dict:
    ids = run(["docker", "ps", "-aq"]).decode().split()
    result = {}
    values = json.loads(run(["docker", "inspect", *ids])) if ids else []
    for value in values:
        labels = value["Config"].get("Labels") or {}
        if value["Name"] in {f"/{PROJECT}-{service}-1" for service in SERVICES}:
            continue
        result[value["Name"]] = {"id": value["Id"], "running": value["State"]["Running"], "started_at": value["State"]["StartedAt"], "configuration": digest(normal(value))}
    return result


def check_protected(plan: dict) -> None:
    current = protected_project()
    if any(current.get(name) != row for name, row in plan["protected"].items()):
        fail("protected_non_target_changed")


def compose(base: Path, override: Path | None, workdir: str, service: str, action: list[str]) -> bytes:
    args = ["docker", "compose", "--project-directory", workdir, "-p", PROJECT, "--profile", "*", "-f", str(base)]
    if override is not None:
        args += ["-f", str(override)]
    return run(args + action)


def assert_recipe_matches(value: dict, rendered: dict, service: str) -> None:
    definition = rendered["services"][service]
    image = json.loads(run(["docker", "image", "inspect", definition["image"]]))[0]
    if image["Id"] != value["Image"]:
        fail("base_image_drift:" + service)
    image_env = dict(entry.split("=", 1) for entry in image["Config"].get("Env") or [])
    runtime_definition = compose_runtime_values(definition)
    image_env.update({key: str(entry) for key, entry in runtime_definition.get("environment", {}).items() if entry is not None})
    if image_env != dict(entry.split("=", 1) for entry in value["Config"]["Env"]):
        fail("base_environment_drift:" + service)
    for field, actual in (("command", "Cmd"), ("entrypoint", "Entrypoint")):
        expected = runtime_definition.get(field, image["Config"].get(actual))
        if expected != value["Config"].get(actual):
            fail("base_process_drift:" + service)
    expected_mounts = []
    for mount in definition.get("volumes", []):
        source = mount["source"]
        if mount["type"] == "volume":
            source = rendered["volumes"][source].get("name", source)
        expected_mounts.append((mount["type"], source, mount["target"], not mount.get("read_only", False)))
    actual_mounts = [(mount["Type"], mount.get("Name") if mount["Type"] == "volume" else mount["Source"], mount["Destination"], mount["RW"]) for mount in value["Mounts"] if mount["Type"] != "tmpfs"]
    if sorted(expected_mounts) != sorted(actual_mounts):
        fail("base_mount_drift:" + service)
    policy = (("user", value["Config"]["User"]), ("working_dir", value["Config"]["WorkingDir"]), ("read_only", value["HostConfig"]["ReadonlyRootfs"]), ("restart", value["HostConfig"]["RestartPolicy"]["Name"]))
    for field, actual in policy:
        if definition.get(field) != actual:
            fail("base_policy_drift:" + service + ":" + field)
    if sorted(definition.get("cap_drop", [])) != sorted(value["HostConfig"].get("CapDrop") or []):
        fail("base_capabilities_drift")
    if value["HostConfig"]["Privileged"] or value["HostConfig"]["PortBindings"]:
        fail("unexpected_privilege_or_published_ports")


def predecessor_source_check(plan: dict) -> None:
    for service, expected in plan["services"].items():
        if source_guard({"Mounts": expected["original_mounts"]}) != plan["source_guards"][service]:
            fail("predecessor_source_drift:" + service)
    for service, expected in plan["services"].items():
        if asset_rows({"Mounts": expected["original_mounts"]}) != plan["old_assets_by_service"][service]:
            fail("predecessor_asset_drift:" + service)


def known_targets(plan: dict, state: dict, state_path: Path) -> None:
    """Never stop another publisher's replacement merely because names match."""
    for service, expected in plan["services"].items():
        result = subprocess.run(["docker", "inspect", f"{PROJECT}-{service}-1"], capture_output=True)
        if result.returncode:
            if service in state.get("pending_creates", {}):
                continue
            fail("target_missing_without_create_intent:" + service)
        value = json.loads(result.stdout)[0]
        fingerprint = digest(normal(value))
        created = state.get("created", {}).get(service)
        if value["Id"] == expected["id"] and fingerprint == expected["baseline_runtime"]:
            continue
        if created and value["Id"] == created["id"]:
            generation = created["generation"]
            if fingerprint == expected["candidate_runtime" if generation == "candidate" else "rollback_runtime"]:
                continue
            if not value["State"]["Running"]:
                continue
        pending = state.get("pending_creates", {}).get(service)
        if pending and value["Config"]["Labels"].get("nexiam.cmi.release") == state_path.parent.name:
            generation = pending["generation"]
            if fingerprint == expected["candidate_runtime" if generation == "candidate" else "rollback_runtime"]:
                state.setdefault("created", {})[service] = {"id": value["Id"], "generation": generation}
                save(state_path, state)
                continue
        fail("unknown_target_generation:" + service)


def running_target() -> str | None:
    for service in SERVICES:
        result = subprocess.run(["docker", "inspect", f"{PROJECT}-{service}-1"], capture_output=True)
        if result.returncode == 0 and json.loads(result.stdout)[0]["State"]["Running"]:
            return service
    return None


def reserved_jobs() -> int:
    php = '$c=config("queue.default");$d=config("queue.connections.".$c.".driver");if($d==="sync"){echo "0";}elseif($d==="database"){$n=config("queue.connections.".$c.".connection");$t=config("queue.connections.".$c.".table","jobs");echo Illuminate\\Support\\Facades\\DB::connection($n)->table($t)->whereNotNull("reserved_at")->count();}else{throw new RuntimeException("unsupported_queue_driver");}'
    service = running_target()
    if service is None:
        fail("reservation_probe_requires_running_known_target")
    output = php_probe(service, php).decode().strip()
    if not output.isdecimal():
        fail("invalid_queue_reservation_probe")
    return int(output)


def drain_queue(timeout: int) -> None:
    deadline = time.monotonic() + timeout
    while reserved_jobs():
        if time.monotonic() >= deadline:
            fail("queue_not_quiescent_no_force_kill")
        time.sleep(0.5)


def stop_service(plan: dict, service: str, *, allow_missing: bool = False) -> None:
    result = subprocess.run(["docker", "inspect", f"{PROJECT}-{service}-1"], capture_output=True)
    if result.returncode:
        if allow_missing:
            return
        fail("stop_target_missing_without_owned_intent")
    before = json.loads(result.stdout)[0]
    if not before["State"]["Running"]:
        if before["State"]["ExitCode"] == 137 or before["State"].get("OOMKilled"):
            fail("previous_stop_uncertain:" + service)
        return
    if service == "queue":
        drain_queue(plan["services"][service]["stop_timeout"])
    service_action(plan, service, "rollback", ["stop", "--timeout", str(plan["services"][service]["stop_timeout"]), service])
    value = inspect(service)
    if value["State"]["Running"] or value["State"]["ExitCode"] == 137 or value["State"].get("OOMKilled"):
        fail("service_stop_not_graceful:" + service)


def secure_json(path: Path) -> dict:
    info = path.lstat()
    if not stat.S_ISREG(info.st_mode) or info.st_uid != os.getuid() or info.st_mode & 0o077:
        fail("private_owner_only_regular_json_required")
    return load(path)


def normal(value: dict) -> dict:
    config = dict(value["Config"])
    config.pop("Hostname", None)
    config.pop("Image", None)
    config["Env"] = sorted(config.get("Env") or [])
    config["Labels"] = {key: item for key, item in (config.get("Labels") or {}).items()
                        if not key.startswith(("com.docker.compose.", "nexiam.xiam.", "nexiam.cmi."))}
    host = dict(value["HostConfig"])
    host.pop("Binds", None)
    host.pop("Mounts", None)
    host["OomKillDisable"] = bool(host.get("OomKillDisable"))
    for field in ("Dns", "DnsOptions", "DnsSearch"):
        host[field] = list(host.get(field) or [])
    mounts = sorted(({key: mount.get(key, "") for key in ("Type", "Name", "Source", "Destination", "Mode", "RW", "Propagation")} for mount in value["Mounts"]), key=lambda item: item["Destination"])
    for mount in mounts:
        extras = sorted(set(mount["Mode"].split(",")) - {"", "ro", "rw"})
        mount["Mode"] = ",".join(["rw" if mount["RW"] else "ro", *extras])
    networks = {}
    for name, network in value["NetworkSettings"]["Networks"].items():
        aliases = [alias for alias in (network.get("Aliases") or []) if alias not in (value["Id"], value["Id"][:12], value["Config"]["Hostname"])]
        ipam = network.get("IPAMConfig") or {}
        networks[name] = {"ip": network["IPAddress"] or ipam.get("IPv4Address", ""), "ipv6": network.get("GlobalIPv6Address") or ipam.get("IPv6Address", ""), "aliases": sorted(aliases)}
    return {"image": value["Image"], "config": config, "host": host, "mounts": mounts, "networks": networks}


def inspect(service: str) -> dict:
    value = json.loads(run(["docker", "inspect", f"{PROJECT}-{service}-1"]))[0]
    if value["Config"]["Labels"].get("com.docker.compose.project") != PROJECT:
        fail("wrong_target_project")
    return value


def source_guard(value: dict) -> str:
    result = {}
    for relative in GUARD_DIRS:
        source = effective_path(value, relative)
        result[relative] = tree_rows(source) if source.is_dir() else None
        prefix = "/var/www/html/" + relative + "/"
        for mount in value["Mounts"]:
            if mount["Destination"].startswith(prefix):
                child = Path(mount["Source"])
                result["mount:" + mount["Destination"]] = tree_rows(child) if child.is_dir() else file_sha(child)
    for relative in GUARD_FILES:
        result[relative] = file_sha(effective_path(value, relative))
    return digest(result)


def code_target(target: str) -> bool:
    return any(target == "/var/www/html/" + root or target.startswith("/var/www/html/" + root + "/") for root in CODE_DIRS) or target in {"/var/www/html/" + name for name in CODE_FILES}


def expected_runtime(value: dict, overlays: dict, replace_code: bool = True, *, enable_intake: bool = False) -> str:
    candidate = normal(value)
    if enable_intake:
        environment = dict(item.split("=", 1) for item in candidate["config"]["Env"])
        if environment.get("EDUCATION_CATALOG_INTAKE_ENABLED") != "false":
            fail("explicit_false_intake_predecessor_required")
        environment["EDUCATION_CATALOG_INTAKE_ENABLED"] = "true"
        candidate["config"]["Env"] = sorted(key + "=" + item for key, item in environment.items())
    mounts = {mount["Destination"]: mount for mount in candidate["mounts"] if not (replace_code and code_target(mount["Destination"])) and mount["Destination"] not in overlays}
    for target, source in overlays.items():
        mounts[target] = {"Type": "bind", "Name": "", "Source": source, "Destination": target, "Mode": "ro", "RW": False, "Propagation": "rprivate"}
    candidate["mounts"] = sorted(mounts.values(), key=lambda item: item["Destination"])
    return digest(candidate)


@contextlib.contextmanager
def locks():
    descriptors = []
    try:
        for path in (COMMON, ROOT / ".cmi-capstone-publisher.lock"):
            descriptor = os.open(path, os.O_RDWR | os.O_CREAT | os.O_NOFOLLOW, 0o600)
            descriptors.append(descriptor)
            info = os.fstat(descriptor)
            if not stat.S_ISREG(info.st_mode) or info.st_uid != os.getuid():
                fail("invalid_lock_owner")
            fcntl.flock(descriptor, fcntl.LOCK_EX | fcntl.LOCK_NB)
        yield
    finally:
        for descriptor in reversed(descriptors):
            os.close(descriptor)


def hold(activating: bool = False, plan_sha: str | None = None) -> str:
    info = JOURNAL.lstat()
    if not stat.S_ISREG(info.st_mode) or info.st_uid != os.getuid() or info.st_mode & 0o002:
        fail("shared_coordination_owner_or_permissions_changed")
    record = load(JOURNAL).get(WINDOW_KEY, {})
    if record.get("acknowledgment_received") is not True or record.get("feature_commit") != SOURCE_COMMIT or record.get("packet_sha256") != PACKET_DIGEST:
        fail("exact_founder_packet_authority_missing")
    if record.get("state") not in ("preparing-cmi-capstone-window", "reviewed-cmi-capstone-publication-window", "cmi-capstone-publication-in-progress"):
        fail("publication_window_not_open")
    if activating and (record.get("state") not in ("reviewed-cmi-capstone-publication-window", "cmi-capstone-publication-in-progress") or record.get("reviewed_plan_sha256") != plan_sha or record.get("all_writer_exclusion_acknowledged") is not True):
        fail("exact_reviewed_all_writer_window_required")
    if activating and MODE == "production":
        required = ("producer_owner_acknowledged", "custody_owner_acknowledged", "tam_collection_paused", "paired_live_recovery_reviewed", "maintenance_marker_drain_acknowledged")
        if any(record.get(key) is not True for key in required) or record.get("paired_recovery_plan_sha256") != plan_sha:
            fail("current_producer_custody_tam_and_paired_recovery_acks_required")
        receipt_path = Path(record.get("paired_recovery_receipt", ""))
        if not receipt_path.is_file() or file_sha(receipt_path) != record.get("paired_recovery_receipt_sha256"):
            fail("reviewed_live_recovery_receipt_required")
    return digest({key: record.get(key) for key in ("feature_commit", "packet_sha256", "acknowledgment_received", "acknowledgment_source", "requested_exclusion", "window_id")})


def configure(path: Path, expected: str) -> None:
    global ROOT, PROJECT, MODE, INPUTS, JOURNAL, COMMON, WINDOW_KEY
    INPUTS = secure_json(path)
    if file_sha(path) != expected or INPUTS.get("format") != "cmi-capstone-publication-input-v1":
        fail("sealed_input_required")
    ROOT = Path(INPUTS["root"]).resolve()
    PROJECT = INPUTS["project"]
    MODE = INPUTS["mode"]
    phase = INPUTS.get("phase")
    if phase != "intake":
        fail("exact_education_closure_phase_required")
    WINDOW_KEY = "cmi_education_alignment_" + phase + "_closure_20261107"
    if not ROOT.is_dir() or ROOT.stat().st_uid != os.getuid() or ROOT.stat().st_mode & 0o077:
        fail("owned_private_operator_root_required")
    if MODE == "production":
        if PROJECT != "nexiam-document-demo":
            fail("production_project_fixed")
        JOURNAL = Path("/home/user/Projects/NEXIAM/system/.cache/publication-coordination-01a1813a.json")
        COMMON = Path("/home/user/Projects/NEXIAM/system/storage/app/private/icat-email-release-20261031-a6f19c/.activation-guard.lock")
    elif MODE == "rehearsal" and re.fullmatch(r"nexiam-cmi-capstone-rehearsal-[a-f0-9]{8}", PROJECT):
        JOURNAL = ROOT / "rehearsal-coordination.private.json"
        COMMON = ROOT / ".rehearsal-common.lock"
    else:
        fail("exact_production_or_isolated_rehearsal_mode_required")
    authority = secure_json(Path(INPUTS["authority"]))
    if authority.get("packet_sha256") != PACKET_DIGEST or authority.get("selected") != "Execute approved education closure" or authority.get("phase") != phase or authority.get("waived_safety_checks") is not False:
        fail("founder_authority_receipt_mismatch")
    packet = secure_json(Path(INPUTS["packet"]))
    claimed = packet.pop("packet_sha256", None)
    if claimed != PACKET_DIGEST or digest(packet) != PACKET_DIGEST or packet.get("phase") != phase or packet["source"]["commit"] != SOURCE_COMMIT or packet["assets"]["manifest_sha256"] != MANIFEST:
        fail("approved_packet_changed")
    data = packet["bounded_data"]
    intake_flag = "enable reviewed exact 14 SHS + 550 bachelor sources"
    if data["activation_manifest"] != [] or data["intake_flag"] != intake_flag or data["migration"] != MIGRATION or data["new_reference_active"] != 0:
        fail("bounded_data_scope_changed")
    INPUTS["_packet"] = packet
    INPUTS["_input_path"] = str(path.resolve())
    INPUTS["_input_sha256"] = expected


def database_snapshot(original: dict | None = None) -> dict:
    prior = {} if original is None else {name: {"ids": value["ids"], "columns": value["columns"]} for name, value in original["catalog"].items()}
    expression = r'''$c=Illuminate\Support\Facades\DB::connection();$cfg=$c->getConfig();if($c->getDriverName()!=="pgsql"||!empty($cfg["url"])||!empty($cfg["read"])||!empty($cfg["write"])){throw new RuntimeException("Exact plain PostgreSQL connection required");}$c->beginTransaction();$c->statement("SET TRANSACTION READ ONLY");$identity=(array)$c->selectOne("select current_database() as database,current_user as username,inet_server_addr()::text as server_ip,inet_server_port() as server_port");$prior=json_decode(OPTIONS,true,512,JSON_THROW_ON_ERROR);$tables=$c->select("select table_name from information_schema.tables where table_schema=current_schema() and table_type='BASE TABLE' order by table_name");$protected=[];$catalog=[];foreach($tables as $table){$name=$table->table_name;if(str_starts_with($name,"education_catalog_")){$columns=$c->getSchemaBuilder()->getColumnListing($name);$ids=$c->table($name)->orderBy("id")->pluck("id")->all();$query=$c->table($name)->orderBy("id");if(isset($prior[$name])){$query->whereIn("id",$prior[$name]["ids"]);$oldRows=$query->get($prior[$name]["columns"]);}else{$oldRows=$query->get($columns);}$catalog[$name]=["ids"=>$ids,"columns"=>$columns,"old_sha256"=>hash("sha256",json_encode($oldRows,JSON_THROW_ON_ERROR)),"count"=>count($ids)];}elseif(preg_match('/^(users$|staff_profiles$|roles$|permissions$|model_has_roles$|model_has_permissions$|role_has_permissions$|institutions$|academic_cycles$|programs$|departments$|admission_attempts$|applicant_identities$|admission_benchmark_|assessment_|test_|aptitude_results$|operations$)/',$name)){$rows=$c->table($name)->get()->map(fn($row)=>json_encode($row,JSON_THROW_ON_ERROR))->all();sort($rows,SORT_STRING);$protected[$name]=["count"=>count($rows),"sha256"=>hash("sha256",implode("\n",$rows))];}}$institutions=$c->table("institutions")->get(["id","code"]);$migration=$c->table("migrations")->where("migration",MIGRATION_NAME)->count();$new=$c->table("education_catalog_entries");if(isset($prior["education_catalog_entries"])){$new->whereNotIn("id",$prior["education_catalog_entries"]["ids"]);}$result=["identity"=>$identity,"connection"=>["host"=>$cfg["host"],"port"=>(string)$cfg["port"],"database"=>$cfg["database"],"username"=>$cfg["username"],"password"=>$cfg["password"]],"institutions"=>$institutions,"protected"=>$protected,"catalog"=>$catalog,"migration"=>$migration,"classification"=>$c->getSchemaBuilder()->hasColumn("education_catalog_entries","qualification_level"),"new_rows"=>isset($prior["education_catalog_entries"])?(clone $new)->count():0,"new_active"=>isset($prior["education_catalog_entries"])?(clone $new)->where("is_active",true)->count():0,"flags"=>["intake"=>config("education_catalogs.intake_enabled"),"management"=>config("education_catalogs.management_enabled"),"mfa"=>config("ciam.mfa.enabled"),"xiam"=>config("xiam.enabled"),"queue"=>config("queue.default"),"session"=>config("session.driver")],"key_fingerprint"=>hash("sha256",(string)config("app.key"))];echo json_encode($result,JSON_THROW_ON_ERROR);$c->rollBack();'''
    expression = expression.replace("OPTIONS", json.dumps(json.dumps(prior, separators=(",", ":")))).replace("MIGRATION_NAME", json.dumps(MIGRATION))
    value = json.loads(php_probe("app", expression))
    conn = value["connection"]
    if conn["database"] != value["identity"]["database"] or conn["username"] != value["identity"]["username"] or len(value["institutions"]) != 1:
        fail("database_or_sole_institution_identity_mismatch")
    if MODE == "production" and conn["database"] != "document_submission_demo":
        fail("production_database_fixed")
    if MODE == "rehearsal" and (not re.fullmatch(r"capstone_cmi_operator_rehearsal_[a-f0-9]{8}", conn["database"]) or not conn["host"].startswith("nexiam-cmi-capstone-pg-")):
        fail("isolated_rehearsal_database_required")
    if not isinstance(value["flags"]["intake"], bool) or value["flags"]["management"] is not True:
        fail("explicit_catalog_flags_required")
    return value


def verified_intake_catalog(*, require_active: bool = True) -> dict:
    """Verify source/version preimages before data and actual selectability before reopening."""
    choices = INPUTS["_packet"]["bounded_data"].get("selectable_sources" if require_active else "catalog_before")
    if not isinstance(choices, list) or len(choices) != 564:
        fail("reviewed_14_shs_and_550_bachelor_identities_required")
    identities = set()
    ids = set()
    for row in choices:
        if not isinstance(row, dict) or set(row) != {"id", "version", "category", "source_namespace", "source_key"}:
            fail("exact_selectable_identity_fields_required")
        if type(row["id"]) is not int or row["id"] < 1 or type(row["version"]) is not int or row["version"] < 1 or row["category"] not in ("strands", "previous_courses"):
            fail("positive_scoped_catalog_identity_required")
        if any(not isinstance(row[key], str) or not row[key] or "\0" in row[key] for key in ("source_namespace", "source_key")):
            fail("nonempty_exact_source_identity_required")
        identity = (row["category"], row["source_namespace"], row["source_key"])
        if identity in identities or row["id"] in ids:
            fail("duplicate_reviewed_selectable_identity")
        identities.add(identity)
        ids.add(row["id"])
    encoded = base64.b64encode(json.dumps(choices, separators=(",", ":")).encode()).decode()
    expression = r'''
    $review=json_decode(base64_decode("CHOICES"),true,512,JSON_THROW_ON_ERROR);
    $requireActive=REQUIRE_ACTIVE;
    $package=app(App\Foundation\Support\EducationCatalogSourcePackage::class)->loadAndValidate();
    if($package["record_count"]!==550||count($package["shs_manifest"]["values"])!==14){throw new RuntimeException("Qualified initial source package required");}
    $expected=[];
    foreach($package["shs_manifest"]["values"] as $key){$expected["strands\0".$package["shs_manifest"]["source_namespace"]."\0".$key]=true;}
    foreach($package["records"] as $record){$expected["previous_courses\0".$record["source_namespace"]."\0".$record["source_key"]]=true;}
    $seen=[];$ids=[];$db=Illuminate\Support\Facades\DB::connection();$db->beginTransaction();$db->statement("SET TRANSACTION ISOLATION LEVEL REPEATABLE READ READ ONLY");
    foreach($review as $row){
        $key=$row["category"]."\0".$row["source_namespace"]."\0".$row["source_key"];
        if(!isset($expected[$key])||isset($seen[$key])||isset($ids[$row["id"]])){throw new RuntimeException("Exact released source membership required");}
        $seen[$key]=true;$ids[$row["id"]]=true;
        $entry=App\Models\Foundation\EducationCatalogEntry::query()->where("institution_id",1)->where("category",$row["category"])->findOrFail($row["id"]);
        if((int)$entry->version!==$row["version"]||($row["category"]==="previous_courses"&&$entry->qualification_level!=="bachelor")||($requireActive&&(!$entry->is_active||($row["category"]==="strands"&&!filled($entry->acronym))))){throw new RuntimeException("Reviewed catalog version, activity or qualification changed");}
        $links=$db->table("education_catalog_source_crosswalks")->where("institution_id",1)->where("education_catalog_entry_id",$row["id"])->where("source_namespace",$row["source_namespace"])->where("source_key",$row["source_key"])->count();
        if($links!==1){throw new RuntimeException("Exact reviewed crosswalk required");}
    }
    if(count($seen)!==count($expected)){throw new RuntimeException("Reviewed source membership differs");}
    if($requireActive){
        config(["education_catalogs.intake_enabled"=>true]);$options=app(App\Admission\Queries\EducationCatalogIntake::class)->forApplicantIntake(1);
        $courses=App\Models\Foundation\EducationCatalogEntry::query()->where("institution_id",1)->where("category","previous_courses")->where("qualification_level","bachelor")->where("is_active",true)->count();
        if(count($options["strands"])!==14||$courses!==550){throw new RuntimeException("Actual selectable catalog differs from reviewed scope");}
    }
    $db->rollBack();echo json_encode(["shs"=>14,"bachelor_references"=>550,"verified_choices"=>count($seen)]);
    '''.replace("CHOICES", encoded).replace("REQUIRE_ACTIVE", "true" if require_active else "false")
    result = json.loads(php_probe("app", expression))
    return result if require_active else {"source_versions_verified": result["verified_choices"], "selectability_verified": False}


def database_container(snapshot: dict) -> dict:
    ids = run(["docker", "ps", "-q"]).decode().split()
    values = json.loads(run(["docker", "inspect", *ids]))
    server_ip = str(ipaddress.ip_interface(snapshot["identity"]["server_ip"]).ip)
    matches = [value for value in values if any(net.get("IPAddress") == server_ip for net in value["NetworkSettings"]["Networks"].values())]
    if len(matches) != 1:
        fail("actual_postgresql_server_container_ambiguous")
    value = matches[0]
    run(["docker", "exec", value["Id"], "pg_dump", "--version"])
    return {"id": value["Id"], "image": value["Image"], "name": value["Name"], "runtime": digest(normal(value))}


def stage_source(directory: Path) -> tuple[dict, list]:
    source = Path(INPUTS["source_repo"]).resolve()
    if run(["git", "-C", str(source), "rev-parse", SOURCE_COMMIT + "^{commit}"]).decode().strip() != SOURCE_COMMIT:
        fail("committed_source_identity_required")
    base = secure_json(Path(INPUTS["source_receipt"]))
    amendment = secure_json(Path(INPUTS["source_amendment"]))
    packet = INPUTS["_packet"]
    if file_sha(Path(INPUTS["source_receipt"])) != packet["source"]["base_receipt_sha256"] or file_sha(Path(INPUTS["source_amendment"])) != packet["source"]["amendment_sha256"]:
        fail("source_receipt_changed")
    expected = {row["path"].removeprefix("system/"): row["sha256"] for row in base["source_files"]}
    for row in amendment["changes"]:
        key = row["path"].removeprefix("system/")
        if expected.get(key) != row["before_sha256"]:
            fail("source_amendment_preimage_changed")
        expected[key] = row["after_sha256"]
    payload = directory / "source"
    payload.mkdir(mode=0o755)
    overlays = {}
    selected = {name: sha for name, sha in expected.items() if any(name.startswith(root + "/") for root in CODE_DIRS) or name in CODE_FILES}
    for relative, sha in selected.items():
        origin = source / "system" / relative
        blob = run(["git", "-C", str(source), "show", SOURCE_COMMIT + ":system/" + relative])
        if file_sha(origin) != sha or hashlib.sha256(blob).hexdigest() != sha:
            fail("committed_source_or_workspace_drift:" + relative)
        target = payload / relative
        target.parent.mkdir(parents=True, exist_ok=True)
        shutil.copyfile(origin, target)
        target.chmod(0o644)
    for relative in (*CODE_DIRS, *CODE_FILES):
        if not (payload / relative).exists():
            fail("candidate_source_root_missing:" + relative)
        overlays["/var/www/html/" + relative] = str(payload / relative)
    if {row["path"]: row["sha256"] for row in tree_rows(payload)} != selected:
        fail("source_projection_has_unapproved_bytes")
    return overlays, tree_rows(payload)


def validate_worker(value: dict) -> None:
    command = value["Config"].get("Cmd") or []
    if value["Config"].get("Entrypoint") != ["docker-php-entrypoint"]:
        fail("known_queue_entrypoint_required")
    if len(command) == 3 and command[:2] in (["sh", "-c"], ["/bin/sh", "-c"]):
        prefix = "if [ -e /var/www/html/storage/.document-demo-restore-in-progress ]; then echo 'restore marker present; refusing queue startup' >&2; exit 1; fi; mkdir -p /tmp/nexiam-document-demo/cache /tmp/nexiam-document-demo/views && exec"
        def tokens(script):
            parser = shlex.shlex(script, posix=True, punctuation_chars=";&|")
            parser.whitespace_split = True
            parser.commenters = ""
            return list(parser)
        all_tokens = tokens(command[2])
        expected_prefix = tokens(prefix)
        if all_tokens[:len(expected_prefix)] != expected_prefix:
            fail("known_queue_wrapper_required")
        worker = all_tokens[len(expected_prefix):]
    else:
        worker = command
    if worker[:3] != ["php", "artisan", "queue:work"]:
        fail("maintenance_respecting_queue_worker_required")
    for argument in worker[3:]:
        if not re.fullmatch(r"--(?:sleep|tries|timeout|max-jobs|max-time|memory|rest)=\d+|--queue=[A-Za-z0-9_,.-]+|--once", argument):
            fail("unsupported_or_force_queue_argument")


def validate_rehearsal_storage(targets: dict) -> None:
    if MODE != "rehearsal":
        return
    parent = ROOT.parent
    if not re.fullmatch(r"cmi-capstone-operator-rehearsal-[a-f0-9]{8}", parent.name) or parent.is_symlink() or parent.stat().st_uid != os.getuid() or parent.stat().st_mode & 0o077:
        fail("owned_rehearsal_artifact_namespace_required")
    owned = parent / "runtime-storage"
    target_ids = {value["Id"] for value in targets.values()}
    for value in targets.values():
        if any(mount["Destination"].startswith("/var/www/html/storage/") for mount in value["Mounts"]):
            fail("nested_rehearsal_storage_mount_refused")
        mount = next((item for item in value["Mounts"] if item["Destination"] == "/var/www/html/storage"), None)
        if mount is None or mount["Type"] != "bind" or Path(mount["Source"]).resolve() != owned or Path(mount["Source"]).is_symlink():
            fail("rehearsal_storage_must_be_owned_isolated_bind")
    ids = run(["docker", "ps", "-aq"]).decode().split()
    for value in json.loads(run(["docker", "inspect", *ids])):
        if value["Id"] in target_ids:
            continue
        for mount in value["Mounts"]:
            if not mount["RW"]:
                continue
            other = Path(mount["Source"]).resolve()
            if other == owned or other in owned.parents or owned in other.parents:
                fail("rehearsal_writable_storage_overlaps_non_target")


def validate_host_policy(value: dict, rendered: dict, service: str) -> None:
    definition = rendered["services"][service]
    host = value["HostConfig"]
    for field, actual in (("cap_add", host.get("CapAdd") or []), ("security_opt", host.get("SecurityOpt") or [])):
        expected = definition.get(field) or []
        normalize = lambda rows: sorted(str(row).removesuffix(":true") for row in rows)
        if normalize(expected) != normalize(actual):
            fail("base_host_policy_drift:" + service + ":" + field)
    for field, actual in (("pids_limit", host.get("PidsLimit")), ("mem_limit", host.get("Memory", 0)), ("shm_size", host.get("ShmSize"))):
        if field in definition and int(definition[field]) != int(actual or 0):
            fail("base_resource_policy_drift:" + service + ":" + field)
    expected_tmpfs = {}
    for entry in definition.get("tmpfs", []):
        target, _, options = entry.partition(":")
        expected_tmpfs[target] = options
    def tmpfs_options(values):
        return {target: sorted(options.split(",")) for target, options in values.items()}
    if tmpfs_options(expected_tmpfs) != tmpfs_options(host.get("Tmpfs") or {}):
        fail("base_tmpfs_policy_drift:" + service)
    for field in ("devices", "device_cgroup_rules", "volumes_from", "pid", "ipc", "uts", "group_add"):
        if definition.get(field):
            fail("unsupported_additional_host_policy:" + service + ":" + field)


def stage_assets(targets: dict, assets: Path, build: dict) -> dict:
    assets.mkdir(mode=0o755)
    expected = {}
    old_assets = {}
    for service, value in targets.items():
        entries = dict(asset_entries(value))
        old_assets[service] = []
        for relative, source in entries.items():
            sha = file_sha(source)
            old_assets[service].append({"path": relative, "sha256": sha, "bytes": source.stat().st_size})
            if relative == "manifest.json":
                continue
            if relative in expected and expected[relative] != sha:
                fail("predecessor_asset_collision")
            expected[relative] = sha
            target = assets / relative
            target.parent.mkdir(parents=True, exist_ok=True)
            if not target.exists():
                shutil.copyfile(source, target)
            if file_sha(target) != sha:
                fail("predecessor_asset_copy_changed")
    for row in build["assets"]:
        relative = row["path"]
        source = Path(INPUTS["assets"]) / relative
        if source.is_symlink() or not source.is_file() or file_sha(source) != row["sha256"]:
            fail("built_asset_source_changed_or_symlinked")
        if relative in expected and expected[relative] != row["sha256"]:
            fail("built_hashed_asset_collision")
        target = assets / relative
        target.parent.mkdir(parents=True, exist_ok=True)
        if not target.exists():
            shutil.copyfile(source, target)
        expected[relative] = row["sha256"]
    if {row["path"]: row["sha256"] for row in tree_rows(assets)} != expected or file_sha(assets / "manifest.json") != MANIFEST:
        fail("approved_asset_inventory_or_bytes_changed")
    return old_assets


def stage_rollback_assets(assets: Path, target: Path, old_manifest: Path) -> None:
    """Share only our newly staged immutable chunks; keep each manifest independent."""
    shutil.copytree(assets, target, copy_function=os.link)
    (target / "manifest.json").unlink()
    shutil.copyfile(old_manifest, target / "manifest.json")


def prepare(directory: Path) -> dict:
    hold_sha = hold()
    if directory.exists() or directory.parent != ROOT or not directory.name.startswith("release-"):
        fail("new_owned_release_directory_required")
    directory.mkdir(mode=0o700)
    reserve(directory, 256 * 1024**2)
    targets = {service: inspect(service) for service in SERVICES}
    if any(not value["State"]["Running"] for value in targets.values()):
        fail("all_targets_must_be_running")
    validate_rehearsal_storage(targets)
    validate_worker(targets["queue"])
    configs = {service: effective_config(service) for service in SERVICES}
    if any(value["down"] or value["cached"] or value["intake"] is not False for value in configs.values()):
        fail("uncached_running_false_intake_predecessors_required")
    candidate_configs = {service: effective_config(service, enable_intake=True) for service in SERVICES}
    guards = {service: source_guard(value) for service, value in targets.items()}
    snapshot = database_snapshot()
    catalog_preflight = verified_intake_catalog(require_active=False)
    db_server = database_container(snapshot)
    networks = network_pins({name for value in targets.values() for name in value["NetworkSettings"]["Networks"]})
    if MODE == "rehearsal" and any(not json.loads(run(["docker", "network", "inspect", name]))[0]["Internal"] for name in networks):
        fail("rehearsal_network_must_be_internal")
    storage = []
    for service, value in targets.items():
        mount = next((item for item in value["Mounts"] if item["Destination"] == "/var/www/html/storage"), None)
        if mount is None or mount["Type"] not in ("bind", "volume") or not mount["RW"]:
            fail("durable_storage_binding_required:" + service)
        storage.append((mount["Type"], mount.get("Name") or mount["Source"]))
    if len(set(storage)) != 1:
        fail("shared_durable_maintenance_storage_required")
    overlays, payload_rows = stage_source(directory)
    assets = directory / "assets"
    build = secure_json(Path(INPUTS["build_receipt"]))
    if file_sha(Path(INPUTS["build_receipt"])) != INPUTS["_packet"]["assets"]["build_receipt_sha256"] or build["manifest_sha256"] != MANIFEST:
        fail("exact_built_asset_receipt_required")
    old_assets = stage_assets(targets, assets, build)
    overlays["/var/www/html/public/build"] = str(assets)
    plans = {}
    for service, value in targets.items():
        labels = value["Config"]["Labels"]
        files = labels["com.docker.compose.project.config_files"].split(",")
        workdir = labels["com.docker.compose.project.working_dir"]
        args = ["docker", "compose", "--project-directory", workdir, "-p", PROJECT, "--profile", "*"]
        for path in files:
            args += ["-f", path]
        rendered = json.loads(run(args + ["config", "--format", "json"]))
        assert_recipe_matches(value, rendered, service)
        validate_host_policy(value, rendered, service)
        rendered["services"][service]["image"] = value["Image"]
        base_file = directory / ("base-" + service + ".private.json")
        save(base_file, rendered)
        net_overrides = {}
        for logical in rendered["services"][service].get("networks", {}):
            name = rendered["networks"][logical]["name"]
            net_overrides[logical] = {"ipv4_address": value["NetworkSettings"]["Networks"][name]["IPAddress"]}
        shared = {"networks": net_overrides, "labels": {"nexiam.cmi.release": directory.name}}
        full = json.loads(json.dumps(rendered))
        definition = full["services"][service]
        definition.setdefault("environment", {})["EDUCATION_CATALOG_INTAKE_ENABLED"] = "true"
        definition.setdefault("labels", {}).update(shared["labels"])
        for logical, fixed in net_overrides.items():
            definition.setdefault("networks", {}).setdefault(logical, {}).update(fixed)
        definition["volumes"] = [mount for mount in definition.get("volumes", []) if not code_target(mount["target"]) and mount["target"] != "/var/www/html/public/build"]
        definition["volumes"] += [{"type": "bind", "source": origin, "target": target, "read_only": True, "bind": {"create_host_path": False}} for target, origin in overlays.items()]
        candidate_file = directory / ("candidate-" + service + ".private.json")
        rollback_file = directory / ("rollback-" + service + ".private.json")
        save(candidate_file, full)
        rollback_assets = directory / ("rollback-assets-" + service)
        stage_rollback_assets(assets, rollback_assets, effective_path(value, "public/build/manifest.json"))
        rollback_full = json.loads(json.dumps(rendered))
        rollback_definition = rollback_full["services"][service]
        rollback_definition.setdefault("labels", {}).update(shared["labels"])
        for logical, fixed in net_overrides.items():
            rollback_definition.setdefault("networks", {}).setdefault(logical, {}).update(fixed)
        rollback_definition["volumes"] = [mount for mount in rollback_definition.get("volumes", []) if mount["target"] != "/var/www/html/public/build"]
        rollback_definition["volumes"].append({"type": "bind", "source": str(rollback_assets), "target": "/var/www/html/public/build", "read_only": True, "bind": {"create_host_path": False}})
        save(rollback_file, rollback_full)
        for recipe, expected in ((candidate_file, full), (rollback_file, rollback_full)):
            actual = json.loads(compose(recipe, None, workdir, service, ["config", "--format", "json"]))
            for document in (actual, expected):
                document["services"][service]["volumes"].sort(key=lambda mount: mount["target"])
            if actual != expected:
                fail("full_resolved_recipe_semantics_changed:" + service)
        plans[service] = {"id": value["Id"], "baseline_runtime": digest(normal(value)), "candidate_runtime": expected_runtime(value, overlays), "base": str(base_file), "candidate": str(candidate_file), "rollback": str(rollback_file), "workdir": workdir, "stop_timeout": value["Config"].get("StopTimeout", 30), "effective_config": configs[service], "original_mounts": value["Mounts"], "original_recipes": {path: file_sha(Path(path)) for path in files}, "old_manifest": file_sha(effective_path(value, "public/build/manifest.json")), "storage_mount": next(mount for mount in value["Mounts"] if mount["Destination"] == "/var/www/html/storage"), "image": value["Image"], "user": value["Config"]["User"]}
        plans[service]["candidate_runtime"] = expected_runtime(value, overlays, enable_intake=True)
        plans[service]["candidate_effective_config"] = candidate_configs[service]
        plans[service]["rollback_runtime"] = expected_runtime(value, {"/var/www/html/public/build": str(rollback_assets)}, False)
        plans[service]["rollback_assets_tree"] = tree_rows(rollback_assets)
    if hold() != hold_sha or any(source_guard(inspect(service)) != guards[service] for service in SERVICES):
        fail("source_or_authority_moved_during_prepare")
    plan = {"format": "cmi-capstone-exact-release-v1", "mode": MODE, "project": PROJECT, "source_commit": SOURCE_COMMIT, "packet_sha256": PACKET_DIGEST, "operator_sha256": file_sha(Path(__file__)), "hold_sha256": hold_sha, "input_path": INPUTS["_input_path"], "input_sha256": INPUTS["_input_sha256"], "source_guards": guards, "services": plans, "protected": protected_project(), "payload_tree": payload_rows, "assets_tree": tree_rows(assets), "manifest_sha256": MANIFEST, "entry": build["entry"], "network_pins": networks, "baseline_mounts": targets["app"]["Mounts"], "old_asset_rows": old_assets["app"], "database_server": db_server, "prepared_database": snapshot, "activation_manifest": [], "intake_flag": "preserve-current", "file_guards": {str(path): file_sha(path) for path in directory.glob("*.json")}}
    plan["old_assets_by_service"] = old_assets
    plan["catalog_preflight"] = catalog_preflight
    plan["expected_intake_catalog"] = {"shs": 14, "bachelor_references": 550, "verified_choices": 564}
    plan["intake_flag"] = INPUTS["_packet"]["bounded_data"]["intake_flag"]
    plan["plan_sha256"] = digest(plan)
    save(directory / "plan.json", plan)
    save(directory / "state.json", {"phase": "prepared", "plan_sha256": plan["plan_sha256"], "fenced": False, "completed_services": [], "completed_data": []})
    return plan


def service_action(plan: dict, service: str, generation: str, action: list[str]) -> bytes:
    item = plan["services"][service]
    if generation == "candidate":
        return compose(Path(item["candidate"]), None, item["workdir"], service, action)
    return compose(Path(item["rollback"]), None, item["workdir"], service, action)


def verified_plan(directory: Path, reviewed: str) -> dict:
    plan = secure_json(directory / "plan.json")
    claimed = plan.pop("plan_sha256", None)
    if claimed != reviewed or digest(plan) != reviewed:
        fail("exact_reviewed_plan_digest_required")
    plan["plan_sha256"] = claimed
    if plan["operator_sha256"] != file_sha(Path(__file__)) or plan["input_sha256"] != file_sha(Path(plan["input_path"])) or hold() != plan["hold_sha256"]:
        fail("operator_input_or_authority_changed")
    for filename, expected in plan["file_guards"].items():
        if file_sha(Path(filename)) != expected:
            fail("sealed_recipe_changed")
    if tree_rows(directory / "source") != plan["payload_tree"] or tree_rows(directory / "assets") != plan["assets_tree"]:
        fail("sealed_source_or_assets_changed")
    for service, expected in plan["services"].items():
        if tree_rows(directory / ("rollback-assets-" + service)) != expected["rollback_assets_tree"]:
            fail("sealed_rollback_assets_changed:" + service)
    if network_pins(plan["network_pins"]) != plan["network_pins"]:
        fail("network_identity_or_policy_changed")
    db = json.loads(run(["docker", "inspect", plan["database_server"]["id"]]))[0]
    if digest(normal(db)) != plan["database_server"]["runtime"]:
        fail("database_server_generation_changed")
    reserve(directory)
    return plan


def baseline_check(plan: dict) -> None:
    check_protected(plan)
    for service, expected in plan["services"].items():
        value = inspect(service)
        if value["Id"] != expected["id"] or not value["State"]["Running"] or digest(normal(value)) != expected["baseline_runtime"] or source_guard(value) != plan["source_guards"][service] or effective_config(service) != expected["effective_config"]:
            fail("current_runtime_source_or_config_changed:" + service)
        for filename, sha in expected["original_recipes"].items():
            if file_sha(Path(filename)) != sha:
                fail("predecessor_recipe_changed")


def establish_fence(plan: dict, state: dict) -> None:
    service = running_target()
    if service is None:
        if state.get("fenced") is not True or state.get("reopen_intent"):
            fail("durable_fence_requires_administrator_reconciliation")
        return
    run(["docker", "exec", f"{PROJECT}-{service}-1", "php", "artisan", "down", "--retry=5", "--no-interaction"])
    for candidate in SERVICES:
        result = subprocess.run(["docker", "inspect", f"{PROJECT}-{candidate}-1"], capture_output=True)
        if result.returncode == 0 and json.loads(result.stdout)[0]["State"]["Running"] and effective_config(candidate)["down"] is not True:
            fail("shared_writer_fence_not_confirmed:" + candidate)
    state["fenced"] = True


def storage_control(plan: dict, operation: str, token: str | None = None) -> dict:
    role = plan["services"]["app"]
    mount = role["storage_mount"]
    source = mount.get("Name") if mount["Type"] == "volume" else mount["Source"]
    binding = "type=" + mount["Type"] + ",source=" + source + ",target=/snapshot"
    if operation in ("read", "fenced"):
        binding += ",readonly"
    expression = '$p="/snapshot/.document-demo-restore-in-progress";$operation=' + json.dumps(operation) + ';$token=' + json.dumps(token) + ';'
    expression += r'''
if ($operation === "read") {
    echo json_encode(["exists" => is_file($p), "token" => is_file($p) ? file_get_contents($p) : null], JSON_THROW_ON_ERROR);
} elseif ($operation === "fenced") {
    if (is_file($p) || !is_file("/snapshot/framework/down")) {
        throw new RuntimeException("Confirmed fence and absent restore marker required");
    }
    echo "{}";
} elseif ($operation === "create") {
    if (is_file($p)) {
        if (file_get_contents($p) !== $token) {
            throw new RuntimeException("Foreign restore marker");
        }
    } else {
        $temporary = tempnam("/snapshot", ".cmi-marker-");
        if ($temporary === false) {
            throw new RuntimeException("Marker staging failed");
        }
        try {
            $f = fopen($temporary, "wb");
            if ($f === false || fwrite($f, $token) !== strlen($token) || !fflush($f) || !fsync($f)) {
                throw new RuntimeException("Complete durable marker staging required");
            }
            fclose($f);
            if (!link($temporary, $p) && (!is_file($p) || file_get_contents($p) !== $token)) {
                throw new RuntimeException("Foreign restore marker appeared");
            }
        } finally {
            unlink($temporary);
        }
    }
    echo "{}";
} elseif ($operation === "remove") {
    if (is_file($p)) {
        if (file_get_contents($p) !== $token) {
            throw new RuntimeException("Foreign restore marker");
        }
        if (!unlink($p)) {
            throw new RuntimeException("Marker removal failed");
        }
    }
    echo "{}";
} else {
    throw new RuntimeException("Unknown storage control operation");
}
'''
    output = run(["docker", "run", "--rm", "--network", "none", "--read-only", "--cap-drop", "ALL", "--user", role["user"], "--mount", binding, "--entrypoint", "php", role["image"], "-r", expression])
    return json.loads(output)


def validate_marker(plan: dict, state: dict, *, absent: bool = False) -> None:
    marker = storage_control(plan, "read")
    if marker["exists"] and (absent or marker["token"] != state.get("maintenance_marker_token")):
        fail("foreign_or_unresolved_restore_marker")


def maintenance_marker(plan: dict, state: dict, directory: Path, create: bool) -> None:
    if create and "maintenance_marker_token" not in state:
        state["maintenance_marker_token"] = os.urandom(24).hex()
        save(directory / "state.json", state)
    validate_marker(plan, state)
    token = state.get("maintenance_marker_token")
    if token is None:
        return
    storage_control(plan, "create" if create else "remove", token)
    if not create:
        state.pop("maintenance_marker_token", None)
        save(directory / "state.json", state)


def drain_maintenance(plan: dict, state: dict, directory: Path) -> None:
    validate_marker(plan, state)
    result = subprocess.run(["docker", "inspect", f"{PROJECT}-document-maintenance-1"], capture_output=True)
    if result.returncode:
        if "document-maintenance" not in state.get("pending_creates", {}):
            fail("maintenance_missing_without_owned_create_intent")
        maintenance_marker(plan, state, directory, False)
        return
    value = json.loads(result.stdout)[0]
    if not value["State"]["Running"]:
        if value["State"]["ExitCode"] == 137 or value["State"].get("OOMKilled"):
            fail("previous_maintenance_stop_uncertain")
        maintenance_marker(plan, state, directory, False)
        return
    maintenance_marker(plan, state, directory, True)
    waited = subprocess.run(["docker", "wait", value["Id"]], capture_output=True, timeout=240)
    if waited.returncode or waited.stdout.decode().strip() != "1":
        fail("maintenance_did_not_exit_at_existing_restore_guard")
    service_action(plan, "document-maintenance", "rollback", ["stop", "--timeout", "30", "document-maintenance"])
    stopped = inspect("document-maintenance")
    if stopped["State"]["Running"] or stopped["State"]["ExitCode"] == 137 or stopped["State"].get("OOMKilled"):
        fail("maintenance_marker_drain_not_confirmed")
    maintenance_marker(plan, state, directory, False)


def private_stream(args: list, path: Path, env: dict | None = None) -> None:
    descriptor, filename = tempfile.mkstemp(prefix=path.name + ".", suffix=".partial", dir=path.parent)
    temporary = Path(filename)
    try:
        with os.fdopen(descriptor, "wb") as target:
            result = subprocess.run(args, stdout=target, stderr=subprocess.PIPE, env=env, timeout=600)
            target.flush()
            os.fsync(target.fileno())
        if result.returncode:
            fail("private_stream_failed:" + Path(args[0]).name)
        os.replace(temporary, path)
    finally:
        temporary.unlink(missing_ok=True)


def checkpoint(plan: dict, directory: Path, state: dict) -> None:
    path = directory / "checkpoint"
    if state.get("checkpoint"):
        receipt = secure_json(Path(state["checkpoint"]))
        if any(file_sha(path / name) != value["sha256"] for name, value in receipt["files"].items()):
            fail("retained_checkpoint_changed")
        return
    if path.exists() and state.get("checkpoint_intent") != str(path):
        fail("unowned_incomplete_checkpoint_directory")
    state["checkpoint_intent"] = str(path)
    save(directory / "state.json", state)
    path.mkdir(mode=0o700, exist_ok=True)
    if path.is_symlink() or path.stat().st_uid != os.getuid() or path.stat().st_mode & 0o077:
        fail("invalid_checkpoint_directory_owner")
    conn = plan["prepared_database"]["connection"]
    database_id = plan["database_server"]["id"]
    env = {**os.environ, "PGPASSWORD": conn["password"] or ""}
    args = ["docker", "exec", "-e", "PGPASSWORD", database_id, "psql", "-h", "127.0.0.1", "-U", conn["username"], "-d", conn["database"], "-Atc", "select count(*) from pg_stat_activity where datname=current_database() and pid<>pg_backend_pid() and backend_type='client backend'"]
    result = subprocess.run(args, env=env, capture_output=True, timeout=60)
    if result.returncode or result.stdout.decode().strip() != "0":
        fail("unfenced_database_clients_remain")
    private_stream(["docker", "exec", "-e", "PGPASSWORD", database_id, "pg_dump", "-h", "127.0.0.1", "-U", conn["username"], "-d", conn["database"], "--format=custom", "--no-owner", "--no-acl", "--serializable-deferrable"], path / "database.dump", env)
    role = plan["services"]["app"]
    mount = role["storage_mount"]
    source = mount.get("Name") if mount["Type"] == "volume" else mount["Source"]
    binding = "type=" + mount["Type"] + ",source=" + source + ",target=/snapshot,readonly"
    private_stream(["docker", "run", "--rm", "--network", "none", "--read-only", "--cap-drop", "ALL", "--user", role["user"], "--mount", binding, "--entrypoint", "tar", role["image"], "--numeric-owner", "-C", "/snapshot", "-cpf", "-", "."], path / "storage.tar")
    receipt = {"plan_sha256": plan["plan_sha256"], "writer_fenced": True, "database_clients": 0, "key_fingerprint": plan["prepared_database"]["key_fingerprint"], "files": {name: {"sha256": file_sha(path / name), "bytes": (path / name).stat().st_size} for name in ("database.dump", "storage.tar")}, "destructive_restore_automatic": False}
    save(path / "receipt.private.json", receipt)
    state["checkpoint"] = str(path / "receipt.private.json")
    save(directory / "state.json", state)


def verify_runtime(plan: dict, service: str, generation: str, *, stopped: bool = False, require_fence: bool = True) -> None:
    expected = plan["services"][service]
    value = inspect(service)
    fingerprint = expected["candidate_runtime"] if generation == "candidate" else expected["rollback_runtime"]
    if value["State"]["Running"] == stopped or digest(normal(value)) != fingerprint:
        fail("created_runtime_semantics_differ:" + service)
    if stopped:
        return
    for name, network in value["NetworkSettings"]["Networks"].items():
        if network["NetworkID"] != plan["network_pins"][name]["id"] or not network["IPAddress"]:
            fail("created_network_identity_changed")
    actual = effective_config(service)
    configuration = expected["candidate_effective_config"] if generation == "candidate" else expected["effective_config"]
    if any(actual[key] != configuration[key] for key in ("hash", "gateway", "mode", "enabled", "intake")) or actual["down"] is not require_fence:
        fail("effective_configuration_or_fence_changed:" + service)
    manifest = effective_path(value, "public/build/manifest.json")
    if file_sha(manifest) != (MANIFEST if generation == "candidate" else expected["old_manifest"]):
        fail("service_manifest_mismatch:" + service)


def recreate(plan: dict, state: dict, directory: Path, service: str, generation: str, *, start: bool = True) -> None:
    state.setdefault("pending_creates", {})[service] = {"generation": generation}
    save(directory / "state.json", state)
    service_action(plan, service, generation, ["up", "--no-start", "--no-deps", "--no-build", "--pull", "never", "--force-recreate", service])
    value = inspect(service)
    state.setdefault("created", {})[service] = {"id": value["Id"], "generation": generation}
    state["pending_creates"].pop(service, None)
    save(directory / "state.json", state)
    verify_runtime(plan, service, generation, stopped=True)
    if start:
        storage_control(plan, "fenced")
        run(["docker", "start", value["Id"]])
        verify_runtime(plan, service, generation)


def seed_environment(snapshot: dict) -> dict:
    conn = snapshot["connection"]
    values = {
        "APP_ENV": "production",
        "DB_DATABASE": conn["database"],
        "NEXIAM_HANDOFF_SEED_ENABLED": "1",
        "NEXIAM_HANDOFF_SEED_DATABASE": conn["database"],
        "NEXIAM_HANDOFF_SEED_HOST": conn["host"],
        "NEXIAM_HANDOFF_SEED_PORT": conn["port"],
        "NEXIAM_HANDOFF_SEED_USER": conn["username"],
        "NEXIAM_HANDOFF_SEED_INSTITUTION_CODE": snapshot["institutions"][0]["code"],
        "NEXIAM_HANDOFF_SEED_CONFIRM": "preserve-edits-inactive-unpublished",
        "NEXIAM_ASSESSMENT_DEFAULTS": "1",
        "NEXIAM_ASSESSMENT_DEFAULTS_ACTOR_EMAIL": "guidance.counselor@nexiam.test",
        "EDUCATION_CATALOG_REFERENCE_SEED_ENABLED": "true",
        "EDUCATION_CATALOG_SOURCE_PACKAGE_ENABLED": "true",
        "EDUCATION_CATALOG_SOURCE_PACKAGE_ACTOR_EMAIL": "admin.lead@nexiam.test",
        "EDUCATION_CATALOG_SOURCE_PACKAGE_CONFIRM": INPUTS["_packet"]["bounded_data"]["canonical_source_package_sha256"],
        "NEXIAM_CMI_BENCHMARK_DEFAULTS": "1",
        "NEXIAM_CMI_BENCHMARK_ACTOR_EMAIL": "guidance.counselor@nexiam.test",
    }
    for prefix in ("EDUCATION_CATALOG_REFERENCE_SEED", "EDUCATION_CATALOG_SOURCE_PACKAGE", "NEXIAM_CMI_BENCHMARK"):
        for key, field in (("DATABASE", "database"), ("HOST", "host"), ("PORT", "port"), ("USER", "username")):
            values[prefix + "_" + key] = conn[field]
    return values


def apply_data(plan: dict, state: dict, directory: Path) -> None:
    before = secure_json(Path(state["fenced_database"]))
    current = database_snapshot(before)
    if current["protected"] != before["protected"] or current["key_fingerprint"] != before["key_fingerprint"] or current["flags"] != before["flags"]:
        fail("protected_domain_changed_before_or_during_data_phase")
    state["data_intent"] = "classification-migration"
    save(directory / "state.json", state)
    if current["migration"] == 0:
        run(["docker", "exec", f"{PROJECT}-app-1", "php", "artisan", "migrate", "--path=database/migrations/" + MIGRATION + ".php", "--force", "--no-interaction"])
    current = database_snapshot(before)
    if current["migration"] != 1 or not current["classification"]:
        fail("exact_additive_migration_not_confirmed")
    if "migration" not in state["completed_data"]:
        state["completed_data"].append("migration")
    state["data_intent"] = "canonical-defaults"
    save(directory / "state.json", state)
    args = ["docker", "exec"]
    for key, value in seed_environment(before).items():
        args += ["-e", key + "=" + str(value)]
    run(args + [f"{PROJECT}-app-1", "php", "artisan", "db:seed", "--class=CapstoneHandoffDefaultsSeeder", "--force", "--no-interaction"])
    current = database_snapshot(before)
    if current["protected"] != before["protected"] or current["flags"] != before["flags"] or current["key_fingerprint"] != before["key_fingerprint"] or current["new_rows"] not in (0, 550) or current["new_active"] != 0:
        fail("canonical_defaults_protection_or_inactive_reference_check_failed")
    if any(current["catalog"][name]["old_sha256"] != value["old_sha256"] for name, value in before["catalog"].items()):
        fail("existing_catalog_or_source_identity_changed")
    if verified_intake_catalog() != plan["expected_intake_catalog"]:
        fail("reviewed_selectable_catalog_changed")
    state["completed_data"] = ["migration", "canonical-defaults"]
    state.pop("data_intent", None)
    save(directory / "data-acceptance.private.json", current)
    save(directory / "state.json", state)


def check_static(plan: dict, generation: str) -> None:
    value = inspect("app")
    manifest = effective_path(value, "public/build/manifest.json")
    entry = plan["entry"] if generation == "candidate" else load(manifest)["resources/js/app.ts"]["file"]
    network = next(iter(value["NetworkSettings"]["Networks"].values()))
    with urllib.request.urlopen("http://" + network["IPAddress"] + ":8000/build/" + entry, timeout=20) as response:
        body = response.read()
    if hashlib.sha256(body).hexdigest() != file_sha(manifest.parent / entry):
        fail("preopen_static_bytes_differ")


def switch(directory: Path, reviewed: str, generation: str, hold_before_reopen: bool = False) -> dict:
    plan = verified_plan(directory, reviewed)
    hold(True, reviewed)
    state_path = directory / "state.json"
    state = secure_json(state_path)
    if state.get("plan_sha256") != reviewed:
        fail("state_belongs_to_other_plan")
    if generation == "candidate" and state["phase"] not in ("prepared", "fencing", "data-phases", "fenced-failed", "preopen-held"):
        fail("activation_or_resume_requires_owned_phase")
    if generation == "rollback" and state["phase"] == "prepared":
        fail("recovery_not_needed")
    if state["phase"] == "prepared":
        baseline_check(plan)
    check_protected(plan)
    predecessor_source_check(plan)
    known_targets(plan, state, state_path)
    validate_marker(plan, state)
    crossed_reopen = state.get("reopen_intent") is True
    continuing_recovery = generation == "rollback" and not crossed_reopen and state.get("generation") == "rollback" and state["phase"] in ("fencing", "data-phases", "fenced-failed", "preopen-held") and bool(state.get("recovery_database"))
    try:
        establish_fence(plan, state)
        state["phase"] = "fencing"
        state["generation"] = generation
        save(state_path, state)
        known_targets(plan, state, state_path)
        stop_service(plan, "queue", allow_missing="queue" in state.get("pending_creates", {}))
        drain_maintenance(plan, state, directory)
        app_probe = subprocess.run(["docker", "inspect", f"{PROJECT}-app-1"], capture_output=True)
        if app_probe.returncode or not json.loads(app_probe.stdout)[0]["State"]["Running"]:
            if app_probe.returncode and "app" not in state.get("pending_creates", {}):
                fail("app_missing_without_owned_create_intent")
            recreate(plan, state, directory, "app", generation)
        if generation == "rollback" and not continuing_recovery:
            save(directory / "recovery-baseline.private.json", database_snapshot())
            state["recovery_database"] = str(directory / "recovery-baseline.private.json")
            save(state_path, state)
        known_targets(plan, state, state_path)
        stop_service(plan, "app", allow_missing="app" in state.get("pending_creates", {}))
        checkpoint(plan, directory, state)
        recreate(plan, state, directory, "app", generation)
        if "fenced_database" not in state or crossed_reopen:
            save(directory / "fenced-database.private.json", database_snapshot())
            state["fenced_database"] = str(directory / "fenced-database.private.json")
            save(state_path, state)
        if generation == "candidate":
            state["phase"] = "data-phases"
            save(state_path, state)
            apply_data(plan, state, directory)
        else:
            before = secure_json(Path(state["recovery_database"]))
            if database_snapshot(before)["protected"] != before["protected"]:
                fail("source_recovery_cannot_waive_changed_protected_data")
        known_targets(plan, state, state_path)
        recreate(plan, state, directory, "document-maintenance", generation, start=False)
        known_targets(plan, state, state_path)
        recreate(plan, state, directory, "queue", generation)
        check_static(plan, generation)
        check_protected(plan)
        state["phase"] = "preopen-held"
        save(state_path, state)
        if hold_before_reopen:
            return state
        if generation == "candidate" and state["completed_data"] != ["migration", "canonical-defaults"]:
            fail("data_acceptance_required_before_reopen")
        state["reopen_intent"] = True
        save(state_path, state)
        validate_marker(plan, state, absent=True)
        run(["docker", "exec", f"{PROJECT}-app-1", "php", "artisan", "up", "--no-interaction"])
        maintenance = inspect("document-maintenance")
        if maintenance["Id"] != state["created"]["document-maintenance"]["id"] or maintenance["State"]["Running"]:
            fail("staged_maintenance_identity_changed")
        run(["docker", "start", maintenance["Id"]])
        verify_runtime(plan, "document-maintenance", generation, require_fence=False)
        state.update({"phase": "live" if generation == "candidate" else "recovered", "fenced": False, "reopen_intent": False})
        save(state_path, state)
        return state
    except BaseException:
        try:
            known_targets(plan, state, state_path)
            establish_fence(plan, state)
            queue = state.get("created", {}).get("queue")
            if queue and inspect("queue")["Id"] == queue["id"]:
                stop_service(plan, "queue")
            maintenance = state.get("created", {}).get("document-maintenance")
            if maintenance and inspect("document-maintenance")["Id"] == maintenance["id"]:
                drain_maintenance(plan, state, directory)
            state["phase"] = "fenced-failed"
        except Exception:
            state["phase"] = "failure-fence-unconfirmed"
            state["fenced"] = None
        save(state_path, state)
        raise


def main() -> None:
    def interrupted(_signum, _frame):
        raise KeyboardInterrupt()
    signal.signal(signal.SIGTERM, interrupted)
    parser = argparse.ArgumentParser(description=__doc__)
    parser.add_argument("action", choices=("prepare", "check", "activate", "resume", "recover", "status"))
    parser.add_argument("--inputs", type=Path, required=True)
    parser.add_argument("--input-sha", required=True)
    parser.add_argument("--release-root", type=Path, required=True)
    parser.add_argument("--review-sha")
    parser.add_argument("--hold-before-reopen", action="store_true")
    args = parser.parse_args()
    configure(args.inputs.resolve(), args.input_sha)
    directory = args.release_root.resolve()
    if directory.parent != ROOT or not directory.name.startswith("release-"):
        fail("release_root_outside_owner")
    with locks():
        if args.action == "prepare":
            plan = prepare(directory)
            print(json.dumps({"status": "prepared-not-published", "plan_sha256": plan["plan_sha256"], "mode": MODE, "project": PROJECT, "services": list(SERVICES), "manifest_sha256": MANIFEST, "activation": "empty-preserve-current"}))
        elif args.action == "status":
            print(json.dumps(secure_json(directory / "state.json")))
        else:
            if not args.review_sha:
                fail("reviewed_plan_sha_required")
            if args.action == "check":
                baseline_check(verified_plan(directory, args.review_sha))
                print(json.dumps({"status": "preflight-passed", "public_mutation": False}))
            else:
                generation = "rollback" if args.action == "recover" else "candidate"
                if args.action == "resume":
                    generation = secure_json(directory / "state.json").get("generation", "candidate")
                    if generation not in ("candidate", "rollback"):
                        fail("unknown_durable_resume_generation")
                state = switch(directory, args.review_sha, generation, args.hold_before_reopen)
                print(json.dumps({key: state.get(key) for key in ("phase", "plan_sha256", "fenced", "completed_data", "reopen_intent")}))


if __name__ == "__main__":
    try:
        main()
    except (Exception, KeyboardInterrupt) as error:
        print(json.dumps({"status": "failed-closed", "reason": str(error) if isinstance(error, RuntimeError) else type(error).__name__, "private_recipes_not_emitted": True}), file=sys.stderr)
        sys.exit(1)
