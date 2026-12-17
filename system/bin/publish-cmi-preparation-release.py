#!/usr/bin/env python3
"""Exact, actor-approved CMI preparation publication; never replays closure packets."""
from __future__ import annotations

import argparse
import copy
import fcntl
import hashlib
import importlib.util
import io
import json
import os
from pathlib import Path
import shutil
import subprocess
import tarfile
import time
import uuid

_spec = importlib.util.spec_from_file_location("cmi_publication_primitives", Path(__file__).with_name("publish-cmi-capstone-release.py"))
b = importlib.util.module_from_spec(_spec)
_spec.loader.exec_module(b)
b.PROJECT = PROJECT = "nexiam-document-demo"
ROLES = ("app", "queue", "document-maintenance")
WORKER = "cmi-preparation-worker"
MIGRATION = "database/migrations/2026_11_08_120000_create_cmi_pair_works_table.php"
COMMON = Path("/home/user/Projects/NEXIAM/system/storage/app/private/icat-email-release-20261031-a6f19c/.activation-guard.lock")
JOURNAL = Path("/home/user/Projects/NEXIAM/system/.cache/publication-coordination-01a1813a.json")
APP_CHANGES = {"CMI_PREPARATION_ENABLED": "true", "CMI_PREPARATION_CONSUMERS": "1", "CMI_PREPARATION_WORKER_TIMEOUT_SECONDS": "240", "CMI_PREPARATION_PROVIDER_TIMEOUT_SECONDS": "120", "CMI_PREPARATION_COMMAND_DEADLINE_SECONDS": "180", "TABPFN_REGRESSION_TIMEOUT": "120", "CMI_COMMAND_DEADLINE_SECONDS": "180"}
CODE = (*b.CODE_DIRS, *b.CODE_FILES)


def require(ok, reason):
    if not ok:
        raise RuntimeError(reason)


def inspect(name):
    return b.inspect(name)


def present(name):
    p = subprocess.run(["docker", "inspect", PROJECT + "-" + name + "-1"], capture_output=True)
    return json.loads(p.stdout)[0] if p.returncode == 0 else None


def persist(root, state):
    b.save(root / "state.json", state)


def composition(recipe, *args):
    return b.run(["docker", "compose", "--project-directory", str(Path(recipe).parent), "-p", PROJECT, "-f", str(recipe), *args])


def recipe_write(path, doc):
    b.save(path, b.compose_literals(doc))


def render_current(value, name):
    labels = value["Config"]["Labels"]
    files = labels["com.docker.compose.project.config_files"].split(",")
    args = ["docker", "compose", "--project-directory", labels["com.docker.compose.project.working_dir"], "-p", PROJECT, "--profile", "*"]
    for filename in files:
        args += ["-f", filename]
    raw = json.loads(b.run(args + ["config", "--format", "json"]))
    b.assert_recipe_matches(value, raw, name)
    b.validate_host_policy(value, raw, name)
    return b.compose_runtime_values(raw), {f: b.file_sha(Path(f)) for f in files}


def overlay_definition(doc, name, value, overlays):
    result = copy.deepcopy(doc)
    definition = result["services"][name]
    definition["image"] = value["Image"]
    definition.pop("build", None)
    definition.pop("profiles", None)
    definition.pop("depends_on", None)
    definition["volumes"] = [m for m in definition.get("volumes", []) if not b.code_target(m["target"]) and m["target"] != "/var/www/html/public/build"]
    definition["volumes"] += [{"type": "bind", "source": str(source), "target": target, "read_only": True, "bind": {"create_host_path": False}} for target, source in overlays.items()]
    for logical, net in definition.get("networks", {}).items():
        actual = value["NetworkSettings"]["Networks"][result["networks"][logical]["name"]]
        net["ipv4_address"] = actual["IPAddress"]
    return result


def expected(value, overlays, changes=None):
    changed = copy.deepcopy(value)
    if changes:
        env = dict(x.split("=", 1) for x in changed["Config"]["Env"])
        env.update(changes)
        changed["Config"]["Env"] = [k + "=" + v for k, v in env.items()]
    return b.expected_runtime(changed, overlays)


def copy_effective(value, relative, target):
    source = b.effective_path(value, relative)
    if source.is_dir():
        shutil.copytree(source, target, symlinks=True)
    else:
        target.parent.mkdir(parents=True, exist_ok=True)
        shutil.copy2(source, target)
    prefix = "/var/www/html/" + relative + "/"
    for mount in sorted(value["Mounts"], key=lambda m: len(m["Destination"])):
        if mount["Destination"].startswith(prefix):
            child = target / mount["Destination"][len(prefix):]
            if child.is_dir() and not child.is_symlink():
                shutil.rmtree(child)
            elif child.exists() or child.is_symlink():
                child.unlink()
            child.parent.mkdir(parents=True, exist_ok=True)
            src = Path(mount["Source"])
            if src.is_dir():
                shutil.copytree(src, child, symlinks=True)
            else:
                shutil.copy2(src, child)


