#!/usr/bin/env python3
"""Check or recover an existing release with its exact frozen publisher tools."""
from __future__ import annotations

import argparse
import hashlib
import json
import os
from pathlib import Path
import runpy
import stat
import sys


def main() -> None:
    os.umask(0o077)
    parser = argparse.ArgumentParser(description=__doc__)
    parser.add_argument('action', choices=('check', 'rollback', 'drain-worker'))
    parser.add_argument('--release', required=True)
    parser.add_argument('--plan-sha256', required=True)
    parser.add_argument('--confirm-exclusive-writer-publisher-window', action='store_true')
    parser.add_argument('--confirm-reviewed-recovery-rehearsal', action='store_true')
    parser.add_argument('--idle-timeout', type=int, default=1800)
    parser.add_argument('--worker-generation', choices=('candidate', 'rollback'), default='rollback')
    parser.add_argument('--confirm-compatible-worker-generation', action='store_true')
    args = parser.parse_args()
    system = Path(__file__).absolute().parent.parent
    release = Path(os.path.abspath(args.release))
    if release.parent != system / '.cache' or args.idle_timeout <= 0:
        raise ValueError('Invalid isolated release namespace or deadline')
    plan_path = release / 'plan.private.json'
    for item in (release, plan_path):
        if any(part.is_symlink() for part in (item, *item.parents)):
            raise ValueError('Linked release input refused')
        info = item.stat()
        if info.st_uid != os.getuid() or stat.S_IMODE(info.st_mode) != (0o700 if item == release else 0o600):
            raise ValueError('Release input ownership or private mode changed')
    plan_bytes = plan_path.read_bytes()
    if hashlib.sha256(plan_bytes).hexdigest() != args.plan_sha256:
        raise ValueError('Explicit reviewed plan digest differs')
    plan = json.loads(plan_bytes)
    frozen_bin = release / 'source/bin'
    for name, expected in plan['tool_sha256'].items():
        if name not in {'publish-unified-source-release.py', 'inspect-unified-source-release.py'}:
            raise ValueError('Unexpected frozen tool')
        path = frozen_bin / name
        if any(part.is_symlink() for part in (path, *path.parents)):
            raise ValueError('Linked frozen tool refused')
        if hashlib.sha256(path.read_bytes()).hexdigest() != expected:
            raise ValueError('Frozen tool digest changed')
    if set(plan['tool_sha256']) != {'publish-unified-source-release.py', 'inspect-unified-source-release.py'}:
        raise ValueError('Frozen tool set is incomplete')
    p = runpy.run_path(str(frozen_bin / 'publish-unified-source-release.py'), run_name='matched_frozen_release_operation')
    # Relocation changes __file__; retain frozen HERE hashes but restore the same,
    # already validated operations namespace used when this plan was prepared.
    p['operate'].__globals__['SYSTEM'] = system
    p['SYSTEM'] = system
    if args.action == 'check':
        with p['locks'](release):
            state = p['load_state'](release)
            p['require'](state['plan_sha256'] == args.plan_sha256, 'Plan/journal identity differs')
            p['require'](state['phase'] in {'candidate-live', 'rollback-live'}, 'No completed live generation to check')
            p['inputs'](plan)
            generation = 'candidate' if state['phase'] == 'candidate-live' else 'rollback'
            identities = {}
            for service in p['SERVICES']:
                current = p['current'](service)
                p['require'](current['Id'] == state[generation + '_ids'][service], 'Live generation identity changed')
                p['validate_runtime'](current, service, plan, generation, True)
                p['runtime_cache_check'](current)
                identities[service] = current['Id']
            print(json.dumps({'status': 'matched-frozen-read-only-check', 'phase': state['phase'], 'source_commit': plan['commit'], 'identities': identities}, sort_keys=True))
        return
    args.apply_filename_column = False
    args.apply_published_schedule_column = False
    with p['catch_termination']():
        p['operate'](args)


if __name__ == '__main__':
    try:
        main()
    except (Exception, KeyboardInterrupt):
        print('REFUSED: matched frozen release operation did not complete; protected state is retained.', file=sys.stderr)
        raise SystemExit(1)
