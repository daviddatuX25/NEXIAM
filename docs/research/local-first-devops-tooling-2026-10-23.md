# Local-first DevOps tooling for NEXIAM

Research date: 2026-10-23. Scope: secure graphical operations on the existing Linux Docker host; no server migration, installation, configuration change, application change or deployment. Recommendations below are prospective, not implementation approval.

**Founder scope update (2026-10-23):** The later deployment-platform preference is Dokploy, superseding this research's Coolify recommendation. Current work is inspection only: see [`private-local-runtime-inspection`](../../openspec/changes/private-local-runtime-inspection/proposal.md) for the database/logs/diagnostics plan. Deployment-platform comparisons below remain historical research, not the selected implementation direction.

## Recommendation

Start with a database client and private access. Add one container interface only if its controls are needed. Evaluate a Git deployment platform later, as a separate release-engineering change. No single tool safely replaces database permissions, Docker administration, application authorization and a release pipeline.

- **PostgreSQL:** DBeaver Community desktop; use a dedicated read-only PostgreSQL role. Connect locally through a loopback-only published DB port, or from another computer through DBeaver's SSH tunnel with host-key verification. pgAdmin 4 is the PostgreSQL-specific alternative and supports desktop/server deployment. Prefer private pgAdmin server mode if browser-only access is essential. [1–4]
- **Existing container inventory/control:** Portainer CE is the broad candidate for a sole trusted administrator. Keep it private. Fine-grained Docker RBAC is a Business Edition feature; CE must not be presented as a least-privilege console for ordinary staff. [5–7]
- **Compose-file management instead:** Dockge is simpler and file-oriented, but existing stacks require deliberate file/path/project ownership setup. It does not automatically adopt every running container. Choose it instead of Portainer when Compose editing is the actual need. [8]
- **Logs only:** Dozzle is a focused alternative to full Docker control. Keep actions/shell disabled, require authentication, and restrict Docker API access where feasible. Do not install Portainer, Dockge and Dozzle together without distinct needs. [9]
- **Laravel:** consider Pulse first for performance and queue visibility. Horizon is a later option only if a Redis-queue migration is justified. Telescope is primarily a development debugging tool, not the default production operations dashboard. [10–12]
- **Git/build/deploy:** evaluate Coolify first for a future controlled Git-to-Compose deployment on this non-Swarm host. Dokploy remains viable, but its installer introduces Swarm and default ingress ports. Neither should be treated as a harmless GUI overlay or automatic in-place adopter of current containers. [13–17]
- **Terminal interfaces:** lazydocker for Docker and lazygit for Git are optional keyboard-driven interfaces usable through an existing terminal/SSH session. They add no web panel, but retain the privileges of the operator. VS Code already offers graphical Git review, commits, history and push/pull. [18–20]

## Evidence from this repository and host

Read-only inspection used `docker ps --format ...`, `docker info --format ...`, the mounted Laravel application-info tool, and the files below. No services were started, stopped or recreated; no database queries or writes were performed.

| Observation | Evidence | Consequence |
|---|---|---|
| PostgreSQL 16; Laravel queues configured as `database` | `system/compose.yaml:28–36,97–105,225–237` | Horizon is not a drop-in dashboard. |
| Main DB publishes on IPv4/IPv6 wildcard interfaces | Running `nexiam-system-postgres-1`: `0.0.0.0:5432->5432/tcp`, `[::]:5432->5432/tcp`; base mapping `5432:5432` | Broader than needed for workstation-only browsing. External reachability was not tested; firewall/router rules remain unknown. |
| Docker 29.5.2; Swarm inactive | `docker info` | Swarm initialization would be a new host-level change. |
| 56 running containers, including unrelated applications and isolated QA stacks | `docker ps` snapshot | A socket-capable panel can affect more than NEXIAM. No container count implies safe cleanup. |
| 6 CPUs, 16,227,049,472 bytes host memory | `docker info` | Hardware totals are not available build headroom; usage/disk peaks were not measured. |
| Source tree mounted over application files | `system/compose.yaml:63–65,125–127,216–218` | Editing the working tree can affect mounted runtimes; committing or pulling Git is not a safe release boundary. |
| Development-oriented environment and local credentials in base Compose | `system/compose.yaml:23–36,230–235` | Do not import it unchanged as a production deployment recipe. Credentials were not tested against the DB. |
| Production override adds nginx and removes the app's published port, but does not override PostgreSQL publication | `system/compose.prod.yaml:9–29` | A production-named file is not proof of complete hardening or of the current active topology. |
| Existing quality workflow targets legacy application | `.github/workflows/quality.yml:1–13,40–45` | Its green status must not be treated as greenfield `system/` release approval. |
| Current image build accepts application key and writes environment data during build | `system/docker/php/Dockerfile:58–75` | Runtime-secret injection and image handling need review before registry-based delivery. No image security audit was performed. |
| Laravel 13.24.0 / PHP 8.4 / PostgreSQL reported by mounted application-info | Tool response | Laravel 13 docs were used. Horizon/Pulse/Telescope are not declared in `system/composer.json`. |