def protected():
    return b.protected_project()


def configuration_expression(name):
    php = r'''$all=config()->all();unset($all["admission_engine"]["cmi_preparation"],$all["queue"]["connections"]["cmi-preparation"]);if(ROLE==="app"){unset($all["admission_engine"]["tabfm_regression"]["timeout_seconds"],$all["admission_engine"]["tabfm_regression"]["command_deadline_seconds"]);}echo json_encode(["preserved_sha256"=>hash("sha256",json_encode($all,JSON_THROW_ON_ERROR)),"down"=>app()->isDownForMaintenance(),"cached"=>is_file(app()->getCachedConfigPath()),"provider_timeout"=>config("admission_engine.tabfm_regression.timeout_seconds"),"command_deadline"=>config("admission_engine.tabfm_regression.command_deadline_seconds"),"enabled"=>config("admission_engine.cmi_preparation.enabled"),"key_sha256"=>hash("sha256",(string)config("app.key"))],JSON_THROW_ON_ERROR);'''
    return php.replace("ROLE", json.dumps(name))


def configuration(name):
    return json.loads(b.php_probe(name, configuration_expression(name)))


def candidate_probe(plan, root):
    import shlex

    doc = b.compose_runtime_values(b.secure_json(Path(plan["services"]["app"]["candidate"])))
    definition = doc["services"]["app"]
    definition.pop("ports", None)
    for network in definition.get("networks", {}).values():
        for key in ("ipv4_address", "ipv6_address", "aliases"):
            network.pop(key, None)
    doc["services"] = {"app": definition}
    path = root / "candidate-probe.private.json"
    recipe_write(path, doc)
    php = 'require "vendor/autoload.php";$app=require "bootstrap/app.php";$app->make(Illuminate\\Contracts\\Console\\Kernel::class)->bootstrap();app(App\\AdmissionEngine\\Support\\CmiPreparationBudget::class)->assertEnabledAndCompatible();' + configuration_expression("app")
    script = "mkdir -p /tmp/nexiam-document-demo/cache /tmp/nexiam-document-demo/views && exec php -r " + shlex.quote(php)
    output = b.run(["docker", "compose", "-p", "nexiam-cmi-preparation-probe", "-f", str(path), "run", "--rm", "--no-deps", "--pull", "never", "--entrypoint", "sh", "app", "-c", script])
    result = json.loads(output)
    expected_config = plan["services"]["app"]["configuration"]
    require(result["preserved_sha256"] == expected_config["preserved_sha256"] and result["key_sha256"] == expected_config["key_sha256"], "candidate_configuration_would_change_unapproved_settings")
    require(result["enabled"] is True and result["provider_timeout"] == 120 and result["command_deadline"] == 180, "candidate_budget_configuration_invalid")
    result["plan_sha256"] = plan["plan_sha256"]
    b.save(root / "candidate-preflight.private.json", result)


def connection():
    return b.database_snapshot()["connection"]


def pg(plan, sql, database=None):
    conn = plan["prepared_database"]["connection"]
    args = ["docker", "exec", "-i", "-e", "PGPASSWORD=" + (conn["password"] or ""), plan["database_server"]["id"], "psql", "-X", "-v", "ON_ERROR_STOP=1", "-qAt", "-h", "127.0.0.1", "-U", conn["username"], "-d", database or conn["database"]]
    return b.run(args, input_bytes=sql.encode())


def data_fingerprint(plan, database=None):
    sql = r"""SELECT format($q$SELECT json_build_object('table',%L,'count',count(*),'digest',md5(coalesce(string_agg(md5(row_to_json(t)::text),'' ORDER BY md5(row_to_json(t)::text)),''))) FROM %I.%I t$q$,tablename,schemaname,tablename) FROM pg_tables WHERE schemaname='public' AND tablename NOT IN ('migrations','cmi_pair_works') ORDER BY tablename
\gexec
SELECT json_build_object('table','migrations','count',count(*),'digest',md5(coalesce(string_agg(md5(row_to_json(t)::text),'' ORDER BY md5(row_to_json(t)::text)),''))) FROM (SELECT * FROM migrations WHERE migration<>'2026_11_08_120000_create_cmi_pair_works_table') t;
"""
    output = pg(plan, sql, database).decode().splitlines()
    return {r["table"]: r for r in map(json.loads, output)}


def schema(plan):
    return json.loads(pg(plan, "SELECT json_build_object('ledger',(SELECT count(*) FROM migrations WHERE migration='2026_11_08_120000_create_cmi_pair_works_table'),'table',to_regclass('public.cmi_pair_works') IS NOT NULL);"))


def storage_fingerprint_code():
    return r'''$r=[];$it=new RecursiveIteratorIterator(new RecursiveDirectoryIterator("/snapshot",FilesystemIterator::SKIP_DOTS));foreach($it as $f){$p=substr($f->getPathname(),10);$r[$p]=$f->isLink()?["link",readlink($f->getPathname())]:["file",$f->getSize(),hash_file("sha256",$f->getPathname())];}ksort($r);echo json_encode($r,JSON_THROW_ON_ERROR);'''


