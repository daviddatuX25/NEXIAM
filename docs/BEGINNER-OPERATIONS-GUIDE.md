# NEXIAM beginner operations guide

## What is ready today

**Start in the private HTML dashboard:** http://192.168.192.141:18089 on the authorized ZeroTier network, or http://127.0.0.1:18089 on the Docker host. It centralizes this guide, service links, copy controls, masked password access and fixed read-only diagnostics. **Live read-only database browsing is now available through CloudBeaver on port18090.**

| Need | Open this | Current status |
|---|---|---|
| Central guide, Laravel file logs, runtime/image details and approved diagnostics | http://192.168.192.141:18089 or **NEXIAM Operations** | Active authenticated HTML dashboard; local menu remains available |
| Container logs and container inventory | http://192.168.192.141:18088 or **Open container logs** in the dashboard | Active, login required |
| Browse live PostgreSQL tables | http://192.168.192.141:18090 or **Open database** in the dashboard | CloudBeaver ready; operator login; server-enforced read-only business-table access |
| View uploaded applicant images/documents | Existing authenticated NEXIAM application pages | Existing application permissions apply; no raw storage browser was added |
| Restart/delete/redeploy containers, edit live database rows, retry jobs | Not provided by the inspection tools | Intentionally unavailable |

`127.0.0.1` means **this computer**. Use `192.168.192.141` from an authorized device on the same ZeroTier network, or forward ports18089,18088 and18090 over existing SSH access. These tools bind only loopback and the verified ZeroTier address. Do not publish them on the public site.

## First login to the web console

1. Open **NEXIAM Operations** on the host desktop for private automatic unlock, or visit the ZeroTier dashboard URL and sign in as **operator** with the existing logs password.
2. If you have not retrieved the password before, its owner-only file is `/home/user/.config/nexiam-inspect/viewer-login.txt`. Never paste that file into chat or a public page.
3. The authenticated dashboard provides **Copy username**, **Copy password** and explicit **Reveal password**. Copy keeps the displayed value masked; Reveal hides again after thirty seconds, tab hiding or sign-out.
4. Use **Run check** or the quick-diagnosis buttons to display fixed diagnostic results. **Copy helper command** and **Copy output** are available; no arbitrary command field exists.
5. Use **Open container logs** to open Dozzle. It has its own sign-in using the same operator credentials. Select the relevant container and incident time.
6. Sign out when finished, especially on a shared desktop; dashboard sign-out clears displayed diagnostic output.

Actual Chromium verification passed dashboard sign-in, repeat diagnostic checks, HTTP clipboard fallback, masked password copying, reveal/auto-hide, desktop/mobile layout and sign-out. The linked Dozzle page was also opened, signed into and navigated to the public queue log view. The database desktop connection remains unverified and unactivated.

## Which container should I inspect?

A **container** is a running component. An **image** is the packaged code/runtime used to start it. A **log** is a stream/file of messages, not a complete audit of every successful operation.

| Container name | What it does | Useful first clue |
|---|---|---|
| `nexiam-system-https-test-app-1` | Serves the public NEXIAM application | Request/server failures |
| `nexiam-system-https-test-queue-1` | Processes background jobs for the public runtime | Job failures and worker messages |
| `nexiam-system-https-test-opening-alerts-scheduler-1` | Runs the public runtime's configured scheduler | Scheduler/command execution messages |
| `nexiam-system-postgres-1` | Hosts PostgreSQL | Server/connection errors; this is not a table browser |
| `nexiam-system-inference-1` | Runs OMR inference | Processing/worker errors |

Despite its name, **`https-test-app` is the verified public origin** in this setup. Do not select the plain `nexiam-system-app-1` as a substitute: it is a separate local runtime and uses a different database.

The public application is configured for **`nexiam_public_ispsc_20261016`**, not the local **`nexiam`** database. Both database names and container IDs must be rechecked if the deployment changes.

## A safe five-minute triage routine

1. **Describe the symptom.** What page/action failed? When? Is it one user or several? Which timezone is the reported time in?
2. **Check whether NEXIAM still responds.** Open the usual application URL. An available home/login page does not prove every feature works.
3. **Inspect the matching component.** Use the service table above. Capture the relevant error class/message and nearby timestamps. Old unrelated errors are not proof of the current cause.
4. **Check Laravel file logs when needed.** Browser container logs do not include every Laravel application exception. Use the local menu below.
5. **Report evidence before changing anything.** Record the affected action, target and sanitized message. Do not restart services, reset data or repeatedly replay an action just to see what happens.