The workspace has multiple domain OpenSpecs. The inspected `track-f-ingress-hardening` change covers bounded application ingress fixes, not installation of these tools or replacement of release infrastructure. No existing owning authorization for this new tooling cut was established; select/create a dedicated approved change before implementation. This research does not modify feature handoffs or claim production readiness.

## Database access without random public ports

**Same machine:** desktop client → loopback-only host DB mapping → PostgreSQL. This still uses a port, but not a listener on every host interface.

**Different computer:** desktop client → SSH tunnel → server loopback DB mapping → PostgreSQL. DBeaver can manage the tunnel so daily use does not require typing a forwarding command. Keep SSH host-key verification enabled. [1–3]

**Browser-only alternative:** browser → private authenticated HTTPS pgAdmin → PostgreSQL on its Docker network. PostgreSQL need not have a host-published port for this container-to-container path. Adding pgAdmin to a network is still a deliberate access grant. [3,21]

Use server-side PostgreSQL grants for routine read-only access, not just a UI checkbox. Limit accessible schemas/tables/views; applicant data remains sensitive even when nobody can edit it. Database-client access bypasses Laravel capability checks and application-level auditing, so it is operator access, not a replacement staff interface. Review inherited/PUBLIC privileges and executable functions when provisioning the role. Reserve write/admin credentials for explicit maintenance. [4]

For remote browser panels, an SSH tunnel is sufficient for one operator; a private VPN is another option. Tailscale is convenient but is not a fully self-hosted all-open-source stack. Its initial tailnet policy permits broad communication, so explicit access policy is required; adding a VPN does not fix a simultaneous public/wildcard port publication. [22]

## Docker interface boundaries

| Tool | Appropriate use | Important limit |
|---|---|---|
| Portainer CE | See existing containers, logs, stats, networks/volumes; trusted admin actions; Compose/Git stacks | Seeing containers is not adopting their stack. Fine-grained Docker RBAC is paid. Git redeploy controls are deployment authority. |
| Dockge | Create/edit and operate ordinary Compose YAML stacks | Needs canonical files and matching host/container paths; not universal live-container adoption or full CI/CD. |
| Dozzle | Follow container stdout/stderr in a browser | Not queue-depth/retry management or necessarily every Laravel file log. Docker socket access remains high privilege. |
| lazydocker | Menu-driven Docker/Compose use in a terminal | Still Docker administration; not a web service or access-control boundary. |

**Critical:** `/var/run/docker.sock:ro` does not restrict Docker API calls to read operations. The filesystem mount flag does not prevent create/delete/exec requests through the socket. An unrestricted socket-capable service is effectively host-root trusted. Keep panels private, authenticate them, minimize API exposure, and never expose an unauthenticated Docker TCP endpoint. [9,23]

## Laravel operations

| Tool | What it provides | Fit here |
|---|---|---|
| Pulse | Queue throughput/status aggregates, slow jobs/queries/requests, exceptions and application usage | First candidate; PostgreSQL storage supported and no Redis migration required for default ingestion. Monitoring, not a complete queue-control console. |
| Horizon | Redis queue dashboard, worker configuration/balancing, failed-job operations and metrics | Requires Redis queues. Any migration must account for queued jobs, worker restarts, timeout/retry semantics and rollback; do not change backend merely to obtain a UI. |
| Telescope | Detailed requests, queries, jobs, mail, exceptions and scheduled-task events | Useful for private development debugging. Captures sensitive data and needs filtering/pruning; not default-on for public applicant traffic. |

All three need deliberate authorization. Their documented local-environment defaults must not be relied on to protect an internet-accessible application merely because it is physically hosted on a workstation. Container management can restart a worker but does not understand whether an application job is safe to replay. Do not manually edit queue tables as an operations workflow. Package compatibility and actual dashboard behavior remain untested because nothing was installed. [10–12]

## Dokploy versus Coolify without changing servers

Both can deploy on the same physical Linux machine. Neither requires buying or moving to a cloud server. That does not mean either can safely take ownership of the present stack unchanged. [13–17]

| Concern | Coolify | Dokploy |
|---|---|---|
| Git + Compose | Supported; explicit manual-only deployment setting available | Supported; Compose and Swarm Stack are separate modes |
| Current non-Swarm host | Compose workflow does not require a Swarm migration | Standard installer initializes/configures Swarm even if app uses Compose mode |
| Default ports | Panel 8000 and realtime 6001/6002; proxy 80/443 | Panel 3000; Traefik 80/443 |
| Existing workloads | Treat as a planned new managed deployment/reconciliation, not a documented zero-disruption live import | Same caution |
| Rollback | Older images must remain available; does not restore data/schema/config automatically | Registry-based specific-version rollback has setup requirements; Swarm automatic rollback is separate |
| License | Repository Apache-2.0 | Current canary license splits Apache-2.0 code and proprietary-directory licensing; inspect selected release/features |