def storage_fingerprint(plan, volume=None):
    role = plan["services"]["app"]
    mount = role["storage_mount"]
    source = volume or (mount.get("Name") if mount["Type"] == "volume" else mount["Source"])
    binding = "type=" + ("volume" if volume else mount["Type"]) + ",source=" + source + ",target=/snapshot,readonly"
    return json.loads(b.run(["docker", "run", "--rm", "--log-driver", "none", "--network", "none", "--read-only", "--cap-drop", "ALL", "--user", role["user"], "--mount", binding, "--entrypoint", "php", role["image"], "-r", storage_fingerprint_code()]))


def checkpoint(plan, root, state):
    directory = root / "checkpoint"
    if state.get("checkpoint"):
        receipt = b.secure_json(Path(state["checkpoint"]))
        require(all(b.file_sha(directory / name) == item["sha256"] for name, item in receipt["files"].items()), "retained_checkpoint_changed")
        return
    require(not directory.exists() or state.get("checkpoint_intent") == str(directory), "unowned_checkpoint_directory")
    state["checkpoint_intent"] = str(directory)
    persist(root, state)
    directory.mkdir(mode=0o700, exist_ok=True)
    require(pg(plan, "SELECT count(*) FROM pg_stat_activity WHERE datname=current_database() AND pid<>pg_backend_pid() AND backend_type='client backend';").decode().strip() == "0", "unfenced_database_clients_remain")
    conn = plan["prepared_database"]["connection"]
    env = {**os.environ, "PGPASSWORD": conn["password"] or ""}
    b.private_stream(["docker", "exec", "-e", "PGPASSWORD", plan["database_server"]["id"], "pg_dump", "-h", "127.0.0.1", "-U", conn["username"], "-d", conn["database"], "--format=custom", "--no-owner", "--no-acl", "--serializable-deferrable"], directory / "database.dump", env)
    role = plan["services"]["app"]
    mount = role["storage_mount"]
    source = mount.get("Name") if mount["Type"] == "volume" else mount["Source"]
    binding = "type=" + mount["Type"] + ",source=" + source + ",target=/snapshot,readonly"
    b.private_stream(["docker", "run", "--rm", "--log-driver", "none", "--network", "none", "--read-only", "--cap-drop", "ALL", "--user", role["user"], "--mount", binding, "--entrypoint", "tar", role["image"], "--numeric-owner", "-C", "/snapshot", "-czpf", "-", "."], directory / "storage.tar.gz")
    b.reserve(root)
    receipt = {"plan_sha256": plan["plan_sha256"], "writer_fenced": True, "database_clients": 0, "key_fingerprint": plan["prepared_database"]["key_fingerprint"], "files": {name: {"sha256": b.file_sha(directory / name), "bytes": (directory / name).stat().st_size} for name in ("database.dump", "storage.tar.gz")}, "automatic_data_restore": False, "binary_container_logging": "disabled"}
    b.save(directory / "receipt.private.json", receipt)
    state["checkpoint"] = str(directory / "receipt.private.json")
    persist(root, state)


def paired_proof(plan, root, state):
    b.reserve(root, 160 * 1024**2)
    checkpoint(plan, root, state)
    name = "cmi_preparation_pair_" + uuid.uuid4().hex[:16]
    conn = plan["prepared_database"]["connection"]
    created_db = False
    try:
        pg(plan, 'CREATE DATABASE "' + name + '";', "postgres")
        created_db = True
        command = ["docker", "exec", "-i", "-e", "PGPASSWORD=" + (conn["password"] or ""), plan["database_server"]["id"], "pg_restore", "-h", "127.0.0.1", "-U", conn["username"], "-d", name, "--no-owner", "--no-acl", "--exit-on-error"]
        with (root / "checkpoint/database.dump").open("rb") as source:
            result = subprocess.run(command, stdin=source, capture_output=True, timeout=180)
        require(result.returncode == 0, "paired_database_restore_failed")
        before = data_fingerprint(plan)
        require(before == data_fingerprint(plan, name), "paired_database_equality_failed")
        import shlex
        role = plan["services"]["app"]
        script = "tar --no-same-owner -xzpf - -C /snapshot && exec php -r " + shlex.quote(storage_fingerprint_code())
        with (root / "checkpoint/storage.tar.gz").open("rb") as source:
            result = subprocess.run(["docker", "run", "--rm", "-i", "--log-driver", "none", "--network", "none", "--read-only", "--cap-drop", "ALL", "--user", role["user"], "--memory", "1600m", "--memory-swap", "1600m", "--tmpfs", "/snapshot:rw,size=1200m,mode=0700,uid=1001,gid=1001", "--entrypoint", "sh", role["image"], "-c", script], stdin=source, capture_output=True, timeout=120)
        require(result.returncode == 0, "paired_storage_restore_failed")
        files = storage_fingerprint(plan)
        require(files == json.loads(result.stdout), "paired_storage_equality_failed")
        receipt = {"plan_sha256": plan["plan_sha256"], "database_tables": len(before), "storage_files": len(files), "database_equal": True, "storage_equal": True, "key_sha256": plan["prepared_database"]["key_fingerprint"], "data_sha256": b.digest(before), "storage_sha256": b.digest(files)}
        b.save(root / "paired-recovery.private.json", receipt)
        state["paired_verified"] = True
        state["before_data"] = before
        persist(root, state)
    finally:
        if created_db:
            pg(plan, 'DROP DATABASE "' + name + '";', "postgres")


