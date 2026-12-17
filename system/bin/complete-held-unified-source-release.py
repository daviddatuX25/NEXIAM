#!/usr/bin/env python3
"""Complete one reviewed pre-start migration hold; never restart an activation."""
from __future__ import annotations

import argparse
import hashlib
import json
import os
from pathlib import Path
import runpy
import shlex
import signal
import stat
import sys


def main() -> None:
    os.umask(0o077)
    parser = argparse.ArgumentParser(description=__doc__)
    parser.add_argument('--release', required=True)
    parser.add_argument('--plan-sha256', required=True)
    parser.add_argument('--held-state-sha256', required=True)
    parser.add_argument('--script-sha256', required=True)
    parser.add_argument('--confirm-exclusive-writer-publisher-window', action='store_true')
    parser.add_argument('--confirm-reviewed-prestart-completion', action='store_true')
    args = parser.parse_args()
    release = Path(os.path.abspath(args.release))
    if release.parent != Path(__file__).absolute().parent.parent / '.cache':
        raise RuntimeError('Release is not in the isolated private cache')
    if hashlib.sha256(Path(__file__).read_bytes()).hexdigest() != args.script_sha256:
        raise RuntimeError('Reviewed completion script changed')
    p = runpy.run_path(str(release / 'source/bin/publish-unified-source-release.py'), run_name='frozen_held_release_completion')
    require = p['require']
    p['no_links'](release)
    p['secure_file'](release / 'plan.private.json')
    require(p['sha'](release / 'plan.private.json') == args.plan_sha256, 'Reviewed plan changed')
    plan = json.loads(p['regular_bytes'](release / 'plan.private.json'))
    require(args.confirm_exclusive_writer_publisher_window and args.confirm_reviewed_prestart_completion, 'Explicit reviewed completion window is required')
    with p['catch_termination'](), p['locks'](release):
        require(p['sha'](release / 'state.private.json') == args.held_state_sha256, 'Held journal changed; completion is single-attempt')
        state = p['load_state'](release)
        require(state['plan_sha256'] == args.plan_sha256 and state['phase'] == 'filename-migrating' and state.get('failure_held') is True, 'Not the reviewed migration hold')
        require(state.get('generation') == 'candidate' and not state.get('creating') and not state.get('rollback_ids') and not state.get('unconfirmed_stops'), 'Generation or containment boundary changed')
        require(set(state.get('candidate_ids', {})) == set(p['SERVICES']), 'Candidate identity set is incomplete')
        require(not state.get('filename_migration_applied') and not state.get('published_schedule_migration_applied'), 'A migration was already recorded')
        p['inputs'](plan)
        for source, expected in plan['live_source_pins'].items():
            require(p['digest'](p['tree'](Path(source), plan['live_source_exclusions'][source])) == expected, 'Incumbent source preimage changed during the hold')
        for service in p['SERVICES']:
            current = p['current'](service)
            require(current['Id'] == state['candidate_ids'][service], 'Candidate identity changed')
            p['validate_runtime'](current, service, plan, 'candidate', False)
            root = Path(plan['services'][service]['candidate']['mounts'][p['ROOT']]['source'])
            targets = {p['ROOT'] + '/bootstrap/cache'}
            for target, mount in plan['services'][service]['candidate']['mounts'].items():
                if target != p['ROOT'] and (mount['type'] == 'volume' or Path(mount['source']).is_dir()):
                    targets.add(target)
            baseline = json.loads(p['regular_bytes'](release / (service + '.incumbent.inspect.private.json')))
            targets.update(target for target in baseline['HostConfig'].get('Tmpfs', {}) if target.startswith(p['ROOT'] + '/'))
            for target in targets:
                require(target.startswith(p['ROOT'] + '/') and '..' not in Path(target).parts, 'Unexpected nested mount target')
                directory = root / target[len(p['ROOT']) + 1:]
                p['no_links'](directory)
                info = directory.stat()
                require(stat.S_ISDIR(info.st_mode) and info.st_uid == os.getuid() and stat.S_IMODE(info.st_mode) & 0o500 == 0o500, 'Missing or unreadable owned directory mountpoint')
        ids = p['run'](['docker', 'ps', '-aq', '--filter', 'label=com.docker.compose.project=' + p['PROJECT']], 'One-off identity inventory').decode().split()
        require(not any(str((p['inspect'](identifier)['Config'].get('Labels') or {}).get('com.docker.compose.oneoff', '')).lower() == 'true' for identifier in ids), 'A leftover one-off requires recovery')
        require(not p['schema']() and not p['exam_schema'](), 'Both exact additions and ledgers must still be absent')
        require(p['no_clients']() and p['idle']() and p['managed_quiet'](), 'Writer/claim/managed closure is not proven')
        counts = json.loads(p['psql'](p['OBS']['managed_counts_sql']()))
        require(counts == state['managed_unresolved_checkpoint'] and all(value == 0 for value in counts.values()), 'Managed checkpoint changed')
        checkpoint = json.loads(p['psql']("SELECT json_build_object('print_high_water',COALESCE((SELECT MAX(id) FROM print_jobs),0),'failed_queue_rows',(SELECT count(*) FROM failed_jobs),'custody_entries',(SELECT count(*) FROM storage_preservation_custody_entries))::text"))
        require(checkpoint == state['checkpoint'], 'Fenced data checkpoint changed')
        recipe = plan['services']['app']['candidate']
        marker_bytes = p['compose'](recipe, ['run', '--rm', '-T', '--no-deps', '--pull', 'never', '--entrypoint', 'php', 'app', '-r', p['MARKERS_PHP']])
        require(json.loads(marker_bytes) == plan['markers'], 'Shared maintenance/restore markers changed')
        require(p['no_clients']() and p['idle'](), 'Marker reader did not close cleanly')
        p['private_write'](release / 'pre-completion-held-state.private.json', p['regular_bytes'](release / 'state.private.json'))
        state['reviewed_prestart_completion'] = {'held_state_sha256': args.held_state_sha256, 'script_sha256': args.script_sha256, 'original_failure_preserved': True, 'status': 'started'}
        state['phase'] = 'reviewed-completion-fenced'
        p['save_state'](release, state)
        try:
            for kind, path_key, digest_key, schema_function, state_key in [
                ('filename', 'MIGRATION_PATH', 'MIGRATION_SHA', 'schema', 'filename_migration_applied'),
                ('published-schedule', 'EXAM_MIGRATION_PATH', 'EXAM_MIGRATION_SHA', 'exam_schema', 'published_schedule_migration_applied'),
            ]:
                require(p['sha'](release / 'source' / p[path_key]) == p[digest_key], 'Approved migration source changed')
                require(p['no_clients']() and p['idle'](), 'Complete fence was lost before migration')
                state['phase'] = kind + '-migrating'
                p['save_state'](release, state)
                command = 'mkdir -p ' + ' '.join(shlex.quote(directory) for directory in plan['services']['app']['cache_directories']) + ' && exec php artisan migrate --force --no-interaction --path=' + shlex.quote(p[path_key])
                output = p['compose'](recipe, ['run', '--rm', '-T', '--no-deps', '--pull', 'never', '-e', 'PGOPTIONS=-c lock_timeout=5s -c statement_timeout=30s', '--entrypoint', 'sh', 'app', '-c', command])
                p['private_write'](release / (kind + '-migration-completion.private.log'), output)
                p['wait_gate'](p['no_clients'], 120, 'Migration client closure')
                require(p[schema_function]() and p['idle'](), 'Exact migration/ledger or quiescence postcondition failed')
                state[state_key] = True
                p['save_state'](release, state)
            require(p['schema']() and p['exam_schema'](), 'Both approved additions are required before startup')
            p['start_generation']('candidate', state, plan, release)
            state['failure_held'] = False
            state['reviewed_prestart_completion']['status'] = 'resolved-candidate-live'
            p['save_state'](release, state)
            print(json.dumps({'status': state['phase'], 'source_commit': plan['commit'], 'completion': 'reviewed-prestart-recovery', 'database_storage': 'preserved'}, sort_keys=True))
        except (Exception, KeyboardInterrupt):
            signal.signal(signal.SIGINT, signal.SIG_IGN)
            signal.signal(signal.SIGTERM, signal.SIG_IGN)
            unconfirmed = []
            for service in ('app', 'document-maintenance'):
                try:
                    p['stop'](service, state, plan, release)
                except (Exception, KeyboardInterrupt):
                    unconfirmed.append(service)
            state['failure_held'] = True
            state['unconfirmed_stops'] = unconfirmed
            queue = p['current']('queue')
            state['reviewed_prestart_completion']['status'] = 'held'
            state['reviewed_prestart_completion']['queue_state'] = {'id': queue['Id'], 'running': queue['State']['Running'], 'exit_code': queue['State']['ExitCode']}
            p['save_state'](release, state)
            raise RuntimeError('Completion held; inspect the protected journal and use matched frozen recovery tools') from None


if __name__ == '__main__':
    try:
        main()
    except (Exception, KeyboardInterrupt):
        print('REFUSED: reviewed pre-start completion did not finish; private state is retained.', file=sys.stderr)
        raise SystemExit(1)