Coolify's own docs recommend a fresh server to avoid conflicts, although manual installation supports existing Docker. On this shared host, review ingress/listeners, networks, volumes, project names, secrets, file mounts, backup/restore and build capacity before any installation. Do not follow installer instructions to stop conflicting services indiscriminately. Port 5432 collision and accidental use of a new empty DB volume are concrete migration risks. [13–17]

Suggested eventual release process: review changes → commit/push → greenfield CI checks/build → explicit approval → deploy an identified image/commit → verify app/workers/scheduler/assets → retain rollback image and independent database/private-file backups. Start with manual deployment rather than deploy-every-push. Use `system/` as the application build context. Keep the developer checkout separate from deployed code. A push is neither a build nor proof of a successful deployment; image rollback is not database rollback. [14–17,20]

## Adoption order and verification gates

1. **Private access first:** inventory intended clients and currently reachable interfaces; plan loopback/internal DB access and strong separate credentials. Verify intended access succeeds and unauthorized LAN/public access fails before declaring it secured.
2. **Database GUI:** choose DBeaver desktop or private pgAdmin, not both by default. Verify representative allowed reads and denied writes using the dedicated role in a safe test context.
3. **One container UI if needed:** Portainer for broad existing-container administration, Dockge for a deliberately owned Compose workflow, or Dozzle for logs only. Verify unauthenticated/direct bypass access fails and the panel cannot unexpectedly expose unrelated data to other users.
4. **Laravel visibility:** evaluate Pulse privately; exercise a successful job, failed job and slow request, and verify dashboard access denial and retention behavior. Redis/Horizon remains a separate decision.
5. **Git deployment later:** establish greenfield CI and a safe production Compose/image/secrets contract. Rehearse in isolation, including persistent data survival, workers/assets at the same release, failed deploy and rollback. Keep one deployment owner; do not let multiple panels and ad-hoc commands reconcile the same stack.

These are proposed acceptance gates, not completed verifications. This research only exercised read-only runtime inspection and primary-source reading.

## Primary sources

1. DBeaver Community features/license: https://dbeaver.io/about/
2. DBeaver SSH configuration: https://dbeaver.com/docs/dbeaver/SSH-Configuration/
3. pgAdmin server deployment: https://www.pgadmin.org/docs/pgadmin4/latest/server_deployment.html
4. PostgreSQL 16 privileges: https://www.postgresql.org/docs/16/ddl-priv.html
5. Portainer container management: https://docs.portainer.io/user/docker/containers
6. Portainer stack creation/Git: https://docs.portainer.io/user/docker/stacks/add
7. Portainer roles / Business Edition boundary: https://docs.portainer.io/admin/user/roles
8. Dockge project and stack-path instructions: https://github.com/louislam/dockge
9. Dozzle authentication and socket security: https://dozzle.dev/guide/authentication
10. Laravel 13 Pulse: https://laravel.com/docs/13.x/pulse
11. Laravel 13 Horizon: https://laravel.com/docs/13.x/horizon
12. Laravel 13 Telescope: https://laravel.com/docs/13.x/telescope
13. Coolify self-host requirements/install: https://coolify.io/docs/start-with-self-hosted
14. Coolify Compose: https://coolify.io/docs/applications/builds/docker-compose
15. Coolify manual/automatic deploy settings: https://coolify.io/docs/applications/deployments/automatic-deployments
16. Coolify rollback: https://coolify.io/docs/applications/deployments/rollbacks
17. Dokploy installation: https://docs.dokploy.com/docs/core/installation ; Compose: https://docs.dokploy.com/docs/core/docker-compose ; rollback: https://docs.dokploy.com/docs/core/applications/rollbacks
18. lazydocker: https://github.com/jesseduffield/lazydocker
19. lazygit: https://github.com/jesseduffield/lazygit
20. VS Code Git: https://code.visualstudio.com/docs/sourcecontrol/overview
21. Docker port publishing: https://docs.docker.com/engine/network/port-publishing/
22. Tailscale access controls/default policy: https://tailscale.com/kb/1018/acls
23. Docker daemon access: https://docs.docker.com/engine/security/protect-access/
24. Coolify license: https://github.com/coollabsio/coolify/blob/main/LICENSE
25. Dokploy current canary licensing (not a claim about every stable release): https://github.com/Dokploy/dokploy/blob/canary/LICENSE.MD
26. pgAdmin license: https://www.pgadmin.org/docs/pgadmin4/latest/licence.html
27. Adminer features/security: https://www.adminer.org/en/

DBeaver Community, pgAdmin, Dockge, Dozzle, lazydocker and lazygit provide open-source options for their respective roles; Portainer distinguishes CE from paid BE. Adminer is a lightweight PostgreSQL-capable web alternative, but its own security guidance recommends keeping it inaccessible publicly; it is not preferred over the desktop/tunnel or private pgAdmin paths here. Exact release licenses and feature availability should be checked again at installation time.