def prepare(args, root):
    require(not root.exists(), "fresh_release_root_required")
    require(args.authority and args.source_commit and args.build, "authority_source_build_required")
    commit = b.run(["git", "-C", args.repo, "rev-parse", args.source_commit + "^{commit}"]).decode().strip()
    authority = b.secure_json(Path(args.authority))
    require(authority.get("selected") == "Extend guarded publisher; deploy now" and authority.get("bulk_inference") is False and authority.get("preserve_live_data") is True, "exact_founder_operational_authority_required")
    require(present(WORKER) is None, "new_worker_already_exists")
    root.mkdir(mode=0o700)
    b.reserve(root, 900 * 1024**2)
    targets = {name: inspect(name) for name in ROLES}
    require(all(c["State"]["Running"] for c in targets.values()), "all_current_roles_must_run")
    b.validate_worker(targets["queue"])
    payload = root / "source"
    payload.mkdir(mode=0o755)
    archive = b.run(["git", "-C", args.repo, "archive", commit, *["system/" + p for p in CODE]])
    with tarfile.open(fileobj=io.BytesIO(archive)) as tar:
        for member in tar.getmembers():
            if member.name == "system" and member.isdir():
                continue
            require(member.name.startswith("system/") and not member.issym() and not member.islnk(), "unsafe_committed_source_archive")
            member.name = member.name.removeprefix("system/")
            if member.name:
                tar.extract(member, payload, filter="data")
    source_rows = b.tree_rows(payload)
    build = Path(args.build).resolve()
    require((build / "manifest.json").is_file(), "built_frontend_manifest_required")
    assets = root / "assets"
    assets.mkdir(mode=0o755)
    for value in targets.values():
        for relative, source in b.asset_entries(value):
            dest = assets / relative
            dest.parent.mkdir(parents=True, exist_ok=True)
            if dest.exists():
                require(b.file_sha(dest) == b.file_sha(source), "incumbent_asset_collision")
            else:
                shutil.copy2(source, dest)
    for row in b.tree_rows(build):
        relative = row["path"]
        source = build / relative
        dest = assets / relative
        if relative == "manifest.json":
            continue
        dest.parent.mkdir(parents=True, exist_ok=True)
        if dest.exists():
            require(b.file_sha(dest) == b.file_sha(source), "candidate_asset_collision")
        else:
            shutil.copy2(source, dest)
    shutil.copy2(build / "manifest.json", assets / "manifest.json")
    overlays = {"/var/www/html/" + p: str(payload / p) for p in CODE}
    overlays["/var/www/html/public/build"] = str(assets)
    services = {}
    for name, value in targets.items():
        doc, recipe_hashes = render_current(value, name)
        rollback_source = root / ("rollback-source-" + name)
        rollback_source.mkdir(mode=0o755)
        for relative in CODE:
            copy_effective(value, relative, rollback_source / relative)
        rollback_assets = root / ("rollback-assets-" + name)
        shutil.copytree(assets, rollback_assets, copy_function=os.link)
        (rollback_assets / "manifest.json").unlink()
        shutil.copy2(b.effective_path(value, "public/build/manifest.json"), rollback_assets / "manifest.json")
        rollback_overlays = {"/var/www/html/" + p: str(rollback_source / p) for p in CODE}
        rollback_overlays["/var/www/html/public/build"] = str(rollback_assets)
        candidate = overlay_definition(doc, name, value, overlays)
        rollback = overlay_definition(doc, name, value, rollback_overlays)
        if name == "app":
            candidate["services"][name].setdefault("environment", {}).update(APP_CHANGES)
        for kind, content in (("candidate", candidate), ("rollback", rollback)):
            recipe_write(root / (kind + "-" + name + ".private.json"), content)
        storage = next(m for m in value["Mounts"] if m["Destination"] == "/var/www/html/storage")
        services[name] = {"id": value["Id"], "baseline_runtime": b.digest(b.normal(value)), "candidate_runtime": expected(value, overlays, APP_CHANGES if name == "app" else None), "rollback_runtime": expected(value, rollback_overlays), "candidate": str(root / ("candidate-" + name + ".private.json")), "rollback": str(root / ("rollback-" + name + ".private.json")), "original_mounts": value["Mounts"], "original_recipes": recipe_hashes, "storage_mount": storage, "image": value["Image"], "user": value["Config"]["User"], "stop_timeout": value["Config"].get("StopTimeout", 120), "configuration": configuration(name), "source_guard": b.source_guard(value)}
        require(not services[name]["configuration"]["down"] and not services[name]["configuration"]["cached"], "uncached_unfenced_predecessor_required")
        if name == "queue":
            worker_doc = copy.deepcopy(candidate)
    template = worker_doc["services"].pop("queue")
    worker_args = "php artisan queue:work --queue=cmi-preparation --sleep=1 --tries=1 --timeout=240"
    original_command = targets["queue"]["Config"]["Cmd"]
    if len(original_command) == 3 and original_command[:2] in (["sh", "-c"], ["/bin/sh", "-c"]):
        wrapper = original_command[2].split("php artisan queue:work", 1)[0]
        template["command"] = [*original_command[:2], wrapper + worker_args]
    else:
        template["command"] = worker_args.split()
    b.validate_worker({"Config": {"Entrypoint": targets["queue"]["Config"]["Entrypoint"], "Cmd": template["command"]}})
    template["stop_grace_period"] = "270s"
    template["deploy"] = {"replicas": 1}
    template["environment"] = dict(x.split("=", 1) for x in targets["app"]["Config"]["Env"])
    template["environment"].update(APP_CHANGES)
    template["environment"]["QUEUE_CONNECTION"] = "cmi-preparation"
    template.pop("container_name", None)
    template.pop("hostname", None)
    template["labels"] = {"nexiam.cmi.preparation.release": root.name}
    template["healthcheck"] = {"test": ["CMD-SHELL", "pgrep -f 'queue:work.*cmi-preparation' >/dev/null"], "interval": "10s", "timeout": "3s", "retries": 5}
    for net in template.get("networks", {}).values():
        for key in ("ipv4_address", "ipv6_address", "aliases"):
            net.pop(key, None)
        net["aliases"] = [WORKER]
    worker_doc["services"] = {WORKER: template}
    recipe_write(root / "candidate-worker.private.json", worker_doc)
    snapshot = b.database_snapshot()
    require(snapshot["connection"]["database"] == "document_submission_demo", "exact_live_database_required")
    plan = {"format": "cmi-preparation-operational-release-v1", "source_commit": commit, "operator_sha256": b.file_sha(Path(__file__)), "library_sha256": b.file_sha(Path(b.__file__)), "authority": str(Path(args.authority).resolve()), "authority_sha256": b.file_sha(Path(args.authority)), "services": services, "worker_recipe": str(root / "candidate-worker.private.json"), "worker_definition": template, "protected": protected(), "prepared_database": snapshot, "database_server": b.database_container(snapshot), "source_rows": source_rows, "assets_rows": b.tree_rows(assets), "manifest_sha256": b.file_sha(assets / "manifest.json"), "migration_sha256": b.file_sha(payload / MIGRATION), "created_at": time.time()}
    plan["initial_schema"] = schema(plan)
    require(plan["initial_schema"] in ({"ledger": 0, "table": False}, {"ledger": 1, "table": True}), "inconsistent_pair_work_schema")
    plan["file_guards"] = {str(p): b.file_sha(p) for p in root.glob("*.private.json")}
    plan["plan_sha256"] = b.digest(plan)
    b.save(root / "plan.json", plan)
    persist(root, {"phase": "prepared", "plan_sha256": plan["plan_sha256"], "created": {}, "fenced": False})
    return {"phase": "prepared", "plan_sha256": plan["plan_sha256"], "commit": commit}