A container marked **healthy** passed its configured health check. It does not prove every queue job, notification, scan or database query succeeded. A quiet log is not automatically a broken service.

## Common symptoms: where to start

| Symptom | First inspection | Important limit |
|---|---|---|
| Page error or failed form submission | Public app container, then Laravel file logs | Preserve the exact time/action; do not repeatedly submit a possibly completed operation |
| Notification/email seems delayed | Public queue logs, then the ordinary application status | A worker running is not proof an external provider delivered a message |
| Scheduled action did not happen | Public scheduler logs; menu **schedule-list** | Listing a schedule does not execute it or prove its last run succeeded |
| OMR processing fails | Inference logs and public queue logs | Do not retry the real submission until its existing state is understood |
| Database connection error | PostgreSQL logs and public app/file logs | PostgreSQL logs are not permission to edit database tables |
| No recent messages | Confirm the correct service/time; check file logs | Some services only emit messages when something happens |
| Web logs panel is unavailable but NEXIAM works | Record the panel URL/error and ask for inspection-tool diagnosis | The panel is separate; do not restart NEXIAM to fix it |

## Open the local inspection menu

Use the **NEXIAM Runtime Inspection** application shortcut. Alternatively, from the repository root:

```sh
bash system/inspect-runtime.sh
```

Choose an action, then an explicitly configured target. For the public web application's Laravel logs or diagnostics, choose **public-app**. Choose **public-queue** or **public-scheduler** for their container logs. Not every action applies to PostgreSQL or inference.

- **status:** container identity, running/health state and restart count.
- **images:** Docker image tags, ID/digest and size; does not pull/build/delete images.
- **logs:** up to 200 recent container-log lines.
- **file-logs:** up to 200 recent Laravel file-log lines on the approved app target.
- **follow-logs / follow-file-logs:** watch new messages; press **Ctrl+C** to stop. Each follow session is capped at five minutes.
- **about:** selected application environment/runtime information, not a secret dump.
- **route-list:** list application routes; does not call those routes.
- **schedule-list:** list scheduled work; does not run it.

`queue-failed` is explicitly excluded because the underlying command retrieves all failed-job records and may disclose sensitive metadata. There is no generic Artisan prompt, Tinker, migration/reset, job retry or container restart option.

If the helper says **target identity changed**, stop and request a target-manifest refresh. It deliberately refuses to guess which replacement container to use. If it says audited source files changed, the diagnostics need a repeat audit; do not bypass the check.

## Browse the live database

1. Select **Open database** in the HTML dashboard, or open http://192.168.192.141:18090/.
2. Sign in as **operator**, using the same private password as the logs viewer.
3. Expand **NEXIAM live — read only → Databases → nexiam_public_ispsc_20261016 → Schemas → public → Tables**.
4. Double-click a table, then select **Data**. The connection is already configured; do not enter application database credentials.

CloudBeaver is the browser-based DBeaver, not the optional desktop app. Actual browser verification displayed the existing `academic_cycles` row and its read-only indicator. Results are limited to200rows. PostgreSQL grants allow reads from236 reviewed business tables and no business-table writes. Credential-bearing tables are excluded; a permission error on an excluded table is intentional.

The inspection account can authenticate only from the viewer's fixed private container IP. Existing application roles/rules and the broad pre-existing5432listener were not globally changed or claimed hardened. Do not edit/reset data or change the connection to the application's privileged account.

## What to send when asking for help

Copy this template and fill it in without passwords, tokens, applicant records or full raw-log exports:

```text
Time and timezone:
Page/action that failed:
Expected result:
Observed result:
Affected users (one/several/unknown):
Container/target inspected:
Relevant sanitized error and timestamp:
Does the ordinary application still open?:
Any changes already made?:
```

Do not screenshot private keys, connection passwords, personal applicant details or complete job payloads. Infrastructure inspection is for the trusted operator, not an ordinary staff account.

## Current verification

For this guide, the web login entry returned **HTTP 200** and unauthenticated inventory access returned **HTTP 401**. Earlier implementation evidence includes authenticated inventory/log streaming, forbidden Docker API operations denied, seven boundary tests, and unchanged live-service identities/assets/health.

Exact implementation evidence and safe tool-only removal commands: [inspection HANDOFF](../openspec/changes/private-local-runtime-inspection/HANDOFF.md). This guide does not authorize any new service, permission or deployment change.
