#!/usr/bin/env python3
"""Loopback-only bridge to the approved synthetic document Compose runtime."""

import argparse
from collections import deque
import importlib.util
from ipaddress import ip_address
import json
import os
from pathlib import Path
import selectors
import socket
import subprocess
import threading
import time


def forward_http(client, address, bridge, upstream_address, expected_host):
    upstream = None
    deadline = time.monotonic() + bridge.TOTAL_SECONDS
    try:
        request = bridge.read_request(client, deadline, expected_host)
        upstream = socket.create_connection(upstream_address, timeout=3)
        upstream.settimeout(min(bridge.IDLE_SECONDS, max(0.01, deadline - time.monotonic())))
        upstream.sendall(request)
        response = bytearray()
        while True:
            remaining = deadline - time.monotonic()
            if remaining <= 0 or len(response) >= bridge.MAX_RESPONSE_BYTES:
                raise TimeoutError('response deadline or byte limit exceeded')
            upstream.settimeout(min(bridge.IDLE_SECONDS, remaining))
            chunk = upstream.recv(min(bridge.BUFFER_SIZE, bridge.MAX_RESPONSE_BYTES - len(response)))
            if not chunk:
                break
            response.extend(chunk)
        if not response or not bridge.valid_response(response):
            raise OSError('upstream response framing failed')
        client.settimeout(min(bridge.IDLE_SECONDS, max(0.01, deadline - time.monotonic())))
        client.sendall(response)
    except (bridge.BadRequest, TimeoutError, OSError, ValueError) as error:
        print(f'document-submission-proxy: {address}: {error}', flush=True)
        bridge.send_error(client, '400 Bad Request' if isinstance(error, bridge.BadRequest) else '504 Gateway Timeout', 'Document request failed')
    finally:
        if upstream is not None:
            upstream.close()
        client.close()


def main():
    parser = argparse.ArgumentParser(description=__doc__)
    parser.add_argument('--port', type=int, required=True)
    parser.add_argument('--public-demo', action='store_true')
    args = parser.parse_args()
    if not 1 <= args.port <= 65535:
        parser.error('port must be between 1 and 65535')
    port_variable = 'DOCUMENT_DEMO_HTTP_PORT' if args.public_demo else 'DOCUMENT_SUBMISSION_PORT'
    if os.environ.get(port_variable) != str(args.port):
        parser.error(f'port must match {port_variable}')

    root = Path(__file__).resolve().parent.parent
    project = 'nexiam-document-demo' if args.public_demo else 'nexiam-document-submission'
    compose_file = 'compose.document-demo.yaml' if args.public_demo else 'compose.document-submission.yaml'
    compose = ['docker', 'compose', '-p', project]
    if args.public_demo:
        env_file = os.environ.get('DOCUMENT_DEMO_ENV_FILE')
        if not env_file or args.port != 18882:
            parser.error('public demo bridge requires its protected envfile and private staging port 18882')
        compose += ['--env-file', env_file]
    compose += ['-f', str(root / compose_file)]
    container = subprocess.check_output(compose + ['ps', '-q', 'app'], cwd=root, text=True).strip()
    if not container or '\n' in container:
        parser.error('exactly one isolated app must be running')
    inspection = json.loads(subprocess.check_output(['docker', 'inspect', container], text=True))[0]
    environment = dict(value.split('=', 1) for value in inspection['Config']['Env'] if '=' in value)
    labels = inspection['Config'].get('Labels') or {}
    expected_url = f'http://127.0.0.1:{args.port}'
    expected_database = 'document_submission_demo' if args.public_demo else 'document_submission'
    environments = ('local', 'testing')
    if (labels.get('com.docker.compose.project') != project
            or labels.get('com.docker.compose.service') != 'app'
            or environment.get('DB_DATABASE') != expected_database
            or environment.get('DOCUMENT_STORAGE_SYNTHETIC_DEVELOPMENT_ENABLED') != 'true'
            or environment.get('DOCUMENT_STORAGE_ENABLED') != 'true'
            or (args.public_demo and environment.get('DOCUMENT_STORAGE_PUBLIC_DEMO_ENABLED') != 'true')
            or environment.get('APP_ENV') not in environments
            or environment.get('APP_URL') != expected_url):
        parser.error('refusing a runtime outside the approved synthetic document origin')
    network_name = 'document_demo_private' if args.public_demo else 'document-submission'
    network = inspection['NetworkSettings']['Networks'].get(f'{project}_{network_name}')
    if network is None or not network.get('IPAddress') or not ip_address(network['IPAddress']).is_private:
        parser.error('isolated application network address is unavailable')
    upstream_address = (network['IPAddress'], 8000)

    spec = importlib.util.spec_from_file_location('nexiam_isolated_http_bridge', root / 'bin' / 'document-recovery-proxy.py')
    bridge = importlib.util.module_from_spec(spec)
    spec.loader.exec_module(bridge)
    bridge.MAX_CLIENTS = 4
    bridge.MAX_BODY_BYTES = 6 * 1024 * 1024
    bridge.MAX_RESPONSE_BYTES = 16 * 1024 * 1024
    bridge.IDLE_SECONDS = 60
    gate = threading.BoundedSemaphore(bridge.MAX_CLIENTS)
    listener = socket.socket(socket.AF_INET, socket.SOCK_STREAM)
    selector = selectors.DefaultSelector()
    pending = {}
    ready = deque()
    maximum_pending = 32
    try:
        listener.setsockopt(socket.SOL_SOCKET, socket.SO_REUSEADDR, 1)
        listener.bind(('127.0.0.1', args.port))
        listener.listen(maximum_pending)
        listener.setblocking(False)
        selector.register(listener, selectors.EVENT_READ)
        print(f'document-submission-proxy listening on 127.0.0.1:{args.port}', flush=True)
        while True:
            now = time.monotonic()
            for sock, (_, deadline) in list(pending.items()):
                if deadline <= now:
                    selector.unregister(sock)
                    pending.pop(sock)
                    sock.close()
            timeout = max(0, min((deadline - now for _, deadline in pending.values()), default=5))
            for key, _ in selector.select(timeout):
                if key.fileobj is listener:
                    try:
                        client, address = listener.accept()
                    except BlockingIOError:
                        continue
                    if len(pending) + len(ready) >= maximum_pending:
                        client.close()
                        continue
                    client.setblocking(False)
                    pending[client] = (address, time.monotonic() + 5)
                    selector.register(client, selectors.EVENT_READ)
                else:
                    client = key.fileobj
                    address, _ = pending.pop(client)
                    selector.unregister(client)
                    try:
                        has_request_data = bool(client.recv(1, socket.MSG_PEEK))
                    except OSError:
                        has_request_data = False
                    if not has_request_data:
                        client.close()
                        continue
                    ready.append((client, address))
            while ready:
                gate.acquire()
                client, address = ready.popleft()
                client.setblocking(True)

                def forward(sock=client, peer=address):
                    try:
                        forward_http(sock, peer, bridge, upstream_address, f'127.0.0.1:{args.port}')
                    finally:
                        gate.release()

                threading.Thread(target=forward, daemon=True).start()
    except KeyboardInterrupt:
        return 0
    except OSError as error:
        print(f'document-submission-proxy: {error}', flush=True)
        return 1
    finally:
        for client in pending:
            client.close()
        for client, _ in ready:
            client.close()
        selector.close()
        listener.close()


if __name__ == '__main__':
    raise SystemExit(main())