def verify_plan(root, reviewed):
    plan = b.secure_json(root / "plan.json")
    claim = plan.pop("plan_sha256")
    require(claim == reviewed == b.digest(plan), "reviewed_plan_identity_mismatch")
    plan["plan_sha256"] = claim
    require(plan["operator_sha256"] == b.file_sha(Path(__file__)) and plan["library_sha256"] == b.file_sha(Path(b.__file__)), "publisher_code_changed")
    require(b.file_sha(Path(plan["authority"])) == plan["authority_sha256"], "authority_changed")
    for filename, sha in plan["file_guards"].items():
        require(b.file_sha(Path(filename)) == sha, "recipe_changed")
    require(b.tree_rows(root / "source") == plan["source_rows"] and b.tree_rows(root / "assets") == plan["assets_rows"], "sealed_payload_changed")
    return plan


def baseline_check(plan):
    b.reserve(Path(plan["services"]["app"]["candidate"]).parent)
    b.check_protected(plan)
    require(present(WORKER) is None, "foreign_preparation_worker_exists")
    for name, role in plan["services"].items():
        value = inspect(name)
        require(value["Id"] == role["id"] and value["State"]["Running"] and b.digest(b.normal(value)) == role["baseline_runtime"], "predecessor_runtime_drift:" + name)
        require(b.source_guard(value) == role["source_guard"] and configuration(name) == role["configuration"], "predecessor_source_or_configuration_drift:" + name)
        for filename, sha in role["original_recipes"].items():
            require(b.file_sha(Path(filename)) == sha, "predecessor_recipe_drift")
    tam_control(plan, "read")


def known_targets(plan, state):
    b.check_protected(plan)
    for name in ROLES:
        value = present(name)
        if value is None:
            require(state.get("fenced") is True and name in state.get("pending", {}), "owned_role_missing:" + name)
            continue
        permitted = [plan["services"][name]["id"], state.get("created", {}).get(name)]
        require(value["Id"] in permitted or name in state.get("pending", {}) and value["Config"]["Labels"].get("nexiam.cmi.preparation.plan") == plan["plan_sha256"], "unknown_target_generation:" + name)
    worker = present(WORKER)
    if worker:
        require(worker["Id"] == state.get("created", {}).get(WORKER) or WORKER in state.get("pending", {}) and worker["Config"]["Labels"].get("nexiam.cmi.preparation.plan") == plan["plan_sha256"], "foreign_worker_generation")


def stop(name, timeout):
    value = present(name)
    if value and value["State"]["Running"]:
        b.run(["docker", "stop", "--time", str(timeout), value["Id"]])
        value = inspect(name)
    if value:
        require(not value["State"]["Running"] and value["State"]["ExitCode"] != 137 and not value["State"].get("OOMKilled"), "uncertain_service_stop:" + name)


def create(plan, root, state, name, generation, start):
    path = Path(plan["worker_recipe"]) if name == WORKER else Path(plan["services"][name][generation])
    # Add a plan-bound label to a separate sealed recipe; leave the captured recipe immutable.
    stamped = root / (generation + "-" + name + ".stamped.json")
    doc = b.compose_runtime_values(b.secure_json(path))
    doc["services"][name].setdefault("labels", {})["nexiam.cmi.preparation.plan"] = plan["plan_sha256"]
    recipe_write(stamped, doc)
    state["creating"] = name
    state.setdefault("pending", {})[name] = generation
    persist(root, state)
    composition(stamped, "up", "--no-start", "--no-deps", "--no-build", "--pull", "never", "--force-recreate", name)
    value = inspect(name)
    state["created"][name] = value["Id"]
    state.pop("creating", None)
    state["pending"].pop(name, None)
    persist(root, state)
    if name != WORKER:
        require(b.digest(b.normal(value)) == plan["services"][name][generation + "_runtime"], "created_role_semantics_changed:" + name)
    else:
        require(value["Config"]["Cmd"] == doc["services"][name]["command"] and value["Image"] == plan["services"]["queue"]["image"], "worker_process_or_image_changed")
        require(not value["HostConfig"]["Privileged"] and not value["HostConfig"]["PortBindings"], "worker_privileges_or_ports_changed")
        actual_env = dict(x.split("=", 1) for x in value["Config"]["Env"])
        require(actual_env == plan["worker_definition"]["environment"], "worker_environment_changed")
    if start:
        b.run(["docker", "start", value["Id"]])


def tam_control(plan, action, owned=False):
    role = plan["services"]["app"]
    mount = role["storage_mount"]
    source = mount.get("Name") if mount["Type"] == "volume" else mount["Source"]
    binding = "type=" + mount["Type"] + ",source=" + source + ",target=/snapshot"
    if action == "read":
        binding += ",readonly"
    php = '$action=' + json.dumps(action) + ';$owned=' + json.dumps(owned) + ';$token=' + json.dumps("CMI preparation " + plan["plan_sha256"] + "\n") + ';'
    php += r'''$p="/snapshot/app/private/research-tam/collection-paused";if(is_link($p)||!is_dir(dirname($p))){throw new RuntimeException("Invalid TAM pause binding");}if($action==="read"){echo json_encode(["exists"=>is_file($p)]);return;}if($action==="remove"){if(!$owned){echo "{}";return;}if(!is_file($p)||file_get_contents($p)!==$token){throw new RuntimeException("TAM pause ownership lost");}if(!unlink($p)){throw new RuntimeException("TAM unpause failed");}echo "{}";return;}if(is_file($p)){if($owned&&file_get_contents($p)!==$token){throw new RuntimeException("TAM pause ownership lost");}echo json_encode(["owned"=>file_get_contents($p)===$token]);return;}$f=fopen($p,"x");if($f===false){throw new RuntimeException("Concurrent TAM pause refused");}try{if(fwrite($f,$token)!==strlen($token)||!fflush($f)||!fsync($f)){throw new RuntimeException("Durable TAM pause failed");}}finally{fclose($f);}echo json_encode(["owned"=>true]);'''
    return json.loads(b.run(["docker", "run", "--rm", "--network", "none", "--read-only", "--cap-drop", "ALL", "--user", role["user"], "--mount", binding, "--entrypoint", "php", role["image"], "-r", php]))


def pause_tam(plan, root, state):
    state["tam_intent"] = True
    persist(root, state)
    result = tam_control(plan, "create", state.get("tam_owned", False))
    state["tam_owned"] = result["owned"]
    persist(root, state)


def unpause_tam(plan, state):
    tam_control(plan, "remove", state.get("tam_owned", False))


def verify_held(plan, name, generation):
    config = configuration(name)
    old = plan["services"][name]["configuration"]
    require(config["down"] and config["preserved_sha256"] == old["preserved_sha256"] and config["key_sha256"] == old["key_sha256"], "protected_configuration_or_fence_changed:" + name)
    expected_manifest = plan["manifest_sha256"] if generation == "candidate" else b.file_sha(Path(plan["services"][name]["rollback"]).parent / ("rollback-assets-" + name) / "manifest.json")
    require(b.file_sha(b.effective_path(inspect(name), "public/build/manifest.json")) == expected_manifest, "manifest_mismatch:" + name)


def switch(plan, root, generation):
    state = b.secure_json(root / "state.json")
    require(state["plan_sha256"] == plan["plan_sha256"], "state_plan_mismatch")
    if state["phase"] == "prepared":
        require(generation == "candidate", "no_recovery_needed")
        baseline_check(plan)
        receipt = b.secure_json(root / "candidate-preflight.private.json")
        require(receipt.get("plan_sha256") == plan["plan_sha256"], "fresh_candidate_preflight_required")
        require(not b.storage_control(plan, "read")["exists"], "foreign_restore_marker")
    else:
        require(state["phase"] not in ("live", "recovered"), "completed_release_not_replayed")
    known_targets(plan, state)
    try:
        app = present("app")
        if app is None or not app["State"]["Running"]:
            require(state.get("fenced") is True, "stopped_app_requires_durable_owned_fence")
            marker = b.storage_control(plan, "read")
            if marker["exists"]:
                token = "cmi-preparation:" + plan["plan_sha256"]
                require(marker["token"] == token, "foreign_restore_marker")
                maintenance = present("document-maintenance")
                if maintenance and maintenance["State"]["Running"]:
                    result = subprocess.run(["docker", "wait", maintenance["Id"]], capture_output=True, timeout=240)
                    require(result.returncode == 0 and result.stdout.decode().strip() == "1", "maintenance_drain_not_confirmed")
                b.storage_control(plan, "remove", token)
            b.storage_control(plan, "fenced")
            if app is None:
                create(plan, root, state, "app", generation, True)
            else:
                b.run(["docker", "start", app["Id"]])
        pause_tam(plan, root, state)
        state["fence_intent"] = True
        persist(root, state)
        b.run(["docker", "exec", PROJECT + "-app-1", "php", "artisan", "down", "--retry=5", "--no-interaction"])
        state["fenced"] = True
        state["phase"] = "fencing"
        persist(root, state)
        stop(WORKER, 270)
        b.drain_queue(plan["services"]["queue"]["stop_timeout"])
        stop("queue", plan["services"]["queue"]["stop_timeout"])
        token = "cmi-preparation:" + plan["plan_sha256"]
        marker = b.storage_control(plan, "read")
        require(not marker["exists"] or marker["token"] == token, "foreign_restore_marker")
        maintenance = present("document-maintenance")
        if maintenance and maintenance["State"]["Running"]:
            state["maintenance_token"] = token
            persist(root, state)
            b.storage_control(plan, "create", token)
            result = subprocess.run(["docker", "wait", maintenance["Id"]], capture_output=True, timeout=240)
            require(result.returncode == 0 and result.stdout.decode().strip() == "1", "maintenance_drain_not_confirmed")
        stop("document-maintenance", 30)
        b.storage_control(plan, "remove", token)
        if not state.get("paired_verified"):
            stop("app", 30)
            paired_proof(plan, root, state)
        else:
            state["before_data"] = data_fingerprint(plan)
            persist(root, state)
            stop("app", 30)
        create(plan, root, state, "app", generation, True)
        verify_held(plan, "app", generation)
        if generation == "candidate":
            require(b.file_sha(root / "source" / MIGRATION) == plan["migration_sha256"], "migration_bytes_changed")
            current = schema(plan)
            if current == {"ledger": 0, "table": False}:
                state["phase"] = "migration-intent"
                persist(root, state)
                b.run(["docker", "exec", "-e", "PGOPTIONS=-c lock_timeout=5s -c statement_timeout=30s", PROJECT + "-app-1", "php", "artisan", "migrate", "--path=" + MIGRATION, "--force", "--no-interaction"])
            require(schema(plan) == {"ledger": 1, "table": True}, "additive_pair_work_schema_missing")
            require(pg(plan, "SELECT count(*) FROM cmi_pair_works;").decode().strip() == "0", "unexpected_pair_work_before_first_start")
            require(pg(plan, "SELECT count(*) FROM jobs WHERE queue='cmi-preparation';").decode().strip() == "0", "preexisting_preparation_jobs_require_separate_review")
            b.php_probe("app", 'app(App\\AdmissionEngine\\Support\\CmiPreparationBudget::class)->assertEnabledAndCompatible();echo "budget-ok";')
        require(data_fingerprint(plan) == state["before_data"], "protected_database_rows_changed")
        create(plan, root, state, "document-maintenance", generation, False)
        create(plan, root, state, "queue", generation, True)
        verify_held(plan, "queue", generation)
        if generation == "candidate":
            create(plan, root, state, WORKER, generation, False)
        elif present(WORKER):
            require(present(WORKER)["Id"] == state["created"].get(WORKER), "foreign_worker_recovery")
            b.run(["docker", "rm", present(WORKER)["Id"]])
        known_targets(plan, state)
        state["phase"] = "preopen-held"
        persist(root, state)
        b.run(["docker", "exec", PROJECT + "-app-1", "curl", "-fsS", "http://127.0.0.1:8000/up"])
        state["reopen_intent"] = True
        persist(root, state)
        b.run(["docker", "exec", PROJECT + "-app-1", "php", "artisan", "up", "--no-interaction"])
        b.run(["docker", "start", state["created"]["document-maintenance"]])
        if generation == "candidate":
            b.run(["docker", "start", state["created"][WORKER]])
            deadline = time.monotonic() + 75
            while time.monotonic() < deadline:
                worker = inspect(WORKER)
                if worker["State"].get("Health", {}).get("Status") == "healthy":
                    break
                require(worker["State"]["Running"], "preparation_worker_exited")
                time.sleep(1)
            require(inspect(WORKER)["State"].get("Health", {}).get("Status") == "healthy", "preparation_worker_unhealthy")
        unpause_tam(plan, state)
        state.update(phase="live" if generation == "candidate" else "recovered", fenced=False, reopen_intent=False, generation=generation)
        persist(root, state)
        return {"phase": state["phase"], "source_commit": plan["source_commit"], "manifest_sha256": plan["manifest_sha256"], "services": state["created"], "paired_verified": state["paired_verified"]}
    except BaseException:
        if not state.get("fence_intent") and not state.get("created"):
            unpause_tam(plan, state)
            state["phase"] = "preflight-held"
            persist(root, state)
            raise
        try:
            value = present("app")
            if value and value["State"]["Running"] and value["Id"] in (plan["services"]["app"]["id"], state["created"].get("app")):
                b.run(["docker", "exec", value["Id"], "php", "artisan", "down", "--retry=5", "--no-interaction"])
            stop(WORKER, 270)
            stop("queue", plan["services"]["queue"]["stop_timeout"])
            state["phase"] = "fenced-failed"
        except Exception:
            state["phase"] = "failure-fence-unconfirmed"
        persist(root, state)
        raise


def main():
    parser = argparse.ArgumentParser(description=__doc__)
    parser.add_argument("action", choices=("prepare", "check", "activate", "resume", "recover", "status"))
    parser.add_argument("--release-root", required=True)
    parser.add_argument("--repo", default=str(Path(__file__).resolve().parents[2]))
    parser.add_argument("--source-commit")
    parser.add_argument("--build")
    parser.add_argument("--authority")
    parser.add_argument("--review-sha")
    parser.add_argument("--confirm-authorized-live-release", action="store_true")
    args = parser.parse_args()
    root = Path(args.release_root).resolve()
    require(root.name.startswith("release-cmi-preparation-") and root.parent.is_dir(), "exact_owned_release_directory_required")
    require(not root.is_symlink(), "release_root_symlink_refused")
    locks = []
    try:
        for path in (COMMON, root.parent / ".cmi-preparation-publication.lock"):
            fd = os.open(path, os.O_CREAT | os.O_RDWR | os.O_NOFOLLOW, 0o600)
            fcntl.flock(fd, fcntl.LOCK_EX | fcntl.LOCK_NB)
            locks.append(fd)
        if args.action == "prepare":
            result = prepare(args, root)
        elif args.action == "status":
            result = b.secure_json(root / "state.json")
        else:
            require(args.review_sha, "reviewed_plan_required")
            plan = verify_plan(root, args.review_sha)
            if args.action == "check":
                baseline_check(plan)
                fingerprint = data_fingerprint(plan)
                candidate_probe(plan, root)
                baseline_check(plan)
                result = {"phase": "preflight-passed", "live_mutation": False, "database_tables_read": len(fingerprint), "candidate_budget_verified": True}
            else:
                require(args.confirm_authorized_live_release, "explicit_founder_live_authority_required")
                journal = b.load(JOURNAL)
                key = "cmi_preparation_operational_" + plan["source_commit"][:12]
                old = journal.get(key)
                require(old is None or old.get("plan_sha256") == plan["plan_sha256"], "coordination_window_conflict")
                journal[key] = {"plan_sha256": plan["plan_sha256"], "source_commit": plan["source_commit"], "authority_sha256": plan["authority_sha256"], "state": "publication-in-progress", "no_bulk_inference": True}
                b.save(JOURNAL, journal)
                result = switch(plan, root, "rollback" if args.action == "recover" else "candidate")
                journal = b.load(JOURNAL)
                journal[key]["state"] = result["phase"]
                b.save(JOURNAL, journal)
        print(json.dumps(result))
    finally:
        for fd in reversed(locks):
            os.close(fd)


if __name__ == "__main__":
    try:
        main()
    except Exception as exc:
        print(json.dumps({"status": "held", "reason": str(exc)}))
        raise SystemExit(1)
